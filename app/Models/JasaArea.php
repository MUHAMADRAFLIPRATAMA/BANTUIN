<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $jasa_id
 * @property int $zona_id
 * @property int|null $titik_temu_id
 */
class JasaArea extends Model
{
    protected $table = 'jasa_area';

    protected $fillable = [
        'jasa_id',
        'zona_id',
        'titik_temu_id',
    ];

    /**
     * @return BelongsTo<Jasa, $this>
     */
    public function jasa(): BelongsTo
    {
        return $this->belongsTo(Jasa::class, 'jasa_id');
    }

    /**
     * @return BelongsTo<ZonaLayanan, $this>
     */
    public function zona(): BelongsTo
    {
        return $this->belongsTo(ZonaLayanan::class, 'zona_id');
    }

    /**
     * @return BelongsTo<TitikTemu, $this>
     */
    public function titikTemu(): BelongsTo
    {
        return $this->belongsTo(TitikTemu::class, 'titik_temu_id');
    }
}
