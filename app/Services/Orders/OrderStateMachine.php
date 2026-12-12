<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessException;
use App\Models\Pesanan;
use App\Models\StatusPesananLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NotificationService;

/**
 * Satu-satunya jalur perpindahan status pesanan (FR-F06). Setiap transisi
 * menulis satu baris status_pesanan_log dan satu baris audit.
 */
final class OrderStateMachine
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function recordInitial(Pesanan $pesanan, ?User $actor, string $actorRole, ?string $note = null): void
    {
        StatusPesananLog::create([
            'pesanan_id' => $pesanan->id,
            'status_lama' => null,
            'status_baru' => $pesanan->status->value,
            'aktor_id' => $actor?->id,
            'aktor_peran' => $actorRole,
            'catatan' => $note,
        ]);

        $this->audit->log(
            'pesanan.status',
            'pesanan',
            $pesanan->id,
            null,
            ['status' => $pesanan->status->value, 'catatan' => $note],
            $actor,
        );
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public function transition(
        Pesanan $pesanan,
        OrderStatus $target,
        ?User $actor,
        string $actorRole = 'sistem',
        ?string $note = null,
        array $extra = [],
    ): Pesanan {
        $from = $pesanan->status;

        if ($from === $target) {
            return $pesanan;
        }

        if (! $from->canTransitionTo($target)) {
            throw new BusinessException(
                sprintf('Perpindahan status %s ke %s tidak sah.', $from->value, $target->value),
                'INVALID_STATUS_TRANSITION',
                422,
                meta: ['dari' => $from->value, 'ke' => $target->value],
            );
        }

        $pesanan->forceFill(array_merge($extra, ['status' => $target]))->save();

        StatusPesananLog::create([
            'pesanan_id' => $pesanan->id,
            'status_lama' => $from->value,
            'status_baru' => $target->value,
            'aktor_id' => $actor?->id,
            'aktor_peran' => $actorRole,
            'catatan' => $note,
        ]);

        $this->audit->log(
            'pesanan.status',
            'pesanan',
            $pesanan->id,
            ['status' => $from->value],
            ['status' => $target->value, 'catatan' => $note],
            $actor,
        );

        $pesanan->loadMissing(['user', 'penyedia']);

        foreach ([$pesanan->user, $pesanan->penyedia] as $participant) {
            if ($actor !== null && $participant->id === $actor->id) {
                continue;
            }

            $this->notifications->notify(
                $participant,
                'pesanan_status',
                'Status Pesanan Diperbarui',
                'Pesanan '.$pesanan->kode.' kini berstatus '.$target->label().'.',
                ['pesanan_id' => $pesanan->public_id, 'status' => $target->value],
            );
        }

        return $pesanan;
    }
}
