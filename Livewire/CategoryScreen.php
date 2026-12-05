<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Studeo\Blog\Data\BlogCategoryData;
use Studeo\Blog\Data\BlogTagData;
use Studeo\Blog\Models\BlogCategory;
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
 * Category-scoped Blog post listing screen with sort filtering, enabled guard, and breadcrumb SEO metadata.
 */
final class CategoryScreen extends Screen
{
    use WithPagination;

    public string $categorySlug = '';

    #[Url(except: 'latest')]
    public string $sort = 'latest';

    #[Url(as: 'per_page', except: BlogListingQuery::DEFAULT_PER_PAGE)]
    public int|string $perPage = BlogListingQuery::DEFAULT_PER_PAGE;

    private ?BlogCategory $categoryModel = null;

    public function mount(string $category): void
    {
        $this->categorySlug = $category;
        $this->resolveCategory();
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
        $viewName = 'blog-livewire::livewire.category-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('blog-livewire::blog.category.fallback_title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(BlogSeoService::class)->forCategory(
            category: $this->resolveCategory(),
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
        $category = $this->resolveCategory();
        $sort = BlogListingQuery::normalizeSort($this->sort);
        $perPage = BlogListingQuery::normalizePerPage($this->perPage);
        $categories = app(GetBlogCategoriesQuery::class)(false);
        $tags = app(GetBlogTagsQuery::class)(18);
        $presenter = app(BlogDiscoveryPresenter::class);

        return [
            'navigation' => app(BlogNavigation::class)->build('category'),
            'category' => ['name' => $category->name, 'slug' => $category->slug, 'description' => $category->description, 'isPinned' => $category->is_pinned],
            'filters' => ['sort' => $sort, 'perPage' => $perPage, 'hasActive' => $this->hasActiveFilters($sort, $perPage)],
            'feed' => $this->buildFeed($category, $categories, $tags, $sort, $perPage, $presenter),
            'categories' => $presenter->presentCategories($categories, $category->slug),
            'tags' => $presenter->presentTags($tags),
        ];
    }

    /**
     * @param  Collection<int, BlogCategoryData>  $categories
     * @param  Collection<int, BlogTagData>  $tags
     * @return array<string, mixed>
     */
    private function buildFeed(
        BlogCategory $category,
        Collection $categories,
        Collection $tags,
        string $sort,
        int $perPage,
        BlogDiscoveryPresenter $presenter,
    ): array {
        $posts = app(GetPublishedBlogPostsQuery::class)($category->id, null, $sort, $perPage, $this->currentPage());
        $basePath = Screens::pathFor('category', ['category' => $category->slug]);

        return $presenter->presentPostPaginator($posts, $categories, $tags, $basePath, BlogListingQuery::listingQueryParams($sort, 1, $perPage));
    }

    private function hasActiveFilters(string $sort, int $perPage): bool
    {
        return $sort !== 'latest' || $perPage !== BlogListingQuery::DEFAULT_PER_PAGE;
    }

    private function resolveCategory(): BlogCategory
    {
        if ($this->categoryModel instanceof BlogCategory) {
            return $this->categoryModel;
        }

        $category = BlogCategory::query()->enabled()->where('slug', $this->categorySlug)->first();

        if (! $category instanceof BlogCategory) {
            abort(404);
        }

        return $this->categoryModel = $category;
    }

    private function currentPage(): int
    {
        return BlogListingQuery::normalizePage($this->getPage());
    }
}
