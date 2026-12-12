<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property string $nama
 * @property string $slug
 * @property string|null $ikon
 * @property int $urutan
 * @property bool $aktif
 */
class Kategori extends Model
{
    use HasPublicId;

    protected $table = 'kategori';

    protected $fillable = [
        'nama',
        'slug',
        'ikon',
        'urutan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Jasa, $this>
     */
    public function jasa(): HasMany
    {
        return $this->hasMany(Jasa::class, 'kategori_id');
    }

    protected static function booted(): void
    {
        static::saving(function (Kategori $kategori): void {
            if (blank($kategori->slug)) {
                $kategori->slug = Str::slug($kategori->nama);
            }
        });
    }
}
