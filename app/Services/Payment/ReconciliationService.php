<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
use App\Exceptions\BusinessException;
use App\Models\Rekonsiliasi;
use App\Models\RekonsiliasiSelisih;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Rekonsiliasi harian laporan settlement gateway dengan transaksi internal
 * (FR-G11, NFR-21).
 */
final class ReconciliationService
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly AuditLogger $audit,
    ) {}

    public function run(CarbonInterface $date, ?string $vendor = null): Rekonsiliasi
    {
        $vendor ??= (string) config('kampusjasa.payments.default_gateway', 'sandbox');
        $gateway = $this->gateways->for($vendor);
        $timezone = (string) config('kampusjasa.display_timezone', 'Asia/Jakarta');
        $date = $date->copy()->setTimezone($timezone)->startOfDay();
        $internalStart = $date->copy()->setTimezone('UTC');
        $internalEnd = $date->copy()->endOfDay()->setTimezone('UTC');

        $entries = $gateway->settlementReport($date);

        $gatewayByRef = [];
        $gatewayTotal = 0;

        foreach ($entries as $entry) {
            $gatewayByRef[$entry->reference] = $entry->amount;
            $gatewayTotal += $entry->amount;
        }

        $internal = TransaksiPembayaran::query()
            ->where('vendor', $vendor)
            ->where('status', PaymentStatus::Berhasil->value)
            ->whereNotNull('dibayar_pada')
            ->whereBetween('dibayar_pada', [$internalStart, $internalEnd])
            ->get(['referensi_gateway', 'nominal']);

        $internalByRef = $internal->pluck('nominal', 'referensi_gateway')->all();
        $internalTotal = (int) $internal->sum('nominal');

        $selisih = $gatewayTotal - $internalTotal;
        $hasDiscrepancies = false;

        foreach ($gatewayByRef as $reference => $amount) {
            if (! array_key_exists($reference, $internalByRef) || (int) $internalByRef[$reference] !== (int) $amount) {
                $hasDiscrepancies = true;
                break;
            }
        }

        if (! $hasDiscrepancies) {
            foreach ($internalByRef as $reference => $amount) {
                if (! array_key_exists($reference, $gatewayByRef)) {
                    $hasDiscrepancies = true;
                    break;
                }
            }
        }

        $status = ! $hasDiscrepancies && $selisih === 0
            ? ReconciliationStatus::Cocok
            : ReconciliationStatus::Selisih;

        return DB::transaction(function () use ($date, $vendor, $gatewayByRef, $internalByRef, $gatewayTotal, $internalTotal, $selisih, $status): Rekonsiliasi {
            $existing = Rekonsiliasi::query()
                ->where('tanggal', $date->copy()->startOfDay())
                ->where('vendor', $vendor)
                ->lockForUpdate()
                ->first();

            if ($existing?->status === ReconciliationStatus::Selesai) {
                throw new BusinessException(
                    'Rekonsiliasi yang sudah selesai tidak dapat dijalankan ulang.',
                    'RECONCILIATION_RESOLVED',
                    409,
                );
            }

            $rekonsiliasi = Rekonsiliasi::query()->updateOrCreate(
                ['tanggal' => $date->copy()->startOfDay(), 'vendor' => $vendor],
                [
                    'total_gateway' => $gatewayTotal,
                    'total_internal' => $internalTotal,
                    'selisih' => $selisih,
                    'status' => $status,
                ],
            );

            RekonsiliasiSelisih::query()->where('rekonsiliasi_id', $rekonsiliasi->id)->delete();

            foreach ($gatewayByRef as $reference => $amount) {
                $hasInternal = array_key_exists($reference, $internalByRef);
                $internalAmount = $hasInternal ? (int) $internalByRef[$reference] : 0;

                if (! $hasInternal) {
                    RekonsiliasiSelisih::create([
                        'rekonsiliasi_id' => $rekonsiliasi->id,
                        'referensi_gateway' => (string) $reference,
                        'nominal_gateway' => (int) $amount,
                        'nominal_internal' => 0,
                        'jenis' => 'hanya_gateway',
                    ]);
                } elseif ($internalAmount !== (int) $amount) {
                    RekonsiliasiSelisih::create([
                        'rekonsiliasi_id' => $rekonsiliasi->id,
                        'referensi_gateway' => (string) $reference,
                        'nominal_gateway' => (int) $amount,
                        'nominal_internal' => $internalAmount,
                        'jenis' => 'nominal_berbeda',
                    ]);
                }
            }

            foreach ($internalByRef as $reference => $amount) {
                if (! array_key_exists($reference, $gatewayByRef)) {
                    RekonsiliasiSelisih::create([
                        'rekonsiliasi_id' => $rekonsiliasi->id,
                        'referensi_gateway' => (string) $reference,
                        'nominal_gateway' => 0,
                        'nominal_internal' => (int) $amount,
                        'jenis' => 'hanya_internal',
                    ]);
                }
            }

            $this->audit->log('rekonsiliasi.jalankan', 'rekonsiliasi', $rekonsiliasi->id, null, [
                'tanggal' => $date->toDateString(),
                'selisih' => $selisih,
            ]);

            return $rekonsiliasi;
        });
    }

    public function resolve(Rekonsiliasi $rekonsiliasi, User $admin, string $note): Rekonsiliasi
    {
        $rekonsiliasi->forceFill([
            'status' => ReconciliationStatus::Selesai,
            'diselesaikan_oleh' => $admin->id,
            'catatan' => $note,
        ])->save();

        $this->audit->log('rekonsiliasi.selesaikan', 'rekonsiliasi', $rekonsiliasi->id, null, ['catatan' => $note], $admin);

        return $rekonsiliasi;
    }
}
