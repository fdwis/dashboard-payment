# TASK LIST â€” Dashboard Payment

**Sumber acuan:** `.agents/1-PRD.md` dan `.agents/2-TECH-SPEC.md`  
**Tanggal pembuatan:** 2026-12-18  
**Status berkas:** Sumber status task utama (indeks di `.agents/3-TASKS.md` hanya tautan)  
**Kondisi project:** Skeleton Laravel 13, belum ada fitur aplikasi â€” task setup project dilewati, diganti fondasi yang relevan.

> Semua task berstatus **Todo** sampai dikerjakan. Estimasi kasar dalam jam kerja.

---

## Ringkasan Modul

| Modul | ID | Jumlah | Estimasi |
|---|---|---|---|
| Fondasi & Konfigurasi | T-01 s.d. T-08 | 8 | 27 jam |
| Autentikasi & Keamanan Akun | T-09 s.d. T-18 | 10 | 34 jam |
| Integrasi Payment Gateway | T-19 s.d. T-21 | 3 | 14 jam |
| Area Internal (`/admin/*`) | T-22 s.d. T-35 | 14 | 49 jam |
| Portal Eksternal (`/portal/*`) | T-36 s.d. T-44 | 9 | 32 jam |
| UX, Keamanan Operasional & Infrastruktur | T-45 s.d. T-51 | 7 | 22 jam |
| Testing, Verifikasi & Rollout | T-52 s.d. T-55 | 4 | 22 jam |

Urutan kritis: Fondasi â†’ Auth/Keamanan â†’ Assertion & Gateway Client â†’ Internal/Portal â†’ UX & Rollout.

---

## Modul 1 â€” Fondasi & Konfigurasi

### T-01 â€” Konfigurasi environment & config Dashboard

- **ID:** T-01
- **Deskripsi:** Menyediakan `config/dashboard.php` dan `config/gateway.php` serta variabel `.env.example` untuk base URL Gateway, assertion active `kid`/private keys/issuer/audience, session cookie, cache prefix, queue mail Dashboard, dan `DASHBOARD_ROOT_USER_IDS`.
- **Modul:** Fondasi & Konfigurasi
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-18
- **Estimasi:** 2 jam
- **File yang diubah:** `config/dashboard.php`, `config/gateway.php`, `.env.example`

### T-02 â€” Migration ledger `dashboard_migrations`

- **ID:** T-02
- **Deskripsi:** Membuat custom migration repository `DashboardMigrationRepository` yang di-bind ke Migrator melalui service provider; merekonsiliasi migration skeleton default (`users`, `sessions`, `password_reset_tokens`, `cache`, `jobs`) agar tidak bertabrakan dengan DB Gateway bersama; menulis test yang memastikan `migrate`/`rollback` Dashboard hanya menyentuh ledger `dashboard_migrations` dan migration Dashboard.
- **Modul:** Fondasi & Konfigurasi
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-01
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Support/Migration/DashboardMigrationRepository.php`, `app/Providers/AppServiceProvider.php`, `database/migrations/`, `tests/Feature/Migration/DashboardMigrationLedgerTest.php`

### T-03 â€” Migration & model tabel auth baru

- **ID:** T-03
- **Deskripsi:** Membuat migration, model, cast, dan factory untuk `mfa_challenges`, `email_change_requests`, `login_attempts`, dan `security_events` sesuai skema TECH-SPEC (kolom, tipe, index, FK `users.id` `RESTRICT`).
- **Modul:** Fondasi & Konfigurasi
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-02
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `database/migrations/*`, `app/Models/MfaChallenge.php`, `app/Models/EmailChangeRequest.php`, `app/Models/LoginAttempt.php`, `app/Models/SecurityEvent.php`, `database/factories/*`

### T-04 â€” User model, `GatewayUserProvider`, dan konfigurasi auth/session

- **ID:** T-04
- **Deskripsi:** Memetakan kolom `payment_gateway.users` (`role`, `status`, `account_type`, `organization_id`, `organization_role`), mengunci kolom yang tidak boleh ditulis langsung dari Dashboard, mengonfigurasi guard/session database dan cookie `payment_dashboard_session`.
- **Modul:** Fondasi & Konfigurasi
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-01
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Models/User.php`, `app/Auth/GatewayUserProvider.php`, `config/auth.php`, `config/session.php`

### T-05 â€” Layout & asset runtime

- **ID:** T-05
- **Deskripsi:** Membuat `layouts/app.blade.php` (internal/portal) dan `layouts/auth.blade.php`, mengintegrasikan aset lokal AblePro/Bootstrap 5 + Vite, shell navigasi, CSRF/meta. Memverifikasi konflik Tailwind di `package.json` dengan keputusan Bootstrap/AblePro (perubahan dependency membutuhkan persetujuan).
- **Modul:** Fondasi & Konfigurasi
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-01
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `resources/views/layouts/app.blade.php`, `resources/views/layouts/auth.blade.php`, `resources/js/app.js`, `resources/css/`, `vite.config.js`

### T-06 â€” Komponen Blade reusable & progressive enhancement JS

- **ID:** T-06
- **Deskripsi:** Membuat komponen `alert`, `badge`, `confirm-modal`, `empty-state`, `form-error`, `pagination`, `secret-reveal`, `table`; modul JS `confirm.js`, `submit-guard.js`, `copy-secret.js`, `alerts.js` dengan fallback tanpa JavaScript dan dukungan `aria-live`/fokus.
- **Modul:** Fondasi & Konfigurasi
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-05
- **Tanggal:** 2026-12-18
- **Estimasi:** 5 jam
- **File yang diubah:** `resources/views/components/*.blade.php`, `resources/js/modules/confirm.js`, `submit-guard.js`, `copy-secret.js`, `alerts.js`

### T-07 â€” Middleware & otorisasi UI

- **ID:** T-07
- **Deskripsi:** Membuat middleware `SecurityHeaders` (CSP, `X-Frame-Options`/frame-ancestors, `X-Content-Type-Options`, referrer policy), `EnsureSessionNotExpired` (idle 30 menit/absolute 8 jam), `EnsureFullLogin`, `EnsureInternalUser`, `EnsurePortalUser`, `EnsureRole`, serta `RoleMatrix`; registrasi route di `routes/{web,auth,admin,portal}.php`.
- **Modul:** Fondasi & Konfigurasi
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-04, T-05
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Http/Middleware/*.php`, `app/Support/RoleMatrix.php`, `routes/web.php`, `routes/auth.php`, `routes/admin.php`, `routes/portal.php`, `bootstrap/app.php`

### T-08 â€” Redaksi & secret reveal support

- **ID:** T-08
- **Deskripsi:** Membuat `SensitiveDataRedactor` (allowlist metadata, redaksi secret/credential) dan `SecretReveal` (flash sekali tampil); baseline logging aman tanpa secret; unit test redactor.
- **Modul:** Fondasi & Konfigurasi
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-01
- **Tanggal:** 2026-12-18
- **Estimasi:** 2 jam
- **File yang diubah:** `app/Services/Support/SensitiveDataRedactor.php`, `app/Services/Support/SecretReveal.php`, `tests/Unit/SensitiveDataRedactorTest.php`

---

## Modul 2 â€” Autentikasi & Keamanan Akun

### T-09 â€” Login native

- **ID:** T-09
- **Deskripsi:** Implementasi GET/POST `/login`: verifikasi kredensial terhadap `payment_gateway.users`, cek `status=active`, email terverifikasi, tipe akun, dan kelengkapan `organization_id`/`organization_role` untuk eksternal; pesan error generik; regenerasi session ID; redirect ke area sesuai role atau pending MFA untuk privileged user.
- **Modul:** Autentikasi & Keamanan Akun
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-04, T-07, T-08
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Http/Controllers/Auth/LoginController.php`, `app/Services/Auth/LoginService.php`, `app/Http/Requests/Auth/LoginRequest.php`, `resources/views/auth/login.blade.php`, `routes/auth.php`

### T-10 â€” Logout & lifecycle session

- **ID:** T-10
- **Deskripsi:** Implementasi `POST /logout`: invalidasi session, regenerasi token CSRF, hapus cookie session, catat security event; test timeout idle/absolute dan regenerasi session ID.
- **Modul:** Autentikasi & Keamanan Akun
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-09
- **Tanggal:** 2026-12-18
- **Estimasi:** 2 jam
- **File yang diubah:** `app/Http/Controllers/Auth/LoginController.php` (atau controller logout), `routes/auth.php`, test feature auth

### T-11 â€” Rate limit & audit keamanan auth

- **ID:** T-11
- **Deskripsi:** Pencatatan `login_attempts` dan `security_events` dengan metadata allowlist; rate limiter untuk login, OTP, resend verifikasi, reset password, dan perubahan email; respons HTTP 429 atau pesan generik saat batas tercapai.
- **Modul:** Autentikasi & Keamanan Akun
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-03, T-09
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Services/Auth/SecurityEventService.php`, `app/Services/Auth/LoginAttemptService.php`, `app/Providers/AppServiceProvider.php`, `config/dashboard.php`

### T-12 â€” Verifikasi email

- **ID:** T-12
- **Deskripsi:** Halaman status verifikasi email, signed URL verifikasi untuk mengisi `users.email_verified_at`, resend dengan cooldown/rate limit, pemblokiran fitur terproteksi sebelum email terverifikasi, dan mail template verifikasi.
- **Modul:** Autentikasi & Keamanan Akun
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-09, T-11
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Http/Controllers/Auth/EmailVerificationController.php`, `app/Mail/VerifyEmailMail.php`, `resources/views/auth/verify-email.blade.php`, `resources/views/emails/verify-email.blade.php`, `routes/auth.php`

### T-13 â€” MFA Email OTP

- **ID:** T-13
- **Deskripsi:** Implementasi OTP 6 digit acak kriptografis, hash HMAC-SHA256 (bukan plaintext), TTL 5 menit, maksimal 5 percobaan, resend cooldown 60 detik, invalidasi challenge lama, verifikasi constant-time, penandaan `consumed_at`, dan pengiriman email OTP.
- **Modul:** Autentikasi & Keamanan Akun
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-09, T-11
- **Tanggal:** 2026-12-18
- **Estimasi:** 5 jam
- **File yang diubah:** `app/Http/Controllers/Auth/MfaController.php`, `app/Services/Auth/MfaChallengeService.php`, `app/Mail/MfaCodeMail.php`, `resources/views/emails/mfa-code.blade.php`, `routes/auth.php`

### T-14 â€” Proteksi session pending MFA & UI OTP

- **ID:** T-14
- **Deskripsi:** Memastikan session pending MFA tidak dapat mengakses route terproteksi melalui `EnsureFullLogin`; halaman `/mfa` dengan countdown/error aksesibel; test alur pending session.
- **Modul:** Autentikasi & Keamanan Akun
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-13
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Http/Middleware/EnsureFullLogin.php`, `resources/views/auth/mfa.blade.php`, `app/Services/Auth/SessionSecurityService.php`, test feature MFA

### T-15 â€” Reset password

- **ID:** T-15
- **Deskripsi:** Form permintaan reset dengan respons selalu generik, token di `password_reset_tokens` sekali pakai + expiry, simpan password baru, hapus token terkait, invalidasi seluruh session user dan `remember_token`, catat security event.
- **Modul:** Autentikasi & Keamanan Akun
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-09, T-11
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Http/Controllers/Auth/PasswordResetController.php`, `app/Mail/ResetPasswordMail.php`, `resources/views/auth/password/*.blade.php`, `routes/auth.php`

### T-16 â€” Halaman keamanan akun & ubah password

- **ID:** T-16
- **Deskripsi:** `GET /account/security` dan `PUT /account/password`: verifikasi password saat ini, validasi password baru 8â€“255 karakter, simpan hash, regenerasi session saat ini, invalidasi session lain, dan catat security event.
- **Modul:** Autentikasi & Keamanan Akun
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-09, T-11
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Http/Controllers/Auth/AccountSecurityController.php`, `app/Http/Requests/Auth/UpdatePasswordRequest.php`, `resources/views/auth/account-security.blade.php`

### T-17 â€” Ubah email

- **ID:** T-17
- **Deskripsi:** `PUT /account/email` (verifikasi password, validasi format/keunikan, simpan `email_change_requests`, kirim verifikasi ke email baru) dan `GET /account/email/verify/{token}` (update atomik `users.email` + `email_verified_at`, tandai consumed, bersihkan token reset, invalidasi session lain, kirim notifikasi ke email lama, catat `auth.email.changed`).
- **Modul:** Autentikasi & Keamanan Akun
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-16, T-11
- **Tanggal:** 2026-12-18
- **Estimasi:** 5 jam
- **File yang diubah:** `app/Services/Auth/EmailChangeService.php`, `app/Http/Controllers/Auth/AccountSecurityController.php`, `app/Mail/VerifyNewEmailMail.php`, `app/Mail/EmailChangedNoticeMail.php`, `resources/views/auth/email-change*.blade.php`

### T-18 â€” Root protection

- **ID:** T-18
- **Deskripsi:** Implementasi `DASHBOARD_ROOT_USER_IDS` fail-closed dan helper `RootProtection` untuk menolak aksi edit/hapus/nonaktifkan/turunkan role terhadap akun developer root; unit test.
- **Modul:** Autentikasi & Keamanan Akun
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-01, T-08
- **Tanggal:** 2026-12-18
- **Estimasi:** 2 jam
- **File yang diubah:** `config/dashboard.php`, `app/Support/RootProtection.php`, `tests/Unit/RootProtectionTest.php`

---

## Modul 3 â€” Integrasi Payment Gateway

### T-19 â€” `AssertionSigner` RS256

- **ID:** T-19
- **Deskripsi:** Implementasi signed assertion `X-Dashboard-Assertion` dengan header `alg=RS256`, `kid`, dan claim `iss`, `aud`, `sub`, `iat`, `nbf`, `exp`, `jti` UUID v4 unik, `htm`, `htu` (path + raw query tanpa normalisasi), `body_sha256`; TTL maksimal 60 detik; unit test kasus header/claim/binding/body hash.
- **Modul:** Integrasi Payment Gateway
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-01
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Services/Gateway/AssertionSigner.php`, `tests/Unit/AssertionSignerTest.php`, `config/gateway.php`

### T-20 â€” `PaymentGatewayClient` & error mapper

- **ID:** T-20
- **Deskripsi:** HTTP client server-side dengan header `X-Dashboard-Assertion`, timeout koneksi/total terukur; GET boleh retry dengan assertion baru, mutasi tidak di-retry otomatis; `GatewayResponse`, `GatewayException`, pemetaan `401/403/404/409/422/429/5xx`, korelasi `request_id`; tidak membocorkan private key/assertion ke log atau browser; test unit mapper dan HTTP fake.
- **Modul:** Integrasi Payment Gateway
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-19, T-08
- **Tanggal:** 2026-12-18
- **Estimasi:** 6 jam
- **File yang diubah:** `app/Services/Gateway/PaymentGatewayClient.php`, `GatewayResponse.php`, `GatewayException.php`, `GatewayErrorMapper.php`, `tests/Unit/GatewayErrorMapperTest.php`, `tests/Feature/Gateway/PaymentGatewayClientTest.php`

### T-21 â€” Service wrapper domain Admin/Portal & error-to-UX

- **ID:** T-21
- **Deskripsi:** Service domain Admin/Portal yang memanggil `PaymentGatewayClient` per kelompok endpoint Gateway dan memetakan error ke halaman/pesan aman; `401` menghapus session dan redirect ke login.
- **Modul:** Integrasi Payment Gateway
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-20
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Services/Admin/*`, `app/Services/Portal/*`, handler error Gateway

---

## Modul 4 â€” Area Internal (`/admin/*`)

### T-22 â€” Dashboard internal & navigasi role

- **ID:** T-22
- **Deskripsi:** `GET /admin/dashboard` ringkasan area internal dan menu navigasi internal sesuai role (super-admin, staff internal, developer root).
- **Modul:** Area Internal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-06, T-07, T-21
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Http/Controllers/Admin/DashboardController.php`, `resources/views/admin/dashboard.blade.php`, partial navigasi internal, `routes/admin.php`

### T-23 â€” Organisasi: list & create (provisioning)

- **ID:** T-23
- **Deskripsi:** `GET/POST /admin/organizations`: daftar dan form provisioning dengan nama + `code_referal`; Gateway membuat organisasi, OAuth client, referral parent, dan `code_referal` secara atomik; secret OAuth client tampil sekali; penanganan `409`/`422`; hanya super-admin internal.
- **Modul:** Area Internal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-22
- **Tanggal:** 2026-12-18
- **Estimasi:** 5 jam
- **File yang diubah:** `app/Http/Controllers/Admin/OrganizationController.php`, `app/Services/Admin/OrganizationService.php`, `app/Http/Requests/Admin/StoreOrganizationRequest.php`, `resources/views/admin/organizations/*.blade.php`

### T-24 â€” Organisasi: detail, update, revoke

- **ID:** T-24
- **Deskripsi:** `GET/PATCH/DELETE /admin/organizations/{id}`: detail, update tunduk pada lock `code_referal` (`409`), revoke menonaktifkan organisasi dan OAuth client tanpa hard delete dengan konfirmasi.
- **Modul:** Area Internal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-23
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Http/Controllers/Admin/OrganizationController.php`, `app/Http/Requests/Admin/UpdateOrganizationRequest.php`, view detail organisasi, `routes/admin.php`

### T-25 â€” User eksternal: list, create, detail

- **ID:** T-25
- **Deskripsi:** `GET/POST /admin/organizations/{organizationId}/users` dan `GET /admin/organizations/{organizationId}/users/{userId}`: daftar, buat, dan detail user eksternal; validasi email unik; password awal mengikuti kontrak Gateway; verifikasi email tetap diperlukan; hanya super-admin.
- **Modul:** Area Internal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-23
- **Tanggal:** 2026-12-18
- **Estimasi:** 5 jam
- **File yang diubah:** `app/Http/Controllers/Admin/ExternalUserController.php`, `app/Http/Requests/Admin/StoreExternalUserRequest.php`, `resources/views/admin/organizations/users/*.blade.php`, `routes/admin.php`

### T-26 â€” User eksternal: status aktif/nonaktif

- **ID:** T-26
- **Deskripsi:** `PATCH /admin/users/{userId}/status` untuk menonaktifkan/mengaktifkan user eksternal dengan konfirmasi; menolak target root/internal.
- **Modul:** Area Internal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-25
- **Tanggal:** 2026-12-18
- **Estimasi:** 2 jam
- **File yang diubah:** `app/Http/Controllers/Admin/ExternalUserController.php`, `routes/admin.php`, view, test feature

### T-27 â€” Role admin internal (developer root)

- **ID:** T-27
- **Deskripsi:** `PATCH /admin/users/{userId}/role` hanya untuk developer root; memberi/mencabut role `admin`; menolak target root, assignment `super-admin`, dan field tambahan; perubahan tercatat di audit Gateway.
- **Modul:** Area Internal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-18, T-22
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Http/Controllers/Admin/InternalRoleController.php`, `app/Http/Requests/Admin/UpdateInternalRoleRequest.php`, `resources/views/admin/internal-users/*.blade.php`, `routes/admin.php`
- **Catatan kontrak (2026-12-21):** Daftar user internal dibaca dari tabel auth `users` lokal Dashboard dengan filter `account_type=internal`, pencarian, dan pagination; tidak memanggil `GET /api/admin/users` karena endpoint tersebut tidak tersedia di Gateway. Mutasi role tetap melalui `PATCH /api/admin/users/{userId}/role`. Lihat T-63.

### T-28 â€” OAuth client area internal

- **ID:** T-28
- **Deskripsi:** `GET/POST /admin/oauth-clients`, `GET/PATCH/DELETE /admin/oauth-clients/{clientId}`, dan `POST .../regenerate-secret`: metadata client, secret sekali tampil; client revoked tidak dapat diedit/diregenerasi.
- **Modul:** Area Internal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-22
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Http/Controllers/Admin/OAuthClientController.php`, request Admin, `resources/views/admin/oauth-clients/*.blade.php`

### T-29 â€” Referral parent & URL induk

- **ID:** T-29
- **Deskripsi:** `GET/POST /admin/referral-clients`, `GET/PATCH /admin/referral-clients/{id}`, dan `PUT/DELETE /admin/referral-clients/{id}/notify-url`: baca untuk internal aktif, mutasi hanya super-admin; `client_id` valid/unik; `code_referal` 6 digit unik dan terkunci setelah transaksi (`409`).
- **Modul:** Area Internal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-22
- **Tanggal:** 2026-12-18
- **Estimasi:** 5 jam
- **File yang diubah:** `app/Http/Controllers/Admin/ReferralController.php`, `app/Http/Controllers/Admin/NotifyUrlController.php`, request Admin, `resources/views/admin/referral-clients/*.blade.php`
- **Catatan kontrak (2026-12-21):** `PUT /admin/referral-clients/{id}/notify-url` mengirim body Gateway `url_notify` (maks. 255 karakter), bukan `url`. Error `422` Gateway pada `errors.url_notify` dipetakan ke field form `url` dan pesannya harus terlihat. Lihat T-DOC-01. Create Referral Parent memakai select `client_id` dari OAuth Client aktif lintas seluruh halaman `/api/admin/oauth-clients?revoked=false`. Lihat T-84 s.d. T-86.

### T-30 â€” Referral notify config & URL anak

- **ID:** T-30
- **Deskripsi:** `GET/POST /admin/referral-notify-configs`, `GET/PATCH/DELETE .../{id}`, `POST .../{id}/restore`, `PUT/DELETE .../{id}/notify-url`: unique `(referal_client_id, jenis_pembayaran_id)`, archive/restore, penanganan `422` NotifyUrlPolicy, URL induk sebagai fallback; baca internal aktif, mutasi super-admin.
- **Modul:** Area Internal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-29
- **Tanggal:** 2026-12-18
- **Estimasi:** 6 jam
- **File yang diubah:** `app/Http/Controllers/Admin/ReferralNotifyConfigController.php`, `app/Http/Controllers/Admin/NotifyUrlController.php`, request Admin, `resources/views/admin/referral-notify-configs/*.blade.php`
- **Catatan kontrak (2026-12-21):** `PUT /admin/referral-notify-configs/{id}/notify-url` mengirim body Gateway `url_notify` (maks. 255 karakter), bukan `url`. Error `422` Gateway pada `errors.url_notify` dipetakan ke field form `url` dan pesannya harus terlihat. Lihat T-DOC-01. Create admin memakai select `referal_client_id` (Referral Parent lintas halaman) dan `jenis_pembayaran_id` (`GET /api/admin/payment-types`); filter daftar admin memakai select untuk keduanya dengan opsi `Semua`. Lihat T-84 s.d. T-86.

### T-31 â€” Webhook signing key admin

- **ID:** T-31
- **Deskripsi:** `GET/POST /admin/referral-clients/{parentId}/webhook-keys`, `POST /admin/webhook-keys/{keyId}/activate`, `POST /admin/webhook-keys/{keyId}/revoke`: status `pending`, `active`, `retiring`, `revoked`; secret hanya tampil sekali saat issue/rotate; hanya super-admin.
- **Modul:** Area Internal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-29
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Http/Controllers/Admin/WebhookKeyController.php`, `resources/views/admin/webhook-keys/*.blade.php`, `routes/admin.php`
- **Catatan kontrak (2026-12-21):** Respons issue mengembalikan `server_key` di level atas dan secret ditampilkan sekali saat issue. Aktivasi hanya mengaktifkan key `pending`, respons metadata-only tanpa secret. Rotasi adalah issue key baru lalu activate. Tidak ada read-back secret; copy UI tidak boleh menjanjikan secret saat aktivasi. Lihat T-56.

### T-32 â€” IP whitelist admin

- **ID:** T-32
- **Deskripsi:** `GET/POST /admin/ip-whitelists`, `GET/PATCH/DELETE /admin/ip-whitelists/{id}`: CRUD CIDR kanonis + label; revoke menonaktifkan tanpa hard delete; baca internal aktif, mutasi super-admin; UI menjelaskan `enforcement_active: false`.
- **Modul:** Area Internal
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** T-22
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Http/Controllers/Admin/IpWhitelistController.php`, request Admin, `resources/views/admin/ip-whitelists/*.blade.php`

### T-33 â€” Notify log & retry admin

- **ID:** T-33
- **Deskripsi:** `GET /admin/notify-logs`, `GET /admin/notify-logs/{id}`, `POST .../{id}/retry`, `POST /admin/notify-logs/retry-failed`: filter/daftar/detail dengan pagination server-side, payload sensitif diredaksi, retry satu/batch dengan konfirmasi, penanganan snapshot endpoint usang.
- **Modul:** Area Internal
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** T-22
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Http/Controllers/Admin/NotifyLogController.php`, `resources/views/admin/notify-logs/*.blade.php`

### T-34 â€” Data read-only admin

- **ID:** T-34
- **Deskripsi:** `GET /admin/tagihans`, `/admin/pembayarans`, `/admin/transactions`, `/admin/logs`: daftar read-only dengan filter/pencarian/pagination server-side dan redaksi data sensitif.
- **Modul:** Area Internal
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** T-22
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Http/Controllers/Admin/TransactionDataController.php`, `resources/views/admin/data/*.blade.php`

### T-35 â€” Audit log admin

- **ID:** T-35
- **Deskripsi:** `GET /admin/audit-logs` dan `GET /admin/audit-logs/{id}`: list/detail read-only audit global internal dengan filter dan pagination; metadata rahasia tetap tersembunyi.
- **Modul:** Area Internal
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** T-22
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Http/Controllers/Admin/AuditLogController.php`, `resources/views/admin/audit-logs/*.blade.php`

---

## Modul 5 â€” Portal Eksternal (`/portal/*`)

### T-36 â€” Dashboard portal, profil organisasi & navigasi role

- **ID:** T-36
- **Deskripsi:** `GET /portal/dashboard` dan `GET /portal/organization`: ringkasan portal dan profil organisasi; menu sesuai Owner/Admin/Member; `organization_id` diambil dari identitas/session Gateway, bukan input browser.
- **Modul:** Portal Eksternal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-06, T-07, T-21
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Http/Controllers/Portal/DashboardController.php`, `app/Http/Controllers/Portal/OrganizationController.php`, `resources/views/portal/dashboard.blade.php`, `resources/views/portal/organization.blade.php`, partial navigasi, `routes/portal.php`

### T-37 â€” Blokir organisasi nonaktif

- **ID:** T-37
- **Deskripsi:** Menangani penolakan Gateway untuk user organisasi nonaktif: mengakhiri session atau menampilkan halaman akses dihentikan; tidak ada reaktivasi otomatis dari Dashboard.
- **Modul:** Portal Eksternal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-36
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** middleware/handler error portal, `resources/views/portal/blocked.blade.php`, `tests/Feature/Portal/InactiveOrganizationTest.php`

### T-38 â€” OAuth client portal

- **ID:** T-38
- **Deskripsi:** `GET/PATCH /portal/oauth-client` dan `POST /portal/oauth-client/regenerate-secret`: baca untuk semua role, mutasi hanya Owner; plaintext secret hanya tampil sekali; client revoked tidak dapat diubah/diregenerasi.
- **Modul:** Portal Eksternal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-36
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Http/Controllers/Portal/OAuthClientController.php`, request Portal, `resources/views/portal/oauth-client/*.blade.php`

### T-39 â€” Referral notify config & URL portal

- **ID:** T-39
- **Deskripsi:** `GET/POST /portal/referral-notify-configs`, `GET/PATCH/DELETE .../{configId}`, `POST .../{configId}/restore`, `PUT/DELETE .../{configId}/notify-url`, dan `PUT/DELETE /portal/referral-clients/{parentId}/notify-url`: baca semua role, mutasi Owner/Admin, tampilkan fallback URL induk, penanganan `422` NotifyUrlPolicy dan `409`.
- **Modul:** Portal Eksternal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-36
- **Tanggal:** 2026-12-18
- **Estimasi:** 5 jam
- **File yang diubah:** `app/Http/Controllers/Portal/ReferralNotifyConfigController.php` (atau `ReferralController.php`), `app/Http/Controllers/Portal/NotifyUrlController.php`, request Portal, `resources/views/portal/referral-notify-configs/*.blade.php`
- **Catatan kontrak (2026-12-21):** `PUT` untuk URL anak dan URL induk portal mengirim body Gateway `url_notify` (maks. 255 karakter), bukan `url`. Error `422` Gateway pada `errors.url_notify` dipetakan ke field form `url` dan pesannya harus terlihat. Create config portal mengambil `oauth_client_id`/`referal_client_id` dari `GET /api/portal/organization`, memakai native select dari `GET /api/portal/payment-types`, mengirim hanya `jenis_pembayaran_id` dan `display_name` (maks. 100), serta tidak mengirim `referal_client_id`. Filter daftar portal juga memakai native select `jenis_pembayaran_id` dari lookup yang sama dengan opsi `Semua`. Lihat T-69 s.d. T-71 dan T-79.

### T-40 â€” Webhook signing key portal

- **ID:** T-40
- **Deskripsi:** `GET/POST /portal/referral-clients/{parentId}/webhook-keys`, `POST /portal/webhook-keys/{keyId}/activate`, `POST /portal/webhook-keys/{keyId}/revoke`: hanya Owner; secret hanya tampil sekali saat issue/rotate; status key ditampilkan.
- **Modul:** Portal Eksternal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-36
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Http/Controllers/Portal/WebhookKeyController.php`, `resources/views/portal/webhook-keys/*.blade.php`, `routes/portal.php`
- **Catatan kontrak (2026-12-21):** Respons issue mengembalikan `server_key` di level atas dan secret ditampilkan sekali saat issue. Aktivasi hanya mengaktifkan key `pending`, respons metadata-only tanpa secret. Rotasi adalah issue key baru lalu activate. Tidak ada read-back secret; copy UI tidak boleh menjanjikan secret saat aktivasi. Lihat T-56.

### T-41 â€” IP whitelist portal

- **ID:** T-41
- **Deskripsi:** `GET/POST /portal/ip-whitelists`, `GET/PATCH/DELETE /portal/ip-whitelists/{id}`: baca semua role, mutasi Owner/Admin; CIDR kanonis; notice enforcement belum aktif (`enforcement_active: false`).
- **Modul:** Portal Eksternal
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** T-36
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Http/Controllers/Portal/IpWhitelistController.php`, request Portal, `resources/views/portal/ip-whitelists/*.blade.php`

### T-42 â€” Notify log & retry portal

- **ID:** T-42
- **Deskripsi:** `GET /portal/notify-logs`, `GET /portal/notify-logs/{id}`, `POST .../{id}/retry`, `POST /portal/notify-logs/retry-failed`: tenant-scoped; Member read-only, retry hanya Owner/Admin; payload sensitif diredaksi; konfirmasi untuk retry batch.
- **Modul:** Portal Eksternal
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** T-36
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Http/Controllers/Portal/NotifyLogController.php`, `resources/views/portal/notify-logs/*.blade.php`

### T-43 â€” Data read-only portal

- **ID:** T-43
- **Deskripsi:** `GET /portal/tagihans`, `/portal/pembayarans`, `/portal/transactions`, `/portal/logs`: daftar read-only tenant-scoped dengan filter/pagination; akses lintas tenant menghasilkan `404` generik.
- **Modul:** Portal Eksternal
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** T-36
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Http/Controllers/Portal/TransactionDataController.php`, `resources/views/portal/data/*.blade.php`

### T-44 â€” Audit log portal

- **ID:** T-44
- **Deskripsi:** `GET /portal/audit-logs` dan `GET /portal/audit-logs/{id}`: list/detail read-only tenant-scoped; akses lintas tenant `404` generik; metadata rahasia disembunyikan.
- **Modul:** Portal Eksternal
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** T-36
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Http/Controllers/Portal/AuditLogController.php`, `resources/views/portal/audit-logs/*.blade.php`

---

## Modul 6 â€” UX, Keamanan Operasional & Infrastruktur

### T-45 â€” Visibilitas menu/aksi berbasis role & state read-only

- **ID:** T-45
- **Deskripsi:** Menyembunyikan menu/aksi sesuai `RoleMatrix`, menampilkan state read-only/disabled bila relevan; penyembunyian menu bukan pengganti otorisasi backend; test menu role.
- **Modul:** UX, Keamanan Operasional & Infrastruktur
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-22, T-36
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `app/Support/RoleMatrix.php`, helper/directive Blade, view menu/aksi, test Blade/UI

### T-46 â€” Integrasi konfirmasi & progressive enhancement

- **ID:** T-46
- **Deskripsi:** Menerapkan modal konfirmasi untuk aksi sensitif (revoke, archive, regenerate secret, retry batch, perubahan role/status), fallback form biasa tanpa JS, submit guard anti double-submit, copy secret, dan pengumuman `aria-live`; checklist aksesibilitas.
- **Modul:** UX, Keamanan Operasional & Infrastruktur
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-06, T-23 s.d. T-44
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `resources/js/modules/*`, form aksi di view admin/portal, test Blade/UI

### T-47 â€” Garansi secret tampil sekali

- **ID:** T-47
- **Deskripsi:** Memastikan secret OAuth/signing key hanya dirender pada respons aksi terkait, tidak tampil ulang setelah reload/back, dan tidak tercatat log; test feature.
- **Modul:** UX, Keamanan Operasional & Infrastruktur
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-08, T-23, T-28, T-31, T-38, T-40
- **Tanggal:** 2026-12-18
- **Estimasi:** 2 jam
- **File yang diubah:** `app/Services/Support/SecretReveal.php`, `resources/views/components/secret-reveal.blade.php`, `tests/Feature/SecretRevealTest.php`

### T-48 â€” Pemetaan error Gateway konsisten & halaman state

- **ID:** T-48
- **Deskripsi:** Memastikan pemetaan konsisten: `401` logout/redirect login, `403` akses ditolak, `404` tidak ditemukan generik, `409` konflik bisnis, `422` error field, `429` rate limit, `5xx`/timeout error aman; halaman/form menampilkan state loading, kosong, error, sukses, dan read-only.
- **Modul:** UX, Keamanan Operasional & Infrastruktur
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-21, T-22, T-36
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** handler error Gateway, `resources/views/errors/*`, test feature pemetaan error

### T-49 â€” Observability & logging aman

- **ID:** T-49
- **Deskripsi:** Security event allowlist tanpa credential, korelasi `request_id` Dashboardâ€“Gateway bila tersedia, dan test/log review yang memastikan password, OTP, token reset, assertion, private key, client secret, dan signing key tidak pernah masuk log.
- **Modul:** UX, Keamanan Operasional & Infrastruktur
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** T-08, T-11
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `config/logging.php`, `app/Services/Auth/SecurityEventService.php`, `app/Services/Support/SensitiveDataRedactor.php`, test

### T-50 â€” Scheduler cleanup & retensi

- **ID:** T-50
- **Deskripsi:** Command pembersihan `mfa_challenges` dan `email_change_requests` kedaluwarsa (retensi minimal 24 jam untuk troubleshooting) serta prune `login_attempts`/`security_events` sesuai kebijakan operator; dijadwalkan harian; test command.
- **Modul:** UX, Keamanan Operasional & Infrastruktur
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** T-03
- **Tanggal:** 2026-12-18
- **Estimasi:** 3 jam
- **File yang diubah:** `app/Console/Commands/*`, `routes/console.php`, `tests/Feature/Console/PruneAuthDataTest.php`

### T-51 â€” Queue email `dashboard-mail`

- **ID:** T-51
- **Deskripsi:** Semua Mailable Dashboard memakai queue `dashboard-mail` yang terpisah dari worker Gateway; konfigurasi queue dan test `Queue::fake` memastikan email ter-queue pada queue yang benar.
- **Modul:** UX, Keamanan Operasional & Infrastruktur
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** T-01, T-12, T-13, T-17
- **Tanggal:** 2026-12-18
- **Estimasi:** 2 jam
- **File yang diubah:** Mailable Dashboard (`ShouldQueue`, `onQueue('dashboard-mail')`), `config/queue.php`, `.env.example`, `tests/Feature/Mail/QueueRoutingTest.php`

---

## Modul 7 â€” Testing, Verifikasi & Rollout

### T-52 â€” Architecture & guard tests

- **ID:** T-52
- **Deskripsi:** Test arsitektur/guard: tidak ada write Eloquent/DB ke tabel domain Gateway selain tabel auth Dashboard dan kolom `users` yang disepakati; migration ledger hanya menyentuh `dashboard_migrations`; unit test `AssertionSigner`, `GatewayErrorMapper`, `RoleMatrix`, `SensitiveDataRedactor`; HTTP fake memastikan assertion terkirim, private key tidak bocor, mutasi tidak di-retry.
- **Modul:** Testing, Verifikasi & Rollout
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-02, T-07, T-19, T-20
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** `tests/Architecture/NoDirectDomainWriteTest.php`, `tests/Unit/*`, `tests/Feature/Gateway/*`

### T-53 â€” Contract/integration test Gateway sandbox

- **ID:** T-53
- **Deskripsi:** Uji alur utama terhadap Gateway sandbox: lock `code_referal` (`409`), organisasi nonaktif, `NotifyUrlPolicy` (`422`), `enforcement_active: false`, akses lintas tenant `404`, dan end-to-end Dashboard â†” Gateway. Bergantung ketersediaan sandbox dan gate Payment Gateway (T-61, T-89).
- **Modul:** Testing, Verifikasi & Rollout
- **Prioritas:** High
- **Status:** Blocked
- **Dependensi:** T-23 s.d. T-44, T-21
- **Tanggal:** 2026-12-18
- **Estimasi:** 8 jam
- **File yang diubah:** `tests/Feature/Gateway/ContractSandboxTest.php` (env sandbox), checklist kontrak

### T-54 â€” Verifikasi browser/manual & aksesibilitas

- **ID:** T-54
- **Deskripsi:** Verifikasi dialog konfirmasi, submit guard, copy secret, fokus/keyboard, responsivitas, `aria-live`, form dasar tetap berfungsi tanpa JavaScript, dan escaping output Blade; catat hasil verifikasi.
- **Modul:** Testing, Verifikasi & Rollout
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-46, T-47, T-48
- **Tanggal:** 2026-12-18
- **Estimasi:** 6 jam
- **File yang diubah:** test Blade/UI, checklist manual verifikasi

### T-55 â€” Rollout production gate

- **ID:** T-55
- **Deskripsi:** Verifikasi gate produksi: konfigurasi assertion, HTTPS/secure cookie, cache database, akses DB; egress Gateway T-61; status T-89 GO; backup/restore test; provider/SMTP email production aktif; review keamanan dan checklist rilis; runbook rotasi key assertion dan `DASHBOARD_ROOT_USER_IDS` (pembuatan dokumen runbook hanya setelah disetujui).
- **Modul:** Testing, Verifikasi & Rollout
- **Prioritas:** High
- **Status:** Blocked
- **Dependensi:** Semua task
- **Tanggal:** 2026-12-18
- **Estimasi:** 4 jam
- **File yang diubah:** konfigurasi production/checklist rollout, dokumen runbook (bila disetujui)

---

## Catatan & Risiko Kondisi Project

1. **Skeleton Laravel masih default** â€” migration `users`, `sessions`, `password_reset_tokens`, `cache`, `jobs` sudah ada di `database/migrations/`, sedangkan schema `users` milik Gateway dan Dashboard memakai ledger `dashboard_migrations`; ditangani T-02.
2. **Tailwind masih ada di `package.json`** â€” TECH-SPEC menetapkan Bootstrap 5/AblePro tanpa framework tambahan; T-05 perlu memverifikasi/menyesuaikan dependency build dan perubahan dependency memerlukan persetujuan.
3. **Aset AblePro** â€” perlu verifikasi ketersediaan runtime di `public/assets/` sebelum T-05/T-06.
4. **T-53 bergantung pada ketersediaan Gateway sandbox** dan gate Payment Gateway (T-61, T-89).
5. **Total estimasi kasar** Â±200 jam (~25 hari kerja) untuk seluruh modul.
