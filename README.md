# KampusJasa — Backend API

Backend REST API untuk **KampusJasa**, marketplace jasa mahasiswa dengan asisten AI customer service. Dibangun dengan **Laravel 13**, **PHP 8.4**, **PostgreSQL**, dan **Redis**. API-only; melayani PWA pengguna dan konsol admin.

Sumber kebenaran: [`docs/SRS-KampusJasa-v1_2.pdf`](docs/SRS-KampusJasa-v1_2.pdf) (SRS-KJ-003 v1.2).

Dokumen pendamping:

- [`docs/PLAN.md`](docs/PLAN.md) — pemetaan 14 modul ke fase dan struktur direktori
- [`docs/DECISIONS.md`](docs/DECISIONS.md) — keputusan teknis dan default SRS
- [`docs/TRACEABILITY.md`](docs/TRACEABILITY.md) — matriks 162 FR + 28 BR + 36 NFR
- [`docs/SECURITY.md`](docs/SECURITY.md) — kontrol keamanan, implementasi, dan tes

## Fitur

| Modul | Cakupan |
|---|---|
| A. Akun | Registrasi + OTP, login/logout, refresh token, reset sandi (tautan/OTP), profil, peran ganda, perangkat aktif, hapus akun (anonimisasi) |
| B. Verifikasi | Unggah KTM + selfie (privat, signed URL), antrean admin, keputusan beralasan, badge, penangguhan/pemblokiran, pencocokan nama rekening, skor keandalan |
| C–D. Katalog | CRUD jasa, opsi biaya, area layanan, jadwal + kuota, mode libur, portofolio (maks 12), pencarian/filter/urut jarak, favorit, profil publik penyedia |
| E–F. Permintaan & pesanan | Permintaan jasa, penawaran (1/penyedia, maks 10), penerimaan otomatis membuat pesanan, mesin status ketat, kode 6 karakter, validasi zona/kuota, reschedule, job otomatis |
| G. Pembayaran | Abstraksi gateway (sandbox + adapter kedua), webhook HMAC, escrow, komisi/MDR, refund via gateway, saldo & mutasi, payout, rekonsiliasi, kuitansi PDF, chargeback, mode darurat |
| H–I. Komunikasi & ulasan | Chat per pesanan, deteksi transaksi luar platform, notifikasi in-app/email/WA (adapter), preferensi, ulasan + balasan + moderasi + badge |
| J. Sengketa | Batas 3x24 jam, pembekuan escrow, bukti maks 10, keputusan admin, refund, sanksi otomatis |
| K. Admin | Dashboard, antrean verifikasi (massal), moderasi, kategori/zona/titik temu, transaksi & rekonsiliasi, payout, sengketa, pengaturan, laporan CSV/PDF, audit, pengumuman, konten, penandaan pesanan |
| L. Pendukung | Voucher (maks 50% harga jasa), halaman bantuan/FAQ, status layanan, ekspor CSV penyedia |
| M. S&K | Versi berversi, persetujuan immutable (IP/UA), wajib sebelum transaksi/pencairan, pemberitahuan 7 hari, ekspor bukti, layanan terlarang, sanksi bertingkat, banding admin berbeda |
| N. AI CS | Pipeline RAG (artikel terbit+ditinjau), klasifikasi 8 maksud + luar lingkup, PII masking, guardrail, eskalasi tiket + transkrip, metrik, prompt berversi, evaluasi 100 pertanyaan + 30 serangan |

## Kebutuhan

- PHP 8.4 dengan ekstensi: `pdo_pgsql`, `pgsql`, `mbstring`, `intl`, `gd`, `zip`, `bcmath`, `sodium`, `exif`, `fileinfo`, `openssl`, `opcache`
- Composer 2
- PostgreSQL 14+ (dev: PostgreSQL 18; produksi: 14+)
- Redis 6+
- Node hanya bila membangun aset (API tidak membutuhkannya)

## Instalasi di Server (native, tanpa Docker)

```bash
git clone <repo> /var/www/kampusjasa
cd /var/www/kampusjasa
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Konfigurasi `.env` minimal:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.kampusjasa.id
FORCE_HTTPS=true

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kampusjasa
DB_USERNAME=kampusjasa
DB_PASSWORD=<kuat>

REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

PAYMENT_GATEWAY=sandbox
PAYMENT_GATEWAY_WEBHOOK_SECRET=<rahasia-acak-panjang>
PAYMENT_GATEWAY_MDR_BEARER=platform

LLM_PROVIDER=fake
LLM_BASE_URL=
LLM_API_KEY=
LLM_MODEL=

SEED_ADMIN_EMAIL=admin@kampusjasa.id
SEED_ADMIN_PASSWORD=<kata-sandi-kuat>
```

Siapkan basis data:

```bash
sudo -u postgres psql -c "CREATE ROLE kampusjasa LOGIN PASSWORD '<kuat>' CREATEDB;"
sudo -u postgres createdb -O kampusjasa kampusjasa
sudo -u postgres psql -d kampusjasa -c "CREATE EXTENSION IF NOT EXISTS pg_trgm;"
# opsional: CREATE EXTENSION IF NOT EXISTS vector;
```

Jalankan migrasi, seeder, dan link penyimpanan:

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
```

### Nginx

```nginx
server {
    listen 443 ssl http2;
    server_name api.kampusjasa.id;
    root /var/www/kampusjasa/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/api.kampusjasa.id/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/api.kampusjasa.id/privkey.pem;

    client_max_body_size 16m;

    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_read_timeout 120;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

Berkas privat (KTM, bukti sengketa, lampiran chat) disimpan di `storage/app/private` dan hanya diakses melalui signed URL berumur pendek.

### Worker queue dan scheduler

`/etc/systemd/system/kampusjasa-worker.service`:

```ini
[Unit]
Description=KampusJasa Queue Worker
After=network.target postgresql.service redis-server.service

[Service]
User=www-data
Group=www-data
Restart=always
RestartSec=3
WorkingDirectory=/var/www/kampusjasa
ExecStart=/usr/bin/php artisan queue:work --tries=3 --sleep=1

[Install]
WantedBy=multi-user.target
```

Aktifkan:

```bash
sudo systemctl enable --now kampusjasa-worker
```

Cron scheduler:

```cron
* * * * * cd /var/www/kampusjasa && php artisan schedule:run >> /dev/null 2>&1
```

Worker menjalankan seluruh job terjadwal: auto-tolak 15 menit, auto-batal 60 menit, kedaluwarsa permintaan, penutupan otomatis 3x24 jam, pengingat jadwal, penerbitan escrow, polling pembayaran, rekonsiliasi, kedaluwarsa sanksi, retensi AI 90 hari, anonimisasi akun tidak aktif 2 tahun, peringatan anggaran AI, skor keandalan, dan penutupan percakapan.

## Pengembangan di Windows

Lingkungan mesin ini memakai layanan native:

- PostgreSQL 18, cluster dev di `C:\kampusjasa-dev\pgdata`, port **5433**
- Redis portabel di `C:\kampusjasa-dev\tools\redis`, port **6379**

```powershell
./scripts/dev-up.ps1     # menyalakan PostgreSQL dev + Redis
./scripts/dev-down.ps1   # mematikan keduanya
./scripts/test.ps1       # tes + Pint + PHPStan
./scripts/serve.ps1      # API + queue worker + scheduler
```

## Perintah Penting

```bash
php artisan migrate:fresh --seed          # reset + seeder produksi
php artisan db:seed --class=DemoSeeder    # data demo (non-produksi)
php artisan test                          # seluruh tes
php artisan test --coverage --min=60      # cakupan (butuh Xdebug/PCOV)
./vendor/bin/pint                         # format kode
./vendor/bin/phpstan analyse --memory-limit=1G
composer audit
php artisan ai:evaluate                   # evaluasi 100 pertanyaan + 30 prompt serangan
php artisan docs:traceability             # regenerasi docs/TRACEABILITY.md
```

Cakupan pengujian terukur **80,3%** pada seluruh `app/` (target NFR-24: minimal 60% pada modul pemesanan, pembayaran, escrow, dan refund). Pada CI, cakupan dijalankan dengan PCOV dan `--min=60`.

## Dokumentasi API

OpenAPI 3 dihasilkan otomatis oleh Scramble:

- JSON: `GET /docs/api.json`
- UI: `GET /docs/api`

Seluruh endpoint berawalan `/api`. Autentikasi memakai `Authorization: Bearer <access_token>`. Endpoint pembayaran dan payout juga membutuhkan header `Idempotency-Key` (8–128 karakter).

## Keamanan Ringkas

- Hash kata sandi bcrypt cost ≥ 12 (Argon2id didukung lewat konfigurasi), validasi kata sandi bocor (`Password::uncompromised`).
- OTP 6 digit, 5 menit, sekali pakai, ter-hash, dibatasi percobaan; reset sandi 30 menit sekali pakai.
- Login dibatasi 5 percobaan/15 menit per akun dan per IP; pesan galat generik; anti-enumerasi.
- RBAC deny-by-default, Policy per entitas, resource selalu di-scope ke pemilik (uji otomatis seluruh route).
- Webhook gateway: HMAC constant-time, toleransi cap waktu 5 menit, muatan mentah disimpan termasuk yang tidak sah, diproses idempoten.
- Saldo/escrow/refund/payout atomik dengan `lockForUpdate` dan idempotency key; setiap perubahan saldo menulis `mutasi_saldo`.
- Unggahan: validasi MIME sebenarnya, re-encode gambar, nama acak, disk privat, signed URL; KTM/selfie hanya admin verifikator.
- PII: `no_whatsapp`, nomor rekening, dan path KTM dienkripsi; log disamarkan; AI menyamarkan PII sebelum dikirim ke model.
- Audit append-only untuk aksi admin, perubahan status pesanan, persetujuan S&K, callback gateway.
- AI: pemisahan instruksi sistem vs data pengguna, guardrail keluaran, 30 prompt serangan diuji, artikel draf tidak pernah dirujuk.

## Docker (opsional)

Meski server produksi dapat dijalankan native, `Dockerfile` dan `docker-compose.yml` disediakan untuk deployment berbasis container:

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
```

Layanan: `app` (PHP-FPM), `nginx`, `postgres` (pgvector), `redis`, `worker`, `scheduler`.

## Struktur

```
app/Actions        aksi bisnis (bila diperlukan)
app/Contracts      PaymentGatewayInterface, LlmProviderInterface
app/Enums          status dan tipe (PHP enum)
app/Http           Controller, Form Request, Resource, Middleware
app/Jobs            job asinkron & terjadwal (idempotent)
app/Models         Eloquent (nama tabel Indonesia sesuai SRS Bab 8)
app/Policies       otorisasi
app/Services       Payment, Llm, Ai, Escrow, Chat, Dispute, Orders, ...
app/Support        ApiResponse, Settings, Time, Rupiah, HasPublicId, ...
docs/              SRS, plan, keputusan, keamanan, ketertelusuran
tests/Unit         perhitungan biaya, enum, masking
tests/Feature      alur pesanan, pembayaran, escrow, refund, sengketa, AI
tests/Security     RBAC, IDOR, webhook palsu, prompt injection, CORS
tests/load         skrip k6
```

## Lisensi

Internal, untuk keperluan akademik.
