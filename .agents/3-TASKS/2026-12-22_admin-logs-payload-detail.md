# Task List — Detail Payload Log Bank Admin

- **Tanggal:** 2026-12-22
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-149, sehingga task baru dimulai dari T-150.
- **Sumber acuan:** Review UI `admin/logs` dengan `senior-product-engineering`, rekomendasi halaman detail baru (bukan modal), keputusan pengguna 2026-12-22.
- **Prioritas:** Menambahkan akses aman ke payload log bank melalui halaman detail yang konsisten dengan detail transaksi/notify log.

## Keputusan yang disepakati

- Detail payload menggunakan **halaman detail baru**, bukan modal.
- Route dashboard: `GET /admin/logs/{id}` dengan nama `admin.logs.show`.
- Tombol aksi di tabel admin logs: **Detail Payload**.
- Endpoint Gateway baru: `GET /api/admin/logs/{id}` yang mengembalikan metadata log dan payload yang sudah didecode serta disanitasi.
- Payload ditampilkan sebagai JSON pretty-print yang ter-escape di `<pre>`; payload kosong menampilkan `Tidak ada data`.
- Label `Arah` dan `Operasi` dilokalisasi.
- Tidak ada migration baru, JavaScript modal, atau perubahan pada route portal.

---

## FASE 1 — Backend Gateway

### T-150 — Tambah endpoint detail log dan payload tersanitasi di Payment Gateway

- **Deskripsi:** Tambahkan endpoint admin `GET /api/admin/logs/{id}` untuk mengambil satu log beserta payload JSON yang sudah didecode dan disanitasi. Gunakan pola yang sama dengan detail transaksi.
- **Modul:** Payment Gateway — Admin Operational Data
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `C:\laragon\www\payment-gateway\routes\api.php`
  - `C:\laragon\www\payment-gateway\app\Http\Controllers\Admin\SupportDataAdminController.php`
  - `C:\laragon\www\payment-gateway\app\Services\OperationalDataService.php`
  - `C:\laragon\www\payment-gateway\docs\DASHBOARD-INTEGRATION-REFERENCE.md`
  - `C:\laragon\www\payment-gateway\tests\Feature\MultiTenantDashboardTest.php`
- **Acceptance criteria:**
  - `GET /api/admin/logs/{id}` tersedia untuk admin internal dengan `whereNumber('id')`.
  - Response memuat metadata log (`id`, `bill_code`, `client_id`, `direction`, `endpoint`, `operation`, `created_at`) dan `payload` yang sudah didecode.
  - Payload tetap disanitasi; field kredensial (`password`, `token`, `secret`, `authorization`, `key`) tidak muncul.
  - ID tidak ditemukan mengembalikan 404.
  - Endpoint memakai otorisasi admin yang sama dengan endpoint data operasional lain.
  - Test Gateway untuk endpoint detail log lulus.
  - Dokumen kontrak integrasi Gateway diperbarui.

### T-151 — Tambah route, service, controller, dan halaman detail log admin

- **Deskripsi:** Tambahkan akses detail log di Dashboard, termasuk pemanggilan endpoint Gateway, route admin, controller, halaman detail, label lokalisasi Arah/Operasi, redaksi payload, dan navigasi kembali ke daftar.
- **Modul:** Dashboard — Data Operasional Admin
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-150
- **Tanggal:** 2026-12-22
- **Estimasi:** 1 jam
- **File yang diubah:**
  - `routes/admin.php`
  - `app/Services/Admin/TransactionDataService.php`
  - `app/Http/Controllers/Admin/TransactionDataController.php`
  - `resources/views/admin/data/log-show.blade.php`
  - `app/Support/UiValue.php`
  - `.agents/2-TECH-SPEC.md`
  - `docs/dashboard-payment-reference.md`
- **Acceptance criteria:**
  - Route `GET /admin/logs/{id}` bernama `admin.logs.show` tersedia dan memakai `whereNumber('id')`.
  - Service memanggil `GET /api/admin/logs/{id}` dan controller menerapkan redaksi `GatewayPayload::redact()`.
  - Halaman memakai layout global dan menampilkan judul **Detail Log Bank** dengan subtitle kontekstual (`Kode Tagihan`, `Operasi`, `Arah`).
  - Tombol **Kembali ke daftar** berada di kanan atas dan mengarah ke `admin.logs.index`.
  - Card Ringkasan menampilkan Kode Tagihan, Arah, Operasi, Endpoint, dan Waktu.
  - Arah tampil sebagai `Permintaan`/`Respons`; operasi tampil sebagai label manusiawi (`Buat Tagihan`, `Batalkan Tagihan`, `Inquiry`, `Pembayaran`, `Reversal`).
  - Payload ditampilkan sebagai JSON pretty-print yang ter-escape di `<pre class="mb-0 small text-wrap text-break">`; payload kosong menampilkan `Tidak ada data`.
  - Card Informasi Teknis menampilkan ID Log dan Client ID.
  - ID tidak ditemukan menampilkan halaman 404 yang aman.
  - Test fitur Dashboard untuk akses detail, redaksi, escaping, empty state, 404, dan larangan akses pengguna eksternal ditambahkan.

---

## FASE 2 — UI Tabel dan Tombol

### T-152 — Tambah tombol Detail Payload pada tabel admin logs

- **Deskripsi:** Tambahkan kolom Aksi pada tabel admin logs dengan tombol `Detail Payload` yang mengarah ke halaman detail log. Pertahankan perilaku tombol yang sama pada tabel transaksi admin.
- **Modul:** Dashboard — UI Data Operasional
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-151
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,25–0,5 jam
- **File yang diubah:**
  - `app/Support/TransactionDataTable.php`
  - `resources/views/admin/data/index.blade.php` (bila perlu penyesuaian label/aria)
- **Acceptance criteria:**
  - Tabel `/admin/logs` menampilkan kolom **Aksi** dengan tombol `Detail Payload` untuk setiap baris admin.
  - Tombol mengarah ke route `admin.logs.show` dengan ID log yang benar.
  - Tombol tidak tampil pada `/portal/logs`.
  - Tombol tetap selaras dengan pola tombol `Detail Payload` pada `/admin/transactions`.
  - Kolom aksi rata kanan dan tidak menimbulkan overflow dokumen pada desktop/mobile.

---

## FASE 3 — Pengujian dan Verifikasi

### T-153 — Tambah dan perbarui test Dashboard

- **Deskripsi:** Tambahkan cakupan test fitur untuk tombol daftar, halaman detail log, payload ter-escape/teredaksi, payload kosong, 404, dan pembatasan akses.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-151, T-152
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `tests/Feature/Admin/AdminTransactionDataTest.php`
  - test terkait presentasi UI bila diperlukan
- **Acceptance criteria:**
  - Test membuktikan tombol `Detail Payload` tampil di `/admin/logs` dan mengarah ke `/admin/logs/{id}`.
  - Test membuktikan `/admin/logs/{id}` menampilkan ringkasan, payload JSON ter-escape, dan label Arah/Operasi.
  - Test membuktikan payload sensitif diredaksi dan HTML mentah tidak dieksekusi.
  - Test membuktikan payload kosong menampilkan `Tidak ada data`.
  - Test membuktikan ID tidak ada mengembalikan 404.
  - Test membuktikan pengguna eksternal tidak dapat mengakses route admin detail log.
  - Test membuktikan halaman portal logs tidak menampilkan tombol detail payload.
  - Test existing tetap lulus.

### T-154 — Verifikasi otomatis dan Playwright desktop/mobile

- **Deskripsi:** Jalankan test terarah dan full suite pada Dashboard dan Payment Gateway, formatter, `view:cache`, lalu verifikasi Playwright tombol dan halaman detail log pada desktop/mobile.
- **Modul:** QA Otomatis & Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-153
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:** -
- **Acceptance criteria:**
  - Test terarah Dashboard (`AdminTransactionDataTest`) dan Payment Gateway lulus.
  - Full suite Dashboard dan Payment Gateway lulus.
  - `vendor/bin/pint --dirty --format agent` lulus di kedua repo.
  - `php artisan view:cache` di Dashboard berhasil.
  - Playwright desktop 1366px `/admin/logs`:
    - Tombol `Detail Payload` tampil di setiap baris.
    - Klik tombol membuka `/admin/logs/{id}`.
    - Halaman detail menampilkan ringkasan, payload, informasi teknis, dan tombol kembali.
    - Payload panjang terbungkus tanpa overflow horizontal dokumen.
  - Playwright mobile 390px/360px:
    - Tabel logs tetap dapat diakses dan tombol detail dapat diklik.
    - Halaman detail tidak overflow (`scrollWidth <= clientWidth`).
    - Payload dan tombol kembali nyaman diakses.
  - Tidak ada error console baru; error CSP existing tetap dicatat terpisah.

---

## Urutan eksekusi

1. T-150
2. T-151
3. T-152
4. T-153
5. T-154

## Hasil verifikasi

- Test terarah Payment Gateway (`MultiTenantDashboardTest` filter detail operasional): 1 test lulus, 39 assertion.
- Test terarah Dashboard (`AdminTransactionDataTest`): 9 test lulus, 153 assertion.
- Full suite Dashboard: 285 test lulus, 6 test di-skip, 3.224 assertion.
- Full suite Payment Gateway: 297 test lulus, 2.005 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus di Dashboard dan Payment Gateway.
- `php artisan view:cache`: berhasil.
- Playwright desktop `1366x768`:
  - Tabel `/admin/logs` menampilkan header `Aksi` dan tombol `Detail Payload` (`btn btn-sm btn-outline-primary`) menuju `/admin/logs/124707`.
  - Dokumen tidak overflow (`1351/1351`); wrapper tabel `.table-responsive` memiliki scroll internal 16px (`wrapW 989`, `scrollW 1005`) karena kolom Aksi tambahan.
  - Klik tombol membuka **Detail Log Bank** dengan subtitle `Kode Tagihan: 202611010290040274 · Operasi: Pembayaran · Arah: Respons`, badge `Respons`, card Ringkasan/Payload/Informasi Teknis, payload JSON di `<pre>`, dan tombol `Kembali ke daftar`.
  - Payload `pre` muat (`939/939`); dokumen tidak overflow (`1351/1351`).
- Playwright mobile `390x844` dan `360x800`:
  - Daftar logs tidak overflow dokumen (`375/375`, `345/345`); tombol `Detail Payload` terlihat dan dapat diklik.
  - Halaman detail tidak overflow dokumen (`375/375`, `345/345`); payload `pre` muat (`303/303` mobile 390); tombol kembali terlihat.
- Error console CSP inline script existing tetap 1 error dan tidak terkait perubahan ini.
