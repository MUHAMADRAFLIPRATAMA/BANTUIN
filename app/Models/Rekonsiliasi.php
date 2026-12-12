<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReconciliationStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property Carbon $tanggal
 * @property string $vendor
 * @property int $total_gateway
 * @property int $total_internal
 * @property int $selisih
 * @property ReconciliationStatus $status
 * @property int|null $diselesaikan_oleh
 * @property string|null $catatan
 */
class Rekonsiliasi extends Model
{
    use HasPublicId;

    protected $table = 'rekonsiliasi';

    protected $fillable = [
        'tanggal',
        'vendor',
        'total_gateway',
        'total_internal',
        'selisih',
        'status',
        'diselesaikan_oleh',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total_gateway' => 'integer',
            'total_internal' => 'integer',
            'selisih' => 'integer',
            'status' => ReconciliationStatus::class,
        ];
    }

    /**
     * @return HasMany<RekonsiliasiSelisih, $this>
     */
    public function selisihItems(): HasMany
    {
        return $this->hasMany(RekonsiliasiSelisih::class, 'rekonsiliasi_id');
    }
}
