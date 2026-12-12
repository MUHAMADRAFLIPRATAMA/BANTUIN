<?php

declare(strict_types=1);

use App\Models\Notifikasi;
use App\Models\Pesanan;
use App\Models\SaldoPenyedia;
use App\Models\TermsVersion;
use App\Services\Orders\OrderService;
use App\Services\Payment\PaymentService;
use App\Support\Settings;
use App\Support\Time;

it('menyimpan pengaturan admin dan menerapkannya', function (): void {
    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->putJson('/api/admin/settings', [
        'settings' => [
            'platform.commission_percent' => 10,
            'payments.enabled_methods' => ['qris'],
        ],
    ])->assertOk();

    expect((float) Settings::get('platform.commission_percent'))->toBe(10.0);

    $methods = app(PaymentService::class)->methods();

    expect($methods)->toHaveCount(1)
        ->and($methods[0]->value)->toBe('qris');
});

it('menolak metode pembayaran yang dinonaktifkan', function (): void {
    Settings::set('payments.enabled_methods', ['qris']);

    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    acceptTerms($user);

    $area = $jasa->area()->with('titikTemu')->firstOrFail();
    $schedule = Time::nowWib()->addDay()->setTime(10, 0);

    $pesanan = app(OrderService::class)->createFromService($user, $jasa, [
        'jadwal_mulai' => $schedule->toIso8601String(),
        'titik_temu_id' => $area->titikTemu->public_id,
    ]);
    app(OrderService::class)->accept($pesanan, $provider);

    $this->actingAs($user, 'sanctum');

    $this->withHeader('Idempotency-Key', 'pay-va-1')
        ->postJson('/api/orders/'.$pesanan->public_id.'/payment', ['metode' => 'va'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'PAYMENT_METHOD_UNAVAILABLE');
});

it('menampilkan dashboard admin', function (): void {
    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->getJson('/api/admin/dashboard')
        ->assertOk()
        ->assertJsonStructure(['data' => [
            'pesanan_hari_ini',
            'nilai_transaksi_hari_ini',
            'sengketa_terbuka',
            'verifikasi_menunggu',
            'tingkat_keberhasilan_pembayaran',
        ]]);
});

it('mengekspor laporan CSV dan PDF', function (): void {
    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $csv = $this->get('/api/admin/reports/summary?format=csv');
    $csv->assertOk();
    expect($csv->headers->get('content-type'))->toContain('text/csv');

    $pdf = $this->get('/api/admin/reports/summary?format=pdf');
    $pdf->assertOk();
    expect($pdf->headers->get('content-type'))->toContain('application/pdf');
});

it('menampilkan jejak audit admin', function (): void {
    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->putJson('/api/admin/settings', ['settings' => ['platform.min_payout' => 60000]])->assertOk();

    $this->getJson('/api/admin/audit-logs?aksi=pengaturan')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('mengirim pengumuman dan menyimpannya sebagai notifikasi', function (): void {
    $admin = makeAdmin();
    $user = makeUser();

    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/announcements', [
        'judul' => 'Pemeliharaan Terjadwal',
        'isi' => 'Platform akan mengalami pemeliharaan pada akhir pekan.',
        'segmen' => 'semua',
    ])->assertCreated();

    expect(Notifikasi::query()->where('user_id', $user->id)->where('tipe', 'pengumuman')->count())->toBe(1);
});

it('mengelola konten statis publik', function (): void {
    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/contents', [
        'kunci' => 'faq',
        'judul' => 'FAQ KampusJasa',
        'isi_markdown' => 'Pertanyaan yang sering diajukan tentang KampusJasa.',
    ])->assertOk();

    $this->getJson('/api/content/faq')
        ->assertOk()
        ->assertJsonPath('data.judul', 'FAQ KampusJasa');
});

it('menandai pesanan mencurigakan', function (): void {
    Settings::set('platform.suspicious_amount', 1000);

    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders', orderPayload($jasa))->json('data.id');

    expect(Pesanan::query()->where('public_id', $id)->firstOrFail()->ditandai_mencurigakan)->toBeTrue();

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->getJson('/api/admin/orders/suspicious')->assertOk()->assertJsonCount(1, 'data');
});

it('menerbitkan versi S&K baru dengan pemberitahuan minimal tujuh hari', function (): void {
    $admin = makeAdmin();
    $user = makeUser();
    makeTermsVersion(['nomor_versi' => '1.0']);

    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/terms', [
        'nomor_versi' => '1.1',
        'berlaku_dari' => now()->addDay()->toIso8601String(),
        'ringkasan_perubahan' => 'Perubahan aturan sengketa dan komisi.',
        'isi_markdown' => str_repeat('Isi S&K baru. ', 10),
    ])->assertStatus(422)
        ->assertJsonPath('code', 'TERMS_NOTICE_TOO_SHORT');

    $this->postJson('/api/admin/terms', [
        'nomor_versi' => '1.1',
        'berlaku_dari' => now()->addDays(10)->toIso8601String(),
        'ringkasan_perubahan' => 'Perubahan aturan sengketa dan komisi.',
        'isi_markdown' => str_repeat('Isi S&K baru. ', 10),
    ])->assertCreated();

    expect(TermsVersion::query()->where('nomor_versi', '1.1')->exists())->toBeTrue()
        ->and(Notifikasi::query()->where('user_id', $user->id)->where('tipe', 'terms')->exists())->toBeTrue();
});

it('mengekspor bukti persetujuan S&K', function (): void {
    $admin = makeAdmin();
    $version = makeTermsVersion();
    $user = makeUser();
    acceptTerms($user);

    $this->actingAs($admin, 'sanctum');

    $response = $this->get('/api/admin/terms/acceptances/export');

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');
});

it('menutup akun dan menahan saldo hingga kewajiban selesai', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    completePaidOrder($user, $provider, $jasa);

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/users/'.$provider->public_id.'/close-account', [
        'alasan' => 'Penutupan akun karena pelanggaran berat berulang.',
    ])->assertOk();

    $saldo = SaldoPenyedia::query()->where('penyedia_id', $provider->id)->firstOrFail();

    expect($provider->fresh()->status->value)->toBe('diblokir')
        ->and($saldo->saldo_tersedia)->toBe(0)
        ->and($saldo->saldo_diblokir)->toBe(23250);
});
