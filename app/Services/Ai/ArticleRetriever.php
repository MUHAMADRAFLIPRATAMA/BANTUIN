<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\AiKnowledgeArticle;
use Illuminate\Database\Eloquent\Collection;

/**
 * RAG: hanya artikel berstatus terbit dan ditinjau admin yang boleh menjadi
 * rujukan (BR-25). Pencarian berbasis kata kunci pada judul/isi dengan skor
 * deterministik, sehingga tetap berjalan tanpa pgvector.
 */
final class ArticleRetriever
{
    /**
     * @return Collection<int, AiKnowledgeArticle>
     */
    public function retrieve(string $query, string $intent, int $limit = 3): Collection
    {
        $keywords = $this->keywords($query);

        if ($keywords === []) {
            return new Collection;
        }

        $candidates = AiKnowledgeArticle::query()
            ->terbitDitinjau()
            ->where(function ($builder) use ($keywords): void {
                foreach ($keywords as $keyword) {
                    $builder->orWhere('judul', 'ilike', '%'.$keyword.'%')
                        ->orWhere('isi_markdown', 'ilike', '%'.$keyword.'%')
                        ->orWhere('kategori', 'ilike', '%'.$keyword.'%');
                }
            })
            ->limit(50)
            ->get();

        $scored = $candidates->map(function (AiKnowledgeArticle $article) use ($keywords, $intent): AiKnowledgeArticle {
            $haystack = mb_strtolower($article->judul.' '.$article->isi_markdown.' '.$article->kategori);
            $matches = 0;

            foreach ($keywords as $keyword) {
                if (str_contains($haystack, $keyword)) {
                    $matches++;
                }
            }

            $score = $matches / count($keywords);

            if ($article->kategori === $intent) {
                $score += 0.2;
            }

            $article->setAttribute('skor', min(1.0, $score));

            return $article;
        });

        return $scored
            ->filter(fn (AiKnowledgeArticle $article): bool => (float) $article->getAttribute('skor') > 0.05)
            ->sortByDesc(fn (AiKnowledgeArticle $article): float => (float) $article->getAttribute('skor'))
            ->take($limit)
            ->values();
    }

    /**
     * @param  Collection<int, AiKnowledgeArticle>  $articles
     */
    public function bestScore(Collection $articles): float
    {
        $best = 0.0;

        foreach ($articles as $article) {
            $best = max($best, (float) $article->getAttribute('skor'));
        }

        return min(1.0, $best);
    }

    /**
     * @return array<int, string>
     */
    private function keywords(string $query): array
    {
        $stopwords = ['yang', 'untuk', 'dengan', 'bagaimana', 'apakah', 'saya', 'aku', 'cara', 'dan', 'atau', 'di', 'ke', 'dari', 'ini', 'itu', 'bisa', 'tidak', 'ada', 'apa', 'kapan', 'berapa', 'mengapa', 'jika', 'saat', 'pada', 'dalam', 'akan', 'sudah', 'belum'];

        $words = preg_split('/[^a-z0-9]+/u', mb_strtolower($query)) ?: [];

        $words = array_values(array_filter(
            $words,
            fn (string $word): bool => mb_strlen($word) >= 3 && ! in_array($word, $stopwords, true),
        ));

        return array_slice(array_values(array_unique($words)), 0, 8);
    }
}
