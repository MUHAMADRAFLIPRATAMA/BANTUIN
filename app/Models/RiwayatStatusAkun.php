<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Riwayat perubahan status akun (FR-B07). Bersifat tetap.
 *
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property string $status_lama
 * @property string $status_baru
 * @property string|null $alasan
 * @property int|null $admin_id
 * @property Carbon|null $sampai_pada
 * @property Carbon $created_at
 */
class RiwayatStatusAkun extends Model
{
    use HasPublicId;

    public const UPDATED_AT = null;

    protected $table = 'riwayat_status_akun';

    protected $fillable = [
        'user_id',
        'status_lama',
        'status_baru',
        'alasan',
        'admin_id',
        'sampai_pada',
    ];

    protected function casts(): array
    {
        return [
            'sampai_pada' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Riwayat status akun tidak boleh diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('Riwayat status akun tidak boleh dihapus.');
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
