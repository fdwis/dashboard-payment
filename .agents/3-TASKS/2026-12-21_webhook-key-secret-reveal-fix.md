# Task List — Perbaikan Secret Reveal Webhook Signing Key

- **Tanggal:** 2026-12-21
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir proyek, yaitu T-55, sehingga task baru dimulai dari T-56.
- **Sumber acuan:** `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`, `.agents/3-TASKS/2026-12-18_dashboard-payment.md`, `docs/dashboard-payment-reference.md`, serta kontrak Gateway `payment-gateway/app/Services/ReferalWebhookKeyAdminService.php` dan `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- **Prinsip urutan:** dokumentasi kontrak dan lifecycle signing key diperbaiki terlebih dahulu; implementasi dimulai setelah gate dokumentasi selesai.

## Ringkasan masalah

Pada halaman `/admin/referral-clients/109/webhook-keys`, secret signing key tidak tampil saat key diterbitkan maupun saat aktivasi/rotasi.

Dua penyebab utama:

1. **Penerbitan key:** Gateway mengembalikan secret dengan field `server_key`, tetapi controller Dashboard hanya mencari `signing_secret`, `signing_key`, `secret`, dan `plain_secret`. Secret yang dikirim Gateway tidak pernah diproses untuk ditampilkan.
2. **Aktivasi/rotasi:** Gateway hanya mengembalikan metadata saat aktivasi. Secret memang hanya dikembalikan sekali pada saat penerbitan key. UI dan controller Dashboard salah mengasumsikan aktivasi juga mengembalikan secret.

Masalah berlaku untuk area admin dan portal. Secret lama yang sudah terlanjur diterbitkan tidak dapat dipulihkan; pengguna harus menerbitkan key baru setelah perbaikan.

## Kontrak Gateway yang menjadi acuan

- **Issue key** (`POST /referral-clients/{parentId}/webhook-keys`): membuat key berstatus `pending` dan mengembalikan `{"data": {...metadata...}, "server_key": "<secret>"}`. Secret hanya dikembalikan pada respons ini.
- **List key** (`GET /referral-clients/{parentId}/webhook-keys`): hanya metadata, tanpa secret.
- **Activate key** (`POST /webhook-keys/{keyId}/activate`): mengaktifkan key `pending`; key aktif sebelumnya menjadi `retiring`; respons hanya metadata, tanpa secret.
- **Rotasi:** terbitkan key baru, simpan secret yang tampil saat penerbitan, lalu aktifkan key baru tersebut.
- **Read-back:** secret tidak boleh dapat dibaca ulang dari list/detail atau aktivasi.

## Mismatch dokumentasi yang harus diselesaikan lebih dulu

1. Dokumentasi Dashboard menyebut secret tampil sekali saat **issue/rotate**, tetapi tidak menjelaskan bahwa aktivasi tidak mengembalikan secret dan rotasi dilakukan melalui issue key baru lalu activate.
2. Nama field respons `server_key` belum tercantum dalam kontrak Dashboard.
3. Acceptance criteria T-31 dan T-40 belum membedakan secret pada issue dan metadata-only pada aktivasi.
4. Copy UI admin dan portal menyatakan aktivasi/rotasi menampilkan secret baru, sehingga bertentangan dengan kontrak Gateway.

## Gate dokumentasi

> **Gate wajib:** T-56 dan T-57 harus selesai dan direview sebelum task implementasi T-58 sampai T-59 dimulai.

---

## FASE 1 — Perbaikan Dokumentasi

### T-56 — Dokumentasikan lifecycle dan field secret signing key webhook

- **Deskripsi:** Tambahkan kontrak eksplisit untuk lifecycle signing key di TECH-SPEC dan referensi Dashboard: field `server_key` pada respons issue, respons aktivasi metadata-only, larangan read-back, serta alur rotasi (issue key baru → simpan secret → activate key baru).
- **Modul:** Dokumentasi kontrak integrasi
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `.agents/2-TECH-SPEC.md`
  - `docs/dashboard-payment-reference.md`
- **Acceptance criteria:**
  - Kontrak menyebut `POST` issue mengembalikan `server_key` satu kali.
  - Kontrak menyatakan list/detail/activate tidak mengembalikan secret.
  - Alur rotasi dijelaskan sebagai issue key baru lalu activate.
  - Ada rujukan ke kontrak Gateway sebagai sumber acuan.
  - Tidak ada istilah yang menyiratkan secret dapat dilihat ulang atau ditampilkan saat aktivasi.

### T-57 — Sinkronkan acceptance criteria task lama dan copy perilaku UI

- **Deskripsi:** Perbarui T-31 dan T-40 agar membedakan perilaku issue, aktivasi, dan rotasi. Dokumentasikan juga bahwa copy UI harus menyatakan secret hanya tampil saat penerbitan, bukan saat aktivasi.
- **Modul:** Dokumentasi task dan UX
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** T-56
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25–0,5 jam
- **File yang diubah:**
  - `.agents/3-TASKS/2026-12-18_dashboard-payment.md`
- **Acceptance criteria:**
  - T-31 dan T-40 menyebut field `server_key` pada issue.
  - T-31 dan T-40 menyatakan aktivasi tidak menampilkan secret.
  - Alur rotasi yang benar tercantum.
  - Tidak ada kontradiksi dengan `.agents/2-TECH-SPEC.md`, referensi Dashboard, dan dokumen Gateway.

### Gate review dokumentasi

- [x] T-56 selesai.
- [x] T-57 selesai.
- [x] Kontrak issue, list, activate, dan rotasi konsisten di seluruh dokumen.
- [x] Dokumentasi disetujui sebelum implementasi dimulai.

---

## FASE 2 — Implementasi

### T-58 — Tampilkan `server_key` pada respons penerbitan key

- **Deskripsi:** Ambil secret dari field `server_key` pada respons issue untuk admin dan portal, lalu tampilkan melalui `SecretReveal` yang sudah ada. Secret hanya ditampilkan sekali pada redirect setelah issue.
- **Modul:** Webhook Signing Key Admin dan Portal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-56, T-57
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `app/Http/Controllers/Admin/WebhookKeyController.php`
  - `app/Http/Controllers/Portal/WebhookKeyController.php`
  - `app/Support/GatewayPayload.php` bila diperlukan untuk ekstraksi kontrak yang konsisten
- **Acceptance criteria:**
  - Respons issue dengan `server_key` menampilkan secret pada halaman webhook keys.
  - Secret tidak tampil lagi setelah reload atau navigasi berikutnya.
  - Secret tidak dicatat ke log, audit, session jangka panjang, atau respons list.
  - Perilaku admin dan portal konsisten.

### T-59 — Perbaiki perilaku aktivasi/rotasi dan copy UI

- **Deskripsi:** Hentikan asumsi bahwa aktivasi mengembalikan secret. Aktivasi hanya menampilkan status berhasil dan tidak mencoba melakukan flash secret. Perbarui copy di halaman admin dan portal agar menjelaskan bahwa secret hanya tampil saat penerbitan, aktivasi tidak menampilkan secret, dan rotasi dilakukan dengan menerbitkan key baru lalu mengaktifkannya.
- **Modul:** Webhook Signing Key Admin dan Portal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-56, T-57
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `app/Http/Controllers/Admin/WebhookKeyController.php`
  - `app/Http/Controllers/Portal/WebhookKeyController.php`
  - `resources/views/admin/webhook-keys/index.blade.php`
  - `resources/views/portal/webhook-keys/index.blade.php`
- **Acceptance criteria:**
  - Aktivasi key tidak menampilkan atau mencoba menampilkan secret.
  - Copy konfirmasi aktivasi tidak lagi menjanjikan secret baru.
  - Halaman menjelaskan alur rotasi: terbitkan key baru → simpan secret → aktifkan key baru.
  - Tidak ada perubahan pada Gateway yang membuat secret dapat dibaca ulang.

---

## FASE 3 — Pengujian

### T-60 — Perbarui test dengan bentuk respons Gateway yang sebenarnya

- **Deskripsi:** Perbarui feature test admin dan portal agar menggunakan respons issue dengan `server_key` di level atas, serta respons aktivasi metadata-only. Tambahkan regresi yang memastikan secret tampil sekali saat issue, tidak tampil saat aktivasi, dan tidak muncul di list/reload.
- **Modul:** Automated Testing
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-58, T-59
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `tests/Feature/Admin/AdminWebhookKeyTest.php`
  - `tests/Feature/Portal/PortalWebhookKeyTest.php`
- **Acceptance criteria:**
  - Test issue memakai respons `{"data": ..., "server_key": "..."}` dan memverifikasi secret tampil sekali.
  - Test memverifikasi secret tidak tampil lagi setelah reload.
  - Test aktivasi tidak mengharapkan atau menampilkan secret.
  - Test admin dan portal lulus.
  - Test tidak lagi bergantung pada mock `signing_secret` yang tidak sesuai kontrak Gateway.

### T-61 — Jalankan verifikasi otomatis dan pemeriksaan kualitas

- **Deskripsi:** Jalankan test terarah untuk webhook key admin/portal, lalu full suite, formatter, dan pemeriksaan view.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-60
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25–0,5 jam
- **Acceptance criteria:**
  - Test terkait lulus.
  - Full suite lulus atau kegagalan yang sudah ada terdokumentasi.
  - `vendor/bin/pint --dirty --format agent` dijalankan.
  - `php artisan view:cache` berhasil.

### T-62 — Verifikasi manual alur issue, aktivasi, dan rotasi

- **Deskripsi:** Verifikasi alur di environment lokal untuk area admin dan portal: terbitkan key, salin secret yang tampil, reload halaman, aktifkan key, lalu lakukan rotasi dengan menerbitkan key baru dan mengaktifkannya. Pastikan secret tidak muncul di log/audit.
- **Modul:** QA Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-61
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **Acceptance criteria:**
  - Secret tampil setelah issue dan dapat disalin.
  - Secret tidak tampil lagi setelah reload.
  - Aktivasi berhasil tanpa menampilkan secret.
  - Rotasi berhasil melalui issue key baru lalu activate.
  - Log dan audit tidak memuat secret.
  - Untuk key lama yang secret-nya sudah hilang, alur yang benar adalah menerbitkan key baru, bukan mencoba read-back.

---

## Urutan eksekusi

1. T-56
2. T-57
3. Review gate dokumentasi
4. T-58, T-59
5. T-60
6. T-61
7. T-62

## Catatan ruang lingkup

- Perbaikan tidak mengubah Gateway agar mengembalikan secret pada aktivasi atau list.
- Perbaikan tidak menambah mekanisme read-back secret.
- Secret lama yang sudah diterbitkan tetap tidak dapat dipulihkan.
- Perubahan source code belum boleh dimulai sebelum gate dokumentasi disetujui.

## Hasil verifikasi

- Test terarah webhook key admin/portal dan progressive enhancement: 9 test lulus, 111 assertion.
- Full suite: 255 test lulus, 6 test di-skip, 2.749 assertion.
- `vendor/bin/phpunit`/Pest terkait lulus.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- Verifikasi kontrak lokal nyata untuk referral `109`: respons issue Gateway memiliki `server_key` level atas (64 karakter), ekstraksi Dashboard cocok, dan list tidak memuat secret. Key uji yang dibuat untuk verifikasi sudah dicabut kembali.
- Perilaku aktivasi metadata-only dan tidak menampilkan secret diverifikasi melalui feature test dengan bentuk respons Gateway yang sebenarnya; aktivasi key aktif referral `109` tidak dijalankan agar tidak mengubah konfigurasi aktif.
- Copy UI admin dan portal sudah tidak menjanjikan secret baru saat aktivasi dan menjelaskan alur rotasi issue → simpan secret → activate.
