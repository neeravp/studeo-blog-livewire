<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Studeo\Blog\Actions\DeleteBlogTagAction;
use Studeo\Blog\Actions\SaveBlogTagAction;
use Studeo\Blog\Data\BlogTagInput;
use Studeo\Blog\Exceptions\BlogException;
use Studeo\Blog\Models\BlogTag;
use Studeo\Blog\Rules\TagRules;
use Studeo\Blog\Support\Slugs;
use Studeo\Blog\Support\Tables;

/**
 * Validates tag inputs against TagRules and runs Save/Delete tag actions with fresh container bindings.
 */
final class BlogTagAdminHandler
{
    public function __construct(
        private readonly Container $container,
        private readonly ValidationFactory $validator,
    ) {}

    public function save(?int $editingId, string $name, string $slug, string $actorId): ?string
    {
        $tag = $this->resolveTag($editingId);

        if ($this->isMissingEditTarget($editingId, $tag)) {
            return (string) __('blog-livewire::blog.tags_manage.not_found');
        }

        $input = $this->validateAndBuildInput($tag, $name, $slug);

        /** @var SaveBlogTagAction $action */
        $action = $this->container->make(SaveBlogTagAction::class);

        try {
            $action($input, $actorId, $tag);

            return null;
        } catch (BlogException $exception) {
            return $exception->getMessage();
        }
    }

    public function delete(int $tagId, string $actorId): ?string
    {
        $tag = BlogTag::query()->find($tagId);

        if (! $tag instanceof BlogTag) {
            return (string) __('blog-livewire::blog.tags_manage.not_found');
        }

        /** @var DeleteBlogTagAction $action */
        $action = $this->container->make(DeleteBlogTagAction::class);

        try {
            $action($tag, $actorId);

            return null;
        } catch (BlogException $exception) {
            return $exception->getMessage();
        }
    }

    private function resolveTag(?int $editingId): ?BlogTag
    {
        return $editingId === null ? null : BlogTag::query()->find($editingId);
    }

    private function isMissingEditTarget(?int $editingId, ?BlogTag $tag): bool
    {
        return $editingId !== null && ! $tag instanceof BlogTag;
    }

    private function validateAndBuildInput(?BlogTag $existing, string $name, string $slug): BlogTagInput
    {
        $payload = [
            'name' => trim($name),
            'slug' => $this->nullableString($slug),
        ];

        $validated = $this->runValidation($payload, $existing?->id);
        $this->ensureAutoSlugUnique($validated, $existing);

        return BlogTagInput::fromValidated($validated);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function runValidation(array $payload, ?int $ignoreId): array
    {
        $table = Tables::name('tags');
        $rules = TagRules::rules();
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
    private function ensureAutoSlugUnique(array $validated, ?BlogTag $existing): void
    {
        if ($validated['slug'] !== null) {
            return;
        }

        $candidate = Slugs::normalize(null, $existing?->slug, (string) $validated['name'], 'tag');
        $query = BlogTag::query()->where('slug', $candidate);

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
