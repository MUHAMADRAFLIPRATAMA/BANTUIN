<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $jasa_id
 * @property int $hari
 * @property string $jam_mulai
 * @property string $jam_selesai
 * @property int $kuota
 */
class JadwalJasa extends Model
{
    protected $table = 'jadwal_jasa';

    protected $fillable = [
        'jasa_id',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'kuota',
    ];

    protected function casts(): array
    {
        return [
            'hari' => 'integer',
            'kuota' => 'integer',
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
