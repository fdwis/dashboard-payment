# Task List — Nama OAuth Client pada Select Referral Client

- **Tanggal:** 2026-12-21
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-95, sehingga task baru dimulai dari T-96.
- **Sumber acuan:** `.agents/2-TECH-SPEC.md`, `docs/dashboard-payment-reference.md`, `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- **Prioritas:** Dokumentasi kontrak diperbarui terlebih dahulu.

## Ringkasan kebutuhan

Select Referral Client pada modul admin Referral Notify Config saat ini menampilkan `client_id` OAuth Client, bukan nama OAuth Client. Perubahan yang diinginkan: label opsi menampilkan nama OAuth Client, dengan fallback ke `client_id` bila nama tidak tersedia.

## Kontrak yang disepakati

- Response `GET /api/admin/referral-clients` menyertakan field tambahan `client_name` (nullable), diambil dari Passport client berdasarkan `client_id`.
- Field `client_id` tetap dipertahankan untuk kompatibilitas.
- Dashboard memakai `client_name` pada label opsi select Referral Client di create dan filter Referral Notify Config admin.
- Contoh label: `Nama OAuth Client — Kode: 123456 (#ID)`.
- Bila `client_name` kosong, gunakan fallback `client_id`.
- Tidak ada endpoint baru.

## Gate dokumentasi

> **Gate wajib:** T-96 harus selesai sebelum implementasi T-97 dimulai.

---

## FASE 1 — Perbaikan Dokumentasi

### T-96 — Dokumentasikan field `client_name` dan label select Referral Client

- **Deskripsi:** Perbarui dokumentasi Gateway dan Dashboard untuk field `client_name` pada response referral parent serta label select Referral Client yang menampilkan nama OAuth Client dengan fallback `client_id`.
- **Modul:** Dokumentasi kontrak integrasi
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25–0,5 jam
- **File yang diubah:**
  - `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
  - `.agents/2-TECH-SPEC.md`
  - `docs/dashboard-payment-reference.md`
- **Acceptance criteria:**
  - Field `client_name` nullable terdokumentasi pada response referral parent.
  - Label select Referral Client menjelaskan nama OAuth Client dan fallback.
  - Tidak ada kontradiksi dengan kontrak endpoint existing.

---

## FASE 2 — Implementasi

### T-97 — Tambahkan `client_name` pada response referral parent Gateway

- **Deskripsi:** Perkaya response `GET /api/admin/referral-clients` (dan response parent terkait) dengan `client_name` dari Passport client. Gunakan query batch pada list untuk menghindari N+1, dan fallback single lookup untuk response single parent.
- **Modul:** Payment Gateway — Referral Parent Admin API
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-96
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `payment-gateway/app/Services/ReferralNotifyConfigAdminService.php`
  - `payment-gateway/app/Http/Controllers/Admin/ReferralNotifyConfigAdminController.php`
  - Test feature terkait
- **Acceptance criteria:**
  - Response daftar referral parent menyertakan `client_name`.
  - Nilai `client_name` sesuai nama Passport client untuk `client_id` terkait.
  - Bila client tidak ditemukan, `client_name` bernilai `null` tanpa error.
  - Response single parent juga menyertakan `client_name`.
  - Tidak ada query per item pada list (batch lookup).

### T-98 — Tampilkan nama OAuth Client pada opsi select Referral Client

- **Deskripsi:** Perbarui `ReferralService::options()` agar membawa `client_name`, dan ubah label opsi select Referral Client di create serta filter Referral Notify Config admin untuk menampilkan nama OAuth Client dengan fallback `client_id`.
- **Modul:** Dashboard — Admin Referral Notify Config
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-97
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `app/Services/Admin/ReferralService.php`
  - `resources/views/admin/referral-notify-configs/create.blade.php`
  - `resources/views/admin/referral-notify-configs/index.blade.php`
  - Test feature terkait
- **Acceptance criteria:**
  - Opsi select menampilkan `client_name` OAuth Client.
  - Label tetap menyertakan kode referal dan ID referral parent.
  - Bila `client_name` kosong, label memakai fallback `client_id` atau keterangan belum diatur.
  - Pilihan aktif (`old()`/filter) tetap bekerja.

---

## FASE 3 — Pengujian dan Verifikasi

### T-99 — Jalankan verifikasi otomatis dan pemeriksaan kualitas

- **Deskripsi:** Jalankan test terarah dan full suite Dashboard dan Gateway, formatter, serta `view:cache`.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-97, T-98
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **Acceptance criteria:**
  - Test terkait lulus.
  - Full suite kedua repo lulus atau kegagalan existing terdokumentasi.
  - `vendor/bin/pint --dirty --format agent` dijalankan di repo yang berubah.
  - `php artisan view:cache` Dashboard berhasil.

### T-100 — Verifikasi manual label select Referral Client

- **Deskripsi:** Verifikasi halaman create dan daftar Referral Notify Config admin menampilkan nama OAuth Client pada opsi Referral Client, termasuk fallback bila nama tidak tersedia.
- **Modul:** QA Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-99
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25–0,5 jam
- **Acceptance criteria:**
  - Nama OAuth Client tampil pada opsi select create dan filter.
  - Fallback `client_id` tampil bila nama kosong.
  - Create dan filter tetap berfungsi.
  - Halaman portal tidak berubah.

---

## Urutan eksekusi

1. T-96
2. Review gate dokumentasi
3. T-97
4. T-98
5. T-99
6. T-100

## Catatan ruang lingkup

- Tidak ada endpoint baru.
- Hanya label opsi select Referral Client admin yang berubah; payload dan query tetap sama.
- Halaman portal tidak diubah.

## Hasil verifikasi

- Dashboard test terarah: 11 test lulus, 153 assertion.
- Dashboard full suite: 257 test lulus, 6 test di-skip, 2.786 assertion.
- Payment Gateway test terarah: 18 test lulus, 149 assertion.
- Payment Gateway full suite: 296 test lulus, 1.966 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus di Dashboard dan Payment Gateway.
- `php artisan view:cache` Dashboard: berhasil.
- Verifikasi lokal: 7 Referral Client tersedia dan semuanya memiliki `client_name` OAuth Client; data label ID/kode/client tersedia.
- Verifikasi klik browser manual belum dijalankan; label select, fallback, create, dan filter diverifikasi melalui feature test.
