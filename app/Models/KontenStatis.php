<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $public_id
 * @property string $kunci
 * @property string $judul
 * @property string $isi_markdown
 * @property int $versi
 * @property bool $aktif
 */
class KontenStatis extends Model
{
    use HasPublicId;

    protected $table = 'konten_statis';

    protected $fillable = ['kunci', 'judul', 'isi_markdown', 'versi', 'aktif', 'diubah_oleh'];

    protected function casts(): array
    {
        return ['versi' => 'integer', 'aktif' => 'boolean'];
    }
}
