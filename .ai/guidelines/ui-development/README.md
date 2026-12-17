# Panduan Pengembangan UI — Payment Gateway Dashboard

## Tujuan dan cakupan

Able Pro berbasis Bootstrap 5 adalah design system untuk halaman dan komponen UI Payment Gateway Dashboard berbasis Laravel Blade. Terapkan panduan ini pada UI baru maupun perubahan UI yang sudah ada, dengan mengikuti arsitektur dan perilaku yang telah diterapkan aplikasi.

Referensi theme dan integrasi yang tersedia di repository:

- [`template/able-pro/`](template/able-pro/) dan [`template/assets/`](template/assets/) — demo Able Pro serta asset referensi. Keduanya hanya untuk referensi pengembangan.
- [`template/dashboard.blade.php`](template/dashboard.blade.php) — contoh slicing komponen dashboard ke Blade; konten di dalamnya masih berupa demo dan bukan data aplikasi.
- [`template/app.blade.php`](template/app.blade.php) — contoh integrasi theme, bukan layout aplikasi yang boleh digunakan untuk mengganti layout utama.
- [`resources/views/layouts/app.blade.php`](../../../resources/views/layouts/app.blade.php) — layout global yang benar-benar digunakan aplikasi.
- [`public/assets/`](../../../public/assets/) — asset runtime yang tersedia di aplikasi, termasuk CSS Able Pro, font Inter, Tabler Icons, dan gambar.

> Demo dan asset di direktori guideline tidak boleh dirujuk langsung oleh halaman runtime. Jangan membawa menu, tautan, profil, data, analytics snippet, atau konten demo Able Pro ke aplikasi. Gunakan asset lokal runtime melalui helper `asset()`.

## Prinsip wajib

### 1. Gunakan layout global aplikasi

Semua halaman Blade admin harus mewarisi `resources/views/layouts/app.blade.php`:

```blade
@extends('layouts.app')

@section('title', 'Judul Halaman')

@section('content')
    {{-- Isi halaman --}}
@endsection
```

Layout saat ini menyediakan document shell, header, area konten, footer, pemuatan asset Able Pro, Vite, dan stack styles. Perlakukan implementasi layout tersebut sebagai sumber kebenaran; jangan mengasumsikan fitur shell seperti sidebar, theme customizer, atau plugin tersedia jika belum ditambahkan dan diverifikasi.

### 2. Jangan membuat layout admin duplikat

Jangan membuat layout alternatif atau menduplikasi header, footer, maupun kerangka global. Buat variasi halaman sebagai section, component, atau partial yang tetap dirender melalui layout utama. Perubahan terhadap shell global harus sesuai scope fitur dan tidak dilakukan sebagai jalan pintas untuk satu halaman.

### 3. Cari dan gunakan komponen Able Pro

Sebelum membuat markup atau styling baru, periksa demo yang relevan di `template/able-pro/`, asset referensi di `template/assets/`, asset runtime di `public/assets/`, layout, komponen Blade, serta halaman sejenis yang sudah ada. Gunakan komponen Able Pro/Bootstrap 5 yang tersedia untuk card/widget, button/badge, form dan validation state, table/pagination, modal/dropdown/offcanvas/alert, breadcrumb/page header, tab/accordion/list/timeline, icon, serta grid dan utility theme.

Ambil hanya struktur yang dibutuhkan. Adaptasikan markup demo ke named route, data backend, bahasa, authorization, asset, dan pola interaksi aplikasi. Jangan menyalin halaman demo utuh tanpa penyesuaian.

## Referensi plugin dan komponen khusus

Demo berikut adalah referensi desain dan konfigurasi, bukan bukti bahwa plugin sudah dimuat pada runtime. Sebelum menggunakan plugin, periksa file lokal, `package.json`, `resources/js/`, layout, dan pola inisialisasi yang tersedia. Jangan menambahkan CDN, plugin, atau dependency baru tanpa kebutuhan yang jelas dan persetujuan yang sesuai.

| Kebutuhan | Demo referensi | Panduan |
|---|---|---|
| Input tanggal | [`form2_datepicker.html`](template/able-pro/forms/form2_datepicker.html) | Utamakan pola datepicker Able Pro bila plugin tersedia dan kebutuhan memerlukannya. Validasi server tetap wajib. |
| Input waktu | [`form2_timepicker.html`](template/able-pro/forms/form2_timepicker.html) | Gunakan pola timepicker hanya bila kebutuhan memerlukannya dan plugin tersedia pada runtime. |
| Select yang dapat dicari | [`form2_choices.html`](template/able-pro/forms/form2_choices.html) | Gunakan Choices untuk select yang membutuhkan pencarian/interaksi tambahan, bukan untuk setiap select; pastikan asset dan inisialisasinya tersedia. |
| Input mask | [`form2_inputmask.html`](template/able-pro/forms/form2_inputmask.html) | Gunakan untuk format input terstruktur bila plugin tersedia. Mask browser tidak menggantikan validasi server. |
| Validasi form | [`form-validation.html`](template/able-pro/forms/form-validation.html) | Ikuti pola feedback theme, hubungkan error ke field, dan pertahankan validasi Laravel di server. |
| Chart | [`chart-apex.html`](template/able-pro/chart/chart-apex.html) | Gunakan ApexCharts hanya bila library tersedia dan data disediakan backend; tangani kondisi tanpa data maupun gagal memuat. |
| Upload file | [`file-upload.html`](template/able-pro/forms/file-upload.html) | Adaptasikan interaksi yang diperlukan. Validasi tipe/ukuran, authorization, dan penyimpanan harus tetap dilakukan di server. |
| Rich text | [`form2_tinymce.html`](template/able-pro/forms/form2_tinymce.html) | Gunakan editor hanya untuk kebutuhan formatting; jangan gunakan rich text editor untuk input teks biasa. Periksa ketersediaan library dan sanitasi HTML. |
| Alert/notifikasi interaktif | [`ac_notification.html`](template/able-pro/elements/ac_notification.html) | Auto-close adalah default dengan waktu baca yang wajar; notifikasi persisten hanya bila konteks mengharuskannya. |
| Icon navigasi/header | Demo Able Pro dan [`template/app.blade.php`](template/app.blade.php) | Ikuti gaya visual theme dan layout aktif aplikasi. Hindari icon atau konten navigasi demo. |
| Icon pada form | [`icon-tabler.html`](template/able-pro/elements/icon-tabler.html) | Gunakan Tabler Icons, yang asset font-nya tersedia di aplikasi, dengan ukuran dan alignment konsisten. |

Path pada tabel menunjuk ke salinan demo di repository, bukan URL runtime.

## Prosedur membuat atau mengubah halaman

1. Tentukan route bernama, view, kebutuhan data, interaksi, authorization, dan scope halaman.
2. Cari demo Able Pro terdekat di `template/able-pro/`, lalu periksa layout, komponen Blade, asset runtime, dan halaman sejenis dalam aplikasi.
3. Pastikan setiap plugin atau perilaku interaktif benar-benar tersedia pada runtime sebelum mengandalkannya.
4. Ambil hanya markup yang dibutuhkan; jangan menyalin halaman demo secara utuh atau meninggalkan konten demo.
5. Gunakan `route('nama-route')` untuk tautan internal dan `asset('assets/...')` untuk asset runtime lokal.
6. Gunakan data dari controller/model, bukan data statis, untuk halaman yang terhubung dengan backend.
7. Pertahankan responsivitas Able Pro, locale aplikasi, aksesibilitas dasar, serta validasi dan authorization.
8. Jalankan `php artisan view:cache` dan test relevan sebelum menyatakan perubahan UI selesai.

Contoh minimum:

```blade
@extends('layouts.app')

@section('title', 'Daftar Transaksi')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Daftar Transaksi</h5>
                </div>
                <div class="card-body">
                    {{-- Konten berbasis data aplikasi --}}
                </div>
            </div>
        </div>
    </div>
@endsection
```

## Asset dan dependency

- Asset di `template/` hanya untuk referensi. Asset runtime harus berasal dari `public/assets/` dan dipanggil menggunakan `asset()`.
- Jangan memakai URL relatif seperti `../assets/...` pada Blade atau merujuk file runtime ke dalam `.ai/guidelines/`.
- Layout saat ini memuat stylesheet lokal Able Pro/Inter/Tabler Icons dan entry point Vite `resources/js/app.js`. Verifikasi isi dan pola pemuatan aktual sebelum menambah perilaku JavaScript.
- Jangan menambahkan CSS inline untuk menggantikan styling theme. Styling tambahan harus minimal, mengikuti pola asset aplikasi, dan hanya digunakan bila kebutuhan tidak dapat dipenuhi theme secara wajar.
- Jangan menambahkan Tailwind, Bootstrap versi lain, AdminLTE, CoreUI, framework UI, library, atau dependency frontend lain tanpa kebutuhan teknis yang jelas dan persetujuan yang sesuai.
- Jangan menambahkan referensi CDN atau telemetry/tracking dari demo. Hormati lisensi serta batas penggunaan asset Able Pro.

## Pengecualian komponen

Komponen di luar Able Pro hanya diperbolehkan bila kebutuhan bisnis, integrasi vendor, aksesibilitas, atau keamanan tidak dapat dipenuhi komponen bawaan setelah konfigurasi yang wajar. Sebelum membuatnya:

1. Catat demo, komponen, dan asset yang sudah diperiksa.
2. Jelaskan alasan komponen bawaan tidak memadai serta cakupan pengecualian.
3. Pertahankan warna, tipografi, spacing, responsivitas, dan pola interaksi Able Pro.
4. Buat component/partial sekecil dan sereusable mungkin.
5. Dokumentasikan alasan dan dampaknya pada perubahan/review. Pengecualian tidak mengizinkan layout global baru.

## Interaksi, aksesibilitas, dan keamanan

- Pertahankan validasi server-side, CSRF, serta method spoofing `PUT`/`PATCH`/`DELETE` sesuai operasi form.
- Tampilkan label, nilai lama yang relevan, state invalid, dan pesan error yang terhubung dengan field.
- Navigasi/menu bukan kontrol keamanan. Authorization, akses record, dan pembatasan akses yang relevan harus ditegakkan backend.
- Gunakan markup semantik, label jelas, teks alternatif sesuai, serta kontrol yang dapat digunakan dengan keyboard bila relevan.
- Jangan mengubah layout global atau perilaku responsif theme tanpa scope dan alasan yang sesuai.

## Form interaktif dan AJAX

- Submit form biasa adalah perilaku default. Gunakan AJAX secara selektif dan opt-in hanya untuk form yang memang memerlukan interaksi; jangan mencegat submit semua form secara global.
- Terapkan progressive enhancement: bila JavaScript tidak tersedia atau handler gagal diinisialisasi, form tetap dapat dikirim melalui `action` dan `method` normal.
- Handler reusable harus kecil dan fokus pada lifecycle request serta feedback form. Jangan membangun framework AJAX generik atau mengubah form lain yang tidak memilih AJAX.
- Untuk form opt-in, gunakan action, method, field, CSRF token, dan method spoofing dari form yang sama. Kirim file sebagai `FormData`; biarkan browser menetapkan `Content-Type` multipart beserta boundary-nya.
- Tetapkan kontrak respons yang jelas: sukses menggunakan status HTTP 2xx; kegagalan validasi mengembalikan error per field dalam JSON dengan status yang sesuai (umumnya 422 untuk validasi Laravel); kegagalan lain menggunakan status yang sesuai dan pesan aman. Jangan mengekspos exception, stack trace, atau detail internal kepada pengguna.
- Petakan error hanya ke field yang ada pada form, hubungkan pesan ke field, dan tampilkan pesan umum yang aksesibel untuk error yang tidak dapat dipetakan. Jangan memasukkan pesan atau markup respons ke DOM sebagai HTML tepercaya.
- Sediakan feedback yang terlihat untuk state loading, sukses, error validasi, error server, dan kegagalan jaringan. Saat submit berlangsung, cegah pengiriman ganda dan tampilkan indikator beserta label “Memproses…”. Pulihkan kontrol dan state yang relevan bila request gagal; saat sukses, lakukan redirect atau tampilkan konfirmasi sesuai alur form.
- Pastikan perubahan state dapat diketahui pengguna keyboard dan pembaca layar. Hubungkan error ke field, umumkan status request melalui live region yang sesuai, dan jangan mengandalkan warna atau spinner saja.
- Tampilkan progres upload hanya bila bermanfaat. Gunakan `XMLHttpRequest` bila progres transfer perlu dibaca; submit biasa tetap menjadi fallback. Progres transfer bukan bukti bahwa server selesai memvalidasi atau menyimpan file.
- Gunakan elemen `<progress>` atau indikator kustom bernama aksesibel. Untuk indikator kustom, gunakan `role="progressbar"` serta `aria-valuemin`, `aria-valuemax`, dan `aria-valuenow` bila nilainya dapat dihitung. Jika total transfer tidak diketahui, tampilkan progres indeterminat dan jangan mengarang persentase. Setelah transfer selesai, tampilkan state pemrosesan sampai respons server diterima.
- Validasi tipe/ukuran file, CSRF, authorization, akses record, dan penyimpanan tetap wajib dilakukan server-side. Validasi klien serta indikator progres hanya membantu interaksi, bukan kontrol keamanan.
- Uji fallback submit biasa serta state sukses, error validasi, error server/jaringan, loading, dan progres upload bila digunakan. Uji pula keyboard dan pengumuman status aksesibel.

## Checklist review UI

- [ ] View admin mewarisi `layouts.app` dan menggunakan section yang tersedia.
- [ ] Tidak ada layout atau shell global duplikat.
- [ ] Demo/komponen Able Pro, komponen aplikasi, serta asset runtime sudah diperiksa; hanya markup yang diperlukan digunakan.
- [ ] Tidak ada menu, data, tautan, profil, tracking, atau konten demo yang terbawa ke runtime.
- [ ] Plugin yang digunakan tersedia dan dimuat di runtime; pengecualian theme didokumentasikan.
- [ ] Asset lokal memakai `asset()` dan tautan internal memakai named route `route()`.
- [ ] Tidak ada CDN, framework, atau dependency baru tanpa alasan/persetujuan.
- [ ] Form mempertahankan validasi, CSRF, method spoofing, dan pesan error yang jelas.
- [ ] AJAX hanya digunakan pada form opt-in; fallback submit biasa tetap berfungsi.
- [ ] Kontrak respons AJAX menangani sukses, error validasi per field, serta kegagalan lain tanpa mengekspos detail internal.
- [ ] Loading/progres upload (bila digunakan) memiliki feedback visual dan aksesibel; validasi serta authorization tetap ditegakkan server-side.
- [ ] Backend memeriksa authorization dan batas akses data; menu bukan satu-satunya kontrol akses.
- [ ] Responsivitas dan aksesibilitas dasar diperiksa.
- [ ] `php artisan view:cache` dan test relevan berhasil.
