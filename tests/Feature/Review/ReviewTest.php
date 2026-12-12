<?php

declare(strict_types=1);

use App\Models\Ulasan;
use App\Services\Orders\OrderService;
use App\Services\Payment\PaymentService;
use App\Support\Time;
use Illuminate\Http\UploadedFile;

it('menerima ulasan setelah pesanan ditutup dan memperbarui rating penyedia', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = completePaidOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders/'.$pesanan->public_id.'/review', [
        'rating' => 5,
        'komentar' => 'Pekerjaan rapi dan tepat waktu.',
        'tags' => ['tepat waktu', 'rapi'],
    ])->assertCreated();

    expect($provider->fresh()->penyediaProfil->rating_rata)->toBe(5.0)
        ->and($provider->fresh()->penyediaProfil->jumlah_ulasan)->toBe(1)
        ->and(Ulasan::query()->count())->toBe(1);
});

it('menolak ulasan ganda', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = completePaidOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/orders/'.$pesanan->public_id.'/review', ['rating' => 4])->assertCreated();

    $this->postJson('/api/orders/'.$pesanan->public_id.'/review', ['rating' => 3])
        ->assertStatus(409)
        ->assertJsonPath('code', 'REVIEW_EXISTS');
});

it('menolak ulasan sebelum pesanan ditutup', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders/'.$pesanan->public_id.'/review', ['rating' => 5])
        ->assertStatus(422)
        ->assertJsonPath('code', 'ORDER_NOT_CLOSED');
});

it('mengizinkan ubah ulasan dalam 24 jam dan mengunci setelahnya', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = completePaidOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders/'.$pesanan->public_id.'/review', ['rating' => 5])->json('data.id');

    $this->patchJson('/api/reviews/'.$id, ['rating' => 4])->assertOk();

    $this->travel(25)->hours();

    $this->patchJson('/api/reviews/'.$id, ['rating' => 3])
        ->assertStatus(422)
        ->assertJsonPath('code', 'REVIEW_LOCKED');
});

it('mengizinkan penyedia membalas ulasan satu kali', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = completePaidOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders/'.$pesanan->public_id.'/review', ['rating' => 5])->json('data.id');

    $this->actingAs($provider, 'sanctum');
    $this->postJson('/api/provider/reviews/'.$id.'/reply', ['balasan' => 'Terima kasih atas ulasannya.'])->assertOk();

    $this->postJson('/api/provider/reviews/'.$id.'/reply', ['balasan' => 'Balasan kedua.'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'REVIEW_ALREADY_REPLIED');
});

it('menyembunyikan ulasan melanggar dan menghitung ulang rating', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = completePaidOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders/'.$pesanan->public_id.'/review', ['rating' => 1])->json('data.id');

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/reviews/'.$id.'/hide', [
        'alasan' => 'Ulasan memuat ujaran kebencian dan melanggar ketentuan.',
    ])->assertOk();

    expect($provider->fresh()->penyediaProfil->rating_rata)->toBe(0.0)
        ->and($provider->fresh()->penyediaProfil->jumlah_ulasan)->toBe(0);

    $this->getJson('/api/services/'.$jasa->public_id.'/reviews')->assertOk()->assertJsonCount(0, 'data');
});

it('menolak ulasan untuk pembayaran manual darurat', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);

    acceptTerms($user);

    $area = $jasa->area()->with('titikTemu')->firstOrFail();
    $schedule = Time::nowWib()->addDay()->setTime(10, 0);

    $orders = app(OrderService::class);
    $pesanan = $orders->createFromService($user, $jasa, [
        'jadwal_mulai' => $schedule->toIso8601String(),
        'titik_temu_id' => $area->titikTemu->public_id,
    ]);
    $orders->accept($pesanan, $provider);

    $admin = makeAdmin();
    app(PaymentService::class)->markPaidManually($pesanan->fresh(), $admin, 'MANUAL-1', 'Pembayaran darurat.');

    $orders->startWork($pesanan->fresh(), $provider);
    $orders->finishWork($pesanan->fresh(), $provider, UploadedFile::fake()->image('b.jpg'));
    $orders->confirm($pesanan->fresh(), $user);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders/'.$pesanan->public_id.'/review', ['rating' => 5])
        ->assertStatus(422)
        ->assertJsonPath('code', 'PAYMENT_NOT_ELIGIBLE');
});

it('menampilkan ulasan publik pada jasa', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = completePaidOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/orders/'.$pesanan->public_id.'/review', ['rating' => 4, 'komentar' => 'Bagus.'])->assertCreated();

    $this->getJson('/api/services/'.$jasa->public_id.'/reviews')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.rating', 4);
});
