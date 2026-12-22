# Task List — Nama OAuth Client pada Referral Parent & Navigasi Config Anak

- **Tanggal:** 2026-12-22
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-100, sehingga task baru dimulai dari T-101.
- **Sumber acuan:** Rencana implementasi hasil review `admin/referral-clients` dengan skill `senior-product-engineering`, `.agents/2-TECH-SPEC.md`, `docs/dashboard-payment-reference.md`
- **Prioritas:** Perbaikan tampilan admin Referral Parent dan navigasi ke Config Anak.

## Ringkasan kebutuhan

1. Tabel `admin/referral-clients` masih menampilkan `Client ID`; tampilkan nama OAuth Client (`client_name`) dengan fallback `client_id`.
2. Halaman detail `admin/referral-clients/{id}` menampilkan snapshot `Nama Client`, `Client ID`, `Kode Referal`, `Status URL`, `URL Induk`, dan `Config Anak`.
3. Halaman detail memiliki tombol untuk membuka daftar `Config Anak` (Referral Notify Config terfilter per parent).
4. Kolom `Referral Client` pada daftar Referral Notify Config admin menampilkan nama OAuth Client, bukan ID mentah.

## Kontrak yang disepakati

- Response Gateway `GET /api/admin/referral-clients` dan `GET /api/admin/referral-clients/{id}` sudah menyediakan `client_name`; tidak ada perubahan Gateway atau endpoint baru.
- Urutan fallback nama client: `client_name` → `client_id` → `Belum diatur`.
- Tombol `Lihat Config Anak` mengarah ke `route('admin.referral-notify-configs.index', ['referal_client_id' => $id])`; tombol navigasi baca tampil untuk semua pembaca.
- Kolom `Referral Client` pada daftar Referral Notify Config admin memakai nama dari opsi `$referralClients` yang sudah dimuat controller, fallback `client_id`, lalu ID parent.
- Tidak ada perubahan pada halaman portal, route, migration, atau dokumentasi kontrak.

---

## FASE 1 — Perbaikan Tampilan

### T-101 — Tampilkan Nama Client pada tabel daftar Referral Parent admin

- **Deskripsi:** Ubah kolom `Client ID` pada `admin/referral-clients` menjadi `Nama Client` yang menampilkan `client_name` dengan fallback `client_id` lalu `Belum diatur`. Tambahkan helper format nama client yang konsisten bila diperlukan.
- **Modul:** Dashboard — Admin Referral Parent
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,25 jam
- **File yang diubah:**
  - `resources/views/admin/referral-clients/index.blade.php`
  - `app/Support/UiValue.php` (bila helper dipakai)
- **Acceptance criteria:**
  - Header kolom menampilkan `Nama Client`.
  - Sel menampilkan `client_name` bila tersedia.
  - Fallback ke `client_id` bila `client_name` kosong/null.
  - Fallback ke `Belum diatur` bila keduanya kosong.

### T-102 — Lengkapi snapshot detail Referral Parent dan tombol Config Anak

- **Deskripsi:** Tambahkan baris `Nama Client` pada blok snapshot detail referral parent dan tambahkan tombol `Lihat Config Anak` yang mengarah ke daftar Referral Notify Config terfilter `referal_client_id`.
- **Modul:** Dashboard — Admin Referral Parent
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,25 jam
- **File yang diubah:**
  - `resources/views/admin/referral-clients/show.blade.php`
- **Acceptance criteria:**
  - Snapshot menampilkan `Nama Client`, `Client ID`, `Kode Referal`, `Status URL`, `URL Induk`, dan `Config Anak`.
  - `Nama Client` memakai fallback yang sama dengan daftar.
  - Tombol `Lihat Config Anak` tampil untuk semua pembaca dan mengarah ke `admin.referral-notify-configs.index` dengan query `referal_client_id`.
  - Tidak mengubah kontrol mutasi atau otorisasi yang sudah ada.

### T-103 — Tampilkan nama client pada kolom Referral Client daftar Referral Notify Config admin

- **Deskripsi:** Ganti tampilan kolom `Referral Client` pada daftar Referral Notify Config admin dari `referal_client_id` mentah menjadi nama OAuth Client dari opsi `$referralClients` yang sudah dimuat controller, dengan fallback `client_id` lalu ID parent.
- **Modul:** Dashboard — Admin Referral Notify Config
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,25 jam
- **File yang diubah:**
  - `resources/views/admin/referral-notify-configs/index.blade.php`
- **Acceptance criteria:**
  - Kolom menampilkan nama OAuth Client bila tersedia.
  - Fallback ke `client_id`, lalu ID parent.
  - Filter `referal_client_id` tetap bekerja dan tidak ada request tambahan.

---

## FASE 2 — Pengujian dan Verifikasi

### T-104 — Tambah dan perbarui feature test tampilan Referral Parent dan Config Anak

- **Deskripsi:** Perbarui/tambah feature test untuk memastikan daftar menampilkan nama client beserta fallback, detail menampilkan snapshot lengkap dan tombol Config Anak, serta daftar Referral Notify Config menampilkan nama client dan menerima filter `referal_client_id`.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-101, T-102, T-103
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `tests/Feature/Admin/AdminReferralTest.php`
  - `tests/Feature/Ui/DataPresentationTest.php` (bila perlu penyesuaian)
- **Acceptance criteria:**
  - Test membuktikan `client_name` tampil di daftar dan fallback ke `client_id` saat null.
  - Test membuktikan detail menampilkan `Nama Client`, `Client ID`, dan tautan ke daftar config terfilter.
  - Test membuktikan request daftar config membawa `referal_client_id` dan kolom menampilkan nama client.
  - Test existing tetap lulus.

### T-105 — Verifikasi otomatis dan pemeriksaan kualitas

- **Deskripsi:** Jalankan test terarah, formatter, dan `view:cache`, lalu catat hasil verifikasi.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-104
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,25 jam
- **File yang diubah:** -
- **Acceptance criteria:**
  - Test terarah lulus.
  - `vendor/bin/pint --dirty --format agent` lulus.
  - `php artisan view:cache` berhasil.

---

## Urutan eksekusi

1. T-101
2. T-102
3. T-103
4. T-104
5. T-105

## Catatan ruang lingkup

- Tidak ada perubahan Gateway, route, migration, atau endpoint baru.
- Halaman portal tidak diubah.
- Halaman detail Referral Notify Config tetap di luar scope.

## Hasil verifikasi

- Test terarah (`AdminReferralTest`, `DataPresentationTest`, `RoleVisibilityTest`): 14 test lulus, 197 assertion.
- Full suite Dashboard: 258 test lulus, 6 test di-skip, 2.803 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- Verifikasi browser dengan Playwright pada `http://dashboard-payment.test` (2026-12-22):
  - `/admin/referral-clients`: header `Nama Client` tampil; baris menampilkan nama client (`PT. Gilland Ganesha`, `Sipradipa`, `Wisuda UMJ`, `Asrama`, `Aplikasi Development`, `OSSC UMJ`, `Aplikasi Development Test`), bukan `Client ID`; tautan `Detail` tersedia.
  - `/admin/referral-clients/2`: snapshot menampilkan `Nama Client: Sipradipa`, `Client ID: 019ad80b-d5e4-7190-be9b-01e0f9f7c11c`, `Kode Referal: 903207`, `Status URL: Belum disetujui`, `URL Induk: https://sipradipa.umj.ac.id/api/umjpayment/notification`, `Config Anak: 0`.
  - Tombol `Lihat Config Anak` tampil dan mengarah ke `/admin/referral-notify-configs?referal_client_id=2`; filter Referral Client otomatis memilih `Sipradipa — Kode: 903207 (#2)` dan empty state `Belum ada config` tampil karena belum ada config anak.
  - Daftar Referral Notify Config admin tidak memiliki data config di database lokal sehingga tampilan kolom nama client dengan data nyata belum terlihat di browser; perilakunya diverifikasi melalui feature test.
  - Console browser mencatat 1 error CSP inline script yang sudah ada dan tidak terkait perubahan ini.
