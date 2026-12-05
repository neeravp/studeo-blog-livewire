<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Studeo\Blog\Actions\DeleteBlogCategoryAction;
use Studeo\Blog\Actions\PinBlogCategoryAction;
use Studeo\Blog\Actions\SaveBlogCategoryAction;
use Studeo\Blog\Actions\ToggleBlogCategoryEnabledAction;
use Studeo\Blog\Data\BlogCategoryInput;
use Studeo\Blog\Exceptions\BlogException;
use Studeo\Blog\Models\BlogCategory;
use Studeo\Blog\Rules\CategoryRules;
use Studeo\Blog\Support\Slugs;
use Studeo\Blog\Support\Tables;

/**
 * Validates category inputs against CategoryRules and runs Save/Pin/Enable/Delete category actions.
 */
final class BlogCategoryAdminHandler
{
    public function __construct(
        private readonly Container $container,
        private readonly ValidationFactory $validator,
    ) {}

    public function save(?int $editingId, string $name, string $slug, string $description, string $order, string $actorId): ?string
    {
        $category = $this->resolveCategory($editingId);

        if ($this->isMissingEditTarget($editingId, $category)) {
            return (string) __('blog-livewire::blog.categories_manage.not_found');
        }

        $input = $this->validateAndBuildInput($category, $name, $slug, $description, $order);

        /** @var SaveBlogCategoryAction $action */
        $action = $this->container->make(SaveBlogCategoryAction::class);

        try {
            $action($input, $actorId, $category);

            return null;
        } catch (BlogException $exception) {
            return $exception->getMessage();
        }
    }

    public function togglePin(int $categoryId, string $actorId): ?string
    {
        $category = BlogCategory::query()->find($categoryId);

        if (! $category instanceof BlogCategory) {
            return (string) __('blog-livewire::blog.categories_manage.not_found');
        }

        /** @var PinBlogCategoryAction $action */
        $action = $this->container->make(PinBlogCategoryAction::class);

        try {
            $action($category, $actorId, ! $category->is_pinned);

            return null;
        } catch (BlogException $exception) {
            return $exception->getMessage();
        }
    }

    public function toggleEnabled(int $categoryId, string $actorId): ?string
    {
        $category = BlogCategory::query()->find($categoryId);

        if (! $category instanceof BlogCategory) {
            return (string) __('blog-livewire::blog.categories_manage.not_found');
        }

        /** @var ToggleBlogCategoryEnabledAction $action */
        $action = $this->container->make(ToggleBlogCategoryEnabledAction::class);

        try {
            $action($category, $actorId, ! $category->is_enabled);

            return null;
        } catch (BlogException $exception) {
            return $exception->getMessage();
        }
    }

    public function delete(int $categoryId, string $actorId): ?string
    {
        $category = BlogCategory::query()->find($categoryId);

        if (! $category instanceof BlogCategory) {
            return (string) __('blog-livewire::blog.categories_manage.not_found');
        }

        /** @var DeleteBlogCategoryAction $action */
        $action = $this->container->make(DeleteBlogCategoryAction::class);

        try {
            $action($category, $actorId);

            return null;
        } catch (BlogException $exception) {
            return $exception->getMessage();
        }
    }

    private function resolveCategory(?int $editingId): ?BlogCategory
    {
        return $editingId === null ? null : BlogCategory::query()->find($editingId);
    }

    private function isMissingEditTarget(?int $editingId, ?BlogCategory $category): bool
    {
        return $editingId !== null && ! $category instanceof BlogCategory;
    }

    private function validateAndBuildInput(?BlogCategory $existing, string $name, string $slug, string $description, string $order): BlogCategoryInput
    {
        $payload = [
            'name' => trim($name),
            'slug' => $this->nullableString($slug),
            'description' => $this->nullableString($description),
            'order' => $this->nullableString($order),
        ];

        $validated = $this->runValidation($payload, $existing?->id);
        $this->ensureAutoSlugUnique($validated, $existing);

        return BlogCategoryInput::fromValidated($validated);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function runValidation(array $payload, ?int $ignoreId): array
    {
        $table = Tables::name('categories');
        $rules = CategoryRules::rules();
        $rules['name'] = [...$rules['name'], Rule::unique($table, 'name')->ignore($ignoreId)];
        $rules['slug'] = [...$rules['slug'], Rule::unique($table, 'slug')->ignore($ignoreId)];
        $validator = $this->validator->make($payload, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        return $validated;
    }

    /** @param array<string, mixed> $validated */
    private function ensureAutoSlugUnique(array $validated, ?BlogCategory $existing): void
    {
        if ($validated['slug'] !== null) {
            return;
        }

        $candidate = Slugs::normalize(null, $existing?->slug, (string) $validated['name'], 'category');
        $query = BlogCategory::query()->where('slug', $candidate);

        if ($existing !== null) {
            $query->whereKeyNot($existing->id);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages(['slug' => __('validation.unique', ['attribute' => 'slug'])]);
        }
    }

    private function nullableString(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
