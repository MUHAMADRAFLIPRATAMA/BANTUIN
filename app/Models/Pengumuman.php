<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $public_id
 * @property string $judul
 * @property string $isi
 * @property string $segmen
 * @property bool $aktif
 * @property int|null $dibuat_oleh
 */
class Pengumuman extends Model
{
    use HasPublicId;

    protected $table = 'pengumuman';

    protected $fillable = ['judul', 'isi', 'segmen', 'aktif', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }
}
