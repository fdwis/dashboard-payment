# Task List — Dashboard Payment

Dokumen ini adalah **indeks task**. Sumber status task utama berada di berkas task terpisah agar tidak terjadi duplikasi.

## Daftar Task

- [2026-12-18 — Dashboard Payment](./3-TASKS/2026-12-18_dashboard-payment.md)
  - Cakupan: Fondasi & Konfigurasi, Autentikasi & Keamanan Akun, Integrasi Payment Gateway, Area Internal, Portal Eksternal, UX/Operasional, Testing & Rollout.
  - Rentang ID: T-01 s.d. T-55
  - Acuan: `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`
- [2026-12-21 — Perbaikan Kontrak URL Webhook Referral](./3-TASKS/2026-12-21_referral-webhook-url-contract-fix.md)
  - Cakupan: Sinkronisasi dokumentasi kontrak `notify-url`, perbaikan payload, pemetaan error, batas panjang URL, dan verifikasi.
  - Rentang ID: T-DOC-01 s.d. T-QA-02
  - Acuan: `.agents/2-TECH-SPEC.md`, `docs/dashboard-payment-reference.md`, `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- [2026-12-21 — Perbaikan Secret Reveal Webhook Signing Key](./3-TASKS/2026-12-21_webhook-key-secret-reveal-fix.md)
  - Cakupan: Sinkronisasi kontrak lifecycle signing key, perbaikan tampilan `server_key` saat issue, perbaikan aktivasi/rotasi dan copy UI, testing, serta verifikasi.
  - Rentang ID: T-56 s.d. T-62
  - Acuan: `.agents/2-TECH-SPEC.md`, `docs/dashboard-payment-reference.md`, `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- [2026-12-21 — Perbaikan Daftar User Internal](./3-TASKS/2026-12-21_internal-users-local-query-fix.md)
  - Cakupan: Sinkronisasi kontrak daftar user internal lokal, perbaikan halaman `admin/internal-users`, pembaruan test, dan verifikasi.
  - Rentang ID: T-63 s.d. T-68
  - Acuan: `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`, `docs/dashboard-payment-reference.md`, `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- [2026-12-21 — Perbaikan Create Referral Notify Config Portal](./3-TASKS/2026-12-21_portal-referral-notify-config-create-fix.md)
  - Cakupan: Kontrak portal payment types, auto-fill referral client dari organisasi, select lookup jenis pembayaran, penyelarasan batas `display_name`, testing, dan verifikasi.
  - Rentang ID: T-69 s.d. T-78
  - Acuan: `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`, `docs/dashboard-payment-reference.md`, `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- [2026-12-21 — Filter Jenis Pembayaran Portal dengan Select Lookup](./3-TASKS/2026-12-21_portal-referral-notify-config-index-payment-type-filter.md)
  - Cakupan: Dokumentasi filter lookup, penggantian input angka menjadi native select di halaman daftar portal, pembaruan test, dan verifikasi.
  - Rentang ID: T-79 s.d. T-83
  - Acuan: `.agents/2-TECH-SPEC.md`, `docs/dashboard-payment-reference.md`
- [2026-12-21 — Select Client ID dan Jenis Pembayaran pada Modul Referral Admin](./3-TASKS/2026-12-21_admin-referral-client-payment-type-selects.md)
  - Cakupan: Endpoint admin payment types, lookup OAuth Client/Referral Parent, select pada Referral Parent create dan Referral Notify Config admin create/filter, pembaruan test, dan verifikasi.
  - Rentang ID: T-84 s.d. T-95
  - Acuan: `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`, `docs/dashboard-payment-reference.md`, `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- [2026-12-21 — Nama OAuth Client pada Select Referral Client](./3-TASKS/2026-12-21_referral-client-select-oauth-client-name.md)
  - Cakupan: Field `client_name` pada response referral parent, label select Referral Client admin menampilkan nama OAuth Client, testing, dan verifikasi.
  - Rentang ID: T-96 s.d. T-100
  - Acuan: `.agents/2-TECH-SPEC.md`, `docs/dashboard-payment-reference.md`, `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- [2026-12-22 — Nama OAuth Client pada Referral Parent & Navigasi Config Anak](./3-TASKS/2026-12-22_referral-client-name-and-config-anak.md)
  - Cakupan: Tampilan nama OAuth Client pada daftar dan detail Referral Parent admin, snapshot detail, tombol Config Anak terfilter, kolom Referral Client pada daftar Referral Notify Config admin, testing, dan verifikasi.
  - Rentang ID: T-101 s.d. T-105
  - Acuan: Rencana implementasi review `admin/referral-clients`, `.agents/2-TECH-SPEC.md`, `docs/dashboard-payment-reference.md`
- [2026-12-22 — Pembersihan ID Internal & Informasi Teknis UI](./3-TASKS/2026-12-22_ui-id-cleanup-and-technical-info.md)
  - Cakupan: Kolom nomor urut di seluruh tabel admin/portal, pembersihan subtitle ID dan resolusi nama relasi, pemisahan Informasi Teknis pada Audit/Notify Logs, penghapusan akhiran `(#ID)` pada label select, testing, dan verifikasi.
  - Rentang ID: T-106 s.d. T-111
  - Acuan: Review UI `senior-product-engineering`, keputusan pengguna 2026-12-22, `.agents/2-TECH-SPEC.md`, `docs/dashboard-payment-reference.md`
- [2026-12-22 — Tabel Perbandingan Perubahan Audit Log](./3-TASKS/2026-12-22_audit-log-change-comparison-table.md)
  - Cakupan: Normalizer payload `changes`, komponen tabel perbandingan field, integrasi detail Audit Log admin/portal, testing, dan verifikasi.
  - Rentang ID: T-112 s.d. T-116
  - Acuan: Review `admin/audit-logs/322`, data aktual `audit_logs.changes` Gateway, keputusan pengguna 2026-12-22
- [2026-12-22 — Perbaikan Overflow Tabel Perubahan Field & Aturan Guidelines](./3-TASKS/2026-12-22_audit-changes-table-overflow-fix.md)
  - Cakupan: Perbaikan komponen tabel perbandingan agar bebas scroll, penambahan aturan tabel/overflow pada guidelines UI, pembaruan feature test, testing, dan verifikasi desktop/mobile.
  - Rentang ID: T-117 s.d. T-120
  - Acuan: Review `portal/audit-logs/312`, inspeksi Playwright DOM/computed style, keputusan pengguna 2026-12-22

## Status

Lihat status per task pada berkas tugas di atas.
