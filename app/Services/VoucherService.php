<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\VoucherTipe;
use App\Exceptions\BusinessException;
use App\Models\Pesanan;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherPemakaian;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;

/**
 * Voucher diskon: maksimal 50 persen harga jasa, tidak berlaku untuk biaya
 * tambahan maupun biaya layanan (FR-L01, BR-17).
 */
final class VoucherService
{
    /**
     * @return array{voucher: Voucher|null, diskon: int}
     */
    public function validate(?string $code, int $hargaJasa, int $subtotal): array
    {
        if ($code === null || trim($code) === '') {
            return ['voucher' => null, 'diskon' => 0];
        }

        $voucher = Voucher::query()->where('kode', mb_strtoupper(trim($code)))->first();

        if ($voucher === null || ! $voucher->aktif) {
            throw new BusinessException('Kode voucher tidak valid.', 'VOUCHER_INVALID', 422);
        }

        $now = now();

        if ($voucher->berlaku_dari->isFuture() || $voucher->berlaku_sampai->isPast()) {
            throw new BusinessException('Voucher sudah tidak berlaku.', 'VOUCHER_EXPIRED', 422);
        }

        if ($voucher->kuota !== null && $voucher->terpakai >= $voucher->kuota) {
            throw new BusinessException('Kuota voucher sudah habis.', 'VOUCHER_QUOTA_EXHAUSTED', 422);
        }

        if ($subtotal < $voucher->min_transaksi) {
            throw new BusinessException('Belum memenuhi minimum transaksi voucher.', 'VOUCHER_MIN_TRANSACTION', 422);
        }

        $maxDiscount = Rupiah::percentOf($hargaJasa, (float) config('kampusjasa.platform.voucher_max_percent_of_order', 50));

        $diskon = $voucher->tipe === VoucherTipe::Nominal
            ? (int) $voucher->nilai
            : Rupiah::percentOf($hargaJasa, (float) $voucher->nilai);

        $diskon = min($diskon, $maxDiscount, $hargaJasa);

        return ['voucher' => $voucher, 'diskon' => (int) $diskon];
    }

    public function use(Voucher $voucher, User $user, Pesanan $pesanan, int $diskon): VoucherPemakaian
    {
        return DB::transaction(function () use ($voucher, $user, $pesanan, $diskon): VoucherPemakaian {
            $pemakaian = VoucherPemakaian::create([
                'voucher_id' => $voucher->id,
                'user_id' => $user->id,
                'pesanan_id' => $pesanan->id,
                'nominal_diskon' => $diskon,
            ]);

            $voucher->increment('terpakai');

            return $pemakaian;
        });
    }

    public function release(Pesanan $pesanan): void
    {
        DB::transaction(function () use ($pesanan): void {
            $pemakaian = VoucherPemakaian::query()->where('pesanan_id', $pesanan->id)->lockForUpdate()->first();

            if ($pemakaian === null) {
                return;
            }

            $voucher = Voucher::query()->lockForUpdate()->find($pemakaian->voucher_id);

            if ($voucher !== null && $voucher->terpakai > 0) {
                $voucher->decrement('terpakai');
            }

            $pemakaian->delete();
        });
    }
}
