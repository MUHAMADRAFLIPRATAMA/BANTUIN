<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VerificationStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property string $foto_ktm
 * @property string $foto_selfie
 * @property VerificationStatus $status
 * @property string|null $catatan_admin
 * @property int|null $diperiksa_oleh
 * @property Carbon|null $diperiksa_pada
 * @property Carbon $created_at
 */
class Verifikasi extends Model
{
    use HasPublicId;

    protected $table = 'verifikasi';

    protected $fillable = [
        'user_id',
        'foto_ktm',
        'foto_selfie',
        'status',
        'catatan_admin',
        'diperiksa_oleh',
        'diperiksa_pada',
    ];

    protected $hidden = [
        'foto_ktm',
        'foto_selfie',
    ];

    protected function casts(): array
    {
        return [
            'foto_ktm' => 'encrypted',
            'foto_selfie' => 'encrypted',
            'status' => VerificationStatus::class,
            'diperiksa_pada' => 'datetime',
            'created_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh');
    }
}
