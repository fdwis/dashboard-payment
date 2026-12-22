# Task List — Tabel Perbandingan Perubahan Audit Log

- **Tanggal:** 2026-12-22
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-111, sehingga task baru dimulai dari T-112.
- **Sumber acuan:** Review `admin/audit-logs/322` dengan `senior-product-engineering`, data aktual `audit_logs.changes` Gateway, keputusan pengguna 2026-12-22.
- **Prioritas:** Meningkatkan keterbacaan perubahan field pada detail Audit Log admin dan portal.

## Keputusan yang disepakati

- Tabel perbandingan hanya menampilkan **field yang nilainya berubah**.
- Nilai ditampilkan manusiawi:
  - field `status` → badge/label (`Menunggu` → `Aktif`)
  - boolean → `Ya` / `Tidak`
  - `null`/kosong → `Tidak ada data`
  - array/objek → JSON ter-escape dalam `<pre>`
- Dua bentuk payload `changes` didukung:
  - snapshot pair: `{"before": {...}, "after": {...}}`
  - per-field pair: `{"name": {"before": null, "after": "..."}}`
- `changes: null`/kosong → empty state “Audit log ini tidak mencatat perubahan field.”
- Bentuk JSON tak dikenal → fallback JSON ter-escape, data tidak boleh hilang.
- Nilai historis ditampilkan apa adanya (tidak di-resolve ke data live).
- Data sensitif tetap mengikuti redaksi yang sudah dilakukan controller.
- Tidak ada perubahan Gateway, route, migration, atau endpoint.

---

## FASE 1 — Normalizer

### T-112 — Buat support class `AuditChanges`

- **Deskripsi:** Buat class `App\Support\AuditChanges` untuk menormalisasi payload `changes` menjadi daftar baris perbandingan `{field, label, before, after}`. Tangani snapshot pair, per-field pair, `null`/kosong, JSON string defensif, penyaringan field yang nilainya sama, dan fallback bentuk tak dikenal. Sediakan label field manusiawi dengan fallback `Str::headline`.
- **Modul:** Dashboard — Audit Log Presentation
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `app/Support/AuditChanges.php` (baru)
- **Acceptance criteria:**
  - Snapshot pair `before`/`after` object menghasilkan baris per field.
  - `before: null` atau `before: []` (event create) tetap menampilkan field dari `after`.
  - Per-field pair `{"name":{"before":...,"after":...}}` menghasilkan baris yang benar.
  - Field dengan nilai sama tidak ditampilkan.
  - `changes` null/kosong menghasilkan daftar kosong.
  - Bentuk tak dikenal tidak error dan bisa ditandai untuk fallback JSON.
  - Label field umum tampil manusiawi (mis. `code_referal` → `Kode Referal`).

---

## FASE 2 — Komponen UI

### T-113 — Buat komponen `x-audit-changes-table`

- **Deskripsi:** Buat komponen Blade reusable untuk menampilkan tabel perbandingan `Atribut | Sebelum | Sesudah` dengan format nilai manusiawi, escaping aman, wrapper responsif, caption tersembunyi, dan `scope` header/row. Tampilkan empty state bila tidak ada baris perubahan. Sediakan fallback JSON ter-escape untuk bentuk payload yang tidak dikenali.
- **Modul:** Dashboard — UI Component
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-112
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `resources/views/components/audit-changes-table.blade.php` (baru)
  - `app/Support/UiValue.php` (bila perlu helper format nilai)
- **Acceptance criteria:**
  - Tabel memakai header `Atribut`, `Sebelum`, `Sesudah`.
  - `status` ditampilkan sebagai badge/label manusiawi (`Menunggu`, `Aktif`, dst.).
  - Boolean tampil `Ya`/`Tidak`; null/kosong tampil `Tidak ada data`.
  - Array/objek tampil sebagai JSON ter-escape dalam `<pre>`.
  - Tidak ada HTML mentah dari payload.
  - Tabel responsif dan aksesibel (caption tersembunyi, `scope="col"`, `scope="row"`).
  - Empty state jelas bila tidak ada perubahan berbeda.
  - Fallback JSON tampil untuk bentuk payload tak dikenal.

---

## FASE 3 — Integrasi Halaman Detail

### T-114 — Integrasikan tabel perubahan ke detail Audit Log admin dan portal

- **Deskripsi:** Hapus `changes` dari `x-detail-list` Ringkasan pada halaman detail Audit Log admin dan portal. Tambahkan card **Perubahan Field** yang memakai `x-audit-changes-table`; controller menyuplai ringkasan hasil normalisasi. Jika tidak ada perubahan, tampilkan pesan kosong yang sesuai.
- **Modul:** Dashboard — Admin & Portal Audit Log
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-112, T-113
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `app/Http/Controllers/Admin/AuditLogController.php`
  - `app/Http/Controllers/Portal/AuditLogController.php`
  - `resources/views/admin/audit-logs/show.blade.php`
  - `resources/views/portal/audit-logs/show.blade.php`
- **Acceptance criteria:**
  - Urutan halaman: Ringkasan → Perubahan Field → Informasi Teknis.
  - `changes` tidak lagi tampil sebagai JSON mentah di Ringkasan.
  - Detail `admin/audit-logs/322` menampilkan baris `Status | Menunggu | Aktif`.
  - Log dengan `changes: null` menampilkan “Audit log ini tidak mencatat perubahan field.”
  - Perilaku admin dan portal konsisten.
  - Tidak mengubah payload/endpoint Gateway.

---

## FASE 4 — Pengujian dan Verifikasi

### T-115 — Tambah unit test normalizer dan feature test tampilan

- **Deskripsi:** Tambah unit test untuk `AuditChanges` dan feature test admin/portal untuk tabel perbandingan, termasuk bentuk snapshot pair, per-field pair, penyaringan field tidak berubah, `changes: null`, redaksi data sensitif, dan escaping.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-114
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `tests/Unit/AuditChangesTest.php` (baru)
  - `tests/Feature/Ui/AuditChangesPresentationTest.php` (baru)
  - `tests/Feature/Admin/AdminAuditLogTest.php`
  - `tests/Feature/Portal/PortalAuditLogTest.php`
  - `tests/Feature/Ui/IdPresentationTest.php` (bila perlu penyesuaian)
- **Acceptance criteria:**
  - Test membuktikan id 322-style payload menjadi baris `Status | Menunggu | Aktif`.
  - Test membuktikan bentuk per-field `name` menghasilkan baris `Nama`.
  - Test membuktikan field tidak berubah tidak tampil.
  - Test membuktikan `changes: null` menampilkan empty state.
  - Test membuktikan nilai sensitif tetap tidak muncul di tabel.
  - Test membuktikan HTML pada nilai di-escape.
  - Test existing tetap lulus.

### T-116 — Verifikasi otomatis dan browser Playwright

- **Deskripsi:** Jalankan test terarah, full suite, formatter, `view:cache`, lalu verifikasi Playwright halaman detail Audit Log yang memuat tabel perbandingan.
- **Modul:** QA Otomatis & Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-115
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:** -
- **Acceptance criteria:**
  - Test terarah lulus.
  - Full suite Dashboard lulus atau kegagalan existing terdokumentasi.
  - `vendor/bin/pint --dirty --format agent` lulus.
  - `php artisan view:cache` berhasil.
  - Playwright memastikan `/portal/audit-logs/322` (atau `/admin/audit-logs/322` sesuai sesi aktif) menampilkan tabel `Atribut | Sebelum | Sesudah` dengan baris `Status | Menunggu | Aktif`, tanpa JSON mentah di Ringkasan.
  - Spot-check log dengan bentuk per-field (`oauth_client.*`) menampilkan baris `Nama` dengan benar bila data tersedia.

---

## Urutan eksekusi

1. T-112
2. T-113
3. T-114
4. T-115
5. T-116

## Catatan ruang lingkup

- Hanya presentasi UI Dashboard; data `audit_logs.changes` Gateway tidak diubah.
- Nilai historis tidak di-resolve ke nama/data live.
- Redaksi data sensitif tetap menjadi tanggung jawab controller yang sudah ada.
- Tidak ada perubahan pada halaman daftar Audit Log atau modul lain.

## Hasil verifikasi

- Test terarah (`AuditChangesTest`, `AuditChangesPresentationTest`, `AdminAuditLogTest`, `PortalAuditLogTest`, `IdPresentationTest`): 19 test lulus, 232 assertion.
- Full suite Dashboard: 272 test lulus, 6 test di-skip, 2.981 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- Verifikasi browser Playwright (admin, `http://dashboard-payment.test`):
  - `/admin/audit-logs/322`: card `Perubahan Field` menampilkan tabel `ATRIBUT | SEBELUM | SESUDAH` dengan baris `Status | Menunggu | Aktif`; caption `Perbandingan perubahan field audit log`; JSON mentah `"before"` tidak lagi tampil.
  - `/admin/audit-logs/312` (bentuk per-field): tabel menampilkan baris `Nama | Tidak ada data | Aplikasi Development Test`.
  - Verifikasi browser Playwright (portal, sesi owner):
    - `/portal/audit-logs/322`: HTTP 200; card `Perubahan Field` menampilkan tabel `ATRIBUT | SEBELUM | SESUDAH` dengan baris `Status | Menunggu | Aktif`; caption `Perbandingan perubahan field audit log`; JSON mentah `"before"` tidak tampil; card `Informasi Teknis` tetap tersedia.
    - `/portal/audit-logs/312` (bentuk per-field): HTTP 200; tabel menampilkan `Nama | Tidak ada data | Aplikasi Development Test`.
  - Console browser tetap mencatat 1 error CSP inline script existing yang tidak terkait perubahan ini.
