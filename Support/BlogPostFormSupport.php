<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Studeo\Blog\Contracts\BlogMarkdownRenderer;
use Studeo\Blog\Enums\BlogAbility;
use Studeo\Blog\Enums\BlogContentStatus;
use Studeo\Blog\Models\BlogCategory;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Screens;
use Studeo\Blog\Services\BlogFeaturedImageResolver;

/**
 * Provides editorial metadata, Markdown previews, and redirect outcomes for blog post authoring screens.
 */
final class BlogPostFormSupport
{
    public function __construct(
        private readonly BlogPostFormCatalog $catalog,
        private readonly BlogMarkdownRenderer $markdown,
        private readonly BlogFeaturedImageResolver $featuredImages,
        private readonly BlogNavigationAbilities $navAbilities,
    ) {}

    /**
     * @return list<array{id: int, name: string, slug: string}>
     */
    public function categories(?string $actorId = null, ?BlogCategory $includeCategory = null): array
    {
        return $this->catalog->categories($actorId, $includeCategory);
    }

    /**
     * @return list<array{id: int, name: string, slug: string}>
     */
    public function tagSuggestions(): array
    {
        return $this->catalog->tagSuggestions();
    }

    public function resolveEditablePost(string $slug, string $actorId, BlogAbility $ability = BlogAbility::PostUpdate): BlogPost
    {
        return $this->catalog->resolveEditablePost($slug, $actorId, $ability);
    }

    /**
     * @return array<string, mixed>
     */
    public function presentEditMeta(BlogPost $post, string $actorId): array
    {
        $image = $this->featuredImages->resolve($post->featuredImage);
        $isPublic = $this->isPubliclyVisible($post);

        return [
            'id' => $post->id,
            'slug' => $post->slug,
            'title' => $post->title,
            'editorialState' => $this->editorialState($post),
            'moderationStatus' => $post->status->value,
            'isPinned' => $post->is_pinned,
            'isLocked' => $post->is_locked,
            'isEnabled' => $post->is_enabled,
            'isPublic' => $isPublic,
            'featuredImageUrl' => $image['url'],
            'featuredImageSrcset' => $image['srcset'],
            'scheduledAtInput' => $post->isScheduled() ? $post->published_at?->format('Y-m-d\TH:i') ?? '' : '',
            'showUrl' => $isPublic ? Screens::pathFor('post.show', ['post' => $post->slug]) : null,
            'draftsUrl' => $this->navAbilities->canAccessDrafts($actorId) ? Screens::pathFor('drafts') : null,
            'canPublish' => $this->catalog->allows($actorId, BlogAbility::PostPublish, $post->id),
            'canDelete' => $this->catalog->allows($actorId, BlogAbility::PostDelete, $post->id),
            'canPin' => $this->catalog->allows($actorId, BlogAbility::PostPin, $post->id),
            'canLock' => $this->catalog->allows($actorId, BlogAbility::PostLock, $post->id),
            'canEnable' => $this->catalog->allows($actorId, BlogAbility::PostEnable, $post->id),
        ];
    }

    public function nonPublicRedirectUrl(BlogPost $post, string $actorId): string
    {
        return $this->catalog->allows($actorId, BlogAbility::PostUpdate, $post->id)
            ? Screens::pathFor('post.edit', ['post' => $post->slug])
            : $this->fallbackListingUrl($actorId);
    }

    public function renderPreview(string $markdown): string
    {
        return trim($markdown) === '' ? '' : $this->markdown->render($markdown);
    }

    public function isPubliclyVisible(BlogPost $post): bool
    {
        $fresh = $post->fresh(['category']) ?? $post;

        return $fresh->is_enabled && $this->categoryEnabled($fresh) && $fresh->isActive() && $fresh->isPublished();
    }

    /**
     * @return array{url: string, flash: string}
     */
    public function redirectAfterStore(BlogPost $post, string $actorId): array
    {
        if ($this->isPubliclyVisible($post)) {
            $target = Screens::then('post.create', 'store') ?? 'post.show';

            return ['url' => Screens::pathFor($target, ['post' => $post->slug]), 'flash' => (string) __('blog-livewire::blog.flash.post_published')];
        }

        if ($post->status === BlogContentStatus::PendingModeration) {
            return ['url' => $this->fallbackListingUrl($actorId), 'flash' => (string) __('blog-livewire::blog.flash.post_pending_moderation')];
        }

        return $this->nonPublicEditRedirect($post, $actorId);
    }

    /**
     * @return array{url: string, flash: string}
     */
    public function redirectAfterUpdate(BlogPost $post): array
    {
        if ($this->isPubliclyVisible($post)) {
            $target = Screens::then('post.edit', 'update') ?? 'post.show';

            return ['url' => Screens::pathFor($target, ['post' => $post->slug]), 'flash' => (string) __('blog-livewire::blog.flash.post_updated')];
        }

        return ['url' => Screens::pathFor('post.edit', ['post' => $post->slug]), 'flash' => (string) __('blog-livewire::blog.flash.post_updated_non_public')];
    }

    public function redirectAfterDestroy(string $screenKey): string
    {
        return Screens::pathFor(Screens::then($screenKey, 'destroy') ?? 'index');
    }

    /**
     * @return array{url: string, flash: string}
     */
    private function nonPublicEditRedirect(BlogPost $post, string $actorId): array
    {
        $flash = $post->isScheduled() ? (string) __('blog-livewire::blog.flash.post_scheduled') : (string) __('blog-livewire::blog.flash.post_saved_draft');

        return ['url' => $this->nonPublicRedirectUrl($post, $actorId), 'flash' => $flash];
    }

    private function fallbackListingUrl(string $actorId): string
    {
        return $this->navAbilities->canAccessDrafts($actorId) ? Screens::pathFor('drafts') : Screens::pathFor('index');
    }

    private function editorialState(BlogPost $post): string
    {
        if ($post->published_at === null) {
            return 'draft';
        }

        return $post->published_at->isFuture() ? 'scheduled' : 'published';
    }

    private function categoryEnabled(BlogPost $post): bool
    {
        return $post->category !== null && $post->category->is_enabled;
    }
}
