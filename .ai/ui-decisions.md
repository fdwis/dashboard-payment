# Decision Register UI Proyek — Dashboard Payment

Pedoman global: `.ai/guidelines/ui-development/README.md` (versi `v1.1.0`).

| Keputusan | Nilai proyek | Catatan / sumber |
| --- | --- | --- |
| Nama proyek & locale utama | Dashboard Payment; Bahasa Indonesia (`id`) | Teks UI dan email berbahasa Indonesia (`lang="id"`) |
| Layout global terautentikasi (nama dan path aktual) | `layouts.app` → `resources/views/layouts/app.blade.php` | Shell Able Pro vertical: sidebar + header + footer |
| Layout auth (nama dan path aktual) & versi demo | `layouts.auth` → `resources/views/layouts/auth.blade.php`; pola `auth-wrapper v1` | — |
| Halaman/modus auth yang dipakai | Login, forgot password, reset password, code verification (MFA), verify email | Mengikuti controller/route auth proyek |
| Metode auth yang aktif/nonaktif | Email + password + OTP email; tanpa social login, registrasi, remember me | — |
| Fitur header yang aktif/nonaktif | Profil nyata, keamanan akun, logout POST, settings; tanpa search/language/notifikasi | — |
| Pusat notifikasi header | Tidak digunakan | — |
| Theme settings (mode, kontras, alasan opt-out bila ada) | Light/Dark/Auto + Contrast; persist `localStorage`; tanpa opt-out | `resources/js/modules/theme-settings.js` |
| Helper konfirmasi `data-confirm-*` (path helper + asset) | `resources/js/modules/confirm.js` (registrasi `resources/js/app.js`); asset `public/assets/js/plugins/sweetalert2.all.min.js` | Alias legacy `data-confirm-button` masih didukung selama migrasi view; kontrak kanonik tetap `data-confirm-confirm-label` |
| Helper perubahan belum disimpan `data-unsaved-*` (path helper) | `resources/js/modules/confirm.js` | Kontrak: `data-unsaved-source`, `data-unsaved-confirm`, `data-unsaved-message`, dan atribut opsional `data-unsaved-*` |
| Select: kebijakan + helper `data-searchable-select` (path helper + asset) | Native `<select class="form-select">` sebagai default; helper `data-searchable-select` dan Choices.js **Tidak digunakan** saat ini | Tambahkan helper terpusat dan asset lokal bila field searchable mulai dipakai |
| Aturan penyajian data tabel | Kolom mengikuti payload Gateway; relasi/turunan status dipetakan; format tanggal/uang/badge; status terlokalisasi; fallback semantik tanpa `-`/`—` | — |
| Pemetaan label status terpusat | `App\Support\UiValue::statusLabel` + komponen badge bersama | `app/Support/UiValue.php` |
| Pola filter halaman list | Filter ringkas kriteria + nilai + opsi/status untuk 4 resource data operasional (tagihan, pembayaran, transaksi, log bank); list lain multi-field dengan card/grid/tombol bersama; query legacy didukung | Parameter internal `filter_field`/`filter_value` tidak diteruskan langsung ke backend |
| Konteks otomatis pada form | Ringkasan manusiawi (nama/client + kode referal) di luar input; tanpa ID internal/UUID di field readonly; helper/error terhubung `aria-describedby`; data referensi kosong mencegah submit | — |
| `per_page` (dukungan backend, opsi, posisi, helper) | Didukung; opsi mengikuti whitelist backend per halaman (mis. 15/25/50/100); toolbar di atas tabel; native select berlabel; auto-submit + fallback `Terapkan`; filter aktif dan `per_page` dipertahankan | Helper `resources/js/modules/per-page.js`; komponen `resources/views/components/table-per-page.blade.php` |
| Unggah file dan workflow perubahan field | Tidak digunakan | Tidak ada form unggah atau workflow pengajuan perubahan field di UI saat ini |
| Email transaksional | Digunakan; layout `emails.layout`, table-based inline CSS, token Able Pro, logo lokal via `asset()`, CTA + fallback URL, plain-text alternative | `resources/views/emails/layout.blade.php` |
| Logo, favicon, dan apple touch icon (nama file/path) | `public/assets/images/logo/`: `logo_umj.png`, `favicon-umj.svg`, `favicon-umj.png`, `favicon-umj.ico`, `apple-touch-icon-umj.png` | Aset brand proyek |
| Manifest asset di `public/assets` | Logo UMJ; font Inter, Phosphor, Tabler; `assets/css/style.css`, `style-preset.css`; background auth v1; SweetAlert2, Bootstrap, Popper, SimpleBar; customizer dan icon custom | Catat penambahan aset baru di sini |
| Dependency frontend tambahan | Tidak ada library UI tambahan; build memakai Vite dan `laravel-vite-plugin` | `package.json` |
| Pengecualian komponen | Tidak ada tanpa alasan dan persetujuan | — |
| Keputusan lain | `resources/js/app.js` menginisialisasi modul di `resources/js/modules/` (confirm, per-page, submit-guard, alerts, theme-settings, sidebar, dll.) | Build via Vite |
