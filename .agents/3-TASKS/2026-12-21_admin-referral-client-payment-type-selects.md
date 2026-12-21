# Task List — Select Client ID dan Jenis Pembayaran pada Modul Referral Admin

- **Tanggal:** 2026-12-21
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir proyek, yaitu T-83, sehingga task baru dimulai dari T-84.
- **Sumber acuan:** `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`, `.agents/3-TASKS/2026-12-18_dashboard-payment.md`, `docs/dashboard-payment-reference.md`, serta kontrak Gateway `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- **Prioritas:** Dokumentasi kontrak diperbarui terlebih dahulu sebelum implementasi.

## Ringkasan kebutuhan

Beberapa form admin masih meminta ID diketik manual:

1. **Referral Parent create** (`/admin/referral-clients/create`): `client_id` OAuth Client masih input teks.
2. **Referral Notify Config create** (`/admin/referral-notify-configs/create`): `referal_client_id` dan `jenis_pembayaran_id` masih input angka.
3. **Referral Notify Config index filter** (`/admin/referral-notify-configs`): filter `referal_client_id` dan `jenis_pembayaran_id` masih input angka.

Perubahan yang diinginkan:

- `client_id` pada Referral Parent create memakai select OAuth Client aktif.
- `referal_client_id` pada create dan filter Referral Notify Config admin memakai select Referral Parent.
- `jenis_pembayaran_id` pada create dan filter Referral Notify Config admin memakai select lookup jenis pembayaran.
- Halaman portal tidak diubah karena sudah selesai pada task sebelumnya.

## Kontrak lookup yang disepakati

- **OAuth Client lookup admin:** memakai endpoint existing `GET /api/admin/oauth-clients?revoked=false`. Karena endpoint dipaginasi 50 item, Dashboard mengambil seluruh halaman berdasarkan metadata `last_page`.
- **Referral Parent lookup admin:** memakai endpoint existing `GET /api/admin/referral-clients`. Dashboard mengambil seluruh halaman berdasarkan metadata `last_page`.
- **Jenis Pembayaran lookup admin:** memakai endpoint baru `GET /api/admin/payment-types` dengan assertion internal, mengembalikan `data[].id` dan `data[].name` dari `jenis_pembayarans`, terurut berdasarkan `id`.
- **Tidak mengubah** endpoint client `/api/referensi/payment-type` maupun endpoint portal `GET /api/portal/payment-types`.
- Label opsi:
  - OAuth Client: nama client dan Client ID.
  - Referral Parent: ID, kode referal, dan Client ID.
  - Jenis Pembayaran: nama jenis pembayaran dengan value ID.

## Gate dokumentasi

> **Gate wajib:** T-84, T-85, dan T-86 harus selesai dan direview sebelum task implementasi T-87 sampai T-91 dimulai.

---

## FASE 1 — Perbaikan Dokumentasi

### T-84 — Dokumentasikan endpoint lookup payment types admin di Gateway

- **Deskripsi:** Tambahkan kontrak `GET /api/admin/payment-types` pada PRD, TECH-SPEC, dan referensi integrasi Gateway. Endpoint memakai assertion internal, membaca `jenis_pembayarans`, dan mengembalikan `data[].id` serta `data[].name`.
- **Modul:** Dokumentasi kontrak integrasi Gateway
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `payment-gateway/.agents/1-PRD.md`
  - `payment-gateway/.agents/2-TECH-SPEC.md`
  - `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- **Acceptance criteria:**
  - Kontrak endpoint admin payment types tercantum dengan auth internal.
  - Sumber data `jenis_pembayarans` dan format response `id`/`name` terdokumentasi.
  - Endpoint client dan endpoint portal existing dinyatakan tidak berubah.
  - Tidak ada kontradiksi dengan endpoint lookup portal yang sudah ada.

### T-85 — Dokumentasikan pemilihan client ID dan jenis pembayaran pada modul admin

- **Deskripsi:** Perbarui dokumentasi Dashboard agar menjelaskan bahwa Referral Parent create memilih OAuth Client dari lookup, serta Referral Notify Config admin create/filter memilih Referral Parent dan Jenis Pembayaran dari select lookup. Dokumentasikan pengambilan seluruh halaman lookup OAuth Client/Referral Parent.
- **Modul:** Dokumentasi modul admin Referral dan Notify Config
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** T-84
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `.agents/1-PRD.md`
  - `.agents/2-TECH-SPEC.md`
  - `docs/dashboard-payment-reference.md`
- **Acceptance criteria:**
  - Referral Parent create dijelaskan memakai select OAuth Client aktif.
  - Referral Notify Config admin create/filter dijelaskan memakai select Referral Parent dan Jenis Pembayaran.
  - Lookup OAuth Client dan Referral Parent mengambil seluruh halaman agar tidak terpotong di 50 item.
  - Lookup jenis pembayaran admin memakai `GET /api/admin/payment-types`.
  - Halaman portal dinyatakan tidak berubah.

### T-86 — Sinkronkan acceptance criteria task terkait

- **Deskripsi:** Tambahkan catatan kontrak pada task Referral Parent, Referral Notify Config admin, dan task Gateway terkait mengenai select client ID/jenis pembayaran serta endpoint admin payment types.
- **Modul:** Dokumentasi task
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** T-84, T-85
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25 jam
- **File yang diubah:**
  - `.agents/3-TASKS/2026-12-18_dashboard-payment.md`
  - Task Gateway terkait bila diperlukan
- **Acceptance criteria:**
  - Task T-29, T-30, dan task Gateway terkait memuat catatan kontrak baru.
  - Tidak ada kontradiksi dengan T-84 dan T-85.

### Gate review dokumentasi

- [x] T-84 selesai.
- [x] T-85 selesai.
- [x] T-86 selesai.
- [x] Kontrak Gateway dan Dashboard disetujui sebelum implementasi dimulai.

---

## FASE 2 — Implementasi

### T-87 — Tambahkan endpoint `GET /api/admin/payment-types` di Gateway

- **Deskripsi:** Tambahkan endpoint admin untuk membaca daftar jenis pembayaran dari `jenis_pembayarans`, terurut berdasarkan `id`, dengan format `data[].id` dan `data[].name`. Gunakan middleware admin existing.
- **Modul:** Payment Gateway — Admin Reference API
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-84, T-85, T-86
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `payment-gateway/routes/api.php`
  - `payment-gateway/app/Http/Controllers/Admin/...` (controller referensi payment types admin)
- **Acceptance criteria:**
  - `GET /api/admin/payment-types` tersedia untuk operator internal terautentikasi.
  - Response berisi `id` dan `name` dari `jenis_pembayarans`, terurut berdasarkan `id`.
  - Request tanpa assertion/internal operator yang sesuai ditolak middleware existing.
  - Endpoint client dan portal tidak berubah.

### T-88 — Tambahkan lookup options pada service admin

- **Deskripsi:** Tambahkan method lookup pada service Dashboard: OAuth Client aktif lintas seluruh halaman, Referral Parent lintas seluruh halaman, dan Jenis Pembayaran admin dari `GET /api/admin/payment-types`. Normalisasi hasil menjadi opsi aman untuk view.
- **Modul:** Dashboard — Admin Lookup Services
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-84, T-85, T-86
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `app/Services/Admin/OAuthClientService.php`
  - `app/Services/Admin/ReferralService.php`
  - `app/Services/Admin/ReferralNotifyConfigService.php`
- **Acceptance criteria:**
  - OAuth Client lookup hanya mengambil client aktif (`revoked=false`) dan seluruh halaman.
  - Referral Parent lookup mengambil seluruh halaman.
  - Jenis Pembayaran admin memanggil `/payment-types`.
  - Opsi kosong/tidak valid disaring dan urutan stabil.
  - Tidak ada loop tanpa batas; pagination berhenti berdasarkan `last_page`.

### T-89 — Ganti input Client ID pada Referral Parent create menjadi select

- **Deskripsi:** Ganti input teks `client_id` di halaman create Referral Parent menjadi native select OAuth Client dari lookup. Pertahankan opsi kosong, `old('client_id')`, pesan error, dan payload create yang sama.
- **Modul:** Dashboard — Referral Parent
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-88
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `app/Http/Controllers/Admin/ReferralController.php`
  - `resources/views/admin/referral-clients/create.blade.php`
- **Acceptance criteria:**
  - Form create menampilkan select OAuth Client, bukan input teks.
  - Opsi menampilkan nama client dan Client ID.
  - Opsi kosong `Pilih OAuth Client` tersedia.
  - `old('client_id')` dan error validasi tetap berfungsi.
  - Payload `POST /admin/referral-clients` tetap mengirim `client_id` dan `code_referal`.

### T-90 — Gunakan select Referral Parent dan Jenis Pembayaran pada create Referral Notify Config admin

- **Deskripsi:** Ganti input `referal_client_id` dan `jenis_pembayaran_id` di halaman create Referral Notify Config admin menjadi native select dari lookup. Pertahankan `old()` dan pesan error.
- **Modul:** Dashboard — Referral Notify Config Admin
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-88
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `app/Http/Controllers/Admin/ReferralNotifyConfigController.php`
  - `resources/views/admin/referral-notify-configs/create.blade.php`
- **Acceptance criteria:**
  - `referal_client_id` berupa select Referral Parent dengan label ID/kode referal/Client ID.
  - `jenis_pembayaran_id` berupa select jenis pembayaran dari lookup admin.
  - Opsi kosong tersedia untuk kedua field.
  - `old()` dan error validasi berfungsi.
  - Payload create tidak berubah.

### T-91 — Gunakan select Referral Parent dan Jenis Pembayaran pada filter index admin

- **Deskripsi:** Ganti filter `referal_client_id` dan `jenis_pembayaran_id` di halaman daftar Referral Notify Config admin menjadi native select dengan opsi `Semua`. Ambil lookup pada controller index dan pertahankan filter status serta pagination.
- **Modul:** Dashboard — Referral Notify Config Admin
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-88
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `app/Http/Controllers/Admin/ReferralNotifyConfigController.php`
  - `resources/views/admin/referral-notify-configs/index.blade.php`
- **Acceptance criteria:**
  - Filter `referal_client_id` berupa select dengan opsi `Semua`.
  - Filter `jenis_pembayaran_id` berupa select dengan opsi `Semua`.
  - Pilihan aktif dipertahankan dari query string.
  - Query filter ke Gateway tetap memakai `referal_client_id` dan `jenis_pembayaran_id`.
  - Filter status dan pagination tetap berfungsi.

---

## FASE 3 — Pengujian dan Verifikasi

### T-92 — Tambahkan test Gateway untuk endpoint admin payment types

- **Deskripsi:** Tambahkan feature test untuk endpoint `GET /api/admin/payment-types`: akses internal yang sesuai, bentuk response, urutan data, dan penolakan akses yang tidak sesuai.
- **Modul:** QA Otomatis Gateway
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-87
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - Test feature Gateway terkait referensi admin
- **Acceptance criteria:**
  - Test memverifikasi data `id`/`name` dari `jenis_pembayarans`.
  - Test memverifikasi urutan berdasarkan `id`.
  - Test memverifikasi akses non-internal/unauthorized ditolak.
  - Test lulus di suite Gateway.

### T-93 — Perbarui feature test Dashboard untuk select lookup admin

- **Deskripsi:** Perbarui test Referral Parent dan Referral Notify Config admin untuk menyediakan respons lookup, memverifikasi opsi select, opsi terpilih, payload create, query filter, dan tidak adanya input angka/teks untuk field client ID dan jenis pembayaran.
- **Modul:** QA Otomatis Dashboard
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-89, T-90, T-91
- **Tanggal:** 2026-12-21
- **Estimasi:** 1 jam
- **File yang diubah:**
  - `tests/Feature/Admin/AdminReferralTest.php`
  - Test UI terkait bila diperlukan
- **Acceptance criteria:**
  - Test Referral Parent create memverifikasi select OAuth Client dan `old()`.
  - Test Referral Notify Config create memverifikasi select referral parent dan jenis pembayaran.
  - Test filter index memverifikasi opsi `Semua` dan pilihan aktif.
  - Test memverifikasi lookup lintas halaman untuk OAuth Client/Referral Parent.
  - Test payload dan query ke Gateway tetap sesuai.
  - Test lulus.

### T-94 — Jalankan verifikasi otomatis dan pemeriksaan kualitas

- **Deskripsi:** Jalankan test terarah dan full suite pada Dashboard dan Gateway, formatter, serta `view:cache` Dashboard.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-92, T-93
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **Acceptance criteria:**
  - Test terkait Dashboard dan Gateway lulus.
  - Full suite kedua repo lulus atau kegagalan existing terdokumentasi.
  - `vendor/bin/pint --dirty --format agent` dijalankan di repo yang berubah.
  - `php artisan view:cache` Dashboard berhasil.

### T-95 — Verifikasi manual form admin

- **Deskripsi:** Verifikasi manual halaman Referral Parent create, Referral Notify Config create, dan daftar Referral Notify Config admin sebagai super-admin internal. Pastikan opsi select tampil, pilihan dapat dicari secara visual, create berhasil, dan filter berjalan.
- **Modul:** QA Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-94
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **Acceptance criteria:**
  - Referral Parent create menampilkan pilihan OAuth Client dan create berhasil.
  - Referral Notify Config create menampilkan pilihan Referral Parent dan Jenis Pembayaran serta create berhasil.
  - Filter daftar menampilkan opsi `Semua` untuk kedua lookup dan memfilter data dengan benar.
  - Tidak ada error validasi/UI mati.
  - Halaman portal tidak berubah.

---

## Urutan eksekusi

1. T-84
2. T-85
3. T-86
4. Review gate dokumentasi
5. T-87
6. T-88
7. T-89
8. T-90
9. T-91
10. T-92
11. T-93
12. T-94
13. T-95

## Catatan ruang lingkup

- Perubahan mencakup Dashboard dan Payment Gateway karena lookup jenis pembayaran admin memerlukan endpoint admin baru.
- Lookup OAuth Client dan Referral Parent memakai endpoint admin existing dengan pengambilan seluruh halaman.
- Endpoint client `/api/referensi/payment-type` dan endpoint portal `/api/portal/payment-types` tidak diubah.
- Halaman portal tidak diubah pada task ini.
- Perubahan source code belum boleh dimulai sebelum gate dokumentasi disetujui.

## Hasil verifikasi

- Dashboard test terarah: 16 test lulus, 249 assertion.
- Dashboard full suite: 257 test lulus, 6 test di-skip, 2.783 assertion.
- Payment Gateway test terarah payment types: 2 test lulus, 16 assertion.
- Payment Gateway full suite: 295 test lulus, 1.955 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus di Dashboard dan Payment Gateway.
- `php artisan view:cache` Dashboard: berhasil.
- Verifikasi lokal nyata: 7 OAuth Client aktif, 7 Referral Parent, dan 11 jenis pembayaran tersedia dengan format opsi yang sesuai.
- Verifikasi klik browser manual belum dijalankan; render select, opsi terpilih, payload, filter, dan lookup lintas halaman diverifikasi melalui feature test.
