<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $jasa_id
 * @property string $path
 * @property int $urutan
 */
class JasaFoto extends Model
{
    protected $table = 'jasa_foto';

    protected $fillable = [
        'jasa_id',
        'path',
        'urutan',
    ];

    protected $hidden = [
        'path',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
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
