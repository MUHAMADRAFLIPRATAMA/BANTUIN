<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $public_id
 * @property string $kategori
 * @property string $kata_kunci
 * @property bool $aktif
 */
class LayananTerlarang extends Model
{
    use HasPublicId;

    protected $table = 'layanan_terlarang';

    protected $fillable = [
        'kategori',
        'kata_kunci',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function keywords(): array
    {
        return array_values(array_filter(array_map(
            'trim',
            explode(',', (string) $this->kata_kunci),
        )));
    }
}
