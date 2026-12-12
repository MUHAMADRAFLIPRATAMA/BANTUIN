<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AppealStatus;
use App\Enums\SanctionLevel;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int|null $pelanggaran_id
 * @property SanctionLevel $tingkat
 * @property Carbon $mulai
 * @property Carbon|null $selesai
 * @property string $alasan
 * @property int|null $dijatuhkan_oleh
 * @property AppealStatus $banding_status
 */
class Sanksi extends Model
{
    use HasPublicId;

    protected $table = 'sanksi';

    protected $fillable = [
        'user_id',
        'pelanggaran_id',
        'tingkat',
        'mulai',
        'selesai',
        'alasan',
        'dijatuhkan_oleh',
        'banding_status',
    ];

    protected function casts(): array
    {
        return [
            'tingkat' => SanctionLevel::class,
            'mulai' => 'datetime',
            'selesai' => 'datetime',
            'banding_status' => AppealStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<Banding, $this>
     */
    public function banding(): HasMany
    {
        return $this->hasMany(Banding::class, 'sanksi_id');
    }

    public function isActive(): bool
    {
        return $this->selesai === null || $this->selesai->isFuture();
    }
}
