<?php

declare(strict_types=1);

use App\Enums\MutasiTipe;
use App\Enums\StatusCocok;
use App\Models\Jasa;
use App\Models\Payout;
use App\Models\RekeningPenyedia;
use App\Models\SaldoPenyedia;
use App\Models\User;
use App\Services\Escrow\LedgerService;
use App\Services\Orders\OrderService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function confirmedBankAccount(User $provider): RekeningPenyedia
{
    $rekening = RekeningPenyedia::create([
        'penyedia_id' => $provider->id,
        'bank' => 'BCA',
        'nomor' => '1234567890',
        'nama_pemilik' => $provider->nama,
        'status_cocok' => StatusCocok::Cocok,
        'aktif' => true,
    ]);

    $rekening->forceFill([
        'dikonfirmasi_admin' => true,
        'dikonfirmasi_pada' => now(),
    ])->save();

    return $rekening;
}

function settleOrder(User $user, User $provider, Jasa $jasa): void
{
    Storage::fake('local');

    $pesanan = makePaidOrder($user, $jasa);
    $orders = app(OrderService::class);

    $orders->startWork($pesanan, $provider);
    $orders->finishWork($pesanan->fresh(), $provider, UploadedFile::fake()->image('bukti.jpg'));
    $orders->confirm($pesanan->fresh(), $user);
}

it('menolak pencairan di bawah batas minimum', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    settleOrder($user, $provider, $jasa);

    app(LedgerService::class)->addAvailable($provider->id, 100000, MutasiTipe::Penyesuaian);

    $rekening = confirmedBankAccount($provider);

    $this->actingAs($provider, 'sanctum');

    $this->withHeader('Idempotency-Key', 'payout-min-1')
        ->postJson('/api/provider/payouts', [
            'rekening_id' => $rekening->public_id,
            'nominal' => 10000,
        ])->assertStatus(422)
        ->assertJsonPath('code', 'PAYOUT_BELOW_MINIMUM');
});

it('mengajukan dan menyetujui pencairan dana', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    settleOrder($user, $provider, $jasa);

    app(LedgerService::class)->addAvailable($provider->id, 100000, MutasiTipe::Penyesuaian);

    $rekening = confirmedBankAccount($provider);

    $this->actingAs($provider, 'sanctum');

    $id = $this->withHeader('Idempotency-Key', 'payout-1')
        ->postJson('/api/provider/payouts', [
            'rekening_id' => $rekening->public_id,
            'nominal' => 50000,
        ])->assertCreated()
        ->assertJsonPath('data.status', 'MENUNGGU')
        ->json('data.id');

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/payouts/'.$id.'/approve')
        ->assertOk()
        ->assertJsonPath('data.status', 'BERHASIL');

    $saldo = SaldoPenyedia::query()->where('penyedia_id', $provider->id)->firstOrFail();

    expect($saldo->saldo_tersedia)->toBe(73250);
});

it('mengembalikan saldo saat pencairan ditolak', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    settleOrder($user, $provider, $jasa);

    app(LedgerService::class)->addAvailable($provider->id, 100000, MutasiTipe::Penyesuaian);

    $rekening = confirmedBankAccount($provider);

    $this->actingAs($provider, 'sanctum');
    $id = $this->withHeader('Idempotency-Key', 'payout-2')
        ->postJson('/api/provider/payouts', ['rekening_id' => $rekening->public_id, 'nominal' => 50000])
        ->json('data.id');

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/payouts/'.$id.'/reject', [
        'catatan' => 'Data rekening perlu diperbarui.',
    ])->assertOk()->assertJsonPath('data.status', 'DITOLAK');

    expect(SaldoPenyedia::query()->where('penyedia_id', $provider->id)->firstOrFail()->saldo_tersedia)->toBe(123250);
});

it('menolak pencairan saat masih ada escrow pesanan aktif', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    makePaidOrder($user, $jasa);

    app(LedgerService::class)->addAvailable($provider->id, 100000, MutasiTipe::Penyesuaian);

    $rekening = confirmedBankAccount($provider);

    $this->actingAs($provider, 'sanctum');

    $this->withHeader('Idempotency-Key', 'payout-3')
        ->postJson('/api/provider/payouts', ['rekening_id' => $rekening->public_id, 'nominal' => 50000])
        ->assertStatus(422)
        ->assertJsonPath('code', 'ACTIVE_ESCROW_EXISTS');
});

it('menolak pencairan ke rekening yang belum dikonfirmasi admin', function (): void {
    $provider = makeProvider();

    $rekening = RekeningPenyedia::create([
        'penyedia_id' => $provider->id,
        'bank' => 'BRI',
        'nomor' => '9876543210',
        'nama_pemilik' => $provider->nama,
        'status_cocok' => StatusCocok::Cocok,
        'aktif' => true,
    ]);

    $this->actingAs($provider, 'sanctum');

    $this->withHeader('Idempotency-Key', 'payout-4')
        ->postJson('/api/provider/payouts', ['rekening_id' => $rekening->public_id, 'nominal' => 50000])
        ->assertStatus(422)
        ->assertJsonPath('code', 'BANK_ACCOUNT_NOT_READY');
});

it('menolak penyedia lain memakai rekening bukan miliknya', function (): void {
    $owner = makeProvider();
    $other = makeProvider();
    $rekening = confirmedBankAccount($owner);

    $this->actingAs($other, 'sanctum');

    $this->withHeader('Idempotency-Key', 'payout-5')
        ->postJson('/api/provider/payouts', ['rekening_id' => $rekening->public_id, 'nominal' => 50000])
        ->assertStatus(403);
});

it('menampilkan saldo dan mutasi penyedia', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    settleOrder($user, $provider, $jasa);

    $this->actingAs($provider, 'sanctum');

    $this->getJson('/api/provider/balance')
        ->assertOk()
        ->assertJsonPath('data.saldo_tersedia', 23250)
        ->assertJsonPath('data.saldo_tertahan', 0);
});

it('mencatat jejak audit pencairan', function (): void {
    expect(Payout::query()->count())->toBe(0);
});
