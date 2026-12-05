<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Studeo\Blog\Queries\GetBlogCategoriesQuery;
use Studeo\Blog\Queries\GetBlogTagsQuery;
use Studeo\Blog\Queries\GetPopularBlogPostsQuery;
use Studeo\Blog\Queries\GetPublishedBlogPostsQuery;
use Studeo\Blog\Queries\GetTrendingBlogPostsQuery;
use Studeo\Blog\Screens;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\Support\BlogDiscoveryPresenter;
use Studeo\BlogLivewire\Support\BlogListingQuery;
use Studeo\BlogLivewire\Support\BlogNavigation;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Public Blog discovery index screen showing sorted posts, categories, tags, and trending/popular sidebars.
 */
final class IndexScreen extends Screen
{
    use WithPagination;

    #[Url(except: 'latest')]
    public string $sort = 'latest';

    #[Url(as: 'per_page', except: BlogListingQuery::DEFAULT_PER_PAGE)]
    public int|string $perPage = BlogListingQuery::DEFAULT_PER_PAGE;

    public function selectSort(string $sort): void
    {
        $this->sort = BlogListingQuery::normalizeSort($sort);
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->sort = 'latest';
        $this->perPage = BlogListingQuery::DEFAULT_PER_PAGE;
        $this->resetPage();
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::livewire.index-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('blog-livewire::blog.index.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(BlogSeoService::class)->forIndex(
            query: $this->seoQueryParams(),
            title: $this->screenTitle(),
            description: (string) __('blog-livewire::blog.index.subtitle'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $sort = BlogListingQuery::normalizeSort($this->sort);
        $perPage = BlogListingQuery::normalizePerPage($this->perPage);
        $categories = app(GetBlogCategoriesQuery::class)(false);
        $tags = app(GetBlogTagsQuery::class)(18);
        $posts = app(GetPublishedBlogPostsQuery::class)(null, null, $sort, $perPage, $this->currentPage());
        $presenter = app(BlogDiscoveryPresenter::class);

        return [
            'navigation' => app(BlogNavigation::class)->build('index'),
            'filters' => ['sort' => $sort, 'perPage' => $perPage, 'hasActive' => $this->hasActiveFilters($sort, $perPage)],
            'feed' => $presenter->presentPostPaginator($posts, $categories, $tags, Screens::pathFor('index'), $this->listingParams($sort, $perPage)),
            'categories' => $presenter->presentCategories($categories),
            'tags' => $presenter->presentTags($tags),
            'trending' => $presenter->presentCompactPosts(app(GetTrendingBlogPostsQuery::class)(5)),
            'popular' => $presenter->presentCompactPosts(app(GetPopularBlogPostsQuery::class)(5)),
        ];
    }

    private function hasActiveFilters(string $sort, int $perPage): bool
    {
        return $sort !== 'latest' || $perPage !== BlogListingQuery::DEFAULT_PER_PAGE;
    }

    private function currentPage(): int
    {
        return BlogListingQuery::normalizePage($this->getPage());
    }

    /**
     * @return array<string, int|string>
     */
    private function listingParams(string $sort, int $perPage): array
    {
        return BlogListingQuery::listingQueryParams($sort, 1, $perPage);
    }

    /**
     * @return array<string, int|string>
     */
    private function seoQueryParams(): array
    {
        return BlogListingQuery::listingQueryParams(
            BlogListingQuery::normalizeSort($this->sort),
            $this->currentPage(),
            BlogListingQuery::normalizePerPage($this->perPage),
        );
    }
}
