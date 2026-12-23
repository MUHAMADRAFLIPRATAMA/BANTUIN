<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property string $nomor_versi
 * @property Carbon $berlaku_dari
 * @property string|null $ringkasan_perubahan
 * @property string $isi_markdown
 * @property int|null $diterbitkan_oleh
 */
class TermsVersion extends Model
{
    use HasPublicId;

    protected $table = 'terms_version';

    protected $fillable = [
        'nomor_versi',
        'berlaku_dari',
        'ringkasan_perubahan',
        'isi_markdown',
        'diterbitkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'berlaku_dari' => 'datetime',
        ];
    }

    /**
     * @return HasMany<TermsAcceptance, $this>
     */
    public function acceptances(): HasMany
    {
        return $this->hasMany(TermsAcceptance::class, 'terms_version_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function penerbit(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterbitkan_oleh');
    }

    /**
     * @param  Builder<TermsVersion>  $query
     * @return Builder<TermsVersion>
     */
    public function scopeBerlaku(Builder $query): Builder
    {
        return $query->where('berlaku_dari', '<=', now())
            ->orderByDesc('berlaku_dari')
            ->orderByDesc('id');
    }

    public static function terbaru(): ?self
    {
        return self::query()->berlaku()->first();
    }
}
