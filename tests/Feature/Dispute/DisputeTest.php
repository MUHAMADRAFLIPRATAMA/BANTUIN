<?php

declare(strict_types=1);

use App\Enums\DisputeDecision;
use App\Enums\DisputeStatus;
use App\Enums\EscrowStatus;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Enums\SanctionLevel;
use App\Models\Escrow;
use App\Models\Pesanan;
use App\Models\Refund;
use App\Models\SaldoPenyedia;
use App\Models\Sanksi;
use App\Models\Sengketa;
use App\Models\User;
use App\Services\Dispute\DisputeService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('mengajukan sengketa dan membekukan escrow', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makeSelesaiOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders/'.$pesanan->public_id.'/disputes', [
        'alasan_kategori' => 'pekerjaan_tidak_sesuai',
        'kronologi' => 'Hasil pekerjaan tidak sesuai dengan kesepakatan awal.',
    ])->assertCreated()
        ->assertJsonPath('data.status', 'DIAJUKAN');

    expect($pesanan->fresh()->status)->toBe(OrderStatus::Sengketa)
        ->and(Escrow::query()->firstOrFail()->status)->toBe(EscrowStatus::Dibekukan);
});

it('menolak sengketa setelah 3x24 jam', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makeSelesaiOrder($user, $provider, $jasa);

    Pesanan::query()->whereKey($pesanan->id)->update(['selesai_pada' => now()->subHours(73)]);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders/'.$pesanan->public_id.'/disputes', [
        'alasan_kategori' => 'lainnya',
        'kronologi' => 'Saya baru menyadari masalah setelah batas waktu.',
    ])->assertStatus(422)
        ->assertJsonPath('code', 'DISPUTE_WINDOW_EXPIRED');
});

it('menolak sengketa ganda', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makeSelesaiOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');
    $payload = [
        'alasan_kategori' => 'lainnya',
        'kronologi' => 'Masalah pertama yang saya ajukan.',
    ];

    $this->postJson('/api/orders/'.$pesanan->public_id.'/disputes', $payload)->assertCreated();
    $this->postJson('/api/orders/'.$pesanan->public_id.'/disputes', $payload)->assertStatus(409);
});

it('memutuskan refund penuh dan mengembalikan dana', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makeSelesaiOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders/'.$pesanan->public_id.'/disputes', [
        'alasan_kategori' => 'tidak_selesai',
        'kronologi' => 'Pekerjaan tidak diselesaikan sama sekali.',
    ])->json('data.id');

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/disputes/'.$id.'/decide', [
        'keputusan' => 'refund_penuh',
        'catatan' => 'Bukti menunjukkan pekerjaan tidak diselesaikan.',
    ])->assertOk()
        ->assertJsonPath('data.keputusan', 'refund_penuh');

    expect(Pesanan::query()->firstOrFail()->status)->toBe(OrderStatus::Dibatalkan)
        ->and(Escrow::query()->firstOrFail()->status)->toBe(EscrowStatus::Dikembalikan)
        ->and(Refund::query()->firstOrFail()->status)->toBe(RefundStatus::Berhasil)
        ->and(SaldoPenyedia::query()->where('penyedia_id', $provider->id)->firstOrFail()->saldo_tersedia)->toBe(0);
});

it('memutuskan refund sebagian dan membayar sisa ke penyedia', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makeSelesaiOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders/'.$pesanan->public_id.'/disputes', [
        'alasan_kategori' => 'keterlambatan',
        'kronologi' => 'Pekerjaan terlambat dua hari dari kesepakatan.',
    ])->json('data.id');

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/disputes/'.$id.'/decide', [
        'keputusan' => 'refund_sebagian',
        'nominal' => 10000,
        'catatan' => 'Terlambat dua hari, sebagian dana dikembalikan.',
    ])->assertOk();

    $saldo = SaldoPenyedia::query()->where('penyedia_id', $provider->id)->firstOrFail();

    expect(Pesanan::query()->firstOrFail()->status)->toBe(OrderStatus::Ditutup)
        ->and($saldo->saldo_tersedia)->toBe(13950)
        ->and($saldo->saldo_tertahan)->toBe(0);
});

it('memutuskan pekerjaan dilanjutkan dan melepas pembekuan escrow', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makeSelesaiOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders/'.$pesanan->public_id.'/disputes', [
        'alasan_kategori' => 'komunikasi_buruk',
        'kronologi' => 'Komunikasi kurang, tetapi pekerjaan masih bisa dilanjutkan.',
    ])->json('data.id');

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/disputes/'.$id.'/decide', [
        'keputusan' => 'lanjut_kerja',
        'catatan' => 'Penyedia bersedia menyelesaikan sisa pekerjaan.',
    ])->assertOk();

    expect(Pesanan::query()->firstOrFail()->status)->toBe(OrderStatus::Diproses)
        ->and(Escrow::query()->firstOrFail()->status)->toBe(EscrowStatus::Ditahan);
});

it('mewajibkan alasan keputusan admin', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makeSelesaiOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders/'.$pesanan->public_id.'/disputes', [
        'alasan_kategori' => 'lainnya',
        'kronologi' => 'Masalah yang perlu diputuskan admin.',
    ])->json('data.id');

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/disputes/'.$id.'/decide', [
        'keputusan' => 'refund_penuh',
    ])->assertStatus(422);
});

it('membatasi bukti sengketa maksimal sepuluh berkas', function (): void {
    Storage::fake('local');
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makeSelesaiOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders/'.$pesanan->public_id.'/disputes', [
        'alasan_kategori' => 'lainnya',
        'kronologi' => 'Saya memiliki banyak bukti untuk diajukan.',
    ])->json('data.id');

    foreach (range(1, 10) as $i) {
        $this->postJson('/api/disputes/'.$id.'/evidence', [
            'bukti' => UploadedFile::fake()->image('bukti'.$i.'.jpg'),
            'keterangan' => 'Bukti '.$i,
        ])->assertCreated();
    }

    $this->postJson('/api/disputes/'.$id.'/evidence', [
        'bukti' => UploadedFile::fake()->image('bukti11.jpg'),
    ])->assertStatus(422)
        ->assertJsonPath('code', 'EVIDENCE_LIMIT');
});

it('menolak pengguna lain melihat sengketa', function (): void {
    $user = makeUser();
    $other = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makeSelesaiOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders/'.$pesanan->public_id.'/disputes', [
        'alasan_kategori' => 'lainnya',
        'kronologi' => 'Masalah yang hanya boleh dilihat pihak terkait.',
    ])->json('data.id');

    $this->actingAs($other, 'sanctum');
    $this->getJson('/api/disputes/'.$id)->assertStatus(404);
});

it('membatasi penyedia setelah tiga sengketa dimenangkan pembeli dalam 30 hari', function (): void {
    $provider = makeProvider();
    $jasa = makeService($provider);

    $orders = [];

    foreach (range(1, 3) as $i) {
        $user = makeUser();
        $orders[] = makeSelesaiOrder($user, $provider, $jasa);
    }

    foreach ([0, 1] as $index) {
        Sengketa::create([
            'pesanan_id' => $orders[$index]->id,
            'pengaju_id' => $orders[$index]->user_id,
            'alasan_kategori' => 'lainnya',
            'kronologi' => 'Sengketa sebelumnya.',
            'status' => DisputeStatus::Diputuskan,
            'keputusan' => DisputeDecision::RefundPenuh,
            'nominal_refund' => 25000,
            'catatan_keputusan' => 'Diputuskan untuk pembeli.',
            'diputus_pada' => now(),
        ]);
    }

    $admin = makeAdmin();

    $sengketa = app(DisputeService::class)->submit(
        $orders[2],
        User::query()->findOrFail($orders[2]->user_id),
        ['alasan_kategori' => 'lainnya', 'kronologi' => 'Sengketa ketiga dalam 30 hari.'],
    );

    app(DisputeService::class)->decide(
        $sengketa,
        $admin,
        DisputeDecision::RefundPenuh,
        null,
        'Sengketa ketiga dimenangkan pembeli.',
    );

    $sanksi = Sanksi::query()->where('user_id', $provider->id)->first();

    expect($sanksi)->not->toBeNull()
        ->and($sanksi->tingkat)->toBe(SanctionLevel::Pembatasan);
});
