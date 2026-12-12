<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $penyedia_id
 * @property int $saldo_tersedia
 * @property int $saldo_tertahan
 * @property int $saldo_diblokir
 */
class SaldoPenyedia extends Model
{
    protected $table = 'saldo_penyedia';

    protected $fillable = [
        'penyedia_id',
        'saldo_tersedia',
        'saldo_tertahan',
        'saldo_diblokir',
    ];

    protected function casts(): array
    {
        return [
            'saldo_tersedia' => 'integer',
            'saldo_tertahan' => 'integer',
            'saldo_diblokir' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function penyedia(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyedia_id');
    }

    /**
     * @return HasMany<MutasiSaldo, $this>
     */
    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiSaldo::class, 'penyedia_id', 'penyedia_id')->orderByDesc('id');
    }
}
