# Konfigurasi Akses Database Payment Gateway

Dokumen ini menetapkan target koneksi dan privilege dashboard untuk database Payment Gateway. Dashboard tidak menjalankan migration pada schema gateway dan tidak boleh memakai credential superuser. Contoh grant di bawah adalah rancangan untuk ditinjau dan diterapkan oleh pemilik gateway pada environment yang disetujui; **tidak dijalankan oleh dashboard**.

## Hasil inspeksi baca-saja

Laravel Boost default terhubung ke database `payment_gateway`, bukan ke sandbox. Untuk penyelarasan ini, metadata dan DDL `payment_gateway_sandbox` diperiksa secara baca-saja dengan nama schema yang dikualifikasi penuh. Server melaporkan MariaDB `11.4.2`; `.env.example` dashboard juga menunjuk `payment_gateway_sandbox`. Temuan sandbox di bawah tidak membuktikan schema/grant environment lain.

### `users`

| Kolom | Tipe | Nullable/default | Penggunaan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NOT NULL, auto increment | ID user dan identitas actor audit |
| `name` | `VARCHAR(255)` | NOT NULL | Nama tampilan/akun |
| `email` | `VARCHAR(255)` | NOT NULL | Login dan identifikasi akun |
| `email_verified_at` | `TIMESTAMP` | NULL | Status verifikasi email |
| `password` | `VARCHAR(255)` | NOT NULL | Hash password; tidak pernah ditampilkan atau diaudit |
| `role` | `VARCHAR(50)` | NULL; sandbox mendefinisikan `DEFAULT NULL` (SQL NULL) | Wajib dikelola melalui API, tidak melalui account writer |
| `status` | `VARCHAR(20)` | NOT NULL, default `inactive` | Hanya `active`/`inactive` menurut kontrak |
| `remember_token` | `VARCHAR(100)` | NULL | Tidak diperlukan oleh dashboard |
| `created_at`, `updated_at` | `TIMESTAMP` | NULL | Timestamp akun |

Indeks: PK `id` dan unique `users_email_unique(email)`. Pemilik gateway mengonfirmasi default role adalah SQL `NULL`, dan hasil `SHOW CREATE TABLE payment_gateway_sandbox.users` mengonfirmasi `DEFAULT NULL` tanpa tanda kutip. Ini menyelesaikan mismatch untuk sandbox. Inspeksi sebelumnya terhadap database berbeda, `payment_gateway`, menampilkan `DEFAULT 'NULL'` (string literal); jangan menggeneralisasi temuan tersebut ke sandbox atau environment lain. Jangan memberi dashboard hak INSERT/UPDATE pada `role` sebagai workaround atau jalur provisioning.

### `audit_logs`

| Kolom | Tipe | Aturan/tujuan |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK auto increment; ditetapkan database |
| `actor_user_id` | `BIGINT UNSIGNED` | NOT NULL; FK ke `users.id`, `ON DELETE RESTRICT` |
| `subject_type` | `VARCHAR(40)` | NOT NULL; label stabil, untuk akun gunakan `user` |
| `subject_id` | `VARCHAR(64)` | NOT NULL; ID subject sebagai string |
| `event` | `VARCHAR(80)` | NOT NULL; nama event stabil |
| `changes` | `LONGTEXT` | NULL; dibatasi constraint `JSON_VALID(changes)`; metadata bisnis yang aman saja |
| `reason` | `TEXT` | NULL; alasan bila relevan |
| `request_id` | `CHAR(36)` | NULL; ID korelasi bila tersedia |
| `created_at` | `TIMESTAMP` | NOT NULL, `CURRENT_TIMESTAMP`; jangan dikirim dari aplikasi |

Indeks: PK `id`, histori subject (`audit_logs_subject_history_index`: `subject_type, subject_id, created_at, id`), actor (`audit_logs_actor_history_index`: `actor_user_id, created_at, id`), dan event/waktu (`audit_logs_event_created_index`: `event, created_at`). Kedua tabel memakai InnoDB. FK `audit_logs_actor_user_id_foreign` ke `users.id` memakai `ON DELETE RESTRICT` dan `ON UPDATE RESTRICT`. Tidak ditemukan trigger pada `users` atau `audit_logs` di sandbox. Tidak ada `UPDATE`/`DELETE` audit untuk koneksi dashboard.

## Matriks koneksi target

Setiap koneksi memakai username/password unik, database/schema yang sama, koneksi TLS bila didukung, dan pembatasan host sumber hanya ke host dashboard. Kredensial dengan username persis `apiPay` telah disediakan pengguna dan dipetakan untuk peran `gateway_account_rw`; password tidak dicatat di repository atau dokumen. Koneksi auth read-only dan audit read-only memakai credential terpisah melalui koneksi Laravel `gateway_auth` dan `gateway_audit`. Pengguna mengonfirmasi dashboard dan API production memakai server MariaDB dan host database yang sama; bersama laporan grant `apiPay`@`localhost`, ini membuat scope lokal tampak sesuai, tetapi identitas akun aktual dari koneksi aplikasi masih perlu dipastikan lewat `CURRENT_USER()`. Grant yang ditempelkan mencakup privilege luas tingkat schema dan tidak memenuhi matriks least-privilege di bawah. Isi grant belum diverifikasi langsung dengan `SHOW GRANTS`. Credential untuk kedua koneksi read-only tetap harus disediakan.

| Peran koneksi | Operasi yang diperlukan | Operasi yang dilarang |
|---|---|---|
| `gateway_auth_ro` | `SELECT` pada `users(id, name, email, password, role, status)` untuk login dan otorisasi session | Semua `INSERT`, `UPDATE`, `DELETE`, DDL, dan grant |
| `gateway_account_rw` | `SELECT` hanya kolom user yang dibutuhkan workflow akun; `INSERT`/`UPDATE` hanya kolom akun yang disetujui; `INSERT` terbatas pada kolom `audit_logs` yang digunakan. Mutasi akun dan audit wajib pada koneksi/transaksi InnoDB yang sama | `UPDATE(users.role)`, `DELETE(users)`, `UPDATE`/`DELETE(audit_logs)`, akses ke tabel domain lain, DDL, dan grant option |
| `gateway_audit_ro` | `SELECT` hanya kolom histori audit yang diperlukan, termasuk `id`, actor, subject, event, metadata aman, request ID, dan waktu | Semua penulisan, DDL, dan grant |

Password/hash tidak boleh dikembalikan ke UI, dimasukkan ke audit/log, atau dipilih oleh koneksi audit reader. Koneksi account writer boleh membaca `users` untuk workflow yang diizinkan, namun aplikasi tidak boleh pernah mengirim field role dari request.

## Hak kolom yang direncanakan

Contoh berikut menggambarkan hak yang dituju pada MariaDB; sesuaikan account/host dengan kebijakan deployment. Jangan eksekusi sebelum database, environment, nama account, dan kolom yang dibutuhkan dikonfirmasi. Password dibuat/didistribusikan melalui secret manager, bukan SQL yang di-commit.

```sql
GRANT SELECT (`id`, `name`, `email`, `password`, `role`, `status`)
    ON `payment_gateway_sandbox`.`users` TO 'dashboard_auth_ro'@'DASHBOARD_HOST';

GRANT SELECT (`id`, `name`, `email`, `status`, `email_verified_at`, `created_at`, `updated_at`),
      INSERT (`name`, `email`, `password`, `status`, `email_verified_at`, `created_at`, `updated_at`),
      UPDATE (`name`, `email`, `password`, `status`, `email_verified_at`, `updated_at`)
    ON `payment_gateway_sandbox`.`users` TO 'apiPay'@'DASHBOARD_HOST';

GRANT INSERT (`actor_user_id`, `subject_type`, `subject_id`, `event`, `changes`, `reason`, `request_id`)
    ON `payment_gateway_sandbox`.`audit_logs` TO 'apiPay'@'DASHBOARD_HOST';

GRANT SELECT (`id`, `actor_user_id`, `subject_type`, `subject_id`, `event`, `changes`, `reason`, `request_id`, `created_at`)
    ON `payment_gateway_sandbox`.`audit_logs` TO 'dashboard_audit_ro'@'DASHBOARD_HOST';
```

Contoh grant di atas ditujukan hanya untuk sandbox `payment_gateway_sandbox`; review dan rollout terpisah tetap diperlukan sebelum dipakai. Daftar `INSERT(users)` sengaja tidak memuat `role`. Default SQL `NULL` di sandbox telah dikonfirmasi, tetapi dashboard tetap tidak memperoleh hak tulis role. `email_verified_at` dapat dikeluarkan dari grant bila workflow produk tidak mengubahnya. Jangan memberi `SELECT(password)` kepada account/audit reader kecuali operasi spesifik benar-benar membutuhkannya; login reader adalah satu-satunya koneksi yang memerlukan hash.

Grant level kolom membatasi operasi/kolom, tetapi tidak membatasi nilai `event`, `subject_type`, atau `actor_user_id`. Nilai tersebut harus dibangun di backend dari sesi terautentikasi, bukan input pengguna. Pemegang credential `dashboard_account_rw` yang dikompromikan masih dapat membuat actor/event palsu; perlindungan terhadap kompromi credential memerlukan kontrol tambahan dan tidak dijamin oleh INSERT-only.

## Semantik dan atomisitas audit

- Login sukses: event `user.login.succeeded`; `actor_user_id` adalah `users.id` user yang berhasil diautentikasi dan `subject_id` menunjuk user yang sama. Koneksi login tetap read-only; backend menulis audit melalui `gateway_account_rw` setelah identitas terverifikasi.
- Login gagal tanpa identitas user terverifikasi tidak dicatat sebagai actor autentik karena `audit_logs.actor_user_id` wajib menunjuk `users.id`. Jangan mengisi actor dari email/user ID yang dikirim pemohon. Kebutuhan audit kegagalan login perlu mekanisme terpisah bila diwajibkan.
- Aksi akun: event `user.created`, `user.updated`, `user.password.reset`, `user.activated`, atau `user.deactivated`; actor adalah super-admin terautentikasi dan subject adalah user target.
- Untuk aksi akun, `BEGIN` → mutasi `users` → `INSERT audit_logs` → `COMMIT`. Jika audit gagal, rollback seluruh mutasi. Jika operasi tidak mengubah keadaan, jangan buat audit perubahan.
- Untuk login sukses, insert audit hanya setelah autentikasi berhasil; tidak ada mutasi akun yang perlu digabungkan dalam transaksi login.
- Audit tidak boleh memuat password/hash, token/sesi, assertion, secret, signature, database credential, atau payload autentikasi. Metadata perubahan hanya berupa nama/status/identitas bisnis minimum yang telah diizinkan.
- “Client” sebagai actor harus memiliki identitas `users.id`. OAuth client ID bukan `users.id` dan tidak boleh dipasang pada `actor_user_id`; pemetaan actor OAuth client memerlukan keputusan/model lain.
- Tidak ada route atau privilege untuk mengubah/menghapus audit. Append-only lewat grant koneksi aplikasi tidak mencegah pemilik DB/superuser atau credential writer yang bocor melakukan tindakan lain.

## Penerapan dan verifikasi

1. Sandbox `payment_gateway_sandbox` telah diperiksa baca-saja; ulangi pemeriksaan jika schema berubah atau sebelum rollout. Untuk environment lain, verifikasi DDL aktual secara terpisah. Provisioning tidak boleh memberi dashboard hak memilih role.
2. Username account-management yang disediakan adalah `apiPay`. Pengguna mengonfirmasi dashboard dan API production memakai host MariaDB yang sama; karena itu host `localhost` tampak sesuai untuk instalasi tersebut, tetapi pastikan aplikasi benar-benar login sebagai akun yang dimaksud dengan memeriksa `CURRENT_USER()` dan jalankan `SHOW GRANTS FOR 'apiPay'@'localhost'` dari administrator berwenang. Grant yang dilaporkan memberi DML dan DDL luas ke seluruh tabel di dua schema, termasuk `DELETE`, `DROP`, `ALTER`, `TRIGGER`, dan routine/event privileges; karena itu jangan gunakan credential ini sebagai account writer dashboard sebelum diubah menjadi grant tabel/kolom minimum dan akses schema `payment_gateway` dicabut bila tidak diperlukan. Auth reader dan audit reader tetap memakai akun terpisah. Jangan memakai `root`/superuser untuk aplikasi dan jangan menjalankan grant dari dashboard.
3. Dengan masing-masing account aplikasi, uji operasi yang diizinkan serta penolakan `UPDATE role`, `DELETE users`, `UPDATE/DELETE audit_logs`, akses schema lain, dan DDL.
4. Uji dalam sandbox bahwa mutasi akun + audit commit atomik dan bahwa kegagalan audit me-rollback perubahan; verifikasi event actor/subject dan tidak adanya data credential.
5. Catat hasil `SHOW GRANTS` untuk setiap account khusus. Bukti yang tersedia untuk `apiPay` saat ini adalah pernyataan grant yang dilaporkan pengguna, bukan hasil query langsung; hasil inspeksi terdahulu adalah milik `root@localhost` dan bukan bukti account least-privilege dashboard.
6. Pemeriksaan sandbox memakai query DDL/metadata baca-saja; tidak ada grant atau perubahan data/schema yang dijalankan. Penerapan deployment dan network allowlist masuk rollout tersendiri yang disetujui.
