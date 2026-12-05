<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Studeo\Blog\Data\BlogCategoryData;
use Studeo\Blog\Data\BlogPostData;
use Studeo\Blog\Data\BlogTagData;
use Studeo\Blog\Screens;

/**
 * Projects public Blog discovery DTOs into plain scalar arrays safe for Livewire and Blade views.
 */
final class BlogDiscoveryPresenter
{
    public function __construct(
        private readonly BlogDisplayFormatter $formatter,
        private readonly BlogTaxonomyPresenter $taxonomy,
    ) {}

    /**
     * @param  LengthAwarePaginator<int, BlogPostData>  $paginator
     * @param  Collection<int, BlogCategoryData>  $categories
     * @param  Collection<int, BlogTagData>  $tags
     * @param  array<string, int|string>  $queryParams
     * @return array<string, mixed>
     */
    public function presentPostPaginator(
        LengthAwarePaginator $paginator,
        Collection $categories,
        Collection $tags,
        string $basePath,
        array $queryParams,
    ): array {
        /** @var list<BlogPostData> $posts */
        $posts = array_values($paginator->items());
        $categorySlugs = $this->taxonomy->categorySlugMap($categories);
        $tagSlugs = $this->taxonomy->resolveTagSlugs($posts, $tags);

        return [
            'items' => array_map(
                fn (BlogPostData $post): array => $this->presentPost($post, $categorySlugs, $tagSlugs),
                $posts,
            ),
            'pagination' => BlogPagination::build($paginator, $basePath, $queryParams),
        ];
    }

    /**
     * @param  Collection<int, BlogCategoryData>  $categories
     * @return list<array<string, mixed>>
     */
    public function presentCategories(Collection $categories, ?string $activeSlug = null): array
    {
        return $this->taxonomy->presentCategories($categories, $activeSlug);
    }

    /**
     * @param  Collection<int, BlogTagData>  $tags
     * @return list<array<string, mixed>>
     */
    public function presentTags(Collection $tags, ?string $activeSlug = null): array
    {
        return $this->taxonomy->presentTags($tags, $activeSlug);
    }

    /**
     * @param  Collection<int, BlogPostData>  $posts
     * @return list<array<string, mixed>>
     */
    public function presentCompactPosts(Collection $posts): array
    {
        return array_values($posts->map(static fn (BlogPostData $post): array => [
            'id' => $post->id,
            'title' => $post->title,
            'url' => Screens::pathFor('post.show', ['post' => (string) $post->slug]),
            'likesCount' => $post->likes_count,
            'votesScore' => $post->likes_count - $post->dislikes_count,
            'commentsCount' => $post->comments_count,
            'readingTimeMinutes' => $post->reading_time_minutes,
            'categoryName' => $post->category_name,
        ])->all());
    }

    /**
     * @param  array<int, string>  $categorySlugs
     * @param  array<string, string>  $tagSlugs
     * @return array<string, mixed>
     */
    private function presentPost(BlogPostData $post, array $categorySlugs, array $tagSlugs): array
    {
        $slug = (string) $post->slug;
        $categorySlug = $post->category_slug ?? ($categorySlugs[$post->category_id] ?? null);
        $publishedAt = $post->published_at ?? $post->created_at;

        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $slug,
            'url' => Screens::pathFor('post.show', ['post' => $slug]),
            'categoryName' => $post->category_name,
            'categorySlug' => $categorySlug,
            'categoryUrl' => $categorySlug !== null ? Screens::pathFor('category', ['category' => $categorySlug]) : null,
            'excerpt' => $this->formatter->presentExcerpt($post->excerpt, $post->body_html, $post->body),
            'featuredImageUrl' => $post->featured_image_url,
            'featuredImageSrcset' => $post->featured_image_srcset,
            'readingTimeMinutes' => $post->reading_time_minutes,
            'isPinned' => $post->is_pinned,
            'isLocked' => $post->is_locked,
            'likesCount' => $post->likes_count,
            'dislikesCount' => $post->dislikes_count,
            'votesScore' => $post->likes_count - $post->dislikes_count,
            'commentsCount' => $post->comments_count,
            'viewsCount' => $post->views_count,
            'bookmarksCount' => $post->bookmarks_count,
            'publishedAtHuman' => $this->formatter->humanDate($publishedAt),
            'publishedAtIso' => $this->formatter->isoDate($publishedAt),
            'tags' => $this->taxonomy->presentPostTags($post->tags, $tagSlugs),
            'author' => $this->formatter->presentAuthor($post->author),
        ];
    }
}
