<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Livewire\WithPagination;
use Studeo\Blog\Queries\GetUserBookmarksQuery;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\Support\BlogBookmarkPresenter;
use Studeo\BlogLivewire\Support\BlogNavigation;
use Studeo\BlogLivewire\Support\BlogPostInteractionHandler;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Authenticated screen listing paginated saved bookmarks across blog posts and flat comments.
 */
final class BookmarksScreen extends Screen
{
    use WithPagination;

    public ?string $actionError = null;

    public function removeBookmark(string $targetType, int $targetId): void
    {
        $this->actionError = app(BlogPostInteractionHandler::class)->toggleReaction(
            $this->requireActorId(),
            $targetType,
            $targetId,
            'bookmark',
        );
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::livewire.bookmarks-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('blog-livewire::blog.bookmarks.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(BlogSeoService::class)->forScreen('bookmarks', title: $this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $actorId = $this->requireActorId();
        $paginator = app(GetUserBookmarksQuery::class)($actorId, 20, $this->currentPage());

        return [
            'navigation' => app(BlogNavigation::class)->build('bookmarks'),
            'bookmarks' => app(BlogBookmarkPresenter::class)->presentPaginator($paginator),
        ];
    }

    private function currentPage(): int
    {
        return max(1, (int) $this->getPage());
    }
}
