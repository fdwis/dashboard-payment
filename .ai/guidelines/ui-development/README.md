# Pedoman Pengembangan UI Able Pro

## Tujuan dan cakupan

Able Pro Bootstrap 5 adalah design system utama untuk halaman dan komponen UI berbasis Laravel Blade. Pedoman ini berlaku untuk UI baru maupun perubahan UI yang sudah ada dan harus dibaca bersama `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`, task terkait, serta `AGENTS.md`.

Referensi theme yang dipakai pedoman ini:

- [`template/able-pro/`](template/able-pro/) dan [`template/assets/`](template/assets/) — salinan lengkap demo serta asset referensi Able Pro.
- [`template/assets/css/`](template/assets/css/), [`template/assets/fonts/`](template/assets/fonts/), [`template/assets/images/`](template/assets/images/), dan [`template/assets/js/`](template/assets/js/) — asset runtime Able Pro yang akan diintegrasikan pada path [`../../../public/assets/`](../../../public/assets/); gunakan path ini melalui helper `asset()` pada view.
- [`template/dashboard.blade.php`](template/dashboard.blade.php) dan [`template/app.blade.php`](template/app.blade.php) — contoh integrasi Blade dari sumber Able Pro, bukan layout yang boleh digunakan untuk mengganti shell.

> Contoh tersalin hanya untuk referensi pengembangan. Jangan menggunakannya sebagai halaman runtime atau menyalin menu, tautan, profil, data, maupun konten demo ke. Asset runtime harus tetap memakai file lokal aplikasi melalui helper `asset()`.

## Prinsip wajib

### 1. Gunakan layout global

Semua halaman admin Blade harus mewarisi `resources/views/layouts/app.blade.php` melalui `@extends('layouts.app')` dan mengisi section layout yang tersedia, terutama `content`:

```blade
@extends('layouts.app')

@section('title', 'Judul Halaman')

@section('content')
    {{-- Isi halaman --}}
@endsection
```

Pertahankan shell Able Pro yang telah digunakan aplikasi, termasuk navigasi, header, footer, dan pemuatan asset.

### 2. Jangan membuat layout admin duplikat

Jangan membuat layout alternatif atau menduplikasi shell global seperti sidebar, header/navbar, footer, theme customizer, atau kerangka styling. Variasi kecil dibuat sebagai section, component, atau partial yang tetap digunakan dari layout utama. Jangan mengganti layout global tanpa persetujuan eksplisit.

### 3. Cari dan gunakan komponen Able Pro

Sebelum membuat markup atau styling baru, periksa demo yang tersedia di `template/able-pro/`, asset referensi `template/assets/`, asset runtime aplikasi, komponen Blade yang sudah ada, dan halaman sejenis dalam `resources/views/`. Prioritaskan card/widget, button/badge, form dan validation state, table/pagination, modal/dropdown/offcanvas/alert, breadcrumb/page header, tab/accordion/list/timeline, icon, serta grid Bootstrap dan utility Able Pro.

### 4. Navigasi kembali pada halaman form/create

- Halaman form create/edit yang memiliki halaman daftar induk menampilkan tombol kembali di header kanan atas, sejajar dengan judul halaman, menggunakan pola container Able Pro/Bootstrap 5:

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

- Tombol kembali mengarah ke route daftar induk melalui helper `route()`, bukan `back()` atau JavaScript history. Untuk form riwayat pegawai, gunakan `route('pegawai.riwayat.index', [$pegawai, $type])`.
- Label menggunakan teks yang jelas, misalnya **“Kembali ke daftar”**. Jangan memakai label “Batal” untuk navigasi karena dapat tertukar dengan aksi berisiko seperti **“Batalkan koreksi”**.
- Tombol kembali di header adalah navigasi halaman, bukan aksi workflow. Jangan menduplikasi tombol yang sama di panel aksi workflow di bagian bawah halaman. Panel `#riwayat-actions` tetap khusus untuk aksi workflow dan status terkait.
- Jika form memiliki perubahan field yang belum disimpan, tombol kembali wajib membawa atribut konfirmasi yang sama dengan form:
  `data-unsaved-source="riwayat-form" data-unsaved-confirm data-unsaved-message="..."`.
  Tanpa JavaScript, link tetap berfungsi sebagai navigasi biasa dan halaman tetap menampilkan instruksi statis bahwa perubahan field harus disimpan terlebih dahulu.
- Tombol harus berupa elemen `<a>`, memiliki teks yang dapat dibaca screen reader, dapat diakses keyboard, tetap terlihat rapi pada mobile dengan `flex-wrap`/`gap`, dan tidak memerlukan CSS inline atau dependency baru.

### 5. Konfirmasi tindakan dengan SweetAlert2

- Gunakan SweetAlert2 yang sudah tersedia di `public/assets/js/plugins/sweetalert2.all.min.js`; jangan menambah dependency baru, CDN, atau menyalin script demo secara utuh.
- Konfirmasi interaktif dipakai untuk tindakan destruktif, irreversibel, pembatalan berisiko, atau meninggalkan form dengan perubahan belum disimpan.
- Jangan memakai SweetAlert untuk notifikasi sukses, error validasi field, atau informasi rutin; gunakan komponen alert/toast aplikasi.
- Jangan menulis `onsubmit="return confirm(...)"` atau `window.confirm(...)` pada kode baru. Gunakan kontrak atribut `data-confirm-*` dan helper `Swal2.confirm()`.
- Kontrak atribut pada form/link:
    - `data-confirm-title` — judul dialog.
    - `data-confirm-message` — pesan utama.
    - `data-confirm-confirm-label` — label tombol konfirmasi, misalnya “Hapus draft” atau “Batalkan koreksi”.
    - `data-confirm-cancel-label` — default “Batal”.
    - `data-confirm-variant` — `danger`, `warning`, atau `primary`; menentukan ikon dan class tombol (`btn-danger` / `btn-primary`).
    - Atribut `data-unsaved-source`, `data-unsaved-confirm`, dan `data-unsaved-message` tetap dipakai untuk form dengan perubahan belum disimpan; atribut `data-unsaved-title`, `data-unsaved-confirm-label`, dan `data-unsaved-cancel-label` dapat dipakai untuk menyesuaikan dialog perubahan belum disimpan.
- Tampilan dialog mengikuti Able Pro/Bootstrap 5: `buttonsStyling: false`, tombol memakai `btn`, `reverseButtons: true`, ikon `warning` untuk tindakan destruktif, dan `focusCancel: true` pada konfirmasi berisiko.
- Konten pengguna dirender sebagai teks, bukan `html`, kecuali konten statis yang sudah tepercaya. Jangan memasukkan pesan dari request pengguna sebagai HTML.
- Dialog konfirmasi tidak boleh auto-close. Perubahan state dan pengiriman form hanya terjadi setelah pengguna menekan tombol konfirmasi; tombol batal, Escape, dan penutupan dialog dianggap membatalkan.
- Kembalikan fokus ke elemen pemicu setelah dialog ditutup. Pastikan label tombol dapat dibaca screen reader dan dialog dapat dioperasikan dengan keyboard.
- Hormati `prefers-reduced-motion`: matikan animasi popup/transisi saat preferensi tersebut aktif.
- Progressive enhancement: tanpa JavaScript, form/link tetap berjalan normal tanpa konfirmasi; validasi, CSRF, method spoofing, otorisasi, dan pemeriksaan server tetap menjadi kontrol utama. Sediakan fallback `window.confirm` bila SweetAlert2 gagal dimuat.
- SweetAlert2 hanya dimuat pada halaman yang memakai konfirmasi, melalui komponen/partial script reusable yang memakai `@pushOnce`, bukan ditambahkan ke semua halaman tanpa kebutuhan.
- Setelah konfirmasi, gunakan mekanisme submit/loading form yang sudah ada. Loading tidak boleh aktif selama dialog masih terbuka dan pengiriman ganda harus dicegah.
- Konfirmasi UI bukan kontrol keamanan; jangan mengandalkan dialog untuk menggantikan pemeriksaan authorization atau validasi backend.

### 6. Tombol pengaturan tampilan (Theme Mode dan Theme Contrast)

Panel pengaturan tampilan global (`#offcanvas_pc_layout` di `resources/views/layouts/app.blade.php`) harus mengikuti demo Able Pro pada [`layout-horizontal.html`](template/able-pro/demo/layout-horizontal.html) bagian `#offcanvas_pc_layout`, dengan penyesuaian persistence dan aksesibilitas berikut:

- **Theme Mode** memiliki **3 pilihan** dalam `.row.theme-color.theme-layout` dengan kolom `col-4`, dibungkus `.pc-dark`, dan subjudul **“Choose light or dark mode or Auto”**:
    - **Light** — `data-value="true"`, `onclick="layout_change('light')"`, icon `<svg class="pc-icon text-warning">` dengan `#custom-sun-1`, `title="Light"`, `aria-label="Light mode"`.
    - **Dark** — `data-value="false"`, `onclick="layout_change('dark')"`, icon `#custom-moon`, `title="Dark"`, `aria-label="Dark mode"`.
    - **Auto** — `data-value="default"`, `onclick="layout_change_default()"`, icon `<span class="pc-lay-icon d-flex align-items-center justify-content-center"><i class="ph-duotone ph-cpu"></i></span>`, `title` yang menjelaskan preferensi skema warna sistem operasi, `aria-label="Auto mode"`.
- **Theme Contrast** tetap memiliki **2 pilihan** dalam `.row.theme-contrast` dengan kolom `col-6`: `data-value="true"` (`#custom-mask`, aktif saat `data-pc-theme_contrast="true"`) dan `data-value="false"` (`#custom-mask-1-outline`, aktif default saat `"false"`). Pertahankan `setThemeContrast()` yang sudah mem-persist `localStorage.theme_contrast` dan menyinkronkan state; jangan menggantinya dengan `layout_theme_contrast_change()` demo mentah yang tidak menyimpan preferensi.
- **Grup dan state aksesibel:** setiap grup tombol memakai `role="group"` dengan `aria-label` yang jelas (`Theme Mode`, `Theme Contrast`), setiap tombol memiliki `aria-label` dan `aria-pressed` yang disinkronkan dengan class `active`. Jangan mengandalkan warna/border saja untuk menandai pilihan aktif.
- **Persistensi Theme Mode:** `localStorage.theme` menyimpan `light` (Light), `dark` (Dark), atau `default` (Auto). Saat halaman dimuat, `light`/`dark` diterapkan langsung, sedangkan `default` mengikuti `prefers-color-scheme` dan bereaksi terhadap perubahan preferensi sistem **hanya selama mode Auto aktif**. Handler klik wajib membaca `data-value` dari tombol (`event.currentTarget` atau `closest('.theme-layout .btn')`), bukan `event.target`, agar klik pada `<svg>`, `<use>`, atau `<i>` di dalam tombol tidak salah menyimpan tema.
- **Tooltip:** atribut `title` + `aria-label` adalah baseline yang wajib. Jangan menambahkan `data-bs-toggle="tooltip"` tanpa inisialisasi Bootstrap Tooltip yang benar; aplikasi saat ini tidak menginisialisasi tooltip global. Bila tooltip Bootstrap diinginkan, inisialisasi secara scoped untuk tombol panel settings dan pastikan tetap berfungsi dengan keyboard serta tidak menambah dependency/CDN baru.
- **Cakupan panel:** jangan menambahkan blok demo lain (`Custom Theme`, `Theme layout`, `Sidebar Caption`, `Layout Width`, dll.) ke panel aplikasi tanpa kebutuhan dan persetujuan eksplisit.
- **Verifikasi:** uji klik Light/Dark/Auto melalui UI nyata (termasuk klik pada icon), reload untuk memastikan pilihan bertahan, emulasi `prefers-color-scheme` untuk mode Auto, klik Contrast on/off beserta reload, sinkronisasi `aria-pressed`/class `active`, navigasi keyboard, dan ketiadaan overflow pada desktop maupun mobile.

### 7. Penggunaan select: native vs Choices.js (hybrid)

- **Default native:** gunakan `<select class="form-select">` untuk opsi sedikit/sederhana, daftar statis pendek, dan semua select cascade/dinamis yang belum terintegrasi dengan Choices. Native select mempertahankan picker OS mobile, aksesibilitas bawaan, tanpa layout shift, dan tetap berfungsi tanpa JavaScript.
- **Choices.js hanya opt-in enhancement:** jangan memasang Choices pada semua select. Terapkan hanya untuk daftar panjang atau kebutuhan pencarian/interaksi khusus.
- **Threshold kebijakan:**
    - `<= 10` opsi: native select.
    - `11–30` opsi: native select secara default; boleh Choices hanya jika field dikonfigurasi `searchable` dengan alasan UX yang jelas.
    - `> 30` opsi: gunakan Choices, kecuali select cascade/dinamis yang belum terintegrasi.
- **Pengecualian cascade:** select wilayah `provinsi → kota → kecamatan` tetap native sampai script cascade diintegrasikan secara eksplisit dengan instance Choices (`setChoices`/sinkronisasi opsi). Jangan memasang `data-searchable-select` pada select yang opsinya diubah langsung oleh script cascade tanpa integrasi tersebut.
- **Markup wajib:** label `for`, `aria-invalid`, `aria-describedby`, dan `required` tetap berada pada `<select>` asli; tambahkan `data-searchable-select` hanya pada field yang memenuhi kebijakan. Gunakan helper kebijakan terpusat (mis. `SearchableSelectPolicy`) agar threshold/flag searchable konsisten antar form.
- **Loading script:** muat `assets/js/plugins/choices.min.js` dan `assets/js/forms/searchable-selects.js` lokal melalui `asset()` hanya dengan `@pushOnce` bila halaman memiliki minimal satu select searchable. Jangan menambahkannya ke layout global atau halaman tanpa select searchable.
- **Kontrak aksesibilitas Choices:**
    - Combobox wrapper memiliki `aria-labelledby` dari label field.
    - Search input yang menerima fokus memiliki nama aksesibel berbasis label field (mis. “Cari Unit kerja”), bukan hanya nilai terpilih.
    - `aria-describedby` dipetakan selalu, termasuk help text saat valid, bukan hanya saat invalid.
    - `required` dipetakan ke `aria-required="true"`; `disabled` dipetakan ke `aria-disabled="true"`.
    - State invalid memiliki styling visual yang sama dengan `.form-select.is-invalid`; fokus keyboard terlihat.
    - Navigasi keyboard Tab/Arrow/Enter/Escape dan clear button bekerja.
- **Kontrak visual:** tinggi/min-height, padding, border-radius, margin, fokus, invalid, disabled, dan dropdown Choices diselaraskan dengan `.form-select` Able Pro pada desktop/mobile serta tema terang/gelap.
- **Progressive enhancement:** tanpa JavaScript, select asli tetap tampil dan dapat dikirim. Validasi server, CSRF, method spoofing, otorisasi, dan scope unit tetap kontrol utama.
- **Verifikasi:** uji pencarian opsi panjang, keyboard, clear button, `aria-labelledby`/`aria-describedby`/`aria-required`, state invalid server, help text, mobile viewport tanpa overflow, fallback tanpa JS, dan pastikan halaman tanpa select searchable tidak memuat script Choices.

### 8. Pusat notifikasi header

- Tempatkan pusat notifikasi pada header mengikuti demo Able Pro (`dropdown-notification`, `dropdown-menu-end pc-h-dropdown`, `pc-h-badge`, ikon `#custom-notification`), bukan sebagai item menu di sidebar.
- Trigger notifikasi wajib memiliki `aria-label` yang menyebut jumlah belum dibaca, `aria-haspopup`, `aria-controls`, dan `aria-expanded`; badge dekoratif memakai `aria-hidden="true"`, sedangkan perubahan jumlah diumumkan lewat live region. Dropdown harus dapat dioperasikan dengan keyboard dan tidak overflow di mobile.
- Header menampilkan maksimal 5–10 notifikasi terbaru, judul, pesan teks aman, waktu, penanda belum dibaca, aksi buka, tombol/form **Tandai semua dibaca** (POST + CSRF), empty state, dan tautan **Lihat semua notifikasi** ke halaman penuh `/notifikasi`. Jangan menduplikasi item Notifikasi di sidebar.
- Tampilkan pusat notifikasi hanya untuk pengguna terautentikasi dengan konteks aktif; jangan merender tautan yang akan langsung ditolak/redirect.
- Gunakan JSON feed + SSE sebagai progressive enhancement: stream hanya mengirim sinyal minimal, data diambil dari feed JSON; sediakan fallback polling dan pastikan tanpa JavaScript dropdown/form/halaman penuh tetap berfungsi. Jangan merender data notifikasi sebagai HTML mentah.
- Validasi server-side, scope `$user->notifications()`, POST + CSRF untuk aksi baca, dan otorisasi target tetap wajib; SSE/feed memakai autentikasi dan konteks yang sama dengan halaman notifikasi.
- Verifikasi: bell/badge/empty state/scroll mobile, keyboard/Escape, buka notifikasi, tandai semua dibaca, pembaruan lintas tab via SSE, fallback polling/tanpa JS, dan tidak ada kebocoran notifikasi antar-pengguna.

### 9. Field perubahan dan unggah file

- Pada form pengajuan perubahan, field yang berbeda dari data kanonis ditandai badge teks “Diubah” dan atribut data yang dapat dibaca script; jangan hanya mengandalkan warna atau highlight kosmetik.
- Saat aksi **Kirim untuk validasi** ditekan, berikan highlight langsung pada field yang diubah beserta ringkasan di live region; setelah respons gagal/redirect, render ulang state highlight dan ringkasan dari server agar tetap berfungsi tanpa JavaScript. Hormati `prefers-reduced-motion` saat scroll/transisi.
- Pesan prasyarat harus menyebut seluruh lampiran wajib yang kurang dengan label manusiawi (mis. KTP, Kartu Keluarga), bukan kode slot internal; sertakan tautan/anchor ke bagian dokumen dan keterangan tekstual pada field terkait.
- Pastikan tombol native `::file-selector-button` dapat diklik langsung (tidak terkena `pointer-events: none`), dan form unggah memberi feedback in-page `role="alert"` untuk field wajib yang kosong atau gagal validasi. Jangan biarkan teks progres sukses (“File terkirim…” / “Menunggu validasi…”) tampil setelah respons gagal.
- Verifikasi: klik Kirim untuk validasi dengan lampiran kurang (highlight + ringkasan bertahan setelah reload dan tanpa JS), file chooser terbuka dari area tombol file, unggah kosong/tidak valid menampilkan error yang dapat ditindaklanjuti, tombol dipulihkan, dan tidak ada overflow/console error desktop/mobile.

## Referensi plugin dan komponen khusus

Adaptasikan markup dan inisialisasi demo ke Blade; pastikan plugin memang tersedia pada asset/layout aplikasi sebelum digunakan.

| Kebutuhan                   | Demo referensi tersalin                                                   | Panduan                                                                                                                                                                                                                                                                                                                                                                                                          |
| --------------------------- | ------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Input tanggal               | [`form2_datepicker.html`](template/able-pro/forms/form2_datepicker.html)  | Utamakan datepicker Able Pro; input browser biasa dapat dipakai bila sesuai kebutuhan dan konsistensi aplikasi. Validasi server tetap wajib.                                                                                                                                                                                                                                                                     |
| Input waktu                 | [`form2_timepicker.html`](template/able-pro/forms/form2_timepicker.html)  | Gunakan pola timepicker demo hanya bila kebutuhan memerlukannya dan plugin tersedia.                                                                                                                                                                                                                                                                                                                             |
| Select yang dapat dicari    | [`form2_choices.html`](template/able-pro/forms/form2_choices.html)        | **Gunakan pendekatan hybrid:** native `<select class="form-select">` adalah default untuk opsi sedikit, statis, atau kontrol cascade. Choices.js hanya untuk daftar panjang (> 30 opsi) atau kebutuhan pencarian/interaksi khusus yang dikonfigurasi eksplisit; jangan memasang Choices pada semua select. Ikuti kontrak aksesibilitas dan styling di bagian “Penggunaan select: native vs Choices.js (hybrid)”. |
| Input mask                  | [`form2_inputmask.html`](template/able-pro/forms/form2_inputmask.html)    | Gunakan untuk format input terstruktur; mask browser tidak menggantikan validasi server.                                                                                                                                                                                                                                                                                                                         |
| Validasi form               | [`form-validation.html`](template/able-pro/forms/form-validation.html)    | Ikuti pola feedback theme, hubungkan pesan dengan field, dan pertahankan validasi Laravel.                                                                                                                                                                                                                                                                                                                       |
| Chart                       | [`chart-apex.html`](template/able-pro/chart/chart-apex.html)              | Gunakan ApexCharts hanya bila data backend dan plugin tersedia; tangani kondisi tanpa data/gagal memuat.                                                                                                                                                                                                                                                                                                         |
| Upload file                 | [`file-upload.html`](template/able-pro/forms/file-upload.html)            | Adaptasikan interaksi yang diperlukan; tipe, ukuran, otorisasi, dan penyimpanan tetap divalidasi di server.                                                                                                                                                                                                                                                                                                      |
| Rich text                   | [`form2_tinymce.html`](template/able-pro/forms/form2_tinymce.html)        | Gunakan hanya untuk kebutuhan formatting; jangan memakai editor rich text untuk teks biasa.                                                                                                                                                                                                                                                                                                                      |
| Alert/notifikasi interaktif | [`ac_notification.html`](template/able-pro/elements/ac_notification.html) | **Auto-close adalah default** dengan waktu baca yang wajar; gunakan notifikasi persisten hanya bila konteks mengharuskan.                                                                                                                                                                                                                                                                                        |
| Icon pada navigasi/header   | [`template/app.blade.php`](template/app.blade.php)                        | Ikuti keluarga, ukuran, dan gaya icon shell Able Pro yang sudah dipakai; jangan mencampur set tanpa alasan desain.                                                                                                                                                                                                                                                                                               |
| Icon pada form              | [`icon-tabler.html`](template/able-pro/elements/icon-tabler.html)         | Gunakan Tabler Icons untuk icon di dalam/terkait kontrol form dengan ukuran dan alignment konsisten.                                                                                                                                                                                                                                                                                                             |

Daftar di atas adalah referensi, bukan instruksi menambahkan plugin/dependency baru. Periksa `package.json`, asset yang ada, dan layout terlebih dahulu.

## Prosedur slicing halaman

1. Tentukan route bernama, view, data backend, interaksi, authorization, dan scope unit.
2. Cari demo Able Pro terdekat di salinan lengkap `template/able-pro/`; gunakan direktori sumber theme bila perlu memeriksa versi terbaru.
3. Periksa layout, component, asset, dan halaman sejenis dalam repo.
4. Ambil hanya struktur komponen yang diperlukan; jangan menyalin halaman demo secara utuh.
5. Gunakan `route('nama-route')` untuk tautan internal dan `asset('assets/...')` untuk asset lokal.
6. Gunakan data controller/model; jangan meninggalkan data demo/statis pada halaman yang terhubung ke fitur.
7. Pertahankan perilaku responsive Able Pro, bahasa/locale aplikasi, dan aksesibilitas dasar.
8. Jalankan `php artisan view:cache` dan test terkait sebelum menyatakan perubahan UI selesai.

## Asset dan dependency

- Asset di `.ai/guidelines/ui-development/template/` hanya untuk referensi; jangan merujuknya dari halaman runtime. Gunakan asset runtime pada `public/assets` melalui `asset()`.
- Jangan memakai URL relatif untuk asset runtime atau CDN.
- Jangan menambahkan CSS inline untuk menggantikan styling theme. Styling tambahan dibatasi pada kebutuhan yang tidak dapat dipenuhi secara wajar oleh theme dan harus mengikuti pola asset aplikasi.
- Jangan menambahkan Tailwind, Bootstrap versi lain, AdminLTE, CoreUI, framework UI, library, atau dependency frontend lain tanpa kebutuhan teknis yang jelas dan persetujuan yang sesuai.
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
- Tetapkan kontrak respons yang dapat dipahami handler: respons sukses menggunakan status HTTP 2xx; kegagalan validasi mengembalikan error per field dalam respons JSON dengan status yang sesuai (umumnya 422 pada validasi Laravel); kegagalan lain menggunakan status HTTP yang sesuai dan pesan aman. Jangan mengekspos exception, stack trace, atau detail internal kepada pengguna.
- Petakan error hanya ke field yang memang ada pada form, hubungkan pesan ke field, dan tampilkan pesan umum yang aksesibel untuk error yang tidak dapat dipetakan. Jangan memasukkan pesan atau markup respons ke DOM sebagai HTML tepercaya.
- Sediakan feedback yang terlihat untuk state loading, sukses, error validasi, error server, dan kegagalan jaringan. Saat submit berlangsung, cegah pengiriman ganda dan tampilkan spinner bersama label “Memproses…”. Pulihkan kontrol dan state yang relevan bila request gagal; saat sukses, lakukan redirect atau tampilkan konfirmasi sesuai alur form.
- Pastikan perubahan state dapat diketahui pengguna keyboard dan pembaca layar. Hubungkan error ke field, umumkan status request melalui live region yang sesuai, dan jangan mengandalkan warna atau spinner saja untuk menyampaikan status.
- Tampilkan progres upload hanya bila bermanfaat bagi pengguna. Gunakan `XMLHttpRequest` ketika progres transfer upload perlu dibaca; submit biasa tetap menjadi fallback. Progres transfer bukan bukti bahwa server sudah selesai memvalidasi atau menyimpan file.
- Gunakan elemen `<progress>` atau indikator kustom yang memiliki nama aksesibel. Untuk indikator kustom, gunakan `role="progressbar"` serta `aria-valuemin`, `aria-valuemax`, dan `aria-valuenow` ketika nilai dapat dihitung. Jika total transfer tidak diketahui, tampilkan progres indeterminat dan jangan mengarang persentase. Setelah transfer selesai, tetap tampilkan state pemrosesan sampai respons server diterima.
- Validasi tipe/ukuran file, CSRF, authorization, akses record, scope unit, dan penyimpanan tetap wajib dilakukan server-side. Validasi klien serta indikator progres hanya membantu interaksi, bukan kontrol keamanan.
- Uji fallback submit biasa dan, untuk interaksi AJAX, state sukses, error validasi, error server/jaringan, loading, serta progres upload bila digunakan. Uji pula keyboard dan pengumuman status aksesibel.

## Checklist review UI

- [ ] Halaman admin mewarisi `layouts.app` dan section yang tersedia.
- [ ] Tidak ada shell, sidebar, header/navbar, atau footer duplikat.
- [ ] Halaman form create/edit menempatkan tombol kembali di header kanan atas sesuai pola halaman daftar, mengarah ke route induk yang benar, memiliki konfirmasi perubahan belum disimpan bila relevan, dan tidak duplikat di panel aksi workflow.
- [ ] Konfirmasi tindakan memakai SweetAlert2 melalui helper/atribut `data-confirm-*`, tidak memakai `window.confirm` inline, mendukung fallback tanpa JS, keyboard, focus return, reduced motion, dan tidak memuat plugin di halaman yang tidak memerlukan.
- [ ] Panel Settings menampilkan Theme Mode 3 pilihan Light/Dark/Auto (`col-4`, `.pc-dark`, icon CPU) dan Theme Contrast 2 pilihan (`col-6`) sesuai demo; persistence `localStorage` (`theme`: `light`/`dark`/`default`, `theme_contrast`: `true`/`false`), reload, mode Auto terhadap `prefers-color-scheme`, `role="group"`, `aria-label`, `aria-pressed`, dan state `active` tersinkron; tidak ada atribut tooltip mati tanpa inisialisasi.
- [ ] Select memakai kebijakan hybrid: native untuk opsi sedikit/statis/cascade; Choices hanya untuk daftar panjang (> 30 opsi) atau kebutuhan searchable yang jelas; script dimuat kondisional via `@pushOnce`; label/`aria-describedby`/`aria-required`/state invalid/fokus dan fallback tanpa JS terverifikasi.
- [ ] Pusat notifikasi berada di header (bukan sidebar) dengan bell, badge unread aksesibel, dropdown ringkas, aksi POST + CSRF, tautan halaman penuh, fallback tanpa JS/polling, SSE user-scoped, dan tidak overflow di mobile.
- [ ] Form perubahan biodata menandai field berubah dengan badge teks, highlight aksesibel saat Kirim untuk validasi (server-side fallback, live region, reduced motion), ringkasan lampiran kurang berlabel manusiawi, tombol file dapat diklik langsung, dan error upload tidak menyisakan state sukses palsu.
- [ ] Demo/komponen Able Pro dan component repo telah diperiksa; hanya markup yang diperlukan digunakan.
- [ ] Gaya/plugin mengikuti Able Pro; pengecualian didokumentasikan.
- [ ] Asset lokal memakai `asset()` dan link internal memakai named route `route()`.
- [ ] Tidak ada konten demo, CDN, framework, atau dependency baru tanpa alasan/persetujuan.
- [ ] Form mempertahankan validasi, CSRF, method spoofing, dan pesan error yang jelas.
- [ ] AJAX hanya digunakan pada form opt-in; fallback submit biasa tetap berfungsi.
- [ ] Kontrak respons AJAX menangani sukses, error validasi per field, dan kegagalan lain tanpa mengekspos detail internal.
- [ ] Loading dan progres upload (bila digunakan) memiliki feedback visual dan aksesibel; validasi serta authorization tetap ditegakkan server-side.
- [ ] Menu bukan satu-satunya kontrol akses; backend memeriksa permission dan scope.
- [ ] Responsivitas dan aksesibilitas dasar diperiksa.
- [ ] `php artisan view:cache` dan test relevan lulus.
