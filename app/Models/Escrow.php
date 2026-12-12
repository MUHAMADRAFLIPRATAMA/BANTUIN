<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EscrowStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $pesanan_id
 * @property int $transaksi_id
 * @property int $nominal_ditahan
 * @property int $komisi
 * @property int $nominal_dilepas
 * @property EscrowStatus $status
 * @property Carbon|null $dilepas_pada
 * @property Carbon|null $dibekukan_pada
 */
class Escrow extends Model
{
    use HasPublicId;

    protected $table = 'escrow';

    protected $fillable = [
        'pesanan_id',
        'transaksi_id',
        'nominal_ditahan',
        'komisi',
        'nominal_dilepas',
        'status',
        'dilepas_pada',
        'dibekukan_pada',
    ];

    protected function casts(): array
    {
        return [
            'nominal_ditahan' => 'integer',
            'komisi' => 'integer',
            'nominal_dilepas' => 'integer',
            'status' => EscrowStatus::class,
            'dilepas_pada' => 'datetime',
            'dibekukan_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Pesanan, $this>
     */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function netToProvider(): int
    {
        return max(0, $this->nominal_ditahan - $this->komisi);
    }
}
