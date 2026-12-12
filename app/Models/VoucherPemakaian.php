<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $voucher_id
 * @property int $user_id
 * @property int $pesanan_id
 * @property int $nominal_diskon
 */
class VoucherPemakaian extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'voucher_pemakaian';

    protected $fillable = ['voucher_id', 'user_id', 'pesanan_id', 'nominal_diskon'];

    protected function casts(): array
    {
        return ['nominal_diskon' => 'integer'];
    }

    /**
     * @return BelongsTo<Voucher, $this>
     */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'voucher_id');
    }
}
