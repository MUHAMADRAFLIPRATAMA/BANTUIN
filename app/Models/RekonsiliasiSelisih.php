<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $rekonsiliasi_id
 * @property string|null $referensi_gateway
 * @property int $nominal_gateway
 * @property int $nominal_internal
 * @property string $jenis
 * @property string|null $catatan
 */
class RekonsiliasiSelisih extends Model
{
    protected $table = 'rekonsiliasi_selisih';

    protected $fillable = [
        'rekonsiliasi_id',
        'referensi_gateway',
        'nominal_gateway',
        'nominal_internal',
        'jenis',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'nominal_gateway' => 'integer',
            'nominal_internal' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Rekonsiliasi, $this>
     */
    public function rekonsiliasi(): BelongsTo
    {
        return $this->belongsTo(Rekonsiliasi::class, 'rekonsiliasi_id');
    }
}
