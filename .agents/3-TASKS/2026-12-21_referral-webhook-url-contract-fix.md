# Task List — Perbaikan Kontrak URL Webhook Referral

- **Tanggal:** 2026-12-21
- **Status rencana:** Selesai
- **Sumber acuan:** `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`, `.agents/3-TASKS/2026-12-18_dashboard-payment.md`, `docs/dashboard-payment-reference.md`, serta kontrak Gateway `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`
- **Prinsip urutan:** dokumentasi kontrak diperbaiki dan disetujui terlebih dahulu; perubahan kode dimulai setelah gate dokumentasi selesai.

## Ringkasan masalah

Dashboard mengirim payload `{"url": "..."}` ke endpoint `notify-url` Gateway, sedangkan Gateway mewajibkan `{"url_notify": "..."}`. Gateway mengembalikan `422` dengan pesan `Kolom url notify wajib diisi.` Dashboard menampilkan alert generik `Periksa kembali isian formulir.` karena error Gateway berada pada key `url_notify`, sementara view hanya menampilkan error field `url` dan key `gateway`.

URL `http://payment-gateway.test/api/test` sendiri diizinkan oleh `NotifyUrlPolicy` pada environment lokal. Penyebab kegagalan bukan policy URL, melainkan mismatch payload dan kurangnya tampilan pesan error.

## Mismatch dokumentasi yang harus diselesaikan lebih dulu

1. **Kontrak payload belum terdokumentasi di Dashboard.** TECH-SPEC dan referensi Dashboard tidak menyebut bahwa body `PUT notify-url` wajib memakai field `url_notify`; dokumen integrasi Gateway sudah menyebutkannya.
2. **Batas panjang tidak konsisten.** Request Dashboard mengizinkan 2048 karakter, sedangkan Gateway membatasi 255 karakter.
3. **Kontrak error belum terdokumentasi.** Gateway mengembalikan error field `url_notify`, sedangkan form Dashboard memakai field `url`; pemetaan error ini belum dijelaskan.
4. **Acceptance criteria task lama belum mencakup kontrak.** T-29, T-30, dan T-39 hanya menyebut penanganan `422 NotifyUrlPolicy` tanpa menjelaskan payload dan tampilan error.

## Gate dokumentasi

> **Gate wajib:** T-DOC-01 dan T-DOC-02 harus selesai dan direview sebelum task implementasi T-IMP-01 sampai T-IMP-03 dimulai.

---

## FASE 1 — Perbaikan Dokumentasi

### T-DOC-01 — Dokumentasikan kontrak `notify-url` di TECH-SPEC dan referensi Dashboard

- **Deskripsi:** Tambahkan kontrak eksplisit untuk seluruh endpoint `notify-url` (URL induk/anak admin dan portal): method, path, body `{"url_notify": "...", "reason": "opsional"}`, batas 255 karakter, aturan `NotifyUrlPolicy`, format error `422` (`errors.url_notify`), serta pemetaan field form Dashboard `url` ke field Gateway `url_notify`. Rujuk dokumen integrasi Gateway sebagai sumber kontrak.
- **Modul:** Dokumentasi kontrak integrasi
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `.agents/2-TECH-SPEC.md`
  - `docs/dashboard-payment-reference.md`
- **Acceptance criteria:**
  - Keempat endpoint `notify-url` tercantum dengan payload `url_notify`.
  - Batas 255 karakter dan perilaku `422 NotifyUrlPolicy` terdokumentasi.
  - Ada penjelasan bahwa form Dashboard memakai nama field `url`, tetapi request ke Gateway wajib `url_notify`.
  - Dokumen merujuk kontrak Gateway, bukan menduplikasi seluruh isi dokumen Gateway.

### T-DOC-02 — Sinkronkan acceptance criteria task lama dan panduan verifikasi

- **Deskripsi:** Perbarui task T-29, T-30, dan T-39 agar menyebut payload `url_notify`, batas 255 karakter, tampilan error `url_notify` pada form, dan pengujian kontrak body. Perbarui panduan verifikasi sandbox agar pengujian `NotifyUrlPolicy` memakai nama field yang benar.
- **Modul:** Dokumentasi task dan QA
- **Prioritas:** High (blocking)
- **Status:** Done
- **Dependensi:** T-DOC-01
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25–0,5 jam
- **File yang diubah:**
  - `.agents/3-TASKS/2026-12-18_dashboard-payment.md`
  - `docs/verification/T-53-sandbox-contract.md`
- **Acceptance criteria:**
  - T-29, T-30, dan T-39 memuat kontrak payload dan ekspektasi error yang sama dengan T-DOC-01.
  - Panduan verifikasi sandbox menyebut field `url_notify` untuk request `PUT notify-url`.
  - Tidak ada kontradiksi dengan `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`.

### Gate review dokumentasi

- [x] T-DOC-01 selesai.
- [x] T-DOC-02 selesai.
- [x] Tidak ada istilah/kontrak yang bertentangan antara TECH-SPEC, referensi Dashboard, task lama, dan dokumen Gateway.
- [x] Dokumentasi disetujui sebelum implementasi dimulai.

---

## FASE 2 — Implementasi

### T-IMP-01 — Kirim payload `url_notify` ke Gateway

- **Deskripsi:** Ubah seluruh service yang memanggil endpoint `notify-url` agar mengirim key `url_notify`, bukan `url`. Tidak menambah field baru di luar kontrak; `reason` tetap opsional dan tidak perlu ditambahkan ke UI bila belum ada kebutuhan.
- **Modul:** Integrasi Referral/Webhook
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-DOC-01, T-DOC-02
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `app/Services/Admin/ReferralService.php`
  - `app/Services/Admin/ReferralNotifyConfigService.php`
  - `app/Services/Portal/PortalReferralNotifyConfigService.php`
- **Acceptance criteria:**
  - Body `PUT` untuk URL induk admin, URL anak admin, URL anak portal, dan URL induk portal berisi `{"url_notify":"..."}`.
  - Tidak ada perubahan pada nama field form/controller yang digunakan browser.
  - Error validasi Gateway tidak lagi muncul karena field `url_notify` kosong saat URL diisi.

### T-IMP-02 — Tampilkan error Gateway `url_notify` pada field dan alert yang tepat

- **Deskripsi:** Petakan error field Gateway `url_notify` ke field form `url`, sehingga pesan seperti error `NotifyUrlPolicy` tampil di bawah input. Pastikan alert juga menampilkan pesan yang dapat ditindaklanjuti bila error Gateway tidak memiliki key yang dapat dipetakan ke field form.
- **Modul:** Error Handling Integrasi Gateway
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-DOC-01, T-DOC-02
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `app/Services/Gateway/GatewayErrorMapper.php` dan/atau `app/Support/GatewayErrorHandler.php`
  - `resources/views/layouts/partials/flash.blade.php` bila diperlukan
- **Acceptance criteria:**
  - Respons `422` dengan `errors.url_notify` ditampilkan pada `x-form-error name="url"`.
  - Alert tetap menampilkan pesan error yang bermakna, bukan hanya `Periksa kembali isian formulir.`.
  - Tidak membocorkan detail internal, stack trace, atau data sensitif.
  - Perilaku error field lain tidak berubah tanpa alasan.

### T-IMP-03 — Samakan batas panjang URL menjadi 255 karakter

- **Deskripsi:** Selaraskan validasi request, atribut `maxlength`, dan pesan validasi Dashboard dengan batas Gateway (255 karakter).
- **Modul:** Validasi Form URL Webhook
- **Prioritas:** Medium
- **Status:** Done
- **Dependensi:** T-DOC-01, T-DOC-02
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25–0,5 jam
- **File yang diubah:**
  - `app/Http/Requests/Admin/UpdateNotifyUrlRequest.php`
  - Request Portal yang setara bila ada
  - View form URL induk/anak admin dan portal
- **Acceptance criteria:**
  - Input dibatasi 255 karakter di UI dan server.
  - Pesan validasi menyebut batas 255 karakter.
  - Tidak ada lagi kemungkinan Dashboard meloloskan URL yang pasti ditolak Gateway karena panjang.

---

## FASE 3 — Pengujian

### T-TEST-01 — Perbarui feature test dan contract test sesuai kontrak yang benar

- **Deskripsi:** Perbarui test agar memverifikasi body keluar `url_notify`, error `url_notify` tampil di form, dan policy diuji dengan field yang benar. Hapus ekspektasi lama yang mengunci payload `url`.
- **Modul:** Automated Testing
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-IMP-01, T-IMP-02, T-IMP-03
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5–1 jam
- **File yang diubah:**
  - `tests/Feature/Admin/AdminReferralTest.php`
  - `tests/Feature/Portal/PortalReferralNotifyConfigTest.php`
  - `tests/Feature/Gateway/ContractSandboxTest.php`
- **Acceptance criteria:**
  - Test memastikan body `PUT` berisi `url_notify`.
  - Test `422` memakai respons dengan `errors.url_notify` dan memastikan pesan tampil di form/alert.
  - Contract sandbox test mengirim field `url_notify` saat menguji `NotifyUrlPolicy`, sehingga tidak lagi lulus karena field wajib kosong.
  - Test lama yang mengharapkan payload `url` sudah diperbarui.
  - Test relevan lulus saat dijalankan.

### T-QA-01 — Jalankan verifikasi otomatis dan pemeriksaan kualitas

- **Deskripsi:** Jalankan test terarah untuk admin/portal/contract, formatter PHP, dan pemeriksaan view.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-TEST-01
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,25–0,5 jam
- **Acceptance criteria:**
  - Test terkait lulus.
  - `vendor/bin/pint --dirty --format agent` dijalankan untuk file PHP yang berubah.
  - `php artisan view:cache` berhasil bila view diubah.
  - Hasil perintah dicatat di laporan implementasi.

### T-QA-02 — Verifikasi manual end-to-end di environment lokal

- **Deskripsi:** Jalankan alur nyata di Dashboard lokal dan Gateway lokal. Uji URL `http://payment-gateway.test/api/test` pada form URL induk, lalu uji minimal satu URL anak admin/portal. Uji juga URL yang melanggar policy untuk memastikan pesan error spesifik muncul.
- **Modul:** QA Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-QA-01
- **Tanggal:** 2026-12-21
- **Estimasi:** 0,5 jam
- **Acceptance criteria:**
  - URL `http://payment-gateway.test/api/test` berhasil disimpan dan disetujui di Gateway lokal.
  - Tidak ada lagi log `Kolom url notify wajib diisi.` untuk request tersebut.
  - URL yang melanggar `NotifyUrlPolicy` menampilkan pesan error yang dapat dibaca di dekat field URL, bukan hanya alert generik.
  - Status URL dan audit approval tercatat sesuai kontrak Gateway.
  - Tidak ada perubahan pada aturan policy production.

---

## Urutan eksekusi

1. T-DOC-01
2. T-DOC-02
3. Review gate dokumentasi
4. T-IMP-01, T-IMP-02, T-IMP-03
5. T-TEST-01
6. T-QA-01
7. T-QA-02

## Catatan ruang lingkup

- Perbaikan ini tidak mengubah aturan `NotifyUrlPolicy`, pengecualian lokal Gateway, skema database, atau mekanisme approval Gateway.
- Dokumen Gateway yang sudah benar tidak perlu diubah kecuali ditemukan ketidaksesuaian baru saat review.
- Perubahan source code belum boleh dimulai sebelum gate dokumentasi disetujui.

## Hasil verifikasi

- Test terarah: 21 test lulus, 254 assertion.
- Full suite: 255 test lulus, 6 test di-skip.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- Verifikasi lokal nyata: `ReferralService::updateNotifyUrl()` untuk referral `109` dengan `http://payment-gateway.test/api/test` berhasil dan Gateway mengembalikan status `approved`.
- Verifikasi policy: URL `http://127.0.0.1/notify` ditolak `422` dengan field error `url_notify`; data referral `109` tetap menggunakan URL yang sudah approved.
- Log `Kolom url notify wajib diisi.` tidak muncul lagi setelah perbaikan.
- Render pesan error pada form diverifikasi melalui feature test dengan redirect; belum dilakukan uji klik browser manual dengan kredensial pengguna.
