<?php

declare(strict_types=1);

use App\Enums\OrderStatus;

it('mengizinkan hanya jalur status yang sah', function (): void {
    expect(OrderStatus::MenungguKonfirmasi->canTransitionTo(OrderStatus::MenungguBayar))->toBeTrue()
        ->and(OrderStatus::MenungguKonfirmasi->canTransitionTo(OrderStatus::Selesai))->toBeFalse()
        ->and(OrderStatus::MenungguBayar->canTransitionTo(OrderStatus::Diproses))->toBeTrue()
        ->and(OrderStatus::Diproses->canTransitionTo(OrderStatus::Dikerjakan))->toBeTrue()
        ->and(OrderStatus::Dikerjakan->canTransitionTo(OrderStatus::Selesai))->toBeTrue()
        ->and(OrderStatus::Selesai->canTransitionTo(OrderStatus::Ditutup))->toBeTrue()
        ->and(OrderStatus::Ditutup->canTransitionTo(OrderStatus::Sengketa))->toBeTrue()
        ->and(OrderStatus::Dibatalkan->allowedTransitions())->toBeEmpty();
});

it('menandai pesanan yang belum dibayar sebagai tunggakan', function (): void {
    expect(OrderStatus::MenungguBayar->isUnpaid())->toBeTrue()
        ->and(OrderStatus::Diproses->isUnpaid())->toBeFalse()
        ->and(OrderStatus::Dibatalkan->isTerminal())->toBeTrue();
});
