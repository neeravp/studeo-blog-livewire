<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Studeo\Blog\Data\BlogCategoryData;
use Studeo\Blog\Data\BlogTagData;
use Studeo\Blog\Models\BlogTag;
use Studeo\Blog\Queries\GetBlogCategoriesQuery;
use Studeo\Blog\Queries\GetBlogTagsQuery;
use Studeo\Blog\Queries\GetPublishedBlogPostsQuery;
use Studeo\Blog\Screens;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\Support\BlogDiscoveryPresenter;
use Studeo\BlogLivewire\Support\BlogListingQuery;
use Studeo\BlogLivewire\Support\BlogNavigation;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Tag-scoped Blog post listing screen with sort filtering and breadcrumb SEO metadata.
 */
final class TagScreen extends Screen
{
    use WithPagination;

    public string $tagSlug = '';

    #[Url(except: 'latest')]
    public string $sort = 'latest';

    #[Url(as: 'per_page', except: BlogListingQuery::DEFAULT_PER_PAGE)]
    public int|string $perPage = BlogListingQuery::DEFAULT_PER_PAGE;

    private ?BlogTag $tagModel = null;

    public function mount(string $tag): void
    {
        $this->tagSlug = $tag;
        $this->resolveTag();
    }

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
        $viewName = 'blog-livewire::livewire.tag-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('blog-livewire::blog.tag.fallback_title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(BlogSeoService::class)->forTag(
            tag: $this->resolveTag(),
            query: BlogListingQuery::listingQueryParams(
                BlogListingQuery::normalizeSort($this->sort),
                $this->currentPage(),
                BlogListingQuery::normalizePerPage($this->perPage),
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $tag = $this->resolveTag();
        $sort = BlogListingQuery::normalizeSort($this->sort);
        $perPage = BlogListingQuery::normalizePerPage($this->perPage);
        $categories = app(GetBlogCategoriesQuery::class)(false);
        $tags = app(GetBlogTagsQuery::class)(18);
        $presenter = app(BlogDiscoveryPresenter::class);

        return [
            'navigation' => app(BlogNavigation::class)->build('tag'),
            'tag' => ['name' => $tag->name, 'slug' => $tag->slug],
            'filters' => ['sort' => $sort, 'perPage' => $perPage, 'hasActive' => $this->hasActiveFilters($sort, $perPage)],
            'feed' => $this->buildFeed($tag, $categories, $tags, $sort, $perPage, $presenter),
            'categories' => $presenter->presentCategories($categories),
            'tags' => $presenter->presentTags($tags, $tag->slug),
        ];
    }

    /**
     * @param  Collection<int, BlogCategoryData>  $categories
     * @param  Collection<int, BlogTagData>  $tags
     * @return array<string, mixed>
     */
    private function buildFeed(
        BlogTag $tag,
        Collection $categories,
        Collection $tags,
        string $sort,
        int $perPage,
        BlogDiscoveryPresenter $presenter,
    ): array {
        $posts = app(GetPublishedBlogPostsQuery::class)(null, $tag->slug, $sort, $perPage, $this->currentPage());
        $basePath = Screens::pathFor('tag', ['tag' => $tag->slug]);

        return $presenter->presentPostPaginator($posts, $categories, $tags, $basePath, BlogListingQuery::listingQueryParams($sort, 1, $perPage));
    }

    private function hasActiveFilters(string $sort, int $perPage): bool
    {
        return $sort !== 'latest' || $perPage !== BlogListingQuery::DEFAULT_PER_PAGE;
    }

    private function resolveTag(): BlogTag
    {
        if ($this->tagModel instanceof BlogTag) {
            return $this->tagModel;
        }

        $tag = BlogTag::query()->where('slug', $this->tagSlug)->first();

        if (! $tag instanceof BlogTag) {
            abort(404);
        }

        return $this->tagModel = $tag;
    }

    private function currentPage(): int
    {
        return BlogListingQuery::normalizePage($this->getPage());
    }
}
