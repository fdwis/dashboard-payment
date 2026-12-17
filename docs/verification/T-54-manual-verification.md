# T-54 — Checklist Verifikasi Browser & Aksesibilitas

**Status:** Done — diverifikasi otomatis dan dengan Playwright lokal terisolasi.

## Lingkungan Verifikasi

- Tanggal: 2026-12-18
- Aplikasi lokal: `http://127.0.0.1:8090`
- Database: SQLite sementara di luar repository (`t54.sqlite`), bukan MariaDB shared/production.
- Gateway: stub HTTP lokal di `http://127.0.0.1:8091` (di luar repository).
- Browser: Playwright MCP (Chromium), viewport desktop `1440×900` dan mobile `390×844`.
- Data uji: user `staff@t54.test` (internal admin), `member@t54.test` (external member), `super@t54.test` (internal super-admin dengan MFA OTP via mail log lokal).
- Tidak ada credential production yang digunakan.

## Hasil Otomatis

- `vendor/bin/pest tests/Feature/Ui tests/Feature/SecretRevealTest.php --compact`
  - Form POST memiliki fallback `@csrf`.
  - Form sensitif memiliki `data-confirm`, `data-confirm-title`, `data-confirm-button`.
  - Tidak ada output Blade mentah `{!!`.
  - Dialog konfirmasi memiliki `aria-modal`, `aria-labelledby`, `aria-describedby`.
  - Komponen alert/secret/flash/read-only memiliki atribut aksesibel (`role`, `aria-live`).
  - Escaping flash `<script>` terverifikasi.
  - Role visibility/read-only state terverifikasi.

## Hasil Playwright

| Skenario | Hasil | Bukti/Catatan |
|---|---|---|
| Login/logout halaman dasar | Lulus | Login staff dan member diarahkan ke area masing-masing. |
| Dialog konfirmasi terbuka | Lulus | `dialog.open = true`, `aria-modal="true"`, judul `Retry semua notify gagal?`, pesan sesuai. |
| Fokus awal dialog | Lulus | Fokus berada pada kontrol batal/tutup dialog. |
| Escape menutup dialog & fokus kembali | Lulus | Dialog tertutup; fokus kembali ke tombol `Retry Notify Gagal`. |
| Submit guard | Lulus | Submit form menetapkan `data-submitting="true"`, `aria-busy="true"`, tombol `disabled`, `aria-disabled="true"`, label loading `Memuat data...`, hidden name/value submitter dipertahankan, dan state dipulihkan saat `pageshow`. |
| Submit form konfirmasi | Lulus | Aksi retry batch mengirim form dan menampilkan flash status. |
| Secret reveal | Lulus | Secret `verify-secret-once-123` tampil satu kali di halaman OAuth client; reload berikutnya secret tidak ada. |
| Copy secret | Lulus | Klik `Salin` menampilkan feedback `Secret disalin ke clipboard.`. |
| Flash auto-dismiss | Lulus | Alert status memiliki `data-alert-autodismiss="8000"`, `role="status"`, dan hilang setelah 8,5 detik. |
| Escaping output | Lulus | Payload `<b>Org</b>` dan `<b>Client A</b>` tampil sebagai teks literal; tidak ada elemen `<b>` mentah dari data Gateway. |
| Portal Member read-only | Lulus | Halaman OAuth/IP menampilkan `Mode baca saja`, tidak ada form mutasi/tombol create. |
| Notice `enforcement_active: false` | Lulus | Tampil pada halaman IP whitelist portal. |
| Navigasi aktif | Lulus | Link aktif memiliki `aria-current="page"`. |
| Responsivitas | Lulus | Tidak ada horizontal overflow pada `390×844` maupun `1440×900` untuk halaman portal yang diuji. |
| Fallback tanpa JavaScript — login | Lulus | Dengan asset Vite JS diblokir (`initApp` tidak tersedia), login staff tetap berhasil dan diarahkan ke `/admin/dashboard`. |
| Fallback tanpa JavaScript — form mutasi | Lulus | Dengan asset Vite JS diblokir, tombol `Retry Notify Gagal` mengirim form biasa, redirect kembali ke halaman notify log, dan flash sukses tampil tanpa modal JS. |

## Catatan

- Playwright MCP tidak mengizinkan pembuatan context dengan `javaScriptEnabled: false` secara langsung; fallback tanpa JavaScript diverifikasi dengan memblokir asset `app-*.js` hasil build sehingga modul progressive enhancement tidak dimuat, lalu mengirim form native. Ini menguji fallback form/`action`/`method`/CSRF.
- Console browser lokal mencatat error CSP dari script inline browser-logger yang disuntikkan Laravel Boost MCP pada environment lokal; ini bukan script aplikasi dan tidak ada pada runtime production. Tidak ditemukan error JavaScript aplikasi.
- Verifikasi ini tidak menggantikan pengujian manual browser lintas perangkat fisik; checklist di atas menjadi bukti verifikasi lokal yang tercatat.
