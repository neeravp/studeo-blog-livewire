<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Pagination\LengthAwarePaginator;
use Studeo\Blog\Data\BlogBookmarkData;
use Studeo\Blog\Screens;

/**
 * Projects paginated user bookmark DTOs into plain scalar arrays with flat post and #comment-{id} deep links.
 */
final class BlogBookmarkPresenter
{
    public function __construct(
        private readonly BlogDisplayFormatter $formatter,
    ) {}

    /**
     * @param  LengthAwarePaginator<int, BlogBookmarkData>  $paginator
     * @return array<string, mixed>
     */
    public function presentPaginator(LengthAwarePaginator $paginator): array
    {
        /** @var list<BlogBookmarkData> $items */
        $items = array_values($paginator->items());

        return [
            'items' => array_map($this->presentBookmark(...), $items),
            'pagination' => BlogPagination::build($paginator, Screens::pathFor('bookmarks'), []),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentBookmark(BlogBookmarkData $bookmark): array
    {
        return [
            'reactionId' => $bookmark->reaction_id,
            'targetType' => $bookmark->reactable_type,
            'targetId' => $bookmark->reactable_id,
            'targetLabel' => $this->targetLabel($bookmark->reactable_type),
            'postId' => $bookmark->post_id,
            'postTitle' => $bookmark->post_title,
            'postSlug' => $bookmark->post_slug,
            'url' => $this->deepLinkUrl($bookmark),
            'bodyHtml' => $bookmark->body_html,
            'bookmarkedAtHuman' => $this->formatter->humanDate($bookmark->bookmarked_at),
            'bookmarkedAtIso' => $this->formatter->isoDate($bookmark->bookmarked_at),
            'author' => $this->formatter->presentAuthor($bookmark->author),
        ];
    }

    private function targetLabel(string $type): string
    {
        return $type === 'comment'
            ? (string) __('blog-livewire::blog.bookmarks.types.comment')
            : (string) __('blog-livewire::blog.bookmarks.types.post');
    }

    private function deepLinkUrl(BlogBookmarkData $bookmark): string
    {
        $base = Screens::pathFor('post.show', ['post' => $bookmark->post_slug]);

        return $bookmark->reactable_type === 'comment'
            ? "{$base}#comment-{$bookmark->reactable_id}"
            : $base;
    }
}
