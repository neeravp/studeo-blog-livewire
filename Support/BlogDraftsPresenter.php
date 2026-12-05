<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Studeo\Blog\Data\BlogPostData;
use Studeo\Blog\Enums\BlogContentStatus;
use Studeo\Blog\Queries\GetAuthorPostsQuery;
use Studeo\Blog\Screens;

/**
 * Queries and projects author drafts and Editorial Queue (All Authors) listings into scalar Livewire arrays.
 */
final class BlogDraftsPresenter
{
    public const array STATES = ['draft', 'scheduled', 'published', 'all'];

    public const array SCOPES = ['mine', 'all'];

    public function __construct(
        private readonly Container $container,
        private readonly BlogEditorialQueueQuery $editorialQueue,
        private readonly BlogDisplayFormatter $formatter,
        private readonly BlogPostAbilities $abilities,
    ) {}

    public static function normalizeState(?string $state): string
    {
        $candidate = is_string($state) ? strtolower(trim($state)) : 'draft';

        return in_array($candidate, self::STATES, true) ? $candidate : 'draft';
    }

    public static function normalizeScope(?string $scope, bool $canViewAll): string
    {
        if (! $canViewAll) {
            return 'mine';
        }

        $candidate = is_string($scope) ? strtolower(trim($scope)) : 'mine';

        return in_array($candidate, self::SCOPES, true) ? $candidate : 'mine';
    }

    /**
     * @return array{items: list<array<string, mixed>>, pagination: array<string, mixed>}
     */
    public function queryAndPresent(
        string $actorId,
        string $state,
        string $scope,
        bool $canViewAll,
        int $page = 1,
        int $perPage = 20,
    ): array {
        $normalizedState = self::normalizeState($state);
        $normalizedScope = self::normalizeScope($scope, $canViewAll);
        $paginator = $normalizedScope === 'all'
            ? $this->editorialQueue->paginate($normalizedState, $perPage, $page)
            : $this->queryMine($actorId, $normalizedState, $perPage, $page);

        return $this->presentPaginator($paginator, $actorId, $normalizedState, $normalizedScope);
    }

    /**
     * @return LengthAwarePaginator<int, BlogPostData>
     */
    private function queryMine(string $actorId, string $state, int $perPage, int $page): LengthAwarePaginator
    {
        /** @var GetAuthorPostsQuery $query */
        $query = $this->container->make(GetAuthorPostsQuery::class);

        return $query($actorId, $state, $perPage, $page);
    }

    /**
     * @param  LengthAwarePaginator<int, BlogPostData>  $paginator
     * @return array{items: list<array<string, mixed>>, pagination: array<string, mixed>}
     */
    private function presentPaginator(LengthAwarePaginator $paginator, string $actorId, string $state, string $scope): array
    {
        /** @var list<BlogPostData> $items */
        $items = array_values($paginator->items());
        $params = array_filter([
            'state' => $state !== 'draft' ? $state : null,
            'scope' => $scope !== 'mine' ? $scope : null,
        ], static fn (?string $value): bool => $value !== null);

        return [
            'items' => array_map(fn (BlogPostData $post): array => $this->presentRow($post, $actorId), $items),
            'pagination' => BlogPagination::build($paginator, Screens::pathFor('drafts'), $params),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentRow(BlogPostData $post, string $actorId): array
    {
        $postId = (int) $post->id;
        $slug = (string) $post->slug;
        $editorial = $this->editorialState($post);
        $moderation = $this->moderationValue($post->status);
        $rowAbilities = $this->abilities->forDraftRow($actorId, $postId);
        $isPublic = $editorial === 'published' && $moderation === BlogContentStatus::Active->value && $post->is_enabled;

        return [
            'id' => $postId,
            'title' => $post->title,
            'slug' => $slug,
            'categoryName' => $post->category_name,
            'editorialState' => $editorial,
            'editorialLabel' => (string) __("blog-livewire::blog.drafts.states.{$editorial}"),
            'moderationStatus' => $moderation,
            'moderationLabel' => (string) __("blog-livewire::blog.drafts.moderation.{$moderation}"),
            'isEnabled' => $post->is_enabled,
            'author' => $this->formatter->presentAuthor($post->author),
            'timestampHuman' => $this->formatter->humanDate($post->published_at ?? $post->updated_at ?? $post->created_at),
            'timestampIso' => $this->formatter->isoDate($post->published_at ?? $post->updated_at ?? $post->created_at),
            'editUrl' => $rowAbilities['canUpdate'] ? Screens::pathFor('post.edit', ['post' => $slug]) : null,
            'showUrl' => $isPublic ? Screens::pathFor('post.show', ['post' => $slug]) : null,
            'canPublishNow' => $rowAbilities['canPublish'] && $editorial !== 'published',
            'canUnpublish' => $rowAbilities['canPublish'] && $editorial !== 'draft',
        ];
    }

    private function editorialState(BlogPostData $post): string
    {
        if ($post->published_at === null) {
            return 'draft';
        }

        $parsed = is_string($post->published_at) ? Carbon::parse($post->published_at) : $post->published_at;

        return $parsed->isFuture() ? 'scheduled' : 'published';
    }

    private function moderationValue(BlogContentStatus|string $status): string
    {
        return $status instanceof BlogContentStatus ? $status->value : $status;
    }
}
