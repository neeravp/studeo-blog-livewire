<?php

declare(strict_types=1);

use Studeo\Blog\Contracts\BlogAuthorizationContext;
use Studeo\Blog\Contracts\BlogAuthorizer;
use Studeo\Blog\Enums\BlogAbility;
use Studeo\Blog\Models\BlogCategory;
use Studeo\Blog\Models\BlogPost;
use Studeo\BlogLivewire\Support\BlogDraftsPresenter;
use Studeo\BlogLivewire\Support\BlogNavigationAbilities;
use Studeo\BlogLivewire\Support\BlogPostAbilities;
use Studeo\BlogLivewire\Tests\TestCase;

uses(TestCase::class);

function bindAbilityMatrixAuthorizer(Closure $callback): void
{
    app()->bind(BlogAuthorizer::class, static fn (): BlogAuthorizer => new class($callback) implements BlogAuthorizer
    {
        public function __construct(private readonly Closure $callback) {}

        public function allows(BlogAuthorizationContext $context): bool
        {
            return (bool) ($this->callback)($context);
        }
    });
}

it('evaluates self-vote vs self-bookmark, draft row abilities, and image upload permissions', function (): void {
    $category = BlogCategory::factory()->create(['is_enabled' => true]);
    $adasPost = BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
        'is_locked' => false,
    ]);
    $lockedPost = BlogPost::factory()->locked()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
    ]);

    bindAbilityMatrixAuthorizer(static fn (): bool => true);
    $abilities = app(BlogPostAbilities::class);

    // Author cannot self-vote on own post/comment, CAN self-bookmark.
    $ownPostAbilities = $abilities->forPost('user-ada', $adasPost);
    $otherPostAbilities = $abilities->forPost('user-grace', $adasPost);
    $ownCommentAbilities = $abilities->forComment('user-ada', 44, false, 'user-ada');
    $otherCommentAbilities = $abilities->forComment('user-grace', 44, false, 'user-ada');
    $lockedCommentAbilities = $abilities->forComment('user-grace', 44, true, 'user-ada');

    expect($ownPostAbilities['canVote'])->toBeFalse()
        ->and($ownPostAbilities['canBookmark'])->toBeTrue()
        ->and($ownPostAbilities['canReact'])->toBeTrue()
        ->and($otherPostAbilities['canVote'])->toBeTrue()
        ->and($otherPostAbilities['canBookmark'])->toBeTrue()
        ->and($ownCommentAbilities['canVote'])->toBeFalse()
        ->and($ownCommentAbilities['canBookmark'])->toBeTrue()
        ->and($otherCommentAbilities['canVote'])->toBeTrue()
        ->and($lockedCommentAbilities['canUpdate'])->toBeFalse()
        ->and($lockedCommentAbilities['canDelete'])->toBeTrue();

    // Locked post denies CommentCreate, not PostUpdate or state controls (Pin/Lock/Enable).
    $lockedPostAbilities = $abilities->forPost('user-ada', $lockedPost);
    expect($lockedPostAbilities['canUpdate'])->toBeTrue()
        ->and($lockedPostAbilities['canPin'])->toBeTrue()
        ->and($lockedPostAbilities['canLock'])->toBeTrue()
        ->and($lockedPostAbilities['canEnable'])->toBeTrue()
        ->and($lockedPostAbilities['canComment'])->toBeFalse();

    // Image upload checks config('blog.images.enabled') and PostCreate/PostUpdate.
    expect($abilities->canUploadImages(null))->toBeFalse()
        ->and($abilities->canUploadImages('user-ada'))->toBeTrue();

    config(['blog.images.enabled' => false]);
    expect($abilities->canUploadImages('user-ada'))->toBeFalse();
    config(['blog.images.enabled' => true]);

    bindAbilityMatrixAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::PostReact);
    expect($abilities->canUploadImages('user-ada'))->toBeFalse();

    // Draft row evaluates PostUpdate and PostPublish against scalar post ID.
    bindAbilityMatrixAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::PostUpdate && $ctx->subject === $adasPost->id);
    expect($abilities->forDraftRow('user-ada', $adasPost->id))->toBe([
        'canUpdate' => true,
        'canPublish' => false,
    ]);
});

it('evaluates canPublishPost across global and enabled categories and fails closed on drafts scope', function (): void {
    $enabledCategory = BlogCategory::factory()->create(['is_enabled' => true]);
    $disabledCategory = BlogCategory::factory()->disabled()->create();
    $navAbilities = app(BlogNavigationAbilities::class);

    // Guest cannot publish or access drafts.
    expect($navAbilities->canPublishPost(null))->toBeFalse()
        ->and($navAbilities->canAccessDrafts(null))->toBeFalse();

    // Contributor with PostCreate only cannot publish, CAN access drafts.
    bindAbilityMatrixAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::PostCreate && $ctx->subject === $enabledCategory->id);
    expect($navAbilities->canPublishPost('user-contrib'))->toBeFalse()
        ->and($navAbilities->canAccessDrafts('user-contrib'))->toBeTrue();

    // PostPublish scoped only to disabled category is denied.
    bindAbilityMatrixAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::PostPublish && $ctx->subject === $disabledCategory->id);
    expect($navAbilities->canPublishPost('user-disabled'))->toBeFalse();

    // PostPublish scoped to enabled category is granted.
    bindAbilityMatrixAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::PostPublish && $ctx->subject === $enabledCategory->id);
    expect($navAbilities->canPublishPost('user-editor'))->toBeTrue()
        ->and($navAbilities->canAccessDrafts('user-editor'))->toBeTrue();

    // Drafts presenter normalizes state and fails closed on scope when contributor lacks PostPublish.
    expect(BlogDraftsPresenter::normalizeState(null))->toBe('draft')
        ->and(BlogDraftsPresenter::normalizeState('scheduled'))->toBe('scheduled')
        ->and(BlogDraftsPresenter::normalizeState('published'))->toBe('published')
        ->and(BlogDraftsPresenter::normalizeState('all'))->toBe('all')
        ->and(BlogDraftsPresenter::normalizeState('bogus'))->toBe('draft')
        ->and(BlogDraftsPresenter::normalizeScope('all', false))->toBe('mine')
        ->and(BlogDraftsPresenter::normalizeScope('all', true))->toBe('all')
        ->and(BlogDraftsPresenter::normalizeScope('mine', true))->toBe('mine')
        ->and(BlogDraftsPresenter::normalizeScope('invalid', true))->toBe('mine');
});
