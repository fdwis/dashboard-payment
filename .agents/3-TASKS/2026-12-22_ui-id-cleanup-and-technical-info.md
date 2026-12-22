# Task List — Pembersihan ID Internal & Informasi Teknis UI

- **Tanggal:** 2026-12-22
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-105, sehingga task baru dimulai dari T-106.
- **Sumber acuan:** Review UI `senior-product-engineering`, keputusan pengguna 2026-12-22, `.agents/2-TECH-SPEC.md`, `docs/dashboard-payment-reference.md`
- **Prioritas:** Konsistensi presentasi identitas di seluruh UI admin dan portal.

## Keputusan yang disepakati

- Berlaku untuk **seluruh tampilan admin dan portal**.
- ID internal database tidak ditampilkan sebagai kolom/identitas utama; tabel daftar memakai kolom `No.` urut berkelanjutan lintas halaman.
- Identifier bisnis/teknis (`Kode Tagihan`, `Event ID`, `Request ID`, `Client ID` OAuth, `Key ID`, `Kode Referal`, `VA`, `Referensi Bank`, `CIDR`) tetap ditampilkan.
- ID teknis internal pada Audit Logs dan Notify Logs (`id` log, `subject_id`, `actor_user_id`, `organization_id`) dipindahkan ke bagian **Informasi Teknis** pada halaman detail.
- Akhiran `(#ID)` pada label select Referral Client dihapus; value option tetap memakai ID.
- Tidak ada perubahan backend Gateway, route, migration, atau endpoint baru.

---

## FASE 1 — Tabel Daftar

### T-106 — Buat komponen nomor urut dan terapkan di seluruh tabel admin/portal

- **Deskripsi:** Buat komponen reusable `x-row-number` yang menghasilkan nomor urut berkelanjutan lintas halaman (`($paginator->firstItem() ?? 0) + $loop->index`). Ganti kolom `ID` internal pada seluruh tabel daftar admin dan portal menjadi kolom `No.`. Untuk tabel data transaksi generik, sesuaikan `TransactionDataTable` dan view agar kolom `id` tidak lagi dirender.
- **Modul:** Dashboard — UI Admin & Portal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 1 jam
- **File yang diubah:**
  - `resources/views/components/row-number.blade.php` (baru)
  - `resources/views/admin/organizations/index.blade.php`
  - `resources/views/admin/internal-users/index.blade.php`
  - `resources/views/admin/referral-clients/index.blade.php`
  - `resources/views/admin/referral-notify-configs/index.blade.php`
  - `resources/views/admin/ip-whitelists/index.blade.php`
  - `resources/views/admin/notify-logs/index.blade.php`
  - `resources/views/admin/audit-logs/index.blade.php`
  - `resources/views/admin/data/index.blade.php`
  - `resources/views/portal/referral-notify-configs/index.blade.php`
  - `resources/views/portal/ip-whitelists/index.blade.php`
  - `resources/views/portal/notify-logs/index.blade.php`
  - `resources/views/portal/audit-logs/index.blade.php`
  - `resources/views/portal/data/index.blade.php`
  - `app/Support/TransactionDataTable.php`
- **Acceptance criteria:**
  - Tidak ada header kolom `ID` internal pada seluruh tabel daftar admin dan portal.
  - Kolom `No.` menampilkan nomor urut halaman 1, 2, dst. secara berkelanjutan (halaman 2 melanjutkan nomor halaman 1).
  - Nomor urut tidak dipakai pada link, form action, atau atribut data sebagai identifier.
  - Tautan `Detail` dan aksi tetap memakai ID internal pada URL.
  - `Client ID` OAuth, `Key ID`, `Kode Tagihan`, `Event ID`, dan `Request ID` tetap tampil.
  - Header kolom memakai `scope="col"` dan tabel tetap responsif.

---

## FASE 2 — Subtitle Detail dan Resolusi Relasi

### T-107 — Bersihkan subtitle ID dan tampilkan nama pada relasi

- **Deskripsi:** Hapus subtitle `ID: x` / `#ID` dari headline halaman detail admin dan portal, ganti dengan konteks bermakna (nama organisasi, nama client + kode referal, nama tampilan config, CIDR, nama/email user). Resolve relasi yang masih menampilkan ID mentah: `Referral Client` pada config admin/portal, `Referral Parent` pada detail organisasi, user eksternal, account security, dan subtitle webhook keys.
- **Modul:** Dashboard — UI Admin & Portal
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 1–1,5 jam
- **File yang diubah:**
  - `resources/views/admin/organizations/show.blade.php`
  - `resources/views/admin/organizations/users/index.blade.php`
  - `resources/views/admin/organizations/users/create.blade.php`
  - `resources/views/admin/organizations/users/show.blade.php`
  - `resources/views/admin/referral-clients/show.blade.php`
  - `resources/views/admin/referral-notify-configs/show.blade.php`
  - `resources/views/admin/ip-whitelists/show.blade.php`
  - `resources/views/admin/oauth-clients/show.blade.php`
  - `resources/views/admin/webhook-keys/index.blade.php`
  - `resources/views/portal/referral-notify-configs/index.blade.php`
  - `resources/views/portal/referral-notify-configs/show.blade.php`
  - `resources/views/portal/ip-whitelists/show.blade.php`
  - `resources/views/portal/webhook-keys/index.blade.php`
  - `resources/views/auth/account-security.blade.php`
  - Controller terkait bila perlu menyuplai data nama: `OrganizationController`, `OrganizationUserController`, `ReferralController`, `ReferralNotifyConfigController` (admin & portal), `IpWhitelistController`, `OAuthClientController`, `WebhookKeyController`
- **Acceptance criteria:**
  - Tidak ada subtitle `ID: x`, `Organisasi #x`, `User #x`, atau `Referral parent #x` di tampilan utama.
  - Referral Client pada daftar & detail config admin/portal menampilkan nama OAuth Client, fallback `client_id`, lalu ID parent.
  - Detail Organisasi menampilkan nama client/kode referal untuk Referral Parent.
  - User Eksternal dan Account Security menampilkan nama organisasi/user, bukan ID mentah.
  - Webhook Keys menampilkan konteks nama client/kode referal bila data tersedia.
  - Bila nama tidak tersedia, gunakan fallback yang konsisten (`Belum diatur`/`Tidak tersedia`) dan bukan `-` palsu.
  - Tidak ada request berulang per baris (hindari N+1).

---

## FASE 3 — Audit Logs & Notify Logs

### T-108 — Pisahkan Informasi Teknis pada Audit Logs dan Notify Logs

- **Deskripsi:** Pada Audit Logs dan Notify Logs admin/portal, tampilkan identifier bisnis (`Kode Tagihan`, `Event ID`, `Request ID`) di bagian utama, sedangkan ID internal teknis (`id` log, `subject_id`, `actor_user_id`, `organization_id`) dipindahkan ke bagian **Informasi Teknis** di halaman detail. Pada tabel daftar Audit Logs, resolve `Actor` dan `Organisasi` ke nama/email bila payload menyediakan, fallback ID bila tidak tersedia.
- **Modul:** Dashboard — Audit & Notify Logs
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** T-106
- **Tanggal:** 2026-12-22
- **Estimasi:** 1 jam
- **File yang diubah:**
  - `resources/views/admin/notify-logs/show.blade.php`
  - `resources/views/admin/audit-logs/index.blade.php`
  - `resources/views/admin/audit-logs/show.blade.php`
  - `resources/views/portal/notify-logs/show.blade.php`
  - `resources/views/portal/audit-logs/index.blade.php`
  - `resources/views/portal/audit-logs/show.blade.php`
  - `resources/views/components/detail-list.blade.php` (bila perlu dukungan pengelompokan)
- **Acceptance criteria:**
  - Headline detail log tidak lagi menampilkan `ID: x`.
  - Informasi teknis internal tersedia di bagian **Informasi Teknis** pada halaman detail log.
  - `Event ID`, `Request ID`, `Kode Tagihan` tetap tampil di bagian utama.
  - `Actor`/`Organisasi` di daftar audit memakai nama/email bila tersedia; fallback ID dengan label jelas.
  - Payload sensitif tetap diredaksi.

---

## FASE 4 — Label Select & Kontrak

### T-109 — Hapus akhiran `(#ID)` pada label select Referral Client

- **Deskripsi:** Ubah label opsi select Referral Client pada create dan filter Referral Notify Config admin agar tidak lagi menampilkan `(#ID)`. Label menampilkan nama OAuth Client (fallback `client_id`) dan kode referal; value option tetap ID. Perbarui dokumentasi kontrak tampilan T-98.
- **Modul:** Dashboard — Admin Referral Notify Config
- **Prioritas:** Mid
- **Status:** Done
- **Dependensi:** -
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5 jam
- **File yang diubah:**
  - `resources/views/admin/referral-notify-configs/create.blade.php`
  - `resources/views/admin/referral-notify-configs/index.blade.php`
  - `docs/dashboard-payment-reference.md`
  - `.agents/2-TECH-SPEC.md`
- **Acceptance criteria:**
  - Label opsi hanya memuat nama client (fallback `client_id`) dan kode referal, tanpa `(#ID)`.
  - Nilai option tetap ID parent dan filter/create tetap berfungsi.
  - `old()` dan filter terpilih tetap bekerja.
  - Dokumentasi kontrak label select diperbarui dan tidak kontradiktif.

---

## FASE 5 — Pengujian dan Verifikasi

### T-110 — Perbarui dan tambah feature test UI

- **Deskripsi:** Perbarui test yang masih mengandalkan tampilan ID mentah dan tambah test untuk nomor urut lintas halaman, resolusi nama relasi, penghapusan subtitle ID, bagian Informasi Teknis pada log, dan label select tanpa `(#ID)`.
- **Modul:** QA Otomatis
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-106, T-107, T-108, T-109
- **Tanggal:** 2026-12-22
- **Estimasi:** 1 jam
- **File yang diubah:**
  - `tests/Feature/Admin/AdminReferralTest.php`
  - `tests/Feature/Ui/DataPresentationTest.php`
  - `tests/Feature/Ui/RoleVisibilityTest.php`
  - `tests/Feature/Ui/ProgressiveEnhancementTest.php`
  - `tests/Feature/Admin/*` dan `tests/Feature/Portal/*` yang relevan
  - Test baru bila diperlukan, misalnya `tests/Feature/Ui/IdPresentationTest.php`
- **Acceptance criteria:**
  - Test membuktikan kolom `No.` berlanjut lintas halaman dan tidak ada kolom `ID` internal.
  - Test membuktikan nama relasi tampil dan fallback bekerja.
  - Test membuktikan `ID: x`/`#ID` tidak tampil di headline/tabel utama.
  - Test membuktikan Informasi Teknis muncul di detail log.
  - Test membuktikan label select tidak mengandung `(#ID)`.
  - Test existing tetap lulus.

### T-111 — Verifikasi otomatis dan browser Playwright

- **Deskripsi:** Jalankan test terarah, full suite, formatter, `view:cache`, lalu verifikasi browser dengan Playwright untuk halaman daftar dan detail utama admin/portal.
- **Modul:** QA Otomatis & Manual
- **Prioritas:** High
- **Status:** Done
- **Dependensi:** T-110
- **Tanggal:** 2026-12-22
- **Estimasi:** 0,5–1 jam
- **File yang diubah:** -
- **Acceptance criteria:**
  - Test terarah lulus.
  - Full suite Dashboard lulus atau kegagalan existing terdokumentasi.
  - `vendor/bin/pint --dirty --format agent` lulus.
  - `php artisan view:cache` berhasil.
  - Verifikasi Playwright memastikan kolom `No.` tampil, subtitle ID hilang, nama relasi tampil, tombol Config Anak tetap berfungsi, label select tanpa `(#ID)`, dan tidak ada error console baru.

---

## Urutan eksekusi

1. T-106
2. T-107
3. T-108
4. T-109
5. T-110
6. T-111

## Catatan ruang lingkup

- Tidak ada perubahan Gateway, route, migration, atau endpoint baru.
- ID internal tetap dipakai pada URL, form action, dan payload; penyembunyian ID bukan kontrol keamanan.
- Identifier bisnis/teknis tetap ditampilkan.
- Redaksi data sensitif tidak berubah.

## Hasil verifikasi

- Test terarah (`IdPresentationTest`, `AdminReferralTest`, `DataPresentationTest`): lulus.
- Full suite Dashboard: 264 test lulus, 6 test di-skip, 2.947 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- Verifikasi browser Playwright (admin, `http://dashboard-payment.test`):
  - Tabel Organisasi, Referral Parent, Referral Notify Config, IP Whitelist, Notify Logs, Audit Logs, dan Tagihan menampilkan kolom `No.` tanpa kolom `ID`; baris Tagihan bernomor 1, 2, 3, dst.
  - Pilihan label select Referral Client pada create/filter tampil tanpa akhiran `(#ID)` (mis. `Sipradipa — Kode: 903207`).
  - Detail Referral Parent menampilkan subtitle `Sipradipa — Kode: 903207`; Webhook Signing Keys menampilkan subtitle yang sama tanpa `Referral parent #2`.
  - Detail Audit Log dan Notify Log menampilkan subtitle identifier bisnis (Event / Kode Tagihan / Event ID) dan bagian `Informasi Teknis` untuk ID internal.
  - Verifikasi browser Playwright (portal, sesi owner):
    - Daftar Referral & Webhook, IP Whitelist, Notify Logs, Audit Logs, Tagihan, Pembayaran, Transaksi, dan Log Bank menampilkan kolom `No.` tanpa kolom `ID`.
    - Audit Logs menampilkan Actor/Organisasi ter-resolve (`User #1`, `Organisasi #97`) dengan nomor urut 1–5; detail Audit Log menampilkan subtitle `Event: webhook_key.activated` dan bagian `Informasi Teknis` (`ID Log`, `Actor User ID`, `Organisasi ID`, `Subject Type/ID`) tanpa headline `ID:`.
    - Webhook Signing Keys menampilkan subtitle `Aplikasi Development Test — Kode: 903211` tanpa `Referral parent #109`; header tabel tetap `Key ID`.
    - Input mapping create config menampilkan OAuth Client ID dan Referral Client ID; label select tanpa `(#ID)`.
    - Account Security menampilkan `owner · Aplikasi Development Test` (tanpa `Organisasi #ID`).
    - Data config, notify log, dan transaksi organisasi owner tersebut kosong di database lokal sehingga baris data dan tombol detail config tidak tampil di browser; perilaku tersebut diverifikasi melalui feature test.
  - Console browser tetap mencatat 1 error CSP inline script existing yang tidak terkait perubahan ini.
