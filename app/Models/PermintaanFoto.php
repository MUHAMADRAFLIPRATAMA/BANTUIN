<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $permintaan_id
 * @property string $path
 */
class PermintaanFoto extends Model
{
    protected $table = 'permintaan_foto';

    protected $fillable = ['permintaan_id', 'path'];

    protected $hidden = ['path'];

    /**
     * @return BelongsTo<PermintaanJasa, $this>
     */
    public function permintaan(): BelongsTo
    {
        return $this->belongsTo(PermintaanJasa::class, 'permintaan_id');
    }
}
