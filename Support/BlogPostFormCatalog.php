<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Studeo\Blog\Contracts\BlogAuthorizationContext;
use Studeo\Blog\Contracts\BlogAuthorizer;
use Studeo\Blog\Data\BlogCategoryData;
use Studeo\Blog\Data\BlogTagData;
use Studeo\Blog\Enums\BlogAbility;
use Studeo\Blog\Models\BlogCategory;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Queries\GetBlogCategoriesQuery;
use Studeo\Blog\Queries\GetBlogTagsQuery;

/**
 * Resolves ability-filtered category options, tag suggestions, and editable post records for post forms.
 */
final class BlogPostFormCatalog
{
    public function __construct(
        private readonly GetBlogCategoriesQuery $categories,
        private readonly GetBlogTagsQuery $tags,
        private readonly Container $container,
    ) {}

    /**
     * @return list<array{id: int, name: string, slug: string}>
     */
    public function categories(?string $actorId = null, ?BlogCategory $includeCategory = null): array
    {
        $items = $this->enabledCategoryItems();
        $filtered = $this->filterAllowedCategories($items, $actorId);

        return $this->appendMissingCategory($filtered, $includeCategory);
    }

    /**
     * @return list<array{id: int, name: string, slug: string}>
     */
    public function tagSuggestions(): array
    {
        return array_values(($this->tags)(30)
            ->map(static fn (BlogTagData $tag): array => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
            ])->all());
    }

    public function resolveEditablePost(string $slug, string $actorId, BlogAbility $ability = BlogAbility::PostUpdate): BlogPost
    {
        $post = BlogPost::query()->with(['category', 'tags', 'featuredImage'])->where('slug', $slug)->first();

        if (! $post instanceof BlogPost) {
            abort(404);
        }

        if (! $this->allows($actorId, $ability, $post->id)) {
            abort(403);
        }

        return $post;
    }

    public function allows(string $actorId, BlogAbility $ability, ?int $subject): bool
    {
        /** @var BlogAuthorizer $authorizer */
        $authorizer = $this->container->make(BlogAuthorizer::class);

        return $authorizer->allows(new BlogAuthorizationContext($actorId, $ability, $subject));
    }

    /**
     * @return list<array{id: int, name: string, slug: string}>
     */
    private function enabledCategoryItems(): array
    {
        return array_values(($this->categories)(false)
            ->filter(static fn (BlogCategoryData $category): bool => $category->id !== null)
            ->map(static fn (BlogCategoryData $category): array => [
                'id' => (int) $category->id,
                'name' => $category->name,
                'slug' => (string) $category->slug,
            ])->all());
    }

    /**
     * @param  list<array{id: int, name: string, slug: string}>  $items
     * @return list<array{id: int, name: string, slug: string}>
     */
    private function filterAllowedCategories(array $items, ?string $actorId): array
    {
        if ($actorId === null || $this->allows($actorId, BlogAbility::PostCreate, null)) {
            return $items;
        }

        return array_values(array_filter(
            $items,
            fn (array $item): bool => $this->allows($actorId, BlogAbility::PostCreate, $item['id']),
        ));
    }

    /**
     * @param  list<array{id: int, name: string, slug: string}>  $items
     * @return list<array{id: int, name: string, slug: string}>
     */
    private function appendMissingCategory(array $items, ?BlogCategory $include): array
    {
        if (! $include instanceof BlogCategory || in_array($include->id, array_column($items, 'id'), true)) {
            return $items;
        }

        $items[] = ['id' => $include->id, 'name' => $include->name, 'slug' => $include->slug];

        return $items;
    }
}
