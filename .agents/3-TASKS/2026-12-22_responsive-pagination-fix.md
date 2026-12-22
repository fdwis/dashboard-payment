# Task List — Perbaikan Overflow Pagination Halaman Admin

- **Tanggal:** 2026-12-22
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-133, sehingga task baru dimulai dari T-134.
- **Sumber acuan:** Review overflow halaman `admin/tagihans` dengan `senior-product-engineering`, inspeksi Playwright elemen pagination, keputusan pengguna 2026-12-22.
- **Prioritas:** Menghilangkan overflow horizontal pagination di mobile dan mencegah regresi di seluruh halaman admin/portal.

## Temuan yang mendasari

- Pada `admin/tagihans` mobile 390px: dokumen `clientWidth 375`, `scrollWidth 523`.
- `ul.pagination` di dalam `x-pagination` memiliki lebar 670px pada container 344px karena merender 15 item (`Sebelumnya`, halaman 1–10, ellipsis, 224, 225, `Berikutnya`).
- Form filter dan tabel sudah benar; overflow berasal dari komponen pagination lama yang dipakai bersama di 17 halaman admin/portal.
- Tidak ada script yang terlibat; akar masalah markup/CSS pagination.

## Keputusan yang disepakati

- Mobile memakai pola **Prev / Halaman X dari Y / Next** tanpa daftar nomor halaman.
- Desktop tetap menampilkan nomor halaman dengan jendela link lebih ringkas (`onEachSide(1)`).
- Aturan pagination responsif ditambahkan ke guidelines UI.

---

## FASE 1 — Komponen & Guidelines

### T-134 — Perbaiki komponen pagination agar responsif tanpa overflow

- **Deskripsi:** Ubah `x-pagination` agar menampilkan kontrol ringkas di mobile (`Sebelumnya`, `Halaman X dari Y`, `Berikutnya`) dan daftar nomor halaman dibatasi di desktop dengan `onEachSide(1)`. Pertahankan query string, status disabled, dan atribut aksesibilitas.
- **Modul:** Dashboard — UI Component
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `resources/views/components/pagination.blade.php`
- **Acceptance criteria:**
  - Mobile menampilkan `Sebelumnya`, indikator `Halaman X dari Y` (`aria-current="page"`), dan `Berikutnya`; daftar nomor halaman disembunyikan.
  - Desktop menampilkan daftar nomor halaman dengan jumlah link dibatasi (`onEachSide(1)`).
  - Tombol disabled memakai `aria-disabled="true"`; link navigasi mempertahankan query string.
  - Ringkasan `Menampilkan X–Y dari Z data` tetap tampil.
  - Tidak memakai JavaScript atau perubahan CSS global.

### T-135 — Tambahkan aturan pagination responsif ke guidelines UI

- **Deskripsi:** Tambah aturan pagination responsif pada `.ai/guidelines/ui-development/README.md` bagian penyajian data tabel dan checklist Core.
- **Modul:** Dokumentasi Guidelines UI
- **Prioritas:** Medium
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,25 jam
- **File yang diubah:**
  - `.ai/guidelines/ui-development/README.md`
- **Acceptance criteria:**
  - Guidelines menjelaskan pagination ringkas mobile, pembatasan link nomor desktop, larangan overflow horizontal, dan verifikasi `scrollWidth <= clientWidth`.
  - Checklist Core memuat item terkait pagination responsif.

---

## FASE 2 — Pengujian dan Verifikasi

### T-136 — Perbarui test komponen pagination

- **Deskripsi:** Tambah test paginator banyak halaman pada `FoundationUiTest` untuk memastikan kontrol mobile ringkas, indikator halaman, pembatasan link desktop, query string terbawa, dan atribut aksesibilitas benar.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-134
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,25–0,5 jam
- **File yang diubah:**
  - `tests/Feature/Ui/FoundationUiTest.php`
- **Acceptance criteria:**
  - Test membuktikan markup mobile dan desktop tersedia.
  - Test membuktikan indikator `Halaman X dari Y` tampil.
  - Test membuktikan jumlah link nomor halaman dibatasi dan query string terbawa.
  - Test existing tetap lulus.

### T-137 — Verifikasi otomatis dan Playwright desktop/mobile

- **Deskripsi:** Jalankan test terarah, full suite, formatter, `view:cache`, lalu verifikasi Playwright halaman dengan banyak halaman pada desktop dan mobile.
- **Modul:** QA Otomatis & Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-135, T-136
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:** -
- **Acceptance criteria:**
  - Test terarah dan full suite Dashboard lulus.
  - `vendor/bin/pint --dirty --format agent` lulus.
  - `php artisan view:cache` berhasil.
  - Playwright desktop `/admin/tagihans`: nomor halaman tampil, prev/next berfungsi, pindah halaman mempertahankan filter query.
  - Playwright mobile 390px/360px `/admin/tagihans`: `scrollWidth <= clientWidth`, kontrol ringkas tampil, daftar nomor tersembunyi, navigasi berfungsi.
  - Spot-check halaman admin/portal lain yang memakai `x-pagination`.
  - Tidak ada error console baru.

---

## Urutan eksekusi

1. T-134
2. T-135
3. T-136
4. T-137

## Hasil verifikasi

- Test terarah `FoundationUiTest`: lulus.
- Full suite Dashboard: 278 test lulus, 6 test di-skip, 3.095 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- Verifikasi Playwright desktop `1366x768`:
  - `/admin/tagihans?status=paid` menampilkan ringkasan `Menampilkan 1–50 dari 6585 data`; nomor halaman desktop dibatasi menjadi 11 item (`Sebelumnya`, `1–6`, `...`, `131`, `132`, `Berikutnya`) dengan lebar 527px dan tidak overflow.
  - Klik `Berikutnya` membuka `?status=paid&page=2`; filter `status=paid` tetap terbawa; halaman aktif `2`; tombol `Sebelumnya` mengarah ke `status=paid&page=1`.
- Verifikasi Playwright mobile `390x844` dan `360x800`:
  - Daftar nomor halaman tersembunyi (`display: none`), kontrol ringkas tampil (`Sebelumnya`, `Halaman 1 dari 225`, `Berikutnya`) dengan lebar 273px dan `scrollWidth === clientWidth`.
  - Dokumen tidak overflow (`scrollWidth <= clientWidth`: 375/375 dan 345/345).
  - Tombol `Berikutnya` berfungsi ke `?page=2`, indikator berubah menjadi `Halaman 2 dari 225`, tombol `Sebelumnya` tersedia.
- Spot-check mobile halaman admin lain: `/admin/transactions` dan `/admin/notify-logs` memakai kontrol ringkas dan tidak overflow; `/admin/audit-logs` tidak memiliki pagination pada data saat ini dan tidak overflow.
- Error console CSP inline script existing (1 error) tidak berubah dan tidak terkait perubahan ini.
