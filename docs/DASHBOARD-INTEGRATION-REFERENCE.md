# Payment Gateway API — Dashboard Integration Reference

**Status:** Kontrak assertion operator T-56, pencatatan audit terpusat, lifecycle server key T-62, dan API IP whitelist T-65 telah diimplementasikan serta diuji di sandbox. Belum ada endpoint API untuk membaca/menelusuri `audit_logs`; kebutuhan viewer dashboard dan kebijakan aksesnya belum ditetapkan. `enforcement_active: false` diwajibkan hanya pada respons resource sukses; error response mengikuti envelope standar. Full suite T-66 lulus, termasuk test eksplisit bahwa whitelist tidak memengaruhi callback H2H; verifikasi egress production T-61 tetap terbuka.
**Sumber:** Keputusan pemilik project dan `.agents/1-PRD.md` / `.agents/2-TECH-SPEC.md`.
**Tujuan:** Menjadi referensi awal untuk project dashboard terpisah yang mengelola Payment Gateway melalui REST API.

## 1. Batas sistem

- Dashboard adalah project terpisah dan menyediakan UI/login staf.
- Payment Gateway tetap menjadi REST API serta sumber kebenaran untuk data dan operasi domain.
- Identitas staf bersumber dari `payment_gateway.users`; metode login dashboard belum diputuskan. Perubahan domain dilakukan melalui API, bukan direct write dashboard ke tabel domain.
- Pengelolaan akun dan provisioning developer root menjadi scope project dashboard berikutnya. Project Payment Gateway ini tidak membuat atau mengedit akun; API menggunakan data `users` untuk memvalidasi identitas, status, dan role assertion.
- Akun developer root akan diprovisikan melalui workflow project dashboard. Identitasnya ditentukan melalui konfigurasi deployment dan tidak dicantumkan pada dokumen integrasi ini. Akun belum dibuat.
- API memvalidasi assertion dari backend dashboard dan menurunkan actor audit dari `users.id` yang tervalidasi.

## 2. Schema user dan identitas operator

### Rancangan pembaruan `users`

Schema `users` yang ada memuat `id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, dan `updated_at`. Rancangan menambahkan:

| Kolom | Tipe/rule rancangan | Makna |
|---|---|---|
| `role` | `VARCHAR(50) NULL DEFAULT NULL` | Hanya `NULL`, `admin`, atau `super-admin`; bukan status akun. |
| `status` | `VARCHAR(20) NOT NULL DEFAULT 'inactive'` | Hanya `active` atau `inactive`; hanya akun `active` dapat diterima API. |

- User lama tidak otomatis memperoleh role. Setelah preflight, hanya akun yang secara eksplisit dipilih boleh diaktifkan; tidak ada aktivasi massal.
- Tidak menambahkan `deleted_at` pada rancangan ini. Akun `inactive` ditolak; subject yang row-nya tidak ditemukan juga ditolak.
- Nilai role/status divalidasi aplikasi. Kolom `role` dan `status` serta tabel audit role telah diterapkan melalui T-55; migration T-55 diverifikasi pada `payment_gateway_sandbox`.
- Pembuatan, pengeditan, reset password, dan aktivasi/nonaktivasi akun hanya boleh dilakukan developer root dan ditetapkan pada project dashboard. Tidak ada hard-delete. Detail workflow dan login belum diputuskan.
- Akun developer root diidentifikasi oleh daftar `users.id` pada konfigurasi deployment dan harus ber-role `super-admin`. Role `super-admin` hanya untuk akun developer root; role assignment dilakukan melalui proses yang dilindungi.

### Login dan assertion operator

- Metode login dashboard belum diputuskan. Jangan mengasumsikan dashboard memverifikasi hash bcrypt langsung dari database atau menggunakan endpoint autentikasi sebelum keputusan project dashboard.
- Konfigurasi hashing Laravel saat ini menggunakan bcrypt. Jika dashboard memverifikasi kredensial langsung, kompatibilitas hash dan akses baca minimal harus dipastikan; database tidak boleh dipakai untuk direct write domain.
- Backend dashboard menandatangani satu compact JWT operator berumur pendek **untuk setiap request** dan mengirimkannya pada header `X-Dashboard-Assertion`. Jangan mengirim assertion sebagai Passport Bearer token.
- Header JWT wajib memakai `alg=RS256` dan `kid` yang mengidentifikasi key penandatangan. API menolak algoritma lain, `kid` kosong/tidak dikenal, serta signature tidak valid.
- Payload wajib berisi `iss`, `aud`, `sub`, `iat`, `nbf`, `exp`, `jti`, `htm`, `htu`, dan `body_sha256`. Tidak perlu mengirim claim `role`; bila dikirim pun API mengabaikannya.
- `iss` harus sama persis dengan issuer yang dikonfigurasi pada API. `aud` harus berupa string atau array string yang memuat audience API yang dikonfigurasi.
- `sub` adalah `users.id` sebagai string desimal positif kanonis (tanpa tanda atau leading zero). API memuat user dari database, menolak subject yang tidak ditemukan atau tidak berstatus `active`, dan memakai nilai role database terkini.
- `iat`, `nbf`, dan `exp` adalah Unix timestamp integer dengan urutan `iat <= nbf < exp`. Durasi `exp - iat` maksimal 60 detik. API menerima toleransi clock skew maksimal 5 detik dan menolak token yang belum berlaku atau kedaluwarsa di luar toleransi.
- `jti` wajib UUID v4 baru dan unik untuk setiap request/assertion. API mengonsumsi `jti` secara atomik melalui database cache bersama sampai waktu `exp + 5 detik`; assertion yang dipakai ulang ditolak. Setelah timeout atau kegagalan request, dashboard harus membuat assertion baru untuk retry.
- `htm` adalah HTTP method uppercase persis seperti request yang akan dikirim, misalnya `GET` atau `POST`.
- `htu` adalah request-target persis: path beserta raw query string, tanpa scheme, host, atau fragment. Urutan query, percent-encoding, dan representasi karakter harus sama dengan request di wire; jangan mengurutkan atau menormalisasi query setelah assertion ditandatangani.
- `body_sha256` adalah lowercase hex SHA-256 dari byte raw HTTP request body persis seperti dikirim, bukan JSON hasil parse/serialize ulang. Untuk body kosong, hash-nya `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855`.
- Assertion yang hilang atau tidak valid, termasuk subject yang tidak ada/inactive, menghasilkan HTTP `401` dengan respons generik `Unauthenticated.`. Jangan mengungkapkan apakah user ada atau aktif.
- Seluruh instance API production memakai database cache yang sama; API menggunakan cache store `database` untuk replay protection. Cache `array`/lokal tidak boleh dipakai lintas instance production.
- Private key disimpan di secret manager milik project dashboard dan tidak pernah dikirim ke API. API menerima public key berdasarkan `kid`; konfigurasi `DASHBOARD_ASSERTION_PUBLIC_KEYS` berupa JSON object pemetaan `kid` ke PEM public key (newline boleh di-escape sebagai `\\n`).
- Saat rotasi normal, dashboard menandatangani dengan `kid` baru setelah public key baru tersedia di semua instance API. API menerima key lama dan baru selama masa overlap; key lama baru dicabut setelah seluruh instance siap dan masa token maksimum beserta clock skew telah berlalu. Bila key bocor, cabut segera tanpa overlap.
- Actor terverifikasi tersedia pada request API sebagai atribut `dashboard_operator`. Body/header lain tidak boleh mengganti actor. Assertion, key, password, dan hash password tidak boleh masuk log.
- Endpoint notify-log/retry beralih langsung dari Passport allowlist ke assertion tanpa dual-auth. Tidak ada fallback ke Passport client ID; cutover production dilakukan saat dashboard dan API siap.

#### Konfigurasi API

| Environment variable | Makna |
|---|---|
| `DASHBOARD_ASSERTION_ISSUER` | Nilai `iss` yang wajib cocok persis |
| `DASHBOARD_ASSERTION_AUDIENCE` | Audience API yang wajib cocok |
| `DASHBOARD_ASSERTION_PUBLIC_KEYS` | JSON object `kid` → PEM public key; boleh memuat key lama dan baru saat rotasi |

#### Pembuatan pasangan key

Buat pasangan RSA minimal 2048-bit pada lingkungan aman yang dikelola project dashboard, bukan di repository aplikasi:

```bash
openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out dashboard-assertion-private.pem
openssl pkey -in dashboard-assertion-private.pem -pubout -out dashboard-assertion-public.pem
```

Private key digunakan oleh backend dashboard untuk menandatangani JWT. Public key digunakan Payment Gateway untuk verifikasi. Private key tidak boleh dikirim ke API Payment Gateway, dimasukkan ke repository, atau ditulis ke log. Simpan private key pada secret manager dashboard dengan akses terbatas.

Gunakan `kid` unik untuk setiap pasangan key. Nilai pada header JWT `kid`, key ID di `DASHBOARD_ASSERTION_PRIVATE_KEYS`, dan key ID public key yang sesuai harus sama.

#### Konfigurasi Dashboard

| Environment variable | Makna |
|---|---|
| `DASHBOARD_ASSERTION_ACTIVE_KID` | Key ID yang dipakai untuk menandatangani assertion baru |
| `DASHBOARD_ASSERTION_PRIVATE_KEYS` | JSON object `kid` → PEM private key; private key hanya berada di project dashboard |

Contoh berikut hanya menunjukkan format. Ganti placeholder dengan key hasil deployment dan jangan gunakan key contoh/test di production:

```dotenv
DASHBOARD_ASSERTION_ACTIVE_KID=dashboard-2026-12
DASHBOARD_ASSERTION_PRIVATE_KEYS='{"dashboard-2026-12":"-----BEGIN PRIVATE KEY-----\\nISI_PRIVATE_KEY\\n-----END PRIVATE KEY-----\\n"}'
```

Dashboard harus JSON-decode map tersebut dan mengubah escape `\\n`/`\\r` di nilai PEM menjadi newline sebelum menyerahkan private key ke library JWT. Jangan mencetak nilai konfigurasi saat debugging.

#### Konfigurasi Payment Gateway

Public key pasangannya dikonfigurasi pada API. Newline PEM di dalam JSON `.env` ditulis sebagai `\\n`; loader API mengubahnya menjadi newline sebelum verifikasi.

```dotenv
DASHBOARD_ASSERTION_ISSUER=https://dashboard.example
DASHBOARD_ASSERTION_AUDIENCE=payment-gateway-api
DASHBOARD_ASSERTION_PUBLIC_KEYS='{"dashboard-2026-12":"-----BEGIN PUBLIC KEY-----\\nISI_PUBLIC_KEY\\n-----END PUBLIC KEY-----\\n"}'
```

Di production, set `CACHE_STORE=database` dan pastikan semua instance API memakai database cache bersama dengan tabel cache yang tersedia. Jangan menaruh `DASHBOARD_ASSERTION_PRIVATE_KEYS` atau private key dashboard di konfigurasi API.

#### Rotasi key

1. Buat pasangan RSA baru dengan `kid` baru.
2. Tambahkan public key baru ke `DASHBOARD_ASSERTION_PUBLIC_KEYS` pada seluruh instance API sebelum dashboard menggunakannya.
3. Tambahkan private key baru ke key map dashboard, lalu ubah `DASHBOARD_ASSERTION_ACTIVE_KID` ke key ID baru.
4. Selama masa overlap, API menerima public key lama dan baru. Hapus public key lama setelah semua instance dashboard menandatangani dengan key baru dan masa token maksimum 60 detik beserta toleransi clock skew 5 detik telah berlalu.
5. Jika private key bocor, cabut public key terkait dari API segera dan hentikan pemakaian private key tersebut tanpa masa overlap.

File `dashboard-assertion-private.pem`, `dashboard-assertion-public.pem`, dan nilai private key runtime tidak boleh di-commit. `.env.example` hanya memuat placeholder; nilai production disediakan melalui secret manager atau mekanisme konfigurasi deployment yang disetujui.

## 3. Role dan kewenangan

`users.role` dirancang nullable (`VARCHAR(50)`):

| Role | OAuth client CRUD | Referral config, URL, notify log/retry, IP whitelist | Mengelola role `admin` | Mengelola server key webhook |
|---|---:|---:|---:|
| `NULL` | Tidak | Ya, bila user berstatus `active` dan terautentikasi | Tidak | Tidak |
| `admin` | Ya | Ya | Tidak | Tidak |
| `super-admin` | Ya | Ya | Ya, hanya developer root yang ditetapkan | Ya, hanya developer root yang ditetapkan |

- Hanya akun developer root yang ID-nya tercantum pada `DASHBOARD_ROOT_USER_IDS`, berstatus `active`, dan ber-role `super-admin` boleh memberi atau mencabut role `admin`.
- Akun developer `super-admin` tidak dapat diedit, dihapus, dinonaktifkan, atau diturunkan role-nya melalui dashboard/API. Rotasi kredensial hanya lewat prosedur developer yang aman.
- Role `super-admin` hanya diberikan kepada akun developer root yang ditetapkan; API tidak memberikan role ini kepada akun lain.
- User existing tidak otomatis mendapat role. Bootstrap akun super-admin dilakukan oleh workflow project dashboard secara terkendali tanpa default credential.
- Perubahan role dicatat pada `audit_logs` dengan user target, actor `users.id`, role sebelum/sesudah, waktu, dan alasan opsional.
- Konfigurasi dashboard dan API pada setiap environment harus menyinkronkan `DASHBOARD_ROOT_USER_IDS`, berupa daftar ID dipisahkan koma. Daftar kosong atau memuat ID tidak valid menolak semua operasi pengelolaan role dan server key.
- Endpoint perubahan role: `PATCH /api/admin/users/{userId}/role`, wajib memakai `X-Dashboard-Assertion` dan body JSON seperti `{"role":"admin","reason":"Persetujuan akses"}` untuk memberi role atau `{"role":null,"reason":"Masa tugas berakhir"}` untuk mencabutnya.
- Hanya body JSON `role` dan `reason` yang didukung; parameter query tidak menggantikan body. `reason` opsional, maksimum 1.000 karakter. Respons sukses minimal `{"user_id":123,"role":"admin"}` (role dapat `null`).
- Actor yang tidak terdaftar sebagai root atau tidak lagi aktif/ber-role `super-admin` ditolak; target root, input `super-admin`, dan field tambahan ditolak. `401` untuk assertion/actor tidak aktif, `403` untuk actor/target yang tidak berwenang, `404` untuk target tidak ditemukan, dan `422` untuk input tidak valid.
- Perubahan nilai role dan audit `audit_logs` tersimpan dalam transaksi yang sama. Pengulangan role yang sama idempotent dan tidak membuat audit palsu.
- Tidak ada endpoint daftar/mutasi user umum. Provisioning dan rotasi kredensial root tetap melalui prosedur developer di luar API.

## 4. OAuth client

- Semua request memakai header `X-Dashboard-Assertion` sesuai kontrak T-56 dan hanya user aktif ber-role `admin` atau `super-admin` yang diizinkan. Role dibaca dari database, bukan dipercaya dari claim JWT.
- Dashboard meminta API mengelola Passport OAuth client; dashboard tidak menulis langsung ke tabel `oauth_clients`. Pembuatan/pengelolaan menggunakan Passport ClientRepository/framework.
- Cakupan API hanya first-party client dengan grant tunggal `client_credentials`. Client internal Passport dan client dengan grant lain tidak ditampilkan atau dapat diubah melalui API ini.
- Endpoint yang tersedia:

| Method | Path | Fungsi |
|---|---|---|
| `GET` | `/api/admin/oauth-clients` | Daftar client, pagination tetap 50 item/halaman |
| `POST` | `/api/admin/oauth-clients` | Buat client; body hanya menerima `name` |
| `GET` | `/api/admin/oauth-clients/{clientId}` | Detail client tanpa secret |
| `PATCH` | `/api/admin/oauth-clients/{clientId}` | Ubah `name` saja |
| `POST` | `/api/admin/oauth-clients/{clientId}/regenerate-secret` | Regenerasi secret dan cabut token aktif |
| `DELETE` | `/api/admin/oauth-clients/{clientId}` | Revoke client dan token terkait; row client dipertahankan |

- Endpoint list menerima query `revoked=0` atau `revoked=1`; tanpa filter, hasil dapat memuat client aktif dan revoked. Respons list memakai envelope resource Laravel (`data`, `links`, `meta`).
- Respons create dan regenerate memuat `client_secret` plaintext satu kali. Simpan secret dengan aman saat menerimanya; API tidak menyediakan read-back. List/detail/update/revoke tidak mengembalikan secret.
- Rotasi secret langsung mencabut seluruh access token dan refresh token client tersebut. Dashboard/client harus meminta token baru menggunakan secret baru.
- Perubahan create, update nama, rotasi secret, dan revoke dicatat pada `audit_logs` dengan actor `users.id` dan waktu. Audit perubahan nama boleh memuat nilai nama sebelum/sesudah, tetapi tidak pernah secret, hash secret, assertion, atau credential.
- DELETE adalah revoke, bukan hard delete; client revoked tidak dapat diedit atau diregenerasi secret. Buat client baru bila integrasi perlu diaktifkan kembali.
- Validasi request gagal dengan `422`; assertion invalid menghasilkan `401`; user aktif yang tidak ber-role admin menghasilkan `403`.
- Client yang tidak ditemukan, revoked untuk operasi edit/rotasi, atau berada di luar cakupan endpoint menghasilkan `404` generik.

## 5. Referral dan URL webhook

### Referral induk dan konfigurasi anak

- Satu OAuth client memiliki satu referral induk pada `referal_clients`; `referal_clients.client_id` perlu unique setelah preflight data.
- Tabel anak bernama `referal_notify_configs`, satu konfigurasi per pasangan `(referal_client_id, jenis_pembayaran_id)`.
- Kolom: `id`, `referal_client_id`, `jenis_pembayaran_id`, `display_name`, `url_notify`, `created_by`, timestamps.
- `jenis_pembayaran_id` wajib; `display_name VARCHAR(100)` adalah label tampilan, bukan identifier; `url_notify VARCHAR(255) NULL` adalah URL override opsional; `created_by` mengacu ke `users.id`.
- Unique `(referal_client_id, jenis_pembayaran_id)` mencegah konfigurasi anak ganda untuk jenis pembayaran yang sama pada referral induk.
- Semua staf aktif boleh mengelola konfigurasi referral dan URL.

### Resolusi endpoint

1. Cari konfigurasi anak menurut referral induk client dan `jenis_pembayaran_id` tagihan.
2. Pakai URL anak bila aktif dan telah disetujui.
3. Bila config anak tidak ada atau `url_notify` anak null, fallback ke `referal_clients.url_notify` induk.
4. Bila URL induk juga null, jangan mengirim webhook dan catat konfigurasi tidak tersedia.
5. Retry/job tertunda memeriksa ulang URL efektif saat ini; jangan kirim ke URL snapshot yang telah dicabut/diganti.

### Persetujuan dan audit URL

- URL induk dan anak yang aktif harus disetujui, maksimum 255 karakter; production mewajibkan HTTPS.
- URL approval/revoke audit mencatat target induk atau anak, snapshot URL, aksi, actor `users.id`, waktu, dan alasan opsional.
- `created_by` hanya mencatat pembuat config, bukan pengganti audit persetujuan/perubahan URL.
- URL lama induk tidak disalin otomatis ke semua anak; URL induk menjadi fallback.

### Server key webhook referral

- Satu referral induk memiliki lifecycle server key sendiri; key yang sama berlaku untuk endpoint anak referral tersebut.
- Key dibuat oleh gateway dari 32 byte acak kriptografis sebagai 64 karakter hex lowercase, dienkripsi di database, dan hanya ditampilkan sekali pada penerbitan/rotasi. API list/detail hanya mengembalikan metadata dan `key_id`.
- Hanya developer root yang ID-nya tercantum dalam `DASHBOARD_ROOT_USER_IDS`, berstatus `active`, dan ber-role `super-admin` yang boleh menerbitkan, mengaktifkan, merotasi, atau mencabut key. Actor selalu diambil dari assertion dashboard yang tervalidasi.
- Status lifecycle adalah `pending`, `active`, `retiring`, dan `revoked`. Dalam rotasi, client lebih dahulu menyiapkan penerimaan key baru dan lama, gateway mengaktifkan key baru, lalu key lama dicabut setelah overlap operasional. Hanya satu key `active` digunakan untuk signing pada satu referral; `retiring` tersedia untuk overlap verifikasi client, bukan signing gateway.
- Audit lifecycle masuk `audit_logs` (subject `referal_webhook_key`, event spesifik per aksi). Audit tidak boleh menyimpan secret, signature, atau payload yang memuatnya.
- Outbound mengirim `X-Webhook-Key-Id`; signature tetap menjadi bukti autentikasi. Retry menghitung signature ulang dengan key `active` pada saat request dikirim.
- Endpoint/path final mengikuti implementasi API dan tidak dianggap tersedia sebelum route aktif.

## 6. Audit umum

- `audit_logs` adalah tabel audit bersama. Implementasi saat ini mencatat perubahan role user, lifecycle OAuth client, lifecycle server key webhook referral, dan perubahan IP whitelist. Provisioning/perubahan akun umum tidak disediakan oleh API Payment Gateway; hanya perubahan role yang termasuk dalam audit user saat ini.
- Kolom tabel: `actor_user_id` FK `RESTRICT` ke `users.id`, `subject_type` (label stabil), `subject_id` string, `event`, `changes` JSON opsional, `reason` opsional, `request_id` UUID opsional, dan `created_at`. Indeks mendukung histori per subject, histori per actor, dan pencarian berdasarkan event/waktu.
- Jenis perubahan yang dicatat:

| Aktivitas | Subject/event | Metadata audit |
|---|---|---|
| Root super-admin mengubah role user | `user` / `user.role.changed` | Role sebelum/sesudah dan alasan opsional. Penugasan role yang sama tidak membuat audit baru. |
| Admin/super-admin mengelola OAuth client | `oauth_client` / `oauth_client.created`, `oauth_client.updated`, `oauth_client.secret.regenerated`, `oauth_client.revoked` | Metadata aman, termasuk nama sebelum/sesudah bila relevan. Secret dan hash secret tidak pernah disimpan. |
| Super-admin mengelola webhook key referral | `referal_webhook_key` / `webhook_key.issued`, `webhook_key.activated`, `webhook_key.retiring`, `webhook_key.revoked` | Status sebelum/sesudah, actor, waktu, request ID, dan alasan opsional. Key, signature, dan payload sensitif tidak disimpan. |
| Staf aktif mengelola IP whitelist | `ip_whitelist` / `ip_whitelist.created`, `ip_whitelist.updated`, `ip_whitelist.activated`, `ip_whitelist.revoked` | CIDR, label, dan status sebelum/sesudah; actor, waktu, request ID, serta alasan opsional. Audit ini tidak mengaktifkan enforcement whitelist. |

- Actor selalu diambil dari identitas dashboard assertion yang tervalidasi, bukan dari body request. Mutasi domain dan baris audit ditulis atomik dalam transaksi yang sama; operasi no-op yang didukung tidak membuat audit palsu.
- Perubahan audit hanya boleh memuat metadata bisnis yang aman. Dilarang menyimpan password/hash, OAuth client secret/hash, webhook server key, signature, token/assertion, atau database credential.
- `audit_logs` dirancang sebagai histori append-only: tidak ada route admin untuk mengubah atau menghapus audit saat ini. Namun, skema database belum menegakkan immutability melalui trigger/constraint; perlindungan terhadap write langsung ke database bergantung pada kontrol akses database.
- Subject polimorfik tidak memiliki FK langsung; actor memiliki FK `RESTRICT`. Subject type/event adalah label aplikasi stabil, bukan FK domain.
- `referal_notify_url_audits` tetap tabel tersendiri karena merupakan ledger approval/revoke yang dibaca resolver URL, bukan sekadar histori umum; jangan menganggap perubahan URL tercatat di `audit_logs`.
- Histori `user_role_audits` dan `oauth_client_audits` dibackfill ke `audit_logs`. Migration drop legacy memeriksa kesesuaian ID sumber sebelum tabel lama dihapus; migration historis tidak diubah. T-62/T-66 mencatat migrasi dan regression test audit berhasil di sandbox.

### Ketersediaan untuk dashboard dan pekerjaan lanjutan

- API saat ini hanya menulis audit sebagai bagian dari operasi admin. Belum tersedia endpoint untuk daftar/detail audit atau filter berdasarkan subject, actor, event, dan waktu; dashboard belum dapat membaca histori dari API.
- Kebutuhan audit viewer belum menjadi task implementasi yang disetujui. Sebelum menambahkannya, tetapkan cakupan data yang boleh dibaca setiap role, filter/pagination, bentuk respons, dan kebijakan paparan metadata `changes`/`reason`.
- Jika audit viewer disetujui, implementasikan sebagai API read-only dengan assertion dashboard dan otorisasi di server. Jangan memberi dashboard akses tulis langsung ke tabel atau menambahkan route mutasi audit. Evaluasi terpisah juga diperlukan bila append-only harus dijamin terhadap penulis database, bukan hanya melalui API aplikasi.

## 7. IP whitelist

- Semua staf aktif boleh mengelola konfigurasi IP whitelist melalui API production; data mencakup CIDR, label/alasan, status, creator, dan audit perubahan.
- Konfigurasi ini belum menegakkan akses jaringan dan UI/API harus menyatakan dengan jelas bahwa enforcement belum aktif. Respons resource sukses API menyertakan `enforcement_active: false`; error response mengikuti envelope standar dan tidak wajib memuat metadata ini. Status `active` pada entri hanya menandai konfigurasi aktif, bukan izin akses.
- CIDR IPv4/IPv6 disimpan dalam bentuk kanonis dan unik. Revoke menonaktifkan entri tanpa hard-delete; audit memakai `audit_logs` dengan actor dashboard terverifikasi dan nilai sebelum/sesudah.
- Callback H2H tetap memakai skema saat ini dengan shared key; tidak ada pemeriksaan IP aplikasi atau perubahan NAT dalam scope ini.
- Test regresi di `tests/Feature/H2hCallbackValidationTest.php` memastikan callback dari IP di luar CIDR whitelist aktif tetap diteruskan dengan autentikasi shared key.
- Penggunaan enforcement bersifat opsional dan menjadi cakupan pengembangan berikutnya. Batas prefix/range, kebijakan overlap, dan target enforcement belum diputuskan; jangan menerapkan enforcement atau mengklaim konfigurasi sebagai kontrol keamanan efektif.

## 8. Kontrak webhook dan keamanan outbound

- Semua HTTP `2xx` dari client adalah ACK sukses; body response tidak diperiksa.
- `429`, `5xx`, timeout, dan network failure retryable; `4xx` selain `429` tidak retry otomatis. Retry memakai `event_id` yang sama.
- `NOTIFY_ALLOWED_HOSTS` tidak dipakai. Aplikasi memeriksa URL, jawaban DNS A/AAAA, dan menolak alamat nonpublik; redirect tidak diikuti. Kontrol egress firewall/proxy tetap wajib untuk melindungi koneksi aktual dari DNS rebinding dan harus diverifikasi pada deployment.
- Header outbound hanya untuk kontrak webhook dan tidak boleh meneruskan header request masuk; header bukan mitigasi SSRF.

## 9. Endpoint API

Dashboard memakai endpoint admin Payment Gateway untuk:

- OAuth client CRUD/revoke;
- pemberian/pencabutan role `admin` oleh super-admin;
- lifecycle server key webhook referral oleh super-admin;
- CRUD `referal_notify_configs` serta pengelolaan URL induk/anak;
- pembacaan log, detail log, dan retry webhook;
- CRUD IP whitelist melalui `/api/admin/ip-whitelists`; enforcement belum diaktifkan dan targetnya belum diputuskan.

Pengelolaan akun staf—termasuk pembuatan akun developer root—dimiliki project dashboard berikutnya; project ini hanya menyediakan kontrak/schema yang diperlukan dan validasi assertion, status, serta role.

Endpoint referral yang tersedia:

- `GET /api/admin/referral-clients` untuk daftar parent dan status approval URL;
- `GET|POST /api/admin/referral-notify-configs`, `GET|PATCH|DELETE /api/admin/referral-notify-configs/{id}`, dan `POST /api/admin/referral-notify-configs/{id}/restore` untuk konfigurasi anak; `DELETE` melakukan archive, bukan hard delete;
- `PUT|DELETE /api/admin/referral-clients/{id}/notify-url` dan `PUT|DELETE /api/admin/referral-notify-configs/{id}/notify-url` untuk approval/replacement dan revoke URL.
- `GET|POST /api/admin/referral-clients/{parentId}/webhook-keys` untuk metadata key dan penerbitan secret satu kali;
- `POST /api/admin/webhook-keys/{keyId}/activate` untuk aktivasi/rotasi dan `POST /api/admin/webhook-keys/{keyId}/revoke` untuk pencabutan. Semua route key hanya menerima super-admin aktif.

Semua endpoint referral memakai assertion operator dashboard. Actor audit/pembuat config diturunkan dari subjek assertion, bukan payload. Approval/revoke URL menyertakan `url_notify` (untuk PUT) dan `reason` opsional. URL yang belum memiliki audit approval tidak boleh menjadi URL efektif; jika anak tidak aktif/tidak disetujui/null, resolver memakai URL parent hanya jika parent juga approved. Tidak ada tujuan outbound ketika keduanya tidak tersedia. Path, payload, dan response modul lain mengikuti kontrak interface. Semua endpoint admin menerapkan kewenangan pada API, bukan hanya menyembunyikan fungsi di UI.

## 10. Migration dan kompatibilitas

- Preflight data `referal_clients.client_id` untuk NULL/duplikasi sebelum unique constraint.
- Pastikan tipe foreign key `referal_notify_configs` cocok dengan PK parent aktual.
- Pertahankan URL induk sebagai fallback; jangan melakukan backfill URL anak tanpa pemetaan yang disetujui.
- Migration sandbox T-62 membuat `audit_logs` dan `referal_webhook_keys`, mengalihkan writer, memverifikasi nol histori legacy pada sandbox, dan menghapus tabel fisik `user_role_audits`/`oauth_client_audits` melalui migration terpisah. Migration penghapusan memeriksa ID sumber sebelum drop dan `down` memulihkan struktur/histori bertanda legacy. Jangan mengubah migration historis yang sudah dijalankan. Pertahankan `referal_notify_url_audits`.
- Uji migration dan alur pada `payment_gateway_sandbox`; database aplikasi hanya diubah melalui rollout terpisah yang disetujui.
