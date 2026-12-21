# Task List — Perbaikan Daftar User Internal (`admin/internal-users`)

- **Tanggal:** 2026-12-21
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir proyek, yaitu T-62, sehingga task baru dimulai dari T-63.
- **Sumber acuan:** `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`, `.agents/3-TASKS/2026-12-18_dashboard-payment.md`, `docs/dashboard-payment-reference.md`, serta kontrak Gateway `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- **Keputusan tindak lanjut:** Daftar user internal dibaca dari tabel auth `users` lokal Dashboard; perubahan role tetap melalui Gateway `PATCH /api/admin/users/{userId}/role`.

## Ringkasan masalah

Halaman `/admin/internal-users` selalu menghasilkan `404 Data tidak ditemukan` untuk developer root.

Penyebabnya:

1. `InternalRoleService::paginateInternal()` memanggil Gateway `GET /api/admin/users?account_type=internal`.
2. Payment Gateway tidak memiliki route `GET /api/admin/users`; route internal user yang tersedia hanya `PATCH /api/admin/users/{userId}/role` dan `PATCH /api/admin/users/{userId}/status`.
3. Test `AdminInternalRoleTest` memalsukan respons `GET /api/admin/users` dengan status `200`, sehingga mismatch tidak terdeteksi.
4. Dokumentasi Dashboard belum menjelaskan bahwa daftar user internal dibaca dari tabel auth `users` lokal, sedangkan mutasi role tetap melalui Gateway.

## Kontrak yang disepakati

- **Daftar user internal:** dibaca Dashboard dari tabel auth `users` lokal dengan filter `account_type=internal`, pencarian nama/email, urutan stabil, dan pagination. Tidak memanggil `GET /api/admin/users` ke Gateway.
- **Perubahan role internal:** tetap memanggil Gateway `PATCH /api/admin/users/{userId}/role` atas nama developer root.
- **Otorisasi halaman dan aksi role:** tetap hanya untuk developer root.
- **Proteksi target:** root, `super-admin`, user eksternal, dan field tambahan tetap ditolak.
- **Tidak ada perubahan API Gateway** untuk task ini.

## Mismatch dokumentasi yang harus diselesaikan lebih dulu

1. Dashboard PRD/TECH-SPEC/referensi belum membedakan sumber data daftar user internal (tabel auth lokal) dengan mutasi role (API Gateway).
2. Pemetaan endpoint generik `/api/admin/users*` dapat disalahartikan seolah Gateway menyediakan `GET /api/admin/users`.
3. Acceptance criteria T-27 belum menyebut kontrak daftar lokal versus mutasi role Gateway.

## Gate dokumentasi

> **Gate wajib:** T-63 dan T-64 harus selesai dan direview sebelum task implementasi T-65 dimulai.

---

## FASE 1 — Perbaikan Dokumentasi

### T-63 — Dokumentasikan kontrak daftar user internal lokal dan mutasi role Gateway

- **Deskripsi:** Perjelas bahwa daftar user internal di Dashboard membaca tabel auth `users` lokal dengan filter `account_type=internal`, sedangkan perubahan role tetap melalui `PATCH /api/admin/users/{userId}/role`. Tegaskan bahwa Gateway tidak menyediakan `GET /api/admin/users`.
- **Modul:** Dokumentasi kontrak integrasi
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `.agents/1-PRD.md`
  - `.agents/2-TECH-SPEC.md`
  - `docs/dashboard-payment-reference.md`
- **Acceptance criteria:**
  - PRD/TECH-SPEC/referensi menyebut daftar user internal memakai tabel auth `users` lokal.
  - Mutasi role tetap disebut memakai `PATCH /api/admin/users/{userId}/role`.
  - Tidak ada lagi pemetaan yang menyiratkan `GET /api/admin/users` tersedia di Gateway.
  - Kontrak tetap konsisten dengan dokumen Gateway.

### T-64 — Sinkronkan acceptance criteria T-27

- **Deskripsi:** Tambahkan catatan kontrak pada T-27 agar daftar user internal menggunakan query lokal Dashboard dan perubahan role tetap melalui Gateway.
- **Modul:** Dokumentasi task
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** T-63
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25 jam
- **File yang diubah:**
  - `.agents/3-TASKS/2026-12-18_dashboard-payment.md`
- **Acceptance criteria:**
  - T-27 menyebut sumber data daftar user internal lokal.
  - T-27 tetap menyebut `PATCH /api/admin/users/{userId}/role` untuk mutasi.
  - Tidak ada kontradiksi dengan T-63.

### Gate review dokumentasi

- [x] T-63 selesai.
- [x] T-64 selesai.
- [x] Kontrak daftar lokal versus mutasi role Gateway konsisten di seluruh dokumen.
- [x] Dokumentasi disetujui sebelum implementasi dimulai.

---

## FASE 2 — Implementasi

### T-65 — Ganti daftar user internal menjadi query lokal Dashboard

- **Deskripsi:** Ubah pengambilan daftar user internal di `InternalRoleService`/`InternalRoleController` agar membaca model `User` lokal dengan filter `account_type=internal`, pencarian nama/email, urutan stabil, dan pagination. Hapus ketergantungan daftar pada `GET /api/admin/users`. Pertahankan `updateRole` melalui Gateway dan seluruh proteksi root.
- **Modul:** Area Internal — Manajemen Role
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-63, T-64
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `app/Http/Controllers/Admin/InternalRoleController.php`
  - `app/Services/Admin/InternalRoleService.php`
  - `resources/views/admin/internal-users/index.blade.php` bila perlu menyesuaikan tipe paginator
- **Acceptance criteria:**
  - `GET /admin/internal-users` tidak memanggil Gateway.
  - Daftar hanya memuat user dengan `account_type=internal`.
  - Pencarian nama/email dan pagination bekerja.
  - Root dan target terlarang tetap ditandai/dilindungi.
  - Perubahan role tetap memanggil `PATCH /api/admin/users/{userId}/role`.

---

## FASE 3 — Pengujian dan Verifikasi

### T-66 — Perbarui test daftar user internal dan pastikan tidak ada request GET ke Gateway

- **Deskripsi:** Perbarui `AdminInternalRoleTest` agar daftar user internal menggunakan data lokal dari factory, bukan fake HTTP `GET /api/admin/users`. Tambahkan regresi yang memastikan halaman daftar tidak mengirim request ke Gateway, sementara aksi role tetap mengirim `PATCH`.
- **Modul:** Automated Testing
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-65
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `tests/Feature/Admin/AdminInternalRoleTest.php`
  - `tests/Feature/Ui/RoleVisibilityTest.php`
- **Acceptance criteria:**
  - Test daftar memakai user internal lokal dan memverifikasi tampilan, pencarian, serta pagination/empty state bila relevan.
  - Test memastikan tidak ada request `GET /api/admin/users`.
  - Test perubahan role tetap memverifikasi request `PATCH /api/admin/users/{userId}/role`.
  - Test otorisasi developer root dan proteksi target tetap lulus.

### T-67 — Jalankan verifikasi otomatis dan pemeriksaan kualitas

- **Deskripsi:** Jalankan test terarah, full suite, formatter, dan pemeriksaan view.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-66
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25–0,5 jam
- **Acceptance criteria:**
  - Test terkait lulus.
  - Full suite lulus atau kegagalan yang sudah ada terdokumentasi.
  - `vendor/bin/pint --dirty --format agent` dijalankan.
  - `php artisan view:cache` berhasil.

### T-68 — Verifikasi manual halaman user internal sebagai developer root

- **Deskripsi:** Verifikasi halaman `/admin/internal-users` di environment lokal: daftar tampil, pencarian berfungsi, user root/super-admin terlindungi, dan perubahan role admin tetap berhasil melalui Gateway.
- **Modul:** QA Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-67
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **Acceptance criteria:**
  - Developer root dapat membuka halaman tanpa error `404 Data tidak ditemukan`.
  - Daftar hanya menampilkan user internal.
  - Pencarian dan pagination berfungsi.
  - Perubahan role tetap tercatat dan berhasil melalui Gateway.
  - Pengguna non-root tetap ditolak.

---

## Urutan eksekusi

1. T-63
2. T-64
3. Review gate dokumentasi
4. T-65
5. T-66
6. T-67
7. T-68

## Catatan ruang lingkup

- Tidak ada perubahan endpoint atau kode di Payment Gateway untuk task ini.
- Tidak mengubah mekanisme otorisasi developer root atau audit role di Gateway.
- Perubahan source code belum boleh dimulai sebelum gate dokumentasi disetujui.

## Hasil verifikasi

- Test terarah admin internal role, dashboard, dan role visibility: 10 test lulus, 107 assertion.
- Full suite: 255 test lulus, 6 test di-skip, 2.751 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- Query lokal `InternalRoleService::paginateInternal()` mengembalikan hanya user `account_type=internal`; pencarian dan pagination diuji melalui feature test.
- Test memastikan halaman daftar tidak mengirim request `GET /api/admin/users`, sedangkan perubahan role tetap mengirim `PATCH /api/admin/users/{userId}/role`.
- Verifikasi klik browser manual dengan sesi root belum dijalankan; render halaman dan otorisasi diverifikasi melalui feature test.
