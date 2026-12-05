<?php

declare(strict_types=1);

use Studeo\BlogLivewire\Support\BlogListingQuery;

it('normalizes blog discovery sorts, per-page, page, periods, and authenticated leaderboard tabs', function (): void {
    expect(BlogListingQuery::normalizeSort('latest'))->toBe('latest')
        ->and(BlogListingQuery::normalizeSort('oldest'))->toBe('oldest')
        ->and(BlogListingQuery::normalizeSort('popular'))->toBe('popular')
        ->and(BlogListingQuery::normalizeSort('most_commented'))->toBe('most_commented')
        ->and(BlogListingQuery::normalizeSort('  POPULAR  '))->toBe('popular')
        ->and(BlogListingQuery::normalizeSort('unanswered'))->toBe('latest')
        ->and(BlogListingQuery::normalizeSort('solved'))->toBe('latest')
        ->and(BlogListingQuery::normalizeSort('bogus'))->toBe('latest')
        ->and(BlogListingQuery::normalizeSort(null))->toBe('latest')
        ->and(BlogListingQuery::normalizePerPage(null))->toBe(20)
        ->and(BlogListingQuery::normalizePerPage('invalid'))->toBe(20)
        ->and(BlogListingQuery::normalizePerPage(0))->toBe(20)
        ->and(BlogListingQuery::normalizePerPage(2))->toBe(5)
        ->and(BlogListingQuery::normalizePerPage(12))->toBe(12)
        ->and(BlogListingQuery::normalizePerPage('80'))->toBe(50)
        ->and(BlogListingQuery::normalizePage(null))->toBe(1)
        ->and(BlogListingQuery::normalizePage(0))->toBe(1)
        ->and(BlogListingQuery::normalizePage(-4))->toBe(1)
        ->and(BlogListingQuery::normalizePage('abc'))->toBe(1)
        ->and(BlogListingQuery::normalizePage('3'))->toBe(3)
        ->and(BlogListingQuery::normalizePeriod('week'))->toBe('week')
        ->and(BlogListingQuery::normalizePeriod('month'))->toBe('month')
        ->and(BlogListingQuery::normalizePeriod('year'))->toBe('all_time')
        ->and(BlogListingQuery::normalizeLeaderboardTab('reputation', true))->toBe('reputation')
        ->and(BlogListingQuery::normalizeLeaderboardTab('reputation', false))->toBe('rankings')
        ->and(BlogListingQuery::normalizeLeaderboardTab('unknown', true))->toBe('rankings');
});

it('builds clean query parameters, pagination URLs, and compact page windows', function (): void {
    expect(BlogListingQuery::COMMENT_SORTS)->toBe(['oldest', 'newest', 'votes'])
        ->and(BlogListingQuery::normalizeCommentSort('oldest'))->toBe('oldest')
        ->and(BlogListingQuery::normalizeCommentSort('newest'))->toBe('newest')
        ->and(BlogListingQuery::normalizeCommentSort('votes'))->toBe('votes')
        ->and(BlogListingQuery::normalizeCommentSort('  VOTES  '))->toBe('votes')
        ->and(BlogListingQuery::normalizeCommentSort('popular'))->toBe('oldest')
        ->and(BlogListingQuery::normalizeCommentSort('invalid'))->toBe('oldest')
        ->and(BlogListingQuery::normalizeCommentSort(null))->toBe('oldest')
        ->and(BlogListingQuery::listingQueryParams('latest', 1))->toBe([])
        ->and(BlogListingQuery::listingQueryParams('latest', 2))->toBe(['page' => 2])
        ->and(BlogListingQuery::listingQueryParams('popular', 3, 12))->toBe([
            'sort' => 'popular',
            'per_page' => 12,
            'page' => 3,
        ])
        ->and(BlogListingQuery::listingQueryParams('most_commented', 1, 20))->toBe([
            'sort' => 'most_commented',
        ])
        ->and(BlogListingQuery::leaderboardQueryParams('all_time', 'rankings', 1))->toBe([])
        ->and(BlogListingQuery::leaderboardQueryParams('week', 'rankings', 1))->toBe(['period' => 'week'])
        ->and(BlogListingQuery::leaderboardQueryParams('week', 'reputation', 2))->toBe([
            'tab' => 'reputation',
            'page' => 2,
        ])
        ->and(BlogListingQuery::pageUrl('/blog', ['sort' => 'popular'], 1))->toBe('/blog?sort=popular')
        ->and(BlogListingQuery::pageUrl('/blog', ['sort' => 'popular'], 2))->toBe('/blog?sort=popular&page=2')
        ->and(BlogListingQuery::pageUrl('/blog', [], 1))->toBe('/blog')
        ->and(BlogListingQuery::paginationWindow(1, 3))->toBe([1, 2, 3])
        ->and(BlogListingQuery::paginationWindow(5, 10))->toBe([1, null, 4, 5, 6, null, 10]);
});
