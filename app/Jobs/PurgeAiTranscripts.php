<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\AiConversation;
use App\Services\AuditLogger;
use App\Support\Settings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Retensi transkrip AI 90 hari (FR-N16, NFR-14, NFR-32).
 */
class PurgeAiTranscripts implements ShouldQueue
{
    use Queueable;

    public function handle(AuditLogger $audit): void
    {
        $days = (int) Settings::get('retention.ai_transcript_days', 90);
        $cutoff = now()->subDays($days);

        $deleted = AiConversation::query()
            ->where('terakhir_pada', '<', $cutoff)
            ->delete();

        if ($deleted > 0) {
            $audit->log('retensi.transkrip_ai', 'ai_conversation', null, null, [
                'dihapus' => $deleted,
                'cutoff' => $cutoff->toIso8601String(),
            ]);
        }
    }
}
