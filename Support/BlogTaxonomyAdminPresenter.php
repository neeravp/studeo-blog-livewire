<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Studeo\Blog\Data\BlogCategoryData;
use Studeo\Blog\Data\BlogTagData;
use Studeo\Blog\Screens;

/**
 * Projects managed categories (including disabled) and paginated tags into scalar arrays with abilities.
 */
final class BlogTaxonomyAdminPresenter
{
    public function __construct(private readonly BlogManagementAbilities $abilities) {}

    /**
     * @param  Collection<int, BlogCategoryData>  $categories
     * @return list<array<string, mixed>>
     */
    public function presentCategories(Collection $categories, string $actorId): array
    {
        return array_values($categories
            ->filter(static fn (BlogCategoryData $category): bool => $category->id !== null)
            ->map(fn (BlogCategoryData $category): array => $this->presentCategory($category, $actorId))
            ->all());
    }

    /**
     * @param  Collection<int, BlogTagData>  $tags
     * @return array<string, mixed>
     */
    public function presentPaginatedTags(Collection $tags, int $page, int $perPage, string $actorId): array
    {
        $total = $tags->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = min(max(1, $page), $lastPage);
        /** @var Collection<int, BlogTagData> $slice */
        $slice = $tags->forPage($currentPage, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $slice,
            $total,
            $perPage,
            $currentPage,
            ['path' => Screens::pathFor('tags.manage')],
        );

        return [
            'items' => array_values($slice->map(fn (BlogTagData $tag): array => $this->presentTag($tag, $actorId))->all()),
            'pagination' => BlogListingQuery::buildPagination($paginator, Screens::pathFor('tags.manage'), []),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentCategory(BlogCategoryData $category, string $actorId): array
    {
        $id = (int) $category->id;
        $slug = (string) $category->slug;

        return [
            'id' => $id,
            'name' => $category->name,
            'slug' => $slug,
            'description' => $category->description,
            'order' => $category->order,
            'postsCount' => $category->posts_count,
            'isPinned' => $category->is_pinned,
            'isEnabled' => $category->is_enabled,
            'url' => $category->is_enabled && $slug !== '' ? Screens::pathFor('category', ['category' => $slug]) : null,
            ...$this->abilities->categoryPermissions($actorId, $id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentTag(BlogTagData $tag, string $actorId): array
    {
        return [
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
            'postsCount' => $tag->posts_count,
            'url' => Screens::pathFor('tag', ['tag' => $tag->slug]),
            ...$this->abilities->tagPermissions($actorId, $tag->id),
        ];
    }
}
