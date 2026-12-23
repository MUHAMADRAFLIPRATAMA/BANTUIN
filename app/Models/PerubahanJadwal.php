<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $pesanan_id
 * @property int $pengaju_id
 * @property Carbon $jadwal_lama
 * @property Carbon $jadwal_baru
 * @property string $alasan
 * @property string $status
 * @property Carbon|null $disetujui_pembeli_pada
 * @property Carbon|null $disetujui_penyedia_pada
 */
class PerubahanJadwal extends Model
{
    use HasPublicId;

    protected $table = 'perubahan_jadwal';

    protected $fillable = [
        'pesanan_id',
        'pengaju_id',
        'jadwal_lama',
        'jadwal_baru',
        'alasan',
        'status',
        'disetujui_pembeli_pada',
        'disetujui_penyedia_pada',
    ];

    protected function casts(): array
    {
        return [
            'jadwal_lama' => 'datetime',
            'jadwal_baru' => 'datetime',
            'disetujui_pembeli_pada' => 'datetime',
            'disetujui_penyedia_pada' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengaju_id');
    }
}
