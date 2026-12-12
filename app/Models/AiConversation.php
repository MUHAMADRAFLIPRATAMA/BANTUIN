<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiConversationStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int|null $pesanan_id
 * @property string $kanal
 * @property AiConversationStatus $status
 * @property int|null $prompt_version_id
 * @property Carbon $mulai_pada
 * @property Carbon $terakhir_pada
 */
class AiConversation extends Model
{
    use HasPublicId;

    protected $table = 'ai_conversation';

    protected $fillable = [
        'user_id',
        'pesanan_id',
        'kanal',
        'status',
        'prompt_version_id',
        'mulai_pada',
        'terakhir_pada',
    ];

    protected function casts(): array
    {
        return [
            'status' => AiConversationStatus::class,
            'mulai_pada' => 'datetime',
            'terakhir_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Pesanan, $this>
     */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    /**
     * @return HasMany<AiMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class, 'conversation_id')->orderBy('id');
    }

    /**
     * @return HasOne<AiEscalation, $this>
     */
    public function escalation(): HasOne
    {
        return $this->hasOne(AiEscalation::class, 'conversation_id');
    }
}
