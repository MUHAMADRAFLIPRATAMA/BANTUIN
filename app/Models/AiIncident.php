<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $tipe
 * @property string $pesan
 * @property int|null $conversation_id
 * @property Carbon $created_at
 */
class AiIncident extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'ai_incident';

    protected $fillable = ['tipe', 'pesan', 'conversation_id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
