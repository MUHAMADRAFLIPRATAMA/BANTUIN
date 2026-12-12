<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $jasa_id
 * @property string $nama
 * @property int $harga_tambahan
 */
class JasaOpsi extends Model
{
    protected $table = 'jasa_opsi';

    protected $fillable = [
        'jasa_id',
        'nama',
        'harga_tambahan',
    ];

    protected function casts(): array
    {
        return [
            'harga_tambahan' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Jasa, $this>
     */
    public function jasa(): BelongsTo
    {
        return $this->belongsTo(Jasa::class, 'jasa_id');
    }
}
