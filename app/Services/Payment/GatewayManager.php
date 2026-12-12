<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Exceptions\BusinessException;
use App\Services\Payment\Adapters\MockGatewayAdapter;
use App\Services\Payment\Adapters\SandboxGatewayAdapter;

/**
 * Memilih adapter gateway dari konfigurasi tanpa mengubah logika bisnis.
 */
final class GatewayManager
{
    public function for(?string $vendor = null): PaymentGatewayInterface
    {
        $vendor = $vendor ?: (string) config('kampusjasa.payments.default_gateway', 'sandbox');

        return match ($vendor) {
            'sandbox' => app(SandboxGatewayAdapter::class),
            'mock' => app(MockGatewayAdapter::class),
            default => throw new BusinessException(
                'Vendor payment gateway tidak dikenal.',
                'GATEWAY_UNKNOWN',
                500,
            ),
        };
    }

    public function default(): PaymentGatewayInterface
    {
        return $this->for();
    }
}
