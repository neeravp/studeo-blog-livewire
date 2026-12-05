<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Support\Carbon;
use Studeo\Blog\Data\BlogPostInput;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Rules\PostRules;

/**
 * Validates Livewire post forms and maps scalar inputs into BlogPostInput DTOs.
 */
final class BlogPostPayloadBuilder
{
    /**
     * @return array<string, list<string>>
     */
    public function createRules(string $publishMode): array
    {
        $base = $this->sharedRules(PostRules::rules());

        if ($publishMode === 'schedule') {
            $base['publishedAt'] = ['required', 'date', 'after:now'];
        }

        return $base;
    }

    /**
     * @return array<string, list<string>>
     */
    public function editRules(): array
    {
        return $this->sharedRules(PostRules::rules());
    }

    /**
     * @return array<string, list<string>>
     */
    public function scheduleRules(): array
    {
        return ['scheduledAt' => ['required', 'date', 'after:now']];
    }

    /**
     * @param  array<int, string>  $selectedTags
     * @return list<string>
     */
    public function mergeTags(array $selectedTags, string $rawTags): array
    {
        $combined = [...$selectedTags, ...explode(',', $rawTags)];
        $normalized = [];

        foreach ($combined as $candidate) {
            $trimmed = trim((string) $candidate);

            if ($trimmed !== '') {
                $normalized[] = $trimmed;
            }
        }

        return array_values(array_unique($normalized));
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function fromCreateForm(string $actorId, bool $canPublish, array $fields): BlogPostInput
    {
        return BlogPostInput::fromValidated([
            'category_id' => $this->intField($fields['categoryId'] ?? 0),
            'author_id' => $actorId,
            'title' => trim($this->stringField($fields['title'] ?? '')),
            'body' => $this->stringField($fields['body'] ?? ''),
            'slug' => $this->nullableText($this->nullableStringField($fields['slug'] ?? null)),
            'excerpt' => $this->nullableText($this->nullableStringField($fields['excerpt'] ?? null)),
            'featured_image_id' => $this->nullableIntField($fields['featuredImageId'] ?? null),
            'published_at' => $this->resolveCreateTimestamp(
                $this->stringField($fields['publishMode'] ?? 'draft'),
                $this->stringField($fields['publishedAt'] ?? ''),
                $canPublish,
            ),
            'tags' => $this->mergeTags($this->stringList($fields['selectedTags'] ?? []), $this->stringField($fields['tagsInput'] ?? '')),
        ]);
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function fromUpdateForm(BlogPost $post, array $fields): BlogPostInput
    {
        return BlogPostInput::fromValidated([
            'category_id' => $this->intField($fields['categoryId'] ?? 0),
            'author_id' => $post->author_id,
            'title' => trim($this->stringField($fields['title'] ?? '')),
            'body' => $this->stringField($fields['body'] ?? ''),
            'slug' => $this->nullableText($this->nullableStringField($fields['slug'] ?? null)) ?? $post->slug,
            'excerpt' => $this->nullableText($this->nullableStringField($fields['excerpt'] ?? null)),
            'featured_image_id' => $this->nullableIntField($fields['featuredImageId'] ?? null),
            'tags' => $this->mergeTags($this->stringList($fields['selectedTags'] ?? []), $this->stringField($fields['tagsInput'] ?? '')),
        ]);
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public function editFormState(BlogPost $model, array $meta): array
    {
        return [
            'categoryId' => $model->category_id,
            'title' => $model->title,
            'slug' => $model->slug,
            'excerpt' => $model->excerpt,
            'body' => $model->body,
            'selectedTags' => array_values($model->tags->pluck('name')->all()),
            'featuredImageId' => $model->featured_image_id,
            'featuredImageUrl' => $this->nullableStringField($meta['featuredImageUrl'] ?? null),
            'featuredImageSrcset' => $this->nullableStringField($meta['featuredImageSrcset'] ?? null),
            'scheduledAt' => $this->stringField($meta['scheduledAtInput'] ?? ''),
        ];
    }

    public function nullableText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    public function resolveCreateTimestamp(string $publishMode, string $publishedAt, bool $canPublish): ?Carbon
    {
        if (! $canPublish) {
            return null;
        }

        return match ($publishMode) {
            'publish' => Carbon::now(),
            'schedule' => Carbon::parse($publishedAt),
            default => null,
        };
    }

    /**
     * @param  array<string, list<string>>  $rules
     * @return array<string, list<string>>
     */
    private function sharedRules(array $rules): array
    {
        return [
            'categoryId' => $rules['category_id'],
            'title' => $rules['title'],
            'slug' => $rules['slug'],
            'excerpt' => $rules['excerpt'],
            'body' => $rules['body'],
            'featuredImageId' => $rules['featured_image_id'],
        ];
    }

    private function intField(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    private function nullableIntField(mixed $value): ?int
    {
        return is_int($value) ? $value : null;
    }

    private function stringField(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private function nullableStringField(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_map(static fn (mixed $item): string => is_string($item) ? $item : '', $value));
    }
}
