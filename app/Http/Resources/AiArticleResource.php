<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AiKnowledgeArticle;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AiKnowledgeArticle
 */
class AiArticleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'judul' => $this->judul,
            'kategori' => $this->kategori,
            'isi_markdown' => $this->isi_markdown,
            'versi' => (int) $this->versi,
            'status' => $this->status->value,
            'ditinjau_pada' => Time::toApi($this->ditinjau_pada),
            'diterbitkan_pada' => Time::toApi($this->diterbitkan_pada),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
