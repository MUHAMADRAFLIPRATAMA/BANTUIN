<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OfferStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $public_id
 * @property int $permintaan_id
 * @property int $penyedia_id
 * @property int $harga
 * @property int $durasi_menit
 * @property string|null $catatan
 * @property OfferStatus $status
 */
class Penawaran extends Model
{
    use HasPublicId;

    protected $table = 'penawaran';

    protected $fillable = [
        'permintaan_id',
        'penyedia_id',
        'harga',
        'durasi_menit',
        'catatan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'durasi_menit' => 'integer',
            'status' => OfferStatus::class,
        ];
    }

    /**
     * @return BelongsTo<PermintaanJasa, $this>
     */
    public function permintaan(): BelongsTo
    {
        return $this->belongsTo(PermintaanJasa::class, 'permintaan_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function penyedia(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyedia_id');
    }
}
