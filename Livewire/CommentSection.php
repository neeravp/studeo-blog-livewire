<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View as ViewContract;
use Livewire\Attributes\Reactive;
use Livewire\Component;
use Studeo\Blog\Actions\CreateBlogCommentAction;
use Studeo\Blog\Actions\DeleteBlogCommentAction;
use Studeo\Blog\Actions\UpdateBlogCommentAction;
use Studeo\Blog\Contracts\BlogActorResolver;
use Studeo\Blog\Data\BlogCommentInput;
use Studeo\Blog\Enums\BlogContentStatus;
use Studeo\Blog\Exceptions\BlogException;
use Studeo\Blog\Models\BlogComment;
use Studeo\Blog\Rules\CommentRules;
use Studeo\BlogLivewire\Support\BlogPostInteractionHandler;

/**
 * Flat blog comment list with inline create, edit, delete, vote, bookmark, and flagging triggers.
 */
final class CommentSection extends Component
{
    public int $postId = 0;

    /**
     * @var list<array<string, mixed>>
     */
    #[Reactive]
    public array $comments = [];

    #[Reactive]
    public bool $canCreate = false;

    #[Reactive]
    public bool $isLocked = false;

    public string $newBody = '';

    public ?int $editingCommentId = null;

    public string $editBody = '';

    public ?string $actionError = null;

    public ?string $actionNotice = null;

    public function createComment(): void
    {
        $this->actionError = null;
        $this->actionNotice = null;
        $this->validate(['newBody' => CommentRules::rules()['body']]);
        $actorId = $this->requireActorId();

        try {
            $created = app(CreateBlogCommentAction::class)($this->buildCommentInput($actorId));
            $this->newBody = '';
            $this->notifyModerationStatus($created->status);
            $this->dispatch('blog-post-mutated');
        } catch (BlogException $exception) {
            $this->actionError = $exception->getMessage();
        }
    }

    public function startEdit(int $commentId, string $body): void
    {
        $this->actionError = null;
        $this->actionNotice = null;
        $this->editingCommentId = $commentId;
        $this->editBody = $body;
    }

    public function cancelEdit(): void
    {
        $this->editingCommentId = null;
        $this->editBody = '';
        $this->resetValidation('editBody');
    }

    public function saveEdit(): void
    {
        $this->actionError = null;
        $this->actionNotice = null;
        $this->validate(['editBody' => CommentRules::rules()['body']]);
        $comment = $this->findPostComment($this->editingCommentId ?? 0);

        if (! $comment instanceof BlogComment) {
            $this->actionError = (string) __('blog-livewire::blog.post.comment_not_found');

            return;
        }

        $this->persistEditedComment($comment);
    }

    public function deleteComment(int $commentId): void
    {
        $this->actionError = null;
        $this->actionNotice = null;
        $comment = $this->findPostComment($commentId);

        if (! $comment instanceof BlogComment) {
            $this->actionError = (string) __('blog-livewire::blog.post.comment_not_found');

            return;
        }

        $this->performCommentDelete($comment);
    }

    public function toggleReaction(int $commentId, string $reactionType): void
    {
        $this->actionNotice = null;
        $this->actionError = app(BlogPostInteractionHandler::class)->toggleReaction(
            $this->requireActorId(),
            'comment',
            $commentId,
            $reactionType,
        );

        if ($this->actionError === null) {
            $this->dispatch('blog-post-mutated');
        }
    }

    public function openShare(int $commentId): void
    {
        $this->dispatch('blog-open-share', targetType: 'comment', targetId: $commentId);
    }

    public function openFlag(int $commentId): void
    {
        $this->dispatch('blog-open-flag', targetType: 'comment', targetId: $commentId);
    }

    public function render(): ViewContract
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::livewire.comment-section';

        return app(ViewFactory::class)->make($viewName);
    }

    private function buildCommentInput(string $actorId): BlogCommentInput
    {
        return BlogCommentInput::fromValidated([
            'post_id' => $this->postId,
            'author_id' => $actorId,
            'body' => $this->newBody,
        ]);
    }

    private function findPostComment(int $commentId): ?BlogComment
    {
        return BlogComment::query()
            ->where('post_id', $this->postId)
            ->find($commentId);
    }

    private function persistEditedComment(BlogComment $comment): void
    {
        try {
            $updated = app(UpdateBlogCommentAction::class)($comment, $this->editBody, $this->requireActorId());
            $this->cancelEdit();
            $this->notifyModerationStatus($updated->status);
            $this->dispatch('blog-post-mutated');
        } catch (BlogException $exception) {
            $this->actionError = $exception->getMessage();
        }
    }

    private function performCommentDelete(BlogComment $comment): void
    {
        try {
            app(DeleteBlogCommentAction::class)($comment, $this->requireActorId());
            $this->dispatch('blog-post-mutated');
        } catch (BlogException $exception) {
            $this->actionError = $exception->getMessage();
        }
    }

    private function notifyModerationStatus(BlogContentStatus $status): void
    {
        if ($status === BlogContentStatus::PendingModeration) {
            $this->actionNotice = (string) __('blog-livewire::blog.post.comment_pending_notice');
        }
    }

    private function requireActorId(): string
    {
        $actorId = app(BlogActorResolver::class)->resolveActorId();

        if ($actorId === null) {
            abort(401);
        }

        return $actorId;
    }
}
