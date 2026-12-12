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
 * @property int $percakapan_id
 * @property int $pengirim_id
 * @property string|null $isi
 * @property string|null $lampiran_path
 * @property Carbon|null $dibaca_pada
 * @property bool $ditandai_pelanggaran
 */
class Pesan extends Model
{
    use HasPublicId;

    protected $table = 'pesan';

    protected $fillable = [
        'percakapan_id',
        'pengirim_id',
        'isi',
        'lampiran_path',
        'dibaca_pada',
        'ditandai_pelanggaran',
    ];

    protected $hidden = ['lampiran_path'];

    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'datetime',
            'ditandai_pelanggaran' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Percakapan, $this>
     */
    public function percakapan(): BelongsTo
    {
        return $this->belongsTo(Percakapan::class, 'percakapan_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengirim_id');
    }
}
