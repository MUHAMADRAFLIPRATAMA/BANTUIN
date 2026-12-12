<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $pesanan_id
 * @property string $path
 */
class PesananFoto extends Model
{
    protected $table = 'pesanan_foto';

    protected $fillable = ['pesanan_id', 'path'];

    protected $hidden = ['path'];

    /**
     * @return BelongsTo<Pesanan, $this>
     */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }
}
