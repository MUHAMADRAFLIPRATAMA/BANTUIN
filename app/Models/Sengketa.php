<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DisputeDecision;
use App\Enums\DisputeStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $pesanan_id
 * @property int $pengaju_id
 * @property string $alasan_kategori
 * @property string $kronologi
 * @property DisputeStatus $status
 * @property DisputeDecision|null $keputusan
 * @property int|null $nominal_refund
 * @property string|null $catatan_keputusan
 * @property int|null $diputus_oleh
 * @property Carbon|null $diputus_pada
 */
class Sengketa extends Model
{
    use HasPublicId;

    protected $table = 'sengketa';

    protected $fillable = [
        'pesanan_id',
        'pengaju_id',
        'alasan_kategori',
        'kronologi',
        'status',
        'keputusan',
        'nominal_refund',
        'catatan_keputusan',
        'diputus_oleh',
        'diputus_pada',
    ];

    protected function casts(): array
    {
        return [
            'status' => DisputeStatus::class,
            'keputusan' => DisputeDecision::class,
            'nominal_refund' => 'integer',
            'diputus_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Pesanan, $this>
     */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengaju_id');
    }

    /**
     * @return HasMany<SengketaBukti, $this>
     */
    public function bukti(): HasMany
    {
        return $this->hasMany(SengketaBukti::class, 'sengketa_id');
    }
}
