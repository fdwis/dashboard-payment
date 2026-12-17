# T-55 — Production Rollout Gate Checklist

**Status:** Blocked/Pending evidence — preflight aplikasi sudah tersedia dan teruji; bukti gate operasional belum tersedia.

Dokumen ini adalah checklist gate rilis production Dashboard Payment. T-55 tidak boleh
ditandai selesai sebelum seluruh bukti di bawah tersedia dan disetujui operator.

## 1. Preflight Aplikasi

Command read-only:

```bash
php artisan dashboard:production-check
```

Command memeriksa tanpa mencetak secret:

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL` HTTPS.
- `SESSION_DRIVER=database`, cookie unik, `SESSION_SECURE_COOKIE=true`.
- `CACHE_STORE=database` dan prefix cache.
- Queue production bukan `sync`/`null`, nama queue `dashboard-mail` konsisten.
- Mailer production bukan `log`/`array`/`null`, alamat pengirim valid bukan placeholder.
- Gateway base URL HTTPS, assertion issuer/audience, active `kid`, private key valid OpenSSL, TTL 1–60 detik.
- `DASHBOARD_ROOT_USER_IDS` valid/nonempty dan menunjuk internal super-admin aktif.
- Koneksi database dan tabel wajib: `users`, `sessions`, `password_reset_tokens`,
  `dashboard_migrations`, `mfa_challenges`, `email_change_requests`, `login_attempts`,
  `security_events`, tabel cache, dan tabel queue bila memakai driver database.

Status: **sudah diimplementasikan dan diuji** di test suite (`ProductionReadinessTest`);
eksekusi terhadap environment production menunggu operator.

## 2. Gate Eksternal & Operasional

| Gate | Penanggung Jawab | Status | Bukti/Tanggal |
|---|---|---|---|
| Egress Payment Gateway T-61 terverifikasi | Operator Gateway/Infra | Pending | - |
| Status T-89 Payment Gateway GO | Pemilik Payment Gateway | Pending | - |
| Backup/restore test database `payment_gateway` berhasil | Operator DB/Infra | Pending | - |
| Maintenance window production disetujui | Product/Ops | Pending | - |
| Provider/SMTP email production aktif & teruji (bukan log/Mailpit) | Operator Infra/Email | Pending | - |
| Uji end-to-end Dashboard ↔ Payment Gateway sandbox (T-53) lulus | QA/Engineer | Blocked — sandbox belum tersedia | Lihat `docs/verification/T-53-sandbox-contract.md` |
| Review keamanan & checklist rilis selesai | Security/Reviewer | Pending | - |
| Preflight `dashboard:production-check` lulus di production/staging final | Operator rilis | Pending | - |

## 3. Checklist Rilis Teknis

- [ ] `.env` production tidak memiliki nilai development (`APP_DEBUG=false`, bukan mailer `log`, bukan queue `sync`).
- [ ] `APP_KEY`, assertion private key, DB password, dan SMTP credential hanya disimpan di secret manager/environment server.
- [ ] `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache` dijalankan pada rilis.
- [ ] Worker email berjalan terpisah dengan `php artisan queue:work --queue=dashboard-mail`.
- [ ] Scheduler harian berjalan (`php artisan schedule:work` atau cron `schedule:run`).
- [ ] HTTPS aktif dan cookie session `Secure`/`HttpOnly` terverifikasi di browser.
- [ ] Header keamanan (CSP, X-Frame-Options, nosniff, Referrer-Policy) terverifikasi.
- [ ] Migration Dashboard hanya membuat tabel auth Dashboard dan ledger `dashboard_migrations`; tidak mengubah tabel domain Gateway.
- [ ] Smoke test login staff, portal Member/Owner, MFA OTP, reset password, dan akses Gateway sandbox/production terbatas sesuai prosedur.
- [ ] Log tidak memuat password, OTP, token reset, assertion, private key, client secret, atau signing key.
- [ ] Backup pasca-rilis dan monitoring error/queue/OTP tersedia.

## 4. Kriteria T-55 Done

T-55 baru boleh ditandai **Done** jika:

1. Seluruh baris gate eksternal di bagian 2 berstatus lulus dengan bukti.
2. `php artisan dashboard:production-check` lulus pada environment rilis final.
3. Review keamanan dan checklist rilis disetujui.
4. T-53 sandbox E2E lulus dan tercatat.

Catatan: command preflight tidak membuktikan ketersediaan egress, status T-89, atau
provider email eksternal; bukti tersebut wajib berasal dari operator.
