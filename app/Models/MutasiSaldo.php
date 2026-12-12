<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MutasiTipe;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property int $id
 * @property int $penyedia_id
 * @property MutasiTipe $tipe
 * @property int $nominal
 * @property string|null $referensi_id
 * @property string|null $keterangan
 * @property Carbon $created_at
 */
class MutasiSaldo extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'mutasi_saldo';

    protected $fillable = [
        'penyedia_id',
        'tipe',
        'nominal',
        'referensi_id',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tipe' => MutasiTipe::class,
            'nominal' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('mutasi_saldo tidak boleh diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('mutasi_saldo tidak boleh dihapus.');
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function penyedia(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyedia_id');
    }
}
