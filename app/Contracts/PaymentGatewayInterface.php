<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\PaymentMethod;
use App\Models\Pesanan;
use App\Services\Payment\Dto\CreatedTransaction;
use App\Services\Payment\Dto\DisbursementResult;
use App\Services\Payment\Dto\GatewayTransactionStatus;
use App\Services\Payment\Dto\RefundResult;
use App\Services\Payment\Dto\SettlementEntry;
use App\Services\Payment\Dto\WebhookEvent;
use Carbon\CarbonInterface;

/**
 * Kontrak vendor-agnostic untuk payment gateway (NFR-22, Bab 11.4).
 * Logika bisnis hanya bergantung pada antarmuka ini.
 */
interface PaymentGatewayInterface
{
    public function name(): string;

    /**
     * @return array<int, PaymentMethod>
     */
    public function availableMethods(): array;

    public function createTransaction(Pesanan $pesanan, PaymentMethod $method, string $idempotencyKey): CreatedTransaction;

    public function getTransaction(string $reference): GatewayTransactionStatus;

    public function refund(string $reference, int $amount, string $reason): RefundResult;

    /**
     * @param  array{bank: string, nomor: string, nama_pemilik: string}  $account
     */
    public function disburse(string $reference, int $amount, array $account): DisbursementResult;

    /**
     * @return array<int, SettlementEntry>
     */
    public function settlementReport(CarbonInterface $date): array;

    /**
     * @param  array<string, string>  $headers
     */
    public function parseWebhook(array $headers, string $rawBody): WebhookEvent;

    public function health(): bool;
}
