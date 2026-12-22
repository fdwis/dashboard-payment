# Task List — Kontrol `per_page` Toolbar Tabel & Rollout Global

- **Tanggal:** 2026-12-22
- **Status rencana:** Selesai
- **Penomoran:** Melanjutkan nomor task terakhir, yaitu T-163, sehingga task baru dimulai dari T-164.
- **Sumber acuan:** Review UI `admin/logs` dengan `senior-product-engineering`, keputusan memindahkan `Baris per halaman` ke toolbar tabel di atas tabel dengan auto-submit JavaScript, keputusan pengguna 2026-12-22.
- **Prioritas:** Menjadikan aturan `per_page` sebagai standar global UI, lalu menerapkannya pada `admin/logs` dan seluruh tabel Dashboard Payment secara bertahap.

## Keputusan yang disepakati

- `per_page` adalah preferensi kepadatan tampilan tabel, bukan filter data.
- Kontrol `Baris per halaman` ditempatkan di toolbar/card header tabel **di atas tabel**, bukan di filter card dan bukan default di bawah pagination.
- Gunakan native `<select>` (`25 baris`, `50 baris`, `100 baris` sesuai dukungan backend), label aksesibel, dan target sentuh memadai.
- Perubahan `per_page` memicu submit otomatis melalui modul JavaScript terpusat/progressive enhancement, mempertahankan filter aktif, dan mereset halaman ke 1.
- Sediakan fallback tombol `Terapkan` tanpa JavaScript; tombol dapat disembunyikan setelah enhancement aktif.
- Form filter utama mempertahankan `per_page` aktif agar tidak reset saat tombol Filter diklik.
- Backend wajib memvalidasi `per_page`; kontrol tidak ditampilkan bila backend belum mendukung.
- Guidelines bersifat global untuk semua proyek yang menggunakan `.ai/guidelines/ui-development/README.md`.

---

## FASE 1 — Guidelines Gate

### T-164 — Perbarui guidelines global untuk kontrol `per_page`

- **Status:** Done
- **File:** `.ai/guidelines/ui-development/README.md`
- **Acceptance:**
  - Aturan global `per_page` ditambahkan pada bagian penyajian data tabel.
  - Decision Register memiliki baris `Page size / baris per halaman`.
  - Checklist Core memuat verifikasi penempatan, interaksi, fallback tanpa JS, validasi backend, dan aksesibilitas.

---

## FASE 2 — Implementasi `admin/logs`

### T-165 — Pindahkan `per_page` dari filter card ke toolbar tabel

- **Status:** Done
- **File:**
  - `resources/views/components/transaction-data-filter.blade.php`
  - `resources/views/components/table-per-page.blade.php` (baru)
  - `resources/views/admin/data/index.blade.php`
  - `resources/views/portal/data/index.blade.php`
  - `app/Http/Controllers/Admin/TransactionDataController.php`
  - `app/Http/Controllers/Portal/TransactionDataController.php`
  - `app/Support/TransactionDataTable.php`
- **Acceptance:**
  - Filter card tidak lagi merender `Baris per halaman`.
  - Toolbar `per_page` tampil di card tabel sebelum tabel.
  - Opsi `25/50/100 baris`, selected state persist, label dan `for` benar.
  - Form `per_page` membawa filter aktif tanpa `page`.
  - Form filter membawa `per_page` aktif agar tidak reset.
  - Fallback tombol `Terapkan` tersedia tanpa JS.

### T-166 — Tambah JavaScript auto-submit `per_page`

- **Status:** Done
- **File:**
  - `resources/js/modules/per-page.js` (baru)
  - `resources/js/app.js`
- **Acceptance:**
  - Event `change` pada `[data-per-page-select]` submit form GET terdekat via `requestSubmit()`.
  - Tidak memakai inline script/CSP dan mencegah submit ganda.
  - Tombol fallback disembunyikan setelah enhancement aktif.
  - `npm run build` berhasil.

---

## FASE 3 — Testing & Verifikasi

### T-167 — Perbarui dan tambah test

- **Status:** Done
- **File:**
  - `tests/Feature/Admin/AdminTransactionDataTest.php`
  - `tests/Feature/Portal/PortalTransactionDataTest.php`
  - `tests/Feature/Ui/FoundationUiTest.php`
- **Acceptance:**
  - Test membuktikan `per_page` tidak ada di filter card dan tampil di toolbar tabel.
  - Test membuktikan form `per_page` membawa filter aktif tanpa `page`.
  - Test membuktikan form filter mempertahankan `per_page`.
  - Test existing tetap lulus.

### T-168 — Verifikasi otomatis dan Playwright

- **Status:** Done
- **Acceptance:**
  - Test terarah dan full suite Dashboard lulus.
  - `vendor/bin/pint --dirty --format agent`, `php artisan view:cache`, dan `npm run build` berhasil.
  - Playwright desktop/mobile: kontrol berada di atas tabel, auto-submit bekerja, filter tetap terbawa, halaman kembali ke 1, tanpa overflow.
  - Error console CSP existing tetap dicatat terpisah.

---

## FASE 4 — Rencana Lanjutan Rollout Global

### T-169 — Audit dukungan `per_page` seluruh tabel admin/portal

- **Status:** Done
- **Output:** Matriks route, endpoint Gateway, dukungan `per_page`, default/maksimum, dan halaman yang membutuhkan backend tambahan.
- **Hasil audit:**
  - **Siap diterapkan di UI (backend + controller sudah mendukung `per_page`):**
    - Admin/portal data operasional: `tagihans`, `pembayarans`, `transactions`, `logs` (`max 100`, default 50).
    - Admin/portal audit logs (`max 100`, default 50).
    - Admin/portal notify logs (`max 100`, default 20).
    - Admin/portal IP whitelist (`max 50`, default 50).
    - Admin/portal referral notify configs (`max 50`, default 50).
  - **Gateway mendukung `per_page`, tetapi controller Dashboard belum meneruskan:**
    - Organisasi admin (`max 100`, default 50).
    - External users admin (`max 100`, default 50).
  - **Perlu dukungan backend/controller tambahan:**
    - OAuth client admin: Dashboard sudah mengirim filter, tetapi Gateway `OAuthClientAdminService::paginate()` masih fixed 50.
    - Referral client admin: controller Dashboard belum meneruskan filter; endpoint Gateway perlu diverifikasi/ditambah dukungan `per_page`.
    - User internal admin: pagination lokal `paginate(15)` di `InternalRoleService`, belum menerima `per_page`.
    - Webhook signing keys admin/portal: daftar key belum menerima `per_page` di Gateway; Dashboard memakai `paginateItems()` dari metadata respons.

### T-170 — Generalisasi toolbar `per_page` untuk seluruh data operasional

- **Status:** Done
- **Cakupan:** admin/portal `tagihans`, `pembayarans`, `transactions`, `logs`; hapus special-case logs-only.

### T-171 — Terapkan `per_page` pada halaman list yang backend-nya sudah mendukung

- **Status:** Done
- **Cakupan:** audit log, notify log, IP whitelist, referral notify config, external user, dan halaman lain sesuai hasil T-169.

### T-172 — Tambah dukungan backend/controller untuk halaman yang belum mendukung

- **Status:** Done
- **Cakupan:** endpoint Gateway/controller Dashboard yang belum menerima `per_page`; validasi whitelist dan batas maksimum.

### T-173 — Update dokumentasi kontrak dan Decision Register

- **Status:** Done
- **Cakupan:** kontrak `per_page` per endpoint dan default/opsi global.

### T-174 — Testing dan verifikasi menyeluruh seluruh halaman

- **Status:** Done
- **Cakupan:** full suite Dashboard + Gateway, `pint`, `view:cache`, `npm run build`, dan Playwright desktop/mobile seluruh halaman list.

---

## Hasil verifikasi T-164 s.d. T-168

- Test terarah (`FoundationUiTest`, `AdminTransactionDataTest`, `PortalTransactionDataTest`, `DataPresentationTest`): 30 test lulus, 556 assertion.
- Full suite Dashboard: 288 test lulus, 6 test di-skip, 3.307 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus.
- `php artisan view:cache`: berhasil.
- `npm run build`: berhasil.
- Playwright desktop `1366x768`:
  - Filter card hanya memuat label `Kode Tagihan`, `Arah`, `Operasi`; kontrol `Baris per halaman` tidak lagi berada di filter card.
  - Toolbar `Baris per halaman` berada di card header tabel sebelum tabel (`top 392` vs tabel `449`); opsi `25 baris`/`50 baris`/`100 baris`; label aksesibel; tombol fallback `Terapkan` disembunyikan JS (`d-none`).
  - Mengubah select dari `50` ke `25` otomatis submit ke `?direction=response&operation=payment&per_page=25`: filter tetap, `page` hilang, 25 baris, summary `1–25 dari 8383`.
  - Klik `Filter` setelahnya mempertahankan `per_page=25` dan filter aktif.
  - Dokumen tidak overflow.
- Playwright mobile `390x844` dan `360x800`:
  - Kontrol berada di atas tabel (`top 605` vs tabel `662` pada 390; `630` vs `686` pada 360), label dan select muat, header card tidak overflow, dokumen tidak overflow.
  - Auto-submit ke `?per_page=25` berfungsi dan menampilkan 25 baris.
- Error console CSP inline existing tetap 1 error dan tidak terkait perubahan.

## Hasil implementasi T-170 s.d. T-174

- **T-170:** `TransactionDataTable::perPageOptions()` kini aktif untuk `tagihans`, `pembayarans`, `transactions`, dan `logs` di admin dan portal.
- **T-171:** Toolbar `per_page` diterapkan pada halaman list admin/portal yang sudah didukung backend:
  - Audit Logs admin/portal (`25/50/100`).
  - Notify Logs admin/portal (`20/50/100`).
  - IP Whitelist admin/portal (`25/50`).
  - Referral Notify Config admin/portal (`25/50`).
- **T-172:** Ditambahkan dukungan `per_page`:
  - Organisasi admin: controller meneruskan `per_page` ke Gateway (`25/50/100`).
  - OAuth Client admin: Gateway `ListOAuthClientsRequest`/`OAuthClientAdminService` menerima `per_page` 1–100; toolbar `25/50/100`.
  - Referral Parent admin: Gateway `ReferralNotifyConfigAdminController::referralClients()`/`paginateParents()` menerima `per_page` 1–100; controller Dashboard meneruskan; toolbar `25/50/100`.
  - User Internal & Role admin: pagination lokal menerima `per_page` whitelist `15/25/50/100`.
  - `x-filter-card` otomatis mempertahankan `per_page` aktif saat form filter dikirim.
- **T-173:** `.agents/2-TECH-SPEC.md`, `docs/dashboard-payment-reference.md`, dan `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md` diperbarui dengan standar `per_page`.
- **T-174:** Verifikasi otomatis dan Playwright selesai (lihat hasil di bawah).

## Hasil verifikasi T-170 s.d. T-174

- Test terarah Dashboard: 39 test lulus, 566 assertion.
- Test terarah Payment Gateway: 18 test lulus, 144 assertion.
- Full suite Dashboard: 292 test lulus, 6 test di-skip, 3.362 assertion.
- Full suite Payment Gateway: 297 test lulus, 2.014 assertion.
- `vendor/bin/pint --dirty --format agent`: lulus di Dashboard dan Payment Gateway.
- `php artisan view:cache`: berhasil.
- `npm run build`: berhasil.
- Playwright desktop `1366x768`, 12 halaman list admin:
  - `organizations`, `oauth-clients`, `referral-clients`, `referral-notify-configs`, `ip-whitelists`, `notify-logs`, `tagihans`, `pembayarans`, `transactions`, `logs`, `audit-logs`, `internal-users`: HTTP 200, toolbar `per_page` tampil di card header sebelum tabel, label `Baris per halaman`, opsi sesuai batas backend, tombol fallback disembunyikan JS, header card dan dokumen tidak overflow.
  - Dashboard admin tidak memiliki tabel berhalaman sehingga tidak memerlukan kontrol `per_page`.
- Playwright auto-submit desktop:
  - `/admin/organizations` → `?per_page=25`, selected 25.
  - `/admin/oauth-clients` → `?per_page=25`, selected 25.
  - `/admin/referral-clients` → `?per_page=25`, selected 25.
  - `/admin/internal-users` → `?per_page=25`, selected 25.
  - `/admin/notify-logs` → `?per_page=50`, 50 baris.
  - `/admin/audit-logs?event=organization.updated&per_page=50` → `?event=organization.updated&per_page=25`, filter `event` tetap terbawa, `page` tidak ada.
- Playwright mobile `390x844`, seluruh 12 halaman list admin:
  - Toolbar tampil sebelum tabel, label/select muat, header card tidak overflow, dokumen tidak overflow (`375/375` atau `390/390` sesuai viewport).
- Verifikasi ulang Playwright portal dengan sesi owner:
  - Desktop `1366x768`, 9 halaman portal (`dashboard`, `audit-logs`, `notify-logs`, `ip-whitelists`, `referral-notify-configs`, `tagihans`, `pembayarans`, `transactions`, `logs`): seluruhnya HTTP 200; `dashboard` tidak memiliki tabel sehingga tidak memerlukan toolbar; 8 halaman list menampilkan `Baris per halaman` di card header sebelum tabel, opsi sesuai batas backend (Notify Logs `20/50/100`, IP Whitelist `25/50`, Referral Notify Config `25/50`, halaman data `25/50/100`), tombol fallback tersembunyi JS, header card dan dokumen tidak overflow.
  - Mobile `390x844`, 8 halaman list portal: toolbar berada sebelum tabel (`selectTop < tableTop`), label/select muat, header card tidak overflow, dokumen tidak overflow.
  - Auto-submit portal: `/portal/tagihans`, `/portal/pembayarans`, `/portal/transactions`, `/portal/logs` → `?per_page=25`; `/portal/audit-logs?event=organization.updated&per_page=50` → `?event=organization.updated&per_page=25` dengan filter `event` tetap dan `page` tidak ada.
- Error console CSP inline existing tetap 1 error dan tidak terkait perubahan.

## Urutan eksekusi

1. T-164
2. T-165
3. T-166
4. T-167
5. T-168
6. T-169
7. T-170
8. T-171
9. T-172
10. T-173
11. T-174
