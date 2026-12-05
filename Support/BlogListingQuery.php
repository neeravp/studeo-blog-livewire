<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Normalizes Blog discovery sort, per-page, page, period, tab, and SEO listing parameters.
 */
final class BlogListingQuery
{
    public const int DEFAULT_PER_PAGE = 20;

    public const int MIN_PER_PAGE = 5;

    public const int MAX_PER_PAGE = 50;

    public const array SORTS = ['latest', 'oldest', 'popular', 'most_commented'];

    public const array COMMENT_SORTS = ['oldest', 'newest', 'votes'];

    public const array PERIODS = ['all_time', 'month', 'week'];

    public const array LEADERBOARD_TABS = ['rankings', 'reputation'];

    public static function normalizeSort(?string $sort): string
    {
        $candidate = is_string($sort) ? strtolower(trim($sort)) : 'latest';

        return in_array($candidate, self::SORTS, true) ? $candidate : 'latest';
    }

    public static function normalizeCommentSort(?string $sort): string
    {
        $candidate = is_string($sort) ? strtolower(trim($sort)) : 'oldest';

        return in_array($candidate, self::COMMENT_SORTS, true) ? $candidate : 'oldest';
    }

    public static function normalizePerPage(mixed $perPage, int $default = self::DEFAULT_PER_PAGE): int
    {
        if (! self::isPositiveNumeric($perPage)) {
            return $default;
        }

        return min(self::MAX_PER_PAGE, max(self::MIN_PER_PAGE, (int) $perPage));
    }

    public static function normalizePage(mixed $page): int
    {
        if (! self::isPositiveNumeric($page)) {
            return 1;
        }

        return (int) $page;
    }

    public static function normalizePeriod(?string $period): string
    {
        $candidate = is_string($period) ? strtolower(trim($period)) : 'all_time';

        return in_array($candidate, self::PERIODS, true) ? $candidate : 'all_time';
    }

    public static function normalizeLeaderboardTab(?string $tab, bool $authenticated): string
    {
        if (! $authenticated) {
            return 'rankings';
        }

        $candidate = is_string($tab) ? strtolower(trim($tab)) : 'rankings';

        return in_array($candidate, self::LEADERBOARD_TABS, true) ? $candidate : 'rankings';
    }

    /**
     * @return array<string, int|string>
     */
    public static function listingQueryParams(string $sort, int $page = 1, ?int $perPage = null): array
    {
        $params = [];

        if ($sort !== 'latest') {
            $params['sort'] = $sort;
        }

        return self::appendPaginationParams($params, $page, $perPage);
    }

    /**
     * @return array<string, int|string>
     */
    public static function leaderboardQueryParams(string $period, string $tab, int $page = 1): array
    {
        if ($tab === 'reputation') {
            return self::reputationTabParams($page);
        }

        return $period !== 'all_time' ? ['period' => $period] : [];
    }

    /**
     * @param  array<string, int|string>  $params
     */
    public static function pageUrl(string $basePath, array $params, int $page): string
    {
        return BlogPagination::pageUrl($basePath, $params, $page);
    }

    /**
     * @return list<int|null>
     */
    public static function paginationWindow(int $currentPage, int $lastPage): array
    {
        return BlogPagination::window($currentPage, $lastPage);
    }

    /**
     * @template TKey of array-key
     * @template TValue
     *
     * @param  LengthAwarePaginator<TKey, TValue>  $paginator
     * @param  array<string, int|string>  $queryParams
     * @return array<string, mixed>
     */
    public static function buildPagination(LengthAwarePaginator $paginator, string $basePath, array $queryParams): array
    {
        return BlogPagination::build($paginator, $basePath, $queryParams);
    }

    /**
     * @phpstan-assert-if-true int|numeric-string $value
     */
    private static function isPositiveNumeric(mixed $value): bool
    {
        return (is_int($value) || (is_string($value) && ctype_digit($value))) && (int) $value > 0;
    }

    /**
     * @param  array<string, int|string>  $params
     * @return array<string, int|string>
     */
    private static function appendPaginationParams(array $params, int $page, ?int $perPage): array
    {
        if (self::isCustomPerPage($perPage)) {
            $params['per_page'] = $perPage;
        }

        if ($page > 1) {
            $params['page'] = $page;
        }

        return $params;
    }

    /**
     * @phpstan-assert-if-true int $perPage
     */
    private static function isCustomPerPage(?int $perPage): bool
    {
        return $perPage !== null && $perPage !== self::DEFAULT_PER_PAGE;
    }

    /**
     * @return array<string, int|string>
     */
    private static function reputationTabParams(int $page): array
    {
        $params = ['tab' => 'reputation'];

        if ($page > 1) {
            $params['page'] = $page;
        }

        return $params;
    }
}
