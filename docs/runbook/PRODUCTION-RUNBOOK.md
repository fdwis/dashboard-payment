# Production Runbook — Rotation Assertion Key & Root User IDs

Dokumen ini hanya untuk operator Dashboard Payment. Jangan pernah menulis private key,
password, atau secret ke tiket, chat, log aplikasi, atau repository.

## 1. Rotasi Assertion Key Payment Gateway

### Tujuan
Mengganti keypair RS256 yang dipakai Dashboard untuk menandatangani
`X-Dashboard-Assertion` tanpa downtime dan tanpa memutus akses Gateway.

### Prasyarat
- Akses ke secret manager/environment server Dashboard.
- Akses ke konfigurasi public key/allowlist `kid` Payment Gateway.
- Akses ke restart/reload PHP-FPM/container Dashboard.
- `openssl`/ekstensi OpenSSL PHP tersedia di host operator.

### Membuat keypair dengan command Dashboard
Gunakan command bawaan proyek agar format JSON assertion konsisten:

```bash
php artisan dashboard:generate-assertion-key \
  --kid=dashboard-prod-202601 \
  --bits=2048 \
  --private-out=storage/app/keys/dashboard-prod-202601-private.pem \
  --public-out=storage/app/keys/dashboard-prod-202601-public.pem
```

- `--kid` default `dashboard-YYYYMMDDHHMMSS`; gunakan `kid` eksplisit untuk rotasi.
- `--bits` hanya menerima `2048` atau `4096`.
- `--private-out`/`--public-out` opsional; command menolak menimpa file tanpa `--force`.
- Command tidak mengubah `.env` otomatis. Salin baris `DASHBOARD_ASSERTION_ACTIVE_KID`,
  `DASHBOARD_ASSERTION_PRIVATE_KEYS` ke environment Dashboard, dan
  `DASHBOARD_ASSERTION_PUBLIC_KEYS` ke environment Payment Gateway.
- Command menampilkan private key di console; jalankan di terminal aman dan jangan simpan outputnya di log/chat.
- Jangan commit file private key ke repository; batasi izin file private key.

### Langkah
1. **Buat keypair baru** di host aman:
   ```bash
   openssl genrsa -out dashboard-assertion-<kid-baru>.pem 2048
   openssl rsa -in dashboard-assertion-<kid-baru>.pem -pubout -out dashboard-assertion-<kid-baru>.pub
   ```
2. **Daftarkan public key baru** di Payment Gateway dengan `kid` baru sesuai prosedur Gateway dan konfigurasi issuer/audience Dashboard.
3. **Tambahkan private key baru** ke `DASHBOARD_ASSERTION_PRIVATE_KEYS` (JSON map `kid` → PEM) di secret manager Dashboard. Pertahankan key lama di map untuk sementara.
4. **Ubah `DASHBOARD_ASSERTION_ACTIVE_KID`** ke `kid` baru.
5. **Deploy konfigurasi**:
   - pastikan semua instance Dashboard menerima env baru,
   - jalankan `php artisan config:cache`,
   - reload/restart PHP-FPM/container Dashboard.
6. **Verifikasi**:
   - jalankan `php artisan dashboard:production-check`,
   - lakukan smoke test request Dashboard ke Gateway (misalnya buka halaman data read-only dan pastikan assertion diterima),
   - periksa log Gateway bahwa `kid` baru dipakai dan tidak ada error signature.
7. **Retire key lama** setelah seluruh instance memakai key baru dan masa token maksimal + clock skew telah lewat:
   - hapus entry key lama dari `DASHBOARD_ASSERTION_PRIVATE_KEYS`,
   - hapus public key lama dari Payment Gateway,
   - jalankan ulang `config:cache` dan restart.
8. **Catat perubahan** di checklist rilis dengan waktu, `kid` baru, operator, dan bukti verifikasi. Jangan mencatat private key.

### Rollback
- Jika verifikasi gagal sebelum key lama dihapus: kembalikan `DASHBOARD_ASSERTION_ACTIVE_KID` ke `kid` lama, deploy `config:cache`, restart, dan verifikasi.
- Jangan menghapus key lama sebelum ada bukti seluruh trafik memakai key baru.

## 2. Perubahan `DASHBOARD_ROOT_USER_IDS`

`DASHBOARD_ROOT_USER_IDS` adalah daftar `users.id` developer root. Nilai kosong/tidak valid
membuat proteksi root fail-closed dan dapat menutup akses pengelolaan role internal.

### Menambah developer root
1. Pastikan target user adalah akun internal `super-admin` yang aktif dan disetujui.
2. Tambahkan ID ke `DASHBOARD_ROOT_USER_IDS` (pisahkan dengan koma; hanya angka positif).
3. Deploy env, jalankan `php artisan config:cache`, restart PHP-FPM/container.
4. Verifikasi user root dapat melihat menu `User Internal & Role` dan `php artisan dashboard:production-check` lulus.
5. Catat perubahan.

### Mencabut developer root / emergency revocation
1. Hapus ID dari `DASHBOARD_ROOT_USER_IDS`; sisakan minimal satu root aktif yang disetujui.
2. Deploy env, `php artisan config:cache`, restart PHP-FPM/container.
3. Verifikasi menu/aksi `User Internal & Role` tidak lagi tersedia untuk akun tersebut.
4. Jika akun terkompromi: nonaktifkan akun di Gateway melalui prosedur Gateway (bukan dengan mengubah role langsung dari Dashboard), cabut session terkait, dan catat insiden.
5. Jalankan `php artisan dashboard:production-check` untuk memastikan daftar root valid.
6. Jangan pernah mengosongkan daftar root pada production tanpa prosedur darurat yang disetujui.

## 3. Kontak & Eskalasi
- Operator Dashboard: ____________________
- Operator Payment Gateway: ____________________
- On-call/Incident: ____________________
- Maintenance window / change ticket: ____________________

## 4. Verifikasi Pasca-Insiden
- [ ] `dashboard:production-check` lulus.
- [ ] Smoke test login staff/portal dan MFA OTP berhasil.
- [ ] Request Dashboard ke Gateway berhasil dengan `kid` aktif.
- [ ] Log tidak memuat secret/assertion/private key.
- [ ] Perubahan tercatat di checklist rilis.
