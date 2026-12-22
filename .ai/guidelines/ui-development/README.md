# Pedoman Pengembangan UI Able Pro

## Tujuan dan cakupan

Able Pro Bootstrap 5 adalah design system utama untuk halaman dan komponen UI berbasis Laravel Blade. Pedoman ini berlaku untuk UI baru maupun perubahan UI yang sudah ada dan dibaca bersama `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`, task terkait, serta `AGENTS.md`.

Pedoman ini disusun agar dapat digunakan lintas proyek:

- **Aturan inti (wajib):** layout global, asset lokal, komponen Able Pro, aksesibilitas, keamanan, dan larangan UI mati/demo-only.
- **Modul kondisional (opt-in):** fitur hanya diterapkan bila proyek benar-benar memilikinya, misalnya pusat notifikasi, workflow perubahan/upload, SweetAlert2, atau Choices.js.
- **Contoh proyek:** bagian yang menyebut Dashboard Payment adalah catatan referensi/decision register, bukan kewajiban untuk proyek lain.

Urutan prioritas bila terjadi konflik: keamanan/korektness data → aksesibilitas → penyelesaian tugas pengguna → maintainability → konsistensi visual → estetika.

Referensi theme yang dipakai pedoman ini:

- [`template/able-pro/`](template/able-pro/) dan [`template/assets/`](template/assets/) — salinan lengkap demo serta asset referensi Able Pro.
- [`template/assets/css/`](template/assets/css/), [`template/assets/fonts/`](template/assets/fonts/), [`template/assets/images/`](template/assets/images/), dan [`template/assets/js/`](template/assets/js/) — sumber asset runtime yang dapat disalin ke `public/assets/`; jangan merujuk path template dari halaman runtime.
- [`template/logo/`](template/logo/) — kumpulan logo referensi proyek (`logo_umj.png`, favicon, dan apple touch icon) yang dapat disalin ke `public/assets/images/logo/` pada setiap proyek; jangan merujuk path template dari halaman runtime.
- [`template/dashboard.blade.php`](template/dashboard.blade.php) dan [`template/app.blade.php`](template/app.blade.php) — contoh integrasi Blade; `app.blade.php` adalah referensi struktur shell (sidebar/header/footer/settings), bukan untuk disalin utuh.

> Contoh tersalin hanya untuk referensi pengembangan. Jangan menjadikannya halaman runtime atau menyalin menu, tautan, profil, data, maupun konten demo. Asset runtime harus memakai file lokal aplikasi melalui helper `asset()`.

## Prinsip wajib

### 0. Tidak ada UI mati atau demo-only

- Hanya render kontrol, menu, tombol, filter, dan tautan yang memiliki route, data, dan dukungan backend nyata.
- Jangan menambahkan fitur yang tidak digunakan proyek hanya karena ada di demo Able Pro, misalnya social login, registrasi, remember me, pusat notifikasi, pencarian global, multi-bahasa, atau widget demo.
- Jangan menampilkan tautan yang akan langsung ditolak, redirect, atau error.
- Fitur yang tidak dipakai dicatat di Decision Register proyek agar keputusan tidak berulang.

### 1. Gunakan layout global

Semua halaman terautentikasi (admin, portal, atau area lain) harus mewarisi `resources/views/layouts/app.blade.php` melalui `@extends('layouts.app')` dan mengisi section yang tersedia, terutama `content`:

```blade
@extends('layouts.app')

@section('title', 'Judul Halaman')

@section('content')
    {{-- Isi halaman --}}
@endsection
```

Pertahankan shell Able Pro yang telah digunakan aplikasi, termasuk sidebar, header, footer, navigasi berbasis capability, dan pemuatan asset. Halaman autentikasi menggunakan `layouts.auth`, bukan `layouts.app`.

### 2. Jangan membuat layout duplikat

Jangan membuat layout alternatif atau menduplikasi shell global seperti sidebar, header/navbar, footer, theme customizer, atau kerangka styling. Variasi kecil dibuat sebagai section, component, atau partial yang tetap digunakan dari layout utama. Jangan mengganti layout global tanpa persetujuan eksplisit.

### 3. Cari dan gunakan komponen Able Pro

Sebelum membuat markup atau styling baru, periksa demo di `template/able-pro/`, asset referensi `template/assets/`, asset runtime aplikasi, komponen Blade yang sudah ada, dan halaman sejenis di `resources/views/`. Prioritaskan card/widget, button/badge, form dan validation state, table/pagination, modal/dropdown/offcanvas/alert, breadcrumb/page header, tab/accordion/list/timeline, icon, serta grid Bootstrap dan utility Able Pro.

### 4. App shell dan navigasi

- Shell aplikasi memakai struktur Able Pro: body dengan atribut `data-pc-*`, `.pc-sidebar`, `.pc-header`, `.pc-container > .pc-content`, `.pc-footer`, dan panel settings global.
- Navigasi utama berada di sidebar; header hanya memuat aksi nyata yang dimiliki aplikasi (profil, keamanan akun, logout, settings). Jangan menampilkan search/language/notifikasi palsu.
- Menu mengikuti permission/capability dari backend, memakai named route, active state, dan `aria-current`; menu bukan kontrol keamanan.
- Sediakan skip-link, area `<main id="main-content">`, tombol sidebar mobile yang dapat diakses keyboard, dan perilaku responsive tanpa overflow.
- Logout menggunakan form `POST` + `@csrf`.

### 5. Layout autentikasi (auth v-1)

- Halaman auth memakai `resources/views/layouts/auth.blade.php` dengan pola `.auth-main > .auth-wrapper.v1 > .auth-form > .card`.
- Referensi demo v-1: `login-v1.html`, `forgot-password-v1.html`, `code-verification-v1.html`, `reset-password-v1.html`.
- Hanya tampilkan metode dan field yang didukung backend. Jangan menyalin social login, registrasi, atau remember me bila route/backend tidak ada.
- Pertahankan label, `autocomplete`, pesan error validasi, pesan rate limit, CSRF, method spoofing, dan tombol loading.
- Reset password tetap menyertakan email bila backend membutuhkannya, meskipun demo hanya menampilkan password.
- Verifikasi kode/OTP boleh memakai tampilan kotak-kotak kode, tetapi field `code` yang dikirim harus tetap kompatibel dengan backend. Sediakan fallback tanpa JavaScript, dukungan paste, backspace, navigasi panah, dan `autocomplete="one-time-code"`.
- Jangan memuat pre-loader yang membuat form tidak dapat digunakan bila JavaScript gagal.

### 6. Navigasi kembali pada halaman form create/edit

- Halaman form create/edit yang memiliki halaman daftar induk menampilkan tombol kembali di header kanan atas, sejajar dengan judul, memakai container `flex-wrap`/`gap` Able Pro/Bootstrap 5:

    ```blade
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">...</h1>
            <p class="text-muted mb-0">...</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            {{-- status perubahan belum disimpan, bila ada --}}
            <a class="btn btn-outline-secondary" href="{{ route('daftar.induk') }}">Kembali ke daftar</a>
        </div>
    </div>
    ```

- Tombol kembali mengarah ke route daftar induk melalui helper `route()`, bukan `back()` atau JavaScript history.
- Label menggunakan teks jelas, misalnya **“Kembali ke daftar”**. Jangan memakai “Batal” untuk navigasi karena dapat tertukar dengan aksi berisiko.
- Tombol kembali adalah navigasi halaman, bukan aksi workflow; jangan menduplikasinya di panel aksi bawah.
- Jika form memiliki perubahan field belum disimpan, tombol kembali membawa atribut yang sama dengan form: `data-unsaved-source`, `data-unsaved-confirm`, `data-unsaved-message` (opsional: `data-unsaved-title`, `data-unsaved-confirm-label`, `data-unsaved-cancel-label`). Tanpa JavaScript, link tetap berfungsi dan halaman menampilkan instruksi statis bahwa perubahan harus disimpan.
- Tombol berupa `<a>`, memiliki teks yang dapat dibaca screen reader, dapat diakses keyboard, dan rapi di mobile.

### 7. Konfirmasi tindakan dengan SweetAlert2

- SweetAlert2 adalah enhancement untuk tindakan destruktif, irreversibel, pembatalan berisiko, atau meninggalkan form dengan perubahan belum disimpan.
- Jangan memakai SweetAlert untuk notifikasi sukses, error validasi field, atau informasi rutin; gunakan komponen alert/toast aplikasi.
- Jangan menulis `onsubmit="return confirm(...)"` atau `window.confirm(...)` inline di kode bisnis/view. Gunakan kontrak atribut `data-confirm-*` dan helper terpusat.
- Sediakan asset lokal `public/assets/js/plugins/sweetalert2.all.min.js` (salin dari template bila proyek belum memilikinya). Muat hanya halaman yang memakai konfirmasi via `@pushOnce`; jangan memuat di semua halaman tanpa kebutuhan dan jangan memakai CDN.
- Kontrak atribut form/link:
    - `data-confirm-title` — judul dialog.
    - `data-confirm-message` — pesan utama.
    - `data-confirm-confirm-label` — label tombol konfirmasi.
    - `data-confirm-cancel-label` — default “Batal”.
    - `data-confirm-variant` — `danger`, `warning`, atau `primary`.
    - `data-unsaved-*` untuk perubahan belum disimpan.
- Nama kanonik adalah `data-confirm-confirm-label`; alias lama `data-confirm-button` boleh didukung helper selama migrasi view.
- Dialog memakai gaya Able Pro/Bootstrap 5 (`buttonsStyling: false`, tombol `btn`, `reverseButtons: true`, ikon warning untuk destruktif, `focusCancel: true` pada risiko tinggi), tidak auto-close, memulihkan fokus ke pemicu, mendukung keyboard, dan menghormati `prefers-reduced-motion`.
- Pesan pengguna dirender sebagai teks, bukan HTML. Jangan masukkan respons request sebagai HTML tepercaya.
- Progressive enhancement: tanpa JavaScript form/link tetap berjalan normal tanpa konfirmasi. Bila SweetAlert2 gagal dimuat, helper terpusat boleh memakai `window.confirm` sebagai fallback terakhir; jangan menyebarkan fallback itu ke view.
- Loading form baru aktif setelah pengguna menekan tombol konfirmasi; cegah pengiriman ganda. Konfirmasi UI bukan kontrol keamanan.

### 8. Tombol pengaturan tampilan (Theme Mode dan Theme Contrast)

- Panel pengaturan berada di layout global (`#offcanvas_pc_layout`) dan hanya memuat blok yang disepakati proyek. Jangan menambahkan blok demo lain (`Custom Theme`, `Theme layout`, `Sidebar Caption`, `Layout Width`, dll.) tanpa kebutuhan dan persetujuan.
- **Theme Mode** memiliki 3 pilihan: Light, Dark, dan Auto (`col-4`), dengan subjudul yang jelas. **Theme Contrast** memiliki 2 pilihan (`col-6`). Markup mengikuti referensi panel Able Pro; jangan wajibkan inline `onclick` demo.
- Gunakan modul JavaScript terpusat dengan atribut `data-*`/`data-value`; handler wajib membaca tombol pemicu (`event.currentTarget` atau `closest(...)`), bukan `event.target`, agar klik pada `<svg>`, `<use>`, atau `<i>` tidak salah menyimpan tema.
- **Persistensi:** `localStorage.theme` menyimpan `light`, `dark`, atau `default` (Auto); `localStorage.theme_contrast` menyimpan `true`/`false`. Saat halaman dimuat, `light`/`dark` diterapkan langsung; `default` mengikuti `prefers-color-scheme` dan bereaksi selama mode Auto aktif.
- **Aksesibilitas:** setiap grup memakai `role="group"` dan `aria-label`; setiap tombol memiliki `aria-label` dan `aria-pressed` yang sinkron dengan class `active`. Jangan mengandalkan warna/border saja.
- **Tooltip:** `title` + `aria-label` adalah baseline. Jangan menambah `data-bs-toggle="tooltip"` tanpa inisialisasi Bootstrap Tooltip yang scoped dan terverifikasi.
- **Icon:** gunakan icon theme yang tersedia di runtime; bila memakai font/icon custom, salin asset lokal yang diperlukan ke `public/assets`.
- **Verifikasi:** klik Light/Dark/Auto termasuk klik pada icon, reload persistence, emulasi `prefers-color-scheme`, Contrast on/off + reload, sinkronisasi `aria-pressed`/`active`, keyboard, dan tidak overflow di desktop/mobile.

### 9. Penggunaan select: native vs Choices.js (hybrid)

- **Default native:** gunakan `<select class="form-select">` untuk opsi sedikit/sederhana, daftar statis pendek, dan semua select cascade/dinamis yang belum terintegrasi dengan Choices.
- **Choices.js hanya opt-in enhancement** untuk daftar panjang atau kebutuhan pencarian/interaksi khusus.
- **Threshold kebijakan:**
    - `<= 10` opsi: native select.
    - `11–30` opsi: native secara default; boleh Choices hanya jika field dikonfigurasi `searchable` dengan alasan UX jelas.
    - `> 30` opsi: gunakan Choices bila plugin tersedia/disetujui dan daftar statis membutuhkan pencarian; jika tidak, native tetap sah dengan pengecualian terdokumentasi.
- **Pengecualian cascade:** select wilayah/cascade/dinamis tetap native sampai script cascade diintegrasikan eksplisit dengan instance Choices (`setChoices`/sinkronisasi opsi).
- **Markup wajib:** label `for`, `aria-invalid`, `aria-describedby`, dan `required` tetap berada pada `<select>` asli; tambahkan `data-searchable-select` hanya pada field yang memenuhi kebijakan. Helper kebijakan terpusat bersifat opsional—jangan memaksakan class baru bila proyek tidak membutuhkannya.
- **Loading script:** muat `assets/js/plugins/choices.min.js` dan enhanced script lokal melalui `asset()` hanya dengan `@pushOnce` bila halaman memiliki minimal satu select searchable.
- **Kontrak aksesibilitas Choices:** wrapper memiliki `aria-labelledby` dari label field; search input memiliki nama aksesibel berbasis label; `aria-describedby` dipetakan termasuk help text; `required` → `aria-required`, `disabled` → `aria-disabled`; state invalid dan fokus terlihat; navigasi keyboard serta clear button bekerja.
- **Progressive enhancement:** tanpa JavaScript select asli tetap tampil dan dapat dikirim. Validasi server, CSRF, method spoofing, otorisasi, dan scope unit tetap kontrol utama.

### 10. Penyajian data tabel, relasi, dan filter

- Sebelum slicing tabel, periksa kontrak payload aktual dari controller/service/API. Jangan mengasumsikan nama field dari desain atau database saja.
- Setiap kolom harus dipetakan ke key payload yang benar. Bila data berelasi (misalnya nama tagihan, kode referal, status turunan), resolve relasi/nested object terlebih dahulu.
- Jangan menampilkan `-` untuk data yang sebenarnya tersedia melalui relasi atau transformasi. Bedakan dengan jelas:
    - **Belum diatur** untuk field opsional yang memang belum diisi;
    - **Tidak tersedia** untuk field yang memang tidak dikirim backend;
    - **Kosong** untuk daftar tanpa data;
    - **Gagal memuat** untuk error jaringan/server.
- Jangan menampilkan kolom status yang tidak ada di payload; turunkan status hanya dari field yang jelas (`revoked`, `is_active`, dll.) dan dokumentasikan aturannya.
- Format tanggal, uang, angka, boolean, dan status secara konsisten; gunakan label manusiawi di halaman detail, bukan dump key mentah.
- Filter UI wajib memakai parameter yang diterima backend. Jangan menampilkan filter yang diabaikan. Jika backend belum mendukung filter, jangan tampilkan kontrol palsu; buat task backend terpisah.
- **Filter ringkas data operasional:** resource data operasional yang didukung backend (misalnya tagihan, pembayaran, transaksi, log bank) wajib memakai pola filter ringkas: satu kriteria (select kriteria + input nilai) ditambah filter opsi/status bila tersedia. Gunakan whitelist kriteria, pertahankan query legacy, petakan ke parameter backend yang benar, dan jangan pernah meneruskan `filter_field`/`filter_value` ke backend. Selected state dan nilai input wajib persist setelah submit; Reset mengembalikan default; query string terbawa ke pagination.
- **Filter multi-field:** halaman list dengan kebutuhan domain berbeda (misalnya audit log dengan rentang tanggal, notify log dengan event/endpoint, atau konfigurasi dengan beberapa relasi) tetap memakai field domainnya, tetapi wrapper card, grid responsif, tombol `Filter`/`Reset`, spacing, dan selected state wajib konsisten memakai komponen filter bersama.
- **Status badge:** status wajib ditampilkan sebagai label manusiawi melalui pemetaan terpusat (`UiValue::statusLabel`) dan komponen badge bersama; jangan menampilkan enum mentah seperti `active`, `pending`, atau `failed` di UI. Warna badge mengikuti mapping status terpusat.
- **Fallback semantik:** jangan memakai `-` atau `—` untuk field kosong. Gunakan label sesuai konteks (`Belum diatur`, `Belum diisi`, `Belum diaktifkan`, atau `Tidak tersedia`).
- **Konteks otomatis pada form:** konteks yang diturunkan otomatis dari profil/tenant (misalnya referral client atau organisasi) wajib ditampilkan sebagai ringkasan manusiawi di luar input form, seperti nama/client dan kode referal. Jangan menampilkan ID internal mentah atau UUID di dalam field readonly portal. Jangan merender field readonly yang tidak dikirim dan tidak dapat diubah; bila ID teknis benar-benar diperlukan untuk operasional, tempatkan terpisah di bagian Informasi Teknis/admin.
- **Helper, error, dan data referensi kosong:** field yang memiliki helper atau error wajib menghubungkan `aria-describedby` ke ID helper/error terkait dan mempertahankan `old()` saat validasi gagal. Gunakan placeholder/helper singkat yang menjelaskan maksud field. Jika data referensi wajib kosong, tampilkan alert yang jelas dan cegah submit dengan menonaktifkan tombol beserta alasan yang terbaca; validasi server tetap menjadi kontrol utama.
- Pertahankan redaksi field sensitif dan jangan menambah akses data di frontend.
- **Kebijakan `.table-responsive`:** jangan membungkus tabel ringkas di dalam card (misalnya tabel perbandingan 3 kolom) dengan `.table-responsive` tanpa kebutuhan nyata. `.table-responsive` hanya dipakai untuk tabel lebar yang memang membutuhkan scroll horizontal; pastikan tidak menimbulkan scroll vertikal yang tidak disengaja.
- **Overflow & pembungkusan teks tabel:** tabel ringkas di dalam card wajib memakai `w-100` dan header/sel memakai `text-wrap` + `text-break` (termasuk `<pre>` JSON) agar nilai panjang seperti email, UUID, URL, atau JSON tidak mendorong lebar tabel. Tema Able Pro menetapkan `.table td, .table th { white-space: nowrap; }`, sehingga `text-break` saja tidak cukup; `text-wrap` diperlukan untuk mengizinkan pembungkusan baris. Tabel ringkas harus muat di desktop maupun mobile tanpa scroll horizontal/vertikal yang tidak disengaja.
- **Nama aksesibel tabel:** gunakan `aria-label` pada `<table>` atau `<caption>` yang tidak menambah tinggi layout. Hindari `<caption class="visually-hidden">` di dalam `.table-responsive`: aturan Bootstrap `.visually-hidden:not(caption)` tidak memberi `position: absolute` pada caption, sehingga caption tetap memakan tinggi 1px dan dapat memicu scrollbar vertikal karena `.table-responsive` (`overflow-x: auto`) membuat `overflow-y` efektif menjadi `auto`. Jika tetap memakai `<caption>`, pastikan caption tidak mengambil ruang layout (misalnya kombinasi kelas posisi absolut) atau gunakan `aria-label`.
- **Verifikasi overflow tabel:** cek desktop dan mobile (≤390px) dengan `scrollWidth <= clientWidth` dan `scrollHeight <= clientHeight` pada tabel dan card terkait; pastikan tidak ada script tema/SimpleBar yang membungkus tabel dan menyebabkan scrollbar, serta tidak ada error console baru.
- **Pagination responsif:** navigasi halaman dengan banyak halaman wajib memakai kontrol ringkas di mobile (`Sebelumnya` / `Halaman X dari Y` / `Berikutnya`) dan membatasi jumlah link nomor halaman di desktop (misalnya `onEachSide(1)`); daftar nomor halaman tidak boleh menyebabkan overflow horizontal. Pertahankan query string filter, `aria-current="page"` pada halaman aktif, dan `aria-disabled="true"` pada tombol nonaktif. Verifikasi `scrollWidth <= clientWidth` pada desktop/mobile serta navigasi prev/next tetap berfungsi.
- **Tombol pagination mobile:** kontrol `Sebelumnya`/`Berikutnya` pada pagination mobile wajib memakai kelas tombol Bootstrap (`btn btn-sm btn-outline-secondary`), bukan `.page-link` di luar `ul.pagination` yang kehilangan padding, border, dan background. Link aktif tetap memakai `<a>` dengan `href`, `rel`, dan `aria-label`; state nonaktif memakai `<span>` dengan kelas `disabled` dan `aria-disabled="true"`. Pastikan target sentuh memadai dan tidak menimbulkan overflow pada viewport ≤390px.
- **Kontrol jumlah baris per halaman (`per_page`):** `per_page` adalah preferensi kepadatan tampilan tabel, bukan filter data. Jangan mencampurnya ke dalam form filter/card filter. Tempatkan kontrol pada toolbar/card header tabel **di atas tabel** agar terlihat sebelum pengguna membaca atau scroll tabel panjang, termasuk di mobile; hindari penempatan di bawah pagination karena tidak mudah ditemukan pada tabel panjang. Gunakan native `<select>` untuk daftar opsi pendek dengan label eksplisit `Baris per halaman` dan `for` yang terhubung; opsi dapat berupa `10`, `25`, `50`, atau `100 baris` sesuai dukungan backend. Di desktop kontrol dapat rata kanan toolbar; di mobile boleh wrap ke baris berikutnya asalkan tetap berada sebelum tabel, target sentuh memadai, dan tidak overflow.
- **Interaksi `per_page`:** perubahan nilai wajib memicu submit otomatis melalui modul JavaScript terpusat/progressive enhancement (bukan inline script dan aman CSP), mempertahankan filter/query aktif, dan menghapus atau mereset parameter halaman ke halaman 1. Sediakan fallback tombol `Terapkan`/submit yang tetap berfungsi tanpa JavaScript; tombol fallback boleh disembunyikan setelah enhancement aktif. Saat pengguna mengirim form filter, `per_page` aktif wajib dipertahankan agar tidak reset ke default. Backend wajib memvalidasi `per_page` dengan whitelist dan batas maksimum; nilai tidak valid diabaikan atau dikembalikan ke default yang terdokumentasi. Jangan menampilkan kontrol jika backend belum mendukung. Selected state persist dari query string, URL dapat dibagikan, dan ringkasan `Menampilkan X–Y dari Z data` serta pagination memakai query string yang sama. Verifikasi desktop/mobile: kontrol berada sebelum tabel, `scrollWidth <= clientWidth`, perubahan `per_page` membawa filter aktif dan mereset halaman ke 1, fallback tanpa JS berfungsi, serta aksesibilitas label/keyboard benar.

### 11. Field perubahan dan unggah file (opsional)

Modul ini hanya diterapkan bila proyek memiliki workflow pengajuan perubahan/upload.

- Field yang berbeda dari data kanonis ditandai badge teks “Diubah” dan atribut data; jangan hanya mengandalkan warna.
- Saat aksi validasi dikirim, berikan highlight field berubah dan ringkasan di live region; sediakan fallback render ulang dari server tanpa JavaScript. Hormati `prefers-reduced-motion`.
- Pesan prasyarat menyebut seluruh lampiran wajib yang kurang dengan label manusiawi, bukan kode slot internal; sertakan tautan/anchor ke bagian dokumen.
- Pastikan tombol native `::file-selector-button` dapat diklik langsung dan form unggah memberi feedback in-page `role="alert"` untuk field wajib kosong/gagal validasi. Jangan menampilkan state sukses palsu setelah respons gagal.
- Verifikasi: klik kirim dengan lampiran kurang (highlight + ringkasan bertahan setelah reload dan tanpa JS), file chooser terbuka, unggah kosong/tidak valid menampilkan error yang dapat ditindaklanjuti, tombol dipulihkan, tanpa overflow/console error.

### 12. Logo, favicon, dan apple touch icon

- Sumber referensi logo berada di `.ai/guidelines/ui-development/template/logo/`. Salin file yang dibutuhkan ke `public/assets/images/logo/` pada setiap proyek; jangan merujuk path `.ai/guidelines/ui-development/template/logo/` dari halaman runtime atau email.
- Gunakan file template sesuai perannya:
    - `logo_umj.png` → logo image (`img`) untuk sidebar, halaman auth, dan header email.
    - `favicon-umj.svg` → favicon SVG (`<link rel="icon" type="image/svg+xml">`).
    - `favicon-umj.png` → favicon PNG fallback (`sizes="71x72"`).
    - `favicon-umj.ico` → favicon ICO fallback untuk klien lama.
    - `apple-touch-icon-umj.png` → apple touch icon (`<link rel="apple-touch-icon" sizes="177x180">`).
- Muat semua asset logo dan icon melalui `asset('assets/images/logo/...')`; untuk email gunakan URL absolut yang dihasilkan `asset()` agar dapat diakses email client.
- Jangan mencampur logo demo Able Pro dengan logo proyek. Jika proyek memakai logo sendiri, ganti file template dengan tetap mempertahankan peran dan penamaan yang konsisten (`img`, `favicon`, `apple-touch-icon`).
- Logo `img` wajib memiliki `alt` yang bermakna; gunakan `alt=""` hanya bila logo benar-benar dekoratif dan teks brand sudah tersedia di sekitarnya. Favicon dan apple touch icon tidak memerlukan `alt`.
- Pastikan logo memiliki kontras yang cukup pada tema light dan dark. Untuk email, jangan mengandalkan CSS filter atau varian SVG; gunakan PNG transparan yang kontras terhadap card putih.
- Verifikasi: path asset tersedia di `public/assets/images/logo/`, head layout memuat favicon SVG/PNG/ICO dan apple touch icon, logo tampil tanpa overflow di desktop/mobile, dan tidak ada referensi path template pada HTML runtime.

## Referensi plugin dan komponen khusus

Adaptasikan markup dan inisialisasi demo ke Blade; pastikan plugin memang tersedia pada asset/layout aplikasi sebelum digunakan.

| Kebutuhan | Demo referensi tersalin | Panduan |
| --- | --- | --- |
| Input tanggal | [`form2_datepicker.html`](template/able-pro/forms/form2_datepicker.html) | Utamakan datepicker Able Pro; input browser biasa dapat dipakai bila sesuai kebutuhan dan konsistensi aplikasi. Validasi server tetap wajib. |
| Input waktu | [`form2_timepicker.html`](template/able-pro/forms/form2_timepicker.html) | Gunakan pola timepicker demo hanya bila kebutuhan memerlukannya dan plugin tersedia. |
| Select searchable | [`form2_choices.html`](template/able-pro/forms/form2_choices.html) | Gunakan pendekatan hybrid sesuai bagian 9. |
| Input mask | [`form2_inputmask.html`](template/able-pro/forms/form2_inputmask.html) | Gunakan untuk format input terstruktur; mask browser tidak menggantikan validasi server. |
| Validasi form | [`form-validation.html`](template/able-pro/forms/form-validation.html) | Ikuti pola feedback theme, hubungkan pesan dengan field, dan pertahankan validasi Laravel. |
| Chart | [`chart-apex.html`](template/able-pro/chart/chart-apex.html) | Gunakan ApexCharts hanya bila data backend dan plugin tersedia; tangani kondisi tanpa data/gagal memuat. |
| Upload file | [`file-upload.html`](template/able-pro/forms/file-upload.html) | Adaptasikan interaksi yang diperlukan; tipe, ukuran, otorisasi, dan penyimpanan tetap divalidasi di server. |
| Rich text | [`form2_tinymce.html`](template/able-pro/forms/form2_tinymce.html) | Gunakan hanya untuk kebutuhan formatting; jangan memakai editor rich text untuk teks biasa. |
| Alert/notifikasi interaktif | [`ac_notification.html`](template/able-pro/elements/ac_notification.html) | Auto-close adalah default dengan waktu baca wajar; gunakan notifikasi persisten hanya bila konteks mengharuskan. |
| Icon navigasi/header | [`template/app.blade.php`](template/app.blade.php) | Ikuti keluarga, ukuran, dan gaya icon shell Able Pro yang sudah dipakai; jangan mencampur set tanpa alasan. |
| Icon pada form | [`icon-tabler.html`](template/able-pro/elements/icon-tabler.html) | Gunakan Tabler Icons untuk icon di dalam/terkait kontrol form dengan ukuran dan alignment konsisten. |

Daftar ini adalah referensi, bukan instruksi menambahkan plugin/dependency baru. Periksa `package.json`, asset yang ada, dan layout terlebih dahulu.

## Modul kondisional: email transaksional

Hanya diterapkan bila proyek mengirim email transaksional. Pedoman ini mengadaptasi token Able Pro ke batasan email client; jangan menyalin CSS web atau memuat asset web sebagai satu-satunya sumber tampilan.

- Template email memakai layout bersama `resources/views/emails/layout.blade.php` melalui `@extends('emails.layout')`; jangan menduplikasi kerangka email di setiap template.
- Gunakan markup email-safe: table layout dengan `role="presentation"`, lebar maksimal `600px`, `lang="id"`, meta charset/viewport, `title`, preheader tersembunyi, dan CSS utama inline. Media query kecil di `<head>` boleh dipakai untuk responsive; jangan memuat external stylesheet, CSS variable, flexbox/grid, JavaScript, atau CDN.
- Token visual Able Pro untuk email: background halaman `#f8f9fa`, card `#ffffff`, border `#e6eaf0`, teks utama `#131920`, teks muted `#5b6b79`, primary/CTA `#4680ff`, radius `8–12px`, dan font stack `Inter, 'Segoe UI', Arial, sans-serif` (font eksternal tidak diandalkan).
- Logo email memakai `logo_umj.png` dari `public/assets/images/logo/` melalui `asset()` absolut dan memiliki alt teks brand. Jangan memakai SVG sebagai satu-satunya logo email.
- Setiap email memiliki satu aksi utama yang jelas: tombol CTA biru dan fallback URL teks agar tetap dapat dibuka bila tombol diblokir. Email informasi/keamanan tanpa aksi tidak perlu menampilkan tombol.
- Kode OTP ditampilkan pada box terpisah dengan font monospace, ukuran besar, dan letter-spacing; jangan mencampur kode dengan tautan aksi.
- Sertakan masa berlaku, pesan keamanan yang relevan dalam info/warning box, dan footer “email otomatis, mohon tidak membalas”. Jangan menambahkan tautan mati seperti unsubscribe/preferensi atau data sensitif berlebih.
- Semua data dinamis di-escape dengan `{{ }}`, tautan email harus absolut, dan jangan merender HTML mentah dari input.
- Sediakan plain-text alternative melalui parameter `text` pada `Content` mailable dengan isi, tautan, masa berlaku, dan pesan keamanan yang setara.
- Verifikasi: render setiap mailable, periksa escaping, tautan, label CTA, preheader, URL logo, tidak ada script/CDN, ketersediaan plain text, serta tampilan desktop/mobile pada lebar 600px dan 375px.

## Modul kondisional: pusat notifikasi header

Hanya diterapkan bila proyek memiliki fitur notifikasi dan backend pendukung. Jangan merender bell, badge, dropdown, atau tautan `/notifikasi` pada proyek tanpa fitur tersebut.

- Tempatkan pusat notifikasi di header mengikuti demo Able Pro (`dropdown-notification`, `dropdown-menu-end pc-h-dropdown`, `pc-h-badge`, ikon `#custom-notification`), bukan item sidebar.
- Trigger memiliki `aria-label` yang menyebut jumlah belum dibaca, `aria-haspopup`, `aria-controls`, `aria-expanded`; badge dekoratif `aria-hidden="true"`, perubahan jumlah diumumkan lewat live region; dropdown keyboard-accessible dan tidak overflow di mobile.
- Tampilkan maksimal 5–10 notifikasi terbaru: judul, pesan teks aman, waktu, penanda belum dibaca, aksi buka, form **Tandai semua dibaca** (POST + CSRF), empty state, dan tautan ke halaman penuh notifikasi (gunakan named route proyek).
- Tampilkan hanya untuk pengguna terautentikasi dengan konteks aktif; jangan merender tautan yang akan ditolak/redirect.
- JSON feed + SSE/polling adalah progressive enhancement opsional sesuai skala proyek; stream hanya sinyal minimal dan data diambil dari feed JSON. Jangan merender data notifikasi sebagai HTML mentah.
- Validasi server-side, scope `$user->notifications()`, POST + CSRF, dan otorisasi target wajib; SSE/feed memakai autentikasi dan konteks yang sama.
- Verifikasi: bell/badge/empty state/scroll mobile, keyboard/Escape, buka notifikasi, tandai semua dibaca, fallback polling/tanpa JS, dan tidak ada kebocoran notifikasi antar-pengguna.

## Prosedur slicing halaman

1. Tentukan route bernama, view, data backend, interaksi, authorization, dan scope unit.
2. Audit kontrak payload/API dan relasi data sebelum menentukan kolom/filter.
3. Cari demo Able Pro terdekat di `template/able-pro/`; periksa layout, component, asset, dan halaman sejenis dalam repo.
4. Ambil hanya struktur komponen yang diperlukan; jangan menyalin halaman demo secara utuh.
5. Pastikan asset yang dipakai sudah disalin ke `public/assets` dan dimuat melalui `asset()`.
6. Gunakan `route('nama-route')` untuk tautan internal dan data controller/model untuk konten runtime.
7. Pertahankan perilaku responsive Able Pro, bahasa/locale aplikasi, progressive enhancement, dan aksesibilitas dasar.
8. Jalankan `php artisan view:cache`, build asset, dan test terkait sebelum menyatakan perubahan UI selesai.

## Asset dan dependency

- Asset di `.ai/guidelines/ui-development/template/` hanya untuk referensi; jangan merujuknya dari halaman runtime.
- Salin hanya asset runtime yang benar-benar dipakai ke `public/assets/` dan catat manifest/alasannya di Decision Register proyek. Jangan menyalin seluruh demo/plugin yang tidak digunakan.
- Untuk logo proyek, salin set yang direkomendasikan dari `.ai/guidelines/ui-development/template/logo/` ke `public/assets/images/logo/` sesuai bagian 12.
- Jangan memakai URL relatif untuk asset runtime atau CDN.
- Jangan menambahkan CSS inline untuk menggantikan styling theme. Styling tambahan dibatasi pada kebutuhan yang tidak dapat dipenuhi theme dan mengikuti pola asset aplikasi.
- Jangan menambahkan Tailwind, Bootstrap versi lain, AdminLTE, CoreUI, framework UI, library, atau dependency frontend lain tanpa kebutuhan teknis jelas dan persetujuan.
- Hormati lisensi serta batas penggunaan asset Able Pro.

## Pengecualian komponen

Komponen di luar Able Pro hanya diperbolehkan bila kebutuhan bisnis, integrasi, aksesibilitas, atau keamanan tidak dapat dipenuhi komponen bawaan setelah konfigurasi wajar. Sebelum membuatnya:

1. Catat demo/komponen dan asset yang sudah diperiksa.
2. Jelaskan alasan ketidakcukupan komponen bawaan serta cakupan pengecualian.
3. Pertahankan visual, warna, tipografi, spacing, responsivitas, dan pola interaksi Able Pro.
4. Buat component/partial sekecil dan sereusable mungkin.
5. Dokumentasikan alasan serta dampaknya pada perubahan/review. Pengecualian tidak mengizinkan layout global baru.

## Interaksi, aksesibilitas, dan keamanan

- Pertahankan validasi server-side, CSRF, serta method spoofing `PUT`/`PATCH`/`DELETE` sesuai operasi form.
- Tampilkan label, nilai lama yang relevan, state invalid, dan error yang terhubung dengan field.
- Gunakan pola AJAX/tab/tabel interaktif hanya bila sesuai modul dan terintegrasi dengan theme; uji sukses, error, loading, serta penutupan/redirect yang terkait.
- Navigasi/menu dapat mengikuti permission dan konteks, tetapi bukan kontrol keamanan. Authorization, akses record, dan scope unit wajib ditegakkan backend.
- Gunakan markup semantik, label jelas, teks alternatif sesuai, dan kontrol keyboard-accessible bila relevan.
- Jangan mengubah shell atau perilaku responsive theme tanpa persetujuan.

## Form interaktif dan AJAX

- Submit form biasa adalah perilaku default. Gunakan AJAX secara selektif dan opt-in hanya untuk form yang memang memerlukan interaksi; jangan mencegat submit semua form secara global.
- Terapkan progressive enhancement: bila JavaScript tidak tersedia atau handler gagal diinisialisasi, form tetap dapat dikirim melalui `action` dan `method` normal.
- Handler reusable harus kecil dan fokus pada lifecycle request serta feedback form. Jangan membangun framework AJAX generik atau mengubah form lain yang tidak memilih AJAX.
- Untuk form opt-in, gunakan action, method, field, CSRF token, dan method spoofing dari form yang sama. Kirim file sebagai `FormData`; biarkan browser menetapkan `Content-Type` multipart beserta boundary-nya.
- Tetapkan kontrak respons yang dapat dipahami handler: sukses 2xx; kegagalan validasi error per field dalam JSON (umumnya 422 untuk validasi Laravel); kegagalan lain status HTTP sesuai dan pesan aman. Jangan mengekspos exception, stack trace, atau detail internal.
- Petakan error hanya ke field yang ada pada form, hubungkan pesan ke field, dan tampilkan pesan umum yang aksesibel untuk error yang tidak dapat dipetakan. Jangan memasukkan pesan atau markup respons ke DOM sebagai HTML tepercaya.
- Sediakan feedback untuk loading, sukses, error validasi, error server, dan kegagalan jaringan. Saat submit berlangsung, cegah pengiriman ganda dan tampilkan spinner bersama label “Memproses…”. Pulihkan kontrol dan state relevan bila request gagal; saat sukses, redirect atau tampilkan konfirmasi sesuai alur.
- Pastikan perubahan state diketahui keyboard/screen reader; hubungkan error ke field, umumkan status lewat live region, jangan mengandalkan warna/spinner saja.
- Tampilkan progres upload hanya bila bermanfaat. Gunakan `XMLHttpRequest` bila progres transfer perlu dibaca; submit biasa tetap fallback. Progres transfer bukan bukti server selesai memvalidasi/menyimpan file.
- Gunakan `<progress>` atau indikator kustom bernama aksesibel (`role="progressbar"`, `aria-valuemin`, `aria-valuemax`, `aria-valuenow` bila dapat dihitung; indeterminat bila total tidak diketahui). Setelah transfer selesai, tampilkan state pemrosesan sampai respons server diterima.
- Validasi tipe/ukuran file, CSRF, authorization, akses record, scope unit, dan penyimpanan wajib server-side.
- Uji fallback submit biasa dan, untuk interaksi AJAX, state sukses, error validasi, error server/jaringan, loading, serta progres upload bila digunakan. Uji keyboard dan pengumuman status aksesibel.

## Decision Register / Profil UI Proyek

Setiap proyek mengisi tabel ini dan memperbaruinya bila ada keputusan UI baru. Proyek lain dapat menjadikannya referensi tanpa mewarisi fitur yang tidak dipakai.

| Keputusan | Nilai proyek |
| --- | --- |
| Shell aplikasi | ... |
| Shell auth dan versi demo | ... |
| Halaman/modus auth yang dipakai | ... |
| Metode auth yang aktif/nonaktif | ... |
| Fitur header yang aktif/nonaktif | ... |
| Modul opsional yang dipakai | ... |
| Theme settings | ... |
| Mekanisme konfirmasi | ... |
| Kebijakan select | ... |
| Aturan penyajian data tabel | ... |
| Page size / baris per halaman | ... |
| Logo, favicon, apple touch icon | ... |
| Email transaksional | ... |
| Asset yang disalin ke `public/assets` | ... |
| Pengecualian komponen | ... |

### Contoh: Dashboard Payment

| Keputusan | Nilai Dashboard Payment |
| --- | --- |
| Shell aplikasi | Able Pro vertical: sidebar + header + footer |
| Shell auth dan versi demo | `layouts.auth`, pola `auth-wrapper v1` |
| Halaman auth | Login, forgot password, reset password, code verification (MFA), verify email |
| Metode auth | Email + password + OTP email; tanpa social login, registrasi, remember me |
| Fitur header | Profil nyata, keamanan akun, logout POST, settings; tanpa search/language/notifikasi |
| Pusat notifikasi | Tidak digunakan |
| Theme settings | Light/Dark/Auto + Contrast; persist `localStorage` |
| Konfirmasi | SweetAlert2 + fallback terpusat; atribut `data-confirm-*` kanonik, alias legacy didukung |
| Select | Native default; Choices opt-in bila plugin tersedia dan daftar panjang/searchable |
| Data tabel | Kolom mengikuti payload Gateway; relasi/turunan status dipetakan; format tanggal/uang/badge; status selalu terlokalisasi; fallback semantik tanpa `-`/`—` |
| Filter | Filter ringkas kriteria + nilai + opsi/status untuk 4 resource data operasional; halaman list lain multi-field dengan card/grid/tombol bersama; query legacy didukung |
| Konteks otomatis form | Ringkasan manusiawi (nama/client + kode) di luar input; tanpa ID internal mentah/UUID di field readonly; helper/error terhubung `aria-describedby`; data referensi kosong mencegah submit |
| Page size / baris per halaman | Toolbar tabel di atas tabel; native select; auto-submit JS + fallback `Terapkan`; filter aktif dan `per_page` dipertahankan; default mengikuti backend |
| Logo, favicon, apple touch icon | `public/assets/images/logo/` dari `template/logo/`: `logo_umj.png`, `favicon-umj.svg/.png/.ico`, `apple-touch-icon-umj.png` |
| Email transaksional | Layout `emails.layout` table-based inline CSS, token Able Pro, logo lokal via `asset()`, CTA + fallback URL, plain-text alternative |
| Asset runtime | Logo UMJ, background auth v1, phosphor, customizer, icon custom, SweetAlert2 (subset yang dipakai) |
| Pengecualian komponen | Tidak ada tanpa alasan dan persetujuan |

## Checklist review UI

### Core (semua proyek)

- [ ] Halaman terautentikasi mewarisi `layouts.app`; halaman auth memakai `layouts.auth`; tidak ada shell/sidebar/header/footer duplikat.
- [ ] Shell Able Pro memakai sidebar/header/footer/container; navigasi memakai route/permission nyata, active state, `aria-current`; mobile dan keyboard berfungsi.
- [ ] Tidak ada UI mati/demo-only, menu/data/profil/tautan/tracking demo, CDN, atau dependency baru tanpa alasan/persetujuan.
- [ ] Asset runtime berasal dari `public/assets` melalui `asset()`; manifest asset tercatat.
- [ ] Logo, favicon, dan apple touch icon disalin dari `.ai/guidelines/ui-development/template/logo/` ke `public/assets/images/logo/`; head memuat favicon SVG/PNG/ICO dan apple touch icon; tidak ada path template di HTML runtime.
- [ ] Halaman auth mengikuti pola v-1 yang disepakati; hanya field/metode yang didukung backend; error/rate-limit/CSRF/loading/fallback JS benar.
- [ ] Form create/edit dengan daftar induk memiliki tombol kembali di kanan atas via `route()`, tidak duplikat di panel aksi, dan konfirmasi unsaved-change bila relevan.
- [ ] Konfirmasi memakai SweetAlert2/helper terpusat, bukan inline `confirm()`/`window.confirm()`; fallback tanpa JS, keyboard, focus return, reduced motion, conditional load.
- [ ] Panel Settings memuat Theme Mode 3 pilihan (Light/Dark/Auto) dan Contrast 2 pilihan sesuai kesepakatan; persistence `localStorage`, Auto mengikuti `prefers-color-scheme`, `role="group"`/`aria-label`/`aria-pressed` sinkron; tidak ada tooltip mati.
- [ ] Select memakai kebijakan hybrid: native default; Choices hanya opt-in sesuai threshold/kebutuhan; script kondisional `@pushOnce`; label/`aria-describedby`/`aria-required`/invalid/fokus/fallback tanpa JS terverifikasi.
- [ ] Tabel/detail memetakan field ke payload aktual; relasi di-resolve; tidak ada `-`/`—` palsu; fallback semantik; status memakai label terpusat; filter memakai parameter backend; redaksi sensitif tetap.
- [ ] Filter memakai pola ringkas untuk data operasional (kriteria + nilai + opsi/status) atau filter multi-field dengan wrapper/grid/tombol bersama; selected state persist; Reset tersedia; `filter_field`/`filter_value` tidak diteruskan ke backend; legacy query tetap didukung.
- [ ] Tabel perbandingan/tabel di dalam card tidak menimbulkan scroll horizontal/vertikal yang tidak disengaja di desktop maupun mobile; `.table-responsive` hanya dipakai bila diperlukan; nama aksesibel tabel tidak menambah tinggi layout.
- [ ] Pagination responsif: mobile memakai kontrol prev/indikator/next, daftar nomor halaman desktop dibatasi, query string filter terbawa, dan tidak menimbulkan overflow horizontal.
- [ ] Pagination mobile memakai tombol Bootstrap untuk prev/next (bukan `.page-link` tanpa styling), state disabled memakai `aria-disabled`, indikator halaman memakai `aria-current`, dan tidak overflow di mobile.
- [ ] `per_page` berada di toolbar/card header tabel di atas tabel, bukan di filter card atau di bawah pagination; kontrol terlihat sebelum tabel pada desktop/mobile, memakai native select berlabel, dan tidak overflow.
- [ ] Perubahan `per_page` mempertahankan filter aktif, mereset halaman ke 1, selected state/query string benar, mempertahankan `per_page` saat Filter dikirim, memiliki fallback tanpa JavaScript, dan backend memvalidasi whitelist/batas nilai.
- [ ] Form tidak menampilkan ID internal mentah/UUID sebagai field readonly; konteks otomatis ditampilkan sebagai ringkasan manusiawi di luar input form.
- [ ] Field memiliki label, helper, dan error yang terhubung `aria-describedby`; kondisi data referensi wajib kosong mencegah submit dan menjelaskan alasannya.
- [ ] Form mempertahankan validasi, CSRF, method spoofing, pesan error yang jelas; AJAX hanya opt-in; loading/progres aksesibel.
- [ ] Menu bukan satu-satunya kontrol akses; backend memeriksa permission dan scope.
- [ ] Responsivitas, aksesibilitas dasar, `php artisan view:cache`, build asset, dan test relevan lulus.

### Modul kondisional (centang hanya bila dipakai)

- [ ] Email transaksional memakai layout bersama, table layout inline CSS email-safe, token Able Pro, logo lokal absolut, preheader, CTA + fallback URL, info/warning box, footer, dan plain-text alternative; tidak ada script/CDN/tracking.
- [ ] Pusat notifikasi header memenuhi aturan scope user, keyboard, empty state, aksi baca POST+CSRF, fallback tanpa JS/polling/SSE, dan tidak overflow.
- [ ] Form perubahan/upload menandai field berubah, highlight/ringkasan aksesibel + fallback server, ringkasan lampiran berlabel manusiawi, tombol file dapat diklik, dan error tidak menyisakan state sukses palsu.
