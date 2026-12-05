<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Livewire\WithPagination;
use Studeo\Blog\Models\BlogTag;
use Studeo\Blog\Queries\GetBlogTagsQuery;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\Support\BlogManagementAbilities;
use Studeo\BlogLivewire\Support\BlogNavigation;
use Studeo\BlogLivewire\Support\BlogTagAdminHandler;
use Studeo\BlogLivewire\Support\BlogTaxonomyAdminPresenter;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Authenticated screen for creating, editing, and deleting blog tags with publicly visible post counts.
 */
final class TagsManageScreen extends Screen
{
    use WithPagination;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public ?string $actionError = null;

    public ?string $statusMessage = null;

    public function mount(): void
    {
        app(BlogManagementAbilities::class)->ensureCanManageTags($this->requireActorId());
    }

    public function startEdit(int $tagId): void
    {
        $this->clearNotices();
        $this->resetValidation();
        $tag = BlogTag::query()->find($tagId);

        if (! $tag instanceof BlogTag) {
            $this->actionError = (string) __('blog-livewire::blog.tags_manage.not_found');

            return;
        }

        $this->editingId = $tag->id;
        $this->name = $tag->name;
        $this->slug = $tag->slug;
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
        $this->resetValidation();
        $this->clearNotices();
    }

    public function saveTag(): void
    {
        $actorId = $this->prepareSave();
        $wasEditing = $this->editingId !== null;
        $error = app(BlogTagAdminHandler::class)->save($this->editingId, $this->name, $this->slug, $actorId);
        $messageKey = $wasEditing ? 'blog.tags_manage.updated' : 'blog.tags_manage.created';
        $this->applyOutcome($error, (string) __("blog-livewire::{$messageKey}"));

        if ($error === null) {
            $this->resetForm();
        }
    }

    private function prepareSave(): string
    {
        $this->clearNotices();
        $this->resetValidation();
        $actorId = $this->requireActorId();
        $this->ensureCanSave($actorId);

        return $actorId;
    }

    public function deleteTag(int $tagId): void
    {
        $this->clearNotices();
        $error = app(BlogTagAdminHandler::class)->delete($tagId, $this->requireActorId());
        $this->applyOutcome($error, (string) __('blog-livewire::blog.tags_manage.deleted'));

        if ($this->shouldResetDeletedForm($tagId, $error)) {
            $this->resetForm();
        }
    }

    private function ensureCanSave(string $actorId): void
    {
        $abilities = app(BlogManagementAbilities::class);
        $allowed = $this->editingId !== null
            ? $abilities->tagPermissions($actorId, $this->editingId)['canUpdate']
            : $abilities->canCreateTag($actorId);

        if (! $allowed) {
            abort(403);
        }
    }

    private function shouldResetDeletedForm(int $tagId, ?string $error): bool
    {
        return $this->editingId === $tagId && $error === null;
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::livewire.tags-manage-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('blog-livewire::blog.tags_manage.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(BlogSeoService::class)->forScreen('tags.manage', title: $this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $actorId = $this->requireActorId();
        $abilities = app(BlogManagementAbilities::class);
        $abilities->ensureCanManageTags($actorId);

        $tags = app(GetBlogTagsQuery::class)(null);

        return [
            'navigation' => app(BlogNavigation::class)->build('tags.manage'),
            'tags' => app(BlogTaxonomyAdminPresenter::class)->presentPaginatedTags($tags, $this->currentPage(), 20, $actorId),
            'canCreate' => $abilities->canCreateTag($actorId),
            'canSubmitForm' => $this->editingId !== null
                ? $abilities->tagPermissions($actorId, $this->editingId)['canUpdate']
                : $abilities->canCreateTag($actorId),
        ];
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->slug = '';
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
