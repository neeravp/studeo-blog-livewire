<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\Support\BlogDraftsPresenter;
use Studeo\BlogLivewire\Support\BlogNavigation;
use Studeo\BlogLivewire\Support\BlogNavigationAbilities;
use Studeo\BlogLivewire\Support\BlogPostInteractionHandler;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Authenticated author drafts and PostPublish-gated Editorial Queue (All Authors) workbench.
 */
final class DraftsScreen extends Screen
{
    use WithPagination;

    #[Url(except: 'draft')]
    public string $state = 'draft';

    #[Url(except: 'mine')]
    public string $scope = 'mine';

    public ?string $actionError = null;

    public ?string $actionNotice = null;

    public function mount(): void
    {
        $actorId = $this->requireActorId();
        $abilities = app(BlogNavigationAbilities::class);
        $this->ensureCanAccessDrafts($abilities, $actorId);

        $this->state = BlogDraftsPresenter::normalizeState($this->state);
        $this->scope = BlogDraftsPresenter::normalizeScope($this->scope, $abilities->canPublishPost($actorId));
    }

    public function selectState(string $state): void
    {
        $this->state = BlogDraftsPresenter::normalizeState($state);
        $this->resetPage();
    }

    public function selectScope(string $scope): void
    {
        $canViewAll = app(BlogNavigationAbilities::class)->canPublishPost($this->requireActorId());
        $this->scope = BlogDraftsPresenter::normalizeScope($scope, $canViewAll);
        $this->resetPage();
    }

    public function publishPost(int $postId): void
    {
        $this->actionError = null;
        $this->actionNotice = null;
        $actorId = $this->requireActorId();
        $post = $this->findPost($postId);
        $result = app(BlogPostInteractionHandler::class)->publishPost($post, $actorId);
        $this->actionNotice = $result['flash'];
        $this->actionError = $result['error'];
    }

    public function unpublishPost(int $postId): void
    {
        $this->actionError = null;
        $this->actionNotice = null;
        $actorId = $this->requireActorId();
        $post = $this->findPost($postId);
        $result = app(BlogPostInteractionHandler::class)->unpublishPost($post, $actorId, 'drafts');
        $this->actionNotice = $result['flash'];
        $this->actionError = $result['error'];
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::livewire.drafts-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('blog-livewire::blog.drafts.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(BlogSeoService::class)->forScreen('drafts', title: $this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $actorId = $this->requireActorId();
        $abilities = app(BlogNavigationAbilities::class);
        $this->ensureCanAccessDrafts($abilities, $actorId);
        $canViewEditorialQueue = $abilities->canPublishPost($actorId);
        $state = BlogDraftsPresenter::normalizeState($this->state);
        $scope = BlogDraftsPresenter::normalizeScope($this->scope, $canViewEditorialQueue);

        return [
            'navigation' => app(BlogNavigation::class)->build('drafts'),
            'state' => $state,
            'scope' => $scope,
            'canViewEditorialQueue' => $canViewEditorialQueue,
            'canWritePost' => $abilities->canCreatePost($actorId),
            'drafts' => app(BlogDraftsPresenter::class)->queryAndPresent($actorId, $state, $scope, $canViewEditorialQueue, $this->currentPage()),
        ];
    }

    private function ensureCanAccessDrafts(BlogNavigationAbilities $abilities, string $actorId): void
    {
        if (! $abilities->canAccessDrafts($actorId)) {
            abort(403);
        }
    }

    private function findPost(int $postId): BlogPost
    {
        $post = BlogPost::query()->find($postId);

        if (! $post instanceof BlogPost) {
            abort(404);
        }

        return $post;
    }

    private function currentPage(): int
    {
        return max(1, (int) $this->getPage());
    }
}
