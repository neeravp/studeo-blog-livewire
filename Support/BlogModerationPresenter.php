<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Studeo\Blog\Data\BlogModerationFlagData;
use Studeo\Blog\Data\BlogModerationItemData;
use Studeo\Blog\Data\BlogUserSuspensionData;
use Studeo\Blog\Enums\BlogContentStatus;
use Studeo\Blog\Screens;

/**
 * Projects moderation queue items, flag details, and active user suspensions into non-PII scalar arrays.
 */
final class BlogModerationPresenter
{
    public function __construct(
        private readonly BlogDisplayFormatter $formatter,
        private readonly BlogManagementAbilities $abilities,
    ) {}

    /**
     * @param  LengthAwarePaginator<int, BlogModerationItemData>  $paginator
     * @return array<string, mixed>
     */
    public function presentQueuePaginator(LengthAwarePaginator $paginator, string $actorId, string $typeFilter): array
    {
        /** @var list<BlogModerationItemData> $items */
        $items = array_values($paginator->items());
        $params = $typeFilter !== '' ? ['type' => $typeFilter] : [];

        return [
            'items' => array_map(fn (BlogModerationItemData $item): array => $this->presentQueueItem($item, $actorId), $items),
            'pagination' => BlogListingQuery::buildPagination($paginator, Screens::pathFor('moderation'), $params),
        ];
    }

    /**
     * @return array{items: list<mixed>, pagination: array<string, mixed>}
     */
    public function presentEmptyQueue(): array
    {
        $empty = new LengthAwarePaginator([], 0, 20, 1);

        return [
            'items' => [],
            'pagination' => BlogListingQuery::buildPagination($empty, Screens::pathFor('moderation'), []),
        ];
    }

    /**
     * @param  LengthAwarePaginator<int, BlogUserSuspensionData>  $paginator
     * @return array<string, mixed>
     */
    public function presentSuspensionsPaginator(LengthAwarePaginator $paginator): array
    {
        /** @var list<BlogUserSuspensionData> $items */
        $items = array_values($paginator->items());

        return [
            'items' => array_map($this->presentSuspension(...), $items),
            'pagination' => BlogListingQuery::buildPagination($paginator, Screens::pathFor('moderation'), ['tab' => 'suspensions']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentQueueItem(BlogModerationItemData $item, string $actorId): array
    {
        return [
            'key' => "{$item->content_type}-{$item->content_id}",
            'contentType' => $item->content_type,
            'contentTypeLabel' => $this->contentTypeLabel($item->content_type),
            'contentId' => $item->content_id,
            'postId' => $item->post_id,
            'postTitle' => $item->post_title ?? (string) __('blog-livewire::blog.post.fallback_title'),
            'postSlug' => $item->post_slug,
            'targetUrl' => $this->targetUrl($item),
            'status' => $item->status->value,
            'statusLabel' => $item->status->label(),
            'statusVariant' => $this->statusVariant($item->status),
            'bodyHtml' => $item->body_html,
            'isInline' => $item->content_type === 'comment',
            'unresolvedFlagsCount' => $item->unresolved_flags_count,
            'flags' => array_values(array_map($this->presentFlag(...), $item->flags)),
            'authorId' => $item->author_id,
            'author' => $this->formatter->presentAuthor($item->author),
            'createdAtHuman' => $this->formatter->humanDate($item->created_at),
            'createdAtIso' => $this->formatter->isoDate($item->created_at),
            'canModerate' => $this->abilities->canModerateType($actorId, $item->content_type, $item->content_id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentFlag(BlogModerationFlagData $flag): array
    {
        return [
            'id' => $flag->id,
            'userId' => $flag->user_id,
            'reason' => $flag->reason->value,
            'reasonLabel' => $flag->reason->label(),
            'notes' => $flag->notes,
            'createdAtHuman' => $this->formatter->humanDate($flag->created_at),
            'createdAtIso' => $this->formatter->isoDate($flag->created_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentSuspension(BlogUserSuspensionData $suspension): array
    {
        return [
            'id' => $suspension->id,
            'userId' => $suspension->user_id,
            'reason' => $suspension->reason,
            'user' => $this->formatter->presentAuthor($suspension->user),
            'isPermanent' => $suspension->suspended_until === null,
            'suspendedUntilHuman' => $this->formatter->humanDate($suspension->suspended_until),
            'suspendedUntilIso' => $this->formatter->isoDate($suspension->suspended_until),
            'suspendedUntilDate' => $this->formatDateOnly($suspension->suspended_until),
            'createdAtHuman' => $this->formatter->humanDate($suspension->created_at),
            'createdAtIso' => $this->formatter->isoDate($suspension->created_at),
        ];
    }

    private function contentTypeLabel(string $type): string
    {
        return $type === 'comment'
            ? (string) __('blog-livewire::blog.bookmarks.types.comment')
            : (string) __('blog-livewire::blog.bookmarks.types.post');
    }

    private function statusVariant(BlogContentStatus $status): string
    {
        return match ($status) {
            BlogContentStatus::Active => 'success',
            BlogContentStatus::PendingModeration, BlogContentStatus::Flagged => 'warning',
            BlogContentStatus::Spam => 'danger',
        };
    }

    private function targetUrl(BlogModerationItemData $item): ?string
    {
        if ($item->post_slug === null || $item->post_slug === '') {
            return null;
        }

        if ($item->status !== BlogContentStatus::Active) {
            return Screens::pathFor('post.edit', ['post' => $item->post_slug]);
        }

        $base = Screens::pathFor('post.show', ['post' => $item->post_slug]);

        return $item->content_type === 'comment' ? "{$base}#comment-{$item->content_id}" : $base;
    }

    private function formatDateOnly(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_string($value) && $value !== '') {
            return Carbon::parse($value)->format('Y-m-d');
        }

        return null;
    }
}
