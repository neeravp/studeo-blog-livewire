<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Studeo\Blog\Data\BlogCategoryData;
use Studeo\Blog\Data\BlogPostData;
use Studeo\Blog\Data\BlogTagData;
use Studeo\Blog\Models\BlogTag;
use Studeo\Blog\Screens;

/**
 * Projects Blog categories, tags, and post taxonomy links into scalar view arrays.
 */
final class BlogTaxonomyPresenter
{
    /**
     * @param  Collection<int, BlogCategoryData>  $categories
     * @return list<array<string, mixed>>
     */
    public function presentCategories(Collection $categories, ?string $activeSlug = null): array
    {
        return array_values($categories->map(static function (BlogCategoryData $category) use ($activeSlug): array {
            $slug = (string) $category->slug;

            return [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $slug,
                'description' => $category->description,
                'postsCount' => $category->posts_count,
                'isPinned' => $category->is_pinned,
                'active' => $activeSlug !== null && $slug === $activeSlug,
                'url' => Screens::pathFor('category', ['category' => $slug]),
            ];
        })->all());
    }

    /**
     * @param  Collection<int, BlogTagData>  $tags
     * @return list<array<string, mixed>>
     */
    public function presentTags(Collection $tags, ?string $activeSlug = null): array
    {
        return array_values($tags->map(static fn (BlogTagData $tag): array => [
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
            'postsCount' => $tag->posts_count,
            'active' => $activeSlug !== null && $tag->slug === $activeSlug,
            'url' => Screens::pathFor('tag', ['tag' => $tag->slug]),
        ])->all());
    }

    /**
     * @param  Collection<int, BlogCategoryData>  $categories
     * @return array<int, string>
     */
    public function categorySlugMap(Collection $categories): array
    {
        $map = [];

        foreach ($categories as $category) {
            if ($this->hasValidCategorySlug($category)) {
                $map[(int) $category->id] = (string) $category->slug;
            }
        }

        return $map;
    }

    /**
     * @param  list<BlogPostData>  $posts
     * @param  Collection<int, BlogTagData>  $tags
     * @return array<string, string>
     */
    public function resolveTagSlugs(array $posts, Collection $tags): array
    {
        $map = [];

        foreach ($tags as $tag) {
            $map[$tag->name] = $tag->slug;
        }

        $missing = $this->missingTagNames($posts, $map);

        if ($missing === []) {
            return $map;
        }

        /** @var array<string, string> $lookedUp */
        $lookedUp = BlogTag::query()->whereIn('name', $missing)->pluck('slug', 'name')->all();

        return [...$map, ...$lookedUp];
    }

    /**
     * @param  array<int, string>  $names
     * @param  array<string, string>  $tagSlugs
     * @return list<array{name: string, slug: string, url: string}>
     */
    public function presentPostTags(array $names, array $tagSlugs): array
    {
        $items = [];

        foreach ($names as $name) {
            $slug = $tagSlugs[$name] ?? Str::slug($name);

            if ($slug === '') {
                continue;
            }

            $items[] = [
                'name' => $name,
                'slug' => $slug,
                'url' => Screens::pathFor('tag', ['tag' => $slug]),
            ];
        }

        return $items;
    }

    private function hasValidCategorySlug(BlogCategoryData $category): bool
    {
        return $category->id !== null && is_string($category->slug) && $category->slug !== '';
    }

    /**
     * @param  list<BlogPostData>  $posts
     * @param  array<string, string>  $known
     * @return list<string>
     */
    private function missingTagNames(array $posts, array $known): array
    {
        if ($posts === []) {
            return [];
        }

        $allNames = array_merge(...array_map(static fn (BlogPostData $post): array => $post->tags, $posts));
        $missing = array_filter($allNames, static fn (string $name): bool => ! isset($known[$name]));

        return array_values(array_unique($missing));
    }
}
