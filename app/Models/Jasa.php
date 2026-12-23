<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SatuanHarga;
use App\Enums\ServiceStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $penyedia_id
 * @property int $kategori_id
 * @property string $judul
 * @property string $deskripsi
 * @property int $harga
 * @property SatuanHarga $satuan
 * @property int $durasi_menit
 * @property ServiceStatus $status
 * @property string|null $alasan_moderasi
 * @property bool $harga_termasuk_biaya
 * @property int $dilihat
 * @property int $jumlah_dipesan
 * @property Carbon $created_at
 */
class Jasa extends Model
{
    use HasPublicId;

    protected $table = 'jasa';

    protected $fillable = [
        'penyedia_id',
        'kategori_id',
        'judul',
        'deskripsi',
        'harga',
        'satuan',
        'durasi_menit',
        'status',
        'harga_termasuk_biaya',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'durasi_menit' => 'integer',
            'satuan' => SatuanHarga::class,
            'status' => ServiceStatus::class,
            'harga_termasuk_biaya' => 'boolean',
            'dilihat' => 'integer',
            'jumlah_dipesan' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function penyedia(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyedia_id');
    }

    /**
     * @return BelongsTo<Kategori, $this>
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    /**
     * @return HasMany<JasaFoto, $this>
     */
    public function foto(): HasMany
    {
        return $this->hasMany(JasaFoto::class, 'jasa_id')->orderBy('urutan');
    }

    /**
     * @return HasMany<JasaOpsi, $this>
     */
    public function opsi(): HasMany
    {
        return $this->hasMany(JasaOpsi::class, 'jasa_id');
    }

    /**
     * @return HasMany<JadwalJasa, $this>
     */
    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalJasa::class, 'jasa_id')->orderBy('hari');
    }

    /**
     * @return HasMany<JasaArea, $this>
     */
    public function area(): HasMany
    {
        return $this->hasMany(JasaArea::class, 'jasa_id');
    }

    /**
     * @return HasMany<Favorit, $this>
     */
    public function favorit(): HasMany
    {
        return $this->hasMany(Favorit::class, 'jasa_id');
    }

    public function isPubliclyVisible(): bool
    {
        $owner = $this->penyedia;
        $profile = $owner?->penyediaProfil;

        return $owner !== null
            && $owner->status === UserStatus::Aktif
            && $owner->dihapus_pada === null
            && $this->status->isPubliclyVisible()
            && $profile !== null
            && $profile->status_verifikasi === VerificationStatus::Terverifikasi
            && ! $profile->mode_libur;
    }

    /**
     * @param  Builder<Jasa>  $query
     * @return Builder<Jasa>
     */
    public function scopeTampilPublik(Builder $query): Builder
    {
        return $query
            ->where('jasa.status', ServiceStatus::Aktif->value)
            ->whereHas('penyedia', function (Builder $provider): void {
                $provider->where('status', UserStatus::Aktif->value)
                    ->whereNull('dihapus_pada')
                    ->whereHas('penyediaProfil', function (Builder $profile): void {
                        $profile->where('status_verifikasi', 'terverifikasi')->where('mode_libur', false);
                    });
            });
    }
}
