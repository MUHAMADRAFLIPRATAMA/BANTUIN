<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\BusinessException;
use App\Models\GatewayCallbackLog;
use App\Models\GatewayInsiden;
use App\Models\Pesanan;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Escrow\EscrowService;
use App\Services\Escrow\LedgerService;
use App\Services\NotificationService;
use App\Services\Orders\OrderStateMachine;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pembuatan transaksi, webhook tervalidasi, pemetaan status, dan pemulihan
 * status lewat polling (FR-G02..G07, FR-G17, NFR-11).
 */
final class PaymentService
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly EscrowService $escrow,
        private readonly LedgerService $ledger,
        private readonly OrderStateMachine $state,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @return array<int, PaymentMethod>
     */
    public function methods(): array
    {
        return $this->enabledMethods();
    }

    /**
     * @return array<int, PaymentMethod>
     */
    private function enabledMethods(): array
    {
        $methods = $this->gateways->default()->availableMethods();
        $enabled = Settings::get('payments.enabled_methods');

        if (is_array($enabled) && $enabled !== []) {
            $methods = array_values(array_filter(
                $methods,
                static fn (PaymentMethod $method): bool => in_array($method->value, $enabled, true),
            ));
        }

        return $methods;
    }

    public function createForOrder(Pesanan $pesanan, User $user, PaymentMethod $method): TransaksiPembayaran
    {
        if ($pesanan->user_id !== $user->id) {
            throw BusinessException::forbidden('Pesanan bukan milik Anda.');
        }

        if ($pesanan->status !== OrderStatus::MenungguBayar) {
            throw new BusinessException('Pesanan tidak dalam status menunggu pembayaran.', 'INVALID_STATUS', 422);
        }

        $existing = TransaksiPembayaran::query()->where('pesanan_id', $pesanan->id)->orderByDesc('id')->first();

        if ($existing !== null && $existing->status === PaymentStatus::Menunggu && ! $existing->kedaluwarsa_pada?->isPast()) {
            return $existing;
        }

        $gateway = $this->gateways->default();

        if (! in_array($method, $this->enabledMethods(), true)) {
            throw new BusinessException('Metode pembayaran tidak tersedia.', 'PAYMENT_METHOD_UNAVAILABLE', 422);
        }

        $attempt = TransaksiPembayaran::query()->where('pesanan_id', $pesanan->id)->count() + 1;
        $idempotencyKey = 'order:'.$pesanan->public_id.':'.$attempt;

        try {
            $created = $gateway->createTransaction($pesanan, $method, $idempotencyKey);
        } catch (BusinessException $exception) {
            if ($exception->errorCode() === 'GATEWAY_UNAVAILABLE') {
                $this->recordIncident($gateway->name(), 'create_transaction_gagal', $exception->getMessage());
            }

            throw $exception;
        } catch (\Throwable $exception) {
            $this->recordIncident($gateway->name(), 'create_transaction_gagal', $exception->getMessage());

            throw new BusinessException(
                'Gateway pembayaran sedang mengalami gangguan. Silakan coba lagi atau gunakan metode lain.',
                'GATEWAY_UNAVAILABLE',
                502,
                meta: [
                    'metode_alternatif' => array_map(
                        static fn (PaymentMethod $item): string => $item->value,
                        $this->enabledMethods(),
                    ),
                ],
            );
        }

        $transaksi = TransaksiPembayaran::create([
            'pesanan_id' => $pesanan->id,
            'vendor' => $created->vendor,
            'referensi_gateway' => $created->reference,
            'idempotency_key' => $idempotencyKey,
            'metode' => $method,
            'nominal' => $pesanan->total,
            'status' => PaymentStatus::Menunggu,
            'kedaluwarsa_pada' => $created->expiresAt,
            'biaya_mdr' => (int) ($created->raw['mdr'] ?? 0),
            'payment_url' => $created->paymentUrl,
            'raw_response' => $created->raw,
        ]);

        $this->audit->log('pembayaran.buat', 'transaksi_pembayaran', $transaksi->id, null, [
            'referensi' => $transaksi->referensi_gateway,
            'nominal' => $transaksi->nominal,
        ], $user);

        return $transaksi;
    }

    /**
     * @param  array<string, string>  $headers
     */
    public function handleWebhook(string $vendor, array $headers, string $rawBody, ?string $ip): GatewayCallbackLog
    {
        $gateway = $this->gateways->for($vendor);
        $event = $gateway->parseWebhook($headers, $rawBody);

        $log = GatewayCallbackLog::create([
            'vendor' => $vendor,
            'referensi_gateway' => $event->reference,
            'tanda_tangan_valid' => $event->signatureValid,
            'payload_mentah' => $event->raw,
            'ip' => $ip,
            'diterima_pada' => now(),
        ]);

        if (! $event->signatureValid) {
            $log->forceFill(['hasil' => 'tanda_tangan_tidak_valid', 'diproses_pada' => now()])->save();

            throw new BusinessException('Tanda tangan webhook tidak valid.', 'WEBHOOK_INVALID_SIGNATURE', 401);
        }

        if ($event->reference === null || $event->status === null) {
            $log->forceFill(['hasil' => 'payload_tidak_lengkap', 'diproses_pada' => now()])->save();

            return $log;
        }

        $transaksi = TransaksiPembayaran::query()
            ->where('referensi_gateway', $event->reference)
            ->where('vendor', $vendor)
            ->first();

        if ($transaksi === null) {
            $log->forceFill(['hasil' => 'transaksi_tidak_ditemukan', 'diproses_pada' => now()])->save();

            return $log;
        }

        $result = $this->applyStatus($transaksi, $event->status, $event->raw, $event->event);

        $log->forceFill(['hasil' => $result, 'diproses_pada' => now()])->save();

        return $log;
    }

    public function pollPending(): int
    {
        $threshold = now()->subMinutes((int) config('kampusjasa.orders.payment_poll_after_minutes', 2));
        $updated = 0;

        $items = TransaksiPembayaran::query()
            ->where('status', PaymentStatus::Menunggu->value)
            ->where('created_at', '<=', $threshold)
            ->orderBy('id')
            ->limit(100)
            ->get();

        foreach ($items as $transaksi) {
            try {
                $status = $this->gateways->for($transaksi->vendor)->getTransaction($transaksi->referensi_gateway);
            } catch (\Throwable $exception) {
                $this->recordIncident($transaksi->vendor, 'polling_gagal', $exception->getMessage());

                continue;
            }

            if ($status->status !== $transaksi->status) {
                $this->applyStatus($transaksi, $status->status, $status->raw, 'polling');
                $updated++;
            }
        }

        return $updated;
    }

    public function markPaidManually(Pesanan $pesanan, User $admin, string $reference, string $note): TransaksiPembayaran
    {
        if (! in_array($pesanan->status, [OrderStatus::MenungguBayar, OrderStatus::Diproses], true)) {
            throw new BusinessException('Pesanan tidak dapat ditandai dibayar pada status ini.', 'INVALID_STATUS', 422);
        }

        $transaksi = TransaksiPembayaran::query()->firstOrCreate(
            ['pesanan_id' => $pesanan->id],
            [
                'vendor' => 'manual',
                'referensi_gateway' => $reference !== '' ? $reference : 'MANUAL-'.strtoupper((string) Str::ulid()),
                'idempotency_key' => 'manual:'.$pesanan->public_id,
                'metode' => PaymentMethod::VirtualAccount,
                'nominal' => $pesanan->total,
                'status' => PaymentStatus::Menunggu,
                'biaya_mdr' => 0,
            ],
        );

        $this->applyStatus($transaksi, PaymentStatus::Berhasil, ['manual' => true], 'mode_darurat');

        $this->audit->log('pembayaran.mode_darurat', 'transaksi_pembayaran', $transaksi->id, null, [
            'referensi' => $transaksi->referensi_gateway,
            'catatan' => $note,
        ], $admin);

        return $transaksi->fresh();
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private function applyStatus(TransaksiPembayaran $transaksi, PaymentStatus $status, array $raw, string $source): string
    {
        return DB::transaction(function () use ($transaksi, $status, $raw, $source): string {
            /** @var TransaksiPembayaran $locked */
            $locked = TransaksiPembayaran::query()->lockForUpdate()->findOrFail($transaksi->id);

            if ($locked->status === $status) {
                return 'duplikat';
            }

            if ($locked->status->isFinal() && $locked->status !== PaymentStatus::Dikembalikan) {
                return 'status_final';
            }

            $locked->status = $status;

            if ($status === PaymentStatus::Berhasil && $locked->dibayar_pada === null) {
                $locked->dibayar_pada = now();
            }

            $locked->raw_response = $raw;
            $locked->save();

            $pesanan = Pesanan::query()->lockForUpdate()->findOrFail($locked->pesanan_id);

            match ($status) {
                PaymentStatus::Berhasil => $this->onPaid($locked, $pesanan),
                PaymentStatus::Kedaluwarsa, PaymentStatus::Gagal => $this->onFailed($pesanan, $status),
                PaymentStatus::Dikembalikan => $this->onChargeback($locked, $pesanan, $raw),
                default => null,
            };

            return 'diproses:'.$source;
        });
    }

    private function onPaid(TransaksiPembayaran $transaksi, Pesanan $pesanan): void
    {
        $this->escrow->hold($transaksi, $pesanan);

        $this->notifications->notify(
            $pesanan->user,
            'pembayaran',
            'Pembayaran Berhasil',
            'Pembayaran pesanan '.$pesanan->kode.' berhasil. Dana ditahan pada escrow sampai pekerjaan selesai.',
            ['pesanan_id' => $pesanan->public_id],
        );

        $this->notifications->notify(
            $pesanan->penyedia,
            'pembayaran',
            'Pesanan Telah Dibayar',
            'Pembeli telah membayar pesanan '.$pesanan->kode.' Silakan mulai mengerjakan sesuai jadwal.',
            ['pesanan_id' => $pesanan->public_id],
        );

        $pesanan->forceFill(['status_bayar' => PaymentStatus::Berhasil])->save();

        if ($pesanan->status === OrderStatus::MenungguBayar) {
            $this->state->transition(
                $pesanan,
                OrderStatus::Diproses,
                null,
                'sistem',
                'Pembayaran berhasil melalui gateway.',
            );
        }
    }

    private function onFailed(Pesanan $pesanan, PaymentStatus $status): void
    {
        $pesanan->forceFill(['status_bayar' => $status])->save();

        if ($pesanan->status === OrderStatus::MenungguBayar) {
            $this->state->transition(
                $pesanan,
                OrderStatus::Dibatalkan,
                null,
                'sistem',
                'Pembayaran '.$status->value.' sehingga pesanan dibatalkan otomatis.',
                [
                    'dibatalkan_pada' => now(),
                    'alasan_batal' => 'Pembayaran tidak berhasil.',
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private function onChargeback(TransaksiPembayaran $transaksi, Pesanan $pesanan, array $raw): void
    {
        $pesanan->forceFill(['status_bayar' => PaymentStatus::Dikembalikan])->save();

        $this->escrow->freeze($pesanan, 'Chargeback dari bank penerbit.');

        $this->ledger->block(
            $pesanan->penyedia_id,
            (int) $transaksi->nominal,
            $transaksi->public_id,
            'Pemblokiran saldo akibat chargeback pesanan '.$pesanan->kode,
        );

        if ($pesanan->status->isActive() && $pesanan->status !== OrderStatus::Sengketa) {
            $this->state->transition(
                $pesanan,
                OrderStatus::Dibekukan,
                null,
                'sistem',
                'Chargeback diterima dari bank penerbit.',
            );
        }

        $this->recordIncident('gateway', 'chargeback', 'Chargeback untuk pesanan '.$pesanan->kode);
        $this->audit->log('pembayaran.chargeback', 'transaksi_pembayaran', $transaksi->id, null, ['raw' => $raw]);
    }

    private function recordIncident(string $vendor, string $type, string $message): void
    {
        GatewayInsiden::create([
            'vendor' => $vendor,
            'tipe' => $type,
            'pesan' => $message,
            'terjadi_pada' => now(),
        ]);
    }
}
