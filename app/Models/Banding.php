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
 * @property int $sanksi_id
 * @property int $user_id
 * @property string $alasan
 * @property string $status
 * @property int|null $diputus_oleh
 * @property string|null $keputusan
 * @property string|null $catatan
 * @property Carbon $diajukan_pada
 * @property Carbon|null $diputus_pada
 */
class Banding extends Model
{
    use HasPublicId;

    protected $table = 'banding';

    protected $fillable = [
        'sanksi_id',
        'user_id',
        'alasan',
        'status',
        'diputus_oleh',
        'keputusan',
        'catatan',
        'diajukan_pada',
        'diputus_pada',
    ];

    protected function casts(): array
    {
        return [
            'diajukan_pada' => 'datetime',
            'diputus_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Sanksi, $this>
     */
    public function sanksi(): BelongsTo
    {
        return $this->belongsTo(Sanksi::class, 'sanksi_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
