<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MdrBearer;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property string $kode
 * @property int $user_id
 * @property int $penyedia_id
 * @property int|null $jasa_id
 * @property int|null $penawaran_id
 * @property int|null $kategori_id
 * @property int $titik_temu_id
 * @property Carbon $jadwal_mulai
 * @property string|null $alamat
 * @property string|null $catatan
 * @property int $harga_jasa
 * @property int $biaya_tambahan
 * @property int $biaya_layanan
 * @property int $diskon
 * @property int $total
 * @property OrderStatus $status
 * @property PaymentStatus $status_bayar
 * @property float $komisi_persen
 * @property MdrBearer $mdr_bearer
 * @property int|null $terms_version_id
 * @property Carbon|null $kadaluarsa_konfirmasi_pada
 * @property Carbon|null $kadaluarsa_bayar_pada
 * @property Carbon|null $diterima_pada
 * @property Carbon|null $dikerjakan_pada
 * @property Carbon|null $selesai_pada
 * @property Carbon|null $ditutup_pada
 * @property Carbon|null $dibatalkan_pada
 * @property int $refund_diminta
 * @property int $kompensasi_penyedia
 * @property string|null $alasan_batal
 * @property int|null $dibatalkan_oleh
 */
class Pesanan extends Model
{
    use HasPublicId;

    protected $table = 'pesanan';

    protected $fillable = [
        'kode',
        'user_id',
        'penyedia_id',
        'jasa_id',
        'penawaran_id',
        'kategori_id',
        'titik_temu_id',
        'jadwal_mulai',
        'alamat',
        'catatan',
        'harga_jasa',
        'biaya_tambahan',
        'biaya_layanan',
        'diskon',
        'total',
        'status',
        'status_bayar',
        'komisi_persen',
        'mdr_bearer',
        'terms_version_id',
        'kadaluarsa_konfirmasi_pada',
        'kadaluarsa_bayar_pada',
        'diterima_pada',
        'dikerjakan_pada',
        'selesai_pada',
        'ditutup_pada',
        'dibatalkan_pada',
        'dibatalkan_oleh',
        'alasan_batal',
        'refund_diminta',
        'kompensasi_penyedia',
        'reminder_h1_pada',
        'reminder_h2_pada',
        'ditandai_mencurigakan',
        'alasan_mencurigakan',
    ];

    protected function casts(): array
    {
        return [
            'jadwal_mulai' => 'datetime',
            'harga_jasa' => 'integer',
            'biaya_tambahan' => 'integer',
            'biaya_layanan' => 'integer',
            'diskon' => 'integer',
            'total' => 'integer',
            'status' => OrderStatus::class,
            'status_bayar' => PaymentStatus::class,
            'komisi_persen' => 'float',
            'mdr_bearer' => MdrBearer::class,
            'kadaluarsa_konfirmasi_pada' => 'datetime',
            'kadaluarsa_bayar_pada' => 'datetime',
            'diterima_pada' => 'datetime',
            'dikerjakan_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'ditutup_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
            'refund_diminta' => 'integer',
            'kompensasi_penyedia' => 'integer',
            'ditandai_mencurigakan' => 'boolean',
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
    public function penyedia(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyedia_id');
    }

    /**
     * @return BelongsTo<Jasa, $this>
     */
    public function jasa(): BelongsTo
    {
        return $this->belongsTo(Jasa::class, 'jasa_id');
    }

    /**
     * @return BelongsTo<Penawaran, $this>
     */
    public function penawaran(): BelongsTo
    {
        return $this->belongsTo(Penawaran::class, 'penawaran_id');
    }

    /**
     * @return BelongsTo<TitikTemu, $this>
     */
    public function titikTemu(): BelongsTo
    {
        return $this->belongsTo(TitikTemu::class, 'titik_temu_id');
    }

    /**
     * @return HasMany<StatusPesananLog, $this>
     */
    public function log(): HasMany
    {
        return $this->hasMany(StatusPesananLog::class, 'pesanan_id')->orderBy('id');
    }

    /**
     * @return HasMany<PesananOpsi, $this>
     */
    public function opsi(): HasMany
    {
        return $this->hasMany(PesananOpsi::class, 'pesanan_id');
    }

    /**
     * @return HasMany<PesananFoto, $this>
     */
    public function foto(): HasMany
    {
        return $this->hasMany(PesananFoto::class, 'pesanan_id');
    }

    /**
     * @return HasOne<TransaksiPembayaran, $this>
     */
    public function transaksi(): HasOne
    {
        return $this->hasOne(TransaksiPembayaran::class, 'pesanan_id');
    }

    /**
     * @return HasOne<Escrow, $this>
     */
    public function escrow(): HasOne
    {
        return $this->hasOne(Escrow::class, 'pesanan_id');
    }

    /**
     * @return HasMany<Refund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'pesanan_id');
    }

    /**
     * @return HasOne<Percakapan, $this>
     */
    public function percakapan(): HasOne
    {
        return $this->hasOne(Percakapan::class, 'pesanan_id');
    }

    /**
     * @return HasOne<Ulasan, $this>
     */
    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class, 'pesanan_id');
    }

    /**
     * @return HasMany<PerubahanJadwal, $this>
     */
    public function perubahanJadwals(): HasMany
    {
        return $this->hasMany(PerubahanJadwal::class, 'pesanan_id')->orderByDesc('id');
    }

    /**
     * @return HasOne<Sengketa, $this>
     */
    public function sengketa(): HasOne
    {
        return $this->hasOne(Sengketa::class, 'pesanan_id');
    }

    public function isParticipant(int $userId): bool
    {
        return $this->user_id === $userId || $this->penyedia_id === $userId;
    }
}
