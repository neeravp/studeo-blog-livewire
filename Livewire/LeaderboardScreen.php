<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Studeo\Blog\Queries\GetBlogLeaderboardQuery;
use Studeo\Blog\Queries\GetUserReputationHistoryQuery;
use Studeo\Blog\Screens;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\Support\BlogLeaderboardPresenter;
use Studeo\BlogLivewire\Support\BlogListingQuery;
use Studeo\BlogLivewire\Support\BlogNavigation;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Blog reputation leaderboard screen with period switching and authenticated inline My Reputation ledger.
 */
final class LeaderboardScreen extends Screen
{
    use WithPagination;

    #[Url(except: 'all_time')]
    public string $period = 'all_time';

    #[Url(except: 'rankings')]
    public string $tab = 'rankings';

    public function selectPeriod(string $period): void
    {
        $this->period = BlogListingQuery::normalizePeriod($period);
        $this->tab = 'rankings';
        $this->resetPage();
    }

    public function selectTab(string $tab): void
    {
        $this->tab = BlogListingQuery::normalizeLeaderboardTab($tab, $this->actorId() !== null);
        $this->resetPage();
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::livewire.leaderboard-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('blog-livewire::blog.leaderboard.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        $actorId = $this->actorId();
        $period = BlogListingQuery::normalizePeriod($this->period);
        $activeTab = BlogListingQuery::normalizeLeaderboardTab($this->tab, $actorId !== null);

        return app(BlogSeoService::class)->forLeaderboard(
            query: BlogListingQuery::leaderboardQueryParams($period, $activeTab, $this->currentPage()),
            title: $this->screenTitle(),
            description: (string) __('blog-livewire::blog.leaderboard.subtitle'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $actorId = $this->actorId();
        $period = BlogListingQuery::normalizePeriod($this->period);
        $activeTab = BlogListingQuery::normalizeLeaderboardTab($this->tab, $actorId !== null);
        $presenter = app(BlogLeaderboardPresenter::class);

        return [
            'navigation' => app(BlogNavigation::class)->build('leaderboard', '', $activeTab),
            'authenticated' => $actorId !== null,
            'period' => $period,
            'activeTab' => $activeTab,
            'rankings' => $activeTab === 'rankings' ? $presenter->presentRankings(app(GetBlogLeaderboardQuery::class)($period, 25)) : [],
            'reputation' => $this->presentReputation($actorId, $activeTab, $presenter),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function presentReputation(?string $actorId, string $activeTab, BlogLeaderboardPresenter $presenter): ?array
    {
        if ($this->shouldOmitReputation($actorId, $activeTab)) {
            return null;
        }

        /** @var string $actorId */
        $history = app(GetUserReputationHistoryQuery::class)($actorId, 20, $this->currentPage());

        return $presenter->presentReputationHistory($history, Screens::pathFor('leaderboard'), ['tab' => 'reputation']);
    }

    private function shouldOmitReputation(?string $actorId, string $activeTab): bool
    {
        return $actorId === null || $activeTab !== 'reputation';
    }

    private function currentPage(): int
    {
        return BlogListingQuery::normalizePage($this->getPage());
    }
}
