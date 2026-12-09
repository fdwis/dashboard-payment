# Product Requirements Document — Payment Gateway Dashboard

**Status:** Disetujui oleh pengguna.

## 1. Visi & Tujuan

### Visi Produk
Menyediakan dashboard internal yang aman dan mudah digunakan tim operasional serta developer root untuk mengelola layanan Payment Gateway melalui API resminya. Dashboard menampilkan fitur sesuai kewenangan pengguna dan menyediakan jejak audit yang jelas, tanpa menulis langsung ke data domain Payment Gateway.

### Tujuan Utama
1. **Memusatkan kontrol operasional** — tim dapat mengelola OAuth client, konfigurasi referral dan URL webhook, log/retry webhook, serta IP whitelist dari satu dashboard.
2. **Membatasi aksi berdasarkan kewenangan** — fitur sensitif seperti pengelolaan role dan lifecycle server key hanya tersedia bagi developer root/super-admin; API tetap menjadi penegak otorisasi.
3. **Mendukung audit operasional** — perubahan penting dapat ditelusuri berdasarkan actor dan riwayat yang disediakan kontrak API.
4. **Menjaga batas integrasi** — operasi domain dilakukan lewat REST API dengan assertion operator per request; dashboard tidak melakukan direct write ke tabel domain.

### Value Proposition
- **Aman:** akses dan tindakan sensitif mengikuti role serta kontrak assertion API.
- **Teraudit:** perubahan operasional meninggalkan jejak yang bisa ditelusuri.
- **Terpusat:** tim operasional mengelola fitur gateway yang tercakup kontrak dari satu antarmuka.

### Keputusan Integrasi
- Login staf memverifikasi hash bcrypt melalui koneksi read-only ke database Payment Gateway.
- Dashboard mengelola akun staf melalui koneksi database terpisah dengan hak tulis terbatas; perubahan role tetap melalui API.
- Histori audit dibaca melalui koneksi database read-only. Cara pencatatan audit untuk aksi pengelolaan akun perlu dirinci sebelum implementasi.

## 2. User Persona

### Persona 1: Staf Operasional
- **Pekerjaan:** Mengelola konfigurasi dan aktivitas operasional Payment Gateway.
- **Level teknis:** Menengah; memahami client API dan konfigurasi webhook.
- **Tujuan:** Mengelola OAuth client, konfigurasi referral dan URL webhook, memeriksa log, menjalankan retry yang diperlukan, serta mengatur IP whitelist.
- **Pain points:** Informasi dan tindakan operasional tersebar; sulit memastikan URL webhook sudah disetujui atau memahami status dan hasil retry.
- **Motivasi:** Menyelesaikan pekerjaan operasional dengan cepat, aman, dan dapat ditelusuri.
- **Batas kewenangan:** Tidak mengelola role admin atau lifecycle server key webhook. Status whitelist tidak boleh disalahartikan sebagai penegakan akses jaringan.

### Persona 2: Developer Root
- **Pekerjaan:** Mengelola akses staf dan kontrol administratif Payment Gateway.
- **Level teknis:** Mahir.
- **Tujuan:** Memprovisikan dan mengelola akun staf, memberi atau mencabut role admin, serta mengelola lifecycle server key webhook.
- **Pain points:** Aksi sensitif berisiko jika identitas actor, kewenangan, atau riwayat perubahan tidak jelas.
- **Motivasi:** Menjaga akses tetap terkendali dan memastikan tindakan administratif dapat diaudit.
- **Batas kewenangan:** Identitas root ditentukan melalui konfigurasi deployment; akun root tidak dapat diubah atau dinonaktifkan melalui alur dashboard/API biasa.

## 3. User Stories

### Modul Autentikasi & Akun
1. Sebagai staf, saya ingin login ke dashboard agar dapat mengakses fitur sesuai akun dan kewenangan saya.
2. Sebagai developer root, saya ingin memprovisikan dan mengelola akun staf agar akses dashboard diberikan secara terkendali.
3. Sebagai developer root, saya ingin memberi atau mencabut role admin agar kewenangan staf dapat disesuaikan.

### Modul OAuth Client
4. Sebagai staf yang berwenang, saya ingin melihat dan mencari OAuth client agar dapat menemukan client yang perlu dikelola.
5. Sebagai staf yang berwenang, saya ingin membuat client dan melihat secret saat pertama kali diterbitkan agar dapat menyimpannya dengan aman.
6. Sebagai staf yang berwenang, saya ingin mengubah nama, merotasi secret, atau mencabut client agar siklus hidup integrasi dapat dikelola.

### Modul Referral & Webhook
7. Sebagai staf operasional, saya ingin melihat referral dan konfigurasi notifikasi per jenis pembayaran agar dapat memahami konfigurasi yang berlaku.
8. Sebagai staf operasional, saya ingin mengatur serta menyetujui atau mencabut URL webhook agar tujuan notifikasi tetap terkontrol.
9. Sebagai staf operasional, saya ingin melihat log webhook dan detail kegagalannya agar dapat menentukan tindakan berikutnya.
10. Sebagai staf operasional, saya ingin me-retry webhook yang memenuhi aturan retry agar notifikasi yang gagal dapat dikirim ulang.
11. Sebagai developer root, saya ingin menerbitkan, mengaktifkan, merotasi, atau mencabut server key webhook agar kredensial webhook dapat dikelola sesuai prosedur.

### Modul IP Whitelist & Audit
12. Sebagai staf operasional, saya ingin menambah, melihat, dan mencabut konfigurasi IP whitelist agar daftar konfigurasi tetap terkelola; saya juga ingin melihat bahwa enforcement belum aktif.
13. Sebagai pengguna yang berwenang, saya ingin melihat riwayat perubahan yang tersedia agar dapat menelusuri siapa melakukan perubahan dan kapan.

## 4. Functional Requirements

### Modul Akses & Integrasi

**FR-01: Login Staf**
- **Input:** Kredensial staf.
- **Proses:** Dashboard mengautentikasi pengguna menggunakan metode yang telah diputuskan.
- **Output:** Sesi dashboard untuk akun yang valid.
- **Aturan bisnis:** Login menggunakan verifikasi hash bcrypt dari koneksi read-only ke database Payment Gateway. Koneksi login tidak diberi hak untuk menulis data.

**FR-02: Assertion Operator API**
- **Input:** Identitas staf aktif dan detail request API.
- **Proses:** Backend dashboard menandatangani JWT RS256 baru untuk setiap request, termasuk method, request-target, hash body mentah, timestamp, `kid`, dan `jti`.
- **Output:** Request ke Payment Gateway membawa `X-Dashboard-Assertion`.
- **Aturan bisnis:** Assertion berlaku maksimal 60 detik, `jti` unik per request, dan assertion bukan Passport Bearer token. Private key hanya berada di secret manager/konfigurasi deployment terlindungi.

**FR-03: Otorisasi Fitur**
- **Input:** Role dan status staf yang tervalidasi API.
- **Proses:** Dashboard menampilkan tindakan sesuai peran pengguna.
- **Output:** Aksi yang sesuai tersedia pada antarmuka.
- **Aturan bisnis:** UI bukan pengganti otorisasi API. Akun inactive ditolak; hanya super-admin yang dapat melakukan tindakan khusus super-admin.

**FR-04: Pengelolaan Akun Staf**
- **Input:** Data akun dan perubahan status/kredensial.
- **Proses:** Developer root menjalankan workflow pengelolaan akun melalui database dengan hak tulis terbatas.
- **Output:** Akun staf dikelola melalui dashboard.
- **Aturan bisnis:** Dashboard tidak mengubah `role` secara langsung. Perubahan role dilakukan melalui API. Tidak ada hard-delete; akun root dikelola melalui prosedur deployment aman.

**FR-05: Pengelolaan Role Admin**
- **Input:** ID pengguna, role `admin` atau `null`, dan alasan opsional.
- **Proses:** Super-admin mengirim perubahan melalui `PATCH /api/admin/users/{userId}/role`.
- **Output:** Role target diperbarui atau API mengembalikan error terdefinisi.
- **Aturan bisnis:** Hanya developer root aktif yang ditetapkan dan ber-role super-admin yang dapat mengubah role. Target root dan role super-admin tidak dapat diubah melalui fitur ini.

### Modul OAuth Client

**FR-06: Daftar dan Detail OAuth Client**
- **Input:** Filter status revoked dan pilihan halaman.
- **Proses:** Dashboard meminta daftar atau detail client dari API.
- **Output:** Data client tanpa secret; daftar memakai pagination tetap 50 item per halaman.
- **Aturan bisnis:** Hanya first-party client dengan grant `client_credentials` yang termasuk cakupan.

**FR-07: Pembuatan OAuth Client**
- **Input:** Nama client.
- **Proses:** Dashboard mengirim permintaan pembuatan ke API.
- **Output:** Data client dan `client_secret` plaintext satu kali.
- **Aturan bisnis:** Secret harus ditampilkan hanya saat diterima dan tidak boleh masuk log. Body hanya menerima `name`.

**FR-08: Perubahan dan Pencabutan OAuth Client**
- **Input:** ID client serta nama baru atau permintaan revoke.
- **Proses:** Dashboard mengubah nama melalui `PATCH` atau melakukan revoke melalui `DELETE`.
- **Output:** Status/perubahan client ditampilkan.
- **Aturan bisnis:** Revoke bukan hard-delete. Client revoked tidak dapat diedit atau dirotasi secret.

**FR-09: Rotasi Secret OAuth Client**
- **Input:** ID client yang aktif.
- **Proses:** Dashboard meminta regenerasi secret ke API.
- **Output:** Secret baru ditampilkan satu kali.
- **Aturan bisnis:** Rotasi mencabut token aktif client; secret lama tidak dapat dibaca kembali.

### Modul Referral & Webhook

**FR-10: Pengelolaan Konfigurasi Referral**
- **Input:** Referral induk, jenis pembayaran, label, dan URL override opsional.
- **Proses:** Dashboard membaca atau mengelola konfigurasi referral melalui endpoint API yang tersedia.
- **Output:** Daftar/detail konfigurasi, termasuk status yang diperlukan untuk operasional.
- **Aturan bisnis:** Maksimal satu konfigurasi per pasangan referral induk dan jenis pembayaran. Penghapusan konfigurasi anak menggunakan archive, bukan hard-delete.

**FR-11: Persetujuan dan Pencabutan URL Webhook**
- **Input:** URL dan alasan opsional.
- **Proses:** Dashboard meminta approval/replacement atau revoke untuk URL induk maupun anak.
- **Output:** Status URL dan hasil operasi.
- **Aturan bisnis:** URL aktif harus disetujui; production mewajibkan HTTPS dan batas panjang 255 karakter. URL anak yang tidak aktif/tidak disetujui/null memakai URL induk hanya bila induk juga disetujui.

**FR-12: Lifecycle Server Key Webhook**
- **Input:** Referral induk atau ID key dan aksi lifecycle.
- **Proses:** Super-admin menerbitkan, mengaktifkan, merotasi, atau mencabut key melalui endpoint API.
- **Output:** Metadata key; secret hanya ditampilkan satu kali saat penerbitan/rotasi.
- **Aturan bisnis:** Hanya super-admin aktif yang berwenang. Dashboard tidak menyimpan secret ke log; rotasi mengikuti prosedur overlap key.

**FR-13: Log dan Retry Webhook**
- **Input:** Filter/ID log dan permintaan retry.
- **Proses:** Dashboard membaca log/detail dan meminta retry melalui API.
- **Output:** Detail status dan hasil permintaan retry.
- **Aturan bisnis:** Semua respons 2xx dianggap ACK; 429, 5xx, timeout, dan network failure dapat dicoba ulang; 4xx selain 429 tidak otomatis di-retry. Retry memakai `event_id` yang sama dan menghitung ulang signature dengan key aktif saat dikirim.

### Modul IP Whitelist & Audit

**FR-14: Pengelolaan IP Whitelist**
- **Input:** CIDR, label/alasan, dan aksi aktif atau revoke.
- **Proses:** Dashboard mengelola data melalui `/api/admin/ip-whitelists`.
- **Output:** Daftar dan status konfigurasi whitelist.
- **Aturan bisnis:** CIDR IPv4/IPv6 disimpan kanonis; revoke menonaktifkan tanpa hard-delete. UI harus menyatakan enforcement belum aktif dan konfigurasi ini tidak membatasi callback H2H.

**FR-15: Riwayat Audit**
- **Input:** Filter histori berdasarkan subjek, event, atau waktu jika tersedia.
- **Proses:** Dashboard membaca histori audit dari database Payment Gateway menggunakan koneksi read-only.
- **Output:** Actor, subjek, aksi, waktu, dan metadata perubahan yang aman.
- **Aturan bisnis:** Jangan menampilkan atau menyimpan password/hash, secret, assertion, token, signature, atau kredensial. Query mengikuti schema/index aktual.

**FR-16: Penanganan Error API**
- **Input:** Respons error atau kegagalan koneksi API.
- **Proses:** Dashboard memetakan error ke pesan dan tindakan yang aman.
- **Output:** Pesan yang membantu pengguna tanpa membocorkan detail sensitif.
- **Aturan bisnis:** Pertahankan status dan envelope error API; assertion tidak valid diperlakukan sebagai autentikasi gagal. Retry request yang gagal memerlukan assertion baru.

## 5. Non-Functional Requirements

### Keamanan
- Seluruh komunikasi dashboard–API menggunakan HTTPS pada production.
- Setiap request API memakai assertion operator RS256 baru yang terikat pada method, request-target, dan body mentah.
- Private key assertion disimpan di secret manager/konfigurasi deployment terlindungi, tidak di repository, respons UI, atau log.
- Role dan status diverifikasi oleh API; dashboard tidak boleh menganggap pembatasan UI sebagai kontrol keamanan.
- Secret OAuth dan server key hanya ditampilkan saat diterbitkan/dirotasi dan tidak pernah dicatat ke log.
- Pesan error tidak membocorkan keberadaan/status akun, kredensial, key, maupun detail internal.
- Validasi URL webhook dan perlindungan egress mengikuti kontrak API; whitelist tidak boleh diklaim sebagai penegakan akses jaringan.

### Auditabilitas
- Aksi penting harus memakai endpoint API yang mencatat actor dan perubahan sesuai kontrak.
- Histori ditampilkan dari sumber yang disetujui; akses audit menggunakan koneksi read-only.
- Aksi pengelolaan akun dashboard harus diaudit. Cara mencatatnya secara atomik dengan perubahan akun perlu divalidasi sebelum implementasi.
- Perubahan sensitif tidak boleh menghilangkan jejak audit atau melakukan hard-delete jika kontrak mensyaratkan revoke/archive.

### Performa & Ketersediaan
- Daftar OAuth client mengikuti pagination API sebanyak 50 item per halaman.
- Target waktu muat dashboard, respons API, dan ketersediaan layanan perlu ditetapkan berdasarkan kebutuhan operasional dan kapasitas API; kontrak belum memberikan target angka.
- Kegagalan API ditampilkan dengan jelas dan tidak memicu retry yang melanggar aturan retry webhook atau pemakaian assertion sekali pakai.

### Usability & Aksesibilitas
- Antarmuka berbahasa Indonesia dan responsif untuk desktop, tablet, serta perangkat mobile.
- Status aktif, revoked, archived, approved, pending, dan enforcement whitelist dibedakan dengan jelas.
- Aksi sensitif seperti revoke, rotasi key, perubahan role, dan reset password menampilkan konfirmasi serta konteks dampaknya.
- Secret yang hanya tersedia sekali disertai peringatan untuk menyimpannya dengan aman.

### Kompatibilitas & Integrasi
- Dashboard mengikuti method, path, payload, response, dan envelope API; detail kontrak yang belum lengkap harus dikonfirmasi sebelum implementasi.
- Parameter request-target, query string, dan byte body harus tetap persis sama dengan yang ditandatangani assertion.
- Tanggal/waktu, status, dan error API ditampilkan tanpa mengubah makna sumbernya.

### Operasional & Konfigurasi
- Konfigurasi issuer, audience, key ID aktif, serta private key disediakan melalui konfigurasi deployment/secret manager.
- Rotasi key mendukung masa overlap sesuai kontrak API.
- Nilai rahasia tidak dicetak saat debugging; file key dan `.env` bernilai rahasia tidak boleh di-commit.
- Provisioning developer root bergantung pada workflow deployment aman dan tidak menggunakan kredensial default.

## 6. Out of Scope & Dependensi

### Out of Scope untuk Versi Pertama
- Menegakkan IP whitelist pada trafik jaringan atau callback H2H. Fitur hanya mengelola konfigurasi; enforcement belum aktif.
- Mengubah Payment Gateway agar operasi domain dilakukan lewat akses database langsung dari dashboard.
- Mengubah kontrak autentikasi OAuth/API di luar endpoint yang dirujuk dokumen integrasi.
- Menampilkan atau mengambil ulang secret OAuth maupun server key setelah secret satu kali ditampilkan.
- Mengubah kebijakan retry webhook; dashboard hanya memicu retry yang diizinkan API.
- Mengedit atau menonaktifkan akun developer root melalui alur dashboard/API biasa.
- Menentukan sendiri endpoint yang belum didefinisikan oleh kontrak.

### Dependensi
- Payment Gateway API yang aktif dan sesuai kontrak, termasuk endpoint admin serta middleware assertion.
- Provisioning public key, issuer, audience, dan replay-protection cache pada API.
- Private key dashboard yang disimpan dan dikelola melalui secret manager/konfigurasi deployment terlindungi.
- Workflow deployment untuk mengidentifikasi developer root serta melakukan bootstrap akun secara terkendali.
- Akses database terbatas untuk autentikasi, workflow akun, dan pembacaan audit.
- Infrastruktur HTTPS, kontrol egress untuk webhook, serta konfigurasi dan pemantauan deployment.

### Asumsi
- Payment Gateway API tetap menjadi sumber kebenaran untuk data dan otorisasi domain.
- Akun staf dan developer root menggunakan identitas dari `payment_gateway.users`; dashboard memverifikasi login melalui hash bcrypt pada koneksi read-only.
- Pengelolaan akun staf melalui dashboard menggunakan koneksi database terpisah dengan hak tulis terbatas; perubahan role tetap melalui API.
- Fitur yang tersedia bagi staf ditentukan oleh status dan role yang tervalidasi API.
- Dashboard tidak menyatakan whitelist sebagai perlindungan akses efektif selama enforcement belum aktif.
