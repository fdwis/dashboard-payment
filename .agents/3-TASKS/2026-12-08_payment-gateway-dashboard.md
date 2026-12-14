# Implementation Tasks — Payment Gateway Dashboard

**Tanggal:** 2026-12-08  
**Sumber:** `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`, dan kontrak integrasi Payment Gateway  
**Status keseluruhan:** In Progress (T-03, T-06, dan T-08 blocked; T-04, T-05, T-09, dan T-10 done)
**Urutan prioritas:** Fondasi lalu MVP  
**Catatan:** Task adalah rencana dan statusnya mengikuti bukti implementasi/verifikasi yang tercatat pada masing-masing task.

## Keputusan yang Disepakati

- Dashboard menggunakan Laravel full-stack/server-rendered Blade dengan Able Pro sebagai design system utama.
- Versi project: Laravel `^13.17`, PHP `^8.3`, dan MariaDB `^11`; versi patch runtime server mengikuti constraint project.
- Database Payment Gateway menggunakan MariaDB `^11`; dashboard akan mengakses database yang sama dengan kredensial serta koneksi terpisah.
- Login memverifikasi hash bcrypt dari koneksi DB read-only.
- Pengelolaan akun dilakukan oleh dashboard melalui koneksi DB tersendiri dengan hak tulis terbatas. Perubahan role harus melalui API, bukan direct DB write.
- Histori audit dibaca melalui koneksi DB read-only.
- Akses domain (OAuth client, referral, URL, webhook, whitelist, role) tetap melalui REST API dan assertion RS256 per request.
- Hosting direncanakan pada VPS di belakang HTTPS reverse proxy.
- Prioritas task: fondasi dan MVP operasional dahulu, kemudian fitur super-admin dan kesiapan deployment.

## Keputusan Terbuka / Gate Implementasi

- Implementasi route lain yang payload/response-nya belum dirinci pada kontrak harus diverifikasi terhadap API sebelum modul terkait dibangun. Akun staf tetap workflow database dashboard, bukan endpoint API umum.
- T-03 merancang privilege minimum dan transaksi akun/audit. Schema aktual `payment_gateway_sandbox` mengonfirmasi `users.role DEFAULT NULL` (SQL NULL). Temuan `DEFAULT 'NULL'` berasal dari schema berbeda `payment_gateway`; grant tetap hanya diterapkan lewat rollout tersendiri yang disetujui.
- Rinci bootstrap developer root melalui workflow dashboard yang aman sesuai kontrak dan konfigurasi `DASHBOARD_ROOT_USER_IDS`.
- T-03 telah memeriksa schema/index/FK/trigger `payment_gateway_sandbox` secara baca-saja; grant dan uji akun aplikasi tetap perlu diverifikasi sebelum rollout.
- Tetapkan metode penyimpanan secret yang tersedia pada VPS dan target SLO bila diperlukan.

## Modul 1 — Fondasi Project

### T-01 — Tetapkan versi Laravel, PHP, dan MariaDB yang kompatibel
- **Deskripsi:** Pilih versi runtime/framework/database berdasarkan kompatibilitas deployment VPS dan kebutuhan kontrak.
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** —
- **Tanggal:** 2026-12-08
- **Estimasi:** 2–4 jam
- **File yang diubah:** `.agents/2-TECH-SPEC.md`, `composer.json`
- **Keputusan:** Laravel `^13.17`, PHP `^8.3`, MariaDB `^11`; versi patch server tidak dikunci dan harus mengikuti constraint project serta kompatibilitas Payment Gateway.
- **Verifikasi:** `composer.json` memakai PHP `^8.3` dan Laravel `^13.17`; `composer validate --no-check-publish` berhasil; `composer check-platform-reqs --lock` berhasil pada PHP `8.4.14`; `php artisan --version` berhasil dan melaporkan Laravel `13.46.0`.
- **Batas verifikasi:** versi patch MariaDB server belum diuji terhadap database live; server akan dikonfigurasi sesuai constraint yang disepakati.

### T-02 — Konfirmasi endpoint dan kontrak API untuk modul dashboard
- **Deskripsi:** Verifikasi method, path, payload, response, error envelope, dan endpoint yang tersedia; fokus pada log/detail/retry dan konfigurasi assertion.
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** —
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–8 jam
- **File yang diubah:** `docs/DASHBOARD-INTEGRATION-REFERENCE.md`, `.agents/2-TECH-SPEC.md`, `config/services.php`
- **Hasil:** Referensi kontrak disalin ke repository dashboard dan Tech Spec diarahkan ke salinan lokal. Method/path, filter/body, response, error, dan aturan retry notify-log diverifikasi terhadap route, controller, resource, service, dan feature test Payment Gateway. Path/method fitur lainnya tetap merujuk kontrak; detail payload/response yang tidak didefinisikan ditandai agar tidak ditebak. Akun staf/audit-read bukan endpoint API umum.
- **Konfigurasi:** `services.payment_gateway` memuat base URL, timeout, issuer, audience, active `kid`, dan map private key JSON dari environment. Tidak ada credential/key nyata yang ditambahkan.
- **Verifikasi:** Pemeriksaan statis kontrak terhadap implementasi dan test Payment Gateway; `php -l config/services.php`, `php artisan config:clear`, serta `php artisan config:cache` (bila berhasil) dan `php artisan config:clear` setelahnya.

### T-03 — Sepakati matriks privilege DB dan pencatatan audit aksi akun
- **Deskripsi:** Tetapkan koneksi dan grant minimum untuk login, account management, dan audit; paksa atribusi actor/event di backend dan catat aksi akun secara atomik. Grant INSERT saja tidak melindungi dari credential database writer yang dikompromikan.
- **Prioritas:** High
- **Status:** Blocked
- **Dependensi:** T-02
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–8 jam
- **File yang diubah:** `config/database.php`, `.env.example`, `.agents/2-TECH-SPEC.md`, `docs/DATABASE-ACCESS.md`, `.agents/3-TASKS/2026-12-08_payment-gateway-dashboard.md`
- **Keputusan:** Pemilik Payment Gateway menyetujui INSERT kolom terbatas ke `audit_logs` melalui kredensial account-management untuk login dan aksi pengelolaan akun. Audit viewer memakai credential read-only; account writer tidak memperoleh update/delete audit, delete akun, atau update role.
- **Hasil:** Matriks koneksi/grant minimum, alur audit dan transaksi, event yang direncanakan, batas atribusi actor, serta prosedur verifikasi ditulis di Tech Spec dan `docs/DATABASE-ACCESS.md`. Tidak ada grant atau perubahan database yang dijalankan.
- **Verifikasi schema:** Query baca-saja yang mengkualifikasi penuh `payment_gateway_sandbox` mengonfirmasi MariaDB 11.4.2; `users` InnoDB dengan PK bigint unsigned, unique email, dan `role VARCHAR(50) NULL DEFAULT NULL`; `audit_logs` InnoDB dengan FK actor (`ON DELETE/UPDATE RESTRICT`), indeks histori, `changes LONGTEXT` dengan constraint `JSON_VALID`, dan tanpa trigger pada kedua tabel. Temuan schema berbeda `payment_gateway` tidak dianggap bukti sandbox. `SHOW GRANTS` sebelumnya menunjukkan account inspeksi root, bukan account dashboard.
- **Kredensial tersedia:** Pengguna menyatakan telah membuat credential dengan username `apiPay`; credential ini dipetakan ke koneksi account-management `gateway_account`. Password tidak dicatat. Credential auth read-only terpisah dan audit reader read-only tetap diperlukan.
- **Implementasi konfigurasi:** Koneksi `gateway_auth`, `gateway_account`, dan `gateway_audit` kini mensyaratkan database, username, dan password spesifik per koneksi; konfigurasi tersebut tidak lagi fallback ke `DB_DATABASE`, `DB_USERNAME`, atau `DB_PASSWORD`. `.env.example` mencantumkan sandbox, username `apiPay` untuk account-management, dan placeholder dua akun read-only. Tidak ada `.env` lokal atau secret yang diubah.
- **Verifikasi kode:** `php artisan test --compact` lulus (58 tes, 331 assertion); `vendor/bin/pint --dirty --format agent` dan `git diff --check` berhasil. Pemeriksaan config dengan environment uji menunjukkan `gateway_account` memakai username `apiPay`, sedangkan `gateway_auth` dan `gateway_audit` memakai username khusus terpisah meskipun `DB_USERNAME` berbeda; ketiganya menunjuk schema `payment_gateway_sandbox`. Tidak ada password yang ditampilkan.
- **Verifikasi ulang berdasarkan informasi pengguna:** Pengguna mengonfirmasi dashboard dan API production memakai host/server MariaDB yang sama; grant yang dilaporkan untuk `apiPay` memakai host `localhost`, sehingga scope lokal tampak sesuai untuk deployment tersebut. Namun, identity akun pada koneksi aplikasi belum dibuktikan (`CURRENT_USER()`). Grant `apiPay` yang dilaporkan berlaku pada seluruh schema `payment_gateway` dan `payment_gateway_sandbox`, mencakup `SELECT/INSERT/UPDATE/DELETE` serta privilege DDL/administratif schema (antara lain `CREATE`, `DROP`, `ALTER`, `TRIGGER`, routine/event). Ini bukan least privilege untuk dashboard: account dapat menghapus data, mengubah/menghapus objek schema, dan mengakses schema non-sandbox `payment_gateway`. Grant disampaikan pengguna, belum diverifikasi langsung menggunakan `SHOW GRANTS`.
- **Blocker/verifikasi operasional:** Jangan gunakan grant yang dilaporkan untuk koneksi runtime dashboard; perlu pencabutan hak luas/schema produksi dan provisioning ulang grant tabel/kolom minimum setelah disetujui. Credential/grant auth read-only dan audit reader belum dibuktikan. Uji operasi terlarang, atomisitas, dan rollback transaksi belum dijalankan pada sandbox. Tidak ada koneksi/query database eksternal, GRANT, atau mutasi data/schema yang dijalankan dalam verifikasi ini. Jangan menambah grant INSERT/UPDATE role sebagai workaround.
- **Referensi GRANT (rancangan, belum dijalankan):** Tinjau `SHOW GRANTS FOR 'apiPay'@'localhost'` terlebih dahulu. Setelah target environment dan dampak pencabutan disetujui DBA, cabut privilege schema-level yang luas dari `payment_gateway` dan `payment_gateway_sandbox`, lalu grant hanya tabel/kolom minimum. Untuk kebutuhan kode saat ini (insert audit login sukses), contoh sandbox:
  ```sql
  REVOKE ALL PRIVILEGES, GRANT OPTION ON `payment_gateway`.*
      FROM 'apiPay'@'localhost';
  REVOKE ALL PRIVILEGES, GRANT OPTION ON `payment_gateway_sandbox`.*
      FROM 'apiPay'@'localhost';

  GRANT INSERT (`actor_user_id`, `subject_type`, `subject_id`, `event`,
                `changes`, `reason`, `request_id`)
      ON `payment_gateway_sandbox`.`audit_logs`
      TO 'apiPay'@'localhost';
  ```
  Untuk production, gunakan `payment_gateway.audit_logs` sebagai target grant dan jangan grant kedua schema kecuali dibutuhkan secara eksplisit. Jika kelak workflow account CRUD disetujui/diimplementasikan, tambahkan `SELECT`/`INSERT`/`UPDATE` kolom `users` yang benar-benar diperlukan; jangan beri `DELETE`, akses tulis `role`, baca `password`, atau DDL. Pastikan tidak ada privilege tabel/global/role lain yang tetap memberi akses luas. Verifikasi ulang `SHOW GRANTS` dan `CURRENT_USER()` dari koneksi aplikasi. Semua SQL di atas hanya referensi; tidak dijalankan.
- **Batas jaminan:** actor diturunkan server-side dan tidak dapat dipilih melalui request biasa; INSERT-only tidak melindungi dari account database writer yang dikompromikan atau superuser. Credential tersebut harus dianggap sebagai trusted capability dan dibatasi secara operasional.
- **Verifikasi:** Inspeksi read-only schema/index/FK/trigger sandbox selesai; belum ada uji grants atau transaksi menggunakan account aplikasi. Status tetap Blocked sampai verifikasi grant dan uji transaksi/penolakan privilege yang disetujui lulus.

### T-04 — Bootstrap aplikasi Laravel Blade dan konfigurasi development lokal
- **Deskripsi:** Buat scaffold aplikasi Laravel sesuai versi yang disepakati, pasang frontend dasar, serta siapkan konfigurasi development tanpa credential production.
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-01
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–8 jam
- **File yang diubah:** `composer.json`, `routes/`, `resources/`, `.env.example`
- **Hasil:** Route beranda bernama `home` memakai layout Blade global Able Pro; asset runtime theme lokal disalin ke `public/assets/`; Vite tidak lagi memakai Tailwind. `.env.example` memakai database development `payment_gateway`, placeholder username tanpa credential production, serta driver file/sync agar runtime lokal tidak bergantung pada tabel service database. Perintah migrasi otomatis di Composer setup dihapus untuk melindungi schema Gateway.
- **Verifikasi:** `npm install --ignore-scripts`, `npm run build`, `php artisan view:cache`, `php artisan test --compact` (2 test lulus), `composer validate --no-check-publish`, `php artisan route:list --except-vendor`, dan pemeriksaan konfigurasi efektif menunjukkan database default `payment_gateway`. Tidak ada migrasi atau query mutasi database dijalankan; `.env` lokal tidak diubah.
- **Batas verifikasi:** Belum dilakukan uji visual browser/responsiveness. Konfigurasi PHPUnit yang sudah ada tetap memakai `payment_gateway_sandbox`; pengujian ini tidak memverifikasi koneksi/grant aplikasi T-03.

### T-05 — Siapkan baseline test dan pemeriksaan kualitas
- **Deskripsi:** Pastikan test runner dan pemeriksaan kualitas dapat dijalankan untuk baseline project.
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** T-04
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–6 jam
- **File yang diubah:** `phpunit.xml`, `tests/`, konfigurasi quality tools
- **Hasil:** Smoke test feature beranda memverifikasi response sukses, view `home`, dan teks bootstrap yang terlihat. Konfigurasi PHPUnit yang sudah ada dipertahankan; test runner berjalan tanpa migrasi database. Tidak perlu menambah dependency atau konfigurasi quality tool baru.
- **Verifikasi:** Baseline sebelum perubahan: 2 test lulus. Setelah perubahan: `php artisan test --compact` lulus (2 test, 4 assertion); `vendor/bin/pint --dirty --format agent`, `composer validate --no-check-publish`, `npm run build`, dan `git diff --check` berhasil.
- **Batas verifikasi:** Test yang tersedia tidak memakai database; keberhasilan suite tidak membuktikan konektivitas maupun grant pada `payment_gateway_sandbox`. Tidak ada migrasi, seeding, atau operasi mutasi database yang dijalankan.

## Modul 2 — Autentikasi & Integrasi API

### T-06 — Buat koneksi database autentikasi read-only dan provider user
- **Deskripsi:** Baca kolom user minimum, status, role, dan hash bcrypt dari koneksi read-only; jangan gunakan koneksi ini untuk menulis.
- **Prioritas:** High
- **Status:** Blocked
- **Dependensi:** T-01, T-03, T-04
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–8 jam
- **File yang diubah:** `config/database.php`, `config/auth.php`, `app/Providers/AppServiceProvider.php`, `app/Auth/`, `tests/Unit/Auth/`
- **Hasil implementasi:** Ditambahkan koneksi bernama `gateway_auth` dengan credential khusus berbasis environment dan fallback ke credential DB lokal (username fallback `root`); koneksi default tetap tidak berubah. `GatewayUser` terikat eksplisit ke koneksi tersebut. Provider autentikasi mengambil hanya kolom `id`, `name`, `email`, `password`, `role`, dan `status`, menggunakan validasi hash bawaan Laravel, tidak mencari remember token, menolak update remember token, dan menonaktifkan rehash agar jalur provider tidak menulis. Tidak ada migrasi atau mutasi data gateway; `.env` lokal tidak diubah.
- **Verifikasi kode:** `php artisan test --compact` lulus (6 test, 22 assertion); `vendor/bin/pint --dirty --format agent`, `php artisan view:cache`, `php artisan config:show database.default` (tetap `mariadb`), `php artisan config:show auth.providers.users`, dan `git diff --check` berhasil.
- **Blocker/verifikasi operasional:** Tetap Blocked mengikuti T-03. Credential `root` punya privilege luas sehingga pembatasan read-only hanya dibuktikan pada perilaku provider, bukan hak database. Konektivitas dan grant khusus aplikasi ke gateway belum diuji; sebelum status Done perlu akun/grant read-only yang disetujui dan verifikasi terhadap environment yang benar.

### T-07 — Implementasikan login/logout berbasis sesi
- **Deskripsi:** Tambahkan login/logout, regenerasi session ID, CSRF protection, pembatasan percobaan, dan pesan kegagalan generik.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-06
- **Tanggal:** 2026-12-08
- **Estimasi:** 6–10 jam
- **File yang diubah:** `routes/web.php`, `app/Http/Controllers/Auth/`, `resources/views/auth/`, `tests/Feature/Auth/`
- **Hasil verifikasi kode:** Alur login/logout berbasis sesi telah diimplementasikan. Ditemukan regresi saat email berbentuk array ditolak: nilai `old('email')` diteruskan ke Blade dan menyebabkan HTTP 500 ketika halaman login dirender kembali. View kini hanya menampilkan nilai lama jika bertipe string; tes POST → GET memastikan halaman login berhasil dirender dan password tidak terekspos.
- **Verifikasi:** Tes regresi terbukti gagal sebelum perbaikan dan lulus setelahnya. Tes auth lulus (16 tes, 132 assertion); seluruh suite lulus (32 tes, 171 assertion). `vendor/bin/pint --dirty --format agent`, `php artisan view:cache`, `php artisan route:list --except-vendor`, dan `git diff --check` berhasil.
- **Gate operasional yang belum diverifikasi:** Akun/grant least-privilege T-03/T-06 belum diuji pada sandbox; atribut cookie sesi pada deployment HTTPS juga belum diverifikasi. Tes kode tidak membuktikan kedua kondisi operasional tersebut. Jangan tandai `Done` sebelum gate yang relevan disetujui dan diverifikasi.

### T-08 — Implementasikan middleware/policy status dan role
- **Deskripsi:** Lindungi route sesuai status dan kewenangan; operasi super-admin harus diverifikasi server-side dan mengikuti status/role terbaru.
- **Prioritas:** High
- **Status:** Blocked
- **Dependensi:** T-07, T-02
- **Tanggal:** 2026-12-08
- **Estimasi:** 6–10 jam
- **File yang diubah:** `app/Http/Middleware/`, `app/Policies/`, `routes/web.php`, `tests/Feature/Authorization/`
- **Hasil implementasi:** Pemeriksaan akun aktif tetap memuat ulang status dan role terkini pada setiap request; Gate pengelolaan role dan webhook key mensyaratkan akun `active`, role `super-admin`, dan ID yang tercantum dalam `DASHBOARD_ROOT_USER_IDS`. Daftar kosong atau memuat ID tidak valid menolak akses. Gate OAuth client tetap menerima `admin`/`super-admin`. Tidak ada akun atau data database yang dibuat/diubah.
- **Verifikasi kode:** `php artisan test --compact tests/Feature/Authorization/GatewayAuthorizationTest.php` lulus (15 tes, 28 assertion); `php artisan test --compact tests/Feature/Authorization tests/Feature/Auth` lulus (31 tes, 160 assertion); seluruh suite `php artisan test --compact` lulus (37 tes, 181 assertion). `vendor/bin/pint --dirty --format agent`, `php artisan view:cache`, `php artisan route:list --except-vendor`, dan `git diff --check` berhasil.
- **Verifikasi sandbox:** Query baca-saja terhadap `payment_gateway_sandbox.users` mengonfirmasi ID `1` berstatus `active` dan role `super-admin`. Konfigurasi efektif aplikasi lokal menunjukkan `DASHBOARD_ROOT_USER_IDS=1`; konfigurasi `gateway_auth` lokal masih menunjuk database `payment_gateway`, bukan sandbox. Tidak ada mutasi database.
- **Batas verifikasi:** Konfigurasi allowlist pada API dan dashboard deployment, koneksi/grant akun aplikasi untuk sandbox (T-03/T-06), serta route bisnis pengelolaan role dan webhook key belum diverifikasi; route tersebut belum ada di aplikasi. Status tetap `Blocked`; jangan tandai `Done` sampai gate yang relevan di setiap environment diverifikasi.

### T-09 — Buat service signing assertion RS256
- **Deskripsi:** Buat JWT per request dengan `kid`, claim wajib, timestamp, dan UUID v4 `jti` unik; kunci hanya dari secret/config deployment terlindungi.
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-01, T-02
- **Tanggal:** 2026-12-08
- **Estimasi:** 8–12 jam
- **File yang diubah:** `app/Services/DashboardAssertion/`, `config/services.php`, `tests/Unit/`
- **Hasil implementasi:** `DashboardAssertionSigner` membuat JWT compact menggunakan `firebase/php-jwt` RS256. Signer memvalidasi method, raw request-target, subject kanonis, issuer/audience, `active_kid`, serta PEM private RSA minimal 2048-bit; memulihkan escaped newline; dan membentuk seluruh claim kontrak dengan `jti` UUID v4 baru dan hash SHA-256 atas byte body yang diterima. Tidak membuat key atau mencatat secret/assertion.
- **Verifikasi:** Tes unit T-09 lulus (7 tes, 48 assertion); seluruh suite lulus (44 tes, 229 assertion); Pint lulus; `composer validate --no-check-publish` dan `git diff --check` lulus. Test runner lokal memerlukan `OPENSSL_CONF` menunjuk ke file `extras/ssl/openssl.cnf` PHP Laragon karena konfigurasi OpenSSL default runtime tidak ditemukan.
- **Batas:** Pengiriman HTTP dan pembuktian byte request final tetap cakupan T-10; pemetaan error API dan redaksi logging menyeluruh tetap cakupan T-11.

### T-10 — Buat API client yang menandatangani request final
- **Deskripsi:** Kirim `X-Dashboard-Assertion`; pertahankan method, request-target, query mentah, dan byte body secara identik setelah signing.
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-09, T-02
- **Tanggal:** 2026-12-08
- **Estimasi:** 8–12 jam
- **File yang diubah:** `app/Services/PaymentGateway/`, `tests/Feature/Services/`
- **Hasil implementasi:** `DashboardPaymentGatewayClient` membentuk request memakai body mentah, memeriksa method, PSR-7 request-target, dan byte body final sebelum membuat assertion dengan `DashboardAssertionSigner`, lalu memasang `X-Dashboard-Assertion`. Timeout berasal dari config; redirect dan retry otomatis dinonaktifkan. URL HTTP diizinkan di local/development dan ditolak saat production; HTTPS diterima.
- **Verifikasi:** Tes client lulus (8 tes, 49 assertion); seluruh suite lulus (52 tes, 278 assertion); `vendor/bin/pint --dirty --format agent`, `php -l` pada client dan tes, serta `git diff --check` berhasil. Tes memeriksa query mentah/encoding dan parameter berulang, byte body kosong/nonkosong serta hash JWT, `jti` berbeda antar-request, tidak ada retry/redirect otomatis, request yang dimodifikasi middleware ditolak sebelum dikirim, dan kebijakan HTTP/HTTPS per environment. Test runner lokal memakai `OPENSSL_CONF` dari PHP Laragon.
- **Batas verifikasi:** Pengiriman diuji melalui Laravel HTTP fake; belum diuji terhadap endpoint Gateway live atau staging. Pemetaan error dan redaksi log tetap cakupan T-11.

### T-11 — Tangani error API dan redaksi log
- **Deskripsi:** Petakan error ke pesan aman dan pastikan assertion, secret, token, password, serta credential tidak tercatat.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-10
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–8 jam
- **File yang diubah:** `app/Services/PaymentGateway/`, `app/Exceptions/`, `config/logging.php`, `tests/`

### T-12 — Uji alur auth, otorisasi, dan assertion
- **Deskripsi:** Uji login, role, claim signing, body hash, request-target, dan assertion baru saat request diulang.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-07–T-11
- **Tanggal:** 2026-12-08
- **Estimasi:** 8–12 jam
- **File yang diubah:** `tests/Feature/`, `tests/Unit/`

## Modul 3 — Fitur Operasional MVP

### T-13 — Buat layout, navigasi, dan komponen status dashboard
- **Deskripsi:** Buat shell dashboard dan navigasi yang menampilkan menu sesuai kewenangan pengguna.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-08
- **Tanggal:** 2026-12-08
- **Estimasi:** 6–10 jam
- **File yang diubah:** `resources/views/layouts/`, `resources/views/components/`, `routes/web.php`

### T-14 — Buat daftar/filter dan detail OAuth client
- **Deskripsi:** Tampilkan daftar dengan filter revoked dan detail client tanpa secret.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-10, T-13, T-02
- **Tanggal:** 2026-12-08
- **Estimasi:** 6–10 jam
- **File yang diubah:** `app/Http/Controllers/`, `app/Services/PaymentGateway/`, `resources/views/oauth-clients/`, `tests/Feature/`

### T-15 — Implementasikan create, rename, regenerate secret, dan revoke client
- **Deskripsi:** Buat client; tampilkan secret satu kali saja; dukung update nama, rotasi, dan revoke sesuai aturan API.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-14
- **Tanggal:** 2026-12-08
- **Estimasi:** 8–12 jam
- **File yang diubah:** `app/Http/Requests/`, `app/Http/Controllers/`, `resources/views/oauth-clients/`, `tests/Feature/`

### T-16 — Implementasikan daftar referral dan CRUD konfigurasi notify
- **Deskripsi:** Tampilkan referral induk dan buat/lihat/ubah/archive/restore konfigurasi anak melalui API.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-10, T-13, T-02
- **Tanggal:** 2026-12-08
- **Estimasi:** 8–12 jam
- **File yang diubah:** `app/Http/Controllers/`, `app/Services/PaymentGateway/`, `resources/views/referrals/`, `tests/Feature/`

### T-17 — Implementasikan approval/replacement dan revoke URL notify
- **Deskripsi:** Kelola URL induk dan anak; validasi input/HTTPS production dan tampilkan status approval.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-16
- **Tanggal:** 2026-12-08
- **Estimasi:** 6–10 jam
- **File yang diubah:** `app/Http/Requests/`, `app/Http/Controllers/`, `resources/views/referrals/`, `tests/Feature/`

### T-18 — Buat daftar dan detail log webhook
- **Deskripsi:** Tampilkan status dan error yang aman berdasarkan endpoint serta payload terkonfirmasi.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-10, T-13, T-02
- **Tanggal:** 2026-12-08
- **Estimasi:** 6–10 jam
- **File yang diubah:** `app/Http/Controllers/`, `resources/views/webhook-logs/`, `tests/Feature/`

### T-19 — Implementasikan aksi retry webhook
- **Deskripsi:** Minta retry lewat API, tampilkan konfirmasi/hasil, dan jangan mengulang event yang tidak memenuhi kebijakan retry.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-18, T-02
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–8 jam
- **File yang diubah:** `app/Http/Controllers/`, `app/Services/PaymentGateway/`, `resources/views/webhook-logs/`, `tests/Feature/`

### T-20 — Implementasikan pengelolaan IP whitelist
- **Deskripsi:** Buat daftar, tambah, ubah, dan revoke konfigurasi IP melalui API.
- **Prioritas:** Mid
- **Status:** Todo
- **Dependensi:** T-10, T-13, T-02
- **Tanggal:** 2026-12-08
- **Estimasi:** 6–10 jam
- **File yang diubah:** `app/Http/Controllers/`, `app/Http/Requests/`, `resources/views/ip-whitelists/`, `tests/Feature/`

### T-21 — Tampilkan peringatan whitelist belum enforce
- **Deskripsi:** Tegaskan pada UI bahwa konfigurasi tidak membatasi akses jaringan dan tidak mengubah callback H2H.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-20
- **Tanggal:** 2026-12-08
- **Estimasi:** 2–4 jam
- **File yang diubah:** `resources/views/ip-whitelists/`, `tests/Feature/`

### T-22 — Uji integrasi modul operasional
- **Deskripsi:** Uji otorisasi, validasi, error handling, secret satu kali, serta batas retry dan whitelist.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-14–T-21
- **Tanggal:** 2026-12-08
- **Estimasi:** 8–12 jam
- **File yang diubah:** `tests/Feature/`

## Modul 4 — Akun, Role, Server Key & Audit

### T-23 — Rinci dan sepakati bootstrap developer root
- **Deskripsi:** Definisikan workflow dashboard yang aman, integrasi `DASHBOARD_ROOT_USER_IDS`, dan perlindungan root dari edit/nonaktif/downgrade.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-02, T-03
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–8 jam
- **File yang diubah:** `.agents/2-TECH-SPEC.md`, dokumentasi operasional

### T-24 — Implementasikan pengelolaan profil/status akun staf
- **Deskripsi:** Gunakan koneksi DB terbatas; cegah hard-delete dan perubahan `role` langsung.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-03, T-08, T-23
- **Tanggal:** 2026-12-08
- **Estimasi:** 8–12 jam
- **File yang diubah:** `config/database.php`, `app/Services/StaffAccounts/`, `app/Http/Controllers/`, `resources/views/staff-accounts/`, `tests/Feature/`

### T-25 — Implementasikan reset password staf
- **Deskripsi:** Reset password dengan bcrypt, otorisasi super-admin, dan redaksi seluruh data sensitif.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-24
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–8 jam
- **File yang diubah:** `app/Services/StaffAccounts/`, `app/Http/Requests/`, `resources/views/staff-accounts/`, `tests/Feature/`

### T-26 — Implementasikan perubahan role melalui API
- **Deskripsi:** Beri/cabut role `admin` menggunakan endpoint API; jangan menulis `role` melalui koneksi DB dashboard.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-10, T-08, T-02
- **Tanggal:** 2026-12-08
- **Estimasi:** 6–10 jam
- **File yang diubah:** `app/Services/PaymentGateway/`, `app/Http/Controllers/`, `resources/views/staff-accounts/`, `tests/Feature/`

### T-27 — Implementasikan halaman baca audit
- **Deskripsi:** Baca histori dengan filter/paginasi melalui koneksi read-only; jangan sediakan edit/hapus.
- **Prioritas:** Mid
- **Status:** Todo
- **Dependensi:** T-03, T-13
- **Tanggal:** 2026-12-08
- **Estimasi:** 6–10 jam
- **File yang diubah:** `config/database.php`, `app/Http/Controllers/`, `resources/views/audit-logs/`, `tests/Feature/`

### T-28 — Implementasikan lifecycle webhook server key
- **Deskripsi:** Daftar metadata, terbitkan, aktifkan/rotasi, dan cabut key; secret hanya ditampilkan satu kali.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-10, T-08, T-02
- **Tanggal:** 2026-12-08
- **Estimasi:** 8–12 jam
- **File yang diubah:** `app/Services/PaymentGateway/`, `app/Http/Controllers/`, `resources/views/webhook-keys/`, `tests/Feature/`

### T-29 — Uji proteksi root, akun, role, audit, dan key
- **Deskripsi:** Verifikasi otorisasi, lifecycle key, log redaction, dan bahwa audit tidak menyimpan credential/secret.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-23–T-28
- **Tanggal:** 2026-12-08
- **Estimasi:** 8–12 jam
- **File yang diubah:** `tests/Feature/`, `tests/Unit/`

## Modul 5 — Deployment & Verifikasi

### T-30 — Dokumentasikan lingkungan VPS dan prosedur deploy/rollback
- **Deskripsi:** Tetapkan runtime, reverse proxy HTTPS, deployment, dan rollback tanpa menjalankan production rollout otomatis.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-01, T-04
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–8 jam
- **File yang diubah:** `docs/deployment.md`, konfigurasi deploy

### T-31 — Siapkan konfigurasi production dan prosedur key
- **Deskripsi:** Simpan private key melalui mekanisme secret yang disetujui; dokumentasikan rotasi dan revokasi.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-02, T-09, T-30
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–8 jam
- **File yang diubah:** `config/services.php`, `.env.example`, `docs/security.md`

### T-32 — Terapkan kredensial DB least-privilege dan pembatasan jaringan
- **Deskripsi:** Pisahkan kredensial koneksi dan batasi akses database dari host dashboard yang disetujui.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-03, T-30
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–8 jam
- **File yang diubah:** `config/database.php`, dokumentasi operasional

### T-33 — Siapkan logging dan pemantauan aman
- **Deskripsi:** Tambahkan health monitoring dan redaksi; verifikasi assertion/secret tidak muncul dalam log.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-11, T-30
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–8 jam
- **File yang diubah:** `config/logging.php`, `app/`, `docs/operations.md`, `tests/`

### T-34 — Verifikasi otomatis dan manual di sandbox/staging
- **Deskripsi:** Jalankan suite dan uji alur utama pada environment non-production yang disetujui.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-12, T-22, T-29, T-31–T-33
- **Tanggal:** 2026-12-08
- **Estimasi:** 1–2 hari
- **File yang diubah:** `tests/`, laporan verifikasi

### T-35 — Lakukan review keamanan dan keputusan go/no-go
- **Deskripsi:** Tinjau hasil test, risiko tersisa, checklist kesiapan, dan rekomendasi rollout; deployment production membutuhkan persetujuan terpisah.
- **Prioritas:** High
- **Status:** Todo
- **Dependensi:** T-34
- **Tanggal:** 2026-12-08
- **Estimasi:** 4–8 jam
- **File yang diubah:** `docs/security-review.md`, `docs/deployment.md`
