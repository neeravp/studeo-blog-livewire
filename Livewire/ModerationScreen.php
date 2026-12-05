<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Studeo\Blog\Queries\GetActiveSuspensionsQuery;
use Studeo\Blog\Queries\GetPendingModerationQueueQuery;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\Support\BlogManagementAbilities;
use Studeo\BlogLivewire\Support\BlogModerationHandler;
use Studeo\BlogLivewire\Support\BlogModerationPresenter;
use Studeo\BlogLivewire\Support\BlogNavigation;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Ability-scoped flat moderation queue and active user suspension management screen.
 */
final class ModerationScreen extends Screen
{
    use WithPagination;

    #[Url(except: null)]
    public ?string $tab = null;

    #[Url(as: 'type', except: null)]
    public ?string $typeFilter = null;

    public string $suspendUserId = '';

    public string $suspendReason = '';

    public string $suspendedUntil = '';

    public ?string $actionError = null;

    public ?string $statusMessage = null;

    public function mount(): void
    {
        app(BlogManagementAbilities::class)->ensureCanAccessModeration($this->requireActorId());
    }

    public function selectTab(string $tab): void
    {
        $this->tab = $tab === 'suspensions' ? 'suspensions' : null;
        $this->resetPage();
    }

    public function selectType(string $type): void
    {
        $this->typeFilter = in_array($type, ['post', 'comment'], true) ? $type : null;
        $this->tab = null;
        $this->resetPage();
    }

    public function moderateItem(string $contentType, int $contentId, string $status): void
    {
        $this->clearNotices();
        $actorId = $this->requireActorId();

        if (! app(BlogManagementAbilities::class)->canModerateType($actorId, $contentType, $contentId)) {
            abort(403);
        }

        $error = app(BlogModerationHandler::class)->moderate($contentType, $contentId, $status, $actorId);
        $this->applyOutcome($error, (string) __('blog-livewire::blog.moderation.item_updated'));
    }

    public function suspendUser(): void
    {
        $this->clearNotices();
        $this->resetValidation();
        $actorId = $this->requireActorId();

        if (! app(BlogManagementAbilities::class)->canSuspend($actorId)) {
            abort(403);
        }

        $error = app(BlogModerationHandler::class)->suspendValidated($this->suspendUserId, $this->suspendReason, $this->suspendedUntil, $actorId);
        $this->applyOutcome($error, (string) __('blog-livewire::blog.moderation.user_suspended'));

        if ($error === null) {
            $this->reset('suspendUserId', 'suspendReason', 'suspendedUntil');
        }
    }

    public function unsuspendUser(string $userId): void
    {
        $this->clearNotices();
        $actorId = $this->requireActorId();

        if (! app(BlogManagementAbilities::class)->canSuspend($actorId)) {
            abort(403);
        }

        $error = app(BlogModerationHandler::class)->unsuspend($userId, $actorId);
        $this->applyOutcome($error, (string) __('blog-livewire::blog.moderation.user_unsuspended'));
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::livewire.moderation-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('blog-livewire::blog.moderation.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(BlogSeoService::class)->forScreen('moderation', title: $this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $actorId = $this->requireActorId();
        $abilities = app(BlogManagementAbilities::class);
        $abilities->ensureCanAccessModeration($actorId);

        $grantedTypes = $abilities->grantedQueueTypes($actorId);
        $canSuspend = $abilities->canSuspend($actorId);
        $activeTab = $this->resolveActiveTab($grantedTypes, $canSuspend);

        return [
            'navigation' => app(BlogNavigation::class)->build('moderation'),
            'grantedTypes' => $grantedTypes,
            'canViewQueue' => $grantedTypes !== [],
            'canSuspend' => $canSuspend,
            'activeTab' => $activeTab,
            'activeTypeFilter' => $this->resolveActiveTypeFilter($grantedTypes),
            'queue' => $this->resolveQueue($abilities, $actorId, $grantedTypes),
            'suspensions' => $this->resolveSuspensions($canSuspend),
        ];
    }

    /** @param list<string> $grantedTypes */
    private function resolveActiveTab(array $grantedTypes, bool $canSuspend): string
    {
        if (! $canSuspend) {
            return 'queue';
        }

        if ($grantedTypes === []) {
            return 'suspensions';
        }

        return $this->tab === 'suspensions' ? 'suspensions' : 'queue';
    }

    /** @param list<string> $grantedTypes */
    private function resolveActiveTypeFilter(array $grantedTypes): string
    {
        return $this->typeFilter !== null && in_array($this->typeFilter, $grantedTypes, true) ? $this->typeFilter : '';
    }

    /**
     * @param  list<string>  $grantedTypes
     * @return array<string, mixed>
     */
    private function resolveQueue(BlogManagementAbilities $abilities, string $actorId, array $grantedTypes): array
    {
        $presenter = app(BlogModerationPresenter::class);
        $types = $abilities->resolveRequestedQueueTypes($actorId, $this->typeFilter);

        if ($types === []) {
            return $presenter->presentEmptyQueue();
        }

        $paginator = app(GetPendingModerationQueueQuery::class)($types, 20, $this->currentPage());

        return $presenter->presentQueuePaginator($paginator, $actorId, $this->resolveActiveTypeFilter($grantedTypes));
    }

    /** @return array<string, mixed>|null */
    private function resolveSuspensions(bool $canSuspend): ?array
    {
        if (! $canSuspend) {
            return null;
        }

        $paginator = app(GetActiveSuspensionsQuery::class)(20, $this->currentPage());

        return app(BlogModerationPresenter::class)->presentSuspensionsPaginator($paginator);
    }

    private function applyOutcome(?string $error, string $success): void
    {
        if ($error !== null) {
            $this->actionError = $error;

            return;
        }

        $this->statusMessage = $success;
    }

    private function clearNotices(): void
    {
        $this->actionError = null;
        $this->statusMessage = null;
    }

    private function currentPage(): int
    {
        return max(1, (int) $this->getPage());
    }
}
