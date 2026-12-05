<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Studeo\Blog\Data\BlogLeaderboardData;
use Studeo\Blog\Data\BlogReputationEntryData;

/**
 * Projects Blog leaderboard rankings and user reputation ledger DTOs into non-PII view arrays.
 */
final class BlogLeaderboardPresenter
{
    public function __construct(
        private readonly BlogDisplayFormatter $formatter,
    ) {}

    /**
     * @param  Collection<int, BlogLeaderboardData>  $entries
     * @return list<array<string, mixed>>
     */
    public function presentRankings(Collection $entries): array
    {
        $rows = [];
        $rank = 1;

        foreach ($entries as $entry) {
            $rows[] = [
                'rank' => $rank,
                'userId' => $entry->user_id,
                'totalPoints' => $entry->total_points,
                'activityCount' => $entry->activity_count,
                'author' => $this->formatter->presentAuthor($entry->author),
            ];
            $rank++;
        }

        return $rows;
    }

    /**
     * @param  LengthAwarePaginator<int, BlogReputationEntryData>  $paginator
     * @param  array<string, int|string>  $queryParams
     * @return array<string, mixed>
     */
    public function presentReputationHistory(
        LengthAwarePaginator $paginator,
        string $basePath,
        array $queryParams,
    ): array {
        /** @var list<BlogReputationEntryData> $entries */
        $entries = array_values($paginator->items());

        return [
            'items' => array_map($this->presentLedgerEntry(...), $entries),
            'pagination' => BlogListingQuery::buildPagination($paginator, $basePath, $queryParams),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentLedgerEntry(BlogReputationEntryData $entry): array
    {
        return [
            'id' => $entry->id,
            'points' => $entry->points,
            'signedPoints' => $entry->points > 0 ? "+{$entry->points}" : (string) $entry->points,
            'positive' => $entry->points > 0,
            'action' => $entry->action,
            'actionLabel' => $this->actionLabel($entry->action),
            'actor' => $entry->actor !== null ? $this->formatter->presentAuthor($entry->actor) : null,
            'createdAtHuman' => $this->formatter->humanDate($entry->created_at),
            'createdAtIso' => $this->formatter->isoDate($entry->created_at),
        ];
    }

    private function actionLabel(string $action): string
    {
        $key = "blog-livewire::blog.reputation.actions.{$action}";
        $translated = __($key);

        if ($this->hasTranslation($translated, $key)) {
            /** @var string $translated */
            return $translated;
        }

        return Str::headline($action);
    }

    private function hasTranslation(mixed $translated, string $key): bool
    {
        return is_string($translated) && $translated !== $key;
    }
}
