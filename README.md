# KampusJasa — Backend API

Backend REST API untuk **KampusJasa**, marketplace jasa mahasiswa dengan asisten AI customer service. Laravel 13, PHP 8.4, PostgreSQL 14+, Redis. API-only; melayani PWA pengguna dan konsol admin.

Sumber kebenaran: [`docs/SRS-KampusJasa-v1_2.pdf`](docs/SRS-KampusJasa-v1_2.pdf) (SRS-KJ-003 v1.2).

- Rencana & struktur: [`docs/PLAN.md`](docs/PLAN.md)
- Keputusan teknis: [`docs/DECISIONS.md`](docs/DECISIONS.md)
- Matriks ketertelusuran FR/BR/NFR: [`docs/TRACEABILITY.md`](docs/TRACEABILITY.md)
- Kontrol keamanan: [`docs/SECURITY.md`](docs/SECURITY.md)

## Kebutuhan

- PHP 8.4 dengan ekstensi: `pdo_pgsql`, `pgsql`, `mbstring`, `intl`, `gd`, `zip`, `bcmath`, `sodium`, `exif`, `fileinfo`, `openssl`
- Composer 2
- PostgreSQL 14+ (dev ini: PostgreSQL 18)
- Redis 6+ (dev ini: Redis portabel untuk Windows)

## Instalasi Cepat (server Linux/macOS)

```bash
composer install
cp .env.example .env
php artisan key:generate
# isi DB_*, REDIS_*, PAYMENT_GATEWAY_WEBHOOK_SECRET, SEED_ADMIN_PASSWORD di .env
php artisan migrate --seed
php artisan storage:link
```

Jalankan layanan:

```bash
php artisan serve --host=0.0.0.0 --port=8000   # API
php artisan queue:work --tries=3               # worker
php artisan schedule:work                      # scheduler (atau cron schedule:run tiap menit)
```

Cron produksi:

```
* * * * * cd /path/kampusjasa && php artisan schedule:run >> /dev/null 2>&1
```

## Pengembangan di Windows (tanpa Docker)

Lingkungan dev mesin ini memakai layanan native:

- PostgreSQL 18 dengan cluster terpisah di `C:\kampusjasa-dev\pgdata`, port **5433**.
- Redis portabel di `C:\kampusjasa-dev\tools\redis`, port **6379**.

Skrip bantu (PowerShell):

```powershell
./scripts/dev-up.ps1     # menyalakan PostgreSQL dev + Redis
./scripts/dev-down.ps1   # mematikan keduanya
./scripts/test.ps1       # menjalankan seluruh tes
./scripts/serve.ps1      # php artisan serve + queue + scheduler
```

Bila memakai server PostgreSQL/Redis sendiri, cukup ubah `DB_PORT`/`DB_*` dan `REDIS_*` di `.env`.

## Perintah Penting

```bash
php artisan migrate:fresh --seed     # reset + seeder produksi
php artisan db:seed --class=DemoSeeder   # data demo (terpisah)
php artisan test                     # seluruh tes
./vendor/bin/pint                    # format kode
./vendor/bin/phpstan analyse         # analisis statis level 6
composer audit                       # audit dependensi
php artisan docs:traceability        # regenerasi docs/TRACEABILITY.md
php artisan ai:evaluate              # evaluasi set 100 pertanyaan + 30 prompt serangan
```

## Dokumentasi API

OpenAPI 3 dihasilkan otomatis (Scramble):

- JSON: `GET /docs/api.json`
- UI: `GET /docs/api`

## Akun Seeder

Admin dibuat dari environment, bukan hardcode:

```
SEED_ADMIN_EMAIL=admin@kampusjasa.test
SEED_ADMIN_PASSWORD=<isi kata sandi kuat>
```

Seeder produksi menolak berjalan bila `SEED_ADMIN_PASSWORD` kosong.

## Struktur Singkat

```
app/Actions        aksi bisnis (CreateOrder, ReleaseEscrow, ...)
app/Contracts      PaymentGatewayInterface, LlmProviderInterface
app/Enums          seluruh status (PHP enum)
app/Http           Controller, Form Request, Resource, Middleware
app/Jobs           job asinkron & terjadwal (idempotent)
app/Models         Eloquent (nama tabel Indonesia)
app/Policies       otorisasi
app/Services       Payment, Llm, Ai, Escrow, Notification
app/Support        ApiResponse, Settings, Time, Rupiah, HasPublicId
docs/              SRS, plan, keputusan, keamanan, ketertelusuran
```

## Lisensi

Internal, untuk keperluan akademik.
