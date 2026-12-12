<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OtpPurpose;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $tujuan
 * @property string $identifier_hash
 * @property OtpPurpose $jenis
 * @property string $kode_hash
 * @property int $percobaan
 * @property int $maks_percobaan
 * @property Carbon $kedaluwarsa_pada
 * @property Carbon|null $dipakai_pada
 * @property string|null $ip
 */
class OtpCode extends Model
{
    protected $table = 'otp_codes';

    protected $fillable = [
        'user_id',
        'tujuan',
        'identifier_hash',
        'jenis',
        'kode_hash',
        'percobaan',
        'maks_percobaan',
        'kedaluwarsa_pada',
        'dipakai_pada',
        'ip',
    ];

    protected $hidden = [
        'kode_hash',
        'identifier_hash',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => OtpPurpose::class,
            'percobaan' => 'integer',
            'maks_percobaan' => 'integer',
            'kedaluwarsa_pada' => 'datetime',
            'dipakai_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isExpired(): bool
    {
        return $this->kedaluwarsa_pada->isPast();
    }

    public function isUsed(): bool
    {
        return $this->dipakai_pada !== null;
    }

    public function isExhausted(): bool
    {
        return $this->percobaan >= $this->maks_percobaan;
    }
}
