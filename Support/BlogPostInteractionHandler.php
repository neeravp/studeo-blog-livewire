<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Studeo\Blog\Actions\DeleteBlogPostAction;
use Studeo\Blog\Actions\PublishBlogPostAction;
use Studeo\Blog\Actions\ToggleBlogReactionAction;
use Studeo\Blog\Actions\UnpublishBlogPostAction;
use Studeo\Blog\Data\BlogPostDetailData;
use Studeo\Blog\Data\BlogReactionInput;
use Studeo\Blog\Exceptions\BlogException;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Queries\GetBlogPostBySlugQuery;
use Studeo\Blog\Screens;

/**
 * Executes Blog post reactions, publication transitions, detail loading, and deletion cleanly.
 */
final class BlogPostInteractionHandler
{
    public function __construct(
        private readonly Container $container,
        private readonly BlogPostFormSupport $forms,
    ) {}

    public function resolvePublicPost(string $slug): BlogPost
    {
        $post = BlogPost::query()
            ->publiclyVisible()
            ->with(['category', 'tags', 'featuredImage'])
            ->where('slug', $slug)
            ->first();

        if (! $post instanceof BlogPost) {
            abort(404);
        }

        return $post;
    }

    public function loadDetail(string $slug, string $sort, ?string $viewerId): BlogPostDetailData
    {
        /** @var GetBlogPostBySlugQuery $query */
        $query = $this->container->make(GetBlogPostBySlugQuery::class);
        $detail = $query($slug, $viewerId, $sort);

        if (! $detail instanceof BlogPostDetailData) {
            abort(404);
        }

        return $detail;
    }

    public function toggleReaction(string $actorId, string $targetType, int $targetId, string $reactionType): ?string
    {
        try {
            /** @var ToggleBlogReactionAction $action */
            $action = $this->container->make(ToggleBlogReactionAction::class);
            $action(BlogReactionInput::fromValidated([
                'user_id' => $actorId,
                'reactable_type' => $targetType,
                'reactable_id' => $targetId,
                'type' => $reactionType,
            ]));

            return null;
        } catch (BlogException $exception) {
            return $exception->getMessage();
        }
    }

    /**
     * @return array{redirect: ?string, flash: ?string, error: ?string}
     */
    public function publishPost(BlogPost $post, string $actorId, ?string $scheduledAt = null): array
    {
        try {
            /** @var PublishBlogPostAction $action */
            $action = $this->container->make(PublishBlogPostAction::class);
            $updated = $action($post, $actorId, $scheduledAt);

            return $this->publishOutcome($updated, $scheduledAt !== null);
        } catch (BlogException $exception) {
            return $this->errorOutcome($exception->getMessage());
        }
    }

    /**
     * @return array{redirect: ?string, flash: ?string, error: ?string}
     */
    public function unpublishPost(BlogPost $post, string $actorId, string $sourceScreen): array
    {
        try {
            /** @var UnpublishBlogPostAction $action */
            $action = $this->container->make(UnpublishBlogPostAction::class);
            $updated = $action($post, $actorId);
            $redirect = match ($sourceScreen) {
                'post.edit' => Screens::pathFor('post.edit', ['post' => $updated->slug]),
                'post.show' => $this->forms->nonPublicRedirectUrl($updated, $actorId),
                default => null,
            };

            return ['redirect' => $redirect, 'flash' => (string) __('blog-livewire::blog.flash.post_unpublished'), 'error' => null];
        } catch (BlogException $exception) {
            return $this->errorOutcome($exception->getMessage());
        }
    }

    /**
     * @return array{redirect: ?string, flash: ?string, error: ?string}
     */
    public function deletePost(BlogPost $post, string $actorId, string $screenKey): array
    {
        try {
            /** @var DeleteBlogPostAction $action */
            $action = $this->container->make(DeleteBlogPostAction::class);
            $action($post, $actorId);

            return [
                'redirect' => $this->forms->redirectAfterDestroy($screenKey),
                'flash' => (string) __('blog-livewire::blog.flash.post_deleted'),
                'error' => null,
            ];
        } catch (BlogException $exception) {
            return $this->errorOutcome($exception->getMessage());
        }
    }

    /**
     * @return array{redirect: ?string, flash: ?string, error: null}
     */
    private function publishOutcome(BlogPost $post, bool $isSchedule): array
    {
        if ($isSchedule) {
            return ['redirect' => Screens::pathFor('post.edit', ['post' => $post->slug]), 'flash' => (string) __('blog-livewire::blog.flash.post_scheduled'), 'error' => null];
        }

        if ($this->forms->isPubliclyVisible($post)) {
            return ['redirect' => Screens::pathFor('post.show', ['post' => $post->slug]), 'flash' => (string) __('blog-livewire::blog.flash.post_published'), 'error' => null];
        }

        return ['redirect' => Screens::pathFor('post.edit', ['post' => $post->slug]), 'flash' => (string) __('blog-livewire::blog.flash.post_published_non_public'), 'error' => null];
    }

    /**
     * @return array{redirect: null, flash: null, error: string}
     */
    private function errorOutcome(string $message): array
    {
        return ['redirect' => null, 'flash' => null, 'error' => $message];
    }
}
