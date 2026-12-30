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
- [2026-12-22 — Peningkatan Data Operasional Admin & Filter Transaksi](./3-TASKS/2026-12-22_admin-transaction-data-enhancements.md)
  - Cakupan: Filter/field data operasional admin, dropdown filter transaksi admin/portal, endpoint & halaman detail payload transaksi, dokumentasi kontrak, testing, dan verifikasi.
  - Rentang ID: T-121 s.d. T-128
  - Acuan: Review `admin/tagihans`, `admin/pembayarans`, `admin/transactions`, schema/payload Gateway, keputusan pengguna 2026-12-22
- [2026-12-22 — Filter Ringkas Tagihan & Konsistensi Status](./3-TASKS/2026-12-22_compact-tagihan-filter.md)
  - Cakupan: Filter ringkas kriteria + nilai + status untuk tagihans admin/portal, dukungan legacy query, perbaikan label/warna status, testing, dan verifikasi.
  - Rentang ID: T-129 s.d. T-133
  - Acuan: Review UI `admin/tagihans` dengan `senior-product-engineering`, keputusan pengguna 2026-12-22
- [2026-12-22 — Perbaikan Overflow Pagination Halaman Admin](./3-TASKS/2026-12-22_responsive-pagination-fix.md)
  - Cakupan: Pagination responsif mobile/desktop pada komponen bersama, aturan guidelines, pembaruan test, testing, dan verifikasi Playwright.
  - Rentang ID: T-134 s.d. T-137
  - Acuan: Review overflow `admin/tagihans` mobile, inspeksi Playwright elemen pagination, keputusan pengguna 2026-12-22
- [2026-12-22 — Tombol Mobile Pagination](./3-TASKS/2026-12-22_pagination-mobile-button-style.md)
  - Cakupan: Guidelines tombol pagination mobile, penerapan gaya tombol Bootstrap pada prev/next mobile, pembaruan test, testing, dan verifikasi Playwright.
  - Rentang ID: T-138 s.d. T-141
  - Acuan: Verifikasi Playwright pagination mobile `admin/tagihans`, keputusan pengguna 2026-12-22
- [2026-12-22 — Konsistensi UI Menyeluruh Admin & Portal](./3-TASKS/2026-12-22_global-ui-consistency.md)
  - Cakupan: Filter ringkas 4 resource data admin/portal, komponen filter bersama, konsistensi filter card halaman list lain, label status & fallback semantik, testing, dan verifikasi Playwright.
  - Rentang ID: T-142 s.d. T-149
  - Acuan: Keputusan UI `admin/tagihans`, audit Playwright halaman admin, keputusan pengguna 2026-12-22
- [2026-12-22 — Detail Payload Log Bank Admin](./3-TASKS/2026-12-22_admin-logs-payload-detail.md)
  - Cakupan: Endpoint detail log Gateway, halaman detail log admin, tombol Detail Payload, label Arah/Operasi, testing, dan verifikasi Playwright.
  - Rentang ID: T-150 s.d. T-154
  - Acuan: Review UI `admin/logs` dengan `senior-product-engineering`, rekomendasi halaman detail baru, keputusan pengguna 2026-12-22
- [2026-12-22 — Perbaikan UI Log Bank Admin](./3-TASKS/2026-12-22_admin-logs-ui-improvements.md)
  - Cakupan: Filter kombinasi logs, label Arah/Operasi, `per_page`, kepadatan/overflow tabel, aksesibilitas tabel, subtitle, icon menu `ti-building-bank`, konteks tenant, testing, dan verifikasi Playwright.
  - Rentang ID: T-155 s.d. T-163
  - Acuan: Review UI `admin/logs` dengan `senior-product-engineering`, temuan/rekomendasi UI, keputusan pengguna 2026-12-22
- [2026-12-22 — Kontrol `per_page` Toolbar Tabel & Rollout Global](./3-TASKS/2026-12-22_per-page-toolbar-and-global-rollout.md)
  - Cakupan: Guidelines global `per_page`, pemindahan kontrol ke toolbar tabel dengan auto-submit JS dan fallback tanpa JS, testing, verifikasi, serta rencana rollout seluruh tabel admin/portal.
  - Rentang ID: T-164 s.d. T-174
  - Acuan: Review UI `admin/logs`, keputusan penempatan `per_page`, keputusan pengguna 2026-12-22
- [2026-12-22 — Perbaikan UI Create Referral Notify Config Portal](./3-TASKS/2026-12-22_portal-referral-notify-create-ui.md)
  - Cakupan: Guidelines konteks otomatis form, penghapusan ID internal mentah, ringkasan konteks referral, helper/placeholder/aria-describedby, kondisi data referensi kosong, testing, dan verifikasi Playwright.
  - Rentang ID: T-175 s.d. T-178
  - Acuan: Review UI `portal/referral-notify-configs/create` dengan `senior-product-engineering`, keputusan pengguna 2026-12-22
- [2026-12-30 — Sandbox Environment (lintas repo Payment Gateway–Dashboard Payment)](../../payment-gateway/.agents/3-TASKS/2026-12-30_sandbox-environment.md)
  - Cakupan: Implementasi coding dan test Sandbox Environment (config, migration/model, feature gate, dummy payload webhook API/portal, internal SSO API, command reset, outbox production, SSO handoff/back-channel Dashboard, login/MFA/password sandbox, admin Sandbox Links, banner/status reset, halaman Webhook Test, verifikasi akhir).
  - Rentang ID: SBX-01 s.d. SBX-28
  - Acuan: `payment-gateway/.agents/2-TECH-SPEC-SANDBOX.md` (Disetujui 2026-12-30)
  - Catatan: Berkas task kanonik berada di repo Payment Gateway; indeks ini hanya menautkan task list gabungan.

## Status

Lihat status per task pada berkas tugas di atas.
