<?php

declare(strict_types=1);

use App\Models\Voucher;
use App\Models\VoucherPemakaian;

function makeVoucher(array $attributes = []): Voucher
{
    return Voucher::create(array_merge([
        'kode' => 'HEMAT10',
        'tipe' => 'nominal',
        'nilai' => 10000,
        'min_transaksi' => 0,
        'kuota' => 10,
        'terpakai' => 0,
        'berlaku_dari' => now()->subDay(),
        'berlaku_sampai' => now()->addDays(30),
        'aktif' => true,
    ], $attributes));
}

it('menerapkan diskon voucher maksimal 50 persen harga jasa', function (): void {
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);
    $voucher = makeVoucher(['nilai' => 100000]);

    $this->actingAs($user, 'sanctum');

    $response = $this->postJson('/api/orders', orderPayload($jasa, [
        'voucher_code' => $voucher->kode,
    ]));

    $response->assertCreated()->assertJsonPath('data.diskon', 12500);

    expect($response->json('data.total'))->toBe(12500)
        ->and($voucher->fresh()->terpakai)->toBe(1)
        ->and(VoucherPemakaian::query()->count())->toBe(1);
});

it('menolak voucher kedaluwarsa atau kuota habis', function (): void {
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $expired = makeVoucher(['kode' => 'EXPIRED', 'berlaku_sampai' => now()->subDay()]);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders', orderPayload($jasa, ['voucher_code' => $expired->kode]))
        ->assertStatus(422)
        ->assertJsonPath('code', 'VOUCHER_EXPIRED');

    $exhausted = makeVoucher(['kode' => 'HABIS', 'kuota' => 1, 'terpakai' => 1]);

    $this->postJson('/api/orders', orderPayload($jasa, ['voucher_code' => $exhausted->kode]))
        ->assertStatus(422)
        ->assertJsonPath('code', 'VOUCHER_QUOTA_EXHAUSTED');
});

it('mengembalikan kuota voucher saat pesanan dibatalkan sebelum bayar', function (): void {
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);
    $voucher = makeVoucher();

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders', orderPayload($jasa, ['voucher_code' => $voucher->kode]))
        ->json('data.id');

    expect($voucher->fresh()->terpakai)->toBe(1);

    $this->postJson('/api/orders/'.$id.'/cancel', [
        'alasan' => 'Membatalkan pesanan sebelum membayar.',
    ])->assertOk();

    expect($voucher->fresh()->terpakai)->toBe(0)
        ->and(VoucherPemakaian::query()->count())->toBe(0);
});

it('admin mengelola voucher', function (): void {
    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $id = $this->postJson('/api/admin/vouchers', [
        'kode' => 'NEWYEAR',
        'tipe' => 'persen',
        'nilai' => 20,
        'min_transaksi' => 20000,
        'kuota' => 100,
        'berlaku_dari' => now()->toIso8601String(),
        'berlaku_sampai' => now()->addMonth()->toIso8601String(),
        'aktif' => true,
    ])->assertCreated()->json('data.id');

    $this->getJson('/api/admin/vouchers')->assertOk()->assertJsonCount(1, 'data');

    $this->patchJson('/api/admin/vouchers/'.$id, ['aktif' => false])->assertOk();

    expect(Voucher::query()->firstOrFail()->aktif)->toBeFalse();
});
