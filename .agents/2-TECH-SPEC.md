# Tech Spec — Payment Gateway Dashboard

**Status:** Disetujui oleh pengguna; keputusan fondasi T-01 telah ditetapkan dan diverifikasi. Implementasi fitur dashboard belum dimulai. Keputusan teknis terbuka lainnya dicatat pada bagian tindak lanjut.
**Sumber kontrak:** `C:/laragon/www/payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`

## 1. Tech Stack & Arsitektur

### Tech Stack

| Layer | Pilihan |
|---|---|
| Frontend | Laravel Blade, server-rendered |
| Backend | Laravel monolith |
| Styling | Able Pro sebagai design system utama; Laravel Blade menggunakan layout dan komponen Able Pro. Panduan project: `.ai/guidelines/ui-development/README.md`. |
| Database | MariaDB `^11` pada database Payment Gateway yang sama, koneksi dan kredensial dashboard terpisah |
| ORM/Driver | Eloquent/PDO untuk operasi akun terbatas; Laravel HTTP Client untuk Payment Gateway API |
| Auth | Sesi Laravel; verifikasi hash bcrypt user melalui koneksi DB read-only |
| Assertion | JWT RS256 per request ke Payment Gateway |
| Hosting | VPS di belakang reverse proxy HTTPS |
| Versi | Laravel `^13.17`; PHP `^8.3`; MariaDB `^11`. Runtime lokal yang diverifikasi: Laravel `13.46.0` dan PHP `8.4.14`. Versi patch server mengikuti constraint project. |

### Arsitektur Sistem

```text
Browser staf
    │ HTTPS + sesi dashboard
    ▼
Laravel Dashboard (VPS)
    ├── autentikasi staf ──► koneksi DB gateway read-only
    ├── pengelolaan akun ─► koneksi DB terpisah, hak tulis terbatas
    ├── histori audit ────► koneksi DB read-only
    ├── assertion RS256 ──► Payment Gateway REST API
    └── private key ──────► secret/config deployment yang terlindungi
```

- Laravel menjadi aplikasi server-side; browser tidak menerima private key atau memanggil API gateway secara langsung.
- Operasi domain—OAuth client, referral, URL, webhook, whitelist, dan perubahan role—dilakukan melalui REST API.
- Akses database dashboard dibatasi untuk autentikasi, workflow akun yang belum memiliki endpoint API, serta pembacaan histori audit.
- **Guardrail:** perubahan role tetap melalui API. Kredensial DB untuk login, pengelolaan akun, dan pembacaan audit dipisahkan serta diberi hak minimum. Cara audit untuk aksi pengelolaan akun perlu dirinci sebelum implementasi.

### Struktur Folder Usulan

```text
app/
├── Http/Controllers/
│   ├── Auth/
│   ├── OAuthClientController.php
│   ├── ReferralController.php
│   ├── WebhookLogController.php
│   ├── IpWhitelistController.php
│   └── StaffAccountController.php
├── Http/Middleware/
├── Services/
│   ├── PaymentGateway/
│   ├── DashboardAssertion/
│   └── StaffAccounts/
└── View/Components/
resources/
├── views/
│   ├── auth/
│   ├── oauth-clients/
│   ├── referrals/
│   ├── webhook-logs/
│   ├── ip-whitelists/
│   └── staff-accounts/
└── css/
routes/
└── web.php
config/
└── services.php
```

### Justifikasi
- **Laravel monolith:** menyatukan sesi staf, rendering halaman, signing assertion, dan integrasi API tanpa menambah service terpisah.
- **Blade:** pendekatan sederhana untuk dashboard internal; interaksi kompleks dapat ditambahkan setelah kebutuhan UI dikonfirmasi.
- **MySQL/MariaDB bersama dengan akses terpisah:** mendukung pilihan login/account/audit DB sambil membatasi hak per koneksi.
- **VPS:** memberi kendali pada konfigurasi jaringan dan penyimpanan key; metode secret management spesifik masih perlu ditentukan.

## 2. Database Design

### Ringkasan Database

| Item | Rancangan |
|---|---|
| Database | MariaDB `^11`, menggunakan database Payment Gateway yang sama |
| Akses Dashboard | Koneksi DB terpisah dengan hak minimum |
| ORM/Driver | Eloquent/PDO untuk operasi akun terbatas; Laravel HTTP Client untuk data domain |
| Migrasi | Dashboard tidak menjalankan migrasi pada schema Payment Gateway |
| Data lokal dashboard | Belum ada kebutuhan data bisnis lokal yang ditetapkan |

### Entitas

| Entitas | Pemilik | Field penting / penggunaan dashboard |
|---|---|---|
| `users` | Payment Gateway | `id`, `name`, `email`, `password`, `role`, `status`; sumber identitas dan status staf |
| `audit_logs` | Payment Gateway | `actor_user_id`, `subject_type`, `subject_id`, `event`, `changes`, `reason`, `request_id`, `created_at`; sumber histori |
| OAuth clients | Payment Gateway | Dibaca/dikelola melalui API; secret tidak dapat diambil kembali |
| Referral, konfigurasi notify, URL, webhook keys, IP whitelist | Payment Gateway | Dibaca/dikelola melalui API sesuai kewenangan |

Dashboard tidak membuat salinan lokal untuk data domain dan tidak membuat FK lokal ke tabel gateway.

### Relasi Referensi

```mermaid
erDiagram
    USERS ||--o{ AUDIT_LOGS : "actor_user_id"
    OAUTH_CLIENTS ||--o| REFERRAL_CLIENTS : "client_id"
    REFERRAL_CLIENTS ||--o{ REFERRAL_NOTIFY_CONFIGS : "referral_client_id"
    REFERRAL_CLIENTS ||--o{ REFERRAL_WEBHOOK_KEYS : "lifecycle"
```

Relasi tersebut adalah referensi kontrak Payment Gateway. Dashboard mengakses entitas domain melalui API, bukan mengelolanya langsung lewat Eloquent.

### Strategi Hak Akses Database
1. **Login:** koneksi read-only ke kolom user minimum yang diperlukan, termasuk hash bcrypt untuk verifikasi kredensial.
2. **Pembacaan audit:** koneksi read-only ke `audit_logs`.
3. **Pengelolaan akun:** koneksi terpisah dengan hak terbatas pada kolom akun yang dikelola dashboard; tidak diberi hak mengubah `role`.
4. **Audit aksi akun:** aksi tulis akun tetap perlu tercatat. Usulan awal: koneksi pengelolaan akun memperoleh hak `INSERT` terbatas ke `audit_logs` agar perubahan akun dan audit dapat berada dalam transaksi yang sama. Privilege, format event, dan pembatasan append-only perlu divalidasi dengan schema/API gateway.
5. **Perubahan role:** tetap melalui API; jangan menulis `role` langsung lewat koneksi DB dashboard.

### Index & Integritas
- Dashboard menggunakan index yang sudah ada pada `users.email` untuk login; keunikan email harus dipastikan pada schema aktual.
- Pembacaan histori memakai index yang tersedia pada `audit_logs`, misalnya actor, subject, event, atau waktu; struktur/index aktual perlu diperiksa sebelum query dirancang.
- Jangan menambah atau mengubah index/tabel gateway melalui migrasi dashboard.
- Tidak ada perubahan schema gateway yang diasumsikan atau direncanakan dalam rancangan ini.

### Risiko & Keputusan Terbuka
- Dokumen kontrak bukan inspeksi schema database aktual; tipe kolom, index, dan constraint harus diverifikasi sebelum implementasi.
- Hak tulis akun melalui dashboard adalah pengecualian terhadap prinsip operasi domain lewat API. Harus dibatasi, diuji, dan diaudit.
- Pembacaan audit read-only saja tidak cukup untuk mencatat aksi pengelolaan akun. Usulan hak `INSERT` audit di atas perlu disetujui bersama pemilik gateway.
- Pengelolaan sesi Laravel dapat memakai storage lokal pada satu VPS; jika dashboard berjalan di beberapa instance, strategi sesi/cache bersama perlu diputuskan.

## 3. Interface Design

Dashboard menggunakan halaman server-rendered Laravel Blade. Browser hanya berkomunikasi dengan Laravel; Laravel yang mengakses Payment Gateway API dan database.

### Halaman & Aksi Dashboard

| Method | Route dashboard | Fungsi | Akses |
|---|---|---|---|
| `GET` | `/login` | Form login staf | Publik |
| `POST` | `/login` | Verifikasi staf via DB read-only, buat sesi | Publik |
| `POST` | `/logout` | Akhiri sesi | Login |
| `GET` | `/` | Ringkasan navigasi/status operasional | Login |
| `GET` | `/oauth-clients` | Daftar client dan filter revoked | Admin/super-admin |
| `GET` | `/oauth-clients/create` | Form pembuatan client | Admin/super-admin |
| `POST` | `/oauth-clients` | Buat client lewat API | Admin/super-admin |
| `GET` | `/oauth-clients/{id}` | Detail client tanpa secret | Admin/super-admin |
| `PATCH` | `/oauth-clients/{id}` | Ubah nama client lewat API | Admin/super-admin |
| `POST` | `/oauth-clients/{id}/regenerate-secret` | Rotasi secret lewat API | Admin/super-admin |
| `DELETE` | `/oauth-clients/{id}` | Revoke client lewat API | Admin/super-admin |
| `GET` | `/referrals` | Daftar referral induk | Login |
| `GET`, `POST` | `/referral-notify-configs` | Daftar/buat konfigurasi anak | Login |
| `GET`, `PATCH`, `DELETE` | `/referral-notify-configs/{id}` | Detail/ubah/archive konfigurasi | Login |
| `POST` | `/referral-notify-configs/{id}/restore` | Pulihkan konfigurasi archived | Login |
| `PUT`, `DELETE` | `/referrals/{id}/notify-url` | Setujui/ganti atau revoke URL induk | Login |
| `PUT`, `DELETE` | `/referral-notify-configs/{id}/notify-url` | Setujui/ganti atau revoke URL anak | Login |
| `GET` | `/webhook-logs` | Daftar log webhook | Login |
| `GET` | `/webhook-logs/{id}` | Detail log dan opsi retry | Login |
| `POST` | `/webhook-logs/{id}/retry` | Minta retry melalui API | Login |
| `GET`, `POST` | `/referrals/{id}/webhook-keys` | Lihat metadata atau terbitkan key | Super-admin |
| `POST` | `/webhook-keys/{id}/activate` | Aktifkan key/rotasi | Super-admin |
| `POST` | `/webhook-keys/{id}/revoke` | Cabut key | Super-admin |
| `GET`, `POST` | `/ip-whitelists` | Daftar/tambah whitelist | Login |
| `PATCH`, `DELETE` | `/ip-whitelists/{id}` | Ubah atau revoke whitelist | Login |
| `GET` | `/staff-accounts` | Daftar akun staf | Super-admin |
| `POST` | `/staff-accounts` | Buat akun melalui DB workflow | Super-admin |
| `PATCH` | `/staff-accounts/{id}` | Ubah profil/status akun | Super-admin |
| `POST` | `/staff-accounts/{id}/reset-password` | Reset password akun | Super-admin |
| `PATCH` | `/staff-accounts/{id}/role` | Ubah role lewat API gateway | Super-admin |
| `GET` | `/audit-logs` | Cari/tampilkan audit dari DB read-only | Sesuai kebijakan akses audit |

Route dashboard adalah antarmuka internal; path dan payload API gateway tetap mengikuti kontrak integrasi.

### Pola UI
- Navigasi utama: **Ringkasan**, **OAuth Clients**, **Referral & Webhook**, **Webhook Logs**, **IP Whitelist**, **Akun Staf**, **Audit**.
- UI admin mengikuti Able Pro. Semua halaman admin mewarisi `resources/views/layouts/app.blade.php`; gunakan komponen, class, plugin, dan asset Able Pro sebelum membuat styling khusus. Lihat `.ai/guidelines/ui-development/README.md` dan referensi salinan di `.ai/guidelines/ui-development/template/`.
- Jangan menambahkan Tailwind atau framework UI lain di samping Able Pro. Pengecualian komponen harus mengikuti proses dokumentasi pada panduan UI dan tidak mengizinkan layout global duplikat.
- Menu dan aksi disesuaikan role, tetapi setiap aksi tetap divalidasi server dan Payment Gateway API.
- Aksi revoke, rotasi key, perubahan role, dan reset password meminta konfirmasi.
- Secret baru ditampilkan pada halaman hasil satu kali, dengan peringatan agar segera disalin dan disimpan aman.
- Halaman whitelist menampilkan peringatan tetap: **“Enforcement belum aktif; konfigurasi ini tidak membatasi akses jaringan.”**
- Form URL menampilkan status approval serta aturan HTTPS di production.
- Error API ditampilkan sebagai pesan aman; assertion, key, dan detail kredensial tidak ditampilkan.

### Keputusan yang Masih Perlu Dikonfirmasi
Endpoint untuk pembacaan log/retry dan akun staf belum dirinci lengkap pada kontrak; endpoint audit-read juga belum disebutkan. Route dashboard di atas adalah rancangan UI, bukan klaim bahwa endpoint API tersebut sudah tersedia.

## 4. Alur Logika & Business Rules

### Alur Login
1. Staf mengirim kredensial melalui form login HTTPS.
2. Laravel membaca user aktif melalui koneksi database read-only dan memverifikasi password terhadap hash bcrypt.
3. Jika valid, Laravel membuat sesi, memperbarui session ID, lalu mengarahkan pengguna ke dashboard.
4. Akun inactive atau kredensial salah ditolak dengan pesan generik.
5. Status/role divalidasi kembali sesuai kebijakan sesi agar perubahan akses tidak tertahan lama.

### Alur Request ke Payment Gateway
1. Laravel membentuk method, raw request-target (path + query), dan body final yang akan dikirim.
2. Laravel menghitung lowercase hex SHA-256 dari byte body persis yang akan dikirim.
3. Backend membuat assertion JWT RS256 dengan `kid`, `iss`, `aud`, subject `users.id` kanonis, timestamp, UUID v4 baru untuk `jti`, `htm`, `htu`, dan `body_sha256`.
4. Laravel mengirim request dengan header `X-Dashboard-Assertion`; assertion tidak dipakai ulang untuk retry.
5. API memvalidasi signature, actor, status dan role terkini, serta replay protection; dashboard menampilkan hasil tanpa membocorkan detail sensitif.

### Alur Pengelolaan Akun
1. Super-admin memilih aksi akun staf.
2. Backend memverifikasi sesi dan role terkini; identitas root tetap berasal dari konfigurasi deployment.
3. Perubahan profil/status/password dijalankan memakai koneksi dengan hak tulis terbatas—tanpa hak mengubah `role`.
4. Aksi akun dan audit terkait perlu berada dalam transaksi yang sama; rancangan koneksi dan event audit harus divalidasi terhadap schema aktual.
5. Perubahan role diarahkan ke `PATCH /api/admin/users/{userId}/role`, bukan ke database.
6. Bootstrap akun root dilakukan lewat workflow deployment aman, bukan kredensial default atau form publik.

### Business Rules Utama
- Hanya user `active` yang dapat memakai dashboard/API. Role `NULL` tetap dapat mengelola fitur operasional sesuai kontrak; OAuth client memerlukan `admin` atau `super-admin`; pengelolaan role dan server key memerlukan super-admin root.
- OAuth client hanya mencakup first-party client `client_credentials`; secret hanya tersedia sekali saat create/regenerate. Revoke mempertahankan record dan mencabut token terkait.
- URL webhook harus disetujui untuk menjadi URL efektif. URL anak dapat fallback ke URL induk yang disetujui; bila keduanya tidak tersedia, tidak ada tujuan outbound.
- Retry webhook memakai `event_id` yang sama. 2xx adalah ACK; 429, 5xx, timeout, dan network failure retryable; 4xx selain 429 tidak otomatis diulang.
- IP whitelist hanya mengelola konfigurasi, tidak menegakkan akses jaringan dan tidak mengubah perilaku callback H2H.
- Secret, assertion, password/hash, signature, dan credential tidak boleh masuk log atau audit metadata.
- Assertion tidak boleh dicatat atau digunakan ulang; request ulang setelah timeout harus ditandatangani dengan `jti` baru.

## 5. Keamanan, Performa, & Deployment

### Keamanan
- Paksa HTTPS dan gunakan cookie sesi `Secure`, `HttpOnly`, serta `SameSite` yang sesuai; aktifkan proteksi CSRF pada form.
- Verifikasi bcrypt hanya melalui koneksi read-only. Gunakan pesan login generik dan pembatasan percobaan login.
- Pisahkan kredensial DB untuk login, pengelolaan akun, dan pembacaan audit. Hak tulis akun harus dibatasi; koneksi pengelolaan akun tidak boleh mengubah `role`.
- Perubahan role dan operasi domain dilakukan melalui API, dengan assertion RS256 baru untuk setiap request.
- Private key disediakan melalui secret manager atau konfigurasi deployment terlindungi, tidak disimpan di repository dan tidak dicatat ke log.
- Redaksi secret, password/hash, assertion, token, signature, dan credential pada log serta error reporting.
- Untuk data audit, batasi akses ke kolom yang dibutuhkan dan jangan menyediakan fungsi edit/hapus histori.
- Validasi akses di backend untuk setiap route sensitif; penyembunyian menu berdasarkan role hanya untuk UX.

### Performa & Reliabilitas
- Gunakan pagination API untuk daftar client dan tabel dashboard; pertahankan batas API 50 client per halaman.
- Hindari query database berulang saat membaca audit dan akun; gunakan filter/paginasi, dan periksa index aktual sebelum mengoptimalkan.
- Timeout request API harus terkonfigurasi. Retry teknis tidak boleh memakai ulang assertion; retry webhook mengikuti aturan domain API.
- Target waktu respons dan ketersediaan belum ditetapkan; ukur baseline saat integrasi dan tetapkan SLO sebelum rollout production.
- VPS tunggal dapat memulai dengan sesi/cache lokal; bila dibuat multi-instance, sesi/cache dan konfigurasi harus dibagikan dengan aman.

### Deployment
- Deploy Laravel pada VPS di belakang reverse proxy HTTPS; batasi akses jaringan database hanya dari host dashboard yang disetujui.
- Sinkronkan waktu host agar timestamp assertion sesuai toleransi clock skew API.
- Konfigurasikan issuer, audience, active `kid`, dan private key dashboard melalui secret/config deployment. Public key yang sesuai harus lebih dulu tersedia pada seluruh instance API sebelum rotasi key.
- Jangan jalankan migrasi dashboard terhadap schema Payment Gateway. Perubahan schema atau privilege DB gateway harus melalui rollout gateway yang disetujui.
- Siapkan backup konfigurasi non-secret, pemantauan kesehatan aplikasi/API, dan prosedur pencabutan key bila terjadi kebocoran.
- Atur logging agar tidak mencatat header assertion, body sensitif, private key, atau secret yang diterima satu kali.

### Development Setup
Constraint project adalah Laravel `^13.17` dan PHP `^8.3`; database menggunakan MariaDB `^11`. Server deployment harus menyediakan versi yang memenuhi constraint tersebut dan kompatibel dengan Payment Gateway. Versi patch server belum dikunci. Runtime lokal yang diverifikasi adalah PHP `8.4.14` dan Laravel `13.46.0`.

Setelah project Laravel tersedia, alur lokal umumnya:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
npm run dev
php artisan serve
```

Jangan mengisi `.env` dengan credential production atau menjalankan migrasi pada database Payment Gateway dari dashboard.

### Keputusan/Tindak Lanjut Sebelum Implementasi
- Verifikasi schema dan index `users`/`audit_logs` yang sebenarnya.
- Sepakati privilege DB untuk operasi tulis akun dan pencatatan audit atomik; akses audit untuk pembacaan tetap read-only.
- Konfirmasi ketersediaan endpoint API untuk log/retry dan rincian responsnya.
- Pastikan runtime VPS memenuhi PHP `^8.3` dan MariaDB `^11`, serta kompatibel dengan Payment Gateway; tetapkan metode penyimpanan secret yang tersedia pada VPS.
- Tetapkan SLO performa/ketersediaan bila dibutuhkan.
