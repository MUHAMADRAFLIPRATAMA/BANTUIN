<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $pesanan_id
 * @property int|null $jasa_opsi_id
 * @property string $nama
 * @property int $harga
 */
class PesananOpsi extends Model
{
    protected $table = 'pesanan_opsi';

    protected $fillable = ['pesanan_id', 'jasa_opsi_id', 'nama', 'harga'];

    protected function casts(): array
    {
        return ['harga' => 'integer'];
    }

    /**
     * @return BelongsTo<Pesanan, $this>
     */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }
}
