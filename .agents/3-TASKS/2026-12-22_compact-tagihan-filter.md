# Task List — Filter Ringkas Tagihan & Konsistensi Status

- **Tanggal:** 2026-12-22
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-128, sehingga task baru dimulai dari T-129.
- **Sumber acuan:** Review UI `admin/tagihans` dengan `senior-product-engineering`, keputusan pengguna 2026-12-22.
- **Prioritas:** Menyederhanakan baris filter tagihan dan menyelaraskan label/warna status.

## Keputusan yang disepakati

- Pola filter ringkas diterapkan di **admin/tagihans dan portal/tagihans**.
- Dropdown kriteria default: **Kode Tagihan**.
- Kriteria: `Kode Tagihan` (`bill_code`), `VA` (`va_no`), `ID Pelanggan` (`cust_id`), `SMT ID` (`smt_id`).
- Filter **Status** tetap dropdown terpisah: `Semua`, `paid` → Lunas, `unpaid` → Belum dibayar, `partial` → Dibayar sebagian, `canceled` → Dibatalkan.
- Kombinasi filter: satu kriteria + status.
- Legacy query parameter (`bill_code`, `va_no`, `cust_id`, `smt_id`, `status`) tetap didukung.
- Tidak ada perubahan API Gateway.

---

## FASE 1 — Konfigurasi & Mapping Filter

### T-129 — Tambah definisi kriteria ringkas dan mapping filter tagihans

- **Deskripsi:** Tambah definisi kriteria filter ringkas untuk tagihans, opsi status tagihans, perluas `filters()` agar membaca `filter_field` + `filter_value` dan memetakannya ke parameter Gateway yang sesuai, serta sediakan helper state kriteria aktif. Pertahankan dukungan parameter legacy dan validasi whitelist kriteria.
- **Modul:** Dashboard — Data Operasional
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `app/Support/TransactionDataTable.php`
- **Acceptance criteria:**
  - Definisi kriteria tagihans tersedia untuk `bill_code`, `va_no`, `cust_id`, `smt_id`.
  - `filterOptions('tagihans')` memuat opsi status `paid`/`unpaid`/`partial`/`canceled` beserta labelnya.
  - `filters()` memetakan `filter_field=va_no&filter_value=123` menjadi `['va_no' => '123']`.
  - Nilai `filter_field` di luar whitelist diabaikan dan tidak diteruskan ke Gateway.
  - Legacy query `?bill_code=...&status=paid` tetap menghasilkan filter yang sama.
  - Helper state mengembalikan kriteria dan nilai aktif, termasuk fallback dari legacy parameter.
  - `filter_field`/`filter_value` tidak pernah diteruskan sebagai query ke Gateway.

### T-130 — Perbaiki label dan warna status tagihan

- **Deskripsi:** Lengkapi label status untuk nilai enum terbaru (`canceled`, `partial`) dan tambahkan pemetaan warna badge status pembayaran/tagihan agar konsisten dengan opsi dropdown filter.
- **Modul:** Dashboard — UI Component
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,25 jam
- **File yang diubah:**
  - `app/Support/UiValue.php`
  - `resources/views/components/badge.blade.php`
- **Acceptance criteria:**
  - `canceled` ditampilkan sebagai **Dibatalkan**, `partial` sebagai **Dibayar sebagian**.
  - `cancelled` lama tetap dipetakan ke **Dibatalkan** untuk kompatibilitas.
  - Badge: `paid` success, `unpaid` warning, `partial` info/warning, `canceled` danger.
  - Status pada tabel tidak lagi menampilkan teks mentah `Canceled`/`Partial`.

---

## FASE 2 — UI Filter Ringkas

### T-131 — Terapkan form filter ringkas pada tagihans admin & portal

- **Deskripsi:** Perbarui view data admin dan portal agar resource yang memiliki definisi kriteria ringkas menampilkan form: dropdown `Filter Berdasarkan`, input `Nilai Filter`, dropdown `Status`, tombol Filter, dan Reset. Resource lain tetap memakai filter generik. Pastikan layout responsif, selected state persist, dan nilai legacy ditampilkan kembali.
- **Modul:** Dashboard — UI Data Operasional
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-129, T-130
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `resources/views/admin/data/index.blade.php`
  - `resources/views/portal/data/index.blade.php`
  - `app/Http/Controllers/Admin/TransactionDataController.php`
  - `app/Http/Controllers/Portal/TransactionDataController.php`
- **Acceptance criteria:**
  - Tagihans admin & portal menampilkan dropdown kriteria default **Kode Tagihan**, input nilai, dropdown Status, Filter, dan Reset.
  - Submit `filter_field=va_no&filter_value=...&status=paid` memfilter data sesuai dan mempertahankan pilihan setelah reload.
  - URL legacy `?bill_code=...` menampilkan kriteria dan nilai yang sesuai di form.
  - Opsi status: Semua, Lunas, Belum dibayar, Dibayar sebagian, Dibatalkan.
  - Filter ringkas muat rapi di desktop dan mobile tanpa overflow yang tidak disengaja.
  - Halaman data lain (pembayarans, transactions, logs) tidak berubah perilakunya.

---

## FASE 3 — Pengujian dan Verifikasi

### T-132 — Perbarui dan tambah test filter ringkas & status

- **Deskripsi:** Perbarui feature test admin/portal tagihans dan unit test presentasi untuk memverifikasi form ringkas, mapping parameter, dukungan legacy, validasi kriteria, serta label/warna status.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-129, T-130, T-131
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `tests/Feature/Admin/AdminTransactionDataTest.php`
  - `tests/Feature/Portal/PortalTransactionDataTest.php`
  - `tests/Feature/Ui/DataPresentationTest.php`
- **Acceptance criteria:**
  - Test membuktikan dropdown kriteria/nilai/status tampil di admin dan portal.
  - Test membuktikan mapping `filter_field`/`filter_value` ke query Gateway benar dan `filter_field` tidak ikut terkirim.
  - Test membuktikan legacy parameter tetap berfungsi.
  - Test membuktikan kriteria invalid diabaikan tanpa error.
  - Test membuktikan selected state dan nilai input persist setelah submit.
  - Test membuktikan label `Dibatalkan`/`Dibayar sebagian` dan class badge yang sesuai.
  - Test existing tetap lulus.

### T-133 — Verifikasi otomatis dan Playwright desktop/mobile

- **Deskripsi:** Jalankan test terarah, full suite, formatter, `view:cache`, lalu verifikasi Playwright halaman tagihans admin dan portal pada desktop dan mobile.
- **Modul:** QA Otomatis & Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-132
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:** -
- **Acceptance criteria:**
  - Test terarah dan full suite Dashboard lulus.
  - `vendor/bin/pint --dirty --format agent` lulus.
  - `php artisan view:cache` berhasil.
  - Playwright desktop & mobile (≤390px) `/admin/tagihans` dan `/portal/tagihans`:
    - Form filter ringkas tampil rapi dalam satu baris/susunan responsif tanpa overflow.
    - Filter `VA` + nilai tertentu mengembalikan baris sesuai VA.
    - Filter `Kode Tagihan` mengembalikan baris sesuai kode.
    - Status `Lunas` dan `Dibatalkan` memfilter dengan benar dan badge berwarna sesuai.
    - Nilai terpilih persist setelah submit; Reset mengembalikan filter awal.
  - Regresi halaman data lain dan portal tetap lulus.
  - Tidak ada error console baru; error CSP existing tidak berubah.

---

## Urutan eksekusi

1. T-129
2. T-130
3. T-131
4. T-132
5. T-133

## Catatan ruang lingkup

- Hanya UI/controller Dashboard; tidak ada perubahan Gateway, migration, atau endpoint.
- Filter ringkas hanya untuk tagihans; pembayarans/transactions/logs mempertahankan pola filter masing-masing.
- Portal dan admin memakai perilaku filter yang sama untuk tagihans.

## Hasil verifikasi

- Test terarah (`AdminTransactionDataTest`, `PortalTransactionDataTest`, `DataPresentationTest`): lulus.
- Full suite Dashboard: 277 test lulus, 6 test di-skip, 3.085 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- Verifikasi Playwright admin `/admin/tagihans`:
  - Filter ringkas tampil: `Filter Berdasarkan` (default Kode Tagihan: Kode Tagihan/VA/ID Pelanggan/SMT ID), `Nilai Filter`, dan dropdown `Status` (Semua/Lunas/Belum dibayar/Dibayar sebagian/Dibatalkan).
  - Submit VA `9032080290040274` + status `paid` → request URL membawa `va_no=9032080290040274&status=paid`; seluruh baris sesuai VA dan berstatus `Lunas` dengan badge `bg-success`.
  - Submit Kode Tagihan `INV-20261126-00789` + status `canceled` → baris tampil dengan label `Dibatalkan` dan badge `bg-danger`; tidak ada teks mentah `Canceled`.
  - Selected state persist setelah submit; Reset mengembalikan `filter_field=bill_code`, nilai kosong, status kosong.
  - Form filter muat pada viewport mobile 390px/360px (`form.scrollWidth === form.clientWidth`). Catatan: halaman admin dengan data penuh masih memiliki overflow horizontal dari komponen pagination lama (225 halaman), bukan dari form filter; pada portal dengan data kosong dokumen tidak overflow.
- Verifikasi Playwright portal `/portal/tagihans` (sesi owner):
  - HTTP 200; label dan opsi filter sama dengan admin; tidak ada link aksi admin.
  - Submit VA + status `paid` mempertahankan pilihan dan URL query sesuai; Reset mengembalikan filter ke default.
  - Mobile 390px/360px: form muat (`formFits: true`) dan dokumen tidak overflow.
- Error console CSP inline script existing (1 error) tidak berubah dan tidak terkait perubahan ini.
