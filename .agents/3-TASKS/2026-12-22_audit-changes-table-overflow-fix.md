# Task List — Perbaikan Overflow Tabel Perubahan Field & Aturan Guidelines

- **Tanggal:** 2026-12-22
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-116, sehingga task baru dimulai dari T-117.
- **Sumber acuan:** Review `portal/audit-logs/312` dengan `senior-product-engineering`, hasil inspeksi Playwright DOM/computed style, keputusan pengguna 2026-12-22.
- **Prioritas:** Menghilangkan scrollbar yang tidak disengaja pada card Perubahan Field dan mencegah regresi di UI berikutnya.

## Temuan yang mendasari

- Tidak ada script yang bentrok; `SimpleBar` tidak membungkus card (`hasSimpleBar: false`), dan error console hanya CSP inline script existing.
- Scroll vertikal 1px di desktop disebabkan `.table-responsive` (`overflow-x: auto` → `overflow-y` efektif `auto`) dan `<caption class="visually-hidden">` yang tetap `position: static` karena aturan Bootstrap `.visually-hidden:not(caption)`, sehingga caption memakan tinggi 1px (`scrollHeight: 93` vs `clientHeight: 92`).
- Scroll horizontal di mobile 390px disebabkan tabel tanpa `w-100`/`text-break` (`scrollWidth: 406` vs wrapper `clientWidth: 288`).

## Keputusan yang disepakati

- Tabel perbandingan di dalam card tidak boleh memiliki scroll horizontal/vertikal yang tidak disengaja di desktop maupun mobile.
- Tidak ada perubahan JS/CSS global atau script tema.
- Nama aksesibel tabel menggunakan `aria-label` pada `<table>` (tanpa `<caption class="visually-hidden">`).
- Aturan pencegahan ditambahkan ke guidelines UI proyek.

---

## FASE 1 — Perbaikan Komponen

### T-117 — Perbaiki layout tabel `x-audit-changes-table` agar bebas scroll

- **Deskripsi:** Hapus wrapper `.table-responsive` pada tabel perbandingan, gunakan tabel `w-100` dengan `text-break`/`text-wrap` pada sel dan `<pre>`, dan ganti `<caption class="visually-hidden">` dengan `aria-label="Perbandingan perubahan field audit log"` pada `<table>`. Pertahankan struktur kolom, badge status, escaping, empty state, dan fallback JSON.
- **Modul:** Dashboard — UI Component
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `resources/views/components/audit-changes-table.blade.php`
- **Acceptance criteria:**
  - Tidak ada wrapper `.table-responsive` pada tabel perbandingan.
  - Tabel memakai `w-100` dan nilai panjang membungkus baris (`text-break`/`text-wrap`), termasuk JSON dalam `<pre>`.
  - `<table>` memiliki accessible name `aria-label="Perbandingan perubahan field audit log"`; tidak ada `<caption class="visually-hidden">`.
  - Tidak mengubah struktur kolom `Atribut | Sebelum | Sesudah`, format status, escaping, empty state, atau fallback JSON.
  - Tidak menyentuh CSS/JS global.

---

## FASE 2 — Guidelines

### T-118 — Tambahkan aturan tabel & overflow ke guidelines UI

- **Deskripsi:** Perbarui `.ai/guidelines/ui-development/README.md` pada bagian **10. Penyajian data tabel, relasi, dan filter** dan **Checklist review UI — Core** dengan aturan kebijakan `.table-responsive`, pembungkusan teks tabel dalam card, nama aksesibel tabel, jebakan `.visually-hidden` pada `<caption>` di dalam `.table-responsive`, serta verifikasi overflow desktop/mobile.
- **Modul:** Dokumentasi Guidelines UI
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `.ai/guidelines/ui-development/README.md`
- **Acceptance criteria:**
  - Bagian 10 memuat aturan:
    - `.table-responsive` hanya untuk tabel lebar yang benar-benar membutuhkan scroll horizontal.
    - Tabel ringkas di card memakai `w-100` dan `text-break`/`text-wrap` agar muat di desktop/mobile.
    - Nama aksesibel tabel memakai `aria-label` atau caption yang tidak menambah tinggi layout.
    - Menjelaskan risiko `<caption class="visually-hidden">` di dalam `.table-responsive` (caption tetap `position: static` dan memakan 1px tinggi → scroll vertikal).
    - Verifikasi wajib `scrollWidth <= clientWidth` dan `scrollHeight <= clientHeight` pada desktop dan mobile ≤390px, serta tidak ada script tema/SimpleBar yang membungkus tabel.
  - Checklist Core memuat item terkait tabel tanpa scroll yang tidak disengaja dan accessible name tanpa tambahan tinggi layout.
  - Tidak ada kontradiksi dengan aturan tabel yang sudah ada.

---

## FASE 3 — Pengujian dan Verifikasi

### T-119 — Perbarui feature test tabel perbandingan

- **Deskripsi:** Perbarui feature test agar membuktikan tabel perbandingan tidak memakai `.table-responsive`, memiliki `aria-label`, tetap merender baris status dan bentuk per-field dengan benar, serta tetap lolos skenario empty state dan escaping.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-117
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,25–0,5 jam
- **File yang diubah:**
  - `tests/Feature/Ui/AuditChangesPresentationTest.php`
- **Acceptance criteria:**
  - Test assertion memastikan card Perubahan Field tidak memuat `table-responsive`.
  - Test assertion memastikan `<table` memiliki `aria-label="Perbandingan perubahan field audit log"`.
  - Test assertion memastikan kolom/baris dan format status tetap benar.
  - Test existing lain tetap lulus.

### T-120 — Verifikasi otomatis dan browser Playwright desktop/mobile

- **Deskripsi:** Jalankan test terarah, full suite, formatter, `view:cache`, lalu verifikasi Playwright pada desktop dan mobile untuk memastikan tabel tidak memiliki overflow/scrollbar.
- **Modul:** QA Otomatis & Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-117, T-118, T-119
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:** -
- **Acceptance criteria:**
  - Test terarah lulus.
  - Full suite Dashboard lulus atau kegagalan existing terdokumentasi.
  - `vendor/bin/pint --dirty --format agent` lulus.
  - `php artisan view:cache` berhasil.
  - Playwright desktop (≥1366px) pada `/portal/audit-logs/312` atau `/admin/audit-logs/322`:
    - Tidak ada `.table-responsive` pada card Perubahan Field.
    - `scrollWidth <= clientWidth` dan `scrollHeight <= clientHeight` pada tabel/card.
    - Tidak ada scrollbar horizontal/vertikal yang tidak disengaja.
  - Playwright mobile 390px dan 360px:
    - Tabel membungkus teks tanpa overflow horizontal/vertikal.
    - Halaman tidak overflow ke samping.
  - Baris `Nama | Tidak ada data | Aplikasi Development Test` dan `Status | Menunggu | Aktif` tetap tampil.
  - Tidak ada error console baru; error CSP existing tidak berubah.

---

## Urutan eksekusi

1. T-117
2. T-118
3. T-119
4. T-120

## Catatan ruang lingkup

- Tidak mengubah logika normalisasi `AuditChanges`, payload Gateway, route, migration, atau endpoint.
- Tidak mengubah `x-table` global maupun script/theme; perbaikan hanya pada komponen tabel perbandingan dan guidelines.
- Verifikasi overflow dilakukan di desktop dan mobile, bukan hanya memeriksa tampilan visual.

## Hasil verifikasi

- Temuan tambahan saat implementasi: tema Able Pro menetapkan `.table td, .table th { white-space: nowrap; }`, sehingga `text-break` saja tidak cukup; komponen dan guidelines diperbarui memakai `text-wrap` + `text-break`.
- Test terarah (`AuditChangesPresentationTest`, `AuditChangesTest`): lulus.
- Full suite Dashboard: 272 test lulus, 6 test di-skip, 2.990 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- Verifikasi Playwright (portal, sesi owner):
  - Desktop `1366x768`: `/portal/audit-logs/312` dan `/portal/audit-logs/322` tidak memiliki `.table-responsive`; tabel memiliki `aria-label="Perbandingan perubahan field audit log"`; `scrollWidth <= clientWidth` dan `scrollHeight <= clientHeight` pada tabel, card body, dan dokumen.
  - Mobile `390x844` dan `360x800`: tidak ada overflow horizontal/vertikal pada tabel, card body, maupun dokumen; `white-space` sel `normal`; baris `Nama | Tidak ada data | Aplikasi Development Test` dan `Status | Menunggu | Aktif` tetap tampil.
  - Console browser tetap mencatat 1 error CSP inline script existing yang tidak terkait perubahan ini.
