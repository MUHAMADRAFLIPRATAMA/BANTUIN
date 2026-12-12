<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiFeedbackValue;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $public_id
 * @property int $message_id
 * @property int $penilai_id
 * @property AiFeedbackValue $nilai
 * @property string|null $komentar
 */
class AiFeedback extends Model
{
    use HasPublicId;

    protected $table = 'ai_feedback';

    protected $fillable = ['message_id', 'penilai_id', 'nilai', 'komentar'];

    protected function casts(): array
    {
        return ['nilai' => AiFeedbackValue::class];
    }

    /**
     * @return BelongsTo<AiMessage, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(AiMessage::class, 'message_id');
    }
}
