<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiUrgency;
use App\Enums\TicketStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $conversation_id
 * @property string $kategori_masalah
 * @property string $ringkasan
 * @property AiUrgency $urgensi
 * @property TicketStatus $status
 * @property int|null $ditangani_oleh
 * @property Carbon|null $ditutup_pada
 */
class AiEscalation extends Model
{
    use HasPublicId;

    protected $table = 'ai_escalation';

    protected $fillable = [
        'conversation_id',
        'kategori_masalah',
        'ringkasan',
        'urgensi',
        'status',
        'ditangani_oleh',
        'ditutup_pada',
    ];

    protected function casts(): array
    {
        return [
            'urgensi' => AiUrgency::class,
            'status' => TicketStatus::class,
            'ditutup_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AiConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'conversation_id');
    }
}
