<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Studeo\Blog\Data\BlogCommentData;
use Studeo\Blog\Data\BlogPostDetailData;
use Studeo\Blog\Enums\BlogReactionType;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Models\BlogTag;
use Studeo\Blog\Screens;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\ScreenMap;

/**
 * Projects BlogPostDetailData and flat BlogCommentData DTOs into plain scalar Livewire/Blade arrays.
 */
final class BlogPostPresenter
{
    public function __construct(
        private readonly BlogDisplayFormatter $formatter,
        private readonly BlogSeoService $seo,
        private readonly BlogPostAbilities $abilities,
        private readonly ScreenMap $screens,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function presentPost(
        BlogPostDetailData $detail,
        BlogPost $post,
        string $commentSort,
        ?string $actorId = null,
        bool $isPublic = true,
        ?int $highlightedCommentId = null,
    ): array {
        $post->loadMissing('tags');
        $normalizedSort = BlogListingQuery::normalizeCommentSort($commentSort);
        $highlightedId = $this->positiveId($highlightedCommentId);

        return [
            'post' => $this->presentPostDetail($detail, $post, $actorId),
            'comments' => $this->presentComments($detail->comments, $post, $actorId, $highlightedId),
            'commentSort' => $normalizedSort,
            'highlightedCommentId' => $highlightedId,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentPostDetail(BlogPostDetailData $detail, BlogPost $post, ?string $actorId): array
    {
        $postAbilities = $this->abilities->forPost($actorId, $post);
        $publishedAt = $detail->published_at ?? $detail->created_at;

        return [
            'id' => $detail->id,
            'domId' => 'post',
            'categoryId' => $detail->category_id,
            'categoryName' => $detail->category_name,
            'categorySlug' => $detail->category_slug,
            'categoryUrl' => Screens::pathFor('category', ['category' => $detail->category_slug]),
            'title' => $detail->title,
            'slug' => $detail->slug,
            'url' => Screens::pathFor('post.show', ['post' => $detail->slug]),
            'excerpt' => $this->explicitExcerpt($detail->excerpt),
            'bodyHtml' => $detail->body_html,
            'featuredImageUrl' => $detail->featured_image_url,
            'featuredImageSrcset' => $detail->featured_image_srcset,
            'readingTimeMinutes' => $detail->reading_time_minutes,
            'tags' => $this->presentTags($post),
            'isPinned' => $detail->is_pinned,
            'isLocked' => $detail->is_locked,
            'isEnabled' => $detail->is_enabled,
            'score' => $detail->likes_count - $detail->dislikes_count,
            'likesCount' => $detail->likes_count,
            'dislikesCount' => $detail->dislikes_count,
            'bookmarksCount' => $detail->bookmarks_count,
            'commentsCount' => $detail->comments_count,
            'viewsCount' => $detail->views_count,
            'viewerVote' => $this->voteValue($detail->viewer_vote),
            'viewerBookmarked' => $detail->viewer_bookmarked,
            'publishedAtHuman' => $this->formatter->humanDate($publishedAt),
            'publishedAtIso' => $this->formatter->isoDate($publishedAt),
            'updatedAtHuman' => $this->formatter->humanDate($detail->updated_at),
            'updatedAtIso' => $this->formatter->isoDate($detail->updated_at),
            'author' => $this->formatter->presentAuthor($detail->author),
            'editUrl' => $this->editUrl($detail->slug, $postAbilities['canUpdate']),
            'shareUrl' => $this->seo->postShareUrl($post),
            'abilities' => $postAbilities,
        ];
    }

    /**
     * @return list<array{id: int, name: string, slug: string, url: string}>
     */
    private function presentTags(BlogPost $post): array
    {
        return array_values($post->tags->map(static fn (BlogTag $tag): array => [
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
            'url' => Screens::pathFor('tag', ['tag' => $tag->slug]),
        ])->all());
    }

    /**
     * @param  array<int, BlogCommentData>  $comments
     * @return list<array<string, mixed>>
     */
    private function presentComments(array $comments, BlogPost $post, ?string $actorId, ?int $highlightedId): array
    {
        return array_values(array_map(
            fn (BlogCommentData $comment): array => $this->presentComment($comment, $post, $actorId, $highlightedId),
            $comments,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function presentComment(BlogCommentData $comment, BlogPost $post, ?string $actorId, ?int $highlightedId): array
    {
        $abilities = $this->abilities->forComment($actorId, $comment->id, $post->is_locked, $comment->author_id);

        return [
            'id' => $comment->id,
            'domId' => "comment-{$comment->id}",
            'body' => $abilities['canUpdate'] ? $comment->body : '',
            'bodyHtml' => $comment->body_html,
            'score' => $comment->likes_count - $comment->dislikes_count,
            'likesCount' => $comment->likes_count,
            'dislikesCount' => $comment->dislikes_count,
            'bookmarksCount' => $comment->bookmarks_count,
            'viewerVote' => $this->voteValue($comment->viewer_vote),
            'viewerBookmarked' => $comment->viewer_bookmarked,
            'highlighted' => $this->isHighlighted($comment->id, $highlightedId),
            'createdAtHuman' => $this->formatter->humanDate($comment->created_at),
            'createdAtIso' => $this->formatter->isoDate($comment->created_at),
            'author' => $this->formatter->presentAuthor($comment->author),
            'shareUrl' => $this->seo->postShareUrl($post, commentId: $comment->id),
            'abilities' => $abilities,
        ];
    }

    private function explicitExcerpt(?string $excerpt): ?string
    {
        if ($excerpt === null) {
            return null;
        }

        $trimmed = trim($excerpt);

        return $trimmed === '' ? null : $trimmed;
    }

    private function voteValue(?BlogReactionType $vote): ?string
    {
        return $vote?->value;
    }

    private function isHighlighted(?int $commentId, ?int $highlightedId): bool
    {
        return $commentId !== null && $highlightedId !== null && $commentId === $highlightedId;
    }

    private function editUrl(string $slug, bool $canUpdate): ?string
    {
        if (! $this->screens->provides('post.edit') || ! $canUpdate) {
            return null;
        }

        return Screens::pathFor('post.edit', ['post' => $slug]);
    }

    private function positiveId(?int $id): ?int
    {
        return $id !== null && $id > 0 ? $id : null;
    }
}
