# TECH SPEC — Dashboard Payment

**Status:** Draft untuk review  
**Tanggal:** 2026-12-17  
**Acuan:** `.agents/1-PRD.md` dan `docs/dashboard-payment-reference.md`

---

## 1. Tech Stack & Arsitektur

### Tech Stack

| Layer | Teknologi | Versi / Keterangan |
|---|---|---|
| Backend | Laravel | 13.x (terpasang `^13.17`) |
| Bahasa | PHP | `^8.3`; verifikasi ekstensi saat deployment |
| Rendering | Blade server-side | Layout internal, portal, auth terpisah |
| UI | AblePro + Bootstrap 5 | Aset lokal; lisensi dan kompatibilitas diverifikasi saat implementasi |
| JavaScript | Vanilla JS | Tanpa Alpine.js, Livewire, Inertia, jQuery, atau SPA framework |
| Build | Vite + Laravel Vite Plugin | Memuat modul JS/CSS yang dibutuhkan |
| Database | MySQL/MariaDB | Database bersama `payment_gateway` |
| DB Access | PDO / Eloquent untuk tabel auth Dashboard | Tidak ada direct write ke tabel domain Gateway |
| Session | Database session | Tabel `sessions`, idle 30 menit, absolute 8 jam |
| Auth | Session guard Laravel + verifikasi email + MFA Email OTP | Password bcrypt kompatibel dengan `payment_gateway.users` |
| Integrasi Gateway | HTTP client server-side | Signed assertion `X-Dashboard-Assertion` RS256 |
| Email | Laravel Mail | Development log/Mailpit; production provider/SMTP nyata |
| Testing | Pest + PHPUnit | Feature, unit, architecture/guard test |
| Formatter | Laravel Pint | Standar format kode proyek |

### Arsitektur Sistem

```text
Browser
  │ HTTPS + cookie session payment_dashboard_session
  ▼
Dashboard Payment (Laravel 13, Blade + Bootstrap 5/AblePro + vanilla JS)
  ├─ Auth & Session
  │    ├─ Login native, verifikasi email, reset/ubah password
  │    ├─ MFA Email OTP untuk privileged user
  │    ├─ Idle/absolute timeout dan logout
  │    └─ Security events & login attempts
  ├─ Middleware & Otorisasi UI
  │    ├─ Full-login guard
  │    ├─ Internal vs portal guard
  │    ├─ Role/permission matrix
  │    └─ Root protection
  ├─ Domain UI
  │    ├─ Area internal /admin/*
  │    └─ Portal tenant /portal/*
  ├─ Gateway Integration
  │    ├─ AssertionSigner RS256
  │    ├─ PaymentGatewayClient
  │    ├─ Error mapper
  │    └─ Redaction & correlation
  └─ Mail / Queue / Scheduler
       ├─ OTP, verifikasi email, reset password, notifikasi email lama
       └─ Cleanup challenge/request dan retensi audit
  │
  │ X-Dashboard-Assertion per request
  ▼
Payment Gateway API (/api/admin/*, /api/portal/*)
  ├─ Verifikasi assertion + replay protection jti
  ├─ Membaca role/status/organisasi terkini
  └─ Otorisasi final + audit domain + tenant isolation
  │
  ▼
Database bersama payment_gateway
  ├─ Existing: users, sessions, password_reset_tokens, cache
  ├─ Auth Dashboard: mfa_challenges, email_change_requests,
  │                  login_attempts, security_events
  └─ Domain Gateway: hanya diakses melalui API Gateway
```

### Prinsip Arsitektur
- **Single source of truth:** Payment Gateway adalah sumber kebenaran identitas, role, status, organisasi, tenant isolation, dan audit domain.
- **No direct domain write:** Dashboard hanya membaca/menulis tabel auth yang disepakati dan seluruh mutasi domain melalui API Gateway.
- **Backend-only integration:** Browser tidak pernah memanggil API Gateway secara langsung; semua request melalui `PaymentGatewayClient`.
- **Server-rendered UI:** Blade menjadi jalur utama; vanilla JS hanya progressive enhancement.
- **Least privilege:** Menu/tombol mengikuti role, tetapi otorisasi final tetap di Gateway.

### Struktur Folder

```text
app/
  Auth/
    GatewayUserProvider.php
  Http/
    Controllers/
      Auth/
        LoginController.php
        MfaController.php
        EmailVerificationController.php
        PasswordResetController.php
        AccountSecurityController.php
      Admin/
        DashboardController.php
        OrganizationController.php
        ExternalUserController.php
        InternalRoleController.php
        OAuthClientController.php
        ReferralController.php
        ReferralNotifyConfigController.php
        NotifyUrlController.php
        WebhookKeyController.php
        IpWhitelistController.php
        NotifyLogController.php
        TransactionDataController.php
        AuditLogController.php
      Portal/
        DashboardController.php
        OrganizationController.php
        OAuthClientController.php
        ReferralController.php
        NotifyUrlController.php
        WebhookKeyController.php
        IpWhitelistController.php
        NotifyLogController.php
        TransactionDataController.php
        AuditLogController.php
    Middleware/
      EnsureFullLogin.php
      EnsureSessionNotExpired.php
      EnsureInternalUser.php
      EnsurePortalUser.php
      EnsureRole.php
      SecurityHeaders.php
    Requests/
      Auth/
      Admin/
      Portal/
  Models/
    User.php
    MfaChallenge.php
    EmailChangeRequest.php
    LoginAttempt.php
    SecurityEvent.php
  Services/
    Auth/
      LoginService.php
      MfaChallengeService.php
      EmailChangeService.php
      SecurityEventService.php
      SessionSecurityService.php
    Gateway/
      AssertionSigner.php
      PaymentGatewayClient.php
      GatewayResponse.php
      GatewayException.php
      GatewayErrorMapper.php
    Admin/
    Portal/
    Support/
      SensitiveDataRedactor.php
      SecretReveal.php
  Support/
    RoleMatrix.php
    Migration/
      DashboardMigrationRepository.php
config/
  dashboard.php
  gateway.php
database/
  migrations/          # Migration auth Dashboard saja (ledger dashboard_migrations)
  seeders/
resources/
  views/
    layouts/
      app.blade.php    # pemilihan layout internal/portal
      auth.blade.php
    components/
      alert.blade.php
      badge.blade.php
      confirm-modal.blade.php
      empty-state.blade.php
      form-error.blade.php
      pagination.blade.php
      secret-reveal.blade.php
      table.blade.php
    admin/
    portal/
    auth/
  js/
    modules/
      confirm.js
      copy-secret.js
      submit-guard.js
      alerts.js
  css/
routes/
  web.php
  auth.php
  admin.php
  portal.php
tests/
  Feature/
    Auth/
    Admin/
    Portal/
    Gateway/
  Unit/
    AssertionSignerTest.php
    GatewayErrorMapperTest.php
    RoleMatrixTest.php
    SensitiveDataRedactorTest.php
  Architecture/
    NoDirectDomainWriteTest.php
```

### Justifikasi
- **Laravel 13:** sudah menjadi basis proyek; menyediakan session, auth, mail, queue, scheduler, HTTP client, dan testing yang sesuai kebutuhan.
- **Blade + Bootstrap 5/AblePro:** sesuai keputusan PRD untuk aplikasi server-side yang ringan dan tidak memerlukan SPA.
- **Database bersama:** identitas dan session sudah berada di `payment_gateway`; Dashboard menggunakan ledger migrasi terpisah agar tidak mengganggu migrasi Gateway.
- **Signed assertion RS256:** memungkinkan Gateway memverifikasi identitas, method, path, query, dan body secara kriptografis tanpa login langsung ke Gateway.

---

## 2. Database Design

### Ringkasan Database

| Item | Detail |
|---|---|
| Database | MySQL/MariaDB `payment_gateway` |
| ORM/Driver | Eloquent untuk model auth Dashboard; PDO/query terbatas untuk flow auth |
| Pendekatan | Relasional |
| Migrasi | Laravel migration dengan ledger terpisah `dashboard_migrations` |
| Kepemilikan | Dashboard hanya memiliki/menulis tabel auth baru dan kolom `users` yang disepakati |

### Prinsip Kepemilikan Database
- Database yang sama dengan Payment Gateway; DB user sama dengan Gateway sesuai keputusan PRD.
- **Tidak ada direct write** Dashboard ke tabel domain Gateway.
- Migration Gateway tetap pemilik schema `users`; Dashboard tidak mengubah struktur `users`.
- Migration Dashboard memakai ledger `dashboard_migrations` agar `migrate`/`rollback` Dashboard tidak memengaruhi migration Gateway.
- Repository migrasi Dashboard dikonfigurasi melalui service provider yang mem-bind migrator dengan `DashboardMigrationRepository`; perilaku ini harus diuji sebelum migration dijalankan.

### Entity Overview

#### Tabel Existing yang Digunakan

| Entity/Tabel | Key Fields / Kontrak Akses | Relasi / Catatan |
|---|---|---|
| `users` | `id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `role`, `status`, `account_type`, `organization_id`, `organization_role` | Sumber identitas internal/eksternal; daftar user internal developer root dibaca lokal dengan filter `account_type=internal`; Dashboard hanya update `password`, `email`, `email_verified_at`, `remember_token` melalui flow terkontrol |
| `sessions` | Session payload Laravel | Cookie Dashboard unik, misalnya `payment_dashboard_session` |
| `password_reset_tokens` | Token reset ter-hash | Sekali pakai; dibersihkan setelah reset/ubah email |

**Kontrak akses `users`:**

| Kolom | Akses Dashboard | Keterangan |
|---|---|---|
| `id`, `name`, `email_verified_at`, `role`, `status`, `account_type`, `organization_id`, `organization_role` | Baca | Dipakai untuk login, routing, dan otorisasi UI |
| `password` | Baca verifikasi + update | Hanya melalui login, reset password, atau ubah password |
| `email`, `email_verified_at` | Update terbatas | Email berubah hanya setelah verifikasi email baru |
| `remember_token` | Update/invalidasi | Remember-me nonaktif di MVP |
| `role`, `status`, `account_type`, `organization_id`, `organization_role` | **Tidak boleh ditulis langsung** | Perubahan melalui API Gateway |

#### Tabel Auth Baru Dashboard

| Entity/Tabel | Key Fields | Relasi |
|---|---|---|
| `mfa_challenges` | `id`, `user_id`, `channel`, `code_hash`, `expires_at`, `attempts`, `max_attempts`, `consumed_at`, `last_sent_at`, `ip_address`, `user_agent` | → `users.id` (N:1, `RESTRICT`) |
| `email_change_requests` | `id`, `user_id`, `old_email`, `new_email`, `token_hash`, `expires_at`, `consumed_at`, `ip_address`, `user_agent` | → `users.id` (N:1, `RESTRICT`) |
| `login_attempts` | `id`, `email`, `user_id`, `ip_address`, `user_agent`, `successful`, `failure_reason`, `created_at` | → `users.id` (N:1, nullable, `RESTRICT`) |
| `security_events` | `id`, `user_id`, `event`, `ip_address`, `user_agent`, `metadata`, `created_at` | → `users.id` (N:1, nullable, `RESTRICT`) |

### Detail Skema Tabel Auth

#### `mfa_challenges`
| Kolom | Tipe/Aturan |
|---|---|
| `id` | BIGINT UNSIGNED PK |
| `user_id` | BIGINT UNSIGNED FK `users.id` `RESTRICT`, wajib |
| `channel` | VARCHAR(20), nilai `email` |
| `code_hash` | VARCHAR(64), HMAC/hash OTP, bukan plaintext |
| `expires_at` | DATETIME wajib |
| `attempts` | SMALLINT UNSIGNED default 0 |
| `max_attempts` | SMALLINT UNSIGNED default 5 |
| `consumed_at` | DATETIME NULL |
| `last_sent_at` | DATETIME wajib |
| `ip_address` | VARCHAR(45) NULL |
| `user_agent` | TEXT NULL |
| timestamps | `created_at`, `updated_at` |

Indeks: `(user_id, consumed_at, expires_at)`, `(expires_at)`.

#### `email_change_requests`
| Kolom | Tipe/Aturan |
|---|---|
| `id` | BIGINT UNSIGNED PK |
| `user_id` | BIGINT UNSIGNED FK `users.id` `RESTRICT`, wajib |
| `old_email` | VARCHAR(255) wajib |
| `new_email` | VARCHAR(255) wajib |
| `token_hash` | VARCHAR(64) wajib |
| `expires_at` | DATETIME wajib |
| `consumed_at` | DATETIME NULL |
| `ip_address` | VARCHAR(45) NULL |
| `user_agent` | TEXT NULL |
| timestamps | `created_at`, `updated_at` |

Indeks: `(user_id, consumed_at)`, `(new_email, consumed_at)`, `(expires_at)`.

#### `login_attempts`
| Kolom | Tipe/Aturan |
|---|---|
| `id` | BIGINT UNSIGNED PK |
| `email` | VARCHAR(255) wajib, tanpa password |
| `user_id` | BIGINT UNSIGNED NULL FK `users.id` `RESTRICT` |
| `ip_address` | VARCHAR(45) NULL |
| `user_agent` | TEXT NULL |
| `successful` | BOOLEAN default false |
| `failure_reason` | VARCHAR(50) NULL, kode internal bukan pesan sensitif |
| `created_at` | DATETIME wajib |

Indeks: `(email, created_at)`, `(ip_address, created_at)`, `(user_id, created_at)`.

#### `security_events`
| Kolom | Tipe/Aturan |
|---|---|
| `id` | BIGINT UNSIGNED PK |
| `user_id` | BIGINT UNSIGNED NULL FK `users.id` `RESTRICT` |
| `event` | VARCHAR(80) wajib, misalnya `auth.login.succeeded`, `auth.mfa.failed`, `auth.email.changed` |
| `ip_address` | VARCHAR(45) NULL |
| `user_agent` | TEXT NULL |
| `metadata` | JSON NULL; hanya metadata aman tanpa OTP/password/token/secret |
| `created_at` | DATETIME wajib |

Indeks: `(user_id, created_at)`, `(event, created_at)`.

### Index Strategy
- `mfa_challenges.(user_id, consumed_at, expires_at)` — lookup challenge aktif/terbaru per user.
- `mfa_challenges.(expires_at)` — cleanup scheduler.
- `email_change_requests.(user_id, consumed_at)` — lookup request aktif per user.
- `email_change_requests.(new_email, consumed_at)` — cek keunikan/request email baru.
- `email_change_requests.(expires_at)` — cleanup scheduler.
- `login_attempts.(email, created_at)` — analitik/rate limit per email.
- `login_attempts.(ip_address, created_at)` — analitik per IP.
- `login_attempts.(user_id, created_at)` — histori per user.
- `security_events.(user_id, created_at)` dan `(event, created_at)` — audit dan investigasi.

### Data Flow
1. User login → Dashboard membaca `users` → membuat session dan/atau challenge OTP di `mfa_challenges`.
2. Aksi keamanan → menulis `login_attempts` dan `security_events` dengan metadata aman.
3. Perubahan email → membuat `email_change_requests`; setelah verifikasi sukses memperbarui `users.email` dan `email_verified_at` secara atomik.
4. Aksi domain (organisasi, user eksternal, referral, webhook, IP whitelist, retry notify, role) → Dashboard memanggil API Gateway → Gateway menulis domain dan `audit_logs`.
5. Data tagihan/pembayaran/transaksi/audit dibaca dari Gateway melalui API, bukan query langsung ke tabel domain.

### Retensi dan Pembersihan
- Scheduler harian membersihkan `mfa_challenges` dan `email_change_requests` kedaluwarsa dengan retensi minimal 24 jam untuk troubleshooting.
- Retensi `login_attempts` dan `security_events` mengikuti kebijakan operator; disarankan minimal 90 hari.
- Session store dibersihkan oleh garbage collection Laravel.

---

## 3. Interface Design

Semua route web memakai session cookie Dashboard, CSRF, dan middleware sesuai area. Browser tidak memanggil API Gateway; route Dashboard memanggil `PaymentGatewayClient` di backend.

### Route Autentikasi dan Akun

| Method | Path | Deskripsi | Auth |
|---|---|---|---|
| GET | `/` | Redirect ke login atau area sesuai role | Optional |
| GET | `/login` | Halaman login native | Guest |
| POST | `/login` | Proses email/password, redirect ke area atau MFA | Guest |
| GET | `/mfa` | Halaman verifikasi OTP | Pending MFA |
| POST | `/mfa/verify` | Verifikasi OTP dan menyelesaikan login | Pending MFA |
| POST | `/mfa/resend` | Kirim ulang OTP dengan cooldown | Pending MFA |
| GET | `/email/verify` | Halaman status verifikasi email | Authenticated |
| GET | `/email/verify/{id}/{hash}` | Signed URL verifikasi email | Signed |
| POST | `/email/verification-notification` | Resend verifikasi email | Authenticated |
| GET | `/password/reset` | Form permintaan reset password | Guest |
| POST | `/password/email` | Kirim link reset dengan respons generik | Guest |
| GET | `/password/reset/{token}` | Form password baru | Guest |
| POST | `/password/reset` | Simpan password baru dan invalidasi session | Guest |
| GET | `/account/security` | Halaman keamanan akun | Full login |
| PUT | `/account/password` | Ubah password | Full login |
| PUT | `/account/email` | Ajukan perubahan email | Full login |
| GET | `/account/email/verify/{token}` | Verifikasi email baru | Signed/token |
| POST | `/logout` | Logout dan invalidasi session | Full login |

### Route Area Internal (`/admin/*`)

| Method | Path | Deskripsi | Auth/Role |
|---|---|---|---|
| GET | `/admin/dashboard` | Ringkasan area internal | Internal aktif |
| GET/POST | `/admin/organizations` | Daftar/buat organisasi eksternal | Super-admin internal |
| GET/PATCH/DELETE | `/admin/organizations/{id}` | Detail/update/revoke organisasi | Super-admin internal |
| GET/POST | `/admin/organizations/{organizationId}/users` | Daftar/buat user eksternal | Super-admin internal |
| GET | `/admin/organizations/{organizationId}/users/{userId}` | Detail user eksternal | Super-admin internal |
| PATCH | `/admin/users/{userId}/status` | Aktif/nonaktifkan user eksternal | Super-admin internal |
| PATCH | `/admin/users/{userId}/role` | Ubah role admin internal | Developer root |
| GET/POST | `/admin/oauth-clients` | Daftar/buat OAuth client | Super-admin internal |
| GET/PATCH/DELETE | `/admin/oauth-clients/{clientId}` | Detail/update/revoke client | Super-admin internal |
| POST | `/admin/oauth-clients/{clientId}/regenerate-secret` | Regenerasi secret sekali tampil | Super-admin internal |
| GET/POST | `/admin/referral-clients` | Daftar/buat referral parent | Baca internal aktif; mutasi super-admin |
| GET/PATCH | `/admin/referral-clients/{id}` | Detail/update referral parent | Baca internal aktif; mutasi super-admin |
| PUT/DELETE | `/admin/referral-clients/{id}/notify-url` | Approval/replacement/revoke URL induk | Super-admin internal |
| GET/POST | `/admin/referral-notify-configs` | Daftar/buat config anak | Baca internal aktif; mutasi super-admin |
| GET/PATCH/DELETE | `/admin/referral-notify-configs/{id}` | Detail/update/archive config | Baca internal aktif; mutasi super-admin |
| POST | `/admin/referral-notify-configs/{id}/restore` | Restore config arsip | Super-admin internal |
| PUT/DELETE | `/admin/referral-notify-configs/{id}/notify-url` | Approval/replacement/revoke URL anak | Super-admin internal |
| GET/POST | `/admin/referral-clients/{parentId}/webhook-keys` | Daftar/terbitkan signing key | Super-admin internal |
| POST | `/admin/webhook-keys/{keyId}/activate` | Aktivasi/rotasi signing key | Super-admin internal |
| POST | `/admin/webhook-keys/{keyId}/revoke` | Cabut signing key | Super-admin internal |
| GET/POST | `/admin/ip-whitelists` | Daftar/tambah IP whitelist | Baca internal aktif; mutasi super-admin |
| GET/PATCH/DELETE | `/admin/ip-whitelists/{id}` | Detail/update/revoke IP whitelist | Baca internal aktif; mutasi super-admin |
| GET | `/admin/notify-logs` | Daftar notify log | Internal aktif |
| GET | `/admin/notify-logs/{id}` | Detail notify log | Internal aktif |
| POST | `/admin/notify-logs/{id}/retry` | Retry satu notify | Internal aktif |
| POST | `/admin/notify-logs/retry-failed` | Retry batch notify gagal | Internal aktif |
| GET | `/admin/tagihans` | Daftar tagihan | Internal aktif |
| GET | `/admin/pembayarans` | Daftar pembayaran | Internal aktif |
| GET | `/admin/transactions` | Daftar transaksi | Internal aktif |
| GET | `/admin/transactions/{id}` | Detail transaksi + request/response payload | Internal aktif |
| GET | `/admin/logs` | Daftar log bank | Internal aktif |
| GET | `/admin/logs/{id}` | Detail log bank + payload tersanitasi | Internal aktif |
| GET | `/admin/audit-logs` | Daftar audit log | Internal aktif |
| GET | `/admin/audit-logs/{id}` | Detail audit log | Internal aktif |

### Route Portal Tenant (`/portal/*`)

| Method | Path | Deskripsi | Auth/Role |
|---|---|---|---|
| GET | `/portal/dashboard` | Ringkasan portal tenant | Owner/Admin/Member |
| GET | `/portal/organization` | Profil organisasi | Owner/Admin/Member |
| GET/PATCH | `/portal/oauth-client` | Metadata/ubah nama OAuth client | Baca semua; mutasi Owner |
| POST | `/portal/oauth-client/regenerate-secret` | Regenerasi secret sekali tampil | Owner |
| GET/POST | `/portal/referral-notify-configs` | Daftar/buat config anak | Baca semua; mutasi Owner/Admin |
| GET/PATCH/DELETE | `/portal/referral-notify-configs/{configId}` | Detail/update/archive config | Baca semua; mutasi Owner/Admin |
| POST | `/portal/referral-notify-configs/{configId}/restore` | Restore config arsip | Owner/Admin |
| PUT/DELETE | `/portal/referral-notify-configs/{configId}/notify-url` | Kelola URL anak | Owner/Admin |
| PUT/DELETE | `/portal/referral-clients/{parentId}/notify-url` | Kelola URL induk | Owner/Admin |
| GET/POST | `/portal/referral-clients/{parentId}/webhook-keys` | Lihat/terbitkan signing key | Owner |
| POST | `/portal/webhook-keys/{keyId}/activate` | Aktivasi/rotasi signing key | Owner |
| POST | `/portal/webhook-keys/{keyId}/revoke` | Cabut signing key | Owner |
| GET/POST | `/portal/ip-whitelists` | Daftar/tambah IP whitelist | Baca semua; mutasi Owner/Admin |
| GET/PATCH/DELETE | `/portal/ip-whitelists/{id}` | Detail/update/revoke IP whitelist | Baca semua; mutasi Owner/Admin |
| GET | `/portal/notify-logs` | Daftar notify log tenant | Owner/Admin/Member |
| GET | `/portal/notify-logs/{id}` | Detail notify log tenant | Owner/Admin/Member |
| POST | `/portal/notify-logs/{id}/retry` | Retry satu notify tenant | Owner/Admin |
| POST | `/portal/notify-logs/retry-failed` | Retry batch notify tenant | Owner/Admin |
| GET | `/portal/tagihans` | Daftar tagihan tenant | Owner/Admin/Member |
| GET | `/portal/pembayarans` | Daftar pembayaran tenant | Owner/Admin/Member |
| GET | `/portal/transactions` | Daftar transaksi tenant | Owner/Admin/Member |
| GET | `/portal/logs` | Daftar log bank tenant | Owner/Admin/Member |
| GET | `/portal/audit-logs` | Daftar audit log tenant | Owner/Admin/Member |
| GET | `/portal/audit-logs/{id}` | Detail audit log tenant | Owner/Admin/Member |

### Pemetaan Endpoint Gateway

| Area Dashboard | Endpoint Gateway |
|---|---|
| Internal | `/api/admin/organizations*`, `/api/admin/users*`, `/api/admin/oauth-clients*`, `/api/admin/referral-clients*`, `/api/admin/referral-notify-configs*`, `/api/admin/webhook-keys*`, `/api/admin/ip-whitelists*`, `/api/admin/notify-logs*`, `/api/admin/audit-logs*`, `/api/admin/tagihans`, `/api/admin/pembayarans`, `/api/admin/transactions*`, `/api/admin/logs*` |
| Portal | `/api/portal/organization`, `/api/portal/oauth-client*`, `/api/portal/payment-types`, `/api/portal/referral-notify-configs*`, `/api/portal/referral-clients*`, `/api/portal/webhook-keys*`, `/api/portal/ip-whitelists*`, `/api/portal/notify-logs*`, `/api/portal/audit-logs*`, `/api/portal/tagihans`, `/api/portal/pembayarans`, `/api/portal/transactions`, `/api/portal/logs` |

### Kontrak UI/Blade
- Layout: `layouts/app.blade.php` untuk area internal/portal, `layouts/auth.blade.php` untuk login/MFA/verifikasi/reset.
- Komponen: tabel server-side pagination, filter query string, badge status, alert/flash `aria-live`, modal konfirmasi, form error terasosiasi, dan secret reveal sekali tampil.
- Semua output dinamis di-escape dengan `{{ }}`; `{!! !!}` hanya untuk konten statis/terpercaya.
- Error Gateway dipetakan ke halaman/pesan aman: `401` → logout/redirect login, `403` → akses ditolak, `404` → tidak ditemukan generik, `409` → konflik bisnis, `422` → error field, `429` → rate limit, `5xx`/timeout → error aman.
- Secret OAuth/signing key hanya dirender pada respons aksi terkait dan tidak pernah ditampilkan ulang.

### Progressive Enhancement JavaScript
- `confirm.js`: dialog konfirmasi aksi sensitif dengan fallback form biasa.
- `submit-guard.js`: mencegah submit ganda dan menampilkan state memproses.
- `copy-secret.js`: copy ke clipboard dengan fallback.
- `alerts.js`: auto-dismiss dan pengelolaan fokus/`aria-live`.
- Opsional: fetch ke route JSON Dashboard sendiri untuk refresh status; tetap memakai session, CSRF, dan middleware role.

---

## 4. Alur Logika & Business Rules

### Alur Login Native
1. User membuka `/login` dan mengirim email/password.
2. Rate limiter memeriksa batas per email+IP.
3. Dashboard mencari user berdasarkan email, memverifikasi password, dan memeriksa `status=active`, `email_verified_at`, `account_type`, serta kelengkapan `organization_id`/`organization_role` untuk eksternal.
4. Jika gagal: catat `login_attempts` dan `security_events` tanpa password, tampilkan pesan generik.
5. Jika bukan privileged: buat session login penuh, regenerate session ID, catat security event, redirect ke area sesuai tipe akun.
6. Jika privileged (internal super-admin atau external Owner/Admin): tandai session pending MFA, buat challenge OTP, kirim email OTP, redirect ke `/mfa`.

### Alur MFA Email OTP
1. Dashboard membuat OTP 6 digit acak kriptografis dan menyimpan hash-nya di `mfa_challenges`.
2. OTP dikirim ke email terverifikasi user; plaintext tidak pernah disimpan atau dilog.
3. User mengirim OTP; sistem memvalidasi challenge belum consumed, belum kedaluwarsa (5 menit), dan percobaan < 5.
4. Hash dibandingkan constant-time. Jika salah: increment attempts, catat event, tampilkan error generik; jika melebihi batas challenge dibatalkan.
5. Jika benar: tandai consumed, regenerate session, set timestamp login penuh, catat audit sukses, redirect.
6. Resend mengikuti cooldown 60 detik dan membuat challenge baru dengan menginvalidasi challenge lama.

### Alur Verifikasi Email
1. User belum terverifikasi diarahkan ke halaman status verifikasi.
2. Link verifikasi memakai signed URL dengan expiry.
3. Setelah verifikasi sukses, isi `users.email_verified_at`, catat security event, dan buka akses login penuh.
4. Resend dibatasi rate limit/cooldown.

### Alur Reset Password
1. Permintaan reset selalu mengembalikan respons generik.
2. Token reset disimpan di `password_reset_tokens`, sekali pakai, dan memiliki expiry.
3. Setelah reset sukses: update `users.password`, hapus token terkait, invalidasi seluruh session user dan `remember_token`, catat security event.
4. User wajib login ulang; user privileged menjalani MFA lagi.

### Alur Ubah Password
1. Wajib login penuh dan email terverifikasi.
2. Form meminta password saat ini, password baru, dan konfirmasi.
3. Sistem memverifikasi password saat ini, memvalidasi password baru (min 8, max 255), menyimpan hash, meregenerasi session saat ini, dan menginvalidasi session lain.
4. Catat security event tanpa credential.

### Alur Ubah Email
1. User mengisi email baru dan password saat ini.
2. Dashboard memverifikasi password, validasi format dan keunikan email baru, menolak user nonaktif.
3. Buat `email_change_requests`, kirim verifikasi ke email baru; email lama tetap aktif.
4. Saat verifikasi: validasi token/expiry/user/status, cek ulang keunikan email baru, update `users.email` dan `email_verified_at` secara atomik, tandai consumed.
5. Hapus token reset password yang tidak relevan, invalidasi session lain, kirim notifikasi ke email lama, catat `auth.email.changed`.
6. Jika token kedaluwarsa/dibatalkan, email lama tetap berlaku dan user dapat membuat request baru sesuai rate limit.

### Alur Logout dan Session Lifecycle
1. Logout menginvalidasi session, meregenerasi token CSRF, dan menghapus cookie session.
2. Middleware memeriksa idle timeout 30 menit dan absolute timeout 8 jam sejak login penuh; jika lewat, session diakhiri.
3. Remember-me nonaktif di MVP.
4. Session ID diregenerasi setelah login/MFA sukses dan setelah perubahan kredensial.

### Alur Request ke Payment Gateway
1. Controller Dashboard memanggil service domain yang memakai `PaymentGatewayClient`.
2. Client membuat assertion RS256 baru dengan header `alg=RS256`, `kid`, serta claim `iss`, `aud`, `sub`, `iat`, `nbf`, `exp`, `jti`, `htm`, `htu`, `body_sha256`.
3. `sub` berisi `users.id` sebagai string desimal positif; `jti` UUID v4 unik; `htu` path + raw query tanpa normalisasi; `body_sha256` hash byte body persis.
4. Client mengirim request server-side dengan header `X-Dashboard-Assertion`.
5. Response Gateway dipetakan ke hasil sukses atau error aman; mutasi tidak di-retry otomatis.
6. GET boleh dicoba ulang dengan assertion baru; error timeout/5xx ditampilkan sebagai error aman.

### Kontrak Payload URL Webhook (`notify-url`)
- Endpoint: `PUT|DELETE /api/admin/referral-clients/{id}/notify-url`, `PUT|DELETE /api/admin/referral-notify-configs/{id}/notify-url`, `PUT|DELETE /api/portal/referral-clients/{parentId}/notify-url`, dan `PUT|DELETE /api/portal/referral-notify-configs/{configId}/notify-url`.
- Body `PUT` wajib memakai field Gateway `url_notify` (string, maksimal 255 karakter) dan boleh menyertakan `reason` opsional (maksimal 1000 karakter). Dashboard tidak mengirim field `url` ke Gateway; field form Dashboard `url` dipetakan ke `url_notify` pada service.
- `DELETE` tidak memerlukan body URL.
- Gateway dapat mengembalikan `422` dengan format validasi Laravel, misalnya `errors.url_notify` untuk field wajib, batas panjang, atau `NotifyUrlPolicy`. Dashboard memetakan error `url_notify` ke field form `url` dan menampilkan pesan yang dapat ditindaklanjuti; alert tidak boleh berhenti pada pesan generik bila Gateway memberikan pesan aman yang relevan.
- Dashboard tidak menduplikasi aturan `NotifyUrlPolicy`; validasi URL final tetap di Gateway. Kontrak rinci dan daftar field mengikuti `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`.

### Kontrak Lifecycle Signing Key Webhook
- **Issue key:** `POST /api/admin/referral-clients/{parentId}/webhook-keys` atau endpoint portal yang setara membuat key berstatus `pending` dan mengembalikan `{"data": {...metadata...}, "server_key": "<secret>"}`. `server_key` adalah string heksadesimal 64 karakter dan hanya dikembalikan pada respons issue ini. Dashboard menampilkan `server_key` satu kali melalui `SecretReveal`; secret tidak boleh dicatat ke log/audit, disimpan di session jangka panjang, atau ditampilkan ulang.
- **List key:** `GET` hanya mengembalikan metadata (`key_id`, status, timestamp) tanpa secret.
- **Aktivasi:** `POST .../webhook-keys/{keyId}/activate` hanya mengaktifkan key `pending`; key aktif sebelumnya menjadi `retiring`. Respons hanya metadata dan tidak memuat secret. Dashboard tidak boleh mencari atau menampilkan secret pada respons aktivasi.
- **Rotasi:** terbitkan key baru, simpan `server_key` yang tampil saat penerbitan, lalu aktifkan key baru tersebut. Tidak ada mekanisme read-back secret.
- **Revoke:** key yang dicabut tidak dapat digunakan kembali; secret tidak dikembalikan.
- **Secret hilang:** secret lama tidak dapat dipulihkan. Pengguna harus menerbitkan key baru dan menyimpan secret-nya saat issue.
- Copy UI wajib menyatakan bahwa secret hanya tampil saat penerbitan key, bukan saat aktivasi. Kontrak rinci mengikuti `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md` dan lifecycle Gateway.

### Kontrak Create Referral Notify Config Portal
- `GET /api/portal/organization` menyediakan `oauth_client_id` dan `referal_client_id`. Halaman create Portal menampilkan keduanya sebagai data read-only; `referal_client_id` tidak diinput manual.
- `GET /api/portal/payment-types` adalah lookup portal dengan assertion external tenant dan mengembalikan `{"data":[{"id": <jenis_pembayarans.id>, "name": <jenis_pembayarans.nama>}]}` terurut berdasarkan `id`. Dashboard memakai endpoint ini untuk native `<select name="jenis_pembayaran_id">`; endpoint client `/api/referensi/payment-type` tidak digunakan untuk sesi portal.
- `POST /api/portal/referral-notify-configs` hanya mengirim `jenis_pembayaran_id` dan `display_name` (maksimal 100 karakter). Dashboard tidak mengirim `referal_client_id`; Gateway menetapkannya dari organisasi operator dan menolak field tersebut di body (`prohibited`). Request Dashboard juga menolak `referal_client_id` bila dimanipulasi.
- Form mempertahankan `old('jenis_pembayaran_id')`, menampilkan pesan validasi/error Gateway, dan tetap menjadi native select tanpa dependency tambahan.
- Halaman daftar portal (`/portal/referral-notify-configs`) juga memakai native `<select name="jenis_pembayaran_id">` dari lookup `GET /api/portal/payment-types`: opsi pertama `Semua` bernilai kosong, opsi berikutnya menampilkan nama dengan value ID, pilihan aktif dipertahankan dari query string, dan filter tetap dikirim ke Gateway sebagai `jenis_pembayaran_id`.
- Kontrak rinci mengikuti `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`.

### Kontrak Select Lookup Admin Referral
- **Referral Parent create:** field `client_id` memakai native `<select>` dari OAuth Client aktif (`GET /api/admin/oauth-clients?revoked=false`). Dashboard mengambil seluruh halaman berdasarkan `last_page`, memetakan opsi `client_id` dan label nama/client ID. Opsi kosong tersedia dan `old('client_id')` dipertahankan; payload create tetap `client_id` + `code_referal` dan validasi final tetap di Gateway.
- **Referral Notify Config create (admin):** `referal_client_id` memakai native select dari seluruh Referral Parent (`GET /api/admin/referral-clients` lintas halaman) dengan label nama OAuth Client (`client_name`) dan kode referal tanpa menampilkan ID parent; fallback ke `client_id` bila `client_name` kosong. `jenis_pembayaran_id` memakai native select dari `GET /api/admin/payment-types`. Keduanya mempertahankan `old()` dan error validasi.
- **Referral Notify Config filter (admin):** kedua filter memakai native select dengan opsi `Semua`; label Referral Client memakai `client_name` OAuth Client dengan fallback `client_id`; pilihan aktif dipertahankan dari query string dan query ke Gateway tetap memakai `referal_client_id`/`jenis_pembayaran_id`.
- **Lookup admin payment types:** endpoint `GET /api/admin/payment-types` dengan assertion internal mengembalikan `data[].id`/`data[].name` dari `jenis_pembayarans` terurut berdasarkan `id`; endpoint client dan portal tidak diubah.
- **Data operasional admin:** `GET /api/admin/tagihans` menerima filter `status`, `bill_code`, `cust_id`, `smt_id`, `va_no`; payload memuat snapshot `cust_id`, `smt_id`, dan `due_date` (ditampilkan sebagai **Tgl Kedaluwarsa**, sumber `tagihans.tgl_jatuh_tempo`). `GET /api/admin/pembayarans` menerima filter `bill_code`, `cust_id`, `smt_id`, `va_no`, `channel`; payload memuat snapshot `customer_name`, `cust_id`, `va_no` dari relasi `tagihans`. `GET /api/admin/transactions` tetap tanpa `request_payload`/`response_payload`; detail payload hanya melalui `GET /api/admin/transactions/{id}` (internal aktif read) yang mengembalikan payload ter-decode dan tersanitasi. `GET /api/admin/logs` tidak memuat `payload`; detail payload hanya melalui `GET /api/admin/logs/{id}` (internal aktif read) yang mengembalikan metadata log dan payload ter-decode serta tersanitasi; payload log memuat `organization_name` bila client terhubung ke organisasi, dan filter logs mendukung kombinasi `bill_code`, `direction`, `operation`, serta `per_page` 25/50/100. Filter Tipe/Status transaksi di Dashboard admin dan portal memakai enum `inquiry|payment|reversal` dan `pending|success|failed`.
- **Standar page size daftar admin/portal:** endpoint daftar menerima `per_page` sesuai batas backend (umumnya 25/50/100; notify logs 20/50/100; IP whitelist dan referral notify config maksimum 50; user internal lokal 15/25/50/100). OAuth client dan referral parent admin menerima `per_page` maksimum 100. UI menempatkan kontrol `Baris per halaman` pada toolbar tabel di atas tabel dengan auto-submit JavaScript, mempertahankan filter aktif, mereset halaman ke 1, serta menyediakan fallback tombol `Terapkan` tanpa JavaScript.
- Kontrak rinci mengikuti `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`.

### Alur Domain Utama
- **Provisioning organisasi:** super-admin membuat organisasi dengan nama + `code_referal`; Gateway membuat organisasi, OAuth client, referral parent, dan `code_referal` secara atomik. Secret client hanya ditampilkan sekali.
- **Update/revoke organisasi:** update tunduk pada lock `code_referal`; revoke menonaktifkan organisasi dan OAuth client tanpa hard delete; portal tenant langsung diblokir.
- **Manajemen user eksternal:** super-admin membuat/melihat/menonaktifkan/mengaktifkan user per organisasi; email unik; password awal mengikuti kontrak Gateway; verifikasi email tetap diperlukan.
- **Manajemen role internal:** hanya developer root dapat melihat daftar user internal dan memberi/mencabut role `admin`; daftar user internal dibaca dari tabel auth `users` lokal dengan filter `account_type=internal`, pencarian, dan pagination (Gateway tidak menyediakan `GET /api/admin/users`); perubahan role tetap melalui `PATCH /api/admin/users/{userId}/role`; target root, assignment `super-admin`, dan field tambahan ditolak.
- **OAuth client:** internal super-admin dapat provisioning/revoke/penuh; Owner hanya nama/regenerate secret milik sendiri; client revoked tidak dapat diedit/diregenerasi.
- **Referral & URL:** referral parent hanya dikelola internal; `code_referal` terkunci setelah tagihan/transaksi (`409`); URL induk menjadi fallback; URL wajib lolos `NotifyUrlPolicy` (`422`); DELETE config adalah archive; auto-approval massal hanya via CLI Gateway.
- **Signing key webhook:** hanya super-admin internal dan Owner; status `pending`, `active`, `retiring`, `revoked`; `server_key` hanya dikembalikan dan ditampilkan sekali saat issue; aktivasi metadata-only tanpa secret; rotasi adalah issue key baru lalu activate; tidak ada read-back secret.
- **IP whitelist:** CIDR kanonis; revoke menonaktifkan tanpa hard delete; UI wajib menampilkan `enforcement_active: false`.
- **Notify log/retry:** internal staff/super-admin dan Owner/Admin sesuai kewenangan; Member read-only; payload sensitif diredaksi.
- **Data & audit:** read-only; portal otomatis tenant-scoped; akses lintas tenant menghasilkan `404` generik.
- **Organisasi nonaktif:** Gateway menolak akses; Dashboard mengakhiri session atau menampilkan halaman akses dihentikan; tidak ada reaktivasi otomatis.

### Business Rules
- Identitas internal/eksternal hanya dari `payment_gateway.users`; tidak ada tabel credential terpisah.
- 1 organisasi = 1 OAuth client = 1 referral parent; 1 user = 1 organisasi; relasi melalui `organizations.referal_client_id`.
- Semua mutasi domain melalui API Gateway; tidak ada direct write ke tabel domain.
- OTP: 6 digit, TTL 5 menit, sekali pakai, maks 5 percobaan, resend cooldown 60 detik.
- Session: database, idle 30 menit, absolute 8 jam, remember-me nonaktif.
- Secret OAuth/signing key hanya tampil sekali; OTP dan assertion tidak pernah tampil ulang.
- Root dilindungi dari edit/hapus/nonaktifkan/turunkan role di UI maupun Gateway.
- Menu/role UI bukan pengganti otorisasi; Gateway tetap penentu akhir.
- Semua aksi sensitif memerlukan konfirmasi dan tidak boleh di-retry otomatis untuk mutasi.

---

## 5. Keamanan, Performa, & Deployment

### Keamanan
- **Session & cookie:** database session; cookie unik `payment_dashboard_session`, `HttpOnly`, `Secure` di production, `SameSite=Lax`; regenerasi ID; idle/absolute timeout; invalidasi saat logout/reset password/perubahan kredensial.
- **CSRF/XSS/CSP:** `@csrf`, escaping Blade, CSP ketat, header `X-Frame-Options`/`frame-ancestors`, `X-Content-Type-Options`, referrer policy.
- **Password:** bcrypt kompatibel `payment_gateway.users`; verifikasi password saat ini untuk perubahan sensitif; validasi min 8/max 255; tidak ada plaintext di log.
- **MFA/OTP:** hash HMAC-SHA256 atau setara; constant-time verification; rate limit per user/IP; session pending tidak boleh mengakses route terproteksi.
- **Reset/email change:** token hash/signed, expiry, sekali pakai, notifikasi email lama, invalidasi session.
- **Assertion:** private key hanya di server/secret manager; RS256; TTL maksimal 60 detik; `jti` unik; binding method/path/query/body hash; rotasi key dengan urutan publish public key → deploy private key → retire old key.
- **Redaksi:** allowlist metadata; log tidak memuat password/hash, OTP, token reset, assertion, private key, client secret, signing key, atau payload sensitif.
- **Rate limiting:** login, OTP, reset password, resend verifikasi, email change.
- **DB boundary:** hanya tabel auth Dashboard dan kolom `users` yang disepakati; architecture test mencegah write ke tabel domain.
- **Root protection:** konfigurasi `DASHBOARD_ROOT_USER_IDS` gagal tertutup; aksi terhadap root ditolak di UI dan Gateway.

### Performa dan Reliability
- Semua daftar memakai pagination server-side; filter disimpan di query string; tidak memuat seluruh data tanpa batas.
- Timeout koneksi dan total HTTP client Gateway dikonfigurasi; GET boleh retry dengan assertion baru, mutasi tidak di-retry otomatis.
- Target SLA/response time/throughput belum ditetapkan; sepakati sebelum go-live.
- Queue email Dashboard dipisahkan dari worker Gateway, misalnya queue `dashboard-mail`.
- Scheduler harian membersihkan challenge/request kedaluwarsa dan retensi audit.

### Observability
- Security event Dashboard tercatat tanpa credential: login sukses/gagal, MFA gagal/berhasil, reset password, perubahan email/password, logout.
- Sertakan `request_id`/korelasi Gateway bila kontrak menyediakan.
- Monitoring: error rate, login failure rate, OTP delivery/latency, queue backlog, dan error integrasi Gateway.
- Log aplikasi tidak memuat secret/assertion/password/OTP.

### Konfigurasi Environment Dashboard

| Variable | Makna |
|---|---|
| `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_URL`, `APP_TIMEZONE` | Konfigurasi standar Laravel |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE=payment_gateway`, `DB_USERNAME`, `DB_PASSWORD` | Database bersama |
| `PAYMENT_GATEWAY_BASE_URL` | Base URL API Gateway |
| `DASHBOARD_ASSERTION_ACTIVE_KID` | `kid` aktif untuk signing |
| `DASHBOARD_ASSERTION_PRIVATE_KEYS` | JSON map `kid` → PEM private key, hanya server |
| `DASHBOARD_ASSERTION_ISSUER` | Nilai `iss` |
| `DASHBOARD_ASSERTION_AUDIENCE` | Nilai `aud` |
| `SESSION_DRIVER=database` | Session database |
| `SESSION_COOKIE=payment_dashboard_session` | Cookie session unik |
| `SESSION_SECURE_COOKIE=true` | Wajib di production |
| `CACHE_PREFIX=payment_dashboard_` | Prefix cache unik di database cache bersama |
| `QUEUE_CONNECTION`, nama queue mail Dashboard | Pisahkan worker Dashboard dan Gateway |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM_ADDRESS` | Dev: log/Mailpit; production: provider/SMTP nyata |

### Migration Ledger
- Dashboard memakai tabel ledger `dashboard_migrations`, bukan `migrations` milik Gateway.
- Implementasi: custom migration repository yang di-bind ke Laravel Migrator melalui service provider; tambahkan test yang memastikan `migrate`/`rollback` Dashboard hanya menyentuh ledger dan migration Dashboard.
- Migration Dashboard tidak boleh mengubah struktur `users`; hanya membuat tabel auth Dashboard.

### Scheduler, Queue, dan Backup
- Scheduler harian: cleanup `mfa_challenges`/`email_change_requests` kedaluwarsa, retensi `login_attempts`/`security_events`.
- Worker email Dashboard terpisah dari worker Gateway.
- Backup database `payment_gateway` mencakup `users`, `sessions`, dan tabel auth Dashboard; restore-test wajib sebelum go-live.
- Runbook rotasi key assertion dan `DASHBOARD_ROOT_USER_IDS` harus tersedia.

### Gate Rollout Production
- Gate egress Payment Gateway T-61 terverifikasi.
- Status T-89 Payment Gateway GO, backup/restore-test, dan maintenance window disetujui.
- Konfigurasi production assertion, HTTPS, cookie secure, cache database, dan akses DB terverifikasi.
- Provider/SMTP email production aktif dan teruji, bukan log/Mailpit.
- Uji end-to-end Dashboard ↔ Payment Gateway sandbox lulus.
- Review keamanan dan checklist rilis selesai.

### Strategi Testing
- **Feature/HTTP:** login sukses/gagal, inactive, email belum terverifikasi, generic error, session regenerate; MFA OTP benar/salah/expired/max attempt/resend cooldown/pending session; reset/ubah password/email; role middleware; root protection; akses lintas tenant; mapping error Gateway.
- **Unit:** `AssertionSigner` (header, claim, `htm`/`htu`, body hash, TTL, `jti` unik); `GatewayErrorMapper`; `RoleMatrix`; `SensitiveDataRedactor`.
- **HTTP fake:** `PaymentGatewayClient` mengirim assertion, tidak membocorkan private key, tidak retry mutasi.
- **Blade/UI:** escaping, secret hanya tampil sekali, menu role, state kosong/error.
- **Architecture/guard:** tidak ada write Eloquent/DB ke tabel domain Gateway selain tabel auth Dashboard yang disepakati.
- **Integration/contract:** uji alur utama terhadap Gateway sandbox, termasuk `code_referal` lock `409`, organisasi nonaktif, URL policy `422`, `enforcement_active: false`.
- **Browser/manual:** dialog konfirmasi, submit guard, copy secret, fokus/keyboard, responsivitas, `aria-live`, dan form dasar tetap berfungsi tanpa JavaScript.

### Development Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

Untuk pengembangan dengan queue/scheduler:

```bash
php artisan queue:work --queue=dashboard-mail
php artisan schedule:work
npm run dev
```

Catatan: database target harus database bersama `payment_gateway` dengan tabel existing Gateway yang sesuai kontrak; migration Dashboard menggunakan ledger `dashboard_migrations`.

### Tindak Lanjut Terbuka
- Provider/SMTP email production.
- Domain/subdomain dan TLS deployment Dashboard.
- Branding/logo/tema AblePro final serta verifikasi lisensi.
- Verifikasi requirement PHP/ekstensi Laravel 13 pada environment deployment.
- Kebijakan forced password change untuk user baru.
- Penguatan opsional restricted DB user Dashboard.
- Kebijakan retensi `login_attempts`/`security_events`.
- Penetapan SLA, performance target, dan jadwal backup/restore production.
