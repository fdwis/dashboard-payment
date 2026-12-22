# Task List — Tombol Mobile Pagination

- **Tanggal:** 2026-12-22
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-137, sehingga task baru dimulai dari T-138.
- **Sumber acuan:** Verifikasi Playwright pagination mobile `admin/tagihans`, keputusan pengguna 2026-12-22.
- **Prioritas:** Memastikan tombol `Sebelumnya`/`Berikutnya` pada mobile memakai gaya tombol Bootstrap yang konsisten dan aksesibel.

## Temuan yang mendasari

- Pada mobile, `Sebelumnya`/`Berikutnya` memakai `.page-link` di luar `ul.pagination` sehingga computed style: padding 0, border 0, background transparan, tinggi 21px (tampil seperti teks biasa).
- Pada desktop, `.page-link` di dalam `ul.pagination` memiliki padding, border, background, dan tinggi 34px.
- Tidak ada script yang terlibat; masalah berasal dari markup mobile yang tidak memakai kelas tombol Bootstrap.

## Keputusan yang disepakati

- Mobile memakai link bergaya tombol Bootstrap (`<a class="btn btn-sm btn-outline-secondary">`) untuk `Sebelumnya`/`Berikutnya`.
- State disabled memakai `<span class="btn btn-sm btn-outline-secondary disabled" aria-disabled="true">`.
- Tetap tanpa JavaScript; semantik navigasi link dipertahankan.
- Indikator `Halaman X dari Y` tetap `aria-current="page"`.
- Desktop `ul.pagination` tidak berubah.

---

## FASE 1 — Guidelines (Gate)

### T-138 — Perbarui guidelines UI untuk tombol pagination mobile

- **Deskripsi:** Tambahkan aturan tombol pagination mobile dan checklist Core pada `.ai/guidelines/ui-development/README.md`: tombol mobile wajib memakai kelas tombol Bootstrap (`btn btn-sm btn-outline-secondary`), bukan `.page-link` di luar `ul.pagination`; state disabled memakai `aria-disabled`; verifikasi overflow ≤390px.
- **Modul:** Dokumentasi Guidelines UI
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,25 jam
- **File yang diubah:** `.ai/guidelines/ui-development/README.md`
- **Acceptance criteria:**
  - Aturan `.page-link` vs `.btn` untuk pagination mobile terdokumentasi.
  - Aturan state disabled `aria-disabled`, link `rel`/`aria-label`, indikator `aria-current`, dan verifikasi overflow ≤390px tercatat.
  - Checklist Core memuat item pagination mobile.

---

## FASE 2 — Implementasi Komponen

### T-139 — Terapkan tombol Bootstrap pada pagination mobile

- **Deskripsi:** Ubah kontrol mobile `Sebelumnya`/`Berikutnya` di `x-pagination` menjadi link/span bergaya tombol Bootstrap dengan state disabled dan atribut aksesibilitas; pertahankan indikator halaman dan pagination desktop.
- **Modul:** Dashboard — UI Component
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-138
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,25–0,5 jam
- **File yang diubah:** `resources/views/components/pagination.blade.php`
- **Acceptance criteria:**
  - Prev/next aktif memakai `<a class="btn btn-sm btn-outline-secondary">` dengan `href`, `rel`, `aria-label`.
  - Prev/next nonaktif memakai `<span class="btn btn-sm btn-outline-secondary disabled" aria-disabled="true">`.
  - Indikator `Halaman X dari Y` tetap `aria-current="page"`.
  - Tidak ada `.page-link` untuk tombol mobile di luar `ul.pagination`.
  - Desktop `ul.pagination` tidak berubah.
  - Muat pada 360px/390px tanpa overflow.

---

## FASE 3 — Pengujian dan Verifikasi

### T-140 — Perbarui test komponen pagination

- **Deskripsi:** Tambah assertion pada `FoundationUiTest` untuk kelas tombol Bootstrap pada prev/next mobile, state disabled `aria-disabled="true"`, indikator `aria-current="page"`, dan query string tetap terbawa.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-139
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,25 jam
- **File yang diubah:** `tests/Feature/Ui/FoundationUiTest.php`
- **Acceptance criteria:**
  - Test membuktikan tombol mobile memakai `btn btn-sm btn-outline-secondary`.
  - Test membuktikan state disabled memakai `aria-disabled="true"` dan tombol aktif memiliki `rel`/`href`.
  - Test existing pagination tetap lulus.

### T-141 — Verifikasi otomatis dan Playwright desktop/mobile

- **Deskripsi:** Jalankan test terarah, full suite, `pint`, `view:cache`, lalu verifikasi Playwright tampilan tombol pagination mobile dan desktop.
- **Modul:** QA Otomatis & Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-140
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:** -
- **Acceptance criteria:**
  - Test terarah dan full suite Dashboard lulus.
  - `vendor/bin/pint --dirty --format agent` lulus dan `php artisan view:cache` berhasil.
  - Playwright mobile 390px/360px `/admin/tagihans?page=2`:
    - `Sebelumnya`/`Berikutnya` memiliki padding, border, background, dan tinggi tombol (bukan `.page-link` 21px tanpa border).
    - `scrollWidth <= clientWidth` pada grup pagination dan dokumen.
    - Klik prev/next berfungsi dan query filter terbawa.
  - Playwright desktop 1366px: pagination tidak berubah.
  - Tidak ada error console baru.

---

## Urutan eksekusi

1. T-138
2. T-139
3. T-140
4. T-141

## Hasil verifikasi

- Guidelines `.ai/guidelines/ui-development/README.md` diperbarui terlebih dahulu sebelum perubahan komponen.
- Test terarah `FoundationUiTest`: 8 test lulus, 151 assertion.
- Full suite Dashboard: 278 test lulus, 6 test di-skip, 3.099 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- Verifikasi Playwright mobile `390x844` pada `/admin/tagihans?status=paid&page=2`:
  - `Sebelumnya` dan `Berikutnya` memakai `btn btn-sm btn-outline-secondary` dengan `padding: 4px 8px`, border `0.666667px solid rgb(91, 107, 121)`, tinggi 30px, lebar 101px (bukan `.page-link` 21px tanpa border).
  - Grup pagination selebar 310px dengan `scrollWidth === clientWidth`; dokumen tidak overflow (`clientWidth 375`, `scrollWidth 375`).
  - Indikator `Halaman 2 dari 132` memakai `aria-current="page"`.
  - Klik `Berikutnya` membuka `?status=paid&page=3` dengan indikator `Halaman 3 dari 132`; klik `Sebelumnya` kembali ke `?status=paid&page=2`; filter `status=paid` tetap terbawa.
- Verifikasi Playwright mobile `360x800` pada `/admin/tagihans?page=1`:
  - Grup pagination muat (`310/310`), dokumen tidak overflow (`345/345`).
  - `Sebelumnya` nonaktif berupa `<span class="btn ... disabled">` dengan `aria-disabled="true"`; indikator `Halaman 1 dari 225`.
- Verifikasi Playwright desktop `1366x768` pada `/admin/tagihans?status=paid`:
  - Daftar nomor halaman desktop tidak berubah: 11 item (`Sebelumnya`, `1–6`, `...`, `131`, `132`, `Berikutnya`), `.page-link` tetap `padding: 6px 12px`, border, tinggi 34px.
  - Kontrol mobile tersembunyi (`display: none`); dokumen tidak overflow.
- Error console CSP inline script existing tetap 1 error dan tidak terkait perubahan ini.
