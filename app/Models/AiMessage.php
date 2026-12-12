<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiRole;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $conversation_id
 * @property AiRole $peran
 * @property string $isi
 * @property string|null $intent
 * @property array<int, array<string, mixed>>|null $artikel_rujukan
 * @property float|null $skor_keyakinan
 * @property string|null $guardrail_flag
 * @property int $token_masuk
 * @property int $token_keluar
 * @property int $biaya_idr
 * @property int|null $latency_ms
 * @property bool $ditandai_salah
 * @property Carbon $dibuat_pada
 */
class AiMessage extends Model
{
    use HasPublicId;

    protected $table = 'ai_message';

    protected $fillable = [
        'conversation_id',
        'peran',
        'isi',
        'intent',
        'artikel_rujukan',
        'skor_keyakinan',
        'guardrail_flag',
        'model',
        'token_masuk',
        'token_keluar',
        'biaya_idr',
        'latency_ms',
        'ditandai_salah',
        'dibuat_pada',
    ];

    protected function casts(): array
    {
        return [
            'peran' => AiRole::class,
            'artikel_rujukan' => 'array',
            'skor_keyakinan' => 'float',
            'token_masuk' => 'integer',
            'token_keluar' => 'integer',
            'biaya_idr' => 'integer',
            'latency_ms' => 'integer',
            'ditandai_salah' => 'boolean',
            'dibuat_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AiConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'conversation_id');
    }

    /**
     * @return HasMany<AiFeedback, $this>
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(AiFeedback::class, 'message_id');
    }
}
