# Deploy Laravel ke Vercel dengan Container Runtime

Tutorial ini memakai **Vercel Container Runtime**. Opsi ini lebih cocok untuk Laravel daripada community PHP runtime yang sudah tidak dipelihara.

> Container Runtime masih Beta. Untuk aplikasi produksi yang membutuhkan proses panjang atau pekerjaan background, pertimbangkan Laravel Cloud, Railway, atau VPS.

## Apa yang sudah disiapkan

Repository ini sekarang memiliki:

- `Dockerfile` untuk PHP 8.4, Nginx, PHP-FPM, Composer, dan build aset Vite.
- `docker/nginx.conf` untuk routing Laravel.
- `docker/supervisord.conf` untuk menjalankan Nginx dan PHP-FPM.
- `docker/start.sh` untuk menyiapkan direktori writable di `/tmp`.
- `.dockerignore` untuk mengecilkan image.

Vercel akan mendeteksi `Dockerfile` dan memakai Container preset. Jika Vercel tetap mendeteksi framework lain, ubah framework project menjadi `Container`.

Repository ini juga menyertakan `Dockerfile.vercel`. File ini membuat Vercel memilih Container preset meskipun project sebelumnya disetel ke preset lain. Setelah menambahkan file ini, buat deployment baru dan jangan memakai `Other`.

## 1. Siapkan database online

Jangan memakai `127.0.0.1` atau database lokal Laragon.

Gunakan database MySQL online, misalnya:

- Railway MySQL
- Aiven MySQL
- PlanetScale
- Neon PostgreSQL

Jika memakai PostgreSQL, set `DB_CONNECTION=pgsql` dan gunakan port serta credential PostgreSQL dari provider.

Catat:

- host
- port
- nama database
- username
- password
- informasi SSL, jika provider mewajibkan TLS

Database harus dapat diakses dari internet. Jangan memakai private host yang hanya tersedia di jaringan provider tersebut.

## 2. Push repository

Pastikan perubahan Docker sudah masuk ke Git:

```powershell
git add Dockerfile .dockerignore docker package-lock.json VERCEL_DEPLOYMENT.md
git commit -m "Add Vercel container deployment files"
git push
```

Repository harus tersedia di GitHub, GitLab, atau Bitbucket.

## 3. Buat project Vercel

Masuk ke https://vercel.com/new, import repository, lalu pilih project.

Jika Vercel tidak otomatis memilih Container:

```powershell
npm i -g vercel
vercel login
vercel link
vercel project update --framework container --yes
```

Jangan memilih preset Laravel atau Next.js. Project ini memakai Dockerfile.

## 4. Buat APP_KEY

Di terminal project:

```powershell
php artisan key:generate --show
```

Salin hasil seperti:

```text
base64:xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx=
```

APP_KEY wajib berbeda untuk production dan tidak boleh dibagikan.

## 5. Tambahkan Environment Variables

Di Vercel Dashboard, buka **Project > Settings > Environment Variables**, lalu tambahkan variable berikut untuk **Production** dan **Preview**.

| Variable | Contoh nilai |
| --- | --- |
| `APP_NAME` | `Labsins` |
| `APP_ENV` | `production` |
| `APP_KEY` | hasil `php artisan key:generate --show` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://nama-project.vercel.app` |
| `APP_TIMEZONE` | `Asia/Jakarta` |
| `LOG_CHANNEL` | `stderr` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | host database online |
| `DB_PORT` | `3306` |
| `DB_DATABASE` | nama database |
| `DB_USERNAME` | username database |
| `DB_PASSWORD` | password database |
| `DB_TIMEZONE` | `+07:00` |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `FILESYSTEM_DISK` | `local` |
| `MAIL_MAILER` | `log` |
| `FONNTE_TOKEN` | token Fonnte, jika digunakan |
| `VITE_APP_NAME` | `Labsins` |

Untuk MySQL dengan TLS, tambahkan `MYSQL_ATTR_SSL_CA` sesuai instruksi provider. Nilai ini harus berupa path CA certificate yang tersedia di container.

Untuk database PostgreSQL, gunakan:

```text
DB_CONNECTION=pgsql
DB_PORT=5432
```

Set `APP_URL` setelah domain Vercel final diketahui. Domain dapat diperbarui lalu redeploy.

## 6. Jalankan migrasi

Migrasi tidak dijalankan otomatis saat deploy. Dari terminal Windows, isi environment database production:

```powershell
$env:DB_CONNECTION = "mysql"
$env:DB_HOST = "host-database"
$env:DB_PORT = "3306"
$env:DB_DATABASE = "nama_database"
$env:DB_USERNAME = "username"
$env:DB_PASSWORD = "password"

php artisan migrate --force
```

Untuk PostgreSQL, ubah `DB_CONNECTION=pgsql` dan `DB_PORT=5432`.

Hapus environment PowerShell setelah selesai:

```powershell
Remove-Item Env:DB_CONNECTION, Env:DB_HOST, Env:DB_PORT, Env:DB_DATABASE, Env:DB_USERNAME, Env:DB_PASSWORD
```

Jika provider mewajibkan SSL, tambahkan `MYSQL_ATTR_SSL_CA` atau `DB_URL` sesuai dokumentasi provider.

## 7. Deploy

Via dashboard:

1. Klik **Deploy**.
2. Tunggu build Docker selesai.
3. Buka deployment URL.
4. Periksa `/up` untuk health check.

Via CLI:

```powershell
vercel --prod
```

Jika deployment gagal, buka **Deployment > Build Logs** dan periksa baris `docker build`, Composer, atau `npm run build`.

## 8. Uji aplikasi

Minimal periksa:

- `/up` menampilkan status sehat.
- `/login` dapat dibuka.
- Login berhasil.
- Dashboard dapat dibuka.
- Tambah/edit inventaris berhasil.
- Upload foto inventaris berhasil.
- Logout berhasil.
- Database menunjukkan tabel dan data baru.

## Batas penting

### Upload foto

Saat ini controller menyimpan foto ke disk `public`. Dockerfile menautkan `storage` ke `/tmp/storage`, sehingga foto dapat disimpan saat container aktif, tetapi data akan hilang saat instance restart atau cold start.

Untuk produksi, upload foto harus memakai storage persisten seperti S3, Cloudflare R2, atau Supabase Storage. Perubahan ini membutuhkan adapter S3 dan perubahan controller agar memakai disk production.

### Scheduler pengingat

Scheduler Laravel di `bootstrap/app.php` tidak berjalan otomatis di Vercel Container. Vercel Container tidak menjamin proses cron terus aktif.

Gunakan salah satu:

- Vercel Cron yang memanggil endpoint HTTP yang menjalankan `loans:send-return-reminders`.
- Cron-job.org atau layanan cron eksternal yang memanggil endpoint aman.
- Queue/worker eksternal untuk pengingat.

Endpoint cron harus dilindungi dengan secret dan tidak boleh dapat dipanggil sembarang orang.

### Session dan cache

Tutorial ini memakai session dan cache database, karena filesystem Vercel bersifat ephemeral.

Pastikan tabel `sessions` dan `cache` sudah dibuat oleh migrasi. Jika database tidak memiliki tabel tersebut, jalankan migrasi ulang.

### Filesystem dan logs

`storage` disiapkan di `/tmp`, tetapi `/tmp` tidak menjamin data persisten. `LOG_CHANNEL=stderr` membuat log tersedia di Vercel Observability.

## Troubleshooting

### `Could not find driver`

Pastikan Dockerfile berhasil memasang `pdo_mysql`. Untuk PostgreSQL, tambahkan `pdo_pgsql` dan `pgsql` pada `docker-php-ext-install`.

### `SQLSTATE[HY000] [2002]`

Periksa:

- host database bukan `127.0.0.1`
- database dapat diakses dari internet
- port benar
- credential benar
- TLS/CA sesuai provider

### `Vite manifest not found`

Pastikan build Docker menjalankan `npm run build` dan `public/build` tersalin ke image.

### `Permission denied` pada storage

Pastikan `docker/start.sh` dijalankan dan `/tmp/storage` dibuat. Jangan mengubah `storage` menjadi writable langsung di image, karena container runtime menggunakan filesystem read-only.

### Deployment berhasil tetapi halaman 500

Periksa:

- `APP_KEY` sudah diisi
- `APP_ENV=production`
- `APP_DEBUG=false`
- database dapat diakses
- migrasi sudah dijalankan
- `LOG_CHANNEL=stderr`

## Rekomendasi

Untuk aplikasi Laravel produksi yang membutuhkan upload persisten, scheduler, dan worker, Vercel Container Runtime bisa dipakai tetapi membutuhkan konfigurasi tambahan. Laravel Cloud, Railway, atau VPS biasanya lebih sederhana untuk aplikasi Laravel full-stack.
