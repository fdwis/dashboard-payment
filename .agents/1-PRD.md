# PRD — Dashboard Payment

**Status:** Draft baseline untuk pengerjaan proyek  
**Tanggal:** 2026-12-17  
**Sumber acuan:** `docs/dashboard-payment-reference.md`  
**Cakupan dokumen:** Product Requirements Document (PRD) untuk baseline implementasi; detail teknis lanjutan mengacu pada TECH-SPEC di dokumen referensi.

---

## 1. Visi & Tujuan

### Visi Produk
Dashboard Payment adalah aplikasi web terpisah dari Payment Gateway yang menjadi antarmuka operasional staf internal dan portal mandiri bagi organisasi eksternal/client. Dashboard menyediakan pengalaman terpusat untuk mengelola organisasi, pengguna, OAuth client, referral, URL webhook, signing key, IP whitelist, notify log, serta membaca data transaksi dan audit sesuai kewenangan role. Seluruh perubahan domain tetap dilakukan melalui API Payment Gateway menggunakan signed assertion, sehingga Dashboard tidak membuka akses tulis langsung ke data domain Payment Gateway.

### Tujuan Utama
1. **Menyediakan autentikasi aman terpusat** — login native, verifikasi email, reset/ubah password, ubah email, session aman, dan MFA Email OTP untuk user privileged.
2. **Memisahkan operasi internal dan portal tenant** — staf internal mengelola konfigurasi lintas tenant; Owner/Admin/Member hanya mengakses data dan konfigurasi organisasinya sendiri.
3. **Mencegah kebocoran akses dan secret** — isolasi tenant, otorisasi berbasis role, secret hanya tampil sekali, OTP/assertion/private key tidak pernah bocor ke browser/log.
4. **Menjadikan Payment Gateway sumber kebenaran domain** — seluruh mutasi melalui API Gateway dengan signed assertion RS256 dan audit domain di Gateway.
5. **Menyediakan pengalaman operasional yang jelas** — state loading/kosong/error/sukses, konfirmasi aksi sensitif, navigasi berbasis role, dan UI responsif.

### Value Proposition
- Satu pintu operasional untuk staf internal dan tenant tanpa memberi akses tulis langsung ke database domain Gateway.
- Keamanan berlapis: session database, MFA Email OTP, rate limit, audit keamanan, signed assertion per request, dan redaksi data sensitif.
- Isolasi tenant ditegakkan di backend Gateway sekaligus dicerminkan pada UI dan menu.
- Alur operasional yang konsisten untuk provisioning, referral, webhook, signing key, whitelist, retry notify, dan monitoring data.

---

## 2. User Persona

### Persona 1: Developer Root / Super-Admin Internal
- **Pekerjaan:** Developer atau administrator utama sistem pembayaran.
- **Level teknis:** Mahir.
- **Tujuan:** Mengelola organisasi, user eksternal, role internal, OAuth client, referral, URL, signing key, IP whitelist, serta memantau data dan audit lintas tenant.
- **Pain points:** Perubahan konfigurasi tersebar dan sulit diaudit; akses langsung ke database berisiko tinggi; perlindungan akun root dan secret produksi harus ketat.
- **Motivasi:** Menjalankan operasi Payment Gateway secara aman, terkontrol, dan tercatat tanpa membuka akses tulis langsung.

### Persona 2: Staf Admin Internal
- **Pekerjaan:** Staf operasional/support Payment Gateway.
- **Level teknis:** Menengah.
- **Tujuan:** Membaca data/log lintas tenant, melihat konfigurasi yang diizinkan, dan melakukan retry notify.
- **Pain points:** Kebutuhan investigasi cepat tetapi tidak boleh diberi hak mengubah konfigurasi tenant atau role.
- **Motivasi:** Menyelesaikan operasi dan troubleshooting harian dengan akses baca dan retry yang aman.

### Persona 3: Owner Organisasi Eksternal
- **Pekerjaan:** Pemilik atau penanggung jawab integrasi di organisasi client.
- **Level teknis:** Menengah.
- **Tujuan:** Mengelola profil, OAuth client, referral config, URL webhook, signing key, IP whitelist, retry notify, serta membaca data/log/audit organisasinya.
- **Pain points:** Harus dapat melakukan self-service tanpa menunggu staf internal, namun tetap terisolasi dari organisasi lain.
- **Motivasi:** Mengelola integrasi pembayaran organisasinya secara mandiri dan aman.

### Persona 4: Admin / Member Organisasi Eksternal
- **Pekerjaan:** Tim operasional atau teknis organisasi client.
- **Level teknis:** Menengah hingga pemula.
- **Tujuan:** Admin mengelola referral config, URL, IP whitelist, retry notify; Member membaca data/log/audit dan konfigurasi tenant.
- **Pain points:** Perlu akses sesuai tugas tanpa bisa mengubah secret, signing key, atau manajemen user.
- **Motivasi:** Berbagi tanggung jawab operasional dengan prinsip least privilege.

---

## 3. User Stories

### Modul Autentikasi & Keamanan Akun
- Sebagai pengguna, saya ingin login dengan email dan password agar dapat mengakses Dashboard sesuai area saya.
- Sebagai pengguna privileged, saya ingin menyelesaikan verifikasi OTP email setiap login agar akun saya lebih aman.
- Sebagai pengguna, saya ingin memverifikasi email agar dapat menyelesaikan login penuh.
- Sebagai pengguna, saya ingin mereset password melalui email agar dapat kembali mengakses akun jika lupa.
- Sebagai pengguna, saya ingin mengubah password dan email melalui verifikasi agar kredensial saya tetap aman.

### Modul Area Internal
- Sebagai super-admin internal, saya ingin membuat dan menonaktifkan organisasi eksternal beserta OAuth client, referral parent, dan `code_referal` agar provisioning berjalan atomik.
- Sebagai super-admin internal, saya ingin mengelola user eksternal per organisasi agar akses tenant tetap terkontrol.
- Sebagai developer root, saya ingin memberi atau mencabut role admin internal agar kewenangan staf dapat dikelola dengan aman.
- Sebagai staf internal, saya ingin membaca data, log, dan audit lintas tenant serta melakukan retry notify agar dapat mendukung operasional.
- Sebagai super-admin internal, saya ingin mengelola OAuth client, referral, URL webhook, signing key, dan IP whitelist agar konfigurasi klien terkendali.

### Modul Portal Eksternal
- Sebagai Owner organisasi, saya ingin mengelola OAuth client, referral config, URL webhook, signing key, IP whitelist, dan retry notify agar integrasi organisasi dapat dikelola mandiri.
- Sebagai Admin organisasi, saya ingin mengelola referral config, URL webhook, IP whitelist, dan retry notify agar operasional tenant berjalan tanpa akses secret.
- Sebagai Member organisasi, saya ingin membaca data, log, audit, dan konfigurasi tenant agar dapat memantau kondisi tanpa mengubah apa pun.
- Sebagai pengguna portal, saya ingin akses ke data organisasi lain tidak pernah terbuka agar isolasi tenant terjaga.

### Modul UX & Keamanan Operasional
- Sebagai pengguna, saya ingin melihat state loading, kosong, error, dan sukses yang jelas agar saya memahami hasil setiap aksi.
- Sebagai pengguna, saya ingin secret hanya ditampilkan sekali dengan konfirmasi pada aksi sensitif agar risiko kebocoran dapat dikurangi.

---

## 4. Functional Requirements

### Modul Autentikasi & Keamanan Akun

**FR-01: Login Native**
- **Input:** Email dan password pada halaman login Dashboard.
- **Proses:** Verifikasi kredensial terhadap `payment_gateway.users`, cek `status=active`, verifikasi email, role, dan tipe akun. User privileged diarahkan ke MFA sebelum session login penuh.
- **Output:** Session terautentikasi dan redirect ke area internal atau portal; atau pesan error generik.
- **Aturan:** Tidak ada login melalui API Gateway; pesan gagal tidak membedakan email tidak ada, password salah, atau akun inactive; session ID diregenerasi setelah login berhasil.

**FR-02: Verifikasi Email**
- **Input:** Permintaan verifikasi/resend untuk email user.
- **Proses:** Mengirim link/kode verifikasi via Laravel Mail; verifikasi mengisi `users.email_verified_at`.
- **Output:** Status email terverifikasi dan akses fitur terproteksi terbuka.
- **Aturan:** User belum terverifikasi tidak boleh menyelesaikan login penuh; resend dibatasi rate limit/cooldown; link memakai signed URL dan expiry.

**FR-03: MFA Email OTP**
- **Input:** Permintaan OTP setelah password valid untuk privileged user dan input OTP 6 digit.
- **Proses:** Membuat OTP acak kriptografis, menyimpan hash dan metadata challenge, mengirim ke email terverifikasi, lalu memverifikasi OTP secara constant-time.
- **Output:** Session login penuh setelah OTP benar; challenge ditandai consumed.
- **Aturan:** Wajib untuk internal super-admin dan external Owner/Admin; TTL 5 menit; sekali pakai; maksimal 5 percobaan; resend cooldown 60 detik; OTP tidak pernah disimpan plaintext; session pending tidak boleh mengakses route terproteksi.

**FR-04: Reset Password**
- **Input:** Permintaan reset berdasarkan email dan token reset.
- **Proses:** Mengirim link reset via email; user menetapkan password baru; token sekali pakai dan memiliki expiry.
- **Output:** Password berubah, token dihapus/consumed, session lama dan `remember_token` diinvalidasi.
- **Aturan:** Respons permintaan reset selalu generik; password minimal 8 karakter dan maksimum 255 karakter; tidak ada password plaintext di log; user harus login ulang dan privileged menjalani MFA lagi.

**FR-05: Ubah Password**
- **Input:** Password saat ini, password baru, dan konfirmasi password baru.
- **Proses:** Memverifikasi password saat ini, memvalidasi password baru, menyimpan hash, dan menginvalidasi session lain.
- **Output:** Password diperbarui dan security event tercatat.
- **Aturan:** Wajib login penuh dan email terverifikasi; session saat ini diregenerasi atau diarahkan login ulang sesuai kebijakan keamanan.

**FR-06: Ubah Email**
- **Input:** Email baru dan password saat ini.
- **Proses:** Verifikasi password, validasi format/keunikan email, membuat `email_change_requests`, mengirim verifikasi ke email baru, lalu setelah verifikasi memperbarui `users.email` dan `email_verified_at` secara atomik.
- **Output:** Email berubah setelah verifikasi sukses; email lama tetap aktif sampai verifikasi selesai.
- **Aturan:** Email lama diberi notifikasi setelah perubahan; session lain diinvalidasi; token reset password tidak relevan dibersihkan; perubahan email tidak mengubah role/status/organisasi.

**FR-07: Logout dan Lifecycle Session**
- **Input:** Aksi logout atau perubahan status akun/keamanan.
- **Proses:** Menginvalidasi session, meregenerasi token CSRF, menghapus cookie session, dan mencatat security event bila user terautentikasi.
- **Output:** User kembali ke halaman login dan session tidak dapat digunakan ulang.
- **Aturan:** Session database; idle timeout 30 menit; absolute timeout 8 jam; remember-me nonaktif untuk semua user di MVP.

**FR-08: Proteksi Login, Rate Limit, dan Audit Keamanan**
- **Input:** Percobaan login, OTP, resend verifikasi, reset password, dan perubahan email.
- **Proses:** Rate limiter dan pencatatan `login_attempts`/`security_events` membatasi brute force tanpa menyimpan credential.
- **Output:** HTTP 429 atau pesan generik saat batas tercapai; audit keamanan tersimpan.
- **Aturan:** Error message tidak boleh membocorkan status akun; percobaan OTP dibatasi per challenge dan per user/IP; metadata audit hanya berisi data aman.

### Modul Integrasi & Area Internal

**FR-09: Integrasi Payment Gateway dan Signed Assertion**
- **Input:** Request Dashboard yang membutuhkan data/mutasi Gateway.
- **Proses:** Backend Dashboard memanggil API Gateway dengan `X-Dashboard-Assertion` RS256 per request; `jti` unik; binding method, path/query, dan hash body; error Gateway dipetakan ke UX.
- **Output:** Data atau hasil mutasi Gateway yang aman ditampilkan ke user.
- **Aturan:** Tidak ada panggilan langsung browser ke Gateway; private key/assertion tidak pernah dikirim ke browser atau dicatat; mutasi tidak di-retry otomatis; `401` menghapus session dan redirect login.

**FR-10: Manajemen Organisasi Eksternal**
- **Input:** Form create/update/revoke organisasi, termasuk nama dan `code_referal` saat provisioning.
- **Proses:** Memanggil API admin Gateway untuk provisioning atomik organisasi + OAuth client + referral parent + `code_referal`.
- **Output:** Organisasi aktif/nonaktif, metadata OAuth client, referral parent, dan `code_referal`; secret client hanya tampil sekali.
- **Aturan:** 1 organisasi = 1 OAuth client = 1 referral parent; `code_referal` terkunci setelah ada tagihan/transaksi (`409`); revoke menonaktifkan tanpa hard delete dan tanpa auto-reactivate; koreksi paksa hanya via CLI Gateway.

**FR-11: Manajemen User Eksternal dan Role Internal**
- **Input:** Form create/list/detail/deactivate/reactivate user eksternal; daftar user internal untuk developer root; aksi root untuk memberi/mencabut role admin internal.
- **Proses:** User eksternal dan mutasi role internal memanggil endpoint admin Gateway. Daftar user internal dibaca Dashboard dari tabel auth `users` lokal dengan filter `account_type=internal` (Gateway tidak menyediakan `GET /api/admin/users`); perubahan role tetap memanggil `PATCH /api/admin/users/{userId}/role`.
- **Output:** User eksternal dengan `account_type=external`, `organization_id`, `organization_role`, status, dan `email_verified_at`; daftar user internal dengan metadata aman; perubahan role internal tercatat di audit Gateway.
- **Aturan:** Manajemen user eksternal hanya super-admin internal; tidak ada self-registration atau hard delete; user eksternal tidak bisa menjadi internal; target root, assignment `super-admin`, dan field tambahan ditolak; daftar dan aksi role hanya untuk developer root; daftar user internal tidak boleh ditulis langsung ke database.

**FR-12: OAuth Client**
- **Input:** Aksi internal super-admin atau Owner tenant untuk melihat/mengubah nama/regenerasi secret/mencabut client.
- **Proses:** Memanggil endpoint admin atau portal Gateway sesuai area.
- **Output:** Metadata client; plaintext secret hanya muncul sekali saat create/regenerate.
- **Aturan:** Hanya first-party `client_credentials`; internal staff tidak mengakses manajemen client; client revoked tidak dapat diedit/diregenerasi; UI menampilkan peringatan secret sekali tampil.

**FR-13: Referral Parent dan `code_referal`**
- **Input:** Form list/detail/create/update referral parent oleh super-admin internal; pembacaan oleh internal staff dan portal. Pada create, `client_id` dipilih dari lookup OAuth Client aktif.
- **Proses:** Memanggil endpoint referral parent Gateway. Form create mengambil opsi OAuth Client dari endpoint admin OAuth client aktif dan menampilkan pilihan berdasarkan nama/Client ID.
- **Output:** Mapping `client_id`–`code_referal`, status approval URL, dan jumlah config anak.
- **Aturan:** `client_id` valid dan unik; `code_referal` 6 digit unik; terkunci setelah ada tagihan/transaksi (`409`); portal tidak memiliki endpoint create/update referral parent. Lookup OAuth Client mengambil seluruh halaman agar pilihan tidak terpotong di 50 item; validasi final tetap di Gateway.

**FR-14: Referral Notify Config dan URL Webhook**
- **Input:** Form config anak (jenis pembayaran dari lookup dan display name), archive/restore, dan approval/replacement/revoke URL. Pada create portal, OAuth Client ID dan Referral Client ID terisi otomatis dari profil organisasi.
- **Proses:** Memanggil endpoint config dan `notify-url` admin/portal Gateway. Form create portal mengambil `oauth_client_id`/`referal_client_id` dari `GET /api/portal/organization`, lookup jenis pembayaran dari `GET /api/portal/payment-types`, dan mengirim `POST /api/portal/referral-notify-configs` hanya dengan `jenis_pembayaran_id` dan `display_name`.
- **Output:** Config aktif/arsip, URL tersimpan, status approval, dan URL efektif.
- **Aturan:** Unique `(referal_client_id, jenis_pembayaran_id)`; URL induk menjadi fallback; URL harus lolos `NotifyUrlPolicy` (`422` jika gagal); `DELETE` config adalah archive; auto-approval massal hanya melalui command Gateway, bukan aksi UI. Create portal tidak mengirim `referal_client_id` (Gateway menetapkannya dari organisasi dan menolak field tersebut di body); `display_name` maksimal 100 karakter; lookup portal tidak memakai endpoint client `/api/referensi/payment-type`. Pada area admin, create dan filter memakai select Referral Parent serta select Jenis Pembayaran dari lookup admin; OAuth Client dan Referral Parent lookup mengambil seluruh halaman.

**FR-15: Lifecycle Signing Key Webhook**
- **Input:** Aksi terbitkan, aktivasi/rotasi, dan cabut signing key.
- **Proses:** Memanggil endpoint webhook key admin/portal Gateway.
- **Output:** Metadata key (`key_id`, status, timestamp); plaintext secret hanya sekali saat issue/rotate.
- **Aturan:** Hanya super-admin internal dan Owner tenant yang dapat mengakses; Admin/Member dan internal staff non-super-admin ditolak; secret tidak dicatat atau ditampilkan ulang; status `pending`, `active`, `retiring`, `revoked`.

**FR-16: IP Whitelist**
- **Input:** CRUD entri CIDR dan label.
- **Proses:** Memanggil endpoint IP whitelist admin/portal Gateway.
- **Output:** Entri IP whitelist beserta metadata `enforcement_active: false`.
- **Aturan:** CIDR kanonis; revoke menonaktifkan tanpa hard delete; internal staff dan Member hanya membaca; UI wajib menjelaskan bahwa enforcement belum aktif.

**FR-17: Notify Log dan Retry**
- **Input:** Filter/daftar/detail notify log dan aksi retry satu/batch.
- **Proses:** Memanggil endpoint notify-log admin/portal Gateway.
- **Output:** Status pengiriman, jumlah percobaan, dan hasil retry; payload sensitif diredaksi.
- **Aturan:** Internal staff/super-admin dan Owner/Admin tenant dapat retry sesuai kewenangan; Member hanya membaca; retry mengikuti aturan Gateway dan snapshot endpoint usang ditolak.

**FR-18: Read Data dan Audit Log**
- **Input:** Filter, pencarian, dan pagination data tagihan, pembayaran, transaksi, log bank, serta audit log.
- **Proses:** Memanggil endpoint admin/portal Gateway yang tenant-scoped untuk portal.
- **Output:** Daftar/detail read-only dengan metadata aman dan redaksi sensitif.
- **Aturan:** Tidak ada endpoint mutasi audit; akses lintas tenant oleh user eksternal menghasilkan `404` generik; audit internal global dan metadata rahasia tetap tersembunyi dari tenant.

### Modul Portal Eksternal & UX

**FR-19: Profil Organisasi dan Isolasi Tenant**
- **Input:** Permintaan user eksternal terautentikasi.
- **Proses:** Dashboard memvalidasi session dan meneruskan request portal menggunakan assertion user; `organization_id` diambil dari identitas/session Gateway, bukan input browser.
- **Output:** Data organisasi dan seluruh resource tenant-scoped sesuai role.
- **Aturan:** User eksternal hanya milik satu organisasi; akses resource tenant lain menghasilkan `404`; Owner/Admin/Member mengikuti matriks kewenangan.

**FR-20: Blokir Organisasi Nonaktif**
- **Input:** Request portal dari user organisasi nonaktif.
- **Proses:** Gateway menolak akses; Dashboard menangani error dan mengakhiri session atau menampilkan halaman akses dihentikan.
- **Output:** User tidak dapat melihat atau mengubah data tenant.
- **Aturan:** Tidak ada reaktivasi otomatis dari Dashboard.

**FR-21: UX Berbasis Role, State, Secret, Konfirmasi, dan Aksesibilitas**
- **Input:** Interaksi user pada seluruh halaman internal dan portal.
- **Proses:** Menyembunyikan menu/aksi sesuai role, menampilkan state loading/kosong/error/sukses/read-only, menampilkan secret hanya sekali, meminta konfirmasi aksi sensitif, dan mengelola fokus/`aria-live`.
- **Output:** Antarmuka responsif yang aman dan mudah digunakan.
- **Aturan:** Penyembunyian menu bukan pengganti otorisasi API; semua output di-escape; konfirmasi wajib untuk revoke, archive, regenerate secret, retry batch, perubahan role/status; bahasa UI utama Bahasa Indonesia.

---

## 5. Non-Functional Requirements

### Keamanan
- Password di-hash dengan bcrypt yang kompatibel dengan `payment_gateway.users`.
- OTP di-hash, sekali pakai, TTL 5 menit, maksimal 5 percobaan, resend cooldown 60 detik.
- Session database dengan cookie unik `HttpOnly`, `Secure` di production, `SameSite`, CSRF, CSP, dan proteksi XSS.
- Rate limit untuk login, OTP, reset password, verifikasi email, dan perubahan email.
- Private key assertion hanya di server Dashboard; tidak pernah dikirim ke browser atau dicatat.
- Log dan audit tidak memuat password, hash password, OTP, token reset, assertion, private key, client secret, atau signing key; gunakan allowlist metadata.
- Root protection: akun developer root tidak dapat diturunkan, dihapus, atau dinonaktifkan; `DASHBOARD_ROOT_USER_IDS` gagal tertutup.

### Performa dan Ketersediaan
- Target SLA, response time, throughput, dan availability belum ditetapkan dan perlu disepakati terpisah.
- Semua halaman daftar wajib pagination server-side; filter tidak boleh memuat seluruh data tanpa batas.
- Request ke Gateway memiliki timeout terukur dan tidak melakukan retry otomatis untuk mutasi.
- Production wajib menjalankan scheduler dan worker queue yang terpisah dari worker Gateway.

### Observability
- Security event Dashboard (login sukses/gagal, MFA gagal/berhasil, reset password, perubahan email/password, logout) tercatat tanpa credential.
- Request ID/korelasi Dashboard–Gateway disertakan bila kontrak Gateway menyediakan `request_id`.
- Monitoring mencakup error rate, login failure rate, OTP delivery/latency, queue backlog, dan error integrasi Gateway.

### Kompatibilitas dan Maintainability
- Dashboard tidak mengubah nama field API Gateway.
- Perbedaan status code Gateway dipetakan konsisten ke UX (`401`, `403`, `404`, `409`, `422`, `429`, `5xx`).
- Tidak ada direct write Dashboard ke tabel domain Gateway; migration ledger Dashboard terpisah di `dashboard_migrations`.
- Stack: Laravel 13, Blade server-side, Bootstrap 5/AblePro, vanilla JavaScript; tanpa Alpine.js, Livewire, Inertia, jQuery, atau SPA framework.

### Usability dan Aksesibilitas
- Layout responsif desktop/mobile.
- Label eksplisit, error terhubung ke field, fokus dialog terkelola, navigasi keyboard, dan pesan flash memakai `aria-live`.
- Copy UI utama Bahasa Indonesia; istilah teknis/field API mengikuti kontrak Gateway.
- Halaman memiliki state loading, kosong, error, sukses, dan read-only/disabled bila relevan.

---

## 6. Out of Scope & Dependensi

### Out of Scope (Tidak Dikerjakan di V1)
- Login/OAuth authorization server untuk user Dashboard di Payment Gateway.
- Direct write Dashboard ke tabel domain Payment Gateway (`tagihans`, `pembayarans`, `transactions`, `notify_logs`, `logs`, `oauth_clients`, `referal_clients`, `organizations`, `audit_logs`, dan tabel domain lain).
- Pemrosesan inti payment gateway, callback H2H bank, dan pengiriman webhook.
- Registrasi mandiri organisasi atau user.
- Hard delete organisasi, user, OAuth client, referral parent, atau audit.
- Integrasi OIDC/IdP eksternal pada fase awal.
- UI mobile native.
- Penetapan provider email production pada tahap dokumen ini.
- Koreksi paksa `code_referal` setelah terkunci melalui UI; hanya melalui CLI Gateway.
- Auto-approval massal URL legacy melalui UI; hanya melalui command Gateway terkontrol.

### Dependensi
- **Payment Gateway API:** endpoint `/api/admin/*` dan `/api/portal/*` untuk seluruh operasi domain.
- **Database bersama `payment_gateway`:** tabel existing (`users`, `sessions`, `password_reset_tokens`, `cache`) dan tabel auth Dashboard baru (`mfa_challenges`, `email_change_requests`, `login_attempts`, `security_events`).
- **Signed assertion RS256:** konfigurasi key, `kid`, issuer, audience, dan replay protection `jti` di Gateway.
- **Laravel Mail:** log/Mailpit untuk development; provider/SMTP nyata wajib untuk production.
- **AblePro/Bootstrap 5:** aset dan lisensi diverifikasi saat implementasi.
- **Laravel 13 dan ekstensi PHP:** verifikasi requirement environment deployment.
- **Scheduler dan queue worker:** pembersihan challenge/request kedaluwarsa, retensi audit, dan pengiriman email.
- **Gate rollout production:** egress Gateway T-61, T-89 GO, backup/restore test, konfigurasi production, provider email production, dan uji end-to-end sandbox.

### Asumsi
- Pengguna memiliki koneksi internet dan email aktif.
- Payment Gateway tetap menjadi penentu akhir otorisasi dan tenant isolation.
- Dashboard dan Gateway berbagi database `payment_gateway` dengan DB user yang sama; batas kepemilikan ditegakkan di aplikasi, code review, dan test arsitektur.
- Seluruh kode dan konfigurasi mengikuti kontrak API Gateway yang sudah berjalan; tidak ada perubahan kontrak Gateway tanpa persetujuan terpisah.
- Target SLA, retensi detail audit, dan provider email production akan ditetapkan sebelum go-live.

### Tindak Lanjut Terbuka
- Penetapan provider/SMTP email production.
- Domain/subdomain dan TLS deployment Dashboard.
- Branding/logo/tema AblePro final dan verifikasi lisensi.
- Verifikasi requirement PHP/ekstensi Laravel 13 pada environment deployment.
- Kebijakan forced password change untuk user baru.
- Penguatan opsional restricted DB user Dashboard.
- Kebijakan retensi `login_attempts` dan `security_events`.
- Penetapan SLA/performance target dan jadwal backup/restore production.

---

**Baseline keputusan yang mengikat implementasi:** login native dengan identitas dari `payment_gateway.users`; integrasi wajib signed assertion RS256; MFA Email OTP untuk privileged user; session database idle 30 menit/absolute 8 jam; tidak ada direct write domain; `code_referal` terkunci setelah transaksi; secret hanya tampil sekali; semua aksi sensitif dikonfirmasi dan diaudit tanpa credential.
