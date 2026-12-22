# Task List — Perbaikan UI Log Bank Admin

- **Tanggal:** 2026-12-22
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-154, sehingga task baru dimulai dari T-155.
- **Sumber acuan:** Review UI `admin/logs` dengan `senior-product-engineering`, temuan label/filter/kepadatan tabel, rekomendasi icon menu Log Bank, keputusan pengguna 2026-12-22.
- **Prioritas:** Menyamakan presentasi log dengan halaman detail, menyediakan filter kombinasi, mengurangi kepadatan tabel, memperbaiki aksesibilitas, dan menampilkan konteks tenant.

## Keputusan yang disepakati

- Filter logs memakai kombinasi `Kode Tagihan` + dropdown `Arah` + dropdown `Operasi` + `Baris per halaman` (`25`/`50`/`100`).
- Label Arah: `Permintaan` (`request`) / `Respons` (`response`); label Operasi: `Buat Tagihan`, `Batalkan Tagihan`, `Inquiry`, `Pembayaran`, `Reversal`.
- Tabel logs admin menampilkan `Klien/Organisasi`; detail log menampilkan konteks yang sama.
- Kolom `No.` disembunyikan di mobile; tombol aksi memakai label `Detail Payload` di desktop dan `Detail` di mobile dengan `aria-label`.
- Endpoint ditampilkan ringkas dengan `title` URL lengkap; detail tetap menampilkan endpoint lengkap.
- Icon menu Log Bank admin/portal memakai `ti-building-bank`.
- Tidak ada migration, dependency baru, atau JavaScript baru.

---

## FASE 1 — Label dan Filter Log

### T-155 — Perluas helper presentasi log dan label filter

- **Status:** Done
- **File:** `app/Support/UiValue.php`, `resources/views/components/ui-value.blade.php`, `resources/views/components/transaction-data-filter.blade.php`
- **Hasil:** Menambahkan `logDirectionVariant()`, `endpointLabel()`, tipe `x-ui-value` `log_direction`/`log_operation`/`endpoint`, serta label filter `Arah`, `Operasi`, dan `Baris per halaman`.

### T-156 — Ubah filter logs menjadi kombinasi Kode Tagihan + Arah + Operasi

- **Status:** Done
- **File:** `app/Support/TransactionDataTable.php`, test terkait.
- **Hasil:** `filterCriteria('logs')` menjadi `Kode Tagihan`; `filterOptions('logs')` memuat Arah dan Operasi; kombinasi dan legacy query diteruskan ke Gateway tanpa `filter_field`/`filter_value`.

### T-157 — Terapkan label/badge Arah dan Operasi di tabel admin/portal

- **Status:** Done
- **File:** `app/Support/TransactionDataTable.php`, `resources/views/admin/data/index.blade.php`, `resources/views/portal/data/index.blade.php`, test presentasi.
- **Hasil:** Kolom Arah memakai badge `Permintaan`/`Respons`; Operasi memakai label manusiawi; tabel admin/portal konsisten dengan halaman detail.

---

## FASE 2 — Kepadatan dan Responsivitas Tabel

### T-158 — Tambah kontrol `Baris per halaman` untuk logs

- **Status:** Done
- **File:** `resources/views/components/transaction-data-filter.blade.php`, controller data admin/portal, test terkait.
- **Hasil:** Dropdown `per_page` 25/50/100 tampil untuk logs; selected state persist; query terbawa ke pagination.

### T-159 — Kurangi overflow dan kepadatan tabel logs

- **Status:** Done
- **File:** `app/Support/TransactionDataTable.php`, `resources/views/admin/data/index.blade.php`, `resources/views/portal/data/index.blade.php`, `resources/views/components/table.blade.php`, `resources/css/app.css`, test UI.
- **Hasil:** Kolom `No.` tersembunyi di mobile; tombol aksi `Detail Payload`/`Detail` dengan `aria-label`; endpoint diringkas dengan `title` URL lengkap; tabel logs memakai `table-sm` dan layout tetap desktop sehingga wrapper muat; lebar tabel mobile turun dari `1005px` menjadi `936px`.

### T-160 — Nama aksesibel tabel, subtitle spesifik logs, dan icon menu Log Bank

- **Status:** Done
- **File:** `resources/views/components/table.blade.php`, `resources/views/admin/data/index.blade.php`, `resources/views/portal/data/index.blade.php`, controller data admin/portal, `resources/views/admin/partials/navigation.blade.php`, `resources/views/portal/partials/navigation.blade.php`.
- **Hasil:** `x-table` mendukung `table-label`; tabel memakai `aria-label="Daftar Log Bank"`; subtitle logs spesifik untuk admin/portal; icon menu Log Bank admin/portal diganti dari `ti-list-details` menjadi `ti-building-bank` dengan active state tetap benar.

---

## FASE 3 — Konteks Tenant

### T-161 — Tambah konteks tenant/organisasi pada log admin

- **Status:** Done
- **File Payment Gateway:** `app/Models/Log.php`, `app/Services/OperationalDataService.php`, `tests/Feature/MultiTenantDashboardTest.php`.
- **File Dashboard:** `app/Support/TransactionDataTable.php`, `resources/views/admin/data/index.blade.php`, `resources/views/admin/data/log-show.blade.php`, test terkait, dokumentasi kontrak.
- **Hasil:** Relasi `Log::organization()` ditambahkan; payload log list/detail memuat `organization_name`; tabel admin menampilkan kolom `Klien/Organisasi`; ringkasan detail menampilkan konteks yang sama dengan fallback `Tidak tersedia`.

---

## FASE 4 — Pengujian dan Verifikasi

### T-162 — Perbarui dan tambah test

- **Status:** Done
- **File:** `tests/Feature/Admin/AdminTransactionDataTest.php`, `tests/Feature/Portal/PortalTransactionDataTest.php`, `tests/Feature/Ui/DataPresentationTest.php`, `tests/Feature/Ui/FoundationUiTest.php`, `payment-gateway/tests/Feature/MultiTenantDashboardTest.php`.
- **Hasil:** Cakupan filter kombinasi logs, legacy query, whitelist, `per_page`, label Arah/Operasi, endpoint ringkas, `aria-label` tabel, subtitle, icon menu, konteks tenant, dan akses portal/detail.

### T-163 — Verifikasi otomatis dan Playwright

- **Status:** Done
- **Hasil verifikasi:**
  - Test terarah Dashboard: 29 test lulus, 534 assertion.
  - Test terarah Payment Gateway: 1 test lulus, 41 assertion.
  - Full suite Dashboard: 287 test lulus, 6 test di-skip, 3.283 assertion.
  - Full suite Payment Gateway: 297 test lulus, 2.007 assertion.
  - `vendor/bin/pint --dirty --format agent`: lulus di Dashboard dan Payment Gateway.
  - `php artisan view:cache`: berhasil.
  - `npm run build`: berhasil.
  - Playwright desktop `1366x768`:
    - Filter menampilkan `Kode Tagihan`, `Arah`, `Operasi`, `Baris per halaman`; opsi Arah `Semua/Permintaan/Respons`, Operasi `Semua/Buat Tagihan/Batalkan Tagihan/Inquiry/Pembayaran/Reversal`, per halaman `25/50/100`.
    - Tabel memiliki `aria-label="Daftar Log Bank"`, header `Klien/Organisasi`, dan baris memakai label `Respons`/`Pembayaran`; endpoint diringkas dengan `title` URL lengkap.
    - Wrapper tabel muat (`989/989`, tidak ada scroll internal desktop); dokumen tidak overflow (`1351/1351`).
    - Submit filter `Kode Tagihan=202611010290040274`, `Arah=response`, `Operasi=payment`, `per_page=25` menghasilkan URL sesuai dan 1 baris data; selected state persist.
    - Icon menu `ti-building-bank` aktif di daftar dan detail; halaman detail menampilkan `Klien/Organisasi`, payload, dan dokumen tidak overflow.
  - Playwright mobile `390x844`:
    - Dokumen tidak overflow (`375/375`); filter muat (`319/319`).
    - Kolom `No.` tersembunyi; tombol aksi `Detail` dengan `aria-label`; tabel internal `936px` (turun dari `1005px`).
    - Detail payload tidak overflow (`375/375`), payload muat, tombol kembali terlihat.
  - Playwright mobile `360x800`:
    - Dokumen tidak overflow (`345/345`); filter muat; tabel internal `936px`.
    - Detail payload tidak overflow dan payload muat.
  - Error console CSP inline script existing tetap 1 error dan tidak terkait perubahan ini.

## Urutan eksekusi

1. T-155
2. T-156
3. T-157
4. T-158
5. T-159
6. T-160
7. T-161
8. T-162
9. T-163
