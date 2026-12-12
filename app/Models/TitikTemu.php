<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $public_id
 * @property int $zona_id
 * @property string $nama
 * @property string|null $alamat
 * @property float $lat
 * @property float $lng
 * @property bool $aktif
 */
class TitikTemu extends Model
{
    use HasPublicId;

    protected $table = 'titik_temu';

    protected $fillable = [
        'zona_id',
        'nama',
        'alamat',
        'lat',
        'lng',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ZonaLayanan, $this>
     */
    public function zona(): BelongsTo
    {
        return $this->belongsTo(ZonaLayanan::class, 'zona_id');
    }
}
