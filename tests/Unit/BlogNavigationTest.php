<?php

declare(strict_types=1);

use Studeo\Blog\Contracts\BlogActorResolver;
use Studeo\Blog\Contracts\BlogAuthorizationContext;
use Studeo\Blog\Contracts\BlogAuthorizer;
use Studeo\Blog\Enums\BlogAbility;
use Studeo\Blog\Models\BlogCategory;
use Studeo\Blog\Screens;
use Studeo\BlogLivewire\Livewire\Screen;
use Studeo\BlogLivewire\ScreenMap;
use Studeo\BlogLivewire\Support\BlogNavigation;
use Studeo\BlogLivewire\Support\BlogNavigationAbilities;
use Studeo\BlogLivewire\Tests\TestCase;

uses(TestCase::class);

final class NavStubScreen extends Screen
{
    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::gallery.index';

        return $viewName;
    }
}

/**
 * @param  callable(BlogAuthorizationContext): bool  $authorizer
 * @return array<string, mixed>
 */
function buildBlogNavigation(?string $actorId, callable $authorizer, ?ScreenMap $screenMap = null): array
{
    app()->bind(BlogActorResolver::class, static fn (): BlogActorResolver => new class($actorId) implements BlogActorResolver
    {
        public function __construct(private readonly ?string $actorId) {}

        public function resolveActorId(): ?string
        {
            return $this->actorId;
        }
    });

    app()->bind(BlogAuthorizer::class, static fn (): BlogAuthorizer => new class($authorizer) implements BlogAuthorizer
    {
        /** @var callable(BlogAuthorizationContext): bool */
        private $callback;

        public function __construct(callable $callback)
        {
            $this->callback = $callback;
        }

        public function allows(BlogAuthorizationContext $context): bool
        {
            return ($this->callback)($context);
        }
    });

    $map = $screenMap ?? app(ScreenMap::class);
    $navigation = new BlogNavigation(
        $map,
        app(),
        app(BlogNavigationAbilities::class),
    );

    return $navigation->build('index');
}

function fullBlogScreenMap(): ScreenMap
{
    return new ScreenMap([
        'index' => NavStubScreen::class,
        'category' => NavStubScreen::class,
        'tag' => NavStubScreen::class,
        'search' => NavStubScreen::class,
        'leaderboard' => NavStubScreen::class,
        'post.create' => NavStubScreen::class,
        'drafts' => NavStubScreen::class,
        'bookmarks' => NavStubScreen::class,
        'moderation' => NavStubScreen::class,
        'categories.manage' => NavStubScreen::class,
        'tags.manage' => NavStubScreen::class,
    ]);
}

it('gates optional navigation links by ability per D-B09 and omits unprovided screens', function (): void {
    $enabledCategory = BlogCategory::factory()->create(['is_enabled' => true]);
    $disabledCategory = BlogCategory::factory()->disabled()->create();
    $fullMap = fullBlogScreenMap();

    // Guest sees no authenticated links or capabilities.
    $guest = buildBlogNavigation(null, static fn (): bool => true, $fullMap);
    expect($guest['authenticated'])->toBeFalse()
        ->and($guest['reputationUrl'])->toBeNull()
        ->and($guest['optionalLinks'])->toBe([])
        ->and($guest['capabilities'])->toBe([
            'canWritePost' => false,
            'canAccessDrafts' => false,
            'canAccessModeration' => false,
            'canManageCategories' => false,
            'canManageTags' => false,
        ]);

    // Ordinary reader without authoring/editorial/moderation abilities sees only Bookmarks and My Reputation.
    $reader = buildBlogNavigation('user-reader', static fn (): bool => false, $fullMap);
    expect($reader['authenticated'])->toBeTrue()
        ->and($reader['reputationUrl'])->toBe(Screens::pathFor('leaderboard').'?tab=reputation')
        ->and(array_column($reader['optionalLinks'], 'key'))->toBe(['bookmarks'])
        ->and($reader['capabilities'])->toBe([
            'canWritePost' => false,
            'canAccessDrafts' => false,
            'canAccessModeration' => false,
            'canManageCategories' => false,
            'canManageTags' => false,
        ]);

    // External contributor granted PostCreate scoped to an enabled category sees Write Post + Drafts + Bookmarks (without Publish/Moderation).
    $contributor = buildBlogNavigation(
        'user-contrib',
        static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::PostCreate && $ctx->subject === $enabledCategory->id,
        $fullMap,
    );
    expect(array_column($contributor['optionalLinks'], 'key'))->toBe(['post.create', 'drafts', 'bookmarks'])
        ->and($contributor['capabilities']['canWritePost'])->toBeTrue()
        ->and($contributor['capabilities']['canAccessDrafts'])->toBeTrue()
        ->and($contributor['capabilities']['canAccessModeration'])->toBeFalse();

    // PostCreate scoped only to a disabled category does not grant Write Post.
    $disabledOnly = buildBlogNavigation(
        'user-disabled',
        static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::PostCreate && $ctx->subject === $disabledCategory->id,
        $fullMap,
    );
    expect(array_column($disabledOnly['optionalLinks'], 'key'))->toBe(['bookmarks'])
        ->and($disabledOnly['capabilities']['canWritePost'])->toBeFalse();

    // Editor holding PostPublish without PostCreate sees Drafts + Bookmarks without Write Post.
    $editor = buildBlogNavigation(
        'user-editor',
        static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::PostPublish,
        $fullMap,
    );
    expect(array_column($editor['optionalLinks'], 'key'))->toBe(['drafts', 'bookmarks'])
        ->and($editor['capabilities']['canWritePost'])->toBeFalse()
        ->and($editor['capabilities']['canAccessDrafts'])->toBeTrue();

    // Moderator holding CommentModerate or UserSuspend sees Moderation.
    $moderator = buildBlogNavigation(
        'user-mod',
        static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::UserSuspend,
        $fullMap,
    );
    expect(array_column($moderator['optionalLinks'], 'key'))->toBe(['bookmarks', 'moderation'])
        ->and($moderator['capabilities']['canAccessModeration'])->toBeTrue();

    // Taxonomy manager holding CategoryUpdate + TagCreate sees Categories and Tags manage links.
    $taxonomist = buildBlogNavigation(
        'user-tax',
        static fn (BlogAuthorizationContext $ctx): bool => in_array($ctx->ability, [BlogAbility::CategoryUpdate, BlogAbility::TagCreate], true),
        $fullMap,
    );
    expect(array_column($taxonomist['optionalLinks'], 'key'))->toBe(['bookmarks', 'categories.manage', 'tags.manage'])
        ->and($taxonomist['capabilities']['canManageCategories'])->toBeTrue()
        ->and($taxonomist['capabilities']['canManageTags'])->toBeTrue();

    // Runtime ScreenMap now emits all 6 optional links across Slices 1-4.
    $runtimeAdmin = buildBlogNavigation('user-admin', static fn (): bool => true);
    expect(array_column($runtimeAdmin['optionalLinks'], 'key'))->toBe(['post.create', 'drafts', 'bookmarks', 'moderation', 'categories.manage', 'tags.manage'])
        ->and($runtimeAdmin['capabilities'])->toBe([
            'canWritePost' => true,
            'canAccessDrafts' => true,
            'canAccessModeration' => true,
            'canManageCategories' => true,
            'canManageTags' => true,
        ]);
});
