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
 * @property int $penulis_id
 * @property int $rating
 * @property string|null $komentar
 * @property string|null $foto_path
 * @property array<int, string>|null $tags
 * @property string|null $balasan
 * @property Carbon|null $dibalas_pada
 * @property bool $disembunyikan
 * @property string|null $alasan_sembunyi
 * @property Carbon $created_at
 */
class Ulasan extends Model
{
    use HasPublicId;

    protected $table = 'ulasan';

    protected $fillable = [
        'pesanan_id',
        'penulis_id',
        'rating',
        'komentar',
        'foto_path',
        'tags',
        'balasan',
        'dibalas_pada',
        'disembunyikan',
        'alasan_sembunyi',
    ];

    protected $hidden = ['foto_path'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'tags' => 'array',
            'dibalas_pada' => 'datetime',
            'disembunyikan' => 'boolean',
            'created_at' => 'datetime',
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
    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penulis_id');
    }
}
