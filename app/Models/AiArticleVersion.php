<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $article_id
 * @property int $versi
 * @property string $judul
 * @property string $isi_markdown
 */
class AiArticleVersion extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'ai_article_version';

    protected $fillable = ['article_id', 'versi', 'judul', 'isi_markdown', 'diubah_oleh'];

    /**
     * @return BelongsTo<AiKnowledgeArticle, $this>
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(AiKnowledgeArticle::class, 'article_id');
    }
}
