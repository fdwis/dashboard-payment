# Task List — Peningkatan Data Operasional Admin & Filter Transaksi

- **Tanggal:** 2026-12-22
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-120, sehingga task baru dimulai dari T-121.
- **Sumber acuan:** Review `admin/tagihans`, `admin/pembayarans`, `admin/transactions` dengan `senior-product-engineering`, schema/payload aktual Gateway, keputusan pengguna 2026-12-22.
- **Prioritas:** Kelengkapan informasi operasional admin, filter yang sesuai backend, dan akses detail payload transaksi.

## Keputusan yang disepakati

- `tgl_kedaluwarsa` memakai field existing `tagihans.tgl_jatuh_tempo` / payload `due_date` dengan label **“Tgl Kedaluwarsa”**; tidak ada migration/kolom baru.
- Detail request/response payload transaksi memakai **halaman detail** lewat tombol **“Detail Payload”** di kolom **Aksi** pada `admin/transactions`.
- Dropdown filter **Tipe** dan **Status** diterapkan di **admin dan portal** karena memakai `TransactionDataTable` bersama.
- List transaksi tetap **tidak** memuat `request_payload`/`response_payload`; payload hanya tersedia lewat endpoint detail admin.
- Payload sensitif tetap melalui sanitasi Gateway dan redaksi `GatewayPayload::redact()` di Dashboard.

---

## FASE 1 — Kontrak Dokumentasi (Gate)

### T-121 — Perbarui dokumentasi kontrak data operasional & detail transaksi

- **Deskripsi:** Dokumentasikan field/filter baru data operasional admin (`va_no`, `cust_id`, `smt_id`, snapshot pembayaran, `due_date` sebagai Tgl Kedaluwarsa) dan endpoint baru `GET /api/admin/transactions/{id}` beserta bentuk payload `request_payload`/`response_payload`. Perbarui juga catatan route Dashboard `GET /admin/transactions/{id}`.
- **Modul:** Dokumentasi Kontrak Integrasi
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `.agents/2-TECH-SPEC.md`
  - `docs/dashboard-payment-reference.md`
  - `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
  - `payment-gateway/docs/dashboard-payment-reference.md`
- **Acceptance criteria:**
  - Filter `va_no` tagihans dan filter `cust_id`/`smt_id`/`va_no` pembayarans terdokumentasi.
  - Snapshot `customer_name`/`cust_id`/`va_no` pada payload pembayaran terdokumentasi.
  - `due_date` dijelaskan sebagai sumber Tgl Kedaluwarsa.
  - Endpoint `GET /api/admin/transactions/{id}` terdokumentasi dengan response detail + payload; list tetap tanpa payload.
  - Tidak ada kontradiksi dengan kontrak endpoint existing/portal.

---

## FASE 2 — Payment Gateway

### T-122 — Perluas filter dan payload data operasional Gateway

- **Deskripsi:** Tambah validasi & query filter `va_no` untuk tagihans; tambah filter `cust_id`, `smt_id`, `va_no` untuk pembayarans; tambah snapshot `customer_name`, `cust_id`, `va_no` pada `pembayaranPayload`. Pertahankan urutan query dan eager loading `tagihans`.
- **Modul:** Payment Gateway — Admin Support Data
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-121
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `payment-gateway/app/Http/Controllers/Admin/SupportDataAdminController.php`
  - `payment-gateway/app/Services/OperationalDataService.php`
- **Acceptance criteria:**
  - `GET /api/admin/tagihans?va_no=...` memfilter kolom `no_va`.
  - Payload tagihans tetap memiliki `cust_id`, `smt_id`, `due_date`.
  - `GET /api/admin/pembayarans` menerima filter `cust_id`, `smt_id`, `va_no` melalui relasi `tagihans`.
  - Payload pembayaran memuat snapshot `customer_name`, `cust_id`, `va_no`.
  - Tidak ada N+1 query pada daftar pembayaran.

### T-123 — Tambah endpoint detail transaksi admin Gateway

- **Deskripsi:** Tambah `GET /api/admin/transactions/{id}` (`whereNumber`, internal read) yang mengembalikan detail transaksi beserta `request_payload` dan `response_payload` yang sudah di-decode dari JSON string/array dan disanitasi dari credential fields. List transaksi tetap tanpa payload. Tangani transaksi tidak ditemukan dengan 404.
- **Modul:** Payment Gateway — Admin Transaction Detail
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-121
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `payment-gateway/routes/api.php`
  - `payment-gateway/app/Http/Controllers/Admin/SupportDataAdminController.php`
  - `payment-gateway/app/Services/OperationalDataService.php`
- **Acceptance criteria:**
  - Endpoint detail hanya dapat diakses operator internal aktif; user portal/eksternal ditolak.
  - Response detail memuat field transaksi + `request_payload`/`response_payload` ter-decode.
  - Credential fields pada payload tidak ikut keluar.
  - ID tidak ditemukan → 404.
  - List `/api/admin/transactions` dan `/api/portal/transactions` tetap tidak memuat payload.

---

## FASE 3 — Dashboard

### T-124 — Perluas konfigurasi `TransactionDataTable`

- **Deskripsi:** Tambah kolom snapshot dan filter baru pada `TransactionDataTable`, dukungan fallback per kolom, definisi opsi select untuk filter Tipe/Status transaksi, serta metadata kolom aksi admin untuk tombol Detail Payload.
- **Modul:** Dashboard — Data Operasional
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `app/Support/TransactionDataTable.php`
- **Acceptance criteria:**
  - Tagihans: kolom `cust_id` (ID Pelanggan), `smt_id` (SMT ID), `due_date` (Tgl Kedaluwarsa, fallback `Belum diatur`); filter `va_no` (VA).
  - Pembayarans: kolom `customer_name`, `cust_id`, `va_no`; filter `cust_id`, `smt_id`, `va_no`.
  - Transactions: opsi filter Tipe (`inquiry`/`payment`/`reversal`) dan Status (`pending`/`success`/`failed`) dengan label manusiawi.
  - Kolom aksi admin transaksi tersedia tanpa memengaruhi definisi kolom portal.
  - Fallback per kolom dapat dikonfigurasi.

### T-125 — Perbarui view data generik admin & portal

- **Deskripsi:** Perbarui view data admin dan portal agar mendukung filter select (opsi `Semua` + selected state), fallback per kolom, dan tombol aksi Detail Payload pada admin transaksi. Teruskan `filterOptions` dan kolom aksi dari controller.
- **Modul:** Dashboard — UI Data Operasional
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-124
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `resources/views/admin/data/index.blade.php`
  - `resources/views/portal/data/index.blade.php`
  - `app/Http/Controllers/Admin/TransactionDataController.php`
  - `app/Http/Controllers/Portal/TransactionDataController.php`
- **Acceptance criteria:**
  - Filter transaksi Tipe/Status tampil sebagai dropdown di admin dan portal, dengan opsi `Semua` dan nilai terpilih dipertahankan.
  - Filter teks lain tetap memakai input teks.
  - Tombol **Detail Payload** hanya tampil di admin transaksi dan mengarah ke route detail.
  - Kolom snapshot dan fallback tampil sesuai payload aktual.
  - Tidak mengubah perilaku filter lain.

### T-126 — Tambah halaman detail payload transaksi admin

- **Deskripsi:** Tambah service/route/controller/view detail transaksi admin dengan card Ringkasan, Request Payload, Response Payload, dan Informasi Teknis. Payload JSON ditampilkan pretty-print ter-escape dan dibungkus `text-wrap text-break`; payload kosong menampilkan fallback yang jelas; data melewati `GatewayPayload::redact()`.
- **Modul:** Dashboard — Admin Transaction Detail
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-123, T-124
- **Tanggal:** 2026-12-22
- **Estimasi:** 1 jam
- **File yang diubah:**
  - `app/Services/Admin/TransactionDataService.php`
  - `app/Http/Controllers/Admin/TransactionDataController.php`
  - `routes/admin.php`
  - `resources/views/admin/data/transaction-show.blade.php` (baru)
- **Acceptance criteria:**
  - Route `GET /admin/transactions/{id}` (`admin.transactions.show`) memakai middleware `ADMIN_DATA_VIEW`.
  - Halaman menampilkan Kode Tagihan, Tipe, Status, Nominal, Referensi Bank, Waktu, Request Payload, dan Response Payload.
  - JSON ditampilkan ter-escape (tidak ada HTML mentah), rapi, dan tanpa scroll horizontal/vertikal yang tidak disengaja.
  - Payload kosong/null menampilkan `Tidak ada data`; payload non-JSON ditampilkan aman.
  - Informasi teknis internal (`ID Transaksi`, `Client ID`) ditempatkan terpisah dari headline.
  - Gateway error/404 dipetakan sesuai pola error existing.

---

## FASE 4 — Pengujian dan Verifikasi

### T-127 — Tambah dan perbarui test Gateway & Dashboard

- **Deskripsi:** Tambah/update feature test Gateway untuk filter, snapshot payload, endpoint detail, sanitasi, otorisasi, dan 404; serta test Dashboard untuk kolom/filter baru, dropdown, tombol Detail Payload, halaman detail, redaksi, escaping, dan regresi portal.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-122, T-123, T-124, T-125, T-126
- **Tanggal:** 2026-12-22
- **Estimasi:** 1 jam
- **File yang diubah:**
  - `payment-gateway/tests/Feature/SupportDataAdminTest.php` (baru atau sesuai pola test existing)
  - `payment-gateway/tests/Feature/MultiTenantDashboardTest.php` (bila perlu penyesuaian)
  - `tests/Feature/Admin/AdminTransactionDataTest.php`
  - `tests/Feature/Portal/PortalTransactionDataTest.php`
  - Test baru Dashboard untuk halaman detail transaksi bila diperlukan
- **Acceptance criteria:**
  - Test Gateway membuktikan filter `va_no`/`cust_id`/`smt_id`, snapshot pembayaran, detail endpoint payload ter-decode & tersanitasi, otorisasi admin, 404, dan list portal tetap tanpa payload.
  - Test Dashboard membuktikan kolom snapshot tagihan/pembayaran, query filter diteruskan, dropdown Tipe/Status (admin & portal), tombol aksi hanya admin, halaman detail menampilkan payload ter-escape, redaksi sensitif, payload kosong, dan otorisasi/404.
  - Test existing di kedua repo tetap lulus.

### T-128 — Verifikasi otomatis dan Playwright desktop/mobile

- **Deskripsi:** Jalankan test terarah dan full suite kedua repo, formatter, `view:cache`, lalu verifikasi Playwright halaman admin/portal terkait.
- **Modul:** QA Otomatis & Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-127
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:** -
- **Acceptance criteria:**
  - Test terarah dan full suite Dashboard lulus atau kegagalan existing terdokumentasi.
  - `vendor/bin/pint --dirty --format agent` lulus di kedua repo.
  - `php artisan view:cache` Dashboard berhasil.
  - Playwright desktop & mobile (≤390px):
    - `/admin/tagihans`: kolom ID Pelanggan, SMT ID, Tgl Kedaluwarsa dan filter VA tampil; nilai tampil benar.
    - `/admin/pembayarans`: snapshot Nama Pelanggan, VA Pelanggan, ID Pelanggan dan filter baru tampil.
    - `/admin/transactions`: dropdown Tipe/Status berfungsi dan tombol Detail Payload membuka halaman detail.
    - `/admin/transactions/{id}`: Request/Response Payload tampil rapi, ter-escape, tanpa overflow.
    - `/portal/transactions`: dropdown filter tampil, tidak ada tombol admin, dan list tidak memuat payload.
  - Tidak ada error console baru; error CSP existing tidak berubah.

---

## Urutan eksekusi

1. T-121
2. T-122
3. T-123
4. T-124
5. T-125
6. T-126
7. T-127
8. T-128

## Catatan ruang lingkup

- Tidak ada migration/kolom database baru; `tgl_kedaluwarsa` memakai `tgl_jatuh_tempo`/`due_date`.
- Endpoint detail payload hanya untuk admin; list admin/portal tetap tanpa payload.
- Portal tetap tidak memiliki aksi detail admin; hanya berbagi dropdown filter transaksi.
- Redaksi data sensitif dipertahankan di Gateway dan Dashboard.

## Hasil verifikasi

- Dashboard full suite: 274 test lulus, 6 test di-skip, 3.048 assertion.
- Payment Gateway full suite: 297 test lulus, 1.995 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus di Dashboard dan Payment Gateway.
- `php artisan view:cache` Dashboard: berhasil.
- Verifikasi Playwright admin (desktop `1366x768`, mobile `390x844`/`360x800`):
  - `/admin/tagihans`: kolom `NO. | KODE TAGIHAN | NAMA | ID PELANGGAN | SMT ID | VA | TGL KEDALUWARSA | STATUS | NOMINAL | DIBUAT`; filter `Kode Tagihan`, `VA`, `ID Pelanggan`, `SMT ID`, `Status`; filter `va_no=9032080290040274` mengembalikan baris sesuai VA; nilai `Tgl Kedaluwarsa` tampil dari `due_date` (fallback `Belum diatur`).
  - `/admin/pembayarans`: kolom snapshot `NAMA PELANGGAN`, `ID PELANGGAN`, `VA PELANGGAN`; filter `ID Pelanggan`, `SMT ID`, `VA Pelanggan`; kombinasi filter tanpa hasil menampilkan empty state.
  - `/admin/transactions`: filter `Tipe` dan `Status` berupa dropdown (`Semua`, `Inquiry/Payment/Reversal`, `Menunggu/Berhasil/Gagal`), selected state dipertahankan setelah submit; kolom `Aksi` berisi tombol `Detail Payload` menuju `/admin/transactions/{id}`.
  - `/admin/transactions/13419`: card Ringkasan, Request Payload, Response Payload, Informasi Teknis tampil; JSON rapi dan ter-escape; `pre` tidak overflow di desktop maupun mobile 390px/360px.
- Verifikasi Playwright portal (sesi owner):
  - `/portal/transactions`: HTTP 200; dropdown Tipe/Status tampil dengan opsi yang sama dan selected state setelah filter; tidak ada tombol `Detail Payload`, tidak ada link `/admin/transactions/`, dan tidak ada payload di list. Data transaksi organisasi owner kosong di database lokal sehingga baris data tidak tampil (empty state tampil).
  - `/portal/tagihans` dan `/portal/pembayarans`: kolom/filter baru tampil konsisten; tidak ada link aksi admin.
- Console browser tetap mencatat 1 error CSP inline script existing yang tidak terkait perubahan ini.
