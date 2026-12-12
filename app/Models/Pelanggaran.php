<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ViolationLevel;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property string $jenis
 * @property ViolationLevel $tingkat
 * @property string|null $bukti
 * @property string $sumber
 * @property string $status
 * @property int|null $pesan_id
 * @property Carbon $created_at
 */
class Pelanggaran extends Model
{
    use HasPublicId;

    public const UPDATED_AT = null;

    protected $table = 'pelanggaran';

    protected $fillable = [
        'user_id',
        'jenis',
        'tingkat',
        'bukti',
        'sumber',
        'status',
        'pesan_id',
        'ditinjau_oleh',
        'ditinjau_pada',
        'catatan_admin',
    ];

    protected function casts(): array
    {
        return [
            'tingkat' => ViolationLevel::class,
            'created_at' => 'datetime',
            'ditinjau_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
