<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Queries\GetRelatedBlogPostsQuery;
use Studeo\Blog\Screens;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\Support\BlogDiscoveryPresenter;
use Studeo\BlogLivewire\Support\BlogListingQuery;
use Studeo\BlogLivewire\Support\BlogNavigation;
use Studeo\BlogLivewire\Support\BlogPostInteractionHandler;
use Studeo\BlogLivewire\Support\BlogPostPresenter;
use Studeo\BlogLivewire\Support\BlogPostStateHandler;
use Studeo\BlogLivewire\Support\BlogPostViewRecorder;
use Studeo\BlogLivewire\Support\BlogSharePresenter;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Blog post detail screen with interactive votes, bookmarks, flat comment CRUD, flagging, JSON-LD, and share cards.
 */
final class PostShowScreen extends Screen
{
    public string $postSlug = '';

    #[Url(as: 'comment_sort', except: 'oldest')]
    public string $commentSort = 'oldest';

    #[Url(except: null)]
    public ?int $comment = null;

    public bool $shareOpen = false;

    public string $shareTargetType = 'post';

    public ?int $shareTargetId = null;

    public ?string $actionError = null;

    public ?string $actionNotice = null;

    private ?BlogPost $postModel = null;

    private ?SeoMetaData $cachedSeo = null;

    public function mount(string $post): void
    {
        $this->postSlug = $post;
        $this->commentSort = BlogListingQuery::normalizeCommentSort($this->commentSort);
        $this->comment = $this->positiveId($this->comment);
        $model = $this->resolvePost();

        if (app(BlogPostViewRecorder::class)->recordOnce(request(), $model)) {
            $model->refresh();
        }
    }

    public function selectCommentSort(string $sort): void
    {
        $this->commentSort = BlogListingQuery::normalizeCommentSort($sort);
    }

    #[On('blog-open-share')]
    public function openShare(string $targetType = 'post', ?int $targetId = null): void
    {
        $normalized = BlogSharePresenter::normalizeTargetType($targetType);
        $this->shareTargetType = $normalized;
        $this->shareTargetId = $normalized === 'post' ? null : $this->positiveId($targetId);
        $this->shareOpen = true;
    }

    public function closeShare(): void
    {
        $this->shareOpen = false;
        $this->shareTargetId = null;
    }

    #[On('blog-flash-status')]
    public function showNotice(string $message): void
    {
        $this->actionNotice = $message;
    }

    #[On('blog-post-mutated')]
    public function refreshPost(): void
    {
        $this->postModel = null;
        $this->cachedSeo = null;

        if (BlogPost::query()->publiclyVisible()->where('slug', $this->postSlug)->doesntExist()) {
            $this->flashStatus((string) __('blog-livewire::blog.flash.post_quarantined'));
            $this->redirect(Screens::pathFor('index'));
        }
    }

    public function toggleReaction(string $targetType, int $targetId, string $reactionType): void
    {
        $this->actionNotice = null;
        $this->actionError = app(BlogPostInteractionHandler::class)->toggleReaction($this->requireActorId(), $targetType, $targetId, $reactionType);
        $this->refreshPost();
    }

    public function toggleState(string $control): void
    {
        $this->applyStateOutcome(app(BlogPostStateHandler::class)->toggle($this->resolvePost(), $control, $this->requireActorId(), 'post.show'));
    }

    public function unpublishPost(): void
    {
        $this->applyStateOutcome(app(BlogPostInteractionHandler::class)->unpublishPost($this->resolvePost(), $this->requireActorId(), 'post.show'));
    }

    public function openFlag(string $targetType, int $targetId): void
    {
        $this->dispatch('blog-open-flag', targetType: $targetType, targetId: $targetId);
    }

    /** @param array{redirect: ?string, flash: ?string, error: ?string} $result */
    private function applyStateOutcome(array $result): void
    {
        if ($result['redirect'] !== null) {
            $this->flashStatus($result['flash']);
            $this->redirect($result['redirect']);

            return;
        }

        $this->actionNotice = $result['flash'];
        $this->actionError = $result['error'];
        $this->refreshPost();
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::livewire.post-show-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('blog-livewire::blog.post.fallback_title');
    }

    protected function screenSeo(): SeoMetaData
    {
        if ($this->cachedSeo instanceof SeoMetaData) {
            return $this->cachedSeo;
        }

        return $this->cachedSeo = app(BlogSeoService::class)->forPost($this->resolvePost());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $post = $this->resolvePost();
        $sort = BlogListingQuery::normalizeCommentSort($this->commentSort);
        $detail = app(BlogPostInteractionHandler::class)->loadDetail($post->slug, $sort, $this->actorId());
        $seo = $this->screenSeo();
        $presented = app(BlogPostPresenter::class)->presentPost($detail, $post, $sort, $this->actorId(), $seo->isPublic, $this->comment);
        $related = app(GetRelatedBlogPostsQuery::class)($post, 4);

        return [
            ...$presented,
            'navigation' => app(BlogNavigation::class)->build('post.show'),
            'relatedPosts' => app(BlogDiscoveryPresenter::class)->presentCompactPosts($related),
            'shareOpen' => $this->shareOpen,
            'shareCard' => $this->resolveShareCard($post),
        ];
    }

    private function resolvePost(): BlogPost
    {
        if ($this->postModel instanceof BlogPost) {
            return $this->postModel;
        }

        return $this->postModel = app(BlogPostInteractionHandler::class)->resolvePublicPost($this->postSlug);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveShareCard(BlogPost $post): ?array
    {
        return $this->shareOpen
            ? app(BlogSharePresenter::class)->forTarget($post, $this->shareTargetType, $this->shareTargetId, $this->screenSeo())
            : null;
    }

    private function positiveId(?int $id): ?int
    {
        return $id !== null && $id > 0 ? $id : null;
    }
}
