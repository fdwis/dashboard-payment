# T-53 — Checklist Contract Test Gateway Sandbox

**Status:** Blocked — Gateway sandbox, credential, dan fixture belum tersedia.

Dokumen ini mencatat kontrak environment dan skenario untuk menjalankan
`tests/Feature/Gateway/ContractSandboxTest.php` terhadap Payment Gateway sandbox.
Test **tidak aktif secara default** dan tidak pernah boleh dijalankan terhadap production.

## Environment Contract

Jangan menyimpan credential sandbox di repository. Isi hanya pada environment
verifikasi lokal/CI yang terisolasi.

| Variabel | Wajib | Keterangan |
|---|---|---|
| `DASHBOARD_SANDBOX_E2E` | Ya | Harus `true` untuk mengaktifkan contract test. |
| `PAYMENT_GATEWAY_BASE_URL` | Ya | Base URL Payment Gateway sandbox, bukan production. |
| `DASHBOARD_ASSERTION_ACTIVE_KID` | Ya | `kid` key assertion sandbox. |
| `DASHBOARD_ASSERTION_PRIVATE_KEYS` | Ya | JSON map `kid` → private key sandbox. |
| `DASHBOARD_ASSERTION_ISSUER` | Ya | Issuer assertion sandbox. |
| `DASHBOARD_ASSERTION_AUDIENCE` | Ya | Audience assertion sandbox. |
| `DASHBOARD_SANDBOX_INTERNAL_USER_ID` | Ya | User internal super-admin aktif. |
| `DASHBOARD_SANDBOX_OWNER_USER_ID` | Ya | User external Owner aktif. |
| `DASHBOARD_SANDBOX_OWNER_ORGANIZATION_ID` | Ya | Organisasi milik Owner. |
| `DASHBOARD_SANDBOX_MEMBER_USER_ID` | Ya | User external Member aktif. |
| `DASHBOARD_SANDBOX_MEMBER_ORGANIZATION_ID` | Ya | Organisasi milik Member. |
| `DASHBOARD_SANDBOX_LOCKED_REFERRAL_CLIENT_ID` | Ya | Referral parent dengan `code_referal` terkunci. |
| `DASHBOARD_SANDBOX_REFERRAL_CONFIG_ID` | Ya | Referral notify config untuk uji `NotifyUrlPolicy` (`422`). |
| `DASHBOARD_SANDBOX_INACTIVE_OWNER_USER_ID` | Ya | Owner dari organisasi nonaktif. |
| `DASHBOARD_SANDBOX_INACTIVE_ORGANIZATION_ID` | Ya | Organisasi nonaktif. |
| `DASHBOARD_SANDBOX_OTHER_TENANT_OWNER_USER_ID` | Ya | Owner organisasi lain untuk uji isolasi tenant. |
| `DASHBOARD_SANDBOX_OTHER_TENANT_ORGANIZATION_ID` | Ya | Organisasi tenant lain. |
| `DASHBOARD_SANDBOX_OTHER_TENANT_AUDIT_LOG_ID` | Ya | Audit log milik tenant lain. |
| `DASHBOARD_SANDBOX_INVALID_NOTIFY_URL` | Tidak | URL yang melanggar `NotifyUrlPolicy`; default `http://127.0.0.1/notify`. |

## Skenario yang Harus Lulus

- [ ] Internal super-admin dapat provisioning organisasi melalui `AdminGatewayService` dan membaca detailnya.
- [ ] `PATCH /referral-clients/{lockedId}` mengembalikan `409` untuk `code_referal` terkunci.
- [ ] `PUT notify-url` mengirim field `url_notify` (bukan `url`) dan URL referral notify yang melanggar `NotifyUrlPolicy` mengembalikan `422` dengan field error aman pada `errors.url_notify`.
- [ ] `GET /portal/ip-whitelists` menampilkan metadata `enforcement_active: false`.
- [ ] Organisasi nonaktif ditolak saat akses portal (`403`/`423`) dan terdeteksi sebagai organization inactive.
- [ ] Akses audit log tenant lain oleh Owner lain mengembalikan `404` generik.
- [ ] Member tetap dapat membaca profil organisasi.
- [ ] Request dashboard bertanda tangan assertion diterima Gateway sandbox untuk `/organization`, `/tagihans`, dan `/audit-logs`.
- [ ] Tidak ada private key, assertion, atau secret yang tampil pada output/error.

## Cara Menjalankan

Hanya setelah sandbox dan fixture disiapkan:

```bash
vendor/bin/pest tests/Feature/Gateway/ContractSandboxTest.php --compact
```

Tanpa `DASHBOARD_SANDBOX_E2E=true`, seluruh test akan di-skip dan tidak melakukan request jaringan.

## Catatan Hasil

| Tanggal | Environment | Operator | Hasil | Catatan |
|---|---|---|---|---|
| - | - | - | Belum dijalankan (sandbox belum tersedia) | - |
