<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\ArticleStatus;
use App\Exceptions\BusinessException;
use App\Models\AiArticleVersion;
use App\Models\AiKnowledgeArticle;
use App\Models\AiTopicBlock;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Pengelolaan artikel knowledge base berversi dan topik terblokir
 * (FR-N12, FR-N14, BR-25).
 */
final class AiKnowledgeService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{judul: string, kategori: string, isi_markdown: string}  $data
     */
    public function create(User $admin, array $data): AiKnowledgeArticle
    {
        return DB::transaction(function () use ($admin, $data): AiKnowledgeArticle {
            $article = AiKnowledgeArticle::create([
                'judul' => trim($data['judul']),
                'kategori' => $data['kategori'],
                'isi_markdown' => $data['isi_markdown'],
                'versi' => 1,
                'status' => ArticleStatus::Draf,
                'diubah_oleh' => $admin->id,
            ]);

            AiArticleVersion::create([
                'article_id' => $article->id,
                'versi' => 1,
                'judul' => $article->judul,
                'isi_markdown' => $article->isi_markdown,
                'diubah_oleh' => $admin->id,
            ]);

            $this->audit->log('ai_artikel.buat', 'ai_knowledge_article', $article->id, null, null, $admin);

            return $article;
        });
    }

    /**
     * @param  array{judul?: string, kategori?: string, isi_markdown?: string}  $data
     */
    public function update(AiKnowledgeArticle $article, User $admin, array $data): AiKnowledgeArticle
    {
        return DB::transaction(function () use ($article, $admin, $data): AiKnowledgeArticle {
            $versi = $article->versi + 1;

            $article->fill(array_intersect_key($data, array_flip(['judul', 'kategori', 'isi_markdown'])));
            $article->forceFill([
                'versi' => $versi,
                'status' => ArticleStatus::Draf,
                'ditinjau_oleh' => null,
                'ditinjau_pada' => null,
                'diterbitkan_pada' => null,
                'diubah_oleh' => $admin->id,
            ])->save();

            AiArticleVersion::create([
                'article_id' => $article->id,
                'versi' => $versi,
                'judul' => $article->judul,
                'isi_markdown' => $article->isi_markdown,
                'diubah_oleh' => $admin->id,
            ]);

            $this->audit->log('ai_artikel.ubah', 'ai_knowledge_article', $article->id, null, ['versi' => $versi], $admin);

            return $article;
        });
    }

    public function publish(AiKnowledgeArticle $article, User $admin): AiKnowledgeArticle
    {
        if (trim($article->judul) === '' || trim($article->isi_markdown) === '') {
            throw new BusinessException('Artikel harus memiliki judul dan isi.', 'ARTICLE_INCOMPLETE', 422);
        }

        $article->forceFill([
            'status' => ArticleStatus::Terbit,
            'ditinjau_oleh' => $admin->id,
            'ditinjau_pada' => now(),
            'diterbitkan_pada' => now(),
        ])->save();

        $this->audit->log('ai_artikel.terbit', 'ai_knowledge_article', $article->id, null, null, $admin);

        return $article;
    }

    public function setTopic(User $admin, string $topik, bool $active, ?string $alasan): AiTopicBlock
    {
        $block = AiTopicBlock::query()->firstOrNew(['topik' => $topik]);

        $block->fill([
            'topik' => $topik,
            'aktif' => $active,
            'alasan' => $alasan,
            'diubah_oleh' => $admin->id,
        ])->save();

        $this->audit->log('ai_topik.ubah', 'ai_topic_block', $block->id, null, [
            'topik' => $topik,
            'aktif' => $active,
        ], $admin);

        return $block;
    }
}
