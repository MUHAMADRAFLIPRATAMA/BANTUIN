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
 * Adapter sandbox yang berfungsi penuh secara lokal: transaksi, webhook
 * bertanda tangan HMAC, refund, disbursement, dan laporan settlement.
 */
final class SandboxGatewayAdapter implements PaymentGatewayInterface
{
    private const INDEX_KEY = 'sandbox:transactions';

    public function name(): string
    {
        return 'sandbox';
    }

    public function availableMethods(): array
    {
        return [PaymentMethod::VirtualAccount, PaymentMethod::Qris, PaymentMethod::EWallet];
    }

    public function createTransaction(Pesanan $pesanan, PaymentMethod $method, string $idempotencyKey): CreatedTransaction
    {
        if ((bool) config('kampusjasa.payments.simulate_failure', false)) {
            throw new BusinessException('Gateway sedang mengalami gangguan (simulasi).', 'GATEWAY_UNAVAILABLE', 502);
        }

        $reference = 'SBX-'.strtoupper((string) Str::ulid());
        $expiresAt = CarbonImmutable::now()->addMinutes((int) config('kampusjasa.orders.payment_window_minutes', 60));
        $mdr = (int) round($pesanan->total * ((float) config('kampusjasa.payments.mdr_percent', 0.7) / 100));

        $state = [
            'reference' => $reference,
            'order' => $pesanan->public_id,
            'amount' => $pesanan->total,
            'status' => PaymentStatus::Menunggu->value,
            'method' => $method->value,
            'paid_at' => null,
            'mdr' => $mdr,
            'expires_at' => $expiresAt->toIso8601String(),
        ];

        Cache::put($this->key($reference), $state, $expiresAt->addDay());
        $this->appendToIndex($reference);

        return new CreatedTransaction(
            vendor: $this->name(),
            reference: $reference,
            paymentUrl: rtrim((string) config('app.url'), '/').'/sandbox/pay/'.$reference,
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

        $status = PaymentStatus::from((string) $state['status']);
        $expiresAt = CarbonImmutable::parse((string) $state['expires_at']);

        if ($status === PaymentStatus::Menunggu && $expiresAt->isPast()) {
            $status = PaymentStatus::Kedaluwarsa;
            $state['status'] = $status->value;
            Cache::put($this->key($reference), $state, $expiresAt->addDay());
        }

        return new GatewayTransactionStatus(
            reference: $reference,
            status: $status,
            paidAt: $state['paid_at'] === null ? null : CarbonImmutable::parse((string) $state['paid_at']),
            mdr: (int) ($state['mdr'] ?? 0),
            raw: $state,
        );
    }

    public function refund(string $reference, int $amount, string $reason): RefundResult
    {
        $state = Cache::get($this->key($reference));

        if (! is_array($state)) {
            throw new BusinessException('Transaksi gateway tidak ditemukan.', 'GATEWAY_TRANSACTION_NOT_FOUND', 404);
        }

        $state['status'] = PaymentStatus::Dikembalikan->value;
        $state['refunded_amount'] = $amount;
        $state['refund_reason'] = $reason;
        Cache::put($this->key($reference), $state, CarbonImmutable::now()->addDays(30));

        return new RefundResult(
            reference: 'RFD-'.strtoupper((string) Str::ulid()),
            status: RefundStatus::Berhasil,
            raw: $state,
        );
    }

    public function disburse(string $reference, int $amount, array $account): DisbursementResult
    {
        return new DisbursementResult(
            reference: 'DSB-'.strtoupper((string) Str::ulid()),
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

            if (! is_array($state) || ($state['status'] ?? null) !== PaymentStatus::Berhasil->value || $state['paid_at'] === null) {
                continue;
            }

            $paidAt = CarbonImmutable::parse((string) $state['paid_at'])
                ->setTimezone((string) config('kampusjasa.display_timezone', 'Asia/Jakarta'));

            if (! $paidAt->isSameDay($localDate)) {
                continue;
            }

            $entries[] = new SettlementEntry(
                reference: (string) $state['reference'],
                amount: (int) $state['amount'],
                status: 'settled',
                settledAt: $paidAt,
            );
        }

        return $entries;
    }

    public function parseWebhook(array $headers, string $rawBody): WebhookEvent
    {
        $headers = array_change_key_case($headers, CASE_LOWER);
        $timestamp = (string) ($headers['x-sandbox-timestamp'] ?? '');
        $signature = (string) ($headers['x-sandbox-signature'] ?? '');
        $secret = (string) config('kampusjasa.payments.webhook_secret', '');

        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];

        $tolerance = (int) config('kampusjasa.payments.webhook_timestamp_tolerance', 300);

        $valid = $timestamp !== ''
            && $signature !== ''
            && $secret !== ''
            && ctype_digit($timestamp)
            && abs(time() - (int) $timestamp) <= $tolerance
            && hash_equals(hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret), $signature);

        $reference = isset($payload['reference']) ? (string) $payload['reference'] : null;
        $status = isset($payload['status']) ? PaymentStatus::tryFrom((string) $payload['status']) : null;

        return new WebhookEvent(
            signatureValid: $valid,
            reference: $reference,
            status: $status,
            event: (string) ($payload['event'] ?? 'payment.status'),
            raw: $payload,
        );
    }

    public function health(): bool
    {
        return true;
    }

    /**
     * Simulasi pembayaran berhasil untuk pengembangan lokal.
     */
    public function markPaid(string $reference): void
    {
        $state = Cache::get($this->key($reference));

        if (! is_array($state)) {
            return;
        }

        $state['status'] = PaymentStatus::Berhasil->value;
        $state['paid_at'] = CarbonImmutable::now()->toIso8601String();

        Cache::put($this->key($reference), $state, CarbonImmutable::now()->addDays(30));
    }

    /**
     * @return array{body: string, headers: array<string, string>}
     */
    public function signedWebhookPayload(string $reference, string $status, string $event = 'payment.status'): array
    {
        $timestamp = (string) time();
        $body = json_encode([
            'reference' => $reference,
            'status' => $status,
            'event' => $event,
        ], JSON_THROW_ON_ERROR);

        $secret = (string) config('kampusjasa.payments.webhook_secret', '');

        return [
            'body' => $body,
            'headers' => [
                'X-Sandbox-Timestamp' => $timestamp,
                'X-Sandbox-Signature' => hash_hmac('sha256', $timestamp.'.'.$body, $secret),
            ],
        ];
    }

    private function key(string $reference): string
    {
        return 'sandbox:tx:'.$reference;
    }

    private function appendToIndex(string $reference): void
    {
        $index = (array) Cache::get(self::INDEX_KEY, []);
        $index[] = $reference;

        Cache::put(self::INDEX_KEY, array_values(array_unique($index)), CarbonImmutable::now()->addDays(30));
    }
}
