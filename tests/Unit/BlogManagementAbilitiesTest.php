<?php

declare(strict_types=1);

use Studeo\Blog\Contracts\BlogAuthorizationContext;
use Studeo\Blog\Contracts\BlogAuthorizer;
use Studeo\Blog\Enums\BlogAbility;
use Studeo\BlogLivewire\Support\BlogManagementAbilities;
use Studeo\BlogLivewire\Tests\TestCase;

uses(TestCase::class);

/**
 * @param  list<BlogAbility>  $granted
 */
function bindLivewireManagementAuthorizer(array $granted): void
{
    app()->bind(BlogAuthorizer::class, static fn (): BlogAuthorizer => new class($granted) implements BlogAuthorizer
    {
        /**
         * @param  list<BlogAbility>  $granted
         */
        public function __construct(private readonly array $granted) {}

        public function allows(BlogAuthorizationContext $context): bool
        {
            return in_array($context->ability, $this->granted, true);
        }
    });
}

it('denies all moderation and taxonomy management abilities to guests', function (): void {
    $abilities = app(BlogManagementAbilities::class);

    expect($abilities->grantedQueueTypes(null))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes(null, null))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes(null, 'post'))->toBe([])
        ->and($abilities->canSuspend(null))->toBeFalse()
        ->and($abilities->canAccessModeration(null))->toBeFalse()
        ->and($abilities->canManageCategories(null))->toBeFalse()
        ->and($abilities->canManageTags(null))->toBeFalse()
        ->and($abilities->canModerateType(null, 'post', 1))->toBeFalse()
        ->and($abilities->categoryPermissions(null, 1))->toBe([
            'canUpdate' => false,
            'canDelete' => false,
            'canPin' => false,
            'canEnable' => false,
        ])
        ->and($abilities->tagPermissions(null, 1))->toBe([
            'canUpdate' => false,
            'canDelete' => false,
        ]);
});

it('scopes flat moderation queue types strictly to granted PostModerate and CommentModerate abilities', function (): void {
    $abilities = app(BlogManagementAbilities::class);

    // UserSuspend only -> moderation access granted, zero readable queue types.
    bindLivewireManagementAuthorizer([BlogAbility::UserSuspend]);
    expect($abilities->canAccessModeration('user-mod'))->toBeTrue()
        ->and($abilities->canSuspend('user-mod'))->toBeTrue()
        ->and($abilities->grantedQueueTypes('user-mod'))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', null))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'post'))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'comment'))->toBe([])
        ->and($abilities->canModerateType('user-mod', 'post', 10))->toBeFalse();

    // PostModerate only -> only 'post' readable; requesting 'comment' or 'answer' returns [].
    bindLivewireManagementAuthorizer([BlogAbility::PostModerate]);
    expect($abilities->canAccessModeration('user-mod'))->toBeTrue()
        ->and($abilities->canSuspend('user-mod'))->toBeFalse()
        ->and($abilities->grantedQueueTypes('user-mod'))->toBe(['post'])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', null))->toBe(['post'])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'post'))->toBe(['post'])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'comment'))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'answer'))->toBe([])
        ->and($abilities->canModerateType('user-mod', 'post', 10))->toBeTrue()
        ->and($abilities->canModerateType('user-mod', 'comment', 10))->toBeFalse();

    // CommentModerate only -> only 'comment' readable.
    bindLivewireManagementAuthorizer([BlogAbility::CommentModerate]);
    expect($abilities->grantedQueueTypes('user-mod'))->toBe(['comment'])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', null))->toBe(['comment'])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'post'))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'comment'))->toBe(['comment'])
        ->and($abilities->canModerateType('user-mod', 'comment', 10))->toBeTrue();

    // Both PostModerate + CommentModerate -> ['post', 'comment'].
    bindLivewireManagementAuthorizer([BlogAbility::PostModerate, BlogAbility::CommentModerate]);
    expect($abilities->grantedQueueTypes('user-mod'))->toBe(['post', 'comment'])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', null))->toBe(['post', 'comment']);
});

it('evaluates selective category and tag management abilities cleanly after container rebinds', function (): void {
    $abilities = app(BlogManagementAbilities::class);

    bindLivewireManagementAuthorizer([]);
    expect($abilities->canAccessModeration('user-mod'))->toBeFalse()
        ->and($abilities->canManageCategories('user-mod'))->toBeFalse()
        ->and($abilities->canManageTags('user-mod'))->toBeFalse();

    bindLivewireManagementAuthorizer([BlogAbility::CategoryPin]);
    expect($abilities->canManageCategories('user-mod'))->toBeTrue()
        ->and($abilities->canManageTags('user-mod'))->toBeFalse()
        ->and($abilities->categoryPermissions('user-mod', 7))->toBe([
            'canUpdate' => false,
            'canDelete' => false,
            'canPin' => true,
            'canEnable' => false,
        ]);

    bindLivewireManagementAuthorizer([BlogAbility::TagDelete]);
    expect($abilities->canManageTags('user-mod'))->toBeTrue()
        ->and($abilities->tagPermissions('user-mod', 9))->toBe([
            'canUpdate' => false,
            'canDelete' => true,
        ]);
});
