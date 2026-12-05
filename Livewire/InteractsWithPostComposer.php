<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Studeo\BlogLivewire\Support\BlogComposerUploader;

/**
 * Shared Livewire composer state for Markdown tabs, tag selection, inline image uploads, and cover media.
 */
trait InteractsWithPostComposer
{
    /** @var list<string> */
    public array $selectedTags = [];

    public string $tagsInput = '';

    public ?int $featuredImageId = null;

    public ?string $featuredImageUrl = null;

    public ?string $featuredImageSrcset = null;

    public string $composerTab = 'write';

    public mixed $coverUpload = null;

    public mixed $imageUpload = null;

    public ?string $coverError = null;

    public ?string $uploadError = null;

    public ?string $formError = null;

    public function switchTab(string $tab): void
    {
        $this->composerTab = $tab === 'preview' ? 'preview' : 'write';
    }

    public function toggleTag(string $tagName): void
    {
        if (in_array($tagName, $this->selectedTags, true)) {
            $this->selectedTags = array_values(array_filter(
                $this->selectedTags,
                static fn (string $tag): bool => $tag !== $tagName,
            ));

            return;
        }

        $this->selectedTags[] = $tagName;
    }

    public function updatedCoverUpload(): void
    {
        $result = app(BlogComposerUploader::class)->upload($this->coverUpload, $this->actorId());
        $this->coverUpload = null;
        $this->coverError = $result['error'];

        if ($result['ok']) {
            $this->featuredImageId = $result['id'];
            $this->featuredImageUrl = $result['url'];
            $this->featuredImageSrcset = $result['srcset'];
        }
    }

    public function clearFeaturedImage(): void
    {
        $this->featuredImageId = null;
        $this->featuredImageUrl = null;
        $this->featuredImageSrcset = null;
        $this->coverError = null;
    }

    public function updatedImageUpload(): void
    {
        $result = app(BlogComposerUploader::class)->upload($this->imageUpload, $this->actorId());
        $this->imageUpload = null;
        $this->uploadError = $result['error'];

        if ($result['ok']) {
            $markdown = (string) $result['markdown'];
            $this->body = trim($this->body) === '' ? $markdown : rtrim($this->body)."\n\n{$markdown}";
        }
    }
}
