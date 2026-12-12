<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ArticleStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property string $judul
 * @property string $kategori
 * @property string $isi_markdown
 * @property int $versi
 * @property ArticleStatus $status
 * @property int|null $ditinjau_oleh
 * @property Carbon|null $ditinjau_pada
 * @property Carbon|null $diterbitkan_pada
 */
class AiKnowledgeArticle extends Model
{
    use HasPublicId;

    protected $table = 'ai_knowledge_article';

    protected $fillable = [
        'judul',
        'kategori',
        'isi_markdown',
        'versi',
        'status',
        'diubah_oleh',
        'ditinjau_oleh',
        'ditinjau_pada',
        'diterbitkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'status' => ArticleStatus::class,
            'ditinjau_pada' => 'datetime',
            'diterbitkan_pada' => 'datetime',
        ];
    }

    /**
     * @param  Builder<AiKnowledgeArticle>  $query
     * @return Builder<AiKnowledgeArticle>
     */
    public function scopeTerbitDitinjau(Builder $query): Builder
    {
        return $query
            ->where('status', ArticleStatus::Terbit->value)
            ->whereNotNull('ditinjau_pada');
    }

    /**
     * @return HasMany<AiArticleVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(AiArticleVersion::class, 'article_id')->orderByDesc('versi');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }
}
