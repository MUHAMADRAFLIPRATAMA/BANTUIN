<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $public_id
 * @property string $nama
 * @property string $tipe
 * @property float $pusat_lat
 * @property float $pusat_lng
 * @property int $radius_m
 * @property bool $aktif
 */
class ZonaLayanan extends Model
{
    use HasPublicId;

    protected $table = 'zona_layanan';

    protected $fillable = [
        'nama',
        'tipe',
        'pusat_lat',
        'pusat_lng',
        'radius_m',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'pusat_lat' => 'float',
            'pusat_lng' => 'float',
            'radius_m' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<TitikTemu, $this>
     */
    public function titikTemu(): HasMany
    {
        return $this->hasMany(TitikTemu::class, 'zona_id');
    }
}
