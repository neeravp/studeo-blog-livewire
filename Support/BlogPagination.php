<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Builds pagination metadata, compact page windows, and query-preserving page URLs.
 */
final class BlogPagination
{
    /**
     * @param  array<string, int|string>  $params
     */
    public static function pageUrl(string $basePath, array $params, int $page): string
    {
        $query = $params;
        unset($query['page']);

        if ($page > 1) {
            $query['page'] = $page;
        }

        $encoded = http_build_query($query);

        return $encoded === '' ? $basePath : "{$basePath}?{$encoded}";
    }

    /**
     * @return list<int|null>
     */
    public static function window(int $currentPage, int $lastPage): array
    {
        if ($lastPage <= 1) {
            return [];
        }

        if ($lastPage <= 7) {
            return range(1, $lastPage);
        }

        return self::windowedPages($currentPage, $lastPage);
    }

    /**
     * @template TKey of array-key
     * @template TValue
     *
     * @param  LengthAwarePaginator<TKey, TValue>  $paginator
     * @param  array<string, int|string>  $queryParams
     * @return array<string, mixed>
     */
    public static function build(LengthAwarePaginator $paginator, string $basePath, array $queryParams): array
    {
        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();

        return [
            'total' => $paginator->total(),
            'from' => $paginator->firstItem() ?? 0,
            'to' => $paginator->lastItem() ?? 0,
            'currentPage' => $currentPage,
            'lastPage' => $lastPage,
            'perPage' => $paginator->perPage(),
            'previousUrl' => $currentPage > 1 ? self::pageUrl($basePath, $queryParams, $currentPage - 1) : null,
            'nextUrl' => $currentPage < $lastPage ? self::pageUrl($basePath, $queryParams, $currentPage + 1) : null,
            'pages' => self::formatWindowPages($currentPage, $lastPage, $basePath, $queryParams),
        ];
    }

    /**
     * @return list<int|null>
     */
    private static function windowedPages(int $currentPage, int $lastPage): array
    {
        $start = max(2, $currentPage - 1);
        $end = min($lastPage - 1, $currentPage + 1);
        $pages = [1];

        if ($start > 2) {
            $pages[] = null;
        }

        foreach (range($start, $end) as $number) {
            $pages[] = $number;
        }

        if ($end < $lastPage - 1) {
            $pages[] = null;
        }

        $pages[] = $lastPage;

        return $pages;
    }

    /**
     * @param  array<string, int|string>  $queryParams
     * @return list<array{page: ?int, url: ?string, current: bool}>
     */
    private static function formatWindowPages(int $currentPage, int $lastPage, string $basePath, array $queryParams): array
    {
        $entries = [];

        foreach (self::window($currentPage, $lastPage) as $pageNumber) {
            $entries[] = [
                'page' => $pageNumber,
                'url' => $pageNumber !== null ? self::pageUrl($basePath, $queryParams, $pageNumber) : null,
                'current' => $pageNumber === $currentPage,
            ];
        }

        return $entries;
    }
}
