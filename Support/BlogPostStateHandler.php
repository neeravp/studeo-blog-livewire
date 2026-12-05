<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Studeo\Blog\Actions\LockBlogPostAction;
use Studeo\Blog\Actions\PinBlogPostAction;
use Studeo\Blog\Actions\ToggleBlogPostEnabledAction;
use Studeo\Blog\Exceptions\BlogException;
use Studeo\Blog\Models\BlogPost;

/**
 * Executes inline post Pin, Lock, and Enable toggles and computes safe non-public redirect targets.
 */
final class BlogPostStateHandler
{
    public function __construct(
        private readonly Container $container,
        private readonly BlogPostFormSupport $forms,
    ) {}

    /**
     * @return array{redirect: ?string, flash: ?string, error: ?string}
     */
    public function toggle(BlogPost $post, string $control, string $actorId, string $sourceScreen): array
    {
        try {
            return $this->applyToggle($post, $control, $actorId, $sourceScreen);
        } catch (BlogException $exception) {
            return ['redirect' => null, 'flash' => null, 'error' => $exception->getMessage()];
        }
    }

    /**
     * @return array{redirect: ?string, flash: ?string, error: null}
     */
    private function applyToggle(BlogPost $post, string $control, string $actorId, string $sourceScreen): array
    {
        return match ($control) {
            'pin' => $this->togglePin($post, $actorId),
            'lock' => $this->toggleLock($post, $actorId),
            'enable' => $this->toggleEnabled($post, $actorId, $sourceScreen),
            default => ['redirect' => null, 'flash' => null, 'error' => null],
        };
    }

    /**
     * @return array{redirect: null, flash: string, error: null}
     */
    private function togglePin(BlogPost $post, string $actorId): array
    {
        $nextPinned = ! $post->is_pinned;
        /** @var PinBlogPostAction $action */
        $action = $this->container->make(PinBlogPostAction::class);
        $action($post, $actorId, $nextPinned);
        $key = $nextPinned ? 'post_pinned' : 'post_unpinned';

        return ['redirect' => null, 'flash' => (string) __("blog-livewire::blog.flash.{$key}"), 'error' => null];
    }

    /**
     * @return array{redirect: null, flash: string, error: null}
     */
    private function toggleLock(BlogPost $post, string $actorId): array
    {
        $nextLocked = ! $post->is_locked;
        /** @var LockBlogPostAction $action */
        $action = $this->container->make(LockBlogPostAction::class);
        $action($post, $actorId, $nextLocked);
        $key = $nextLocked ? 'post_locked' : 'post_unlocked';

        return ['redirect' => null, 'flash' => (string) __("blog-livewire::blog.flash.{$key}"), 'error' => null];
    }

    /**
     * @return array{redirect: ?string, flash: string, error: null}
     */
    private function toggleEnabled(BlogPost $post, string $actorId, string $sourceScreen): array
    {
        $nextEnabled = ! $post->is_enabled;
        /** @var ToggleBlogPostEnabledAction $action */
        $action = $this->container->make(ToggleBlogPostEnabledAction::class);
        $updated = $action($post, $actorId, $nextEnabled);
        $flash = (string) __($nextEnabled ? 'blog-livewire::blog.flash.post_enabled' : 'blog-livewire::blog.flash.post_disabled');
        $redirect = ! $nextEnabled && $sourceScreen === 'post.show'
            ? $this->forms->nonPublicRedirectUrl($updated, $actorId)
            : null;

        return ['redirect' => $redirect, 'flash' => $flash, 'error' => null];
    }
}
