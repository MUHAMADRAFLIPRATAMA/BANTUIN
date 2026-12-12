<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $kanal
 * @property string $tipe
 * @property bool $aktif
 */
class PreferensiNotifikasi extends Model
{
    protected $table = 'preferensi_notifikasi';

    protected $fillable = ['user_id', 'kanal', 'tipe', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }
}
