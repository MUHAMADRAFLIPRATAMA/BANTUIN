<?php

declare(strict_types=1);
use App\Enums\MutasiTipe;
use App\Enums\StatusCocok;
use App\Models\Refund;
use App\Models\RekeningPenyedia;
use App\Models\User;
use App\Services\Escrow\LedgerService;

function makeDebtBankAccount(User $provider): RekeningPenyedia
{
    $rekening = RekeningPenyedia::create([
        'penyedia_id' => $provider->id,
        'bank' => 'BCA',
        'nomor' => '1234567890',
        'nama_pemilik' => $provider->nama,
        'status_cocok' => StatusCocok::Cocok,
        'aktif' => true,
    ]);

    $rekening->forceFill(['dikonfirmasi_admin' => true, 'dikonfirmasi_pada' => now()])->save();

    return $rekening;
}

it('menahan payout saat ada kekurangan refund sampai admin menyelesaikan tagihan', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);
    $pesanan->forceFill(['jadwal_mulai' => now()->addDays(3)])->save();

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/orders/'.$pesanan->public_id.'/cancel', [
        'alasan' => 'Pengembalian penuh untuk pengujian tagihan.',
    ])->assertOk();

    $refund = Refund::query()->firstOrFail();
    expect($refund->kekurangan)->toBe(1750);

    $rekening = makeDebtBankAccount($provider);
    app(LedgerService::class)->addAvailable($provider->id, 100000, MutasiTipe::Penyesuaian);

    $this->actingAs($provider, 'sanctum');
    $this->withHeader('Idempotency-Key', 'payout-debt-1')
        ->postJson('/api/provider/payouts', ['rekening_id' => $rekening->public_id, 'nominal' => 50000])
        ->assertStatus(422)
        ->assertJsonPath('code', 'TAGIHAN_REFUND');

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');
    $this->postJson('/api/admin/refunds/'.$refund->public_id.'/settle-shortfall', [
        'catatan' => 'Kekurangan diselesaikan melalui transfer terpisah.',
    ])->assertOk();

    expect($refund->fresh()->kekurangan)->toBe(0);
});
