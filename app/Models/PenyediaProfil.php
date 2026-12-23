<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VerificationStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property string $nama_tampilan
 * @property string|null $bio
 * @property string|null $foto
 * @property float $rating_rata
 * @property int $jumlah_selesai
 * @property int $skor_keandalan
 * @property bool $mode_libur
 * @property VerificationStatus $status_verifikasi
 */
class PenyediaProfil extends Model
{
    use HasPublicId;

    protected $table = 'penyedia_profil';

    protected $fillable = [
        'user_id',
        'nama_tampilan',
        'bio',
        'foto',
    ];

    protected function casts(): array
    {
        return [
            'rating_rata' => 'float',
            'jumlah_selesai' => 'integer',
            'skor_keandalan' => 'integer',
            'mode_libur' => 'boolean',
            'status_verifikasi' => VerificationStatus::class,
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
