<?php

declare(strict_types=1);

namespace App\Services\Payment\Adapters;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Enums\RefundStatus;
use App\Exceptions\BusinessException;
use App\Models\Pesanan;
use App\Services\Payment\Dto\CreatedTransaction;
use App\Services\Payment\Dto\DisbursementResult;
use App\Services\Payment\Dto\GatewayTransactionStatus;
use App\Services\Payment\Dto\RefundResult;
use App\Services\Payment\Dto\SettlementEntry;
use App\Services\Payment\Dto\WebhookEvent;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Adapter tiruan kedua dengan skema tanda tangan dan payload berbeda.
 * Membuktikan penggantian vendor tidak mengubah tabel pesanan/escrow/saldo
 * (NFR-22).
 */
final class MockGatewayAdapter implements PaymentGatewayInterface
{
    private const INDEX_KEY = 'mock:transactions';

    public function name(): string
    {
        return 'mock';
    }

    public function availableMethods(): array
    {
        return [PaymentMethod::VirtualAccount, PaymentMethod::Qris];
    }

    public function createTransaction(Pesanan $pesanan, PaymentMethod $method, string $idempotencyKey): CreatedTransaction
    {
        $reference = 'MOCK-'.strtoupper((string) Str::ulid());
        $expiresAt = CarbonImmutable::now()->addMinutes((int) config('kampusjasa.orders.payment_window_minutes', 60));

        $state = [
            'trx_id' => $reference,
            'amount' => $pesanan->total,
            'state' => 'pending',
            'method' => $method->value,
            'settled_at' => null,
            'expires_at' => $expiresAt->toIso8601String(),
            'mdr' => (int) round($pesanan->total * ((float) config('kampusjasa.payments.mdr_percent', 0.7) / 100)),
        ];

        Cache::put($this->key($reference), $state, $expiresAt->addDay());
        $this->appendToIndex($reference);

        return new CreatedTransaction(
            vendor: $this->name(),
            reference: $reference,
            paymentUrl: rtrim((string) config('app.url'), '/').'/mock/pay/'.$reference,
            expiresAt: $expiresAt,
            method: $method,
            raw: $state,
        );
    }

    public function getTransaction(string $reference): GatewayTransactionStatus
    {
        $state = Cache::get($this->key($reference));

        if (! is_array($state)) {
            throw new BusinessException('Transaksi gateway tidak ditemukan.', 'GATEWAY_TRANSACTION_NOT_FOUND', 404);
        }

        $status = $this->mapState((string) $state['state']);

        if ($status === PaymentStatus::Menunggu && CarbonImmutable::parse((string) $state['expires_at'])->isPast()) {
            $status = PaymentStatus::Kedaluwarsa;
        }

        return new GatewayTransactionStatus(
            reference: $reference,
            status: $status,
            paidAt: $state['settled_at'] === null ? null : CarbonImmutable::parse((string) $state['settled_at']),
            mdr: (int) ($state['mdr'] ?? 0),
            raw: $state,
        );
    }

    public function refund(string $reference, int $amount, string $reason): RefundResult
    {
        return new RefundResult(
            reference: 'MOCK-RFD-'.strtoupper((string) Str::ulid()),
            status: RefundStatus::Berhasil,
            raw: ['trx_id' => $reference, 'amount' => $amount, 'reason' => $reason],
        );
    }

    public function disburse(string $reference, int $amount, array $account): DisbursementResult
    {
        return new DisbursementResult(
            reference: 'MOCK-DSB-'.strtoupper((string) Str::ulid()),
            status: PayoutStatus::Berhasil,
            raw: ['amount' => $amount, 'account' => $account, 'payout_reference' => $reference],
        );
    }

    public function settlementReport(CarbonInterface $date): array
    {
        $entries = [];
        $localDate = $date->copy()->setTimezone((string) config('kampusjasa.display_timezone', 'Asia/Jakarta'));

        foreach ((array) Cache::get(self::INDEX_KEY, []) as $reference) {
            $state = Cache::get($this->key((string) $reference));

            if (! is_array($state) || ($state['state'] ?? null) !== 'paid' || $state['settled_at'] === null) {
                continue;
            }

            $settledAt = CarbonImmutable::parse((string) $state['settled_at'])
                ->setTimezone((string) config('kampusjasa.display_timezone', 'Asia/Jakarta'));

            if (! $settledAt->isSameDay($localDate)) {
                continue;
            }

            $entries[] = new SettlementEntry(
                reference: (string) $state['trx_id'],
                amount: (int) $state['amount'],
                status: 'settled',
                settledAt: $settledAt,
            );
        }

        return $entries;
    }

    public function parseWebhook(array $headers, string $rawBody): WebhookEvent
    {
        $headers = array_change_key_case($headers, CASE_LOWER);
        $timestamp = (string) ($headers['x-mock-timestamp'] ?? '');
        $signature = (string) ($headers['x-mock-signature'] ?? '');
        $secret = (string) config('kampusjasa.payments.webhook_secret', '');
        $tolerance = (int) config('kampusjasa.payments.webhook_timestamp_tolerance', 300);

        $valid = $timestamp !== ''
            && $signature !== ''
            && $secret !== ''
            && ctype_digit($timestamp)
            && abs(time() - (int) $timestamp) <= $tolerance
            && hash_equals(hash_hmac('sha256', $rawBody.'|'.$timestamp, $secret), $signature);

        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];

        return new WebhookEvent(
            signatureValid: $valid,
            reference: isset($payload['trx_id']) ? (string) $payload['trx_id'] : null,
            status: isset($payload['state']) ? $this->mapState((string) $payload['state']) : null,
            event: (string) ($payload['event'] ?? 'transaction.updated'),
            raw: $payload,
        );
    }

    public function health(): bool
    {
        return true;
    }

    private function mapState(string $state): PaymentStatus
    {
        return match ($state) {
            'paid' => PaymentStatus::Berhasil,
            'failed' => PaymentStatus::Gagal,
            'expired' => PaymentStatus::Kedaluwarsa,
            'refunded' => PaymentStatus::Dikembalikan,
            default => PaymentStatus::Menunggu,
        };
    }

    private function key(string $reference): string
    {
        return 'mock:tx:'.$reference;
    }

    private function appendToIndex(string $reference): void
    {
        $index = (array) Cache::get(self::INDEX_KEY, []);
        $index[] = $reference;

        Cache::put(self::INDEX_KEY, array_values(array_unique($index)), CarbonImmutable::now()->addDays(30));
    }
}
