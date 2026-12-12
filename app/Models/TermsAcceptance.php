<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TermsContext;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Log persetujuan S&K yang bersifat tetap (FR-M04, NFR-26).
 *
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int $terms_version_id
 * @property TermsContext $konteks
 * @property Carbon $diterima_pada
 * @property string|null $ip
 * @property string|null $user_agent
 */
class TermsAcceptance extends Model
{
    use HasPublicId;

    public const UPDATED_AT = null;

    protected $table = 'terms_acceptance';

    protected $fillable = [
        'user_id',
        'terms_version_id',
        'konteks',
        'diterima_pada',
        'ip',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'konteks' => TermsContext::class,
            'diterima_pada' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Log persetujuan S&K bersifat tetap dan tidak boleh diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('Log persetujuan S&K bersifat tetap dan tidak boleh dihapus.');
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
     * @return BelongsTo<TermsVersion, $this>
     */
    public function versi(): BelongsTo
    {
        return $this->belongsTo(TermsVersion::class, 'terms_version_id');
    }
}
