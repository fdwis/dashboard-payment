# Dashboard Payment — PRD dan TECH-SPEC

**Status:** Disetujui sebagai acuan perancangan dan implementasi project Dashboard Payment; diselaraskan dengan keputusan multi-tenant dan review `referal_client` Payment Gateway (T-77–T-93).
**Tanggal:** 2026-12-17
**Sumber:** `.agents/1-PRD.md`, `.agents/2-TECH-SPEC.md`, `docs/DASHBOARD-INTEGRATION-REFERENCE.md`, dan keputusan brainstorming Dashboard Payment 2026-12-17.
**Batas dokumen:** Dokumen ini menggabungkan Product Requirements Document (PRD) dan Technical Specification (TECH-SPEC) untuk project Dashboard Payment yang terpisah dari Payment Gateway. Dokumen ini tidak mengubah kontrak Payment Gateway yang sudah berjalan; perubahan domain tetap melalui API Payment Gateway.

---

## Daftar Isi

- [Bagian I — PRD](#bagian-i--prd)
- [Bagian II — TECH-SPEC](#bagian-ii--tech-spec)

---

# Bagian I — PRD

## 1. Ringkasan Produk

Dashboard Payment adalah aplikasi terpisah dari Payment Gateway yang menyediakan antarmuka operasional bagi staf internal Payment Gateway dan portal mandiri bagi organisasi eksternal/client.

Dashboard Payment bertanggung jawab atas:

- Login native, verifikasi email, reset password, perubahan email/password, session aman, dan MFA Email OTP.
- UI dan pengalaman pengguna internal maupun portal multi-tenant.
- Pemanggilan API Payment Gateway dari backend dengan signed assertion `X-Dashboard-Assertion`.
- Menampilkan data, konfigurasi, status, dan hasil audit sesuai kewenangan role.

Payment Gateway tetap menjadi sumber kebenaran domain, otorisasi, tenant isolation, audit domain, dan kontrak integrasi client/bank.

### Visi

Menyediakan satu Dashboard terpusat yang aman, mudah digunakan, dan terisolasi per tenant untuk mengelola integrasi Payment Gateway tanpa membuka akses tulis langsung ke data domain.

### Indikator keberhasilan

- Staf internal dapat mengelola organisasi, user eksternal, OAuth client, referral, URL webhook, signing key, IP whitelist, serta memantau log/retry dan data transaksi.
- Owner/Admin/Member organisasi eksternal dapat mengakses data dan konfigurasi organisasinya sendiri tanpa dapat melihat atau memengaruhi organisasi lain.
- Seluruh aksi sensitif tercatat dengan actor `users.id` dan konteks organisasi yang benar.
- Tidak ada credential, secret, OTP, assertion, atau private key yang bocor ke log, browser, atau halaman yang tidak semestinya.
- Perubahan status user/organisasi di Payment Gateway langsung tercermin pada otorisasi request Dashboard.

Target angka SLA, kapasitas, dan availability belum ditetapkan dan perlu disepakati terpisah.

## 2. Ruang Lingkup

### Termasuk dalam cakupan

- Project Laravel terpisah dengan Blade server-side, AblePro Bootstrap 5, dan vanilla JavaScript.
- Login native email/password, verifikasi email, reset password, ubah password, ubah email.
- MFA Email OTP untuk super-admin internal dan Owner/Admin tenant.
- Session database, rate limit, lockout, audit keamanan autentikasi.
- Area internal:
  - Manajemen organisasi eksternal dan user eksternal.
  - Manajemen role internal oleh developer root.
  - OAuth client milik tenant.
  - Referral parent, referral notify config, URL approval/replacement/revoke.
  - Lifecycle signing key webhook.
  - IP whitelist tenant/global.
  - Notify log dan retry.
  - Read data tagihan, pembayaran, transaksi, log bank, audit log.
- Area portal eksternal:
  - Profil organisasi.
  - OAuth client milik sendiri.
  - Referral config dan URL self-service.
  - Lifecycle signing key milik organisasi.
  - IP whitelist organisasi.
  - Notify log/retry.
  - Read data/log/audit tenant-scoped.
- Integrasi backend Dashboard ke Payment Gateway melalui signed assertion RS256.
- Audit keamanan Dashboard dan integrasi dengan audit domain Payment Gateway.

### Di luar cakupan

- Login/OAuth authorization server untuk user Dashboard di Payment Gateway.
- Direct write Dashboard ke tabel domain Payment Gateway (`tagihans`, `pembayarans`, `transactions`, `notify_logs`, `logs`, `oauth_clients`, `referal_clients`, `organizations`, `audit_logs`, dan tabel domain lain).
- Pemrosesan inti payment gateway, callback H2H bank, dan pengiriman webhook.
- Registrasi mandiri organisasi atau user.
- Hard delete organisasi, user, OAuth client, referral parent, atau audit.
- Integrasi OIDC/IdP eksternal pada fase awal.
- UI mobile native; Dashboard berbasis web responsif.
- Penetapan provider email production pada tahap dokumen ini (ditunda sampai deployment).

## 3. Persona dan Peran

### Persona internal

1. **Developer root / super-admin internal**
   - Akun dilindungi, ditetapkan melalui konfigurasi deployment/`DASHBOARD_ROOT_USER_IDS` di Gateway.
   - Dapat mengelola seluruh fitur internal, termasuk memberi/mencabut role `admin` melalui API Gateway.
   - Tidak dapat diturunkan/dihapus/dinonaktifkan melalui Dashboard/API.

2. **Admin/staff internal**
   - Staf operasional/support.
   - Dapat membaca data/log lintas tenant, melakukan retry notify, serta melihat konfigurasi yang diizinkan API.
   - Tidak dapat mengubah konfigurasi tenant, OAuth client, signing key, referral parent/config, URL, IP whitelist, atau role.

### Persona eksternal

3. **Owner organisasi eksternal**
   - Kewenangan penuh atas konfigurasi tenant miliknya.
   - Dapat mengelola OAuth client name/regenerate secret, referral config, URL webhook, signing key, IP whitelist, retry notify, serta membaca data/log/audit organisasi.
   - Tidak dapat membuat/menonaktifkan user, mengubah `code_referal`, membuat/mencabut organisasi, atau mengubah status/role internal.

4. **Admin organisasi eksternal**
   - Operasional tenant: referral config, URL webhook self-service, retry notify, IP whitelist, baca data/log/audit.
   - Tidak memiliki akses signing key, OAuth secret/regenerate, atau manajemen user.

5. **Member organisasi eksternal**
   - Hanya membaca data/log/audit dan konfigurasi tenant.
   - Tidak memiliki hak mutasi.

### Matriks kewenangan

| Aktor/Role | Admin organisasi/user | OAuth client | Referral config & URL | Signing key webhook | IP whitelist | Notify log/retry & read data/log/audit |
|---|---:|---:|---:|---:|---:|---:|
| Internal super-admin | Ya | Provisioning/revoke/penuh | Penuh | Penuh | Penuh | Penuh |
| Internal admin/staff | Tidak | Tidak | Baca lintas tenant | Tidak (endpoint key khusus internal super-admin) | Baca lintas tenant | Baca + retry notify lintas tenant |
| External Owner | Tidak (dibuat super-admin) | Nama/regenerate secret milik sendiri | Penuh milik organisasi | Penuh milik organisasi | Kelola milik organisasi | Baca + retry milik organisasi |
| External Admin | Tidak | Tidak | Kelola milik organisasi | Tidak | Kelola milik organisasi | Baca + retry milik organisasi |
| External Member | Tidak | Baca metadata saja | Baca saja | Tidak | Baca saja | Baca saja |

Catatan: Payment Gateway tetap menjadi penentu akhir otorisasi. Dashboard hanya menyembunyikan/menonaktifkan menu sesuai role; API Gateway tetap menolak akses yang tidak berwenang.

## 4. Kebutuhan Fungsional

### 4.1 Autentikasi, Session, dan Keamanan Akun

**FR-D-01: Login native**
- **Input:** Email dan password pada halaman login Dashboard.
- **Proses:** Dashboard memverifikasi kredensial terhadap sumber identitas `payment_gateway.users`, memeriksa `status=active`, verifikasi email, dan role. Untuk user privileged, session belum dianggap login penuh sebelum MFA Email OTP berhasil.
- **Output:** Session Dashboard terautentikasi dan redirect ke area internal atau portal sesuai `account_type`/role; atau pesan error generik.
- **Aturan:** Tidak ada login melalui API Payment Gateway. Pesan gagal login tidak boleh mengungkap apakah email terdaftar atau tidak. Akun `inactive` ditolak. Session di-regenerate setelah login berhasil.

**FR-D-02: Verifikasi email**
- **Input:** Permintaan verifikasi/resend untuk email user.
- **Proses:** Dashboard mengirim link/kode verifikasi melalui Laravel Mail. User menyelesaikan verifikasi sehingga `users.email_verified_at` terisi.
- **Output:** Status email terverifikasi; akses fitur yang membutuhkan verifikasi terbuka.
- **Aturan:** User yang belum verifikasi tidak dapat menyelesaikan login penuh ke area terproteksi. Resend dibatasi rate limit/cooldown. Link menggunakan signed URL/expiry.

**FR-D-03: MFA Email OTP**
- **Input:** Permintaan OTP setelah password valid untuk user privileged (internal super-admin dan external Owner/Admin).
- **Proses:** Gateway Dashboard membuat OTP 6 digit acak, menyimpan hash OTP dan metadata challenge, mengirim OTP ke email terverifikasi user, lalu memverifikasi input user.
- **Output:** Session login penuh setelah OTP benar; challenge ditandai consumed.
- **Aturan:**
  - Wajib setiap login baru untuk privileged user.
  - TTL 5 menit, sekali pakai, maksimal 5 percobaan, resend cooldown 60 detik.
  - OTP tidak boleh disimpan plaintext di database/log; hanya hash yang disimpan.
  - Session belum boleh mengakses route terproteksi sebelum OTP berhasil.
  - Kegagalan/kedaluwarsa OTP mengharuskan user mengulang login atau meminta OTP baru sesuai rate limit.
  - Email OTP bukan pengganti reset password; reset password menginvalidasi session aktif.

**FR-D-04: Reset password**
- **Input:** Permintaan reset password berdasarkan email dan token reset.
- **Proses:** Dashboard mengirim link reset melalui email; user menetapkan password baru; token dianggap sekali pakai dan kedaluwarsa.
- **Output:** Password berubah, token reset dihapus/consumed, session lama diinvalidasi.
- **Aturan:** Respons permintaan reset tetap generik agar tidak membocorkan keberadaan email. Password baru mengikuti validasi minimum yang disepakati (minimal 8 karakter, maksimum 255 karakter). Tidak ada password plaintext di log.

**FR-D-05: Ubah password**
- **Input:** Password saat ini, password baru, dan konfirmasi password baru.
- **Proses:** Dashboard memverifikasi password saat ini, memvalidasi password baru, menyimpan hash baru, dan menginvalidasi session lain.
- **Output:** Password diperbarui dan audit keamanan tercatat.
- **Aturan:** User harus login dan email terverifikasi. Session saat ini dapat di-regenerate atau diarahkan login ulang sesuai kebijakan keamanan.

**FR-D-06: Ubah email**
- **Input:** Email baru dan password saat ini.
- **Proses:** Dashboard memverifikasi password saat ini, memastikan email baru valid dan unik, membuat permintaan perubahan email, mengirim verifikasi ke email baru, lalu setelah verifikasi sukses memperbarui `users.email` dan `users.email_verified_at`.
- **Output:** Email berubah setelah verifikasi sukses; email lama tetap aktif sampai verifikasi selesai.
- **Aturan:** Email lama diberi notifikasi setelah perubahan berhasil. Session lain diinvalidasi setelah perubahan email. Token reset password untuk email lama/new yang tidak relevan dibersihkan. Perubahan email oleh user tidak mengubah role/status/organisasi.

**FR-D-07: Logout dan lifecycle session**
- **Input:** Aksi logout atau perubahan status akun/keamanan.
- **Proses:** Dashboard menginvalidasi session, meregenerasi token CSRF, dan membersihkan cookie session.
- **Output:** User kembali ke halaman login; session tidak dapat digunakan ulang.
- **Aturan:** Session database dengan idle timeout 30 menit dan absolute timeout 8 jam. Remember-me nonaktif untuk privileged; pada MVP dinonaktifkan untuk semua user.

**FR-D-08: Proteksi login dan lockout**
- **Input:** Percobaan login, verifikasi OTP, dan reset password.
- **Proses:** Rate limiter dan pencatatan `login_attempts`/`security_events` membatasi brute force dan menyimpan histori keamanan tanpa credential.
- **Output:** HTTP 429 atau pesan generik saat batas tercapai; audit event keamanan tersimpan.
- **Aturan:** Error message tidak boleh membedakan email tidak ada vs password salah vs akun inactive. Percobaan OTP dibatasi per challenge dan per user/IP.

### 4.2 Area Internal

**FR-D-10: Manajemen organisasi eksternal**
- **Input:** Form create/update/revoke organisasi, termasuk nama dan `code_referal` saat provisioning.
- **Proses:** Dashboard memanggil API Gateway `/api/admin/organizations` menggunakan assertion super-admin internal. Provisioning membuat OAuth client, referral parent, dan `code_referal` secara atomik di Gateway.
- **Output:** Organisasi aktif/nonaktif, OAuth client metadata, referral parent, dan `code_referal`. Secret client hanya ditampilkan sekali saat provisioning.
- **Aturan:**
  - 1 organisasi = 1 OAuth client = 1 referral parent; relasi memakai `organizations.referal_client_id`.
  - `code_referal` hanya dapat diubah sebelum client memiliki tagihan/transaksi; setelah itu API Gateway mengembalikan `409` dan Dashboard menampilkan status terkunci.
  - Koreksi paksa setelah terkunci hanya melalui prosedur CLI Gateway `referrals:correct-code` dengan konfirmasi, alasan, dan audit; bukan operasi UI biasa.
  - Revoke menonaktifkan organisasi dan OAuth client tanpa hard delete dan tanpa auto-reactivate; portal tenant langsung diblokir. Tidak ada tombol reactivate di Dashboard MVP.
  - Update organisasi juga memakai lock `code_referal` yang sama.

**FR-D-11: Manajemen user eksternal**
- **Input:** Form create/list/detail/deactivate/reactivate user eksternal per organisasi.
- **Proses:** Dashboard memanggil endpoint `/api/admin/organizations/{organizationId}/users` dan `PATCH /api/admin/users/{userId}/status`.
- **Output:** User eksternal dengan `account_type=external`, `organization_id`, `organization_role` (`owner`/`admin`/`member`), status `active`/`inactive`, dan `email_verified_at`.
- **Aturan:** Hanya super-admin internal. Tidak ada self-registration atau hard delete. Email harus unik. User eksternal tidak dapat diubah menjadi internal. Password awal dikirim melalui API Gateway sesuai kontrak existing (`min:8`, `max:255`); user tetap perlu verifikasi email sebelum login penuh.

**FR-D-12: Manajemen role internal**
- **Input:** Developer root melihat daftar user internal dan memberi/mencabut role `admin` internal.
- **Proses:** Daftar user internal dibaca dari tabel auth `users` lokal Dashboard dengan filter `account_type=internal`, pencarian nama/email, dan pagination; Dashboard tidak memanggil `GET /api/admin/users` karena endpoint tersebut tidak tersedia di Gateway. Perubahan role memanggil `PATCH /api/admin/users/{userId}/role` atas nama root yang login melalui assertion.
- **Output:** Daftar user internal dan role user berubah; audit `audit_logs` perubahan role tercatat di Gateway.
- **Aturan:** Hanya developer root terdaftar yang aktif dan ber-role `super-admin`. Target root, assignment `super-admin`, dan field tambahan ditolak. UI menampilkan daftar dan aksi ini hanya untuk root. Daftar user internal hanya untuk baca lokal; kolom role/status tidak boleh diubah langsung ke database.

**FR-D-13: OAuth client**
- **Input:** Aksi super-admin internal untuk membuat/melihat/mengubah/regenerasi secret/mencabut OAuth client; Owner tenant untuk melihat/mengubah nama/regenerasi secret milik sendiri.
- **Proses:** Dashboard memanggil endpoint `/api/admin/oauth-clients*` untuk internal atau `/api/portal/oauth-client*` untuk Owner.
- **Output:** Metadata client; plaintext client secret hanya sekali saat create/regenerate.
- **Aturan:** Client hanya first-party `client_credentials`. Internal admin/staff tidak mengakses manajemen OAuth client. Client revoked tidak dapat diedit/diregenerasi. UI wajib menampilkan peringatan bahwa secret hanya tampil sekali.

**FR-D-14: Referral parent dan `code_referal`**
- **Input:** Form list/detail/create/update referral parent oleh super-admin internal; baca referral parent oleh internal staff dan portal. Create memilih `client_id` dari select OAuth Client aktif.
- **Proses:** Dashboard memanggil `/api/admin/referral-clients*`; form create mengambil seluruh halaman OAuth Client aktif dari `/api/admin/oauth-clients?revoked=false`. Portal tidak memiliki endpoint create/update referral parent.
- **Output:** Mapping `client_id`–`code_referal`, status approval URL, dan jumlah config anak.
- **Aturan:** `client_id` wajib valid dan unik; kolom database sudah `NOT NULL` setelah preflight T-91. `code_referal` 6 digit unik; terkunci setelah ada tagihan/transaksi (`409`). Owner/Admin/Member tenant tidak dapat mengubah `code_referal`. Select menampilkan opsi kosong dan mempertahankan `old()`; validasi final tetap di Gateway.

**FR-D-15: Referral notify config dan URL webhook**
- **Input:** Form config anak (jenis pembayaran, display name), archive/restore, dan approval/replacement/revoke URL induk/anak.
- **Proses:** Dashboard memanggil `/api/admin/referral-notify-configs*` dan endpoint `notify-url` untuk internal; `/api/portal/referral-notify-configs*` dan `/api/portal/referral-clients/{parentId}/notify-url` untuk Owner/Admin portal.
- **Output:** Config aktif/arsip, URL tersimpan, status approval, dan URL efektif.
- **Aturan:** Unique `(referal_client_id, jenis_pembayaran_id)`. URL induk fallback; URL anak null/tidak aktif memakai induk. URL harus lolos `NotifyUrlPolicy`; URL gagal validasi ditolak `422`. `DELETE` config melakukan archive, bukan hard delete. URL legacy di-approve otomatis hanya melalui command rollout Gateway `referral-notify-urls:auto-approve` (dry-run default, `--apply` butuh aktor super-admin + alasan); Dashboard hanya menampilkan status dan tidak menjalankan auto-approval massal.
- **Kontrak payload `notify-url`:** Body `PUT` ke Gateway wajib memakai `{"url_notify":"..."}` (string, maksimal 255 karakter) dan boleh menyertakan `reason` opsional. Field form Dashboard `url` dipetakan ke `url_notify` di service; Dashboard tidak mengirim key `url` ke Gateway. Error validasi Gateway diterima pada `errors.url_notify` dan dipetakan kembali ke field form `url` agar pesan seperti pelanggaran `NotifyUrlPolicy` tampil di dekat input. `DELETE` tidak memerlukan body URL. Kontrak rinci mengikuti `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`.
- **Kontrak create config portal:** Form create mengambil `oauth_client_id`/`referal_client_id` dari `GET /api/portal/organization` dan menampilkannya read-only. Jenis pembayaran dipilih lewat native select yang diisi dari `GET /api/portal/payment-types` (`data[].id`, `data[].name` dari `jenis_pembayarans`), bukan endpoint client `/api/referensi/payment-type`. Body `POST /api/portal/referral-notify-configs` hanya memuat `jenis_pembayaran_id` dan `display_name` (maksimal 100 karakter); `referal_client_id` tidak dikirim dan ditolak bila ada karena Gateway menetapkannya dari organisasi.
- **Filter daftar config portal:** Halaman daftar memakai native select `jenis_pembayaran_id` dari lookup `GET /api/portal/payment-types`, dengan opsi pertama `Semua` bernilai kosong. Pilihan aktif dipertahankan dari query string dan filter tetap dikirim ke Gateway sebagai `jenis_pembayaran_id`.
- **Select lookup admin:** Create Referral Notify Config admin memakai select Referral Parent (seluruh halaman `/api/admin/referral-clients`) dan select Jenis Pembayaran (`GET /api/admin/payment-types`). Label Referral Client menampilkan nama OAuth Client (`client_name`) beserta kode referal tanpa menampilkan ID parent; fallback ke `client_id` bila nama kosong. Filter daftar admin memakai select untuk `referal_client_id` dan `jenis_pembayaran_id` dengan opsi `Semua`. Endpoint client `/api/referensi/payment-type` dan endpoint portal `/api/portal/payment-types` tidak diubah.

**FR-D-16: Lifecycle signing key webhook**
- **Input:** Terbitkan, aktivasi/rotasi, dan cabut signing key referral.
- **Proses:** Dashboard memanggil endpoint webhook key internal (super-admin) atau portal (Owner).
- **Output:** Metadata key (`key_id`, status, timestamp); plaintext `server_key` hanya dikembalikan satu kali pada respons penerbitan key (issue). Aktivasi dan list tidak mengembalikan secret.
- **Aturan:** Admin/Member tenant dan internal staff non-super-admin tidak dapat mengakses endpoint key. Secret tidak boleh dicatat di log/audit atau ditampilkan ulang. Status lifecycle: `pending`, `active`, `retiring`, `revoked`.
- **Kontrak secret dan rotasi:** Respons issue memuat `server_key` di level atas bersama metadata `data`; Dashboard menampilkan secret satu kali saat issue. Aktivasi hanya mengaktifkan key `pending` (key aktif lama menjadi `retiring`) dan responsnya metadata-only. Rotasi dilakukan dengan menerbitkan key baru, menyimpan secret yang tampil, lalu mengaktifkan key baru. Jika secret hilang, tidak ada read-back; terbitkan key baru. Copy UI tidak boleh menjanjikan secret baru saat aktivasi. Kontrak rinci mengikuti `payment-gateway/docs/DASHBOARD-INTEGRATION-REFERENCE.md`.

**FR-D-17: IP whitelist**
- **Input:** CRUD entri CIDR dan label.
- **Proses:** Internal super-admin memakai `/api/admin/ip-whitelists*`; Owner/Admin portal memakai `/api/portal/ip-whitelists*`; internal staff dan Member hanya membaca.
- **Output:** Entri IP whitelist beserta metadata `enforcement_active: false`.
- **Aturan:** CIDR kanonis; revoke menonaktifkan tanpa hard delete; enforcement belum aktif dan UI wajib menjelaskan hal tersebut.

**FR-D-18: Notify log dan retry**
- **Input:** Filter/daftar/detail notify log dan aksi retry satu/batch.
- **Proses:** Internal staff aktif dan super-admin memakai `/api/admin/notify-logs*`; Owner/Admin portal memakai `/api/portal/notify-logs*`; Member hanya membaca.
- **Output:** Status pengiriman, jumlah percobaan, hasil retry; payload sensitif diredaksi.
- **Aturan:** Retry mengikuti aturan Gateway; snapshot endpoint usang ditolak.

**FR-D-19: Read data dan audit log**
- **Input:** Filter/pagination data tagihan, pembayaran, transaksi, log bank, dan audit log.
- **Proses:** Internal memakai `/api/admin/*`; portal memakai `/api/portal/*` yang otomatis tenant-scoped.
- **Output:** Daftar/detail read-only dengan redaksi metadata aman.
- **Aturan:** Tidak ada endpoint mutasi audit. Akses lintas tenant oleh user eksternal menghasilkan `404` generik. Audit tenant menampilkan metadata aman termasuk aksi internal yang memengaruhi organisasi; audit internal global dan metadata rahasia tetap tersembunyi.

### 4.3 Area Portal Eksternal

**FR-D-20: Profil organisasi dan isolasi tenant**
- **Input:** Permintaan user eksternal terautentikasi.
- **Proses:** Dashboard memvalidasi session user eksternal dan meneruskan request portal ke Gateway dengan assertion user tersebut.
- **Output:** Data organisasi milik user dan seluruh resource tenant-scoped.
- **Aturan:** User eksternal hanya milik satu organisasi; `organization_id` tidak pernah diambil dari input Dashboard/browser. Organisasi nonaktif memblokir portal. Akses resource tenant lain menghasilkan `404`.

**FR-D-21 sampai FR-D-26: Fitur portal**
- Owner: profil organisasi, OAuth client metadata/name/regenerate secret, referral config, URL approval/replacement/revoke, signing key, IP whitelist, retry notify, read data/log/audit.
- Admin: referral config, URL self-service, IP whitelist, retry notify, read data/log/audit; tanpa OAuth secret/regenerate dan tanpa signing key.
- Member: read-only seluruh data/log/audit dan konfigurasi tenant.
- Semua mutasi memerlukan konfirmasi untuk aksi sensitif dan mengirim alasan opsional/required sesuai kontrak API.

**FR-D-27: Blokir organisasi nonaktif**
- **Input:** Request portal dari user organisasi nonaktif.
- **Proses:** API Gateway menolak akses; Dashboard menangani error dan mengakhiri session/ menampilkan halaman akses dihentikan.
- **Output:** User tidak dapat melihat/mengubah data tenant.
- **Aturan:** Tidak ada reaktivasi otomatis dari Dashboard.

### 4.4 Kebutuhan UX Umum

**FR-D-30: Navigasi berbasis role**
- Menu, tombol mutasi, dan aksi sensitif hanya tampil sesuai matriks role. Penyembunyian menu bukan pengganti otorisasi API.

**FR-D-31: Penanganan state**
- Setiap halaman memiliki state loading, kosong, error, sukses, dan bila relevan state read-only/disabled. Error API dipetakan ke pesan yang aman dan tidak membocorkan detail internal.

**FR-D-32: Secret sekali tampil**
- Secret OAuth client, signing key, dan kode OTP tidak ditampilkan ulang setelah respons aksi selesai. UI menyediakan tombol copy dan peringatan eksplisit.

**FR-D-33: Konfirmasi aksi sensitif**
- Revoke, archive, regenerate secret, retry batch, dan perubahan role/status memerlukan konfirmasi dengan penjelasan dampak.

**FR-D-34: Aksesibilitas dan responsivitas**
- Form memiliki label, error terasosiasi, fokus terkelola pada dialog, `aria-live` untuk flash message, serta layout responsif desktop/mobile.

## 5. Aturan Bisnis Kunci

1. **Identitas tunggal:** Internal dan eksternal bersumber dari `payment_gateway.users`. Dashboard tidak membuat tabel credential terpisah.
2. **Relasi tenant:** 1 organisasi = 1 OAuth client = 1 referral parent; 1 user = 1 organisasi; relasi organisasi–referral parent melalui `organizations.referal_client_id`.
3. **Provisioning:** Organisasi + OAuth client + referral parent + `code_referal` dibuat atomik oleh super-admin internal melalui API Gateway. User eksternal dibuat/dinonaktifkan hanya oleh super-admin internal.
4. **`code_referal`:** Ditetapkan saat provisioning; dapat dikoreksi super-admin sebelum ada tagihan/transaksi; terkunci setelah itu (`409`). Koreksi luar biasa hanya melalui CLI Gateway `referrals:correct-code` dengan `--confirm`, `--actor-user-id` super-admin aktif, dan `--reason`; tidak mengubah tagihan/VA historis.
5. **Revoke:** Organisasi/OAuth client nonaktif tanpa hard delete dan tanpa auto-reactivate; portal tenant diblokir.
6. **URL webhook:** URL induk/anak aktif harus approved. URL legacy di-approve otomatis saat rollout hanya jika lolos `NotifyUrlPolicy` melalui command Gateway yang terkontrol; URL gagal tetap unapproved dan dilaporkan.
7. **IP whitelist:** Enforcement belum aktif; UI wajib menampilkan `enforcement_active: false`.
8. **Audit:** Audit domain ditulis Gateway melalui `audit_logs`/`referal_notify_url_audits`; Dashboard mencatat security event autentikasinya sendiri tanpa secret.
9. **Tidak ada direct write domain:** Semua perubahan domain melalui API Gateway.

## 6. Kebutuhan Non-Fungsional

### Keamanan
- Password di-hash dengan algoritma yang kompatibel dengan hash `payment_gateway.users` (bcrypt; verifikasi kompatibilitas Laravel 13).
- OTP di-hash, sekali pakai, TTL 5 menit, maks 5 percobaan, resend cooldown 60 detik.
- Session database, cookie `HttpOnly`/`Secure`/`SameSite`, CSRF, CSP, dan proteksi XSS.
- Rate limit login, OTP, reset password, dan email verification.
- Private key assertion hanya di secret manager/server Dashboard; tidak pernah dikirim ke browser atau dicatat.
- Semua request ke Payment Gateway melalui backend Dashboard; browser tidak memanggil Gateway lintas origin.
- Log/audit tidak memuat password, hash password, OTP, token reset, assertion, private key, client secret, atau signing key.

### Ketersediaan dan performa
- Target response time dan throughput belum ditetapkan.
- Halaman daftar wajib memakai pagination server-side; filter tidak boleh memuat seluruh data tanpa batas.
- Request ke Gateway memiliki timeout terukur dan tidak melakukan retry otomatis untuk mutasi.

### Observability
- Security event Dashboard (login sukses/gagal, MFA gagal/berhasil, reset password, perubahan email/password, logout) tercatat tanpa credential.
- Request ID/korelasi antara Dashboard dan Gateway disertakan bila kontrak Gateway menyediakan `request_id` pada audit.

### Kompatibilitas
- Dashboard tidak mengubah nama field API Gateway.
- Perbedaan status code Gateway dipetakan konsisten ke UX.

## 7. Kriteria Penerimaan

- Semua role internal dan eksternal hanya dapat mengakses menu/aksi sesuai matriks kewenangan; percobaan akses langsung ke API Gateway tetap ditolak sesuai role.
- Login native, verifikasi email, MFA Email OTP, reset password, ubah password, dan ubah email berjalan lengkap dengan test dan skenario kegagalan.
- User privileged tidak dapat melewati OTP; OTP kadaluwarsa, salah, dan melebihi batas percobaan ditolak.
- Email OTP selalu dikirim ke email terverifikasi; perubahan email tidak aktif sampai verifikasi email baru sukses.
- Semua request backend Dashboard ke Gateway membawa assertion valid; tidak ada private key/assertion di browser/log.
- Tidak ada direct write Dashboard ke tabel domain Gateway; perubahan organisasi, user eksternal, referral, URL, signing key, IP whitelist, dan role tercatat di audit Gateway.
- `code_referal` terkunci setelah ada tagihan/transaksi dan UI/API menampilkan pesan `409` yang jelas.
- Organisasi nonaktif memblokir portal; tidak ada reaktivasi otomatis.
- Aksi sensitif memiliki konfirmasi, secret hanya tampil sekali, dan state loading/error/empty tersedia.
- Accessibility dasar, responsivitas, dan redaksi log terverifikasi.

## 8. Gate Rollout Production

Dashboard Payment tidak boleh dibuka untuk production sebelum:

- Gate egress Payment Gateway T-61 terverifikasi.
- Backup/restore-test dan maintenance window production disetujui.
- Konfigurasi production Payment Gateway (`APP_URL`, assertion issuer/audience/public keys, `DASHBOARD_ROOT_USER_IDS`, cache database) dan Dashboard (`APP_URL`, private key assertion, database) terverifikasi.
- Verifikasi Dashboard auth/MFA Email OTP dan email production provider tersedia (bukan log/Mailpit).
- Status T-89 Payment Gateway sudah GO sesuai prosedur.
- Uji end-to-end Dashboard ↔ Payment Gateway sandbox lulus.

---

# Bagian II — TECH-SPEC

## 1. Stack dan Arsitektur

### Stack terpilih

| Layer | Teknologi / keputusan |
|---|---|
| Backend | Laravel 13 (verifikasi requirement PHP/ekstensi saat implementasi) |
| Rendering | Blade server-side |
| UI | Template AblePro dengan Bootstrap 5; lisensi/aset diverifikasi saat implementasi |
| JavaScript | Vanilla JS; tanpa Alpine.js, Livewire, Inertia, jQuery, atau SPA framework |
| Database | Database yang sama `payment_gateway` (MySQL/MariaDB) |
| DB user | Sama dengan Gateway; batas kepemilikan ditegakkan di aplikasi |
| Session | Database session (`sessions`), idle 30 menit, absolute 8 jam |
| Auth | Login native Laravel + verifikasi email + MFA Email OTP |
| Integrasi Gateway | HTTP server-side + signed assertion `X-Dashboard-Assertion` RS256 |
| Email | Laravel Mail; development log/Mailpit; provider production ditunda |

### Diagram arsitektur

```text
Browser (Blade + Bootstrap 5 + vanilla JS)
   │ HTTPS, cookie session Dashboard
   ▼
Dashboard Payment (Laravel 13)
   ├─ Auth/session/MFA/OTP/email verification/email change
   ├─ Blade views + AblePro layout
   ├─ Dashboard controllers/middleware/role UI
   ├─ AssertionSigner (RS256 private key di server)
   └─ PaymentGatewayClient (HTTP server-side)
          │ X-Dashboard-Assertion per request
          ▼
Payment Gateway API (/api/admin/*, /api/portal/*)
   ├─ Verifikasi assertion + jti replay (database cache)
   ├─ Membaca users, role, organisasi, status terkini
   └─ Otorisasi + audit domain + tenant isolation
          │
          ▼
Database bersama payment_gateway
   ├─ Tabel existing: users, sessions, password_reset_tokens, cache, ...
   ├─ Tabel auth Dashboard: mfa_challenges, login_attempts, security_events, email_change_requests
   └─ Tabel domain Gateway (tidak boleh ditulis Dashboard)
```

### Komponen aplikasi Dashboard

- **Auth & Session:** login, logout, rate limiter, MFA challenge, session cookie.
- **Account Security:** verifikasi email, reset password, ubah password, ubah email, security events.
- **Gateway Integration:** `AssertionSigner`, `PaymentGatewayClient`, response/error mapper, request correlation.
- **Domain UI Services:** controller/service per area (organisasi, user, OAuth client, referral, webhook key, IP whitelist, notify log, data/audit).
- **Blade Components:** layout internal/portal, tabel, filter, form, modal konfirmasi, flash message, secret reveal.
- **Vanilla JS Modules:** konfirmasi, copy secret, submit guard, optional async refresh ke route JSON Dashboard sendiri.

## 2. Desain Database

### Prinsip kepemilikan

- Database yang sama `payment_gateway`; DB user sama dengan Gateway (risiko diterima; kontrol utama melalui application boundary, code review, dan test).
- **Tidak ada direct write** Dashboard ke tabel domain Gateway.
- Nama tabel existing tanpa prefix; tabel auth baru tanpa prefix dengan nama yang jelas dan tidak bentrok.
- Dashboard tetap memisahkan migration ledger di **`dashboard_migrations`** agar `migrate`/`rollback` Dashboard tidak memengaruhi migration Gateway.
- Migration Gateway tetap pemilik schema `users`; Dashboard tidak mengubah struktur `users` melalui migration Dashboard.
- Semua perubahan struktur tabel auth Dashboard dibuat melalui migration Dashboard dan diverifikasi di sandbox.

### Tabel existing yang digunakan

#### `users`
- Sumber identitas internal/eksternal.
- Kolom utama: `id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `role`, `status`, `account_type`, `organization_id`, `organization_role`, timestamps.

**Kontrak akses Dashboard terhadap `users`:**

| Kolom | Akses Dashboard | Keterangan |
|---|---|---|
| `id`, `name`, `email_verified_at`, `role`, `status`, `account_type`, `organization_id`, `organization_role` | Baca | Role/status/org dibaca untuk login/routing; perubahan domain melalui API Gateway |
| `password` | Baca verifikasi + update melalui flow password/reset | Hash kompatibel bcrypt; perubahan melalui Dashboard auth flow |
| `email`, `email_verified_at` | Update melalui flow perubahan email/verifikasi | Email hanya berubah setelah verifikasi email baru |
| `remember_token` | Update/invalidasi | Remember-me dinonaktifkan di MVP; kolom tetap dipelihara untuk invalidasi |
| `role`, `status`, `account_type`, `organization_id`, `organization_role` | **Tidak boleh ditulis langsung** | Wajib melalui API Gateway |

#### `sessions`
- Digunakan Laravel database session driver (`sessions` existing).
- Nama cookie session Dashboard harus unik (misalnya `payment_dashboard_session`) dan tidak sama dengan cookie Gateway.
- Session payload disimpan server-side/database; cookie hanya ID session terenkripsi.

#### `password_reset_tokens`
- Digunakan flow reset password Laravel; token di-hash sesuai mekanisme Laravel.
- Token lama untuk email terkait dibersihkan setelah reset sukses atau perubahan email.

### Tabel auth baru Dashboard

#### `mfa_challenges`
Menyimpan challenge OTP login privileged.

| Kolom | Tipe/aturan |
|---|---|
| `id` | BIGINT UNSIGNED PK |
| `user_id` | BIGINT UNSIGNED FK `users.id` `RESTRICT`, wajib |
| `channel` | VARCHAR(20), nilai `email` |
| `code_hash` | VARCHAR(64), HMAC/hash OTP (tidak plaintext) |
| `expires_at` | DATETIME wajib |
| `attempts` | SMALLINT UNSIGNED default 0 |
| `max_attempts` | SMALLINT UNSIGNED default 5 |
| `consumed_at` | DATETIME NULL |
| `last_sent_at` | DATETIME wajib |
| `ip_address` | VARCHAR(45) NULL |
| `user_agent` | TEXT NULL |
| timestamps | `created_at`, `updated_at` |

Indeks: `(user_id, consumed_at, expires_at)`, `(expires_at)`.

#### `email_change_requests`
Menyimpan permintaan perubahan email yang menunggu verifikasi.

| Kolom | Tipe/aturan |
|---|---|
| `id` | BIGINT UNSIGNED PK |
| `user_id` | BIGINT UNSIGNED FK `users.id` `RESTRICT`, wajib |
| `old_email` | VARCHAR(255) wajib |
| `new_email` | VARCHAR(255) wajib |
| `token_hash` | VARCHAR(64) wajib |
| `expires_at` | DATETIME wajib |
| `consumed_at` | DATETIME NULL |
| `ip_address` | VARCHAR(45) NULL |
| `user_agent` | TEXT NULL |
| timestamps | `created_at`, `updated_at` |

Indeks: `(user_id, consumed_at)`, `(new_email, consumed_at)`, `(expires_at)`.

#### `login_attempts`
Menyimpan histori percobaan login untuk audit/lockout analitik.

| Kolom | Tipe/aturan |
|---|---|
| `id` | BIGINT UNSIGNED PK |
| `email` | VARCHAR(255) wajib (tanpa password) |
| `user_id` | BIGINT UNSIGNED NULL FK `users.id` `RESTRICT` |
| `ip_address` | VARCHAR(45) NULL |
| `user_agent` | TEXT NULL |
| `successful` | BOOLEAN default false |
| `failure_reason` | VARCHAR(50) NULL (nilai kode internal, bukan pesan sensitif) |
| `created_at` | DATETIME wajib |

Indeks: `(email, created_at)`, `(ip_address, created_at)`, `(user_id, created_at)`.

#### `security_events`
Audit keamanan milik Dashboard.

| Kolom | Tipe/aturan |
|---|---|
| `id` | BIGINT UNSIGNED PK |
| `user_id` | BIGINT UNSIGNED NULL FK `users.id` `RESTRICT` |
| `event` | VARCHAR(80) wajib (mis. `auth.login.succeeded`, `auth.mfa.failed`, `auth.email.changed`) |
| `ip_address` | VARCHAR(45) NULL |
| `user_agent` | TEXT NULL |
| `metadata` | JSON NULL; hanya metadata aman, tanpa OTP/password/token/secret |
| `created_at` | DATETIME wajib |

Indeks: `(user_id, created_at)`, `(event, created_at)`.

### Retensi dan pembersihan

- Challenge OTP kedaluwarsa dan `email_change_requests` kedaluwarsa dibersihkan oleh scheduler harian (retensi minimal 24 jam untuk audit troubleshooting, atau sesuai kebijakan retensi).
- `login_attempts` dan `security_events` mengikuti kebijakan retensi keamanan yang ditetapkan operator; minimal 90 hari disarankan.

## 3. Desain Autentikasi dan Session

### Guard dan hashing
- Gunakan guard session Laravel dengan model `User` yang memetakan tabel `users`.
- Hash password harus kompatibel dengan hash existing (bcrypt); verifikasi versi Laravel 13 dan konfigurasi hashing saat implementasi. Jangan mengubah hash user existing tanpa rehash yang terkontrol.
- Password baru: minimal 8 karakter, maksimal 255 karakter, konfirmasi wajib.
- Tidak ada login melalui API Gateway; semua login user Dashboard ditangani aplikasi Dashboard.

### Konfigurasi session
- Driver: `database`, tabel `sessions`.
- Cookie name unik, `HttpOnly=true`, `Secure=true` di production, `SameSite=Lax` (atau `Strict` bila kompatibel dengan flow), path `/`.
- Idle timeout: 30 menit (session lifetime/idle check).
- Absolute timeout: 8 jam sejak login penuh; middleware memeriksa timestamp login pada session dan logout paksa jika melewati batas.
- Regenerate session ID setelah login/MFA sukses; invalidate session saat logout/reset password/perubahan kredensial.
- Remember-me nonaktif di MVP (terutama privileged).
- Session store database dibersihkan oleh scheduler/Garbage Collection Laravel.

### Alur login lengkap

1. User membuka halaman login Dashboard.
2. User mengirim email + password.
3. Rate limiter memeriksa batas per email+IP.
4. Dashboard mencari user berdasarkan email, memverifikasi password, dan memastikan:
   - user ada,
   - `status=active`,
   - `email_verified_at` tidak null,
   - `account_type` valid,
   - eksternal memiliki `organization_id` dan `organization_role` valid.
5. Jika gagal: catat `login_attempts` dan `security_events` tanpa password; tampilkan pesan generik.
6. Jika user bukan privileged: buat session login penuh, regenerate session, catat audit login, redirect ke area sesuai `account_type`.
7. Jika user privileged (internal super-admin atau external Owner/Admin): buat/menandai session pending MFA, buat `mfa_challenges` OTP baru, kirim email OTP, redirect ke halaman verifikasi OTP. Belum boleh mengakses route terproteksi.
8. User mengirim OTP:
   - validasi challenge belum consumed, belum expired (5 menit), percobaan < 5;
   - bandingkan hash OTP secara constant-time;
   - jika salah: increment attempts, catat security event, tampilkan error generik; bila melebihi batas, batalkan challenge.
   - jika benar: tandai consumed, regenerate session, set timestamp login penuh, catat audit sukses, redirect.
9. Resend OTP mengikuti cooldown 60 detik dan membuat challenge baru/invalidasi challenge lama.

### Alur verifikasi email
- User yang belum terverifikasi mendapat halaman status verifikasi; link verifikasi memakai signed URL dengan expiry.
- Endpoint resend dibatasi rate limit/cooldown.
- Setelah verifikasi berhasil, update `email_verified_at` dan catat security event; user dapat login penuh (tetap melalui OTP jika privileged).
- User eksternal yang dibuat melalui API Gateway memiliki `email_verified_at` null sampai verifikasi selesai; Dashboard menyediakan alur verifikasi/resend.

### Alur reset password
- Form request reset memakai respons generik (tidak membocorkan email).
- Token disimpan di `password_reset_tokens`, sekali pakai, expiry sesuai konfigurasi Laravel.
- Setelah reset sukses: update `users.password`, hapus token reset terkait, invalidasi seluruh session user dan `remember_token`, catat security event. User harus login ulang dan MFA privileged dikirim ulang.

### Alur ubah password
- Wajib login penuh dan email terverifikasi.
- Form meminta password saat ini + password baru + konfirmasi.
- Verifikasi password saat ini; validasi password baru; simpan hash; regenerasi session saat ini dan invalidasi session lain; catat security event.
- Opsi logout semua perangkat dapat ditambahkan pada UI dengan aksi yang sama.

### Alur ubah email
1. User membuka form ubah email dan mengisi email baru + password saat ini.
2. Dashboard memverifikasi password saat ini, validasi format/keunikan email baru, dan menolak jika user tidak aktif.
3. Buat record `email_change_requests` (`old_email`, `new_email`, token hash, expiry) dan kirim link/kode verifikasi ke email baru.
4. **Email lama tetap aktif** dan belum berubah selama menunggu verifikasi.
5. Saat user membuka link verifikasi:
   - validasi token, expiry, user, dan belum consumed;
   - cek ulang email baru masih unik;
   - update `users.email` dan `users.email_verified_at` secara atomik;
   - tandai request consumed;
   - hapus token reset password untuk email lama/baru yang tidak relevan;
   - invalidasi seluruh session lain (dan pertimbangkan wajib login ulang);
   - kirim notifikasi ke email lama;
   - catat security event `auth.email.changed`.
6. Jika token kedaluwarsa/dibatalkan, email lama tetap berlaku dan user dapat membuat request baru sesuai rate limit.

### Logout
- Hapus/invalidate session, regenerate CSRF token, hapus cookie session, catat security event bila user terautentikasi.

### Email OTP dan pengiriman email
- OTP dibuat dengan sumber acak kriptografis (`random_int`/generator aman), 6 digit, dikirim via Laravel Mail/Notification.
- Simpan hash OTP (HMAC-SHA256 dengan `APP_KEY` atau hash yang setara); jangan pernah menyimpan/menulis OTP plaintext ke log, audit, atau database.
- Template email OTP menghindari detail sensitif dan menyebut masa berlaku 5 menit.
- Development: `MAIL_MAILER=log` atau Mailpit. Production: provider/SMTP nyata wajib sebelum go-live; log/Mailpit tidak boleh menjadi fallback production.
- Pengiriman email sebaiknya melalui queue Dashboard dengan nama queue terpisah (misalnya `dashboard-mail`) atau konfigurasi queue yang tidak bercampur dengan worker Gateway; lihat bagian deployment.

## 4. Integrasi Payment Gateway dan Signed Assertion

### Klien HTTP
- Semua pemanggilan Gateway dilakukan backend Dashboard melalui service `PaymentGatewayClient` (HTTP client Laravel).
- Base URL Gateway dikonfigurasi lewat environment (misalnya `PAYMENT_GATEWAY_BASE_URL`), tidak di-hardcode.
- Timeout koneksi dan total ditetapkan di konfigurasi; kegagalan jaringan/timeout ditangani sebagai error yang aman, bukan stack trace ke user.
- Setiap request Gateway memakai assertion baru. Retry untuk GET boleh membuat assertion baru; mutasi tidak di-retry otomatis setelah request terkirim untuk menghindari duplikasi efek samping—tampilkan error dan minta user memuat ulang status.
- Assertion, private key, dan response sensitif tidak boleh dicatat di log aplikasi/browser.

### Kontrak `X-Dashboard-Assertion`

- Header: `X-Dashboard-Assertion: <compact JWT>`.
- Algoritma wajib `RS256`; header JWT memakai `kid` yang dikenal API Gateway.
- Private key hanya disimpan di secret manager project Dashboard; public key dikonfigurasi di Gateway berdasarkan `kid`.
- Claim wajib:
  - `iss`: issuer yang dikonfigurasi Gateway (cocok persis).
  - `aud`: audience API Gateway.
  - `sub`: `users.id` sebagai string desimal positif kanonis.
  - `iat`, `nbf`, `exp`: Unix timestamp integer; `iat <= nbf < exp`; `exp - iat` maksimal 60 detik.
  - `jti`: UUID v4 baru dan unik untuk setiap request/assertion; Gateway mengonsumsi `jti` sekali secara atomik melalui database cache bersama.
  - `htm`: HTTP method uppercase persis.
  - `htu`: request-target persis: path + raw query string tanpa scheme/host/fragment; jangan menormalkan/mengurutkan query setelah assertion ditandatangani.
  - `body_sha256`: lowercase hex SHA-256 dari byte raw request body persis; body kosong memakai SHA-256 string kosong.
- Gateway menerima clock skew maksimal 5 detik dan menolak token kedaluwarsa/digunakan ulang.
- `sub` harus mengacu ke user `active`; Gateway membaca role/account/organisasi terkini dari database, bukan dari claim.
- Rotasi key:
  1. Buat key pair baru dengan `kid` baru.
  2. Tambahkan public key baru ke Gateway semua instance sebelum Dashboard menandatangani dengan key baru.
  3. Tambahkan private key baru ke Dashboard dan ubah `DASHBOARD_ASSERTION_ACTIVE_KID`.
  4. Hapus key lama setelah seluruh instance Dashboard memakai key baru dan masa token maksimal + skew telah berlalu.
  5. Jika key bocor, cabut public key di Gateway segera tanpa overlap.

### Konfigurasi environment assertion

Dashboard:

| Variable | Makna |
|---|---|
| `PAYMENT_GATEWAY_BASE_URL` | Base URL API Payment Gateway |
| `DASHBOARD_ASSERTION_ACTIVE_KID` | `kid` yang dipakai menandatangani assertion baru |
| `DASHBOARD_ASSERTION_PRIVATE_KEYS` | JSON object `kid` → PEM private key; hanya di server Dashboard |
| `DASHBOARD_ASSERTION_ISSUER` | Nilai `iss` yang dikirim |
| `DASHBOARD_ASSERTION_AUDIENCE` | Nilai `aud` yang dikirim |

Gateway (sudah ada di kontrak existing):

| Variable | Makna |
|---|---|
| `DASHBOARD_ASSERTION_ISSUER` | `iss` yang wajib cocok persis |
| `DASHBOARD_ASSERTION_AUDIENCE` | Audience API yang wajib cocok |
| `DASHBOARD_ASSERTION_PUBLIC_KEYS` | JSON object `kid` → PEM public key |
| `DASHBOARD_ROOT_USER_IDS` | Daftar `users.id` developer root; gagal tertutup jika kosong/tidak valid |
| `CACHE_STORE` | Wajib `database` di production untuk replay protection `jti` |

### Mapping autentikasi dan error

| Kondisi Gateway | Penanganan Dashboard |
|---|---|
| `401 Unauthenticated.` / assertion invalid / subject inactive | Hapus session Dashboard, redirect login dengan pesan generik; catat security event bila sesuai |
| `403 Forbidden` | Tampilkan halaman akses ditolak; jangan retry otomatis; bila terkait role/tenant, segarkan status session |
| `404 Not Found` | Tampilkan resource tidak ditemukan generik (termasuk akses lintas tenant) |
| `409 Conflict` | Tampilkan konflik bisnis (mis. `code_referal` terkunci, organisasi nonaktif, client revoked) |
| `422 Unprocessable` | Petakan error validasi per field ke form Blade |
| `429 Too Many Requests` | Tampilkan pesan rate limit dan informasi retry aman |
| `503`/timeout/5xx | Tampilkan halaman/error aman; GET boleh dicoba ulang; mutasi minta cek status sebelum ulang |

### Pemetaan endpoint Gateway

#### Internal `/api/admin/*`

| Fitur | Endpoint | Akses Dashboard |
|---|---|---|
| Organisasi | `GET/POST /api/admin/organizations`, `GET/PATCH/DELETE /api/admin/organizations/{id}` | Super-admin internal |
| User eksternal | `GET/POST /api/admin/organizations/{organizationId}/users`, `GET /api/admin/organizations/{organizationId}/users/{userId}`, `PATCH /api/admin/users/{userId}/status` | Super-admin internal |
| Role internal | `PATCH /api/admin/users/{userId}/role` | Developer root |
| OAuth client | `GET/POST /api/admin/oauth-clients`, `GET/PATCH/DELETE /api/admin/oauth-clients/{clientId}`, `POST /api/admin/oauth-clients/{clientId}/regenerate-secret` | Super-admin internal |
| Lookup jenis pembayaran | `GET /api/admin/payment-types` | Internal aktif (lookup read-only `jenis_pembayarans`) |
| Referral parent | `GET/POST /api/admin/referral-clients`, `GET/PATCH /api/admin/referral-clients/{id}` | Baca internal aktif; mutasi super-admin internal |
| URL referral parent | `PUT|DELETE /api/admin/referral-clients/{id}/notify-url` | Super-admin internal |
| Referral config | `GET/POST /api/admin/referral-notify-configs`, `GET/PATCH/DELETE /api/admin/referral-notify-configs/{id}`, `POST .../{id}/restore`, `PUT|DELETE .../{id}/notify-url` | Baca internal aktif; mutasi super-admin internal |
| Webhook key | `GET|POST /api/admin/referral-clients/{parentId}/webhook-keys`, `POST /api/admin/webhook-keys/{keyId}/activate`, `POST .../revoke` | Super-admin internal |
| IP whitelist | `GET/POST /api/admin/ip-whitelists`, `GET/PATCH/DELETE /api/admin/ip-whitelists/{id}` | Baca internal aktif; mutasi super-admin internal |
| Notify log | `GET /api/admin/notify-logs`, `GET /api/admin/notify-logs/{id}`, `POST .../retry`, `POST .../retry-failed` | Internal aktif read + retry; super-admin penuh |
| Data & audit | `GET /api/admin/audit-logs`, `GET .../{id}`, `GET /api/admin/tagihans`, `/pembayarans`, `/transactions`, `/transactions/{id}`, `/logs`, `/logs/{id}` | Internal aktif read; super-admin penuh |

Catatan kontrak data operasional admin:

- `GET /api/admin/tagihans` menerima filter `status`, `bill_code`, `cust_id`, `smt_id`, `va_no`; payload memuat `cust_id`, `smt_id`, dan `due_date` (sumber `tagihans.tgl_jatuh_tempo`, ditampilkan sebagai **Tgl Kedaluwarsa**).
- `GET /api/admin/pembayarans` menerima filter `bill_code`, `cust_id`, `smt_id`, `va_no`, `channel`; payload memuat snapshot `customer_name`, `cust_id`, `va_no` dari relasi `tagihans`.
- `GET /api/admin/transactions` tidak memuat `request_payload`/`response_payload`; detail payload hanya melalui `GET /api/admin/transactions/{id}` yang mengembalikan payload ter-decode dan tersanitasi untuk internal aktif. Filter Tipe/Status memakai enum `inquiry|payment|reversal` dan `pending|success|failed`.
- `GET /api/admin/logs` tidak memuat `payload`; detail payload hanya melalui `GET /api/admin/logs/{id}` yang mengembalikan metadata log dan payload ter-decode serta tersanitasi untuk internal aktif. Payload log memuat `organization_name` bila client terhubung ke organisasi; filter logs mendukung kombinasi `bill_code`, `direction`, `operation`, dan `per_page` 25/50/100.
- Standar `per_page` daftar Dashboard: endpoint daftar admin/portal menerima `per_page` sesuai batas backend; OAuth client dan referral parent admin menerima `per_page` maksimum 100. UI menempatkan `Baris per halaman` pada toolbar tabel di atas tabel dengan auto-submit, reset halaman ke 1, mempertahankan filter aktif, dan fallback tombol `Terapkan` tanpa JavaScript.

#### Portal `/api/portal/*`

| Fitur | Endpoint | Akses Dashboard |
|---|---|---|
| Profil | `GET /api/portal/organization` | Owner/Admin/Member |
| OAuth client | `GET/PATCH /api/portal/oauth-client`, `POST /api/portal/oauth-client/regenerate-secret` | Baca Owner/Admin/Member; mutasi Owner |
| Lookup jenis pembayaran | `GET /api/portal/payment-types` | Baca Owner/Admin/Member (lookup read-only dari `jenis_pembayarans`) |
| Referral config | `GET/POST /api/portal/referral-notify-configs`, `GET/PATCH/DELETE /api/portal/referral-notify-configs/{configId}`, `POST .../{configId}/restore`, `PUT|DELETE .../{configId}/notify-url` | Baca semua; mutasi Owner/Admin; create tidak mengirim `referal_client_id` |
| URL parent | `PUT|DELETE /api/portal/referral-clients/{parentId}/notify-url` | Owner/Admin |
| Webhook key | `GET|POST /api/portal/referral-clients/{parentId}/webhook-keys`, `POST /api/portal/webhook-keys/{keyId}/activate`, `POST .../revoke` | Owner |
| IP whitelist | `GET/POST /api/portal/ip-whitelists`, `GET/PATCH/DELETE /api/portal/ip-whitelists/{id}` | Baca semua; mutasi Owner/Admin |
| Notify log | `GET /api/portal/notify-logs`, `GET .../{id}`, `POST .../retry`, `POST .../retry-failed` | Baca semua; retry Owner/Admin |
| Data & audit | `GET /api/portal/audit-logs`, `GET .../{id}`, `GET /api/portal/tagihans`, `/pembayarans`, `/transactions`, `/logs` | Owner/Admin/Member, tenant-scoped |

## 5. Otorisasi dan Middleware Dashboard

- Middleware session/auth Dashboard memastikan user login penuh (MFA selesai) dan `status=active`.
- Middleware role internal/eksternal memetakan route area internal vs portal; user eksternal tidak boleh mengakses route internal.
- Portal middleware memastikan `organization_id` valid dan memblokir organisasi nonaktif berdasarkan respons Gateway/konteks session; jangan mempercayai `organization_id` dari query/body.
- Menu/tombol mengikuti matriks role; API Gateway tetap menjadi otorisasi final.
- Route JSON internal Dashboard (jika ada untuk fetch JS) wajib tetap memakai middleware auth/role dan mengembalikan hanya data yang sudah difilter Dashboard dari Gateway.
- Developer root dilindungi: UI tidak menampilkan aksi edit/hapus/nonaktifkan/turunkan role untuk akun root; Gateway juga menolak.

## 6. Desain UI/UX

### Layout
- Dua area terpisah secara navigasi: **Internal** (`/admin/*`) dan **Portal Tenant** (`/portal/*`), dengan layout AblePro Bootstrap 5.
- Halaman login/verifikasi/MFA/reset password memakai layout auth terpisah tanpa sidebar.
- Header menampilkan nama user, role, organisasi (untuk eksternal), dan tombol logout.
- Navigasi internal: Dashboard, Organisasi, OAuth Client, Referral & Webhook, IP Whitelist, Notify Logs, Data Transaksi, Audit Logs, User/Role (root/super-admin).
- Navigasi portal: Ringkasan, OAuth Client, Referral & Webhook, Signing Key, IP Whitelist, Notify Logs, Tagihan, Pembayaran, Transaksi, Log, Audit.

### Pola komponen Blade
- Layout `layouts/app.blade.php`, partial sidebar/header, komponen Blade untuk tabel, filter, pagination, badge status, alert/flash, modal konfirmasi, form field error, dan secret reveal.
- Semua output user/API menggunakan escaping Blade `{{ }}`; `{!! !!}` hanya untuk konten statis/terpercaya.
- Secret/OTP/key hanya dirender pada respons aksi terkait; setelah halaman berpindah tidak ditampilkan lagi.
- Tabel memakai pagination server-side; filter disimpan di query string; tidak memuat seluruh data sekaligus.
- State kosong/error/loading/disabled dirancang eksplisit.

### Vanilla JavaScript
- File JS statis modular (tanpa inline script bila CSP ketat) untuk:
  - konfirmasi modal/dialog sebelum submit aksi sensitif;
  - menonaktifkan tombol submit setelah klik pertama;
  - `navigator.clipboard` untuk copy secret/OTP dengan fallback;
  - auto-dismiss alert dan pengelolaan fokus (`aria-live`);
  - optional fetch ke route JSON Dashboard sendiri untuk refresh status retry/log dengan CSRF token dari meta tag.
- Tidak ada panggilan langsung dari JS browser ke Payment Gateway.
- Tidak memakai Alpine.js/Livewire/Inertia/jQuery.

### Aksesibilitas dan responsivitas
- Label eksplisit untuk semua input; error terhubung `aria-describedby`.
- Dialog memakai `<dialog>`/role yang sesuai, fokus masuk dan kembali ke pemicu, tombol Esc/klik luar sesuai pola aman.
- Kontras warna cukup, navigasi keyboard, tabel dapat di-scroll di mobile, tombol aksi memiliki teks/aria-label.
- Pesan flash memakai `aria-live`.

### Bahasa
- Copy UI utama Bahasa Indonesia; istilah teknis/field API tetap mengikuti kontrak Gateway.

## 7. Kontrol Keamanan

1. **Session & cookie:** database session, cookie unik `HttpOnly`/`Secure`/`SameSite`, regenerasi ID, idle/absolute timeout, logout invalidasi.
2. **CSRF/XSS:** `@csrf` Laravel, escaping Blade, CSP ketat, header keamanan (`X-Frame-Options`/`frame-ancestors`, `X-Content-Type-Options`, referrer policy).
3. **Password:** bcrypt kompatibel, validasi panjang, verifikasi password saat ini untuk perubahan sensitif, tidak ada plaintext di log.
4. **OTP:** hash, sekali pakai, TTL 5 menit, max 5 percobaan, cooldown resend 60 detik, rate limit per user/IP, session pending tidak boleh akses route terproteksi.
5. **Reset/change email:** token hash/signed, expiry, sekali pakai, notifikasi email lama, invalidasi session.
6. **Assertion:** private key di server, RS256, `jti` unik, TTL 60 detik, binding method/path/query/body hash, rotasi key, tidak di-log.
7. **Redaksi:** log tidak memuat password/hash, OTP, token reset, assertion, private key, OAuth secret, signing key, payload sensitif; gunakan allowlist metadata.
8. **Rate limiting:** login, OTP, reset password, resend verification, email change.
9. **Audit:** security event Dashboard tercatat; audit domain melalui Gateway.
10. **DB boundary:** meskipun DB user sama dengan Gateway, Dashboard hanya mengakses tabel/kolom yang disepakati melalui service/repository; code review dan test arsitektur wajib mencegah direct write domain.
11. **Root protection:** aksi terhadap akun root ditolak di UI dan Gateway; `DASHBOARD_ROOT_USER_IDS` gagal tertutup.

## 8. Strategi Testing

### Feature/HTTP test Dashboard
- Login sukses/gagal, inactive user, email belum terverifikasi, generic error, session regenerate.
- MFA OTP: pengiriman, hash tersimpan, verifikasi benar/salah, expired, max attempt, resend cooldown, session pending tidak bisa akses halaman terproteksi.
- Reset password, ubah password, ubah email (password saat ini wajib, email lama tetap aktif sampai verifikasi, session invalidasi, notifikasi lama).
- Role/internal vs portal middleware; root protection; akses lintas tenant.
- Mapping error Gateway (`401`, `403`, `404`, `409`, `422`, `429`, `5xx`) ke respons/UI yang aman.
- `AssertionSigner` unit test: header `alg`/`kid`, semua claim, `htm`/`htu` exact, hash body, TTL, `jti` unik.
- `PaymentGatewayClient` test dengan HTTP fake: header assertion terkirim, private key tidak bocor, retry policy.
- Blade rendering: escaping, secret hanya tampil sekali, menu role, state kosong/error.
- Architecture/guard test: tidak ada Eloquent/DB write ke model/tabel domain Gateway dari kode Dashboard selain tabel auth yang disepakati.

### Integration/contract test
- Jalankan Dashboard terhadap Payment Gateway sandbox/lingkungan test untuk alur utama: provision organisasi, user eksternal, OAuth client, referral config/URL, webhook key, IP whitelist, notify log/retry, read data/audit.
- Verifikasi `code_referal` lock `409`, organisasi nonaktif memblokir portal, URL gagal policy `422`, `enforcement_active: false`.
- Tidak memakai data/credential production.

### Browser test/manual
- Dialog konfirmasi, submit guard, copy secret, fokus dan keyboard, responsivitas mobile/desktop, flash/aria-live.
- Uji tanpa JavaScript tetap dapat login/form dasar; fitur progressive enhancement memiliki fallback.

## 9. Deployment, Konfigurasi, dan Operasi

### Konfigurasi Dashboard

| Variable | Makna |
|---|---|
| `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_URL`, `APP_TIMEZONE` | Konfigurasi standar Laravel Dashboard |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE=payment_gateway`, `DB_USERNAME`, `DB_PASSWORD` | Database bersama; DB user sama dengan Gateway sesuai keputusan (kontrol akses via aplikasi) |
| `PAYMENT_GATEWAY_BASE_URL` | Base URL API Gateway |
| `DASHBOARD_ASSERTION_ACTIVE_KID` | `kid` aktif untuk signing |
| `DASHBOARD_ASSERTION_PRIVATE_KEYS` | JSON map `kid` → private key (secret manager) |
| `DASHBOARD_ASSERTION_ISSUER`, `DASHBOARD_ASSERTION_AUDIENCE` | Issuer/audience assertion |
| `SESSION_DRIVER=database`, `SESSION_COOKIE=payment_dashboard_session`, `SESSION_SECURE_COOKIE=true` | Session database dan cookie unik |
| `CACHE_PREFIX=payment_dashboard_` | Prefix cache unik di database cache bersama |
| `QUEUE_CONNECTION`, nama queue mail Dashboard | Pisahkan queue job Dashboard dari worker Gateway |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM_ADDRESS` | Dev: log/Mailpit; production: provider/SMTP nyata |

Catatan konfigurasi migration: arahkan migration repository Dashboard ke `dashboard_migrations` sesuai mekanisme konfigurasi Laravel 13 yang diverifikasi saat implementasi.

### Scheduler dan worker
- Scheduler harian membersihkan challenge/request kedaluwarsa dan retensi `login_attempts`/`security_events`.
- Worker queue Dashboard (jika queue dipakai untuk email/notifikasi) memakai queue/connection yang terpisah dari worker Payment Gateway agar tidak saling mengambil job.
- Production wajib jalankan worker dan scheduler terkelola.

### Backup, monitoring, dan recovery
- Backup database `payment_gateway` mencakup tabel user, session, dan tabel auth Dashboard; restore-test wajib sebelum go-live.
- Monitoring error rate, login failure rate, OTP delivery/latency, queue backlog, dan error integrasi Gateway.
- Log aplikasi tidak memuat secret/assertion/password/OTP.
- Prosedur rotasi private/public key assertion dan `DASHBOARD_ROOT_USER_IDS` didokumentasikan di runbook deployment.

### Gate production
- Gate egress Payment Gateway T-61 terverifikasi.
- T-89 Payment Gateway GO dan backup/restore/window disetujui.
- Konfigurasi assertion production, HTTPS, cookie secure, cache database, dan DB akses siap.
- Provider email production aktif dan teruji (bukan log/Mailpit).
- Uji end-to-end Dashboard ↔ Payment Gateway sandbox lulus.
- Review keamanan/checklist rilis selesai.

## 10. Keputusan dan Tindak Lanjut

### Keputusan yang sudah disepakati

1. Opsi A: login native Dashboard, identitas dari `payment_gateway.users`, Gateway tidak menyediakan login user; integrasi memakai signed assertion RS256.
2. Laravel 13 + Blade server-side + AblePro Bootstrap 5 + vanilla JS; tanpa Alpine.js/Livewire/Inertia/SPA.
3. Database yang sama `payment_gateway`; tabel existing dipakai ulang tanpa prefix; migration ledger Dashboard terpisah `dashboard_migrations`; DB user sama dengan Gateway.
4. Kontrak kepemilikan `users`: Dashboard boleh menulis `password`, `email`, `email_verified_at`, `remember_token` melalui flow terkontrol; role/status/account/organization hanya melalui API Gateway.
5. MFA Email OTP wajib setiap login untuk internal super-admin dan external Owner/Admin; 6 digit, TTL 5 menit, hash, sekali pakai, max 5 percobaan, resend cooldown 60 detik.
6. Session database, idle 30 menit, absolute 8 jam, remember-me nonaktif di MVP.
7. Perubahan email wajib password saat ini + verifikasi email baru; email lama aktif sampai sukses dan diberi notifikasi.
8. Email provider production ditunda; development memakai log/Mailpit; production wajib provider/SMTP nyata.
9. `code_referal` terkunci setelah tagihan/transaksi; koreksi luar biasa melalui CLI Gateway.
10. Tidak ada direct write ke tabel domain Gateway; audit domain tetap di Gateway, security event autentikasi di Dashboard.

### Tindak lanjut terbuka

- Penetapan provider/SMTP email production.
- Domain/subdomain dan TLS deployment Dashboard.
- Branding/logo/tema AblePro final dan verifikasi lisensi.
- Verifikasi requirement PHP/ekstensi Laravel 13 pada environment deployment.
- Kebijakan forced password change untuk user baru (opsional).
- Penguatan opsional: restricted DB user Dashboard (tanpa mengubah kontrak aplikasi).
- Kebijakan retensi detail `login_attempts` dan `security_events`.
- Penetapan SLA/performance target dan jadwal backup/restore production.
