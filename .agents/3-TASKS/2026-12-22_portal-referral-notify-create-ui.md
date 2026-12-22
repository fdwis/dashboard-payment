# Task List — Perbaikan UI Create Referral Notify Config Portal

- **Tanggal:** 2026-12-22
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-174, sehingga task baru dimulai dari T-175.
- **Sumber acuan:** Review UI `portal/referral-notify-configs/create` dengan `senior-product-engineering`, keputusan pengguna 2026-12-22.
- **Prioritas:** Menghilangkan ID internal dari form portal, memperjelas konteks dan helper field, serta menangani kondisi data referensi kosong.

## Keputusan yang disepakati

- Halaman create portal tidak menampilkan OAuth Client ID maupun Referral Client ID mentah.
- Konteks referral client ditampilkan manusiawi (nama/client + kode referal) atau fallback `Belum diatur`.
- Subtitle menjelaskan aturan unik dari sudut pandang portal.
- `Jenis Pembayaran` dan `Nama Tampilan` memiliki helper/placeholder dan `aria-describedby` yang terhubung dengan helper/error.
- Jika data jenis pembayaran kosong, form menampilkan alert dan tombol `Buat Config` nonaktif.
- Tidak ada perubahan backend Payment Gateway atau migration.
- Form tidak menimbulkan overflow internal pada mobile 360px/390px.

---

## FASE 1 — Guidelines Gate

### T-175 — Perbarui guidelines untuk konteks otomatis non-editable pada form

- **Status:** Done
- **File:** `.ai/guidelines/ui-development/README.md`
- **Deskripsi:** Tambahkan aturan global bahwa konteks yang diturunkan otomatis dari profil/tenant ditampilkan sebagai ringkasan manusiawi, bukan field readonly berisi ID internal mentah; field readonly yang tidak diperlukan tidak dirender; helper/error field dihubungkan dengan `aria-describedby`; kondisi data referensi kosong harus mencegah submit.
- **Acceptance criteria:**
  - Aturan terdokumentasi pada bagian form/tabel yang relevan.
  - Checklist Core memuat verifikasi tidak ada ID internal mentah dan helper/error aksesibel.
  - Tidak mengubah aturan global lain yang sudah ada.

---

## FASE 2 — Implementasi Halaman Portal

### T-176 — Refactor create Referral Notify Config portal

- **Status:** Done
- **File:**
  - `app/Http/Controllers/Portal/ReferralNotifyConfigController.php`
  - `resources/views/portal/referral-notify-configs/create.blade.php`
- **Perubahan controller:**
  - Ambil konteks profil organisasi dan kirim `client_name`/`code_referal` yang manusiawi ke view; jangan kirim `oauth_client_id`/`referal_client_id` mentah untuk ditampilkan.
  - Hindari pemanggilan profil berulang bila memungkinkan; gunakan helper `referralClientContext()` atau ekstraksi data sekali.
- **Perubahan view:**
  - Hapus dua input readonly `OAuth Client ID` dan `Referral Client ID` beserta row dua kolomnya.
  - Tampilkan ringkasan konteks non-form: `Referral Client: <nama/client> — Kode: <kode>` atau fallback `Belum diatur`, atau info box “Config akan dibuat untuk organisasi Anda.”
  - Ubah subtitle menjadi: “Setiap jenis pembayaran hanya dapat memiliki satu config untuk organisasi Anda.”
  - Tambahkan helper `Jenis Pembayaran`: “Pilih jenis pembayaran yang belum memiliki config untuk organisasi ini.”
  - Tambahkan placeholder dan helper `Nama Tampilan`: placeholder `Contoh: Virtual Account BCA`, helper “Nama yang tampil di daftar dan detail config, maksimal 100 karakter.”
  - Hubungkan `aria-describedby` untuk helper dan error pada kedua field.
  - Jika `$paymentTypes === []`, tampilkan alert/peringatan yang jelas dan nonaktifkan select/tombol `Buat Config` dengan alasan yang terbaca.
  - Pertahankan tombol `Kembali ke daftar` di kanan atas dengan `data-unsaved-*`, CSRF, method POST, `novalidate`, dan `data-loading-label`.

---

## FASE 3 — Testing dan Verifikasi

### T-177 — Perbarui dan tambah test create portal

- **Status:** Done
- **File:** `tests/Feature/Portal/PortalReferralNotifyConfigTest.php`
- **Cakupan:**
  - Test create menampilkan konteks manusiawi (`client_name`/`code_referal`) atau fallback dan tidak menampilkan UUID/ID internal mentah.
  - Test create tidak memiliki `oauth_client_id_display`/`referal_client_id_display` maupun `name="referal_client_id"`.
  - Test helper/placeholder/`aria-describedby` dan subtitle baru.
  - Test kondisi `paymentTypes` kosong menampilkan alert dan tombol `Buat Config` disabled.
  - Test existing selected state setelah validation error dan create/update/archive tetap lulus; sesuaikan assertion lama yang mengharapkan ID mentah.
- **Acceptance criteria:** test terarah lulus dan tidak ada regresi perilaku create/store.

### T-178 — Verifikasi otomatis dan Playwright desktop/mobile

- **Status:** Done
- **Verifikasi:**
  - `php artisan test --compact tests/Feature/Portal/PortalReferralNotifyConfigTest.php`.
  - Full suite Dashboard.
  - `vendor/bin/pint --dirty --format agent`.
  - `php artisan view:cache`.
  - Playwright desktop `1366px` dan mobile `390px`/`360px` pada `/portal/referral-notify-configs/create`:
    - Tidak ada ID internal mentah/UUID pada halaman.
    - Ringkasan konteks referral tampil manusiawi.
    - Field, helper, placeholder, tombol, dan header kembali tampil rapi.
    - `form.scrollWidth <= form.clientWidth` dan `scrollWidth <= clientWidth` dokumen.
    - Tidak ada error console baru; error CSP existing dicatat terpisah.

---

## Urutan eksekusi

1. T-175
2. T-176
3. T-177
4. T-178

## Hasil verifikasi

- Guidelines `.ai/guidelines/ui-development/README.md` diperbarui dengan aturan konteks otomatis form, helper/error, dan data referensi kosong; Decision Register dan checklist Core ikut diperbarui.
- Controller `Portal\ReferralNotifyConfigController::create()` mengirim konteks referral manusiawi (`client_name`/`code_referal`) tanpa ID mentah.
- View portal create menghapus input readonly `OAuth Client ID`/`Referral Client ID`, menampilkan ringkasan konteks, subtitle baru, helper/placeholder, `aria-describedby`, alert data kosong, dan tombol disabled saat data referensi kosong.
- Test terarah `PortalReferralNotifyConfigTest`: 6 test lulus, 119 assertion.
- Full suite Dashboard: 293 test lulus, 6 test di-skip, 3.382 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- Playwright desktop `1366x768`:
  - HTTP 200; tidak ada teks/UUID ID internal mentah; konteks tampil `Referral Client: Aplikasi Development Test · Kode Referal: 903211`.
  - Field hanya `Jenis Pembayaran` dan `Nama Tampilan`, dengan helper, placeholder `Contoh: Virtual Account BCA`, dan `aria-describedby`.
  - Form muat (`955/955`); dokumen tidak overflow (`1366/1366`).
- Playwright mobile `390x844`: dokumen tidak overflow (`390/390`), form muat (`319/319`), control lebar penuh 319px.
- Playwright mobile `360x800`: dokumen tidak overflow (`345/345`), form muat (`273/273`).
- Playwright state validasi error: error `role="alert"` untuk kedua field, `aria-describedby` memuat helper + error, field `is-invalid`, dokumen tetap tidak overflow.
- Test fitur membuktikan kondisi data jenis pembayaran kosong menampilkan alert dan menonaktifkan select/tombol `Buat Config`.
- Error console CSP existing tidak berubah dan tidak terkait perubahan.
