# Deploy Labsins ke Vercel Hobby

Tutorial ini memakai **community PHP runtime** untuk Vercel Hobby. Runtime ini tidak dikelola oleh Vercel, jadi gunakan sebagai opsi gratis untuk project Laravel kecil.

Repository ini sudah memiliki:

- `api/index.php` sebagai entrypoint Laravel.
- `vercel.json` dengan runtime `vercel-php@0.9.0`.
- Routing aset Vite ke `public/build`.
- Cache, session, view, dan cache Laravel yang diarahkan ke `/tmp`.

## 1. Siapkan database online

Database lokal Laragon tidak dapat diakses oleh Vercel.

Gunakan database MySQL atau PostgreSQL online:

- Railway
- Aiven
- PlanetScale
- Neon

Catat host, port, nama database, username, password, dan opsi SSL.

## 2. Buat APP_KEY

Di terminal project:

```powershell
php artisan key:generate --show
```

Salin hasil `base64:...` untuk Environment Variable Vercel.

## 3. Hubungkan project ke Vercel

Install Vercel CLI:

```powershell
npm i -g vercel
vercel login
vercel link
```

Pilih project `labsins` dan team yang sesuai.

Pastikan project tidak lagi memakai Container preset:

```powershell
vercel project update --framework other --yes
```

Jika command meminta framework, pilih `Other`.

## 4. Tambahkan Environment Variables

Di Vercel Dashboard, buka **Project > Settings > Environment Variables**.

Tambahkan variable berikut untuk Production dan Preview.

| Variable | Nilai |
| --- | --- |
| `APP_NAME` | `Labsins` |
| `APP_ENV` | `production` |
| `APP_KEY` | hasil `php artisan key:generate --show` |
| `APP_DEBUG` | `false` |
| `APP_URL` | domain Vercel final |
| `APP_TIMEZONE` | `Asia/Jakarta` |
| `LOG_CHANNEL` | `stderr` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | host database online |
| `DB_PORT` | `3306` |
| `DB_DATABASE` | nama database |
| `DB_USERNAME` | username database |
| `DB_PASSWORD` | password database |
| `DB_TIMEZONE` | `+07:00` |
| `SESSION_DRIVER` | `cookie` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `array` |
| `QUEUE_CONNECTION` | `sync` |
| `FILESYSTEM_DISK` | `local` |
| `MAIL_MAILER` | `log` |
| `FONNTE_TOKEN` | token Fonnte, jika digunakan |
| `VITE_APP_NAME` | `Labsins` |

Untuk PostgreSQL, gunakan `DB_CONNECTION=pgsql` dan `DB_PORT=5432`.

`vercel.json` sudah mengatur cache config Laravel, session cookie, cache, view, dan queue untuk serverless.

## 5. Jalankan migrasi

Jalankan migrasi dari terminal Windows menggunakan credential database production:

```powershell
$env:DB_CONNECTION = "mysql"
$env:DB_HOST = "host-database"
$env:DB_PORT = "3306"
$env:DB_DATABASE = "nama_database"
$env:DB_USERNAME = "username"
$env:DB_PASSWORD = "password"

php artisan migrate --force
```

Hapus environment setelah selesai:

```powershell
Remove-Item Env:DB_CONNECTION, Env:DB_HOST, Env:DB_PORT, Env:DB_DATABASE, Env:DB_USERNAME, Env:DB_PASSWORD
```

## 6. Push dan deploy

Push perubahan community runtime ke GitHub:

```powershell
git add api vercel.json .vercelignore VERCEL_DEPLOYMENT.md
git commit -m "Use Vercel community PHP runtime"
git push
```

Kemudian deploy:

```powershell
vercel --prod
```

Atau gunakan dashboard Vercel dan buat deployment baru dari commit terbaru.

## 7. Uji

Buka:

```text
https://domain-vercel-anda.vercel.app/up
```

Lalu cek:

- `/login` dapat dibuka.
- Login berhasil.
- Dashboard dapat dibuka.
- Inventaris dapat ditambah dan diubah.
- Logout berhasil.
- Database menerima data baru.

## Batas penting

### Community runtime

`vercel-php` adalah runtime komunitas, bukan runtime resmi Vercel. Runtime ini dapat berubah atau berhenti dipelihara.

### Upload foto

Upload foto inventaris saat ini memakai filesystem lokal. Vercel serverless memakai filesystem read-only/ephemeral, sehingga foto tidak aman untuk produksi.

Untuk upload persisten, pindahkan foto ke S3, Cloudflare R2, atau storage online lain.

### Scheduler

Scheduler Laravel tidak berjalan otomatis di serverless. Gunakan Vercel Cron atau cron eksternal untuk menjalankan `loans:send-return-reminders`.

### Session dan cache

Session memakai driver `cookie`, sehingga session tetap tersedia antar request serverless. Cache memakai `array` dan hanya bertahan selama satu instance.

### Queue

`QUEUE_CONNECTION=sync` dipakai agar aplikasi tidak bergantung pada worker background yang tidak tersedia di Vercel.

## Troubleshooting

### `Could not find driver`

Community runtime harus menyediakan ekstensi database yang dibutuhkan. Untuk MySQL, pastikan `pdo_mysql` tersedia. Untuk PostgreSQL, pastikan `pdo_pgsql`.

### `SQLSTATE[HY000] [2002]`

Periksa host, port, credential, dan akses internet database. Jangan memakai `127.0.0.1`.

### `Vite manifest not found`

Pastikan `npm run build` berhasil dan `public/build/manifest.json` dibuat.

### Halaman 500

Periksa:

- `APP_KEY` sudah diisi.
- `APP_ENV=production`.
- `APP_DEBUG=false`.
- database dapat diakses.
- migrasi sudah dijalankan.
- `LOG_CHANNEL=stderr`.
