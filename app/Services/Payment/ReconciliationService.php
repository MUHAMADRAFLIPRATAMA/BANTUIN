<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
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
            ->whereBetween('dibayar_pada', [
                $date->copy()->startOfDay(),
                $date->copy()->endOfDay(),
            ])
            ->get(['referensi_gateway', 'nominal']);

        $internalByRef = $internal->pluck('nominal', 'referensi_gateway')->all();
        $internalTotal = (int) $internal->sum('nominal');

        $selisih = $gatewayTotal - $internalTotal;

        return DB::transaction(function () use ($date, $vendor, $gatewayByRef, $internalByRef, $gatewayTotal, $internalTotal, $selisih): Rekonsiliasi {
            $rekonsiliasi = Rekonsiliasi::query()->updateOrCreate(
                ['tanggal' => $date->toDateString(), 'vendor' => $vendor],
                [
                    'total_gateway' => $gatewayTotal,
                    'total_internal' => $internalTotal,
                    'selisih' => $selisih,
                    'status' => $selisih === 0 ? ReconciliationStatus::Cocok : ReconciliationStatus::Selisih,
                ],
            );

            RekonsiliasiSelisih::query()->where('rekonsiliasi_id', $rekonsiliasi->id)->delete();

            foreach ($gatewayByRef as $reference => $amount) {
                $internalAmount = (int) ($internalByRef[$reference] ?? 0);

                if ($internalAmount === 0) {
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
