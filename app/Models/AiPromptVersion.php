<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $public_id
 * @property string $nama
 * @property int $versi
 * @property string $isi_prompt
 * @property bool $aktif
 */
class AiPromptVersion extends Model
{
    use HasPublicId;

    protected $table = 'ai_prompt_version';

    protected $fillable = ['nama', 'versi', 'isi_prompt', 'aktif', 'dibuat_oleh', 'dibuat_pada'];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'aktif' => 'boolean',
            'dibuat_pada' => 'datetime',
        ];
    }

    public static function aktif(): ?self
    {
        return self::query()->where('aktif', true)->orderByDesc('versi')->first();
    }
}
