<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RequestStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int $kategori_id
 * @property string $judul
 * @property string $deskripsi
 * @property int|null $anggaran
 * @property Carbon $tenggat
 * @property int|null $titik_temu_id
 * @property string|null $lokasi
 * @property RequestStatus $status
 * @property string|null $alasan_tutup
 */
class PermintaanJasa extends Model
{
    use HasPublicId;

    protected $table = 'permintaan_jasa';

    protected $fillable = [
        'user_id',
        'kategori_id',
        'judul',
        'deskripsi',
        'anggaran',
        'tenggat',
        'titik_temu_id',
        'lokasi',
        'status',
        'alasan_tutup',
    ];

    protected function casts(): array
    {
        return [
            'anggaran' => 'integer',
            'tenggat' => 'datetime',
            'status' => RequestStatus::class,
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
     * @return BelongsTo<Kategori, $this>
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    /**
     * @return BelongsTo<TitikTemu, $this>
     */
    public function titikTemu(): BelongsTo
    {
        return $this->belongsTo(TitikTemu::class, 'titik_temu_id');
    }

    /**
     * @return HasMany<Penawaran, $this>
     */
    public function penawaran(): HasMany
    {
        return $this->hasMany(Penawaran::class, 'permintaan_id');
    }

    /**
     * @return HasMany<PermintaanFoto, $this>
     */
    public function foto(): HasMany
    {
        return $this->hasMany(PermintaanFoto::class, 'permintaan_id');
    }
}
