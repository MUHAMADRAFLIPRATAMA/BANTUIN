# Backend KampusJasa

Aplikasi backend adalah Laravel API yang berada di **akar repository** (`app/`, `routes/`, `config/`, `database/`, dan `tests/`). Folder `backend/` ini hanya berisi pintu dokumentasi; jangan membuat salinan kode backend kedua. Frontend dan `resources/` tidak diperlukan untuk menjalankan API.

Dokumen pendamping:

- `../KONTRAK_API.md` — method, URL, header, body, respons sukses/gagal, dan inventaris route.
- `../LAPORAN_BACKEND.md` — temuan audit, prioritas, perubahan, tes, dan keterbatasan lingkungan.
- OpenAPI: `GET /docs/api` dan `GET /docs/api.json` setelah server berjalan.

## Kebutuhan

- PHP 8.4 dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `intl`, `gd`, `zip`, `bcmath`, `sodium`, `exif`, `fileinfo`, `openssl`, dan `opcache`.
- Composer 2.
- PostgreSQL 14+ untuk environment nyata/test yang didukung proyek.
- Redis 6+ bila memakai cache, session, atau queue Redis.
- Node.js hanya bila membangun aset frontend; API tidak membutuhkannya untuk route JSON.

Host audit memakai PHP 8.3 sehingga tidak dapat memuat `vendor/`. Gunakan PHP 8.4 atau container `php:8.4-cli`. Ekstensi GD juga diperlukan untuk tes yang membuat gambar dengan `UploadedFile::fake()->image()`.

## Instalasi lokal

Jalankan dari akar repository, bukan dari folder `backend/`:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Isi `.env` untuk database, cache, queue, URL frontend, OAuth, payment gateway, dan LLM sesuai kebutuhan lokal. Jangan memakai kredensial produksi pada environment tes. Konfigurasi minimum umumnya mencakup `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION`, `FRONTEND_URL`, dan kunci aplikasi.

Siapkan database **lokal atau database tes yang memang disposable**:

```bash
php artisan migrate --force
php artisan storage:link
```

Seeder opsional hanya untuk data demo lokal:

```bash
php artisan db:seed --force
# atau data demo khusus:
php artisan db:seed --class=DemoSeeder
```

Jangan menjalankan `migrate:fresh` pada database bersama atau produksi; perintah itu menghapus skema/data. Migration audit tidak dirancang untuk menghapus data. Migration unique WhatsApp dapat berhenti bila data lama memiliki duplikat; selesaikan duplikat secara manual setelah ditinjau, jangan menghapus baris otomatis.

## Menjalankan API

Terminal 1 — HTTP:

```bash
php artisan serve
```

Terminal 2 — queue dan scheduler bila dibutuhkan:

```bash
php artisan queue:work
php artisan schedule:work
```

URL kanonik adalah `http://localhost:8000/api/v1`. Alias `http://localhost:8000/api` tetap tersedia untuk kompatibilitas klien lama. Health check: `GET /api/v1/health` (framework juga menyediakan `GET /up`).

Docker opsional dari akar repository:

```bash
docker compose up -d --build
docker compose exec app php artisan migrate --force
```

Build image penuh dapat membutuhkan waktu lebih dari batas perintah audit; gunakan log build untuk memastikan berhasil.

## Pengujian

Konfigurasi `phpunit.xml` menargetkan database tes PostgreSQL pada `127.0.0.1:5433`, database `kampusjasa_test`. Pastikan database itu memang khusus tes dan tidak berisi data berharga.

```bash
# Seluruh suite
php artisan test

# Suite terarah selama pengembangan
vendor/bin/pest --compact tests/Feature/Auth/LoginTest.php
vendor/bin/pest --compact tests/Feature/ListPaginationTest.php

# Format dan analisis
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse --memory-limit=1G
```

Untuk audit pada host tanpa PHP 8.4, gunakan container dengan SQLite sementara hanya sebagai environment tes:

```bash
docker run --rm -v "$PWD:/app" -w /app \
  -e APP_ENV=testing -e DB_CONNECTION=sqlite \
  -e DB_DATABASE=/tmp/kampusjasa-test.sqlite \
  -e CACHE_STORE=array -e SESSION_DRIVER=array \
  -e QUEUE_CONNECTION=sync -e REDIS_CLIENT=predis \
  -e FORCE_HTTPS=false -e PAYMENT_GATEWAY=sandbox \
  -e LLM_PROVIDER=fake \
  php:8.4-cli sh -c 'rm -f /tmp/kampusjasa-test.sqlite; touch /tmp/kampusjasa-test.sqlite; php -d memory_limit=512M vendor/bin/pest --compact'
```

SQLite bukan pengganti validasi PostgreSQL produksi. Beberapa tes lama memerlukan GD dan beberapa aturan immutable hanya diimplementasikan untuk PostgreSQL; catat keterbatasan tersebut daripada mengubah tes hanya untuk membuatnya lulus.

Catatan sesi audit: akun Google-only dapat meminta `POST /api/v1/profile/confirmation-otp` untuk mengonfirmasi perubahan profil dengan OTP email. Setiap perubahan recovery identifier WhatsApp yang nyata memerlukan kredensial, termasuk saat field sebelumnya kosong. Perubahan password atau email yang terverifikasi mencabut token/OTP reset lama. Refresh token lama tanpa pemetaan access token dicabut secara fail-closed; login ulang diperlukan. Registrasi email hanya menerima versi S&K yang sedang efektif, dan OTP decoy—termasuk replay—tidak boleh mengubah percobaan OTP real. Race unique pembuatan akun Google dikembalikan sebagai `409 GOOGLE_ACCOUNT_CONFLICT`. Migration `2026_12_22_144100_add_access_token_to_refresh_tokens` bersifat non-destructive dan harus dijalankan pada database lokal/tes yang sesuai.

## Struktur dan alur kerja

```text
app/Http/Controllers   controller API
app/Http/Requests      validasi Form Request
app/Models             Eloquent dan relasi
app/Services           aturan bisnis
app/Support            envelope respons, CSV, settings, dan helper
database/migrations    skema non-destructive
routes/api.php         definisi route canonical dan alias
tests/                 Pest unit/feature/security
```

Untuk perubahan backend: baca aturan proyek dan skill yang relevan, buat tes regresi untuk perilaku penting, jalankan tes terarah, lalu `vendor/bin/pint` pada file PHP yang diubah. Jangan deploy, push, commit, mengubah `.env`, atau menambah layanan berbayar sebagai bagian dari audit ini.
