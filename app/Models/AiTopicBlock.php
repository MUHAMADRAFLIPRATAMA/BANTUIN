<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $public_id
 * @property string $topik
 * @property bool $aktif
 * @property string|null $alasan
 */
class AiTopicBlock extends Model
{
    use HasPublicId;

    protected $table = 'ai_topic_block';

    protected $fillable = ['topik', 'aktif', 'alasan', 'diubah_oleh'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }
}
