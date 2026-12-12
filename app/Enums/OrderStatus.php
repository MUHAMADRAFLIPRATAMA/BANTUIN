<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case MenungguKonfirmasi = 'MENUNGGU_KONFIRMASI';
    case MenungguBayar = 'MENUNGGU_BAYAR';
    case Diproses = 'DIPROSES';
    case Dikerjakan = 'DIKERJAKAN';
    case Selesai = 'SELESAI';
    case Ditutup = 'DITUTUP';
    case Dibatalkan = 'DIBATALKAN';
    case Sengketa = 'SENGKETA';
    case Dibekukan = 'DIBEKUKAN';

    public function label(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi => 'Menunggu Konfirmasi Penyedia',
            self::MenungguBayar => 'Menunggu Pembayaran',
            self::Diproses => 'Diproses',
            self::Dikerjakan => 'Dikerjakan',
            self::Selesai => 'Selesai',
            self::Ditutup => 'Ditutup',
            self::Dibatalkan => 'Dibatalkan',
            self::Sengketa => 'Sengketa',
            self::Dibekukan => 'Dibekukan',
        };
    }

    /**
     * Jalur perpindahan status yang sah (FR-F06, SRS Bab 8).
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::MenungguKonfirmasi => [self::MenungguBayar, self::Dibatalkan],
            self::MenungguBayar => [self::Diproses, self::Dibatalkan],
            self::Diproses => [self::Dikerjakan, self::Dibatalkan, self::Sengketa, self::Dibekukan],
            self::Dikerjakan => [self::Selesai, self::Dibatalkan, self::Sengketa, self::Dibekukan],
            self::Selesai => [self::Ditutup, self::Sengketa],
            self::Ditutup => [self::Sengketa],
            self::Sengketa => [self::Ditutup, self::Diproses, self::Dibatalkan],
            self::Dibekukan => [self::Diproses, self::Dibatalkan, self::Ditutup],
            self::Dibatalkan => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return $this === self::Dibatalkan;
    }

    public function isActive(): bool
    {
        return in_array($this, [
            self::MenungguKonfirmasi,
            self::MenungguBayar,
            self::Diproses,
            self::Dikerjakan,
            self::Selesai,
            self::Sengketa,
            self::Dibekukan,
        ], true);
    }

    /** Pesanan dianggap tertunggak bila sudah diterima penyedia namun belum dibayar (FR-F14). */
    public function isUnpaid(): bool
    {
        return $this === self::MenungguBayar;
    }
}
