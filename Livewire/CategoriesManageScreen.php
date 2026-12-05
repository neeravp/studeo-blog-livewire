<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Studeo\Blog\Models\BlogCategory;
use Studeo\Blog\Queries\GetBlogCategoriesQuery;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\Support\BlogCategoryAdminHandler;
use Studeo\BlogLivewire\Support\BlogManagementAbilities;
use Studeo\BlogLivewire\Support\BlogNavigation;
use Studeo\BlogLivewire\Support\BlogTaxonomyAdminPresenter;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Authenticated screen for creating, editing, pinning, enabling/disabling, and deleting blog categories.
 */
final class CategoriesManageScreen extends Screen
{
    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $order = '0';

    public ?string $actionError = null;

    public ?string $statusMessage = null;

    public function mount(): void
    {
        app(BlogManagementAbilities::class)->ensureCanManageCategories($this->requireActorId());
    }

    public function startEdit(int $categoryId): void
    {
        $this->clearNotices();
        $this->resetValidation();
        $category = BlogCategory::query()->find($categoryId);

        if (! $category instanceof BlogCategory) {
            $this->actionError = (string) __('blog-livewire::blog.categories_manage.not_found');

            return;
        }

        $this->populateForm($category);
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
        $this->resetValidation();
        $this->clearNotices();
    }

    public function saveCategory(): void
    {
        $actorId = $this->prepareSave();
        $wasEditing = $this->editingId !== null;
        $error = app(BlogCategoryAdminHandler::class)->save($this->editingId, $this->name, $this->slug, $this->description, $this->order, $actorId);
        $messageKey = $wasEditing ? 'blog.categories_manage.updated' : 'blog.categories_manage.created';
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

    public function togglePin(int $categoryId): void
    {
        $this->clearNotices();
        $error = app(BlogCategoryAdminHandler::class)->togglePin($categoryId, $this->requireActorId());
        $this->applyOutcome($error, (string) __('blog-livewire::blog.categories_manage.updated'));
    }

    public function toggleEnabled(int $categoryId): void
    {
        $this->clearNotices();
        $error = app(BlogCategoryAdminHandler::class)->toggleEnabled($categoryId, $this->requireActorId());
        $this->applyOutcome($error, (string) __('blog-livewire::blog.categories_manage.updated'));
    }

    public function deleteCategory(int $categoryId): void
    {
        $this->clearNotices();
        $error = app(BlogCategoryAdminHandler::class)->delete($categoryId, $this->requireActorId());
        $this->applyOutcome($error, (string) __('blog-livewire::blog.categories_manage.deleted'));

        if ($this->shouldResetDeletedForm($categoryId, $error)) {
            $this->resetForm();
        }
    }

    private function ensureCanSave(string $actorId): void
    {
        $abilities = app(BlogManagementAbilities::class);
        $allowed = $this->editingId !== null
            ? $abilities->categoryPermissions($actorId, $this->editingId)['canUpdate']
            : $abilities->canCreateCategory($actorId);

        if (! $allowed) {
            abort(403);
        }
    }

    private function shouldResetDeletedForm(int $categoryId, ?string $error): bool
    {
        return $this->editingId === $categoryId && $error === null;
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::livewire.categories-manage-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('blog-livewire::blog.categories_manage.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(BlogSeoService::class)->forScreen('categories.manage', title: $this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $actorId = $this->requireActorId();
        $abilities = app(BlogManagementAbilities::class);
        $abilities->ensureCanManageCategories($actorId);

        $categories = app(GetBlogCategoriesQuery::class)(includeDisabled: true);

        return [
            'navigation' => app(BlogNavigation::class)->build('categories.manage'),
            'categories' => app(BlogTaxonomyAdminPresenter::class)->presentCategories($categories, $actorId),
            'canCreate' => $abilities->canCreateCategory($actorId),
            'canSubmitForm' => $this->editingId !== null
                ? $abilities->categoryPermissions($actorId, $this->editingId)['canUpdate']
                : $abilities->canCreateCategory($actorId),
        ];
    }

    private function populateForm(BlogCategory $category): void
    {
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->description = (string) ($category->description ?? '');
        $this->order = (string) $category->order;
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->slug = '';
        $this->description = '';
        $this->order = '0';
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
}
