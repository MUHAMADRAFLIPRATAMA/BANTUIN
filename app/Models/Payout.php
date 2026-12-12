<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PayoutStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $penyedia_id
 * @property int $rekening_id
 * @property int $nominal
 * @property string|null $referensi_gateway
 * @property PayoutStatus $status
 * @property int|null $diproses_oleh
 * @property Carbon|null $diproses_pada
 * @property string|null $catatan
 */
class Payout extends Model
{
    use HasPublicId;

    protected $table = 'payout';

    protected $fillable = [
        'penyedia_id',
        'rekening_id',
        'nominal',
        'referensi_gateway',
        'status',
        'diproses_oleh',
        'diproses_pada',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'status' => PayoutStatus::class,
            'diproses_pada' => 'datetime',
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
     * @return BelongsTo<RekeningPenyedia, $this>
     */
    public function rekening(): BelongsTo
    {
        return $this->belongsTo(RekeningPenyedia::class, 'rekening_id');
    }
}
