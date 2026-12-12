<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Log perpindahan status pesanan, satu baris per transisi (FR-F06, NFR-25).
 *
 * @property int $id
 * @property int $pesanan_id
 * @property string|null $status_lama
 * @property string $status_baru
 * @property int|null $aktor_id
 * @property string $aktor_peran
 * @property string|null $catatan
 * @property Carbon $created_at
 */
class StatusPesananLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'status_pesanan_log';

    protected $fillable = [
        'pesanan_id',
        'status_lama',
        'status_baru',
        'aktor_id',
        'aktor_peran',
        'catatan',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('status_pesanan_log tidak boleh diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('status_pesanan_log tidak boleh dihapus.');
        });
    }

    /**
     * @return BelongsTo<Pesanan, $this>
     */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function statusBaruEnum(): OrderStatus
    {
        return OrderStatus::from($this->status_baru);
    }
}
