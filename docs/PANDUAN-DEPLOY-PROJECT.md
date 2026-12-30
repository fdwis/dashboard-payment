# Panduan Deployment Production dan Sandbox — Payment Gateway & Dashboard Payment

- **Versi dokumen:** 1.0 (2026-12-30)
- **Ruang lingkup:** Deployment server **production** dan **sandbox** untuk dua aplikasi: `payment-gateway` (API Gateway) dan `dashboard-payment` (Portal Dashboard).
- **Target pembaca:** DevOps/operator server, DBA, dan engineer rilis.

> **Keamanan dokumen:** Dokumen ini tidak boleh memuat password, private key, token, atau secret nyata. Semua nilai sensitif ditulis sebagai placeholder dan wajib diambil dari secret manager atau environment server yang aksesnya terbatas. Jangan menyalin secret ke tiket, chat, log, commit, atau dokumentasi.

Salinan identik dokumen ini tersedia di:

- `payment-gateway/docs/PANDUAN-DEPLOY-PROJECT.md`
- `dashboard-payment/docs/PANDUAN-DEPLOY-PROJECT.md`

## Daftar Isi

1. [Ruang Lingkup dan Arsitektur](#1-ruang-lingkup-dan-arsitektur)
2. [Ringkasan Spesifikasi Kebutuhan](#2-ringkasan-spesifikasi-kebutuhan)
3. [Gate Rilis dan Prasyarat](#3-gate-rilis-dan-prasyarat)
4. [Persiapan Server dan Database](#4-persiapan-server-dan-database)
5. [Manajemen Key dan Secret](#5-manajemen-key-dan-secret)
6. [Konfigurasi Environment (.env)](#6-konfigurasi-environment-env)
7. [Konfigurasi Nginx, TLS, dan Reverse Proxy](#7-konfigurasi-nginx-tls-dan-reverse-proxy)
8. [Systemd Worker dan Scheduler](#8-systemd-worker-dan-scheduler)
9. [Prosedur Deploy Aplikasi](#9-prosedur-deploy-aplikasi)
10. [Provisioning Awal dan Operasional Sandbox](#10-provisioning-awal-dan-operasional-sandbox)
11. [Verifikasi dan Smoke Test](#11-verifikasi-dan-smoke-test)
12. [Operasional, Backup, Rollback, dan Troubleshooting](#12-operasional-backup-rollback-dan-troubleshooting)
13. [Referensi Dokumen Terkait](#13-referensi-dokumen-terkait)

---

## 1. Ruang Lingkup dan Arsitektur

### 1.1 Empat Deployment

Setiap aplikasi menjalankan codebase yang sama untuk production dan sandbox, tetapi di-deploy sebagai proses, konfigurasi, database, key, dan worker yang terpisah.

| Deployment | Host | `APP_ENV` | Domain | Web root | Database |
|---|---|---|---|---|---|
| Production API Gateway | Host production | `production` | `https://api-pay.umj.ac.id` | `/var/www/payment-gateway/public` | `payment_gateway` |
| Production Dashboard | Host production | `production` | `https://pay.umj.ac.id` | `/var/www/dashboard-payment/public` | `payment_gateway` (dipakai bersama Gateway production) |
| Sandbox API Gateway | Host sandbox | `sandbox` | `https://api-pay-dev.umj.ac.id` | `/var/www/payment-gateway/public` | `payment_gateway_client_sandbox` (contoh nama; database sandbox khusus) |
| Sandbox Dashboard | Host sandbox | `sandbox` | `https://sandbox-pay.umj.ac.id` | `/var/www/dashboard-payment/public` | Database sandbox yang sama dengan Gateway sandbox |

Catatan penting:

- Host production dan host sandbox adalah dua server terpisah. Masing-masing host menjalankan Gateway dan Dashboard.
- Nama database sandbox `payment_gateway_client_sandbox` adalah contoh yang dipakai di panduan ini. Nama aktual harus konsisten di `.env` Gateway dan Dashboard sandbox.
- Database **tidak boleh** bernama `payment_gateway` untuk sandbox dan **tidak boleh** memakai database test PHPUnit `payment_gateway_sandbox`.
- Domain production API Gateway adalah `https://api-pay.umj.ac.id` (final). Domain production Dashboard adalah `https://pay.umj.ac.id`. Domain sandbox API adalah `https://api-pay-dev.umj.ac.id`, dan domain sandbox Dashboard yang direkomendasikan adalah `https://sandbox-pay.umj.ac.id`.

### 1.2 Arsitektur Ringkas

```text
HOST PRODUCTION
  Browser staf/tenant ──HTTPS──► https://pay.umj.ac.id          (Dashboard Payment)
  Client API / Bank   ──HTTPS──► https://api-pay.umj.ac.id      (Payment Gateway API)
                                      │
  Dashboard Payment ──X-Dashboard-Assertion──► Payment Gateway API
  Dashboard Payment ─┐
  Payment Gateway ───┴─X-Sandbox-Bridge-Assertion──► Portal Sandbox (production → sandbox)
  Gateway + Dashboard ──► MariaDB lokal: payment_gateway
  Gateway worker      ──► queue default, sso-sync  (tabel jobs)
  Dashboard worker    ──► queue dashboard-mail, sso-sync (tabel dashboard_jobs)

HOST SANDBOX
  Browser sandbox ──────HTTPS──► https://sandbox-pay.umj.ac.id  (Dashboard Sandbox)
  Client sandbox ───────HTTPS──► https://api-pay-dev.umj.ac.id  (Gateway Sandbox)
  Dashboard Sandbox ──X-Dashboard-Assertion──► Gateway Sandbox
  Dashboard Sandbox ──X-Sandbox-Service-Assertion──► Gateway Sandbox (/api/internal/sso/*)
  Gateway + Dashboard Sandbox ──► MariaDB lokal: payment_gateway_client_sandbox
  Gateway worker   ──► queue default
  Dashboard worker ──► queue dashboard-mail
```

Alur assertion utama:

- Dashboard → Gateway memakai `X-Dashboard-Assertion` (RS256) dengan keypair assertion Dashboard per environment.
- Production Dashboard dan production Gateway menandatangani request/event ke sandbox memakai **satu keypair bridge production** (`SANDBOX_BRIDGE_PRIVATE_KEYS`). Sandbox Dashboard memverifikasinya memakai `SSO_BRIDGE_PUBLIC_KEYS`.
- Dashboard Sandbox → Gateway Sandbox untuk endpoint internal SSO memakai **keypair service assertion sandbox** (`SANDBOX_SERVICE_PRIVATE_KEYS` → `SANDBOX_SERVICE_PUBLIC_KEYS`).

### 1.3 Prinsip Isolasi yang Wajib Dipatuhi

- Production, sandbox, dan database test memakai database, `APP_KEY`, keypair, cookie, cache prefix, queue worker, log, dan backup yang terpisah.
- Production dan sandbox boleh memakai codebase yang sama, tetapi tidak boleh berbagi secret, keypair, database, atau direktori deploy.
- Production **tidak** menyimpan private key internal sandbox. Production hanya menyimpan private key bridge production untuk menandatangani request/event ke sandbox. Sandbox menyimpan public key bridge production.
- Jangan menyalin data production ke sandbox. Sinkronisasi akun production → sandbox dilakukan melalui mekanisme handoff/outbox aplikasi yang sudah ada, bukan kopi database.
- Production Gateway dan Dashboard berbagi database `payment_gateway`, tetapi **wajib memakai tabel queue berbeda**:
  - Gateway: `jobs` (`DB_QUEUE_TABLE=jobs`)
  - Dashboard: `dashboard_jobs` (`DB_QUEUE_TABLE=dashboard_jobs`)

  Alasannya: kedua aplikasi memiliki class job `App\Jobs\SendSandboxSsoEvent` dengan payload yang sama. Jika keduanya memakai tabel `jobs` yang sama di database bersama, worker Gateway dapat mengambil job milik Dashboard (atau sebaliknya), lalu menganggap event bukan miliknya dan membuang job tersebut. Pemisahan tabel queue mencegah hal ini. Tabel `dashboard_jobs` dibuat dengan `CREATE TABLE dashboard_jobs LIKE jobs` setelah migrasi Gateway.

- Jangan pernah menjalankan `php artisan migrate:fresh`, `migrate:reset`, `db:wipe`, atau seeder development di production maupun sandbox. Gunakan `php artisan migrate --force`.
- Seeder `DatabaseSeeder` Gateway hanya untuk mengisi master awal (`ErrorCodeSeeder`, `PaymentChannelSeeder`) pada database baru; jangan dijalankan otomatis pada rilis rutin tanpa review rilis.
- Semua environment wajib HTTPS. `APP_DEBUG=false` di production dan sandbox.
- Gateway production **tidak boleh** mendaftarkan route sandbox/internal SSO. Route tersebut hanya boleh aktif di sandbox (`APP_ENV=sandbox` dan `SANDBOX_ENABLED=true`).

---

## 2. Ringkasan Spesifikasi Kebutuhan

### 2.1 Host dan Kapasitas

| Komponen | Production | Sandbox | Catatan |
|---|---|---|---|
| Jumlah host | 1 host production | 1 host sandbox | Masing-masing menjalankan Gateway + Dashboard |
| Rekomendasi awal CPU/RAM | 4 vCPU / 8 GB RAM | 2 vCPU / 4 GB RAM | Estimasi awal, bukan hasil benchmark; sesuaikan dengan monitoring |
| Disk | 100 GB SSD | 50 GB SSD | Sisakan ruang untuk log, build, backup lokal, dan database |
| OS | Ubuntu 24.04 LTS 64-bit | Ubuntu 24.04 LTS 64-bit | Baseline yang dipakai panduan ini |
| Timezone & NTP | `Asia/Jakarta`, NTP aktif | `Asia/Jakarta`, NTP aktif | Clock skew memengaruhi validasi assertion JWT (TTL 60 detik) |
| Akses SSH | Terbatas admin/bastion | Terbatas admin/bastion | Port 22 tidak dibuka ke publik jika memungkinkan |

### 2.2 Stack Aplikasi dan Tools

| Komponen | Versi/Baseline | Dipakai oleh | Keterangan |
|---|---|---|---|
| Nginx | 1.24+ (Ubuntu 24.04) | Gateway + Dashboard | TLS termination, reverse proxy ke PHP-FPM |
| PHP CLI + PHP-FPM | 8.4 (`php8.4`) | Gateway + Dashboard | Gateway `composer.json` mensyaratkan `^8.2`; Dashboard `^8.3`; baseline deploy 8.4 |
| Composer | 2.x | Gateway + Dashboard | Jalankan sebagai user `deploy`, bukan root |
| Node.js + npm | Node 20.19+ atau 22.12+ (disarankan 22 LTS) | Dashboard | Vite 8 mensyaratkan Node 20.19+ atau 22.12+; dipakai untuk `npm ci` dan `npm run build` |
| MariaDB | 11.4 LTS | Gateway + Dashboard | InnoDB, `utf8mb4`, `utf8mb4_unicode_ci`; hanya listen lokal |
| systemd | Bawaan Ubuntu | Gateway + Dashboard | Menjalankan queue worker |
| cron | Bawaan Ubuntu | Dashboard | Menjalankan scheduler `php artisan schedule:run` setiap menit |
| Certbot | Ubuntu package | Nginx | Penerbitan dan renewal sertifikat TLS Let's Encrypt (atau gunakan skema TLS lain yang disetujui) |
| OpenSSL | Bawaan Ubuntu | Key management | Generate keypair RSA untuk bridge/service assertion |
| `jq` | Ubuntu package | Key management | Mengubah PEM menjadi JSON map `.env` |
| Git, unzip, zip | Ubuntu package | Deploy | Checkout rilis dan kebutuhan Composer |
| UFW / firewall host | Bawaan/terpasang | Gateway + Dashboard | Batasi akses masuk; egress dikontrol sesuai gate T-61 |

### 2.3 Ekstensi PHP Minimal

Pasang melalui paket PHP 8.4:

```text
php8.4-fpm
php8.4-cli
php8.4-common
php8.4-mysql
php8.4-mbstring
php8.4-xml
php8.4-curl
php8.4-zip
php8.4-bcmath
php8.4-intl
php8.4-gd
php8.4-opcache
php8.4-sodium
```

- `php8.4-sodium` diperlukan untuk package JWT yang dipakai alur assertion/Passport (lihat catatan README Gateway).
- `php8.4-mysql` menyediakan `pdo_mysql` untuk MariaDB.
- `php8.4-curl`, `openssl` (bawaan PHP), `mbstring`, `xml`, `fileinfo`, `ctype`, `tokenizer`, `dom` dibutuhkan Laravel, Passport, HTTP client, dan validasi XML/JSON.
- Verifikasi setelah instalasi:

```bash
php -v
php -m | sort
```

### 2.4 Database

| Item | Production | Sandbox |
|---|---|---|
| Nama database | `payment_gateway` | `payment_gateway_client_sandbox` (contoh; wajib khusus sandbox) |
| DB user aplikasi | `payment_gateway_app` | `payment_gateway_sandbox_app` |
| Pemakai DB user | Gateway + Dashboard | Gateway + Dashboard |
| Charset / collation | `utf8mb4` / `utf8mb4_unicode_ci` | `utf8mb4` / `utf8mb4_unicode_ci` |
| Ledger migrasi Gateway | `migrations` | `migrations` |
| Ledger migrasi Dashboard | `dashboard_migrations` | `dashboard_migrations` |
| Tabel queue Gateway | `jobs` | `jobs` |
| Tabel queue Dashboard | `dashboard_jobs` | `dashboard_jobs` |
| Database test PHPUnit | `payment_gateway_sandbox` (hanya test) | Tidak boleh dipakai untuk deployment |

Catatan:

- Dashboard memakai database yang sama dengan Gateway di environment-nya, tetapi migration ledger-nya terpisah (`dashboard_migrations`). Migration Dashboard tidak boleh mengubah tabel domain Gateway.
- `payment_gateway_sandbox` adalah database test PHPUnit dan **bukan** database sandbox client.
- Gateway harus di-migrate lebih dulu dari Dashboard karena migration Gateway membuat tabel dasar bersama (`users`, `organizations`, `oauth_*`, `jobs`, `failed_jobs`, `cache`, `sessions`, tabel sandbox, dan lainnya).
- Jangan commit file backup database ke repository.

### 2.5 Domain, DNS, TLS, dan Jaringan

| Host | Aplikasi | Domain | Sertifikat TLS |
|---|---|---|---|
| Production | Gateway API | `api-pay.umj.ac.id` | `/etc/letsencrypt/live/api-pay.umj.ac.id/` |
| Production | Dashboard | `pay.umj.ac.id` | `/etc/letsencrypt/live/pay.umj.ac.id/` |
| Sandbox | Gateway API | `api-pay-dev.umj.ac.id` | `/etc/letsencrypt/live/api-pay-dev.umj.ac.id/` |
| Sandbox | Dashboard | `sandbox-pay.umj.ac.id` | `/etc/letsencrypt/live/sandbox-pay.umj.ac.id/` |

Persyaratan jaringan:

- DNS A/AAAA keempat domain harus mengarah ke host yang benar (atau ke reverse proxy/CDN yang disetujui) sebelum Certbot dijalankan.
- Port masuk publik: `80/tcp` dan `443/tcp` saja. Port `22/tcp` dibatasi ke IP admin/bastion.
- Port `3306/tcp` MariaDB **hanya listen di localhost** dan tidak boleh dibuka ke publik.
- Server harus dapat menjangkau dirinya sendiri melalui `APP_URL` HTTPS (hairpin/loopback) karena Gateway melakukan self-call ke `APP_URL/oauth/token` saat menerbitkan token client. Jika host tidak bisa menjangkau domain publiknya sendiri, token client akan gagal dengan HTTP 503.
- Egress production yang dibutuhkan:

  | Tujuan | Port | Kegunaan |
  |---|---|---|
  | URL webhook client yang sudah approved | TCP 443 | Pengiriman webhook (eksternal, harus lolos `NotifyUrlPolicy`) |
  | `https://sandbox-pay.umj.ac.id` | TCP 443 | Bridge production → sandbox (handoff prepare dan outbox event) |
  | Endpoint bank H2H production | Port yang ditetapkan kontrak bank (utamakan HTTPS 443) | Komunikasi bank |
  | Provider SMTP production | TCP 587/465 sesuai provider | Email OTP, reset password, notifikasi akun |
  | Repository package (APT/Composer/npm) | TCP 443 | Hanya saat maintenance/deploy |
  | DNS resolver | UDP/TCP 53 | Resolusi domain |

- **Gate T-61 (wajib production):** firewall/egress harus mencegah koneksi webhook mencapai loopback, link-local, metadata service (`169.254.169.254`), dan jaringan internal/privat. Validasi DNS di aplikasi saja tidak cukup untuk mencegah DNS rebinding. Implementasi dan bukti verifikasi egress mengikuti prosedur T-61/T-89.
- Jika server berada di belakang Cloudflare/reverse proxy, gunakan mode SSL **Full (Strict)** di Cloudflare, pastikan origin hanya menerima koneksi dari Cloudflare atau lindungi origin, dan atur real IP di Nginx (lihat Bagian 7.6). Jangan mengandalkan header `X-Forwarded-For` tanpa konfigurasi trusted proxy/real IP.

### 2.6 Queue, Worker, dan Scheduler

| Host/Aplikasi | Tabel queue | Nama queue | Systemd service | Fungsi |
|---|---|---|---|---|
| Production Gateway | `jobs` | `default` | `payment-gateway-queue-default.service` | Webhook client (`SendClientNotify`) |
| Production Gateway | `jobs` | `sso-sync` | `payment-gateway-queue-sso.service` | Outbox event production → sandbox |
| Production Dashboard | `dashboard_jobs` | `dashboard-mail` | `dashboard-payment-queue-mail.service` | Email OTP, reset password, verifikasi email |
| Production Dashboard | `dashboard_jobs` | `sso-sync` | `dashboard-payment-queue-sso.service` | Outbox logout/password production → sandbox |
| Sandbox Gateway | `jobs` | `default` | `payment-gateway-queue-default.service` | Webhook client sandbox |
| Sandbox Dashboard | `dashboard_jobs` | `dashboard-mail` | `dashboard-payment-queue-mail.service` | Email OTP/reset sandbox |

Catatan:

- Worker `sso-sync` hanya dijalankan di **production**. Sandbox tidak mengirim outbox balik ke production (`SANDBOX_BACKCHANNEL_ENABLED=false`), sehingga tidak memerlukan worker `sso-sync`.
- Scheduler hanya dibutuhkan di Dashboard: command terjadwal `dashboard:prune-auth-data` (harian). Gateway saat ini tidak mendefinisikan scheduled task.
- Semua worker dijalankan sebagai user `www-data` melalui systemd; jangan menjalankan worker sebagai `root`.
- Retry/backoff:
  - `SendClientNotify` memiliki 5 percobaan dengan backoff 10, 30, 60, 120 detik.
  - `SendSandboxSsoEvent` (Gateway dan Dashboard) memiliki 8 percobaan dengan backoff 60 detik hingga 86.400 detik dan status outbox `failed` setelah batas tercapai.
  - Email Dashboard memakai retry default worker; panduan memakai `--tries=3`.

### 2.7 Storage, Log, dan Backup

- Log aplikasi: `storage/logs/laravel-YYYY-MM-DD.log` (dengan `LOG_STACK=daily`, retensi 14 hari).
- Log Nginx: `/var/log/nginx/` dengan nama file per aplikasi/environment.
- Log worker: journald (`journalctl -u <service>`).
- Direktori backup lokal: `/var/backups/payment-gateway` (production) dan `/var/backups/payment-gateway-sandbox` (sandbox), permission ketat.
- Backup wajib mencakup seluruh database environment (tabel Gateway, auth Dashboard, sessions, cache, queue, tabel sandbox). Simpan juga salinan offsite terenkripsi.
- Rekomendasi retensi: minimal 14 backup harian dan 4 backup mingguan, ditambah backup sebelum setiap deploy production. Kebijakan final harus disetujui operator.
- Uji restore ke database sementara wajib dilakukan sebelum go-live production dan secara berkala setelahnya.
- File keypair dan `.env` tidak boleh ikut backup yang dapat diakses publik.

---

## 3. Gate Rilis dan Prasyarat

### 3.1 Gate Production

Production tidak boleh dibuka sebelum seluruh bukti berikut tersedia dan **GO eksplisit** diberikan. Beberapa gate merujuk checklist yang sudah ada:

- [ ] `dashboard-payment/docs/rollout/T-55-production-gate.md` sudah terisi bukti dan disetujui.
- [ ] `dashboard-payment/docs/runbook/PRODUCTION-RUNBOOK.md` sudah dibaca operator.
- [ ] DNS dan TLS keempat domain (production dan sandbox) valid; tidak ada mixed content.
- [ ] Provider/SMTP email production aktif dan teruji (bukan `log`, Mailpit, atau `array`), termasuk pengiriman OTP dan reset password.
- [ ] Gate egress production T-61 terverifikasi dengan bukti infrastruktur (bukan hanya test aplikasi).
- [ ] Backup production berhasil dibuat dan **restore-test** ke database sementara berhasil.
- [ ] Maintenance window production disetujui (waktu mulai/selesai, operator, kontak eskalasi).
- [ ] `php artisan dashboard:production-check` lulus di environment production final.
- [ ] Uji end-to-end Dashboard ↔ Gateway di sandbox lulus (kontrak sandbox/T-53), termasuk login, MFA OTP, provisioning, webhook, dan handoff.
- [ ] Status T-89/GO Payment Gateway production sudah disetujui.
- [ ] Review keamanan dan checklist rilis selesai.

### 3.2 Gate Sandbox

- [ ] DNS dan TLS `api-pay-dev.umj.ac.id` dan `sandbox-pay.umj.ac.id` valid.
- [ ] Database sandbox terpisah dari production dan bukan `payment_gateway_sandbox` (database test).
- [ ] `APP_KEY`, keypair assertion, bridge public key, dan service assertion keypair sandbox sudah terpasang.
- [ ] SMTP/mailer sandbox berfungsi untuk OTP/reset/verifikasi email sandbox.
- [ ] Kredensial bank sandbox/UAT tersedia bila alur H2H sandbox diuji.
- [ ] Queue worker sandbox (`default` dan `dashboard-mail`) berjalan.
- [ ] Platform admin sandbox dapat dibuat dan login.
- [ ] Smoke test sandbox lulus dan route sandbox terdaftar; route sandbox production tidak terdaftar.

### 3.3 Prasyarat Informasi yang Harus Disiapkan

Sebelum mulai, siapkan nilai berikut (simpan di secret manager, bukan di repository):

- URL repository Git dan akses deploy key/SSH untuk user `deploy`.
- Tag/commit rilis yang akan di-deploy (catat `git rev-parse HEAD`).
- Email operator untuk notifikasi Certbot.
- Password database production dan sandbox.
- Kredensial SMTP production dan sandbox.
- URL dan shared key H2H bank production/sandbox.
- Daftar `users.id` internal super-admin production untuk `DASHBOARD_ROOT_USER_IDS`.
- Keypair `APP_KEY`, Passport, assertion Dashboard, bridge production, dan service assertion sandbox.
- Kontak eskalasi dan jadwal maintenance window.

---

## 4. Persiapan Server dan Database

Langkah di bagian ini dijalankan di **kedua host** (production dan sandbox), kecuali disebutkan lain. Gunakan user dengan akses `sudo`.

### 4.1 Update OS, Timezone, dan Paket Dasar

```bash
sudo timedatectl set-timezone Asia/Jakarta
sudo timedatectl set-ntp true
timedatectl status

sudo apt update
sudo apt -y upgrade
sudo apt install -y \
  software-properties-common curl wget git unzip zip jq \
  ca-certificates gnupg lsb-release openssl \
  ufw nginx certbot
```

Pastikan clock tersinkron (kolom `System clock synchronized: yes`). Clock yang melenceng dapat membuat assertion JWT ditolak (`iat`/`nbf`/`exp`).

### 4.2 Instalasi PHP 8.4 + Ekstensi

Ubuntu 24.04 default dapat menyediakan PHP versi lain. Gunakan PPA Ondřej untuk PHP 8.4:

```bash
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y \
  php8.4-fpm php8.4-cli php8.4-common php8.4-mysql \
  php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip \
  php8.4-bcmath php8.4-intl php8.4-gd php8.4-opcache php8.4-sodium

sudo update-alternatives --set php /usr/bin/php8.4
php -v
php -m | sort
```

Aktifkan dan cek PHP-FPM:

```bash
sudo systemctl enable --now php8.4-fpm
sudo systemctl status php8.4-fpm --no-pager
ls -l /run/php/php8.4-fpm.sock
```

### 4.3 Instalasi MariaDB 11.4

Jika server belum memiliki MariaDB 11.4, tambahkan repository resmi MariaDB:

```bash
curl -LsS https://r.mariadb.com/downloads/mariadb_repo_setup -o /tmp/mariadb_repo_setup
# Periksa isi skrip terlebih dahulu, lalu jalankan:
less /tmp/mariadb_repo_setup
sudo bash /tmp/mariadb_repo_setup --mariadb-server-version=11.4

sudo apt update
sudo apt install -y mariadb-server mariadb-client
sudo systemctl enable --now mariadb
mariadb --version
```

Amankan instalasi database (interaktif; jawab sesuai kebijakan):

```bash
sudo mariadb-secure-installation
```

Pastikan MariaDB hanya listen lokal:

```bash
sudo ss -lntp | grep 3306
```

Hasil yang diharapkan menunjukkan `127.0.0.1:3306` (atau socket lokal), bukan `0.0.0.0:3306`.

### 4.4 Instalasi Node.js, npm, dan Composer

Node.js hanya diperlukan untuk build frontend Dashboard, tetapi dipasang di host yang menjalankan Dashboard (kedua host):

```bash
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
node -v
npm -v
```

Composer 2 dipasang dengan verifikasi checksum installer:

```bash
php -r "copy('https://getcomposer.org/installer', '/tmp/composer-setup.php');"
EXPECTED="$(curl -fsSL https://composer.github.io/installer.sig)"
ACTUAL="$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")"
[ "$EXPECTED" = "$ACTUAL" ] || { echo 'Checksum Composer tidak cocok'; exit 1; }
sudo php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
composer --version
```

### 4.5 Membuat User Deploy dan Struktur Direktori

Buat user `deploy` (tanpa password login; akses melalui SSH key operator):

```bash
sudo adduser --disabled-password --gecos "" --shell /bin/bash deploy
sudo install -d -o deploy -g deploy -m 700 /home/deploy/.ssh
# Tambahkan public key operator ke /home/deploy/.ssh/authorized_keys dengan permission 600.
# Contoh (ganti dengan public key operator):
# sudo -u deploy sh -c 'cat >> /home/deploy/.ssh/authorized_keys' <<< '<PUBLIC_KEY_OPERATOR>'
# sudo chmod 600 /home/deploy/.ssh/authorized_keys
```

Buat direktori aplikasi, webroot ACME, dan backup:

```bash
sudo install -d -o deploy -g www-data -m 750 /var/www/payment-gateway
sudo install -d -o deploy -g www-data -m 750 /var/www/dashboard-payment
sudo install -d -o root -g www-data -m 755 /var/www/letsencrypt
sudo install -d -o root -g root -m 700 /var/backups/payment-gateway
sudo install -d -o root -g root -m 700 /var/backups/payment-gateway-sandbox
```

Kebijakan permission aplikasi:

- File dan direktori aplikasi dimiliki `deploy:www-data`.
- PHP-FPM dan queue worker berjalan sebagai `www-data`.
- `.env` berada di root aplikasi (di luar `public/`), permission `640` (`deploy:www-data`).
- Direktori `storage/` dan `bootstrap/cache/` harus dapat ditulis group `www-data`.
- Private key Passport (`storage/oauth-private.key`) tidak boleh world-readable; jangan commit ke repository.

### 4.6 Membuat Database dan User Aplikasi

Jalankan di **host production** (gunakan password kuat dari secret manager):

```bash
sudo mariadb
```

```sql
CREATE DATABASE `payment_gateway`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'payment_gateway_app'@'127.0.0.1'
  IDENTIFIED BY '<PASSWORD_DB_PRODUCTION>';

GRANT ALL PRIVILEGES ON `payment_gateway`.* TO 'payment_gateway_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Jalankan di **host sandbox** (nama database harus berbeda dari production dan database test):

```bash
sudo mariadb
```

```sql
CREATE DATABASE `payment_gateway_client_sandbox`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'payment_gateway_sandbox_app'@'127.0.0.1'
  IDENTIFIED BY '<PASSWORD_DB_SANDBOX>';

GRANT ALL PRIVILEGES ON `payment_gateway_client_sandbox`.* TO 'payment_gateway_sandbox_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Jika user sudah ada dan hanya perlu mengganti password, gunakan `ALTER USER 'user'@'127.0.0.1' IDENTIFIED BY '<PASSWORD_BARU>';` alih-alih `CREATE USER`.

Uji koneksi aplikasi (diminta password secara interaktif; jangan menulis password di command line history):

```bash
# Production host
mariadb -h 127.0.0.1 -u payment_gateway_app -p payment_gateway -e "SELECT DATABASE(), CURRENT_USER();"

# Sandbox host
mariadb -h 127.0.0.1 -u payment_gateway_sandbox_app -p payment_gateway_client_sandbox -e "SELECT DATABASE(), CURRENT_USER();"
```

Catatan guard reset sandbox:

- `SANDBOX_RESET_FORBIDDEN_DATABASES=payment_gateway,payment_gateway_sandbox` menolak `sandbox:reset` jika database target adalah database production atau database test.
- Jangan menambahkan nama database sandbox client ke daftar forbidden; jika ditambahkan, `sandbox:reset` akan selalu menolak.

### 4.7 Firewall Host dan Verifikasi Egress

Aktifkan UFW dengan hati-hati (pastikan akses SSH sudah diizinkan sebelum `enable`):

```bash
sudo ufw allow OpenSSH
# Batasi port SSH ke IP admin bila memungkinkan, misalnya:
# sudo ufw allow from <IP_ADMIN> to any port 22 proto tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
sudo ufw status verbose
```

Jangan membuka port `3306` ke publik. Jika memakai Cloudflare/reverse proxy, batasi port 80/443 hanya dari IP proxy sesuai kebijakan infrastruktur.

Egress webhook production (T-61) harus diatur di firewall jaringan/host atau security group, bukan hanya di kode aplikasi. Minimal:

- Koneksi keluar webhook hanya ke alamat publik pada port TCP 443; tidak boleh ke loopback, link-local, metadata, atau jaringan privat/internal.
- Server production harus dapat menjangkau `https://sandbox-pay.umj.ac.id` untuk bridge.
- Server harus dapat menjangkau URL bank H2H dan SMTP yang disetujui.
- Dokumentasikan bukti pengujian egress (tanggal, penguji, target, hasil) untuk gate T-61/T-89.

Verifikasi dasar yang dapat dijalankan dari server production setelah sandbox aktif:

```bash
curl -fsS -o /dev/null -w "sandbox_up=%{http_code}\n" https://api-pay-dev.umj.ac.id/up
curl -fsS -o /dev/null -w "sandbox_dashboard=%{http_code}\n" https://sandbox-pay.umj.ac.id/up
```

---

## 5. Manajemen Key dan Secret

### 5.1 Inventaris Key

| Key/Secret | Dibuat untuk | Private disimpan di | Public/diverifikasi di | Keterangan |
|---|---|---|---|---|
| `APP_KEY` | Gateway production, Gateway sandbox, Dashboard production, Dashboard sandbox | `.env`/secret manager masing-masing aplikasi | — | Empat nilai berbeda; jangan berbagi antar environment/aplikasi |
| Passport OAuth keypair | Gateway production dan Gateway sandbox | `storage/oauth-private.key` (atau env `PASSPORT_PRIVATE_KEY`) | `storage/oauth-public.key` (atau env `PASSPORT_PUBLIC_KEY`) | Satu keypair per environment Gateway |
| Dashboard assertion keypair | Dashboard production dan Dashboard sandbox | `DASHBOARD_ASSERTION_PRIVATE_KEYS` Dashboard | `DASHBOARD_ASSERTION_PUBLIC_KEYS` Gateway | `kid` aktif: `DASHBOARD_ASSERTION_ACTIVE_KID` |
| Bridge production → sandbox keypair | Production (Dashboard + Gateway) | `SANDBOX_BRIDGE_PRIVATE_KEYS` di Dashboard production **dan** Gateway production | `SSO_BRIDGE_PUBLIC_KEYS` di Dashboard sandbox | Satu keypair yang sama untuk kedua aplikasi production; public key hanya di sandbox |
| Service assertion sandbox keypair | Dashboard sandbox | `SANDBOX_SERVICE_PRIVATE_KEYS` di Dashboard sandbox | `SANDBOX_SERVICE_PUBLIC_KEYS` di Gateway sandbox | `kid` aktif: `SANDBOX_SERVICE_ACTIVE_KID` |
| DB password | Masing-masing environment | `.env` Gateway + Dashboard di environment tersebut | — | Satu DB user per environment untuk kedua aplikasi |
| SMTP credential | Dashboard production dan Dashboard sandbox | `.env` Dashboard | — | Tidak perlu dipasang di Gateway |
| H2H bank credential | Gateway production dan Gateway sandbox | `.env` Gateway | — | `H2H_BMS_API_URL`, `H2H_BMS_API_SECRET` |
| `DASHBOARD_ROOT_USER_IDS` | Production Gateway + Dashboard | `.env` production | — | Daftar ID user internal `super-admin` aktif; wajib production |

Semua keypair RSA menggunakan minimal 2048-bit. Untuk key map JSON di `.env`, gunakan **single quote** di sekeliling JSON agar escape `\n` tidak diubah oleh parser `.env` sebelum JSON di-decode. Contoh format (hanya placeholder):

```dotenv
DASHBOARD_ASSERTION_ACTIVE_KID=dashboard-prod-202612
DASHBOARD_ASSERTION_PRIVATE_KEYS='{"dashboard-prod-202612":"-----BEGIN PRIVATE KEY-----\n<ISI_PRIVATE_KEY>\n-----END PRIVATE KEY-----\n"}'
DASHBOARD_ASSERTION_PUBLIC_KEYS='{"dashboard-prod-202612":"-----BEGIN PUBLIC KEY-----\n<ISI_PUBLIC_KEY>\n-----END PUBLIC KEY-----\n"}'
```

Jangan pernah menaruh private key di repository, `.env.example`, log, screenshot, tiket, atau chat.

### 5.2 APP_KEY per Aplikasi dan Environment

Buat empat `APP_KEY` terpisah. Contoh di host production Gateway (lakukan hal yang sama di host/aplikasi lain):

```bash
# Jalankan sebagai deploy di direktori aplikasi setelah code dan vendor tersedia
cd /var/www/payment-gateway
php artisan key:generate --show
```

Simpan nilai output ke secret manager dengan nama yang jelas, misalnya:

- `APP_KEY_GATEWAY_PRODUCTION`
- `APP_KEY_GATEWAY_SANDBOX`
- `APP_KEY_DASHBOARD_PRODUCTION`
- `APP_KEY_DASHBOARD_SANDBOX`

Lalu tulis ke `.env`:

```dotenv
APP_KEY=base64:<HASIL_KEY_GENERATE>
```

Alternatif untuk bootstrap awal: `php artisan key:generate --force` menulis langsung ke `.env`; setelah itu segera salin nilainya ke secret manager. Jangan menggunakan key yang sama di dua environment.

Catatan rotasi: `APP_PREVIOUS_KEYS` dapat dipakai Laravel untuk mendukung dekripsi data lama saat rotasi `APP_KEY`. Rotasi `APP_KEY` tidak boleh dilakukan tanpa rencana dampak terhadap data terenkripsi, session, dan cookie; ikuti change request terpisah.

### 5.3 Passport OAuth Keypair Gateway

Lakukan di masing-masing host Gateway (production dan sandbox) setelah `.env` dan vendor tersedia:

```bash
cd /var/www/payment-gateway
php artisan passport:keys --length=4096
```

Perilaku:

- Menulis `storage/oauth-private.key` dan `storage/oauth-public.key`.
- Tanpa `--force`, command menolak menimpa key yang sudah ada.
- Biarkan `PASSPORT_PRIVATE_KEY=` dan `PASSPORT_PUBLIC_KEY=` kosong di `.env` jika memakai file (default Passport). Jika kebijakan secret manager mewajibkan nilai di env, isi kedua variabel dengan isi file secara aman dan pastikan Permission tetap ketat.
- Setelah deploy selesai, pastikan permission file hanya dapat dibaca owner/group aplikasi:

```bash
sudo chown deploy:www-data /var/www/payment-gateway/storage/oauth-private.key /var/www/payment-gateway/storage/oauth-public.key
sudo chmod 640 /var/www/payment-gateway/storage/oauth-private.key
sudo chmod 640 /var/www/payment-gateway/storage/oauth-public.key
```

- Jangan gunakan `passport:keys --force` pada rilis biasa. Rotasi Passport key akan membuat token OAuth lama tidak valid dan harus direncanakan (klien perlu meminta token baru). Backup key lama sebelum rotasi.

Passport OAuth client untuk tenant **tidak** dibuat dengan `passport:client --client` secara manual. Gunakan provisioning melalui Dashboard agar OAuth client, organisasi, referral parent, dan `code_referal` konsisten. `passport:client --client` hanya untuk kebutuhan teknis internal yang disetujui.

### 5.4 Dashboard Assertion Keypair

Ada dua keypair assertion Dashboard terpisah: production dan sandbox.

**Production** — jalankan di host production Dashboard sebagai user `deploy`:

```bash
install -d -m 700 /home/deploy/.deployment-keys
cd /var/www/dashboard-payment
php artisan dashboard:generate-assertion-key \
  --kid=dashboard-prod-202612 \
  --bits=2048 \
  --private-out=/home/deploy/.deployment-keys/dashboard-prod-202612-private.pem \
  --public-out=/home/deploy/.deployment-keys/dashboard-prod-202612-public.pem
```

**Sandbox** — jalankan di host sandbox Dashboard sebagai user `deploy`:

```bash
install -d -m 700 /home/deploy/.deployment-keys
cd /var/www/dashboard-payment
php artisan dashboard:generate-assertion-key \
  --kid=dashboard-sandbox-202612 \
  --bits=2048 \
  --private-out=/home/deploy/.deployment-keys/dashboard-sandbox-202612-private.pem \
  --public-out=/home/deploy/.deployment-keys/dashboard-sandbox-202612-public.pem
```

Command menampilkan tiga baris yang siap disalin (output berisi private key — jalankan di terminal aman yang tidak merekam log):

```text
DASHBOARD_ASSERTION_ACTIVE_KID=...
DASHBOARD_ASSERTION_PRIVATE_KEYS='...'
DASHBOARD_ASSERTION_PUBLIC_KEYS='...'
```

Pemetaannya:

| Output command | Tujuan |
|---|---|
| `DASHBOARD_ASSERTION_ACTIVE_KID` | `.env` Dashboard environment yang sama |
| `DASHBOARD_ASSERTION_PRIVATE_KEYS` | `.env` Dashboard environment yang sama (secret) |
| `DASHBOARD_ASSERTION_PUBLIC_KEYS` | `.env` Gateway environment yang sama (bukan private key) |

Nilai issuer/audience assertion Dashboard:

| Environment | `DASHBOARD_ASSERTION_ISSUER` | `DASHBOARD_ASSERTION_AUDIENCE` |
|---|---|---|
| Production | `dashboard-payment` (samakan dengan nilai production existing bila berbeda) | `payment-gateway` (samakan dengan nilai production existing bila berbeda) |
| Sandbox | `dashboard-payment-sandbox` | `payment-gateway-sandbox` |

Issuer dan audience harus sama persis antara Dashboard dan Gateway pada environment yang sama. Nilai sandbox yang berbeda dari production membantu mencegah kebingungan operasional; pemisahan kriptografis tetap dijamin oleh keypair yang berbeda.

File keypair disimpan di `/home/deploy/.deployment-keys/` (di luar web root dan repository). Setelah nilai dimasukkan ke secret manager dan `.env`, file private key boleh dihapus atau dipertahankan dengan permission `600`; jangan commit atau menaruh private key di `public/`. Runbook lama memakai `storage/app/keys/` sebagai contoh path; jika memilih path tersebut, pastikan permission ketat dan file tidak ikut backup longgar.

### 5.5 Bridge Keypair Production → Sandbox dan Service Assertion Sandbox

Kedua keypair ini tidak memiliki command Artisan khusus; gunakan OpenSSL dan `jq`. Jalankan di terminal aman (bisa di laptop operator yang aman atau di host terbatas), **bukan** di dalam repository aplikasi.

```bash
umask 077
mkdir -p ~/deployment-keys
cd ~/deployment-keys
```

**Bridge production → sandbox** (contoh `kid`: `bridge-prod-202612`):

```bash
KID=bridge-prod-202612
openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out "$KID-private.pem"
openssl pkey -in "$KID-private.pem" -pubout -out "$KID-public.pem"

jq -Rs --arg kid "$KID" '{($kid): .}' "$KID-private.pem" > "$KID-private.json"
jq -Rs --arg kid "$KID" '{($kid): .}' "$KID-public.pem" > "$KID-public.json"

# Menampilkan baris siap tempel ke secret manager/.env (mengandung secret; hati-hati)
printf "SANDBOX_BRIDGE_PRIVATE_KEYS='%s'\n" "$(cat "$KID-private.json")"
printf "SSO_BRIDGE_PUBLIC_KEYS='%s'\n" "$(cat "$KID-public.json")"
```

**Service assertion sandbox** Dashboard → Gateway (contoh `kid`: `service-sandbox-202612`):

```bash
KID=service-sandbox-202612
openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out "$KID-private.pem"
openssl pkey -in "$KID-private.pem" -pubout -out "$KID-public.pem"

jq -Rs --arg kid "$KID" '{($kid): .}' "$KID-private.pem" > "$KID-private.json"
jq -Rs --arg kid "$KID" '{($kid): .}' "$KID-public.pem" > "$KID-public.json"

printf "SANDBOX_SERVICE_PRIVATE_KEYS='%s'\n" "$(cat "$KID-private.json")"
printf "SANDBOX_SERVICE_PUBLIC_KEYS='%s'\n" "$(cat "$KID-public.json")"
```

Pemetaan variabel:

| Keypair | Private key dipasang di | Public key dipasang di | Nilai aktif/issuer/audience |
|---|---|---|---|
| Bridge production → sandbox | `.env` **Production Dashboard** dan **Production Gateway**: `SANDBOX_BRIDGE_PRIVATE_KEYS` | `.env` **Sandbox Dashboard**: `SSO_BRIDGE_PUBLIC_KEYS` | `SANDBOX_BRIDGE_ACTIVE_KID=<kid>` di kedua aplikasi production; `SANDBOX_BRIDGE_ISSUER=https://pay.umj.ac.id`; `SANDBOX_BACKCHANNEL_AUDIENCE=sandbox-dashboard-internal` di production Dashboard, production Gateway, dan sandbox Dashboard |
| Service assertion sandbox | `.env` **Sandbox Dashboard**: `SANDBOX_SERVICE_PRIVATE_KEYS` | `.env` **Sandbox Gateway**: `SANDBOX_SERVICE_PUBLIC_KEYS` | `SANDBOX_SERVICE_ACTIVE_KID=<kid>` di Sandbox Dashboard; `SANDBOX_SERVICE_ASSERTION_ISSUER=sandbox-dashboard`; `SANDBOX_SERVICE_ASSERTION_AUDIENCE=sandbox-gateway-internal` di Dashboard dan Gateway sandbox |

Catatan:

- Bridge private key **tidak boleh** ada di sandbox. Service private key **tidak boleh** ada di production atau Gateway sandbox.
- `SANDBOX_BRIDGE_ISSUER` harus persis `https://pay.umj.ac.id` (tanpa trailing slash) sesuai URL Portal Production.
- Jangan menyalin file JSON dari `~/deployment-keys` ke repository. Simpan ke secret manager, lalu hapus file lokal aman setelah tidak diperlukan.

### 5.6 `DASHBOARD_ROOT_USER_IDS` (Production)

Production membutuhkan daftar `users.id` internal `super-admin` yang aktif. Ambil dari database production:

```bash
sudo mariadb payment_gateway -e "SELECT id, email, role, account_type, status FROM users WHERE account_type='internal' AND role='super-admin' AND status='active' ORDER BY id;"
```

Masukkan ID yang disetujui (pisahkan koma, tanpa spasi) ke **kedua** `.env` production:

```dotenv
DASHBOARD_ROOT_USER_IDS=1,2
```

- Jika daftar kosong/tidak valid, proteksi root bersifat fail-closed dan pengelolaan role internal dapat tertutup.
- Jangan mengosongkan daftar root production tanpa prosedur darurat yang disetujui.
- Untuk sandbox, biarkan `DASHBOARD_ROOT_USER_IDS=` kosong; platform admin sandbox dibuat dengan command khusus (Bagian 10).
- Jika database production baru belum memiliki akun internal super-admin, pembuatan akun awal harus melalui prosedur DBA/change request yang disetujui dan tercatat. Jangan membuat akun production melalui seeder development.

### 5.7 Prosedur Rotasi Key

Prinsip umum rotasi: **tambahkan key baru → aktifkan penandatanganan dengan key baru → verifikasi → hapus key lama setelah masa overlap**. Semua perubahan `.env` diikuti `php artisan config:cache`, reload PHP-FPM, dan `php artisan queue:restart` pada aplikasi yang terpengaruh.

#### Rotasi Dashboard Assertion Key

1. Generate keypair baru dengan `kid` baru di Dashboard environment terkait (Bagian 5.4).
2. Tambahkan public key baru ke `DASHBOARD_ASSERTION_PUBLIC_KEYS` di Gateway environment tersebut (pertahankan key lama). Reload Gateway.
3. Tambahkan private key baru ke `DASHBOARD_ASSERTION_PRIVATE_KEYS` di Dashboard (pertahankan key lama), ubah `DASHBOARD_ASSERTION_ACTIVE_KID` ke `kid` baru. Reload Dashboard.
4. Verifikasi request Dashboard → Gateway berhasil dan `dashboard:production-check` lulus (production).
5. Setelah seluruh trafik memakai key baru dan masa assertion maksimum (60 detik) + clock skew (5 detik) terlewati, hapus key lama dari kedua sisi.
6. Jika private key bocor: cabut public key lama dari Gateway **segera** tanpa masa overlap, ganti private key Dashboard, reload, dan catat insiden.

Detail tambahan: `dashboard-payment/docs/runbook/PRODUCTION-RUNBOOK.md`.

#### Rotasi Bridge Key Production → Sandbox

1. Generate keypair bridge baru dengan `kid` baru.
2. Tambahkan public key baru ke `SSO_BRIDGE_PUBLIC_KEYS` di Sandbox Dashboard (pertahankan key lama). Reload PHP-FPM sandbox.
3. Tambahkan private key baru ke `SANDBOX_BRIDGE_PRIVATE_KEYS` di Production Dashboard **dan** Production Gateway (pertahankan key lama), ubah `SANDBOX_BRIDGE_ACTIVE_KID` di keduanya ke `kid` baru. Reload kedua aplikasi production dan restart worker `sso-sync`.
4. Verifikasi handoff production → sandbox dan event outbox berhasil.
5. Setelah masa assertion maksimum + skew terlewati, hapus key lama di production dan sandbox.

#### Rotasi Service Assertion Sandbox

1. Generate keypair service baru dengan `kid` baru.
2. Tambahkan public key baru ke `SANDBOX_SERVICE_PUBLIC_KEYS` di Sandbox Gateway (pertahankan key lama). Reload Gateway sandbox.
3. Tambahkan private key baru ke `SANDBOX_SERVICE_PRIVATE_KEYS` di Sandbox Dashboard (pertahankan key lama), ubah `SANDBOX_SERVICE_ACTIVE_KID` ke `kid` baru. Reload Dashboard sandbox.
4. Verifikasi alur internal SSO (tenant ensure/user ensure) dan halaman Sandbox Links berhasil.
5. Setelah masa assertion maksimum + skew terlewati, hapus key lama.

#### Rotasi `APP_KEY` dan Passport Key

- `APP_KEY`: gunakan `APP_PREVIOUS_KEYS` bila perlu membaca data lama; rotasi berdampak pada session/cookie/data terenkripsi. Harus melalui change request dan backup.
- Passport key: `passport:keys --force` setelah backup key lama; semua access token lama menjadi tidak valid. Umumkan ke klien dan siapkan jendela pemeliharaan bila diperlukan.

---

## 6. Konfigurasi Environment (.env)

### 6.1 Aturan Umum

- File `.env` berada di root aplikasi (`/var/www/payment-gateway/.env` atau `/var/www/dashboard-payment/.env`), bukan di `public/`.
- Salin dari `.env.example` hanya saat instalasi pertama: `cp .env.example .env`, lalu isi nilainya dari secret manager.
- Permission `.env`: `640`, owner `deploy`, group `www-data`. Jangan commit `.env`.
- Semua environment: `APP_DEBUG=false`, `APP_ENV=production` atau `sandbox`, `APP_URL` HTTPS tanpa trailing slash.
- Nilai map JSON (`*_KEYS`) ditulis dalam single quote di `.env` seperti contoh Bagian 5.1.
- Setelah mengubah `.env` atau key, jalankan di aplikasi terkait:

```bash
php artisan config:cache
```

Lalu (sebagai root) `sudo systemctl reload php8.4-fpm`, dan (sebagai deploy) `php artisan queue:restart`. Worker akan restart otomatis melalui systemd. Tanpa `config:cache`/reload, proses lama dapat terus memakai konfigurasi lama.

- Variabel standar lain yang tidak tercantum di tabel mengikuti `.env.example`; jangan menyalin nilai development ke production/sandbox.
- Hindari menjalankan `php artisan config:show` pada file config yang memuat key map (misalnya `sandbox`, `gateway`, `services`) karena dapat mencetak private key/secret ke terminal atau log. Gunakan `php artisan about --only=environment` untuk memeriksa environment tanpa membocorkan key.

### 6.2 Gateway Production

File: `/var/www/payment-gateway/.env` di host production.

| Variabel | Nilai | Catatan |
|---|---|---|
| `APP_NAME` | `"Payment Gateway"` | Nama tampilan |
| `APP_ENV` | `production` | Wajib |
| `APP_KEY` | `<APP_KEY_GATEWAY_PRODUCTION>` | Base64 key dari secret manager |
| `APP_DEBUG` | `false` | Wajib |
| `APP_URL` | `https://api-pay.umj.ac.id` | Harus dapat dijangkau dari server sendiri |
| `APP_TIMEZONE` | `Asia/Jakarta` | Harus konsisten dengan Dashboard |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | `en` / `en` | Default aman |
| `LOG_CHANNEL` / `LOG_STACK` / `LOG_DAILY_DAYS` / `LOG_LEVEL` | `stack` / `daily` / `14` / `warning` | Log harian; naikkan sementara saat investigasi |
| `DB_CONNECTION` | `mariadb` | Driver MariaDB |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | Database lokal |
| `DB_DATABASE` | `payment_gateway` | Database production bersama |
| `DB_USERNAME` | `payment_gateway_app` | User DB production |
| `DB_PASSWORD` | `<PASSWORD_DB_PRODUCTION>` | Secret manager |
| `CACHE_STORE` | `database` | Wajib untuk replay protection assertion |
| `CACHE_PREFIX` | `payment_gateway_` | Unik di database cache bersama |
| `SESSION_DRIVER` | `database` | |
| `SESSION_LIFETIME` | `120` | |
| `SESSION_COOKIE` | `payment_gateway_session` | Berbeda dari cookie Dashboard |
| `SESSION_DOMAIN` | `null` | Host-only; jangan `.umj.ac.id` |
| `SESSION_SECURE_COOKIE` | `true` | Wajib HTTPS |
| `SESSION_SAME_SITE` | `lax` | Default |
| `QUEUE_CONNECTION` | `database` | |
| `DB_QUEUE_TABLE` | `jobs` | Tabel queue Gateway |
| `DB_QUEUE_RETRY_AFTER` | `120` | Harus lebih besar dari timeout worker (60 detik) |
| `BROADCAST_CONNECTION` | `log` | |
| `FILESYSTEM_DISK` | `local` | |
| `PASSPORT_PRIVATE_KEY` / `PASSPORT_PUBLIC_KEY` | kosong | Kosongkan jika memakai file `storage/oauth-private.key` dan `storage/oauth-public.key` |
| `DASHBOARD_ASSERTION_ISSUER` | `dashboard-payment` | Harus sama dengan Dashboard production |
| `DASHBOARD_ASSERTION_AUDIENCE` | `payment-gateway` | Harus sama dengan Dashboard production |
| `DASHBOARD_ASSERTION_PUBLIC_KEYS` | `'<JSON_PUBLIC_KEY_DASHBOARD_PRODUCTION>'` | Public key assertion Dashboard production |
| `DASHBOARD_ROOT_USER_IDS` | `<ID_ROOT_1,ID_ROOT_2>` | Sama dengan Dashboard production |
| `H2H_BMS_API_URL` | `<URL_API_BANK_PRODUCTION>` | Dari bank/ops |
| `H2H_BMS_API_SECRET` | `<SECRET_H2H_PRODUCTION>` | Secret manager |
| `SANDBOX_ENABLED` | `false` | Wajib; route sandbox tidak terdaftar |
| `SANDBOX_PORTAL_URL` | `https://sandbox-pay.umj.ac.id` | Target bridge production → sandbox |
| `SANDBOX_BACKCHANNEL_ENABLED` | `true` | Mengaktifkan outbox event ke sandbox |
| `SANDBOX_BRIDGE_ISSUER` | `https://pay.umj.ac.id` | Harus sama persis dengan Portal Production |
| `SANDBOX_BACKCHANNEL_AUDIENCE` | `sandbox-dashboard-internal` | Default |
| `SANDBOX_BRIDGE_ACTIVE_KID` | `<BRIDGE_PROD_KID>` | `kid` aktif bridge production |
| `SANDBOX_BRIDGE_PRIVATE_KEYS` | `'<JSON_PRIVATE_KEY_BRIDGE_PRODUCTION>'` | Private key bridge production (secret) |
| `SANDBOX_BACKCHANNEL_TIMEOUT_SECONDS` | `2` | Timeout best-effort |
| `SANDBOX_SERVICE_ASSERTION_ISSUER` | `sandbox-dashboard` | Tidak dipakai di production; biarkan default aman |
| `SANDBOX_SERVICE_ASSERTION_AUDIENCE` | `sandbox-gateway-internal` | Tidak dipakai di production; biarkan default aman |
| `SANDBOX_SERVICE_PUBLIC_KEYS` | `{}` | Tidak dipakai di production |
| `SANDBOX_WEBHOOK_TEST_RATE_LIMIT_PER_MINUTE` | `10` | Default aman |
| `SANDBOX_RESET_FORBIDDEN_DATABASES` | `payment_gateway,payment_gateway_sandbox` | Guard database |
| `WEBHOOK_TEST_RECEIVER_ENABLED` | `false` | Jangan aktifkan di production kecuali prosedur pengujian resmi |

Catatan Gateway production:

- Gateway tidak mengirim email transaksi; `MAIL_*` bukan konfigurasi kritis. Biarkan default atau arahkan ke SMTP bila suatu saat diperlukan.
- Rate limit token/revoke/purge client memakai default `CLIENT_*` bila tidak diubah. Ubah hanya dengan persetujuan kapasitas.
- `P2K_API_URL` hanya diisi jika integrasi terkait masih dipakai.

### 6.3 Dashboard Production

File: `/var/www/dashboard-payment/.env` di host production.

| Variabel | Nilai | Catatan |
|---|---|---|
| `APP_NAME` | `"Dashboard Payment"` | |
| `APP_ENV` | `production` | Wajib untuk `dashboard:production-check` |
| `APP_KEY` | `<APP_KEY_DASHBOARD_PRODUCTION>` | Berbeda dari Gateway |
| `APP_DEBUG` | `false` | Wajib |
| `APP_URL` | `https://pay.umj.ac.id` | |
| `APP_TIMEZONE` | `Asia/Jakarta` | Samakan dengan Gateway |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | `en` / `en` | Default |
| `LOG_CHANNEL` / `LOG_STACK` / `LOG_DAILY_DAYS` / `LOG_LEVEL` | `stack` / `daily` / `14` / `warning` | |
| `DB_CONNECTION` | `mariadb` | |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | |
| `DB_DATABASE` | `payment_gateway` | Database production bersama |
| `DB_USERNAME` | `payment_gateway_app` | User DB yang sama dengan Gateway production |
| `DB_PASSWORD` | `<PASSWORD_DB_PRODUCTION>` | Sama dengan Gateway production |
| `PAYMENT_GATEWAY_BASE_URL` | `https://api-pay.umj.ac.id` | Wajib HTTPS |
| `PAYMENT_GATEWAY_TIMEOUT` | `15` | Default |
| `PAYMENT_GATEWAY_CONNECT_TIMEOUT` | `5` | Default |
| `PAYMENT_GATEWAY_GET_ATTEMPTS` | `2` | Default |
| `PAYMENT_GATEWAY_RETRY_DELAY_MS` | `100` | Default |
| `DASHBOARD_ASSERTION_ACTIVE_KID` | `<DASHBOARD_PROD_KID>` | `kid` aktif Dashboard production |
| `DASHBOARD_ASSERTION_PRIVATE_KEYS` | `'<JSON_PRIVATE_KEY_DASHBOARD_PRODUCTION>'` | Secret |
| `DASHBOARD_ASSERTION_ISSUER` | `dashboard-payment` | Sama dengan Gateway production |
| `DASHBOARD_ASSERTION_AUDIENCE` | `payment-gateway` | Sama dengan Gateway production |
| `DASHBOARD_ASSERTION_TTL_SECONDS` | `60` | Valid 1–60; production check memeriksa |
| `DASHBOARD_ROOT_USER_IDS` | `<ID_ROOT_1,ID_ROOT_2>` | Sama dengan Gateway production |
| `SESSION_DRIVER` | `database` | Wajib |
| `SESSION_LIFETIME` | `30` | Default idle timeout aplikasi |
| `SESSION_COOKIE` | `payment_dashboard_session` | Unik, host-only |
| `SESSION_DOMAIN` | `null` | Jangan `.umj.ac.id` |
| `SESSION_SECURE_COOKIE` | `true` | Wajib |
| `SESSION_SAME_SITE` | `lax` | Default |
| `CACHE_STORE` | `database` | Wajib untuk replay protection |
| `CACHE_PREFIX` | `payment_dashboard_` | Unik di database cache bersama |
| `QUEUE_CONNECTION` | `database` | Bukan `sync`/`null` |
| `DB_QUEUE_TABLE` | `dashboard_jobs` | **Wajib** agar worker Dashboard tidak bertabrakan dengan worker Gateway |
| `DASHBOARD_MAIL_QUEUE` | `dashboard-mail` | Nama queue email |
| `MAIL_MAILER` | `smtp` | Bukan `log`/`array`/`null` |
| `MAIL_SCHEME` | `smtp` | `smtp` untuk STARTTLS (587), `smtps` untuk 465; sesuaikan provider |
| `MAIL_HOST` | `<SMTP_HOST_PRODUCTION>` | Dari provider email |
| `MAIL_PORT` | `587` atau `465` | Sesuaikan provider |
| `MAIL_USERNAME` | `<SMTP_USERNAME_PRODUCTION>` | Secret manager |
| `MAIL_PASSWORD` | `<SMTP_PASSWORD_PRODUCTION>` | Secret manager |
| `MAIL_FROM_ADDRESS` | `no-reply@pay.umj.ac.id` | Harus alamat valid dan terdaftar di provider |
| `MAIL_FROM_NAME` | `"${APP_NAME}"` | |
| `DASHBOARD_EXPIRED_AUTH_GRACE_HOURS` | `24` | Minimal 24 |
| `DASHBOARD_LOGIN_ATTEMPTS_RETENTION_DAYS` | `90` | |
| `DASHBOARD_SECURITY_EVENTS_RETENTION_DAYS` | `180` | |
| `DASHBOARD_SANDBOX_E2E` | `false` | Jangan aktifkan di deployment |
| `SANDBOX_PORTAL_URL` | `https://sandbox-pay.umj.ac.id` | Target handoff/outbox ke sandbox |
| `SANDBOX_BACKCHANNEL_ENABLED` | `true` | Menampilkan tombol handoff untuk user eksternal yang eligible dan mengaktifkan outbox |
| `SANDBOX_BRIDGE_ISSUER` | `https://pay.umj.ac.id` | Sama dengan Gateway production |
| `SANDBOX_BACKCHANNEL_AUDIENCE` | `sandbox-dashboard-internal` | |
| `SANDBOX_BRIDGE_ACTIVE_KID` | `<BRIDGE_PROD_KID>` | Sama dengan Gateway production |
| `SANDBOX_BRIDGE_PRIVATE_KEYS` | `'<JSON_PRIVATE_KEY_BRIDGE_PRODUCTION>'` | Sama dengan Gateway production |
| `SANDBOX_BACKCHANNEL_TIMEOUT_SECONDS` | `2` | |
| `SANDBOX_BANNER_ENABLED` | `false` | Banner hanya untuk sandbox |
| `SSO_BRIDGE_PUBLIC_KEYS` | `{}` | Tidak dipakai untuk memverifikasi bridge di production |
| `SANDBOX_STATUS_ENDPOINT` | `/api/portal/sandbox/status` | Default |

Catatan Dashboard production:

- Jangan mengisi `SANDBOX_SERVICE_ACTIVE_KID`, `SANDBOX_SERVICE_PRIVATE_KEYS`, atau private key internal sandbox lain di production.
- `MAIL_*` harus memakai provider production nyata yang sudah diuji; `dashboard:production-check` menolak mailer `log`/`array`/`null` dan alamat `hello@example.com`.
- `DASHBOARD_ROOT_USER_IDS` harus menunjuk minimal satu akun internal `super-admin` aktif.

### 6.4 Gateway Sandbox

File: `/var/www/payment-gateway/.env` di host sandbox.

| Variabel | Nilai | Catatan |
|---|---|---|
| `APP_NAME` | `"Payment Gateway Sandbox"` | |
| `APP_ENV` | `sandbox` | Wajib |
| `APP_KEY` | `<APP_KEY_GATEWAY_SANDBOX>` | Berbeda dari production |
| `APP_DEBUG` | `false` | Wajib |
| `APP_URL` | `https://api-pay-dev.umj.ac.id` | Harus dapat dijangkau server sandbox sendiri |
| `APP_TIMEZONE` | `Asia/Jakarta` | Ikuti production |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | `en` / `en` | Default |
| `LOG_CHANNEL` / `LOG_STACK` / `LOG_DAILY_DAYS` / `LOG_LEVEL` | `stack` / `daily` / `14` / `info` | Boleh `debug` sementara saat investigasi |
| `DB_CONNECTION` | `mariadb` | |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | |
| `DB_DATABASE` | `payment_gateway_client_sandbox` | Database sandbox khusus; bukan `payment_gateway`, bukan `payment_gateway_sandbox` |
| `DB_USERNAME` | `payment_gateway_sandbox_app` | |
| `DB_PASSWORD` | `<PASSWORD_DB_SANDBOX>` | Secret manager |
| `CACHE_STORE` | `database` | |
| `CACHE_PREFIX` | `payment_gateway_sandbox_` | Unik |
| `SESSION_DRIVER` | `database` | |
| `SESSION_LIFETIME` | `120` | |
| `SESSION_COOKIE` | `sandbox_payment_gateway_session` | |
| `SESSION_DOMAIN` | `null` | Host-only |
| `SESSION_SECURE_COOKIE` | `true` | |
| `SESSION_SAME_SITE` | `lax` | |
| `QUEUE_CONNECTION` | `database` | |
| `DB_QUEUE_TABLE` | `jobs` | Tabel queue Gateway sandbox |
| `DB_QUEUE_RETRY_AFTER` | `120` | |
| `PASSPORT_PRIVATE_KEY` / `PASSPORT_PUBLIC_KEY` | kosong | Gunakan file Passport sandbox |
| `DASHBOARD_ASSERTION_ISSUER` | `dashboard-payment-sandbox` | Sama dengan Dashboard sandbox |
| `DASHBOARD_ASSERTION_AUDIENCE` | `payment-gateway-sandbox` | Sama dengan Dashboard sandbox |
| `DASHBOARD_ASSERTION_PUBLIC_KEYS` | `'<JSON_PUBLIC_KEY_DASHBOARD_SANDBOX>'` | Public key assertion Dashboard sandbox |
| `DASHBOARD_ROOT_USER_IDS` | kosong | Platform admin sandbox dibuat via command |
| `H2H_BMS_API_URL` | `<URL_API_BANK_SANDBOX_UAT>` | Sandbox/UAT bank |
| `H2H_BMS_API_SECRET` | `<SECRET_H2H_SANDBOX>` | Secret manager; jangan pakai credential production |
| `SANDBOX_ENABLED` | `true` | Wajib agar route sandbox terdaftar |
| `SANDBOX_SERVICE_ASSERTION_ISSUER` | `sandbox-dashboard` | |
| `SANDBOX_SERVICE_ASSERTION_AUDIENCE` | `sandbox-gateway-internal` | |
| `SANDBOX_SERVICE_PUBLIC_KEYS` | `'<JSON_PUBLIC_KEY_SERVICE_SANDBOX>'` | Public key service Dashboard sandbox |
| `SANDBOX_WEBHOOK_TEST_RATE_LIMIT_PER_MINUTE` | `10` | Rate limit dummy webhook per client |
| `SANDBOX_RESET_FORBIDDEN_DATABASES` | `payment_gateway,payment_gateway_sandbox` | Jangan masukkan nama database sandbox sendiri |
| `SANDBOX_PORTAL_URL` | `https://sandbox-pay.umj.ac.id` | URL Portal Sandbox |
| `SANDBOX_BACKCHANNEL_ENABLED` | `false` | Sandbox tidak mengirim outbox ke production |
| `SANDBOX_BACKCHANNEL_AUDIENCE` | `sandbox-dashboard-internal` | Default aman |
| `SANDBOX_BRIDGE_ISSUER` | kosong | Tidak dipakai di sandbox |
| `SANDBOX_BRIDGE_ACTIVE_KID` | kosong | Tidak dipakai di sandbox |
| `SANDBOX_BRIDGE_PRIVATE_KEYS` | `{}` | Jangan menaruh private key production di sandbox |
| `SANDBOX_BACKCHANNEL_TIMEOUT_SECONDS` | `2` | |
| `WEBHOOK_TEST_RECEIVER_ENABLED` | `false` | Aktifkan hanya bila prosedur pengujian resmi memerlukan |

Catatan Gateway sandbox:

- `NotifyUrlPolicy` di sandbox berjalan dengan aturan non-development: URL webhook wajib HTTPS (port default 443); HTTP tidak diizinkan.
- Route `/api/sandbox/*`, `/api/portal/sandbox/*`, dan `/api/internal/sso/*` hanya terdaftar bila `APP_ENV=sandbox` dan `SANDBOX_ENABLED=true`.
- `SANDBOX_RESET_FORBIDDEN_DATABASES` harus memuat `payment_gateway` dan `payment_gateway_sandbox`; jangan pernah menambahkan nama database sandbox client.

### 6.5 Dashboard Sandbox

File: `/var/www/dashboard-payment/.env` di host sandbox.

| Variabel | Nilai | Catatan |
|---|---|---|
| `APP_NAME` | `"Dashboard Payment Sandbox"` | |
| `APP_ENV` | `sandbox` | Wajib |
| `APP_KEY` | `<APP_KEY_DASHBOARD_SANDBOX>` | Berbeda dari production |
| `APP_DEBUG` | `false` | Wajib |
| `APP_URL` | `https://sandbox-pay.umj.ac.id` | |
| `APP_TIMEZONE` | `Asia/Jakarta` | Ikuti production |
| `LOG_CHANNEL` / `LOG_STACK` / `LOG_DAILY_DAYS` / `LOG_LEVEL` | `stack` / `daily` / `14` / `info` | |
| `DB_CONNECTION` | `mariadb` | |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | |
| `DB_DATABASE` | `payment_gateway_client_sandbox` | Sama dengan Gateway sandbox |
| `DB_USERNAME` | `payment_gateway_sandbox_app` | Sama dengan Gateway sandbox |
| `DB_PASSWORD` | `<PASSWORD_DB_SANDBOX>` | Sama dengan Gateway sandbox |
| `PAYMENT_GATEWAY_BASE_URL` | `https://api-pay-dev.umj.ac.id` | Wajib HTTPS |
| `PAYMENT_GATEWAY_TIMEOUT` / `PAYMENT_GATEWAY_CONNECT_TIMEOUT` | `15` / `5` | Default |
| `PAYMENT_GATEWAY_GET_ATTEMPTS` / `PAYMENT_GATEWAY_RETRY_DELAY_MS` | `2` / `100` | Default |
| `DASHBOARD_ASSERTION_ACTIVE_KID` | `<DASHBOARD_SANDBOX_KID>` | `kid` aktif Dashboard sandbox |
| `DASHBOARD_ASSERTION_PRIVATE_KEYS` | `'<JSON_PRIVATE_KEY_DASHBOARD_SANDBOX>'` | Secret; jangan ada di production |
| `DASHBOARD_ASSERTION_ISSUER` | `dashboard-payment-sandbox` | Sama dengan Gateway sandbox |
| `DASHBOARD_ASSERTION_AUDIENCE` | `payment-gateway-sandbox` | Sama dengan Gateway sandbox |
| `DASHBOARD_ASSERTION_TTL_SECONDS` | `60` | |
| `DASHBOARD_ROOT_USER_IDS` | kosong | Platform admin sandbox tidak memakai root production |
| `SESSION_DRIVER` | `database` | |
| `SESSION_LIFETIME` | `30` | |
| `SESSION_COOKIE` | `sandbox_payment_dashboard_session` | Unik, host-only |
| `SESSION_DOMAIN` | `null` | Jangan `.umj.ac.id` |
| `SESSION_SECURE_COOKIE` | `true` | |
| `SESSION_SAME_SITE` | `lax` | |
| `CACHE_STORE` | `database` | |
| `CACHE_PREFIX` | `payment_dashboard_sandbox_` | Unik |
| `QUEUE_CONNECTION` | `database` | |
| `DB_QUEUE_TABLE` | `dashboard_jobs` | Tabel queue Dashboard sandbox |
| `DASHBOARD_MAIL_QUEUE` | `dashboard-mail` | |
| `MAIL_MAILER` | `smtp` | Bukan `log`; mailer sandbox harus berfungsi untuk OTP/reset |
| `MAIL_SCHEME` / `MAIL_HOST` / `MAIL_PORT` | `<SMTP_SCHEME_SANDBOX>` / `<SMTP_HOST_SANDBOX>` / `<SMTP_PORT_SANDBOX>` | Gunakan kredensial sandbox, bukan production |
| `MAIL_USERNAME` / `MAIL_PASSWORD` | `<SMTP_USERNAME_SANDBOX>` / `<SMTP_PASSWORD_SANDBOX>` | Secret manager |
| `MAIL_FROM_ADDRESS` | `<ALAMAT_PENGIRIM_SANDBOX>` | Harus alamat valid yang disetujui |
| `MAIL_FROM_NAME` | `"${APP_NAME}"` | |
| `DASHBOARD_EXPIRED_AUTH_GRACE_HOURS` / `DASHBOARD_LOGIN_ATTEMPTS_RETENTION_DAYS` / `DASHBOARD_SECURITY_EVENTS_RETENTION_DAYS` | `24` / `90` / `180` | Default |
| `DASHBOARD_SANDBOX_E2E` | `false` | Bukan untuk deployment |
| `SANDBOX_BANNER_ENABLED` | `true` | Banner **SANDBOX** dan info reset |
| `SANDBOX_PORTAL_URL` | `https://sandbox-pay.umj.ac.id` | Dipakai membuat URL handoff sandbox |
| `SANDBOX_BACKCHANNEL_ENABLED` | `false` | Sandbox tidak mengirim outbox balik |
| `SANDBOX_BRIDGE_ISSUER` | `https://pay.umj.ac.id` | Issuer bridge production yang diverifikasi |
| `SANDBOX_BACKCHANNEL_AUDIENCE` | `sandbox-dashboard-internal` | |
| `SSO_BRIDGE_PUBLIC_KEYS` | `'<JSON_PUBLIC_KEY_BRIDGE_PRODUCTION>'` | Public key bridge production; bukan private key |
| `SANDBOX_BRIDGE_ACTIVE_KID` | kosong | Sandbox tidak menandatangani bridge |
| `SANDBOX_BRIDGE_PRIVATE_KEYS` | `{}` | Jangan menaruh private key bridge production di sandbox |
| `SANDBOX_BACKCHANNEL_TIMEOUT_SECONDS` | `2` | |
| `SANDBOX_SERVICE_ASSERTION_ISSUER` | `sandbox-dashboard` | |
| `SANDBOX_SERVICE_ASSERTION_AUDIENCE` | `sandbox-gateway-internal` | |
| `SANDBOX_SERVICE_ACTIVE_KID` | `<SERVICE_SANDBOX_KID>` | `kid` aktif service assertion sandbox |
| `SANDBOX_SERVICE_PRIVATE_KEYS` | `'<JSON_PRIVATE_KEY_SERVICE_SANDBOX>'` | Secret; jangan ada di production |
| `SANDBOX_STATUS_ENDPOINT` | `/api/portal/sandbox/status` | Relatif terhadap `PAYMENT_GATEWAY_BASE_URL` |

Catatan Dashboard sandbox:

- `SANDBOX_BACKCHANNEL_ENABLED=false` menonaktifkan pengiriman outbox dari sandbox, tetapi route internal penerima bridge tetap aktif dan memverifikasi request dengan `SSO_BRIDGE_PUBLIC_KEYS`.
- Jangan menyalin `DASHBOARD_ROOT_USER_IDS` production ke sandbox.
- Semua cookie session harus host-only (`SESSION_DOMAIN=null`) dan `Secure`.

---

## 7. Konfigurasi Nginx, TLS, dan Reverse Proxy

### 7.1 Prinsip

- Nginx melayani koneksi HTTPS (443), mengakhiri TLS, lalu meneruskan request PHP ke PHP-FPM melalui socket `/run/php/php8.4-fpm.sock`.
- Document root selalu direktori `public/` aplikasi, bukan root repository.
- Port 80 hanya untuk redirect ke HTTPS dan challenge ACME Let's Encrypt (`/.well-known/acme-challenge/`).
- Sertifikat dan konfigurasi final berbeda per host/domain. Template di bawah ditulis konkret untuk production; untuk sandbox lakukan substitusi sesuai tabel.
- Jangan menambahkan header CSP di Nginx untuk Dashboard karena CSP/nonce diatur middleware `SecurityHeaders` aplikasi. Cukup HSTS di Nginx; header keamanan lain sudah diatur aplikasi.
- `APP_URL` harus sama persis dengan domain HTTPS yang dilayani Nginx.

### 7.2 Mendapatkan Sertifikat TLS (Bootstrap ACME)

Pastikan layanan Nginx aktif:

```bash
sudo systemctl enable --now nginx
```

Jalankan langkah berikut di masing-masing host. Pastikan DNS domain sudah mengarah ke host/proxy yang benar dan port 80 dapat dijangkau Let's Encrypt.

Buat konfigurasi bootstrap sementara di **host production**:

```bash
sudo tee /etc/nginx/sites-available/acme-bootstrap.conf >/dev/null <<'EOF'
server {
    listen 80;
    listen [::]:80;
    server_name api-pay.umj.ac.id pay.umj.ac.id;

    location ^~ /.well-known/acme-challenge/ {
        root /var/www/letsencrypt;
        default_type "text/plain";
        try_files $uri =404;
    }

    location / {
        return 404;
    }
}
EOF

sudo rm -f /etc/nginx/sites-enabled/default
sudo ln -sf /etc/nginx/sites-available/acme-bootstrap.conf /etc/nginx/sites-enabled/acme-bootstrap.conf
sudo nginx -t
sudo systemctl reload nginx
```

Terbitkan sertifikat production:

```bash
sudo certbot certonly --webroot -w /var/www/letsencrypt \
  -d api-pay.umj.ac.id \
  --email <EMAIL_OPS> --agree-tos --no-eff-email

sudo certbot certonly --webroot -w /var/www/letsencrypt \
  -d pay.umj.ac.id \
  --email <EMAIL_OPS> --agree-tos --no-eff-email
```

Di **host sandbox**, lakukan hal yang sama dengan domain sandbox:

```bash
sudo tee /etc/nginx/sites-available/acme-bootstrap.conf >/dev/null <<'EOF'
server {
    listen 80;
    listen [::]:80;
    server_name api-pay-dev.umj.ac.id sandbox-pay.umj.ac.id;

    location ^~ /.well-known/acme-challenge/ {
        root /var/www/letsencrypt;
        default_type "text/plain";
        try_files $uri =404;
    }

    location / {
        return 404;
    }
}
EOF

sudo rm -f /etc/nginx/sites-enabled/default
sudo ln -sf /etc/nginx/sites-available/acme-bootstrap.conf /etc/nginx/sites-enabled/acme-bootstrap.conf
sudo nginx -t
sudo systemctl reload nginx

sudo certbot certonly --webroot -w /var/www/letsencrypt \
  -d api-pay-dev.umj.ac.id \
  --email <EMAIL_OPS> --agree-tos --no-eff-email

sudo certbot certonly --webroot -w /var/www/letsencrypt \
  -d sandbox-pay.umj.ac.id \
  --email <EMAIL_OPS> --agree-tos --no-eff-email
```

Verifikasi sertifikat:

```bash
sudo certbot certificates
```

Jika server berada di belakang Cloudflare dengan mode "Always Use HTTPS" atau redirect global lain, challenge HTTP-01 dapat teralihkan. Dalam kondisi itu gunakan DNS-01 challenge atau konfigurasi proxy yang disetujui; jangan mematikan TLS production tanpa rencana.

### 7.3 Template Vhost Gateway API

Buat `/etc/nginx/sites-available/payment-gateway.conf` di host production dengan isi berikut (template konkret untuk `api-pay.umj.ac.id`):

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name api-pay.umj.ac.id;

    location ^~ /.well-known/acme-challenge/ {
        root /var/www/letsencrypt;
        default_type "text/plain";
        try_files $uri =404;
    }

    location / {
        return 301 https://$host$request_uri;
    }
}

server {
    # Ubuntu 24.04 memakai Nginx 1.24 yang mendukung sintaks ini.
    # Untuk Nginx >= 1.25.1 dapat memakai "listen 443 ssl;" + "http2 on;".
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name api-pay.umj.ac.id;

    root /var/www/payment-gateway/public;
    index index.php;
    charset utf-8;
    client_max_body_size 10m;

    ssl_certificate     /etc/letsencrypt/live/api-pay.umj.ac.id/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/api-pay.umj.ac.id/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_prefer_server_ciphers off;
    ssl_session_cache shared:SSL:10m;
    ssl_session_timeout 1d;

    add_header Strict-Transport-Security "max-age=31536000" always;

    access_log /var/log/nginx/payment-gateway-production.access.log;
    error_log  /var/log/nginx/payment-gateway-production.error.log;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_split_path_info ^(.+\.php)(/.*)$;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        fastcgi_param HTTPS on;
        fastcgi_param HTTP_PROXY "";
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 60s;
        internal;
    }

    location ~ \.php$ {
        return 404;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 7.4 Template Vhost Dashboard Payment

Buat `/etc/nginx/sites-available/dashboard-payment.conf` di host production dengan isi berikut (template konkret untuk `pay.umj.ac.id`):

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name pay.umj.ac.id;

    location ^~ /.well-known/acme-challenge/ {
        root /var/www/letsencrypt;
        default_type "text/plain";
        try_files $uri =404;
    }

    location / {
        return 301 https://$host$request_uri;
    }
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name pay.umj.ac.id;

    root /var/www/dashboard-payment/public;
    index index.php;
    charset utf-8;
    client_max_body_size 10m;

    ssl_certificate     /etc/letsencrypt/live/pay.umj.ac.id/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/pay.umj.ac.id/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_prefer_server_ciphers off;
    ssl_session_cache shared:SSL:10m;
    ssl_session_timeout 1d;

    add_header Strict-Transport-Security "max-age=31536000" always;

    access_log /var/log/nginx/dashboard-payment-production.access.log;
    error_log  /var/log/nginx/dashboard-payment-production.error.log;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_split_path_info ^(.+\.php)(/.*)$;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        fastcgi_param HTTPS on;
        fastcgi_param HTTP_PROXY "";
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 60s;
        internal;
    }

    location ~ \.php$ {
        return 404;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 7.5 Substitusi untuk Sandbox

Di host sandbox, buat kedua file vhost dengan template yang sama, lalu ganti nilai berikut:

| Aplikasi | `server_name` | Sertifikat | Prefix log |
|---|---|---|---|
| Gateway sandbox | `api-pay-dev.umj.ac.id` | `/etc/letsencrypt/live/api-pay-dev.umj.ac.id/` | `payment-gateway-sandbox` |
| Dashboard sandbox | `sandbox-pay.umj.ac.id` | `/etc/letsencrypt/live/sandbox-pay.umj.ac.id/` | `dashboard-payment-sandbox` |

Root direktori tetap `/var/www/payment-gateway/public` dan `/var/www/dashboard-payment/public` karena host sandbox terpisah dari host production.

### 7.6 Aktivasi, Renewal, dan Cloudflare/Reverse Proxy

Aktifkan vhost final dan nonaktifkan bootstrap ACME:

```bash
sudo rm -f /etc/nginx/sites-enabled/acme-bootstrap.conf
sudo rm -f /etc/nginx/sites-enabled/default
sudo ln -sf /etc/nginx/sites-available/payment-gateway.conf /etc/nginx/sites-enabled/payment-gateway.conf
sudo ln -sf /etc/nginx/sites-available/dashboard-payment.conf /etc/nginx/sites-enabled/dashboard-payment.conf
sudo nginx -t
sudo systemctl reload nginx
```

Verifikasi renewal:

```bash
sudo systemctl status certbot.timer --no-pager
sudo certbot renew --dry-run
```

Final vhost tetap melayani `/.well-known/acme-challenge/` di port 80, sehingga renewal webroot dapat berjalan.

Jika memakai Cloudflare/reverse proxy:

- Gunakan SSL/TLS mode **Full (Strict)** antara Cloudflare dan origin; jangan mode Flexible.
- Batasi akses port 80/443 origin hanya dari IP Cloudflare (atau lindungi origin dengan mekanisme lain yang disetujui).
- Untuk mengembalikan IP klien asli di Nginx, buat `/etc/nginx/conf.d/cloudflare-realip.conf` dengan daftar IP resmi terbaru dari `https://www.cloudflare.com/ips-v4` dan `https://www.cloudflare.com/ips-v6`:

```nginx
# Contoh format; isi semua rentang IP Cloudflare terbaru.
set_real_ip_from <RENTANG_IP_CLOUDFLARE>;
real_ip_header CF-Connecting-IP;
```

- Aplikasi tidak memiliki konfigurasi trusted proxy kustom di `bootstrap/app.php`; dengan `set_real_ip_from` dan `real_ip_header CF-Connecting-IP`, Nginx mengganti `$remote_addr` sehingga Laravel melihat IP klien asli. Jika TLS diakhiri di load balancer lain dan Nginx menerima HTTP biasa, pastikan skema HTTPS diteruskan dengan benar atau minta perubahan konfigurasi trusted proxy melalui change request kode terpisah.
- Jangan menyalin daftar IP Cloudflare lama dari contoh; selalu ambil daftar terbaru dari sumber resmi.

### 7.7 Verifikasi Self-Call Gateway

Gateway menerbitkan token client melalui self-call HTTPS ke `APP_URL/oauth/token`. Uji dari dalam server:

```bash
# Production host
curl -fsS -o /dev/null -w "gateway=%{http_code}\n" https://api-pay.umj.ac.id/up
curl -fsS -o /dev/null -w "dashboard=%{http_code}\n" https://pay.umj.ac.id/up

# Sandbox host
curl -fsS -o /dev/null -w "gateway_sandbox=%{http_code}\n" https://api-pay-dev.umj.ac.id/up
curl -fsS -o /dev/null -w "dashboard_sandbox=%{http_code}\n" https://sandbox-pay.umj.ac.id/up
```

Semua harus mengembalikan HTTP `200`. Jika host tidak dapat menjangkau domain publiknya sendiri, perbaiki DNS hairpin/egress sebelum menguji token client.

---

## 8. Systemd Worker dan Scheduler

### 8.1 Unit Worker Production

Buat empat unit berikut di **host production**. Semua worker berjalan sebagai `www-data`.

`/etc/systemd/system/payment-gateway-queue-default.service`:

```ini
[Unit]
Description=Payment Gateway queue worker (default)
After=network-online.target mariadb.service
Wants=network-online.target

[Service]
Type=simple
User=www-data
Group=www-data
WorkingDirectory=/var/www/payment-gateway
ExecStart=/usr/bin/php8.4 artisan queue:work database --queue=default --sleep=3 --tries=5 --timeout=60 --max-time=3600
Restart=always
RestartSec=5
StandardOutput=journal
StandardError=journal

[Install]
WantedBy=multi-user.target
```

`/etc/systemd/system/payment-gateway-queue-sso.service`:

```ini
[Unit]
Description=Payment Gateway queue worker (sso-sync)
After=network-online.target mariadb.service
Wants=network-online.target

[Service]
Type=simple
User=www-data
Group=www-data
WorkingDirectory=/var/www/payment-gateway
ExecStart=/usr/bin/php8.4 artisan queue:work database --queue=sso-sync --sleep=3 --tries=8 --timeout=60 --max-time=3600
Restart=always
RestartSec=5
StandardOutput=journal
StandardError=journal

[Install]
WantedBy=multi-user.target
```

`/etc/systemd/system/dashboard-payment-queue-mail.service`:

```ini
[Unit]
Description=Dashboard Payment queue worker (dashboard-mail)
After=network-online.target mariadb.service
Wants=network-online.target

[Service]
Type=simple
User=www-data
Group=www-data
WorkingDirectory=/var/www/dashboard-payment
ExecStart=/usr/bin/php8.4 artisan queue:work database --queue=dashboard-mail --sleep=3 --tries=3 --timeout=60 --max-time=3600
Restart=always
RestartSec=5
StandardOutput=journal
StandardError=journal

[Install]
WantedBy=multi-user.target
```

`/etc/systemd/system/dashboard-payment-queue-sso.service`:

```ini
[Unit]
Description=Dashboard Payment queue worker (sso-sync)
After=network-online.target mariadb.service
Wants=network-online.target

[Service]
Type=simple
User=www-data
Group=www-data
WorkingDirectory=/var/www/dashboard-payment
ExecStart=/usr/bin/php8.4 artisan queue:work database --queue=sso-sync --sleep=3 --tries=8 --timeout=60 --max-time=3600
Restart=always
RestartSec=5
StandardOutput=journal
StandardError=journal

[Install]
WantedBy=multi-user.target
```

Aktifkan di production setelah kedua aplikasi ter-deploy:

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now \
  payment-gateway-queue-default.service \
  payment-gateway-queue-sso.service \
  dashboard-payment-queue-mail.service \
  dashboard-payment-queue-sso.service
sudo systemctl status --no-pager \
  payment-gateway-queue-default.service \
  payment-gateway-queue-sso.service \
  dashboard-payment-queue-mail.service \
  dashboard-payment-queue-sso.service
```

### 8.2 Unit Worker Sandbox

Di **host sandbox**, buat hanya dua unit dengan isi yang sama seperti di atas:

- `/etc/systemd/system/payment-gateway-queue-default.service`
- `/etc/systemd/system/dashboard-payment-queue-mail.service`

Jangan membuat/mengaktifkan unit `sso-sync` di sandbox karena backchannel sandbox tidak mengirim outbox ke production.

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now \
  payment-gateway-queue-default.service \
  dashboard-payment-queue-mail.service
sudo systemctl status --no-pager \
  payment-gateway-queue-default.service \
  dashboard-payment-queue-mail.service
```

### 8.3 Scheduler Dashboard (Cron)

Buat file cron di host production dan sandbox (keduanya menjalankan Dashboard):

```bash
sudo tee /etc/cron.d/dashboard-payment-scheduler >/dev/null <<'EOF'
SHELL=/bin/sh
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
* * * * * www-data cd /var/www/dashboard-payment && /usr/bin/php8.4 artisan schedule:run >> /dev/null 2>&1
EOF
sudo chmod 644 /etc/cron.d/dashboard-payment-scheduler
```

Verifikasi daftar schedule sebagai user deploy:

```bash
cd /var/www/dashboard-payment
php artisan schedule:list
```

Hasil yang diharapkan: satu task harian `php artisan dashboard:prune-auth-data`. Gateway tidak memiliki scheduled task; `php artisan schedule:list` di Gateway akan menampilkan tidak ada task terjadwal.

### 8.4 Log dan Restart Worker

Lihat log worker:

```bash
sudo journalctl -u payment-gateway-queue-default.service -n 100 --no-pager
sudo journalctl -u payment-gateway-queue-sso.service -f
sudo journalctl -u dashboard-payment-queue-mail.service -f
sudo journalctl -u dashboard-payment-queue-sso.service -f
```

Setelah deploy kode atau perubahan `.env`/`config:cache`:

```bash
# Jalankan di masing-masing aplikasi (prefix cache berbeda, jadi harus per aplikasi)
cd /var/www/payment-gateway && php artisan queue:restart
cd /var/www/dashboard-payment && php artisan queue:restart
```

`queue:restart` mengirim sinyal graceful; systemd akan menyalakan kembali worker setelah job yang sedang berjalan selesai.

### 8.5 Catatan Queue Database

- Worker Gateway membaca tabel `jobs`; worker Dashboard membaca tabel `dashboard_jobs`.
- Pastikan `.env` Dashboard berisi `DB_QUEUE_TABLE=dashboard_jobs` dan tabel `dashboard_jobs` sudah dibuat.
- Jika `DB_QUEUE_TABLE` Dashboard salah (misalnya tetap `jobs`), worker Dashboard dapat mengambil job Gateway dan menyebabkan event/sandbox sync atau email tidak terproses dengan benar.
- Timeout worker 60 detik harus lebih kecil dari `DB_QUEUE_RETRY_AFTER`: Gateway `120` detik, Dashboard default `90` detik.
- Tabel `failed_jobs` tetap dipakai bersama. Jika melakukan retry manual job yang gagal, jalankan `php artisan queue:retry <UUID>` dari aplikasi pemilik job (Gateway untuk job notifikasi/outbox Gateway, Dashboard untuk email/outbox Dashboard) agar job masuk kembali ke tabel antrean yang benar.
- Jika melakukan migrasi dari deployment existing yang Dashboard-nya masih memakai `jobs`: hentikan worker, pastikan tidak ada job Dashboard (`dashboard-mail`/`sso-sync` milik Dashboard) yang tertinggal di `jobs` (kosongkan dengan memprosesnya terlebih dahulu), baru ubah Dashboard ke `DB_QUEUE_TABLE=dashboard_jobs`. Job Dashboard yang tertinggal di `jobs` dapat diambil worker Gateway dan hilang tanpa diproses.

---

## 9. Prosedur Deploy Aplikasi

### 9.1 Urutan Eksekusi yang Disarankan

1. Selesaikan persiapan server, database, firewall, dan tool (Bagian 4).
2. Siapkan keypair bridge production dan service assertion sandbox (Bagian 5.5).
3. **Sandbox terlebih dahulu:**
   1. Deploy Gateway sandbox (Bagian 9.2).
   2. Deploy Dashboard sandbox (Bagian 9.3), termasuk generate assertion keypair sandbox dan build frontend.
   3. Terapkan Nginx/TLS sandbox (Bagian 7) dan systemd/cron sandbox (Bagian 8).
   4. Buat platform admin sandbox, verifikasi sandbox, dan smoke test (Bagian 10 dan 11).
4. **Production setelah gate disetujui:**
   1. Siapkan jendela pemeliharaan, hentikan worker, aktifkan maintenance mode, dan backup database (Bagian 9.4.1). Untuk instalasi awal, siapkan vhost Nginx/TLS (Bagian 7) dan unit systemd/cron (Bagian 8) sebelum menutup jendela.
   2. Deploy Gateway production (Bagian 9.4.2), lalu buat tabel `dashboard_jobs`.
   3. Deploy Dashboard production (Bagian 9.4.3), termasuk generate assertion keypair production dan build frontend.
   4. Tutup jendela pemeliharaan dan jalankan verifikasi (Bagian 9.4.4 dan 11).
5. Jalankan `php artisan dashboard:production-check` di production, verifikasi seluruh gate, dan buat backup pasca-rilis.

Catatan: langkah keypair Dashboard assertion production membutuhkan code Dashboard production sudah ada dan `composer install` sudah selesai, jadi generate keypair dilakukan di dalam langkah deploy aplikasi terkait. Keypair bridge/service dapat digenerate sebelumnya di terminal aman.

### 9.2 Deploy Gateway Sandbox

Jalankan sebagai user `deploy` di host sandbox:

```bash
cd /var/www/payment-gateway

# Instalasi pertama saja:
git clone <URL_REPO_PAYMENT_GATEWAY> .
git fetch --prune --tags
git checkout <TAG_ATAU_COMMIT_SANDBOX>
git status --short

composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
```

Instalasi pertama: salin template dan isi `.env` sesuai Bagian 6.4:

```bash
cp .env.example .env
chmod 640 .env
# Edit .env dan masukkan seluruh nilai sandbox dari secret manager.
# Jika assertion keypair Dashboard sandbox belum dibuat, isi sementara
# DASHBOARD_ASSERTION_PUBLIC_KEYS='{}' lalu lengkapi pada Bagian 9.3.
```

Buat `APP_KEY` dan masukkan ke `.env` serta secret manager:

```bash
php artisan key:generate --show
# Simpan sebagai APP_KEY_GATEWAY_SANDBOX, lalu tambahkan APP_KEY=... ke .env
```

Buat Passport keypair sandbox, lalu jalankan migrasi awal:

```bash
php artisan passport:keys --length=4096

php artisan config:clear
php artisan migrate --force

# Hanya untuk database yang benar-benar baru/kosong:
php artisan db:seed --force

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Kembali sebagai root/operator, lalu buat tabel queue Dashboard sandbox:

```bash
sudo mariadb payment_gateway_client_sandbox -e "CREATE TABLE IF NOT EXISTS dashboard_jobs LIKE jobs;"
```

Terapkan permission dan reload PHP-FPM:

```bash
sudo chown -R deploy:www-data /var/www/payment-gateway
sudo chmod -R u+rwX,g+rX,o-rwx /var/www/payment-gateway
sudo chmod -R g+rwX /var/www/payment-gateway/storage /var/www/payment-gateway/bootstrap/cache
sudo chmod 640 /var/www/payment-gateway/.env

# Jika memakai file key Passport:
sudo chmod 640 /var/www/payment-gateway/storage/oauth-private.key
sudo chmod 640 /var/www/payment-gateway/storage/oauth-public.key

sudo systemctl reload php8.4-fpm
```

Catatan:

- Untuk rilis pembaruan sandbox, lewati clone/`cp .env`/`key:generate`/`passport:keys`/`db:seed` jika sudah ada; tetap jalankan `git fetch`, checkout rilis, `composer install`, `config:clear`, `migrate --force`, cache, permission, reload, dan `queue:restart`.
- Setelah Dashboard sandbox membuat assertion keypair, public key-nya harus dimasukkan ke `DASHBOARD_ASSERTION_PUBLIC_KEYS` Gateway sandbox (Bagian 9.3), lalu Gateway sandbox di-`config:cache` ulang dan PHP-FPM di-reload.

### 9.3 Deploy Dashboard Sandbox

Jalankan sebagai user `deploy` di host sandbox:

```bash
cd /var/www/dashboard-payment

# Instalasi pertama saja:
git clone <URL_REPO_DASHBOARD_PAYMENT> .
git fetch --prune --tags
git checkout <TAG_ATAU_COMMIT_SANDBOX>
git status --short

composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
```

Instalasi pertama: salin template dan isi `.env` sesuai Bagian 6.5:

```bash
cp .env.example .env
chmod 640 .env
# Edit .env dengan nilai sandbox; jangan isi keypair assertion sebelum generate di bawah
```

Buat `APP_KEY` Dashboard sandbox:

```bash
php artisan key:generate --show
# Simpan sebagai APP_KEY_DASHBOARD_SANDBOX, lalu tambahkan ke .env
```

Generate assertion keypair sandbox:

```bash
install -d -m 700 /home/deploy/.deployment-keys
php artisan dashboard:generate-assertion-key \
  --kid=dashboard-sandbox-202612 \
  --bits=2048 \
  --private-out=/home/deploy/.deployment-keys/dashboard-sandbox-202612-private.pem \
  --public-out=/home/deploy/.deployment-keys/dashboard-sandbox-202612-public.pem
```

- Salin baris `DASHBOARD_ASSERTION_ACTIVE_KID` dan `DASHBOARD_ASSERTION_PRIVATE_KEYS` ke `.env` Dashboard sandbox.
- Salin baris `DASHBOARD_ASSERTION_PUBLIC_KEYS` ke `.env` Gateway sandbox sebagai `DASHBOARD_ASSERTION_PUBLIC_KEYS`.
- Pastikan `DASHBOARD_ASSERTION_ISSUER=dashboard-payment-sandbox` dan `DASHBOARD_ASSERTION_AUDIENCE=payment-gateway-sandbox` ada di kedua `.env`.
- Setelah memperbarui `.env` Gateway sandbox, jalankan sebagai user `deploy` di Gateway sandbox:

```bash
cd /var/www/payment-gateway
php artisan config:cache
php artisan queue:restart
```

Lalu sebagai root:

```bash
sudo systemctl reload php8.4-fpm
```

Lanjutkan Dashboard sandbox sebagai user `deploy`:

```bash
cd /var/www/dashboard-payment

npm ci --no-audit --no-fund
npm run build

php artisan config:clear
php artisan migrate --force

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Terapkan permission dan reload PHP-FPM (sebagai root):

```bash
sudo chown -R deploy:www-data /var/www/dashboard-payment
sudo chmod -R u+rwX,g+rX,o-rwx /var/www/dashboard-payment
sudo chmod -R g+rwX /var/www/dashboard-payment/storage /var/www/dashboard-payment/bootstrap/cache
sudo chmod 640 /var/www/dashboard-payment/.env
sudo systemctl reload php8.4-fpm
```

Lanjutkan ke Bagian 7 (Nginx/TLS sandbox), Bagian 8 (systemd/cron sandbox), dan Bagian 10 (platform admin sandbox).

### 9.4 Deploy Production (dalam Jendela Pemeliharaan)

Production hanya boleh dijalankan setelah gate Bagian 3 disetujui. Jangan menyalin `.env` atau key sandbox ke production.

#### 9.4.1 Persiapan Jendela Pemeliharaan dan Backup

Jika aplikasi production sudah berjalan, hentikan worker dan aktifkan maintenance mode (lewati langkah unit yang belum ada pada instalasi pertama):

```bash
# Root: hentikan worker production
sudo systemctl stop \
  payment-gateway-queue-default.service \
  payment-gateway-queue-sso.service \
  dashboard-payment-queue-mail.service \
  dashboard-payment-queue-sso.service
```

```bash
# Deploy user: aktifkan maintenance mode di kedua aplikasi
cd /var/www/payment-gateway && php artisan down --retry=60
cd /var/www/dashboard-payment && php artisan down --retry=60
```

Backup database production sebelum perubahan (root):

```bash
sudo sh -c 'mariadb-dump --single-transaction --quick --routines --triggers --events payment_gateway | gzip -9 > /var/backups/payment-gateway/payment_gateway_predeploy_$(date +%F_%H%M%S).sql.gz'

ls -lh /var/backups/payment-gateway/
sudo sh -c 'gzip -t /var/backups/payment-gateway/payment_gateway_predeploy_*.sql.gz' && echo "Backup OK"
```

Jangan lanjut jika backup gagal atau ukurannya tidak wajar. Catat nama file backup di change ticket.

#### 9.4.2 Deploy Gateway Production

Jalankan sebagai user `deploy` di host production:

```bash
cd /var/www/payment-gateway

# Instalasi pertama saja:
git clone <URL_REPO_PAYMENT_GATEWAY> .
git fetch --prune --tags
git checkout <TAG_ATAU_COMMIT_PRODUCTION>
git status --short

composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
```

Instalasi pertama: isi `.env` sesuai Bagian 6.2:

```bash
cp .env.example .env
chmod 640 .env
# Edit .env dari secret manager production; jangan memakai nilai sandbox.
# Jika assertion keypair Dashboard production belum pernah dibuat, isi sementara
# DASHBOARD_ASSERTION_PUBLIC_KEYS='{}' lalu lengkapi pada Bagian 9.4.3.
```

Buat `APP_KEY` production dan masukkan ke `.env`/secret manager:

```bash
php artisan key:generate --show
# Simpan sebagai APP_KEY_GATEWAY_PRODUCTION, lalu tambahkan APP_KEY=... ke .env
```

Buat Passport keypair production dan migrasi:

```bash
php artisan passport:keys --length=4096

php artisan config:clear
php artisan migrate --force

# Hanya untuk database yang benar-benar baru/kosong dan sudah disetujui:
php artisan db:seed --force

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Setelah Gateway production ter-migrate, sebagai root buat tabel queue Dashboard production jika belum ada:

```bash
sudo mariadb payment_gateway -e "CREATE TABLE IF NOT EXISTS dashboard_jobs LIKE jobs;"
```

Terapkan permission (root):

```bash
sudo chown -R deploy:www-data /var/www/payment-gateway
sudo chmod -R u+rwX,g+rX,o-rwx /var/www/payment-gateway
sudo chmod -R g+rwX /var/www/payment-gateway/storage /var/www/payment-gateway/bootstrap/cache
sudo chmod 640 /var/www/payment-gateway/.env

# Jika memakai file key Passport:
sudo chmod 640 /var/www/payment-gateway/storage/oauth-private.key
sudo chmod 640 /var/www/payment-gateway/storage/oauth-public.key
```

#### 9.4.3 Deploy Dashboard Production

Jalankan sebagai user `deploy` di host production:

```bash
cd /var/www/dashboard-payment

# Instalasi pertama saja:
git clone <URL_REPO_DASHBOARD_PAYMENT> .
git fetch --prune --tags
git checkout <TAG_ATAU_COMMIT_PRODUCTION>
git status --short

composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
```

Instalasi pertama: isi `.env` sesuai Bagian 6.3:

```bash
cp .env.example .env
chmod 640 .env
# Isi seluruh nilai production; keypair assertion digenerate di bawah
```

Buat `APP_KEY` Dashboard production:

```bash
php artisan key:generate --show
# Simpan sebagai APP_KEY_DASHBOARD_PRODUCTION, lalu tambahkan ke .env
```

Generate assertion keypair production:

```bash
install -d -m 700 /home/deploy/.deployment-keys
php artisan dashboard:generate-assertion-key \
  --kid=dashboard-prod-202612 \
  --bits=2048 \
  --private-out=/home/deploy/.deployment-keys/dashboard-prod-202612-private.pem \
  --public-out=/home/deploy/.deployment-keys/dashboard-prod-202612-public.pem
```

- Salin `DASHBOARD_ASSERTION_ACTIVE_KID` dan `DASHBOARD_ASSERTION_PRIVATE_KEYS` ke `.env` Dashboard production.
- Salin `DASHBOARD_ASSERTION_PUBLIC_KEYS` ke `.env` Gateway production.
- Pastikan `DASHBOARD_ASSERTION_ISSUER` dan `DASHBOARD_ASSERTION_AUDIENCE` sama persis di kedua `.env` production.
- Setelah `.env` Gateway production diperbarui, lakukan `config:cache` dan reload PHP-FPM Gateway production (bisa dilakukan setelah langkah Dashboard selesai).

Build frontend dan migrasi Dashboard production:

```bash
npm ci --no-audit --no-fund
npm run build

php artisan config:clear
php artisan migrate --force

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Terapkan permission (root):

```bash
sudo chown -R deploy:www-data /var/www/dashboard-payment
sudo chmod -R u+rwX,g+rX,o-rwx /var/www/dashboard-payment
sudo chmod -R g+rwX /var/www/dashboard-payment/storage /var/www/dashboard-payment/bootstrap/cache
sudo chmod 640 /var/www/dashboard-payment/.env
```

#### 9.4.4 Penutupan Jendela Pemeliharaan Production

Pastikan vhost Nginx/TLS production sudah diterbitkan (Bagian 7) dan file unit systemd/cron production sudah dibuat (Bagian 8). Setelah kedua aplikasi dan `.env` production selesai (termasuk public key assertion terbaru di Gateway production):

```bash
# Deploy user: rebuild cache Gateway production setelah .env final
cd /var/www/payment-gateway
php artisan config:cache
php artisan queue:restart

cd /var/www/dashboard-payment
php artisan config:cache
php artisan queue:restart

# Aktifkan kembali aplikasi
cd /var/www/payment-gateway && php artisan up
cd /var/www/dashboard-payment && php artisan up
```

```bash
# Root: reload PHP-FPM dan pastikan seluruh worker production berjalan
sudo systemctl reload php8.4-fpm
sudo systemctl daemon-reload
sudo systemctl enable --now \
  payment-gateway-queue-default.service \
  payment-gateway-queue-sso.service \
  dashboard-payment-queue-mail.service \
  dashboard-payment-queue-sso.service
sudo systemctl restart \
  payment-gateway-queue-default.service \
  payment-gateway-queue-sso.service \
  dashboard-payment-queue-mail.service \
  dashboard-payment-queue-sso.service
```

Selanjutnya jalankan verifikasi production (Bagian 11), termasuk:

```bash
cd /var/www/dashboard-payment
php artisan dashboard:production-check
```

Jika langkah deploy sebelum `php artisan up` gagal, jangan jalankan `up`; biarkan maintenance mode aktif dan lakukan rollback sesuai Bagian 12. Jika verifikasi setelah `up` gagal, segera aktifkan kembali maintenance mode, rollback, dan catat kejadian.

### 9.5 Rilis Pembaruan Rutin (Setelah Instalasi Awal)

Untuk rilis berikutnya, jangan mengulang clone, `cp .env.example`, `key:generate`, `passport:keys`, atau `db:seed`.

**Sandbox:**

1. Gateway sandbox: `git fetch --prune --tags`, `git checkout <TAG>`, `composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist`, `php artisan config:clear`, `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`, permission, reload PHP-FPM, `php artisan queue:restart`.
2. Dashboard sandbox: langkah sama ditambah `npm ci --no-audit --no-fund && npm run build` sebelum cache; lalu reload PHP-FPM dan `php artisan queue:restart`.
3. Smoke test sandbox.

**Production (dalam maintenance window yang disetujui):**

1. Hentikan seluruh worker production dan aktifkan maintenance mode pada kedua aplikasi.
2. Backup database `payment_gateway` dan verifikasi file backup.
3. Deploy Gateway production (pull, composer, `config:clear`, `migrate --force`, cache, permission).
4. Deploy Dashboard production (pull, composer, `npm ci && npm run build`, `config:clear`, `migrate --force`, cache, permission).
5. Reload PHP-FPM, start/restart seluruh worker, `queue:restart`, `php artisan up` pada kedua aplikasi.
6. Jalankan `dashboard:production-check`, smoke test production, dan backup pasca-rilis.
7. Catat commit/tag, waktu mulai/selesai, operator, dan hasil verifikasi di change ticket.

---

## 10. Provisioning Awal dan Operasional Sandbox

### 10.1 Provisioning Production

- Pastikan akun internal `super-admin` production sudah ada dan ID-nya tercantum di `DASHBOARD_ROOT_USER_IDS` pada Gateway dan Dashboard production (Bagian 5.6).
- Master data awal Gateway (`error_codes`, `payment_channels`) diisi oleh `php artisan db:seed --force` hanya saat database production benar-benar baru. Untuk database existing, jangan jalankan seeder tanpa review rilis.
- Organisasi, OAuth client, referral parent, user eksternal, webhook key, dan konfigurasi URL untuk tenant dibuat melalui Dashboard oleh super-admin internal. Jangan membuat OAuth client tenant langsung dengan `passport:client --client` atau menulis langsung ke tabel domain Gateway.
- Pastikan provider SMTP production sudah teruji mengirim OTP dan reset password sebelum operator mengumumkan layanan.

### 10.2 Membuat Platform Admin Sandbox

Platform admin sandbox adalah akun internal `super-admin` di database sandbox yang terpisah dari production dan tidak boleh ditautkan ke production. Jalankan di **host sandbox** dari repo Dashboard sebagai user `deploy`:

```bash
cd /var/www/dashboard-payment

php artisan sandbox:create-platform-admin \
  --name="Platform Admin Sandbox" \
  --email="<EMAIL_PLATFORM_ADMIN_SANDBOX>"
```

Perilaku command:

- Hanya dapat berjalan bila environment sandbox aktif (bukan production/local).
- `--email` wajib; `--name` opsional; `--password` opsional.
- Jika `--password` tidak diberikan, command membuat password acak aman dan menampilkannya **sekali** di console. Simpan ke secret manager saat itu juga; jangan menyalin output ke tiket/chat/log.
- Command mencetak `PLATFORM_ADMIN_USER_ID`, `PLATFORM_ADMIN_EMAIL`, `PLATFORM_ADMIN_ROLE`, dan (jika dibuat otomatis) `PLATFORM_ADMIN_PASSWORD`.
- Akun yang dibuat berstatus aktif, `account_type=internal`, `role=super-admin`, `organization_id=null`, dan tidak memiliki link production.
- Jangan menambahkan ID platform admin sandbox ke `DASHBOARD_ROOT_USER_IDS` production.

Login platform admin sandbox memerlukan MFA email OTP; pastikan SMTP/mailer sandbox dan worker `dashboard-payment-queue-mail` berjalan.

### 10.3 Reset Data Sandbox

`php artisan sandbox:reset` adalah command Gateway untuk membersihkan data operasional sandbox tanpa menghapus akun, organisasi, OAuth client, referral parent, dan mapping link.

**Prasyarat:**

- Jalankan hanya di **host sandbox**, dari `/var/www/payment-gateway`.
- `.env` Gateway sandbox harus `APP_ENV=sandbox` dan `SANDBOX_ENABLED=true`.
- Database target harus database sandbox client (bukan `payment_gateway`, bukan `payment_gateway_sandbox`, dan bukan nama yang tercantum di `SANDBOX_RESET_FORBIDDEN_DATABASES`).
- Umumkan jadwal reset ke pengguna sandbox; token OAuth sandbox akan tidak valid setelah reset dan URL notify yang tersimpan pada referral parent akan dikosongkan.

**Langkah:**

1. Jalankan **dry-run** (default read-only, tidak mengubah data):

```bash
cd /var/www/payment-gateway
php artisan sandbox:reset
```

Periksa output:

- `Target database` harus database sandbox client.
- `Environment` harus `sandbox`.
- Tabel `delete` dan `keep` beserta jumlah baris sesuai ekspektasi.
- Jika target database salah atau environment bukan sandbox, **jangan lanjut**.

2. Jalankan eksekusi dengan konfirmasi eksplisit:

```bash
php artisan sandbox:reset \
  --apply \
  --confirm \
  --reason="<ALASAN_RESET_SANDBOX>" \
  --operator="<NAMA_OPERATOR>"
```

Aturan:

- `--apply` tanpa `--confirm` atau tanpa `--reason` ditolak.
- `--reason` maksimal 1000 karakter; `--operator` opsional (default user OS) maksimal 100 karakter.
- Command berjalan dalam transaksi; kegagalan di tengah proses akan rollback data dan mencatat run `failed` di `sandbox_reset_runs`.
- Ringkasan hasil tercatat di `sandbox_reset_runs` dan dapat dibaca Dashboard sandbox (endpoint status/banner).

Efek yang perlu diketahui:

- Data operasional (misalnya tagihan, pembayaran, transaksi, log, notify log, config/audit URL, webhook key, OAuth access/refresh token, password reset token, MFA challenge, handoff/replay event, `jobs`/`failed_jobs`) dihapus sesuai daftar dry-run.
- Data master/identitas (`users`, `organizations`, `oauth_clients`, `referal_clients`, link mapping, `sandbox_reset_runs`, `sessions`) dipertahankan.
- `referal_clients.url_notify` dikosongkan.
- Tabel `dashboard_jobs` (queue Dashboard) tidak termasuk yang dihapus oleh command Gateway; bila perlu, kosongkan antrean email sandbox secara terpisah setelah berkoordinasi.

3. Verifikasi setelah reset:

- Buka Dashboard sandbox, login platform admin, pastikan banner **SANDBOX** tampil; login user eksternal atau panggil endpoint status untuk memastikan informasi reset terakhir muncul.
- Cek `sandbox_reset_runs` untuk status `completed` dan ringkasan.
- Minta tim QA melakukan smoke test sandbox ulang.

### 10.4 Menautkan User Production ke User Sandbox Secara Manual

Gunakan ketika handoff ditolak dengan `sandbox_email_link_required` (email sudah ada di sandbox tetapi belum tertaut) atau operator perlu menautkan akun secara manual. Jalankan di **host sandbox** dari repo Gateway sebagai `deploy`:

```bash
cd /var/www/payment-gateway
php artisan sandbox:link-user <PRODUCTION_USER_ID> <SANDBOX_USER_ID> --confirm
```

- `PRODUCTION_USER_ID` adalah ID user production yang direferensikan (disimpan sebagai `production_user_id` pada mapping sandbox), bukan ID lokal user sandbox.
- `SANDBOX_USER_ID` adalah ID user yang sudah ada di database sandbox.
- `--confirm` wajib. Command hanya tersedia di environment `sandbox` dengan `SANDBOX_ENABLED=true`.
- Command memvalidasi konflik link, organisasi, dan status; baca pesan error dengan teliti. Jangan menautkan akun production internal ke akun sandbox sembarangan.

### 10.5 Handoff dan Outbox Production → Sandbox

Alur handoff dan sinkronisasi akun membutuhkan:

- Production Dashboard: `SANDBOX_BACKCHANNEL_ENABLED=true`, `SANDBOX_PORTAL_URL=https://sandbox-pay.umj.ac.id`, private key bridge production, `SANDBOX_BRIDGE_ACTIVE_KID`, issuer/audience benar.
- Production Gateway: `SANDBOX_ENABLED=false`, `SANDBOX_BACKCHANNEL_ENABLED=true`, `SANDBOX_PORTAL_URL=https://sandbox-pay.umj.ac.id`, private key bridge production yang sama, active kid sama.
- Sandbox Dashboard: `SSO_BRIDGE_PUBLIC_KEYS` berisi public key bridge production, `SANDBOX_BRIDGE_ISSUER=https://pay.umj.ac.id`, `SANDBOX_BACKCHANNEL_AUDIENCE=sandbox-dashboard-internal`, service assertion private key, serta `SANDBOX_SERVICE_ACTIVE_KID`.
- Sandbox Gateway: `SANDBOX_ENABLED=true`, `SANDBOX_SERVICE_PUBLIC_KEYS` berisi public key service assertion sandbox, issuer/audience service benar.
- Worker production `sso-sync` aktif di Gateway **dan** Dashboard.

Command operasional production:

```bash
# Di Gateway production (outbox source=gateway)
cd /var/www/payment-gateway
php artisan sso:outbox:drain --limit=100
php artisan sso:outbox:retry <EVENT_ID_ATAU_UUID>

# Di Dashboard production (outbox source=dashboard)
cd /var/www/dashboard-payment
php artisan sso:outbox:drain --limit=100
php artisan sso:outbox:retry <EVENT_ID_ATAU_UUID>
```

- `sso:outbox:drain` memproses event pending yang sudah tersedia; jika backchannel nonaktif command melaporkan tidak ada event diproses.
- `sso:outbox:retry` hanya menerima event berstatus `failed` dan mengembalikannya ke `pending`; setelah itu worker/jadwal akan memprosesnya kembali.
- Jangan menampilkan payload event di log/chat karena dapat memuat data sensitif (payload password dienkripsi oleh aplikasi).

---

## 11. Verifikasi dan Smoke Test

Jalankan verifikasi di environment yang sesuai setelah deploy dan setelah setiap perubahan konfigurasi/key.

### 11.1 Pemeriksaan Konfigurasi dan Route

**Production Gateway** (sebagai `deploy` di `/var/www/payment-gateway`):

```bash
php artisan about --only=environment
php artisan migrate:status
php artisan route:list --path=sandbox
php artisan route:list --path=internal/sso
```

Hasil yang diharapkan:

- Environment `production`, debug mode disabled, URL `https://api-pay.umj.ac.id`, timezone `Asia/Jakarta`.
- Kedua perintah `route:list` tidak menampilkan route sandbox/internal SSO (boleh muncul pesan bahwa tidak ada route yang cocok).
- Tidak ada migration pending yang belum direncanakan.

**Production Dashboard** (sebagai `deploy` di `/var/www/dashboard-payment`):

```bash
php artisan about --only=environment
php artisan migrate:status
php artisan schedule:list
php artisan dashboard:production-check
```

Hasil yang diharapkan: `dashboard:production-check` selesai dengan status sukses (0 failed) dan schedule menampilkan `dashboard:prune-auth-data` harian. Command preflight ini tidak membuktikan ketersediaan egress, SMTP eksternal, atau status GO T-89; bukti tersebut tetap dari operator.

**Sandbox Gateway** (sebagai `deploy` di `/var/www/payment-gateway` host sandbox):

```bash
php artisan about --only=environment
php artisan migrate:status
php artisan route:list --path=sandbox
php artisan route:list --path=internal/sso
```

Hasil yang diharapkan: environment `sandbox`, URL `https://api-pay-dev.umj.ac.id`, dan route `/api/sandbox/*`, `/api/portal/sandbox/*`, `/api/internal/sso/*` terdaftar.

**Sandbox Dashboard** (sebagai `deploy` di `/var/www/dashboard-payment` host sandbox):

```bash
php artisan about --only=environment
php artisan migrate:status
php artisan schedule:list
```

Hasil yang diharapkan: environment `sandbox`, URL `https://sandbox-pay.umj.ac.id`, schedule prune harian tersedia.

### 11.2 Pemeriksaan HTTP, TLS, dan Isolasi Route

Dari mesin operator (atau server yang egress-nya sesuai):

```bash
for url in \
  https://api-pay.umj.ac.id/up \
  https://pay.umj.ac.id/up \
  https://api-pay-dev.umj.ac.id/up \
  https://sandbox-pay.umj.ac.id/up; do
  printf "%s -> " "$url"
  curl -fsS -o /dev/null -w "%{http_code}\n" "$url"
done
```

Semua harus `200`.

Verifikasi route sandbox tidak ada di production (harus `404`):

```bash
curl -sS -o /dev/null -w "prod_api_sandbox=%{http_code}\n" \
  -X POST https://api-pay.umj.ac.id/api/sandbox/bills/TEST/webhook-payload

curl -sS -o /dev/null -w "prod_portal_sandbox=%{http_code}\n" \
  https://api-pay.umj.ac.id/api/portal/sandbox/status

curl -sS -o /dev/null -w "prod_internal_sso=%{http_code}\n" \
  -X POST https://api-pay.umj.ac.id/api/internal/sso/tenants/ensure
```

Semua harus `404`. Jika ada yang bukan `404`, hentikan pemeriksaan, periksa `APP_ENV`, `SANDBOX_ENABLED`, cache konfigurasi/route, dan segera tutup eksposur sebelum lanjut.

Verifikasi route sandbox ada di sandbox (tanpa assertion harus `401`, bukan `404`):

```bash
curl -sS -o /dev/null -w "sandbox_portal_status=%{http_code}\n" \
  https://api-pay-dev.umj.ac.id/api/portal/sandbox/status

curl -sS -o /dev/null -w "sandbox_internal_sso=%{http_code}\n" \
  -X POST https://api-pay-dev.umj.ac.id/api/internal/sso/tenants/ensure
```

Keduanya diharapkan `401` (route terdaftar, assertion tidak ada). Anda juga dapat memeriksa endpoint test receiver Gateway production mengembalikan `404` bila `WEBHOOK_TEST_RECEIVER_ENABLED=false`.

### 11.3 Smoke Test OAuth Token Gateway

Gunakan kredensial client uji yang disetujui dari secret manager. Jangan menempelkan `client_secret` production ke terminal bersama, tiket, atau chat.

```bash
# Contoh; isi variabel dari secret manager di shell yang aman
export CLIENT_ID='<CLIENT_ID_UJI>'
export CLIENT_SECRET='<CLIENT_SECRET_UJI>'

curl -sS -X POST https://api-pay.umj.ac.id/api/client/token \
  -H "Accept: application/json" \
  --data-urlencode "client_id=${CLIENT_ID}" \
  --data-urlencode "client_secret=${CLIENT_SECRET}"
```

Hasil yang diharapkan: HTTP `200` dengan `access_token` dan `expires_in` 3600. Endpoint ini juga membuktikan self-call Gateway ke `APP_URL/oauth/token` berfungsi. Untuk sandbox lakukan hal yang sama ke `https://api-pay-dev.umj.ac.id/api/client/token` dengan client sandbox.

Tanpa token, endpoint API terproteksi harus mengembalikan `401`:

```bash
curl -sS -o /dev/null -w "referensi_tanpa_token=%{http_code}\n" \
  https://api-pay.umj.ac.id/api/referensi/payment-type
```

### 11.4 Smoke Test Dashboard, Session, dan Header

1. Buka `https://pay.umj.ac.id/login`, login sebagai akun yang sesuai, dan selesaikan MFA email OTP. Pastikan email OTP benar-benar diterima dari provider production (bukan log).
2. Verifikasi cookie session di browser:
   - Nama: `payment_dashboard_session` (sandbox: `sandbox_payment_dashboard_session`).
   - Atribut: `Secure`, `HttpOnly`, `SameSite=Lax`, host-only (tidak ada Domain `.umj.ac.id`).
   - Session production dan sandbox tidak saling menimpa saat dibuka di browser yang sama.
3. Verifikasi halaman admin internal dan portal tenant sesuai role; cek logout dan session berakhir.
4. Verifikasi header keamanan Dashboard (CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`) dan HSTS dari Nginx; tidak ada `X-Powered-By`.
5. Uji alur lupa password dan reset password; pastikan email diterima dan token kedaluwarsa sesuai kebijakan.
6. Di sandbox, pastikan banner **SANDBOX** tampil (untuk user eksternal lengkap dengan info reset terakhir) dan halaman admin **Sandbox Links** tersedia bagi platform admin.

Contoh pemeriksaan cookie dari terminal (jika halaman login sudah membuat session):

```bash
curl -sSI https://pay.umj.ac.id/login | grep -i '^set-cookie'
```

### 11.5 Smoke Test Fungsional Sandbox

- **Platform admin:** login akun hasil `sandbox:create-platform-admin`, selesaikan MFA, buka menu **Sandbox Links**.
- **Handoff production → sandbox:** login sebagai user eksternal Owner/Admin production yang eligible; tombol **Buka Sandbox** di header harus muncul. Klik sampai halaman "Mengarahkan ke Portal Sandbox" mengarahkan ke `https://sandbox-pay.umj.ac.id/auth/handoff`; pastikan session production tetap utuh, cookie sandbox terpisah, dan kode handoff hanya berlaku sekali serta kedaluwarsa dalam 60 detik. User internal tidak boleh melihat tombol ini.
- **Sinkronisasi akun:** uji logout, perubahan password/reset password, nonaktif/aktif kembali user production yang tertaut; pastikan event outbox production diproses worker `sso-sync`, sesi/password/status sandbox berubah sesuai, dan event duplikat diabaikan.
- **Dummy webhook test:** di Dashboard sandbox, buka menu **Webhook Test** (atau endpoint API sandbox terkait) untuk client sandbox yang memiliki URL approved dan signing key aktif:
  - `POST /api/sandbox/bills/{bill_code}/webhook-payload` dan `/webhook-send` untuk akses client token.
  - `POST /api/portal/sandbox/bills/{bill_code}/webhook-payload` dan `/webhook-send` untuk akses assertion Dashboard.
  - `GET /api/portal/sandbox/status` untuk status reset terakhir.
  - `POST /api/internal/sso/tenants/ensure`, `/users/ensure`, `/users/status`, `/users/link` untuk service assertion Dashboard sandbox.
  - Ekspektasi: generate payload menghasilkan signature sesuai server key aktif; send menghasilkan `202` dan `notify_logs` tanpa mengubah status tagihan/pembayaran/transaksi; rate limit 10/menit per client mengembalikan `429`.
- **Reset sandbox:** jalankan dry-run (Bagian 10.3), pastikan target database dan jumlah baris benar. Jangan menjalankan `--apply` di production.

### 11.6 Pemeriksaan Worker, Queue, dan Scheduler

```bash
# Production host
sudo systemctl is-active \
  payment-gateway-queue-default.service \
  payment-gateway-queue-sso.service \
  dashboard-payment-queue-mail.service \
  dashboard-payment-queue-sso.service

# Sandbox host
sudo systemctl is-active \
  payment-gateway-queue-default.service \
  dashboard-payment-queue-mail.service

# Cek error terbaru
sudo journalctl -u payment-gateway-queue-default.service -n 50 --no-pager
sudo journalctl -u dashboard-payment-queue-mail.service -n 50 --no-pager
```

Cek failed jobs (sebagai `deploy` di masing-masing repo):

```bash
cd /var/www/payment-gateway && php artisan queue:failed
cd /var/www/dashboard-payment && php artisan queue:failed
```

Cek backlog queue di database (ganti nama database untuk sandbox):

```bash
sudo mariadb payment_gateway -e "
SELECT 'jobs' AS tabel, queue, COUNT(*) AS total FROM jobs GROUP BY queue
UNION ALL
SELECT 'dashboard_jobs', queue, COUNT(*) FROM dashboard_jobs GROUP BY queue;
"
```

Cek scheduler Dashboard:

```bash
systemctl status cron --no-pager
cat /etc/cron.d/dashboard-payment-scheduler
cd /var/www/dashboard-payment && php artisan schedule:list
```

### 11.7 Pemeriksaan Kebersihan Secret dan Working Tree

```bash
# Gateway (production atau sandbox), sebagai deploy
cd /var/www/payment-gateway
git status --short
ls -l .env storage/oauth-private.key storage/oauth-public.key

# Dashboard (production atau sandbox), sebagai deploy
cd /var/www/dashboard-payment
git status --short
ls -l .env
```

- `git status --short` harus bersih (tidak ada key, `.env`, build, atau backup yang ter-track).
- `.env` dan key Passport hanya dapat dibaca owner/group aplikasi (bukan world-readable).
- Pastikan log tidak memuat private key, assertion, password, OTP, token reset, atau client secret. Jika menemukan indikasi kebocoran, hentikan, rotasi key/secret terkait, dan catat insiden.

---

## 12. Operasional, Backup, Rollback, dan Troubleshooting

### 12.1 Backup Harian dan Uji Restore

Contoh cron backup production di host production (root membuat file cron):

```bash
sudo tee /etc/cron.d/payment-gateway-backup >/dev/null <<'EOF'
SHELL=/bin/sh
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
0 2 * * * root mariadb-dump --single-transaction --quick --routines --triggers --events payment_gateway | gzip -9 > /var/backups/payment-gateway/payment_gateway_$(date +\%F).sql.gz
30 2 * * * root find /var/backups/payment-gateway -type f -name 'payment_gateway_*.sql.gz' -mtime +14 -delete
EOF
sudo chmod 644 /etc/cron.d/payment-gateway-backup
```

Untuk host sandbox, gunakan database `payment_gateway_client_sandbox` dan direktori `/var/backups/payment-gateway-sandbox`.

Catatan:

- Cron berjalan sebagai root dan memakai autentikasi socket lokal MariaDB; jangan menaruh password di command line cron.
- File backup berisi data sensitif; direktori backup harus `700`, dan salinan offsite wajib dienkripsi serta aksesnya dibatasi.
- Sesuaikan retensi dengan kebijakan yang disetujui; pastikan penyalinan offsite selesai sebelum file lokal dihapus.
- Backup tambahan wajib dibuat sebelum deploy production dan setelah rilis selesai.

Uji restore ke database sementara (jangan arahkan ke database production):

```bash
LATEST="$(ls -t /var/backups/payment-gateway/payment_gateway_*.sql.gz | head -n 1)"
echo "Menguji restore: $LATEST"

sudo mariadb -e "DROP DATABASE IF EXISTS payment_gateway_restore_test; CREATE DATABASE payment_gateway_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo sh -c "gunzip -c '$LATEST' | mariadb payment_gateway_restore_test"
sudo mariadb -e "SELECT COUNT(*) AS users FROM payment_gateway_restore_test.users; SELECT COUNT(*) AS migrasi FROM payment_gateway_restore_test.migrations;"
sudo mariadb -e "DROP DATABASE payment_gateway_restore_test;"
```

Pastikan nama database uji yang dihapus benar-benar `payment_gateway_restore_test`. Catat tanggal, file backup, operator, dan hasil restore-test di checklist rilis.

### 12.2 Monitoring Rutin

Periksa minimal:

- Status layanan: `nginx`, `php8.4-fpm`, `mariadb`, seluruh systemd worker, `cron`.
- `/up` keempat domain dan status HTTPS/sertifikat (`certbot certificates`).
- Error rate dan log: `/var/log/nginx/*.log`, `storage/logs/laravel-*.log`, `journalctl`.
- Backlog `jobs`/`dashboard_jobs`, `failed_jobs`, dan outbox `sso_outbox_events` berstatus `failed`/menumpuk.
- Kapasitas disk (`df -h`), inode, ukuran backup, dan usia backup terakhir.
- Pengiriman email OTP/reset, latensi login, dan error integrasi Gateway.

Query bantu outbox production:

```bash
sudo mariadb payment_gateway -e "
SELECT source, status, COUNT(*) AS total
FROM sso_outbox_events
GROUP BY source, status
ORDER BY source, status;

SELECT id, event_id, source, type, status, attempts, available_at, LEFT(last_error, 120) AS last_error
FROM sso_outbox_events
WHERE status = 'failed'
ORDER BY id DESC
LIMIT 20;
"
```

Jangan memilih kolom payload/secret saat menampilkan data ke tiket.

### 12.3 Maintenance Mode dan Urutan Backup

- Untuk produksi, aktifkan maintenance mode hanya dalam jendela yang disetujui dan setelah memastikan worker dihentikan bila migrasi berisiko.
- Command: `php artisan down --retry=60` dan `php artisan up` di direktori aplikasi sebagai `deploy`.
- Urutan aman: hentikan worker → `down` → backup + verifikasi → deploy/migrasi → permission → cache → reload → start worker → `up` → verifikasi → backup pasca-rilis.
- Jangan menjalankan migrasi destruktif atau rollback database di production tanpa persetujuan DBA/operator dan backup terbaru.

### 12.4 Rollback Rilis

**Rollback kode (utama):**

1. Catat commit/tag yang sedang berjalan dan commit/tag sebelumnya sebelum deploy.
2. Hentikan worker bila perlu, aktifkan maintenance mode.
3. Sebagai `deploy` di repo terkait: `git fetch --prune --tags`, `git checkout <TAG_SEBELUMNYA>`, `composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist`. Untuk Dashboard tambahkan `npm ci --no-audit --no-fund && npm run build`.
4. `php artisan config:clear`, lalu `route:clear`/`view:clear` bila ada; setelah itu `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`.
5. Terapkan permission, reload PHP-FPM, `php artisan queue:restart`, start worker, `php artisan up`.
6. Jalankan smoke test dan `dashboard:production-check` (production).

**Rollback database:**

- Jangan otomatis menjalankan `php artisan migrate:rollback` di production. Lakukan hanya dengan persetujuan DBA, backup terbaru, dan pemahaman dampak data.
- `php artisan migrate:rollback --step=<N> --force` hanya untuk migration yang memang reversible dan sudah direncanakan; jangan pernah `migrate:reset`/`migrate:fresh`.
- Restore penuh dari dump hanya jika prosedur insiden disetujui. Restore menghilangkan data setelah waktu backup; koordinasikan downtime dan komunikasi pengguna.
- Setelah restore database, cocokkan versi kode dengan schema backup, bersihkan cache konfigurasi/route/view, reload PHP-FPM, dan restart worker.

**Rollback konfigurasi/key:**

- Kembalikan nilai `.env`/secret manager ke versi sebelumnya, jalankan `php artisan config:cache`, reload PHP-FPM, dan `php artisan queue:restart`.
- Jangan menghapus key lama sampai key baru terverifikasi; prosedur rotasi ada di Bagian 5.7.

### 12.5 Troubleshooting

| Gejala | Kemungkinan penyebab | Tindakan |
|---|---|---|
| Halaman `500` setelah deploy | Permission `storage`/`bootstrap/cache`, `.env` salah, `APP_KEY` kosong, config cache basi, atau error aplikasi | Periksa `storage/logs/laravel-*.log`; pastikan ownership/group; jalankan `php artisan config:clear` lalu `config:cache`; reload PHP-FPM |
| `502 Bad Gateway` / `504` | PHP-FPM mati, socket salah, timeout, atau aplikasi hang | `systemctl status php8.4-fpm`; cek `/run/php/php8.4-fpm.sock`; cek log Nginx/PHP-FPM; cek koneksi DB |
| `503` pada semua request | Maintenance mode aktif atau aplikasi/DB down | Cek `storage/framework/down`; jalankan `php artisan up` setelah siap; cek MariaDB |
| Login loop / `419` CSRF | Cookie tidak tersimpan, `SESSION_DOMAIN` salah, `SESSION_SECURE_COOKIE`/HTTPS tidak sesuai, config cache lama | Pastikan HTTPS, `SESSION_DOMAIN=null`, `SESSION_SECURE_COOKIE=true`, `SESSION_COOKIE` unik; `config:cache` + reload; cek tabel `sessions` |
| `POST /api/client/token` mengembalikan `503` | Self-call ke `APP_URL/oauth/token` gagal (DNS hairpin, TLS, firewall, timeout, APP_URL salah) | Uji `curl https://api-pay.../up` dari server; cek `APP_URL`; cek hairpin/egress; cek key Passport; cek log aplikasi |
| Request Dashboard → Gateway `401 Unauthenticated` | Issuer/audience beda, `kid` tidak ada, public/private key tidak berpasangan, clock skew, replay cache gagal, config belum di-cache | Cocokkan `DASHBOARD_ASSERTION_*` di kedua aplikasi; cek `dashboard:production-check`; cek keypair OpenSSL; cek NTP; pastikan `CACHE_STORE=database` dan tabel `cache` ada; `config:cache` + reload |
| Handoff production → sandbox gagal / bridge `401` | `SANDBOX_BACKCHANNEL_ENABLED` tidak aktif di production, issuer/audience beda, public key salah, private key tidak ada di salah satu aplikasi production, `kid` tidak cocok, waktu tidak sinkron | Cek konfigurasi bridge di Gateway + Dashboard production dan `SSO_BRIDGE_PUBLIC_KEYS` di Dashboard sandbox; cek `SANDBOX_PORTAL_URL`; reload/restart worker `sso-sync`; cek log kedua sisi |
| Endpoint internal SSO sandbox `401` | Service assertion private/public key salah, `kid` tidak cocok, issuer/audience beda, `APP_ENV`/`SANDBOX_ENABLED` salah, clock skew | Cocokkan `SANDBOX_SERVICE_*` Dashboard sandbox dengan `SANDBOX_SERVICE_*` Gateway sandbox; cek NTP; `config:cache` + reload PHP-FPM |
| Route sandbox `404` di sandbox | `APP_ENV` bukan `sandbox`, `SANDBOX_ENABLED=false`, config/route cache basi | Set `APP_ENV=sandbox`, `SANDBOX_ENABLED=true`; `php artisan config:clear`, `route:clear`, lalu `config:cache`, `route:cache`; reload PHP-FPM |
| Route sandbox muncul di production | `SANDBOX_ENABLED=true` atau `APP_ENV=sandbox` di production, atau cache lama | Segera set `SANDBOX_ENABLED=false`/`APP_ENV=production`; `config:clear` + `route:clear` + cache ulang; verifikasi `route:list`; evaluasi rotasi key bila terjadi eksposur |
| Email OTP/reset tidak terkirim | Worker `dashboard-mail` mati, `DB_QUEUE_TABLE` salah, SMTP gagal, mailer `log` | Cek systemd worker, `journalctl`, `queue:failed`, tabel `dashboard_jobs`; cek kredensial SMTP dan provider; pastikan `MAIL_MAILER=smtp`; `config:cache` + `queue:restart` |
| Queue job tidak diproses | Worker mati, `DB_QUEUE_TABLE` dashboard bukan `dashboard_jobs`, nama queue salah, `retry_after`/timeout, job gagal | Cek status worker dan log; koreksi `DB_QUEUE_TABLE`; cek tabel queue; `php artisan queue:restart`; retry job tertentu setelah root cause diperbaiki |
| Outbox `sso-sync` menumpuk/`failed` | Worker `sso-sync` tidak berjalan, bridge gagal, sandbox tidak dapat dijangkau, konfigurasi key salah | Cek worker production Gateway/Dashboard; cek konektivitas ke `https://sandbox-pay.umj.ac.id`; perbaiki konfigurasi bridge; gunakan `sso:outbox:retry` lalu `sso:outbox:drain`; cek tabel `sso_outbox_events` |
| `sandbox:reset` ditolak | `APP_ENV`/`SANDBOX_ENABLED` salah, database target termasuk forbidden, atau argumen `--apply`/`--confirm`/`--reason` tidak lengkap | Jalankan hanya di host sandbox Gateway; cek `.env`; pastikan nama database sandbox tidak ada di `SANDBOX_RESET_FORBIDDEN_DATABASES`; lengkapi argumen |
| Webhook client tidak terkirim | URL belum approved, key webhook tidak aktif, URL gagal `NotifyUrlPolicy`, worker `default` mati, egress diblokir T-61 | Cek `notify_logs`/UI, approval URL, signing key; cek worker `default`; uji egress; perbaiki konfigurasi lalu retry sesuai prosedur |
| Migrasi gagal di tengah jalan | Schema drift, data duplikat/legacy, koneksi DB terputus | Jangan jalankan `migrate:fresh`; hentikan trafik, periksa error dan backup; ikuti prosedur DBA/rollback; pulihkan dari backup bila diperlukan |
| Sertifikat TLS kedaluwarsa/renewal gagal | Challenge HTTP-01 teralihkan proxy, DNS salah, timer mati | Cek `certbot certificates`, `certbot renew --dry-run`, log Certbot, akses port 80, `certbot.timer`; gunakan DNS-01 bila di balik proxy yang memblokir HTTP-01 |

### 12.6 Daftar Periksa Singkat Setiap Rilis

- [ ] Gate rilis production disetujui (Bagian 3).
- [ ] Commit/tag rilis dan commit sebelumnya dicatat.
- [ ] Backup pra-deploy dibuat dan diverifikasi.
- [ ] Worker dihentikan dan maintenance mode aktif (production).
- [ ] Sandbox dideploy dan smoke test lulus terlebih dahulu.
- [ ] Production Gateway dan Dashboard dideploy dengan urutan benar.
- [ ] `dashboard:production-check` lulus.
- [ ] Route sandbox production `404`; route sandbox di sandbox aktif.
- [ ] Worker, queue, outbox, dan scheduler sehat.
- [ ] Smoke test login/MFA, token client, webhook, handoff, dan sandbox.
- [ ] Tidak ada secret di log/working tree.
- [ ] Backup pasca-rilis dibuat.
- [ ] Catatan rilis/change ticket diperbarui.

---

## 13. Referensi Dokumen Terkait

Gunakan path yang menyertakan nama repo karena kedua repo memiliki salinan dokumen ini:

- `payment-gateway: docs/DASHBOARD-INTEGRATION-REFERENCE.md` — kontrak assertion Dashboard, multi-tenant, role, dan gate production.
- `payment-gateway: docs/dashboard-payment-reference.md` — referensi fitur Dashboard Payment dan konfigurasi deployment.
- `payment-gateway: docs/CLIENT-API-REFERENCE.md` — kontrak API client.
- `payment-gateway: docs/CLIENT-WEBHOOK-MANAGEMENT-REFERENCE.md` — kontrak pengelolaan webhook client.
- `payment-gateway: docs/PANDUAN-INTEGRASI-WEBHOOK-CLIENT.md` — panduan integrasi webhook untuk client.
- `payment-gateway: .agents/2-TECH-SPEC-SANDBOX.md` — arsitektur, kontrak, environment matrix, dan key management sandbox.
- `payment-gateway: .agents/2-TECH-SPEC.md` — spesifikasi teknis Payment Gateway.
- `dashboard-payment: docs/runbook/PRODUCTION-RUNBOOK.md` — prosedur rotasi assertion key dan `DASHBOARD_ROOT_USER_IDS`.
- `dashboard-payment: docs/rollout/T-55-production-gate.md` — checklist gate rollout production Dashboard.
- `dashboard-payment: docs/verification/T-53-sandbox-contract.md` — verifikasi kontrak sandbox Dashboard ↔ Gateway.
- `dashboard-payment: docs/dashboard-payment-reference.md` — referensi Dashboard Payment.
- `payment-gateway: README.md` — catatan instalasi dasar Gateway.

Dokumen ini harus diperbarui jika ada perubahan pada variabel `.env`, nama queue, route, command Artisan, struktur key, atau gate rilis. Jangan menambahkan secret nyata ke dalam dokumen ini.
