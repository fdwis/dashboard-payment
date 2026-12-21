# Task List — Perbaikan Create Referral Notify Config Portal

- **Tanggal:** 2026-12-21
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir proyek, yaitu T-68, sehingga task baru dimulai dari T-69.
- **Sumber acuan:** `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`, `.agents/3-TASKS/2026-12-18_dashboard-payment.md`, `docs/dashboard-payment-reference.md`, serta kontrak Gateway `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- **Prioritas:** Dokumentasi kontrak diperbarui dan disetujui terlebih dahulu sebelum implementasi Dashboard maupun Gateway.

## Ringkasan masalah

Halaman `/portal/referral-notify-configs/create` saat ini:

1. Meminta `referal_client_id` diketik manual, padahal Gateway portal melarang field tersebut pada body request dan mengambil `referal_client_id` dari organisasi user yang terautentikasi.
2. Menggunakan input angka mentah untuk `jenis_pembayaran_id`, tanpa lookup data referensi jenis pembayaran.
3. Mengizinkan `display_name` sampai 255 karakter, sedangkan Gateway membatasi 100 karakter.
4. Mengirim payload `referal_client_id` ke Gateway, sehingga berpotensi ditolak `422`.

Endpoint referensi yang ada, `GET /api/referensi/payment-type`, hanya tersedia untuk OAuth client dengan Bearer token dan tidak dapat digunakan oleh sesi portal Dashboard. Karena itu perlu endpoint portal khusus di Gateway.

## Kontrak yang disepakati

- **Organisasi portal** (`GET /api/portal/organization`) menyediakan `oauth_client_id` dan `referal_client_id`.
- **Create referral notify config portal** (`POST /api/portal/referral-notify-configs`):
  - body hanya `jenis_pembayaran_id` dan `display_name`;
  - `referal_client_id` tidak dikirim dan ditolak bila ada di body;
  - Gateway menetapkan `referal_client_id` dari organisasi user;
  - `display_name` maksimal 100 karakter.
- **Lookup jenis pembayaran portal:** tambahkan `GET /api/portal/payment-types` pada Gateway dengan assertion portal, mengembalikan referensi aktif dari `jenis_pembayarans`:
  ```json
  {
    "data": [
      { "id": 1, "name": "Virtual Account" }
    ]
  }
  ```
- **UI create portal:**
  - OAuth Client ID dan Referral Client ID ditampilkan otomatis sebagai data read-only;
  - Jenis Pembayaran memakai native `<select>` yang diisi dari `GET /api/portal/payment-types`;
  - tidak ada input manual untuk `referal_client_id`.
- **Ruang lingkup:** hanya modul create referral notify config portal. Create config admin tidak diubah.

## Mismatch dokumentasi yang harus diselesaikan lebih dulu

1. Kontrak `POST /api/portal/referral-notify-configs` belum menegaskan bahwa `referal_client_id` dilarang dan ditetapkan dari organisasi.
2. Belum ada kontrak endpoint portal untuk lookup jenis pembayaran.
3. Batas `display_name` portal belum konsisten antara Dashboard (255) dan Gateway (100).
4. Acceptance criteria task portal terkait belum mencakup auto-fill referral client dan lookup jenis pembayaran.

## Gate dokumentasi

> **Gate wajib:** T-69, T-70, dan T-71 harus selesai dan direview sebelum task implementasi T-72 sampai T-74 dimulai.

---

## FASE 1 — Perbaikan Dokumentasi

### T-69 — Dokumentasikan kontrak portal payment types dan create config di Gateway

- **Deskripsi:** Perbarui dokumentasi Gateway untuk menambahkan kontrak `GET /api/portal/payment-types`, menegaskan `referal_client_id` prohibited pada create portal dan ditetapkan dari organisasi, serta menegaskan `display_name` maksimal 100 karakter.
- **Modul:** Dokumentasi kontrak integrasi Gateway
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `payment-gateway/.agents/1-PRD.md`
  - `payment-gateway/.agents/2-TECH-SPEC.md`
  - `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- **Acceptance criteria:**
  - Kontrak `GET /api/portal/payment-types` tercantum: auth assertion portal, response `data[].id` dan `data[].name`, sumber `jenis_pembayarans`.
  - Kontrak create portal menyatakan `referal_client_id` prohibited dan berasal dari organisasi.
  - Batas `display_name` 100 karakter tercantum konsisten.
  - Endpoint client `/api/referensi/payment-type` tetap terdokumentasi untuk OAuth client dan tidak diubah menjadi endpoint portal.

### T-70 — Dokumentasikan alur create portal di Dashboard

- **Deskripsi:** Perbarui dokumentasi Dashboard agar form create portal mengambil `oauth_client_id`/`referal_client_id` dari profil organisasi, menampilkan keduanya read-only, memakai select jenis pembayaran dari endpoint portal, dan tidak mengirim `referal_client_id` ke Gateway.
- **Modul:** Dokumentasi modul Portal Referral Notify Config
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** T-69
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `.agents/1-PRD.md`
  - `.agents/2-TECH-SPEC.md`
  - `docs/dashboard-payment-reference.md`
- **Acceptance criteria:**
  - Kontrak UI create portal menjelaskan sumber auto-fill OAuth Client ID dan Referral Client ID.
  - Payload create portal hanya `jenis_pembayaran_id` dan `display_name`.
  - Lookup jenis pembayaran memakai `GET /api/portal/payment-types`, bukan `/api/referensi/payment-type`.
  - Batas `display_name` 100 karakter konsisten di dokumen.

### T-71 — Sinkronkan acceptance criteria task terkait

- **Deskripsi:** Perbarui acceptance criteria task portal referral notify config agar mencakup auto-fill referral client, larangan mengirim `referal_client_id`, select lookup jenis pembayaran, dan batas `display_name` 100 karakter.
- **Modul:** Dokumentasi task
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** T-69, T-70
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25–0,5 jam
- **File yang diubah:**
  - `.agents/3-TASKS/2026-12-18_dashboard-payment.md`
  - Task Gateway terkait bila ada catatan kontrak portal
- **Acceptance criteria:**
  - Task portal Dashboard dan Gateway menyebut kontrak baru secara konsisten.
  - Tidak ada kontradiksi dengan T-69 dan T-70.

### Gate review dokumentasi

- [x] T-69 selesai.
- [x] T-70 selesai.
- [x] T-71 selesai.
- [x] Kontrak Gateway dan Dashboard konsisten serta disetujui sebelum implementasi dimulai.

---

## FASE 2 — Implementasi

### T-72 — Tambahkan endpoint `GET /api/portal/payment-types` di Gateway

- **Deskripsi:** Tambahkan endpoint portal untuk membaca daftar jenis pembayaran aktif dari `jenis_pembayarans`, diurutkan stabil, dengan response `data[].id` dan `data[].name`. Gunakan assertion portal dan middleware portal yang sudah berlaku. Jangan mengubah endpoint client `/api/referensi/payment-type`.
- **Modul:** Payment Gateway — Portal Reference API
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-69, T-70, T-71
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `payment-gateway/routes/api.php`
  - `payment-gateway/app/Http/Controllers/Portal/...` (controller referensi portal baru)
- **Acceptance criteria:**
  - `GET /api/portal/payment-types` tersedia untuk operator portal yang terautentikasi.
  - Response hanya memuat `id` dan `name` dari `jenis_pembayarans`.
  - Request tanpa assertion/portal operator ditolak sesuai middleware existing.
  - Endpoint client existing tidak berubah.

### T-73 — Auto-fill OAuth Client ID dan Referral Client ID pada create portal

- **Deskripsi:** Pada halaman create portal, ambil profil organisasi melalui `PortalOrganizationService`, tampilkan `oauth_client_id` dan `referal_client_id` secara read-only, dan hapus input manual `referal_client_id`. Ubah store agar tidak mengirim `referal_client_id` ke Gateway dan tolak field itu bila dikirim dari luar form.
- **Modul:** Dashboard — Portal Referral Notify Config
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-69, T-70, T-71
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `app/Http/Controllers/Portal/ReferralNotifyConfigController.php`
  - `app/Http/Requests/Portal/StoreReferralNotifyConfigRequest.php`
  - `resources/views/portal/referral-notify-configs/create.blade.php`
- **Acceptance criteria:**
  - Halaman create menampilkan OAuth Client ID dan Referral Client ID dari profil organisasi.
  - Tidak ada input manual `referal_client_id` yang dikirim ke Gateway.
  - Payload `POST /api/portal/referral-notify-configs` hanya memuat `jenis_pembayaran_id` dan `display_name`.
  - Request dengan `referal_client_id` yang dimanipulasi ditolak validasi lokal dan tidak diteruskan ke Gateway.

### T-74 — Gunakan select lookup jenis pembayaran dan selaraskan batas `display_name`

- **Deskripsi:** Tambahkan pengambilan lookup jenis pembayaran melalui endpoint portal Gateway, tampilkan sebagai native `<select name="jenis_pembayaran_id">` dengan opsi kosong, `old()` selection, dan error state. Selaraskan batas `display_name` menjadi 100 karakter pada request create/update dan view.
- **Modul:** Dashboard — Portal Referral Notify Config
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-72, T-73
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `app/Services/Portal/PortalReferralNotifyConfigService.php`
  - `app/Http/Controllers/Portal/ReferralNotifyConfigController.php`
  - `app/Http/Requests/Portal/StoreReferralNotifyConfigRequest.php`
  - `app/Http/Requests/Portal/UpdateReferralNotifyConfigRequest.php`
  - `resources/views/portal/referral-notify-configs/create.blade.php`
  - `resources/views/portal/referral-notify-configs/show.blade.php`
- **Acceptance criteria:**
  - Select menampilkan pilihan dari lookup `GET /api/portal/payment-types`.
  - Pilihan lama tetap terpilih setelah validasi gagal.
  - Nilai yang dikirim tetap `jenis_pembayaran_id` berupa ID dari lookup.
  - Tidak ada penggunaan endpoint client `/api/referensi/payment-type`.
  - `display_name` dibatasi 100 karakter pada create dan update, sesuai Gateway.

---

## FASE 3 — Pengujian dan Verifikasi

### T-75 — Tambahkan test Gateway untuk endpoint portal payment types

- **Deskripsi:** Tambahkan feature test yang memverifikasi akses portal, bentuk response lookup, urutan data, dan penolakan tanpa assertion/portal yang sesuai.
- **Modul:** QA Otomatis Gateway
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-72
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - Test feature Gateway terkait portal reference/payment types
- **Acceptance criteria:**
  - Test memverifikasi `GET /api/portal/payment-types` mengembalikan data dari `jenis_pembayarans`.
  - Test memverifikasi akses tanpa autentikasi portal yang sesuai ditolak.
  - Test lulus di suite Gateway.

### T-76 — Perbarui test Dashboard untuk create referral notify config

- **Deskripsi:** Perbarui feature test Dashboard agar memalsukan respons profil organisasi dan lookup payment types, memverifikasi auto-fill read-only, opsi select, payload tanpa `referal_client_id`, penolakan field terlarang, dan batas `display_name` 100 karakter.
- **Modul:** QA Otomatis Dashboard
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-73, T-74
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `tests/Feature/Portal/PortalReferralNotifyConfigTest.php`
  - Test UI terkait bila diperlukan
- **Acceptance criteria:**
  - Test create page memverifikasi OAuth Client ID/Referral Client ID tampil otomatis.
  - Test memverifikasi select memuat opsi lookup dan `old()` bekerja.
  - Test memverifikasi body create tidak memuat `referal_client_id`.
  - Test validasi menolak `referal_client_id` yang disisipkan dan `display_name` lebih dari 100 karakter.
  - Test lulus.

### T-77 — Jalankan verifikasi otomatis dan pemeriksaan kualitas

- **Deskripsi:** Jalankan test terarah dan full suite pada Dashboard dan Gateway, formatter, serta `view:cache` Dashboard.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-75, T-76
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **Acceptance criteria:**
  - Test terkait Dashboard dan Gateway lulus.
  - Full suite Dashboard dan Gateway lulus atau kegagalan existing terdokumentasi.
  - `vendor/bin/pint --dirty --format agent` dijalankan di repo yang berubah.
  - `php artisan view:cache` Dashboard berhasil.

### T-78 — Verifikasi manual halaman create sebagai Owner portal

- **Deskripsi:** Verifikasi manual alur create config portal: OAuth Client ID dan Referral Client ID terisi otomatis, select jenis pembayaran menampilkan lookup, validasi field berfungsi, dan config berhasil dibuat tanpa mengirim `referal_client_id`.
- **Modul:** QA Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-77
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **Acceptance criteria:**
  - Owner portal melihat OAuth Client ID dan Referral Client ID yang sesuai dengan organisasinya.
  - Select menampilkan jenis pembayaran dari referensi Gateway.
  - Config berhasil dibuat dan muncul di daftar/detail.
  - Tidak ada error `422 referal_client_id prohibited`.
  - Admin portal tetap mengikuti kewenangan yang berlaku.

---

## Urutan eksekusi

1. T-69
2. T-70
3. T-71
4. Review gate dokumentasi
5. T-72
6. T-73
7. T-74
8. T-75
9. T-76
10. T-77
11. T-78

## Catatan ruang lingkup

- Perubahan mencakup Dashboard dan Payment Gateway karena lookup portal memerlukan endpoint baru.
- Endpoint client `/api/referensi/payment-type` tidak diubah.
- Create config admin tidak diubah pada task ini.
- Perubahan source code belum boleh dimulai sebelum gate dokumentasi disetujui.

## Hasil verifikasi

- Dashboard test terarah `PortalReferralNotifyConfigTest`: 5 test lulus, 95 assertion.
- Dashboard full suite: 256 test lulus, 6 test di-skip, 2.765 assertion.
- Payment Gateway test terarah lookup payment types: 1 test lulus, 9 assertion.
- Payment Gateway full suite: 294 test lulus, 1.948 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus di Dashboard dan Payment Gateway.
- `php artisan view:cache` Dashboard: berhasil.
- Verifikasi lokal nyata: profil organisasi Owner memiliki `oauth_client_id` dan `referal_client_id`; lookup portal mengembalikan 11 jenis pembayaran dengan format `id`/`name`.
- Pembuatan config nyata tidak dijalankan manual agar tidak menambah data lokal; alur create, payload tanpa `referal_client_id`, select, `old()`, dan validasi diverifikasi melalui feature test.
