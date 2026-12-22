# Task List — Konsistensi UI Menyeluruh Admin & Portal

- **Tanggal:** 2026-12-22
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-141, sehingga task baru dimulai dari T-142.
- **Sumber acuan:** Keputusan UI `admin/tagihans` (filter ringkas, status terlokalisasi, pagination/tabel responsif), audit Playwright halaman admin, keputusan pengguna 2026-12-22.
- **Prioritas:** Menyeragamkan pola filter, status badge, dan fallback data pada seluruh UI admin/portal tanpa mengubah Gateway.

## Keputusan yang disepakati

- Pola filter ringkas diterapkan pada 4 resource data operasional: `tagihans`, `pembayarans`, `transactions`, `logs` (admin & portal).
- Halaman list lain tetap memakai filter multi-field sesuai domain, tetapi wrapper card, grid responsif, tombol `Filter`/`Reset`, dan spacing diseragamkan.
- `transactions` memakai kriteria `Kode Tagihan` + input nilai + dropdown `Tipe` + dropdown `Status`.
- Status badge dan fallback semantik diterapkan menyeluruh di seluruh halaman admin/portal; nilai mentah dan `-`/`—` tidak ditampilkan.
- Tidak ada perubahan Payment Gateway, migration, API, permission, dependency, JavaScript baru, atau CSS global.

---

## FASE 1 — Guidelines & Fondasi

### T-142 — Perbarui guidelines UI dan Decision Register

- **Deskripsi:** Tambahkan aturan project-wide mengenai pola filter ringkas data operasional, batas filter multi-field, status badge terlokalisasi, fallback semantik, dan pemakaian komponen bersama. Perbarui Decision Register Dashboard Payment.
- **Modul:** Dokumentasi Guidelines UI
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,25 jam
- **File yang diubah:**
  - `.ai/guidelines/ui-development/README.md`
- **Acceptance criteria:**
  - Aturan filter ringkas vs filter multi-field terdokumentasi.
  - Aturan status badge dan fallback semantik terdokumentasi.
  - Decision Register Dashboard Payment diperbarui.
  - Checklist Core memuat item terkait.

### T-143 — Buat komponen filter bersama

- **Deskripsi:** Buat komponen wrapper filter card standar dan komponen filter ringkas data transaksi yang dipakai bersama admin/portal. Komponen mendukung action GET, tombol Filter/Reset, grid responsif, kriteria, opsi tambahan, selected state, dan query legacy.
- **Modul:** Dashboard — UI Component
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-142
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `resources/views/components/filter-card.blade.php`
  - `resources/views/components/transaction-data-filter.blade.php`
- **Acceptance criteria:**
  - Komponen filter card merender form GET, slot field, tombol Filter, dan tombol Reset.
  - Komponen filter data merender kriteria + nilai + opsi status/tipe + selected state + dukungan legacy.
  - Markup responsif dan aksesibel (label, `aria-label` bila perlu, tombol bertipe submit).

---

## FASE 2 — Implementasi UI

### T-144 — Perluas konfigurasi filter ringkas data operasional

- **Deskripsi:** Perluas `TransactionDataTable` agar `pembayarans`, `transactions`, dan `logs` memiliki definisi kriteria ringkas, opsi, mapping `filter_field`/`filter_value`, dukungan legacy, dan whitelist. `transactions` mempertahankan opsi `type` dan `status`.
- **Modul:** Dashboard — Data Operasional
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-142
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `app/Support/TransactionDataTable.php`
- **Acceptance criteria:**
  - `pembayarans`: kriteria `bill_code`, `va_no`, `cust_id`, `smt_id`, `channel`; tanpa status.
  - `transactions`: kriteria `bill_code`; opsi `type` dan `status` dipertahankan.
  - `logs`: kriteria `bill_code`, `direction`, `operation`; tanpa status.
  - Mapping `filter_field`/`filter_value` diteruskan ke parameter Gateway yang benar; field invalid diabaikan.
  - Legacy query dan whitelist tetap berfungsi.

### T-145 — Terapkan filter ringkas pada seluruh halaman data admin/portal

- **Deskripsi:** Ganti markup filter pada view data admin dan portal dengan komponen filter bersama untuk seluruh 4 resource.
- **Modul:** Dashboard — UI Data Operasional
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-143, T-144
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `resources/views/admin/data/index.blade.php`
  - `resources/views/portal/data/index.blade.php`
- **Acceptance criteria:**
  - Admin/portal tagihans, pembayarans, transactions, logs memakai filter ringkas bersama.
  - Filter transaksi menampilkan `Kode Tagihan`, `Tipe`, dan `Status`.
  - Selected state dan nilai legacy tampil kembali.
  - Filter muat di mobile/desktop tanpa overflow.

### T-146 — Seragamkan filter card pada halaman list lainnya

- **Deskripsi:** Terapkan wrapper `x-filter-card` pada halaman list non-data operasional tanpa menghilangkan field domain yang ada; tambahkan Reset pada halaman yang belum memilikinya.
- **Modul:** Dashboard — UI List Pages
- **Prioritas:** Medium
- **Status:** Done
- **Dependensi:** T-143
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `resources/views/admin/audit-logs/index.blade.php`
  - `resources/views/portal/audit-logs/index.blade.php`
  - `resources/views/admin/notify-logs/index.blade.php`
  - `resources/views/portal/notify-logs/index.blade.php`
  - `resources/views/admin/referral-notify-configs/index.blade.php`
  - `resources/views/portal/referral-notify-configs/index.blade.php`
  - `resources/views/admin/ip-whitelists/index.blade.php`
  - `resources/views/portal/ip-whitelists/index.blade.php`
  - `resources/views/admin/oauth-clients/index.blade.php`
  - `resources/views/admin/internal-users/index.blade.php`
  - `resources/views/admin/organizations/users/index.blade.php`
- **Acceptance criteria:**
  - Semua halaman memakai wrapper, grid responsif, tombol `Filter`/`Reset`, dan spacing yang konsisten.
  - Field filter domain tetap berfungsi dan selected state persist.
  - Tidak ada overflow mobile.

### T-147 — Seragamkan status badge dan fallback data

- **Deskripsi:** Lengkapi label/warna status terpusat dan ganti seluruh tampilan status mentah serta fallback `-`/`—` pada halaman admin/portal dengan label semantik.
- **Modul:** Dashboard — UI Component & Presentasi
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-142
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `app/Support/UiValue.php`
  - `resources/views/components/badge.blade.php`
  - View admin/portal terkait status dan fallback:
    - `admin/webhook-keys/index.blade.php`
    - `portal/webhook-keys/index.blade.php`
    - `admin/ip-whitelists/show.blade.php`
    - `portal/ip-whitelists/show.blade.php`
    - `admin/organizations/users/index.blade.php`
    - `admin/organizations/users/show.blade.php`
    - `admin/internal-users/index.blade.php`
    - `portal/dashboard.blade.php`
- **Acceptance criteria:**
  - Semua badge status memakai label Bahasa Indonesia yang sesuai.
  - Warna badge konsisten dengan mapping terpusat.
  - Tidak ada fallback `-`/`—` untuk field kosong; gunakan label semantik.
  - Status/role yang tidak dikenal tetap ditampilkan aman dan terhumanisasi.

---

## FASE 3 — Pengujian dan Verifikasi

### T-148 — Perbarui dan tambah test

- **Deskripsi:** Tambah/perbarui feature dan unit test untuk filter ringkas seluruh resource, legacy query, whitelist, selected state, label/warna status, fallback semantik, dan markup filter bersama.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-144, T-145, T-146, T-147
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `tests/Feature/Admin/AdminTransactionDataTest.php`
  - `tests/Feature/Portal/PortalTransactionDataTest.php`
  - `tests/Feature/Ui/DataPresentationTest.php`
  - test terkait halaman list/status/fallback bila diperlukan
- **Acceptance criteria:**
  - Test membuktikan mapping filter ringkas untuk pembayarans/transactions/logs admin/portal.
  - Test membuktikan legacy query, whitelist, selected state, dan Reset.
  - Test membuktikan label status terlokalisasi serta badge class sesuai.
  - Test membuktikan fallback semantik dan tidak ada `-`/`—`.
  - Test existing tetap lulus.

### T-149 — Verifikasi otomatis dan Playwright desktop/mobile

- **Deskripsi:** Jalankan test terarah, full suite, formatter, `view:cache`, lalu verifikasi Playwright seluruh halaman admin dan portal pada desktop/mobile.
- **Modul:** QA Otomatis & Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-148
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **Acceptance criteria:**
  - Test terarah dan full suite Dashboard lulus.
  - `vendor/bin/pint --dirty --format agent` lulus.
  - `php artisan view:cache` berhasil.
  - Playwright admin desktop 1366px dan mobile 390px/360px:
    - Tidak ada overflow dokumen pada semua halaman list.
    - Filter tampil rapi, submit/Reset/selected state benar.
    - Pagination mobile tetap tombol Bootstrap dan membawa query filter.
    - Status tampil terlokalisasi dengan warna benar.
  - Playwright portal diverifikasi bila sesi owner/tenant tersedia; bila tidak, catat sebagai belum terverifikasi visual dan andalkan test.
  - Tidak ada error console baru; error CSP existing tetap dicatat.

---

## Urutan eksekusi

1. T-142
2. T-143
3. T-144
4. T-145
5. T-146
6. T-147
7. T-148
8. T-149

## Hasil verifikasi

- Test terarah `AdminTransactionDataTest`, `PortalTransactionDataTest`, `FoundationUiTest`: 22 test lulus, 381 assertion.
- Full suite Dashboard: 283 test lulus, 6 test di-skip, 3.194 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- Playwright admin mobile `390x844`, 13 halaman list:
  - Seluruh halaman `docFits: true`; form filter yang ada `filterFits: true`.
  - Filter ringkas tampil pada `tagihans`, `pembayarans`, `transactions`, `logs`; transaksi menampilkan `Kode Tagihan`, `Tipe`, dan `Status`.
  - Pagination mobile tetap memakai tombol `btn btn-sm btn-outline-secondary` dan indikator halaman.
  - Badge status tampil terlokalisasi (`Lunas`, `Dibatalkan`, `Belum dibayar`, `Berhasil`, `Terkirim`, `Aktif`, `Belum disetujui`, `Disetujui`, `Super admin`); tidak ada status mentah pada halaman yang diperiksa.
- Playwright interaksi mobile:
  - `/admin/pembayarans?filter_field=channel&filter_value=BCA`: selected state persist, tombol Reset kembali ke `/admin/pembayarans`.
  - Submit `/admin/transactions` dengan `filter_value=REF`, `type=payment`, `status=success` menghasilkan URL `?filter_field=bill_code&filter_value=REF&type=payment&status=success`; label `Tipe`/`Status` benar; form muat.
  - `/admin/logs?filter_field=direction&filter_value=out`: selected state benar dan tidak ada dropdown status.
  - `/admin/notify-logs` dan `/admin/internal-users`: tombol `Filter`/`Reset` standar tampil; form muat.
  - `/admin/tagihans?status=paid&page=2`: indikator `Halaman 2 dari 132`; tautan prev/next mempertahankan `status=paid`.
- Playwright mobile `360x800`: `tagihans`, `pembayarans`, `transactions` tidak overflow (`345/345`) dan form muat.
- Playwright desktop `1366x768`: pagination desktop `tagihans` tetap 11 item, kontrol mobile tersembunyi, filter transaksi muat (`filterFits: true`), selected state benar, dokumen tidak overflow.
- Verifikasi ulang Playwright portal dengan sesi owner:
  - Mobile `390x844`, 11 halaman (`dashboard`, `organization`, `oauth-client`, `referral-notify-configs`, `ip-whitelists`, `notify-logs`, `tagihans`, `pembayarans`, `transactions`, `logs`, `audit-logs`): seluruhnya HTTP 200, `docFits: true`, form filter `filterFits: true`, tombol `Filter`/`Reset` standar, dan badge status terlokalisasi (`Aktif`, `Disetujui`).
  - Mobile `360x800`: 8 halaman list tidak overflow (`345/345`) dan seluruh form filter muat.
  - Interaksi mobile:
    - `/portal/tagihans?filter_field=cust_id&filter_value=CUST-1&status=unpaid`: selected state persist; Reset kembali ke `/portal/tagihans`.
    - Submit `/portal/transactions` dengan `filter_value=REF`, `type=payment`, `status=success` menghasilkan URL `?filter_field=bill_code&filter_value=REF&type=payment&status=success`; label `Tipe`/`Status` benar; form muat.
    - `/portal/pembayarans?filter_field=channel&filter_value=BCA`: selected state benar dan Reset tersedia.
    - `/portal/logs?filter_field=direction&filter_value=out`: selected state benar dan tidak ada dropdown status.
  - Desktop `1366x768`: `tagihans` dan `transactions` tidak overflow, filter muat, selected state benar.
- Error console CSP inline script existing pada halaman admin/portal tetap 1 error dan tidak terkait perubahan ini.
