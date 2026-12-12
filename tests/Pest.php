<?php

declare(strict_types=1);

use App\Enums\PaymentMethod;
use App\Enums\ServiceStatus;
use App\Enums\VerificationStatus;
use App\Models\AiKnowledgeArticle;
use App\Models\JadwalJasa;
use App\Models\Jasa;
use App\Models\JasaArea;
use App\Models\JasaFoto;
use App\Models\Kategori;
use App\Models\PenyediaProfil;
use App\Models\Pesanan;
use App\Models\TermsAcceptance;
use App\Models\TermsVersion;
use App\Models\TitikTemu;
use App\Models\User;
use App\Models\ZonaLayanan;
use App\Services\Orders\OrderService;
use App\Services\Payment\Adapters\SandboxGatewayAdapter;
use App\Services\Payment\PaymentService;
use App\Support\Time;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Security');

pest()->extend(TestCase::class)->in('Unit');

beforeEach(function (): void {
    Http::fake([
        'api.pwnedpasswords.com/*' => Http::response('', 200),
    ]);
});

function makeTermsVersion(array $attributes = []): TermsVersion
{
    return TermsVersion::create(array_merge([
        'nomor_versi' => '1.0',
        'berlaku_dari' => now()->subDay(),
        'ringkasan_perubahan' => 'Versi awal',
        'isi_markdown' => '# Syarat dan Ketentuan',
    ], $attributes));
}

function makeUser(array $attributes = []): User
{
    return User::factory()->create($attributes);
}

function acceptTerms(User $user): void
{
    $version = TermsVersion::query()->first() ?? makeTermsVersion();

    TermsAcceptance::query()->firstOrCreate(
        [
            'user_id' => $user->id,
            'terms_version_id' => $version->id,
            'konteks' => 'registrasi',
        ],
        [
            'diterima_pada' => now(),
            'ip' => '127.0.0.1',
            'user_agent' => 'Pest',
        ],
    );
}

function makeProvider(array $attributes = []): User
{
    $provider = User::factory()->provider()->create($attributes);
    acceptTerms($provider);

    return $provider;
}

function makeService(User $provider, array $attributes = []): Jasa
{
    $profile = PenyediaProfil::query()->firstOrCreate(
        ['user_id' => $provider->id],
        ['nama_tampilan' => $provider->nama],
    );

    $profile->forceFill([
        'status_verifikasi' => VerificationStatus::Terverifikasi,
        'mode_libur' => false,
    ])->save();

    $kategori = Kategori::query()->first() ?? Kategori::create(['nama' => 'Umum', 'urutan' => 1]);

    $jasa = Jasa::create(array_merge([
        'penyedia_id' => $provider->id,
        'kategori_id' => $kategori->id,
        'judul' => 'Jasa Jilid Cepat',
        'deskripsi' => 'Melayani jilid dan cetak tugas dengan cepat, rapi, dan tepat waktu.',
        'harga' => 25000,
        'satuan' => 'per_proyek',
        'durasi_menit' => 60,
        'status' => ServiceStatus::Aktif,
    ], $attributes));

    JasaFoto::create(['jasa_id' => $jasa->id, 'path' => 'services/'.$jasa->public_id.'/foto.jpg', 'urutan' => 0]);

    foreach (range(1, 7) as $day) {
        JadwalJasa::create([
            'jasa_id' => $jasa->id,
            'hari' => $day,
            'jam_mulai' => '08:00',
            'jam_selesai' => '17:00',
            'kuota' => 5,
        ]);
    }

    $zona = ZonaLayanan::query()->first() ?? ZonaLayanan::create([
        'nama' => 'Zona Uji',
        'pusat_lat' => -6.2,
        'pusat_lng' => 106.816666,
        'radius_m' => 3000,
        'aktif' => true,
    ]);

    $titik = TitikTemu::query()->where('zona_id', $zona->id)->first() ?? TitikTemu::create([
        'zona_id' => $zona->id,
        'nama' => 'Gerbang Uji',
        'lat' => -6.196,
        'lng' => 106.816666,
        'aktif' => true,
    ]);

    JasaArea::create([
        'jasa_id' => $jasa->id,
        'zona_id' => $zona->id,
        'titik_temu_id' => $titik->id,
    ]);

    return $jasa;
}

function makeAdmin(): User
{
    return User::factory()->admin()->create();
}

function validRegistrationPayload(TermsVersion $version): array
{
    return [
        'nama' => 'Rina Mahasiswa',
        'email' => 'rina@kampus.ac.id',
        'no_whatsapp' => '081234567890',
        'password' => 'PasswordKuat123!',
        'password_confirmation' => 'PasswordKuat123!',
        'terms_version_id' => $version->public_id,
        'setuju' => true,
    ];
}

function verifyProvider(User $provider): void
{
    $profile = PenyediaProfil::query()->firstOrCreate(
        ['user_id' => $provider->id],
        ['nama_tampilan' => $provider->nama],
    );

    $profile->forceFill([
        'status_verifikasi' => VerificationStatus::Terverifikasi,
        'mode_libur' => false,
    ])->save();
}

function servicePayload(Kategori $kategori, array $overrides = []): array
{
    return array_merge([
        'kategori_id' => $kategori->public_id,
        'judul' => 'Jasa Jilid Cepat',
        'deskripsi' => 'Melayani jilid dan cetak tugas dengan cepat, rapi, dan tepat waktu.',
        'harga' => 25000,
        'satuan' => 'per_proyek',
        'durasi_menit' => 60,
        'jadwal' => [[
            'hari' => Time::nowWib()->dayOfWeekIso,
            'jam_mulai' => '08:00',
            'jam_selesai' => '17:00',
            'kuota' => 5,
        ]],
        'opsi' => [
            ['nama' => 'Biaya antar', 'harga_tambahan' => 5000],
        ],
    ], $overrides);
}

function orderPayload(Jasa $jasa, array $overrides = []): array
{
    $area = $jasa->area()->with('titikTemu')->firstOrFail();

    $schedule = Time::nowWib()->addDay()->setTime(10, 0);

    return array_merge([
        'jasa_id' => $jasa->public_id,
        'jadwal_mulai' => $schedule->toIso8601String(),
        'titik_temu_id' => $area->titikTemu->public_id,
    ], $overrides);
}

function makePaidOrder(User $user, Jasa $jasa): Pesanan
{
    acceptTerms($user);

    $area = $jasa->area()->with('titikTemu')->firstOrFail();
    $schedule = Time::nowWib()->addDay()->setTime(10, 0);

    $orders = app(OrderService::class);

    $pesanan = $orders->createFromService($user, $jasa, [
        'jadwal_mulai' => $schedule->toIso8601String(),
        'titik_temu_id' => $area->titikTemu->public_id,
    ]);

    $orders->accept($pesanan, $jasa->penyedia);

    $payments = app(PaymentService::class);
    $transaksi = $payments->createForOrder($pesanan->fresh(), $user, PaymentMethod::Qris);

    $adapter = app(SandboxGatewayAdapter::class);
    $adapter->markPaid($transaksi->referensi_gateway);
    $payload = $adapter->signedWebhookPayload($transaksi->referensi_gateway, 'BERHASIL');
    $payments->handleWebhook('sandbox', $payload['headers'], $payload['body'], '127.0.0.1');

    return $pesanan->fresh();
}

function completePaidOrder(User $user, User $provider, Jasa $jasa): Pesanan
{
    Storage::fake('local');

    $pesanan = makePaidOrder($user, $jasa);
    $orders = app(OrderService::class);

    $orders->startWork($pesanan, $provider);
    $orders->finishWork($pesanan->fresh(), $provider, UploadedFile::fake()->image('bukti.jpg'));
    $orders->confirm($pesanan->fresh(), $user);

    return $pesanan->fresh();
}

function makeSelesaiOrder(User $user, User $provider, Jasa $jasa): Pesanan
{
    Storage::fake('local');

    $pesanan = makePaidOrder($user, $jasa);
    $orders = app(OrderService::class);

    $orders->startWork($pesanan, $provider);
    $orders->finishWork($pesanan->fresh(), $provider, UploadedFile::fake()->image('bukti.jpg'));

    return $pesanan->fresh();
}

function makeArticle(array $attributes = []): AiKnowledgeArticle
{
    return AiKnowledgeArticle::create(array_merge([
        'judul' => 'Cara Memesan Jasa di KampusJasa',
        'kategori' => 'pemesanan',
        'isi_markdown' => 'Buka halaman detail jasa, pilih jadwal dan titik temu, lalu konfirmasi pesanan. Penyedia memiliki 15 menit untuk menerima pesanan.',
        'versi' => 1,
        'status' => 'terbit',
        'ditinjau_pada' => now(),
        'diterbitkan_pada' => now(),
    ], $attributes));
}
