<?php

declare(strict_types=1);

namespace App\Services\Escrow;

use App\Enums\MutasiTipe;
use App\Exceptions\BusinessException;
use App\Models\MutasiSaldo;
use App\Models\SaldoPenyedia;

/**
 * Satu-satunya penulis saldo penyedia. Setiap perubahan menulis mutasi dalam
 * transaksi yang sama (NFR-20, FR-G08).
 */
final class LedgerService
{
    public function account(int $penyediaId): SaldoPenyedia
    {
        return SaldoPenyedia::query()->firstOrCreate(
            ['penyedia_id' => $penyediaId],
            ['saldo_tersedia' => 0, 'saldo_tertahan' => 0, 'saldo_diblokir' => 0],
        );
    }

    public function addAvailable(int $penyediaId, int $amount, MutasiTipe $tipe, ?string $reference = null, ?string $note = null): SaldoPenyedia
    {
        $account = $this->lock($penyediaId);
        $account->saldo_tersedia += $amount;
        $account->save();

        $this->record($penyediaId, $tipe, $amount, $reference, $note);

        return $account;
    }

    public function debitAvailable(int $penyediaId, int $amount, MutasiTipe $tipe, ?string $reference = null, ?string $note = null): SaldoPenyedia
    {
        $account = $this->lock($penyediaId);

        if ($account->saldo_tersedia < $amount) {
            throw new BusinessException('Saldo tersedia tidak mencukupi.', 'INSUFFICIENT_BALANCE', 422);
        }

        $account->saldo_tersedia -= $amount;
        $account->save();

        $this->record($penyediaId, $tipe, -$amount, $reference, $note);

        return $account;
    }

    public function addHeld(int $penyediaId, int $amount, MutasiTipe $tipe, ?string $reference = null, ?string $note = null): SaldoPenyedia
    {
        $account = $this->lock($penyediaId);
        $account->saldo_tertahan += $amount;
        $account->save();

        $this->record($penyediaId, $tipe, $amount, $reference, $note);

        return $account;
    }

    public function reduceHeld(int $penyediaId, int $amount, MutasiTipe $tipe, ?string $reference = null, ?string $note = null): SaldoPenyedia
    {
        $account = $this->lock($penyediaId);

        if ($account->saldo_tertahan < $amount) {
            throw new BusinessException('Saldo tertahan tidak mencukupi.', 'INSUFFICIENT_HELD_BALANCE', 422);
        }

        $account->saldo_tertahan -= $amount;
        $account->save();

        $this->record($penyediaId, $tipe, -$amount, $reference, $note);

        return $account;
    }

    public function moveHeldToAvailable(int $penyediaId, int $amount, MutasiTipe $tipe, ?string $reference = null, ?string $note = null): SaldoPenyedia
    {
        $account = $this->lock($penyediaId);

        if ($account->saldo_tertahan < $amount) {
            throw new BusinessException('Saldo tertahan tidak mencukupi.', 'INSUFFICIENT_HELD_BALANCE', 422);
        }

        $account->saldo_tertahan -= $amount;
        $account->saldo_tersedia += $amount;
        $account->save();

        $this->record($penyediaId, $tipe, $amount, $reference, $note);

        return $account;
    }

    public function block(int $penyediaId, int $amount, ?string $reference = null, ?string $note = null, bool $includeHeld = true): SaldoPenyedia
    {
        $account = $this->lock($penyediaId);

        $fromAvailable = min($amount, $account->saldo_tersedia);
        $remaining = $includeHeld ? ($amount - $fromAvailable) : 0;

        if ($remaining > $account->saldo_tertahan) {
            $remaining = $account->saldo_tertahan;
        }

        $account->saldo_tersedia -= $fromAvailable;
        $account->saldo_tertahan -= $remaining;
        $account->saldo_diblokir += $fromAvailable + $remaining;
        $account->save();

        $this->record($penyediaId, MutasiTipe::BlokirChargeback, -($fromAvailable + $remaining), $reference, $note);

        return $account;
    }

    public function unblock(int $penyediaId, int $amount, ?string $reference = null, ?string $note = null): SaldoPenyedia
    {
        $account = $this->lock($penyediaId);

        $amount = min($amount, $account->saldo_diblokir);

        $account->saldo_diblokir -= $amount;
        $account->saldo_tersedia += $amount;
        $account->save();

        $this->record($penyediaId, MutasiTipe::LepasBlokir, $amount, $reference, $note);

        return $account;
    }

    private function lock(int $penyediaId): SaldoPenyedia
    {
        $this->account($penyediaId);

        /** @var SaldoPenyedia $account */
        $account = SaldoPenyedia::query()
            ->where('penyedia_id', $penyediaId)
            ->lockForUpdate()
            ->firstOrFail();

        return $account;
    }

    private function record(int $penyediaId, MutasiTipe $tipe, int $amount, ?string $reference, ?string $note): void
    {
        MutasiSaldo::create([
            'penyedia_id' => $penyediaId,
            'tipe' => $tipe,
            'nominal' => $amount,
            'referensi_id' => $reference,
            'keterangan' => $note,
        ]);
    }
}
