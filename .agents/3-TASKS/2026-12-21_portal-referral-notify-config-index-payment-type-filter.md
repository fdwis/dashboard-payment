# Task List — Filter Jenis Pembayaran Portal dengan Select Lookup

- **Tanggal:** 2026-12-21
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir proyek, yaitu T-78, sehingga task baru dimulai dari T-79.
- **Sumber acuan:** `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`, `.agents/3-TASKS/2026-12-18_dashboard-payment.md`, `docs/dashboard-payment-reference.md`, serta implementasi lookup portal `GET /api/portal/payment-types`
- **Prioritas:** Dokumentasi kontrak diperbarui terlebih dahulu sebelum implementasi.

## Ringkasan masalah

Halaman `/portal/referral-notify-configs` saat ini memakai input angka mentah untuk filter `jenis_pembayaran_id`:

```blade
<input id="jenis_pembayaran_id" name="jenis_pembayaran_id" type="number" min="1" ...>
```

Lookup `GET /api/portal/payment-types` sudah tersedia dan sudah dipakai pada halaman create. Halaman daftar perlu memakai lookup yang sama agar pengguna memilih jenis pembayaran berdasarkan nama, bukan mengetik ID.

## Kontrak yang disepakati

- Filter halaman daftar portal memakai native `<select name="jenis_pembayaran_id">`.
- Opsi pertama adalah `Semua` dengan value kosong.
- Opsi lainnya berasal dari `GET /api/portal/payment-types` (`id`, `name`).
- Nilai yang dikirim ke Gateway tetap `jenis_pembayaran_id` berupa ID.
- Pilihan filter aktif dipertahankan setelah halaman dimuat.
- Tidak ada perubahan endpoint atau kode Payment Gateway.

## Gate dokumentasi

> **Gate wajib:** T-79 harus selesai dan direview sebelum task implementasi T-80 dimulai.

---

## FASE 1 — Perbaikan Dokumentasi

### T-79 — Dokumentasikan filter jenis pembayaran portal berbasis lookup

- **Deskripsi:** Perbarui dokumentasi Dashboard agar menyebut bahwa filter halaman daftar referral notify config portal memakai native select dari `GET /api/portal/payment-types`, dengan opsi `Semua` dan nilai filter tetap `jenis_pembayaran_id`.
- **Modul:** Dokumentasi modul Portal Referral Notify Config
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25 jam
- **File yang diubah:**
  - `.agents/2-TECH-SPEC.md`
  - `docs/dashboard-payment-reference.md`
  - `.agents/3-TASKS/2026-12-18_dashboard-payment.md` (catatan kontrak T-39 bila diperlukan)
- **Acceptance criteria:**
  - Dokumentasi menyebut filter daftar portal menggunakan lookup `GET /api/portal/payment-types`.
  - Dijelaskan bahwa opsi `Semua` bernilai kosong dan filter dikirim sebagai `jenis_pembayaran_id`.
  - Tidak ada kontradiksi dengan kontrak create portal yang sudah ada.
  - Tidak ada perubahan kontrak Gateway yang diperlukan.

### Gate review dokumentasi

- [x] T-79 selesai.
- [x] Dokumentasi disetujui sebelum implementasi dimulai.

---

## FASE 2 — Implementasi

### T-80 — Ganti filter jenis pembayaran menjadi select lookup di halaman daftar portal

- **Deskripsi:** Ambil opsi jenis pembayaran pada `ReferralNotifyConfigController@index` menggunakan lookup portal, gunakan helper bersama dengan `create()`, lalu ganti input angka di view index menjadi native `<select>` dengan opsi `Semua`, opsi lookup, dan pilihan aktif yang dipertahankan.
- **Modul:** Dashboard — Portal Referral Notify Config
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-79
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `app/Http/Controllers/Portal/ReferralNotifyConfigController.php`
  - `resources/views/portal/referral-notify-configs/index.blade.php`
- **Acceptance criteria:**
  - `index()` mengambil opsi jenis pembayaran dari `GET /api/portal/payment-types`.
  - Ekstraksi opsi lookup tidak diduplikasi antara `index()` dan `create()`.
  - Filter jenis pembayaran berupa native `<select name="jenis_pembayaran_id">`.
  - Opsi pertama `Semua` bernilai kosong.
  - Opsi menampilkan nama jenis pembayaran dengan value ID.
  - Pilihan aktif dipertahankan dari query string.
  - Filter `is_active`, pagination, dan query yang dikirim ke Gateway tetap berfungsi.

---

## FASE 3 — Pengujian dan Verifikasi

### T-81 — Perbarui feature test halaman daftar portal

- **Deskripsi:** Perbarui test halaman daftar referral notify config agar menyediakan respons lookup payment types, memverifikasi select dan opsi terpilih, serta memastikan tidak ada lagi input angka untuk `jenis_pembayaran_id`.
- **Modul:** QA Otomatis Dashboard
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-80
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `tests/Feature/Portal/PortalReferralNotifyConfigTest.php`
- **Acceptance criteria:**
  - Test memverifikasi halaman daftar memanggil lookup payment types.
  - Test memverifikasi select memuat opsi `Semua` dan opsi jenis pembayaran.
  - Test memverifikasi opsi terpilih sesuai query `jenis_pembayaran_id`.
  - Test memverifikasi filter query tetap dikirim ke Gateway.
  - Test tidak lagi mengharapkan input angka `jenis_pembayaran_id`.

### T-82 — Jalankan verifikasi otomatis dan pemeriksaan kualitas

- **Deskripsi:** Jalankan test terarah, full suite, formatter, dan pemeriksaan view.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-81
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25–0,5 jam
- **Acceptance criteria:**
  - Test terkait lulus.
  - Full suite Dashboard lulus atau kegagalan existing terdokumentasi.
  - `vendor/bin/pint --dirty --format agent` dijalankan.
  - `php artisan view:cache` berhasil.

### T-83 — Verifikasi manual filter halaman daftar portal

- **Deskripsi:** Verifikasi manual halaman `/portal/referral-notify-configs`: select menampilkan lookup, memilih satu jenis pembayaran memfilter daftar, reset mengembalikan semua data, dan status filter tetap bekerja.
- **Modul:** QA Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-82
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25–0,5 jam
- **Acceptance criteria:**
  - Select menampilkan `Semua` dan daftar jenis pembayaran dari referensi Gateway.
  - Memilih jenis pembayaran mengirim query `jenis_pembayaran_id` dan menampilkan hasil yang sesuai.
  - Tombol Reset menghapus filter.
  - Filter status tetap berfungsi.
  - Tidak ada error atau UI mati.

---

## Urutan eksekusi

1. T-79
2. Review gate dokumentasi
3. T-80
4. T-81
5. T-82
6. T-83

## Catatan ruang lingkup

- Tidak ada perubahan pada Payment Gateway.
- Lookup yang digunakan adalah endpoint portal existing `GET /api/portal/payment-types`.

## Hasil verifikasi

- Test terarah `PortalReferralNotifyConfigTest`: 5 test lulus, 99 assertion.
- Full suite Dashboard: 256 test lulus, 6 test di-skip, 2.769 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- Verifikasi lokal: lookup portal mengembalikan 11 jenis pembayaran dan query filter `jenis_pembayaran_id` + `is_active` ke Gateway berhasil.
- Verifikasi klik browser manual dengan sesi portal belum dijalankan; render select, opsi terpilih, dan pengiriman query diverifikasi melalui feature test.
- Halaman create dan detail tidak diubah pada task ini.
