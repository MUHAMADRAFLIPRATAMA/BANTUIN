<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VoucherTipe;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property string $kode
 * @property VoucherTipe $tipe
 * @property int $nilai
 * @property int $min_transaksi
 * @property int|null $kuota
 * @property int $terpakai
 * @property Carbon $berlaku_dari
 * @property Carbon $berlaku_sampai
 * @property bool $aktif
 */
class Voucher extends Model
{
    use HasPublicId;

    protected $table = 'voucher';

    protected $fillable = [
        'kode',
        'tipe',
        'nilai',
        'min_transaksi',
        'kuota',
        'terpakai',
        'berlaku_dari',
        'berlaku_sampai',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'tipe' => VoucherTipe::class,
            'nilai' => 'integer',
            'min_transaksi' => 'integer',
            'kuota' => 'integer',
            'terpakai' => 'integer',
            'berlaku_dari' => 'datetime',
            'berlaku_sampai' => 'datetime',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<VoucherPemakaian, $this>
     */
    public function pemakaian(): HasMany
    {
        return $this->hasMany(VoucherPemakaian::class, 'voucher_id');
    }
}
