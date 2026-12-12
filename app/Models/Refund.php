<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RefundStatus;
use App\Enums\RefundType;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $pesanan_id
 * @property int $transaksi_id
 * @property RefundType $jenis
 * @property int $nominal
 * @property string $alasan
 * @property string|null $referensi_gateway
 * @property RefundStatus $status
 * @property int|null $diputus_oleh
 * @property Carbon|null $diputus_pada
 */
class Refund extends Model
{
    use HasPublicId;

    protected $table = 'refund';

    protected $fillable = [
        'pesanan_id',
        'transaksi_id',
        'jenis',
        'nominal',
        'alasan',
        'referensi_gateway',
        'status',
        'diputus_oleh',
        'diputus_pada',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => RefundType::class,
            'status' => RefundStatus::class,
            'nominal' => 'integer',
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
     * @return BelongsTo<TransaksiPembayaran, $this>
     */
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiPembayaran::class, 'transaksi_id');
    }
}
