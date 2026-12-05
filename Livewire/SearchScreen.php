<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Studeo\Blog\Queries\GetBlogCategoriesQuery;
use Studeo\Blog\Queries\GetBlogTagsQuery;
use Studeo\Blog\Queries\SearchBlogPostsQuery;
use Studeo\Blog\Screens;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\Support\BlogDiscoveryPresenter;
use Studeo\BlogLivewire\Support\BlogListingQuery;
use Studeo\BlogLivewire\Support\BlogNavigation;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Public Blog keyword search screen with empty-query handling and strict noindex, nofollow SEO.
 */
final class SearchScreen extends Screen
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(as: 'per_page', except: BlogListingQuery::DEFAULT_PER_PAGE)]
    public int|string $perPage = BlogListingQuery::DEFAULT_PER_PAGE;

    public function submitSearch(): void
    {
        $this->q = trim($this->q);
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->q = '';
        $this->resetPage();
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::livewire.search-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('blog-livewire::blog.search.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(BlogSeoService::class)->forSearch($this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $term = trim($this->q);
        $perPage = BlogListingQuery::normalizePerPage($this->perPage);
        $categories = app(GetBlogCategoriesQuery::class)(false);
        $tags = app(GetBlogTagsQuery::class)(18);
        $posts = app(SearchBlogPostsQuery::class)($term, $perPage, BlogListingQuery::normalizePage($this->getPage()));
        $presenter = app(BlogDiscoveryPresenter::class);

        return [
            'navigation' => app(BlogNavigation::class)->build('search', $term),
            'query' => $term,
            'hasQuery' => $term !== '',
            'feed' => $presenter->presentPostPaginator($posts, $categories, $tags, Screens::pathFor('search'), $this->queryParams($term, $perPage)),
            'categories' => $presenter->presentCategories($categories),
            'tags' => $presenter->presentTags($tags),
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function queryParams(string $term, int $perPage): array
    {
        $params = [];

        if ($term !== '') {
            $params['q'] = $term;
        }

        if ($perPage !== BlogListingQuery::DEFAULT_PER_PAGE) {
            $params['per_page'] = $perPage;
        }

        return $params;
    }
}
