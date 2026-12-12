<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $public_id
 * @property int $penyedia_id
 * @property int|null $jasa_id
 * @property string $judul
 * @property string|null $deskripsi
 * @property string $foto
 * @property int $urutan
 */
class Portofolio extends Model
{
    use HasPublicId;

    protected $table = 'portofolio';

    protected $fillable = [
        'penyedia_id',
        'jasa_id',
        'judul',
        'deskripsi',
        'foto',
        'urutan',
    ];

    protected $hidden = [
        'foto',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function penyedia(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyedia_id');
    }
}
