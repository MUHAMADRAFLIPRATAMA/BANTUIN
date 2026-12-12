<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $pesanan_id
 * @property string $vendor
 * @property string $referensi_gateway
 * @property string $idempotency_key
 * @property PaymentMethod $metode
 * @property int $nominal
 * @property PaymentStatus $status
 * @property Carbon|null $kedaluwarsa_pada
 * @property Carbon|null $dibayar_pada
 * @property int $biaya_mdr
 * @property string|null $payment_url
 * @property array<string, mixed>|null $raw_response
 */
class TransaksiPembayaran extends Model
{
    use HasPublicId;

    protected $table = 'transaksi_pembayaran';

    protected $fillable = [
        'pesanan_id',
        'vendor',
        'referensi_gateway',
        'idempotency_key',
        'metode',
        'nominal',
        'status',
        'kedaluwarsa_pada',
        'dibayar_pada',
        'biaya_mdr',
        'payment_url',
        'raw_response',
    ];

    protected function casts(): array
    {
        return [
            'metode' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'nominal' => 'integer',
            'biaya_mdr' => 'integer',
            'kedaluwarsa_pada' => 'datetime',
            'dibayar_pada' => 'datetime',
            'raw_response' => 'array',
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
     * @return HasOne<Escrow, $this>
     */
    public function escrow(): HasOne
    {
        return $this->hasOne(Escrow::class, 'transaksi_id');
    }
}
