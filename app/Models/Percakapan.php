<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ConversationStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $pesanan_id
 * @property ConversationStatus $status
 * @property Carbon|null $ditutup_pada
 */
class Percakapan extends Model
{
    use HasPublicId;

    protected $table = 'percakapan';

    protected $fillable = ['pesanan_id', 'status', 'ditutup_pada'];

    protected function casts(): array
    {
        return [
            'status' => ConversationStatus::class,
            'ditutup_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Pesanan, $this>
     */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    /**
     * @return HasMany<Pesan, $this>
     */
    public function pesan(): HasMany
    {
        return $this->hasMany(Pesan::class, 'percakapan_id')->orderBy('id');
    }
}
