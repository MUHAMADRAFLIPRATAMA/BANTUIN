<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $sengketa_id
 * @property int $pengunggah_id
 * @property string $path
 * @property string|null $keterangan
 * @property Carbon $created_at
 */
class SengketaBukti extends Model
{
    use HasPublicId;

    public const UPDATED_AT = null;

    protected $table = 'sengketa_bukti';

    protected $fillable = ['sengketa_id', 'pengunggah_id', 'path', 'keterangan'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Sengketa, $this>
     */
    public function sengketa(): BelongsTo
    {
        return $this->belongsTo(Sengketa::class, 'sengketa_id');
    }
}
