<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StatusCocok;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $penyedia_id
 * @property string $bank
 * @property string $nomor
 * @property string $nomor_hash
 * @property string $nama_pemilik
 * @property StatusCocok $status_cocok
 * @property bool $dikonfirmasi_admin
 * @property Carbon|null $dikonfirmasi_pada
 * @property int|null $diverifikasi_oleh
 * @property string|null $catatan_admin
 * @property bool $aktif
 */
class RekeningPenyedia extends Model
{
    use HasPublicId;

    protected $table = 'rekening_penyedia';

    protected $fillable = [
        'penyedia_id',
        'bank',
        'nomor',
        'nama_pemilik',
        'status_cocok',
        'diverifikasi_oleh',
        'catatan_admin',
        'aktif',
    ];

    protected $hidden = [
        'nomor',
        'nomor_hash',
    ];

    protected function casts(): array
    {
        return [
            'nomor' => 'encrypted',
            'status_cocok' => StatusCocok::class,
            'dikonfirmasi_admin' => 'boolean',
            'dikonfirmasi_pada' => 'datetime',
            'aktif' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (RekeningPenyedia $rekening): void {
            if ($rekening->isDirty('nomor')) {
                $digits = preg_replace('/\D+/', '', (string) $rekening->nomor) ?? '';
                $rekening->setAttribute('nomor_hash', hash('sha256', $digits));
            }
        });
    }

    public function nomorMasked(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->nomor) ?? '';

        return str_repeat('*', max(0, strlen($digits) - 4)).substr($digits, -4);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function penyedia(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyedia_id');
    }
}
