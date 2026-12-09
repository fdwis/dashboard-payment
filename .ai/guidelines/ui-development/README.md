# Panduan Pengembangan UI — Able Pro

## Tujuan dan cakupan

Able Pro adalah design system utama untuk seluruh halaman admin Payment Gateway Dashboard yang dibuat dengan Laravel Blade. Terapkan panduan ini pada halaman dan komponen UI baru maupun perubahan UI yang sudah ada.

Salinan referensi theme tersimpan di direktori [`template/`](template/):

- [`template/able-pro/`](template/able-pro/) — demo halaman Able Pro;
- [`template/assets/`](template/assets/) — CSS, JavaScript, font, gambar, dan asset theme;
- [`template/dashboard.blade.php`](template/dashboard.blade.php) — contoh slicing UI dashboard ke Blade;
- [`template/app.blade.php`](template/app.blade.php) — contoh layout Blade utama.

> Salinan di `template/` adalah referensi pengembangan. Asset yang digunakan oleh aplikasi saat runtime harus ditempatkan/diintegrasikan ke direktori publik project sesuai struktur Laravel, lalu dirujuk melalui helper `asset()`.

## Prinsip wajib

### 1. Gunakan layout global

Semua halaman Blade admin harus mewarisi layout utama aplikasi, `resources/views/layouts/app.blade.php`:

```blade
@extends('layouts.app')

@section('title', 'Judul Halaman')

@section('content')
    {{-- Isi halaman --}}
@endsection
```

Layout utama menyediakan struktur HTML, navigasi, header, footer, theme customizer, serta pemuatan CSS, JavaScript, font, dan asset Able Pro.

### 2. Jangan membuat layout admin duplikat

Jangan membuat layout alternatif seperti `layouts/master.blade.php`, `layouts/admin.blade.php`, atau `layouts/dashboard.blade.php`, dan jangan menduplikasi sidebar, header, maupun footer. Variasi kecil harus dibuat sebagai section, component, atau partial yang tetap digunakan dari layout utama.

### 3. Cari dan gunakan komponen Able Pro

Sebelum membuat markup atau styling baru, periksa:

- `template/able-pro/` untuk demo halaman lengkap;
- `template/assets/css/` untuk class dan styling;
- `template/assets/js/` untuk plugin dan perilaku interaktif;
- `template/dashboard.blade.php` untuk contoh integrasi Blade.

Prioritaskan card/widget, button/badge, form dan validation state, table/pagination, modal/dropdown/offcanvas/alert, breadcrumb/page header, tab/accordion/list/timeline, icon yang tersedia, serta grid Bootstrap dan utility Able Pro.

## Referensi plugin dan komponen khusus

Untuk kontrol atau interaksi berikut, gunakan plugin Able Pro yang ditunjukkan pada demo terkait. Adaptasikan markup dan inisialisasinya ke Blade, dan pastikan asset/plugin yang diperlukan telah dimuat oleh layout.

| Kebutuhan | Referensi demo | Panduan penggunaan |
|---|---|---|
| Input tanggal | [`template/able-pro/forms/form2_datepicker.html`](template/able-pro/forms/form2_datepicker.html) | Gunakan datepicker Able Pro; jangan mengganti dengan input tanggal buatan sendiri tanpa kebutuhan khusus. |
| Input waktu | [`template/able-pro/forms/form2_timepicker.html`](template/able-pro/forms/form2_timepicker.html) | Gunakan plugin timepicker Able Pro dan pola konfigurasi dari demo. |
| Select | [`template/able-pro/forms/form2_choices.html`](template/able-pro/forms/form2_choices.html) | Gunakan Choices untuk select yang membutuhkan pencarian atau interaksi tambahannya; ikuti markup dan inisialisasi demo. |
| Input mask | [`template/able-pro/forms/form2_inputmask.html`](template/able-pro/forms/form2_inputmask.html) | Gunakan plugin input mask Able Pro untuk format input terstruktur. Mask di sisi browser tidak menggantikan validasi server. |
| Validasi form | [`template/able-pro/forms/form-validation.html`](template/able-pro/forms/form-validation.html) | Gunakan pola validasi dan state feedback pada demo; validasi server tetap wajib dan pesan Laravel ditampilkan dengan pola theme. |
| Chart | [`template/able-pro/chart/chart-apex.html`](template/able-pro/chart/chart-apex.html) | Gunakan ApexCharts mengikuti pola demo serta asset/plugin yang tersedia. Sediakan data dari backend dan tangani kondisi tanpa data atau gagal memuat. |
| Multiple upload | [`template/able-pro/forms/file-upload.html`](template/able-pro/forms/file-upload.html) | Gunakan contoh multiple upload pada demo, termasuk pola interaksi upload; validasi tipe dan ukuran file tetap dilakukan di server. |
| Textarea rich text | [`template/able-pro/forms/form2_tinymce.html`](template/able-pro/forms/form2_tinymce.html) | Untuk textarea yang memang memerlukan formatting khusus, gunakan TinyMCE sesuai demo. Jangan gunakan rich text editor untuk input teks biasa. |
| Alert/notifikasi interaktif | [`template/able-pro/elements/ac_notification.html`](template/able-pro/elements/ac_notification.html) | Ikuti contoh notification Able Pro; **auto-close menjadi perilaku default**. Berikan waktu baca yang wajar dan gunakan notifikasi persisten hanya bila konteks mengharuskannya. |
| Icon navigation/header | Demo Able Pro yang relevan di [`template/able-pro/`](template/able-pro/) dan layout contoh [`template/app.blade.php`](template/app.blade.php) | Pertahankan keluarga, ukuran, dan gaya icon yang digunakan oleh demo pada navigation dan header; jangan mencampur set icon tanpa alasan desain. |
| Icon pada form | [`template/able-pro/elements/icon-tabler.html`](template/able-pro/elements/icon-tabler.html) | Gunakan Tabler Icons untuk icon di dalam atau terkait kontrol form, dengan ukuran dan alignment konsisten. |

Path di tabel menunjuk pada salinan demo yang disediakan untuk referensi di repository, bukan URL runtime aplikasi.

## Prosedur membuat halaman

1. Tentukan route dan nama view Laravel.
2. Pilih demo terdekat dari `template/able-pro/`.
3. Ambil hanya struktur komponen yang diperlukan; jangan menyalin seluruh halaman demo tanpa penyesuaian.
4. Gunakan `{{ asset('assets/...') }}` untuk asset aplikasi dan `route('nama-route')` untuk link internal.
5. Gunakan data dari controller/model, bukan data statis, ketika halaman terhubung ke backend.
6. Pastikan layout dan komponen tetap responsif.
7. Jalankan `php artisan view:cache` dan test terkait sebelum menyatakan perubahan selesai.

Contoh minimum:

```blade
@extends('layouts.app')

@section('title', 'Daftar Pengguna')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Daftar Pengguna</h5>
                </div>
                <div class="card-body">
                    {{-- Konten halaman --}}
                </div>
            </div>
        </div>
    </div>
@endsection
```

## Asset dan dependency

- Utamakan asset Able Pro lokal yang disediakan project; jangan merujuk salinan di `.ai/guidelines/.../template` dari halaman runtime.
- Jangan memakai URL relatif seperti `../assets/...` pada Blade.
- Jangan menambahkan CSS inline untuk menggantikan styling theme.
- Jangan menambahkan Tailwind, Bootstrap versi lain, AdminLTE, CoreUI, atau framework UI lain.
- Dependency tambahan hanya boleh dipakai bila fitur tidak tersedia pada theme/plugin yang ada dan alasannya dijelaskan.

## Pengecualian

Komponen khusus di luar Able Pro hanya diperbolehkan bila kebutuhan bisnis, integrasi vendor, aksesibilitas, atau keamanan memang tidak dapat dipenuhi komponen bawaan. Sebelum membuat pengecualian, catat komponen yang telah diperiksa, alasan ketidakcukupan, dampak pada konsistensi visual, dan alasan solusi dibuat sebagai component/partial kecil. Pengecualian tidak mengizinkan layout global baru.

## Checklist review

- [ ] View menggunakan `@extends('layouts.app')`.
- [ ] Tidak ada sidebar/header/footer duplikat.
- [ ] Komponen visual menggunakan class, plugin, dan asset Able Pro.
- [ ] Kontrol khusus mengikuti demo plugin yang sesuai; validasi server tetap diterapkan.
- [ ] Notifikasi interaktif menggunakan auto-close sebagai default.
- [ ] Icon navigation/header konsisten dengan demo dan icon form memakai Tabler Icons.
- [ ] Asset memakai helper `asset()` dan link internal memakai `route()`.
- [ ] Tidak ada framework UI atau CDN baru tanpa alasan yang disetujui.
- [ ] Pengecualian theme didokumentasikan bila ada.
- [ ] View cache dan test terkait berhasil.
