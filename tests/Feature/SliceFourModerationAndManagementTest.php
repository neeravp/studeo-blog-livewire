<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Studeo\Blog\Contracts\BlogActorResolver;
use Studeo\Blog\Contracts\BlogAuthorContract;
use Studeo\Blog\Contracts\BlogAuthorizationContext;
use Studeo\Blog\Contracts\BlogAuthorizer;
use Studeo\Blog\Data\BlogAuthorData;
use Studeo\Blog\Enums\BlogAbility;
use Studeo\Blog\Enums\BlogContentStatus;
use Studeo\Blog\Enums\BlogFlagReason;
use Studeo\Blog\Models\BlogCategory;
use Studeo\Blog\Models\BlogComment;
use Studeo\Blog\Models\BlogFlag;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Models\BlogSlugRedirect;
use Studeo\Blog\Models\BlogTag;
use Studeo\Blog\Models\BlogUserSuspension;
use Studeo\BlogLivewire\Livewire\CategoriesManageScreen;
use Studeo\BlogLivewire\Livewire\ModerationScreen;
use Studeo\BlogLivewire\Livewire\PostEditScreen;
use Studeo\BlogLivewire\Livewire\PostShowScreen;
use Studeo\BlogLivewire\Livewire\TagsManageScreen;

use function Pest\Laravel\get;

function bindLivewireSliceFourActors(?string $actorId = null): void
{
    app()->bind(BlogActorResolver::class, static fn (): BlogActorResolver => new class($actorId) implements BlogActorResolver
    {
        public function __construct(private readonly ?string $actorId) {}

        public function resolveActorId(): ?string
        {
            return $this->actorId;
        }
    });

    app()->bind(BlogAuthorContract::class, static fn (): BlogAuthorContract => new class implements BlogAuthorContract
    {
        /** @var array<string, BlogAuthorData> */
        private array $authors;

        public function __construct()
        {
            $this->authors = [
                'user-ada' => new BlogAuthorData('user-ada', 'Ada Lovelace', 'adalovelace', null),
                'user-editor' => new BlogAuthorData('user-editor', 'Evelyn Editor', 'eeditor', null),
                'user-mod' => new BlogAuthorData('user-mod', 'Morgan Moderator', 'mmod', null),
                'user-contrib' => new BlogAuthorData('user-contrib', 'Clara Contributor', 'ccontrib', null),
            ];
        }

        public function resolveAuthor(string $authorId): ?BlogAuthorData
        {
            return $this->authors[$authorId] ?? null;
        }

        public function resolveAuthors(array $authorIds): array
        {
            $resolved = [];

            foreach ($authorIds as $id) {
                if (isset($this->authors[$id])) {
                    $resolved[$id] = $this->authors[$id];
                }
            }

            return $resolved;
        }
    });
}

function bindLivewireSliceFourAuthorizer(Closure $callback): void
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

it('requires authentication and at least one management ability per Slice 4 screen with strict noindex', function (): void {
    bindLivewireSliceFourActors(null);

    foreach (['/blog/moderation', '/blog/manage/categories', '/blog/manage/tags'] as $path) {
        get($path)->assertStatus(401);
    }

    Route::get('/login', static fn (): string => 'login-page')->name('login');
    Route::getRoutes()->refreshNameLookups();

    foreach (['/blog/moderation', '/blog/manage/categories', '/blog/manage/tags'] as $path) {
        get($path)->assertRedirect(route('login'));
    }

    // Authenticated contributor without mod/manage abilities gets 403 and hidden nav links.
    bindLivewireSliceFourActors('user-contrib');
    bindLivewireSliceFourAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => in_array($ctx->ability, [
        BlogAbility::PostCreate,
        BlogAbility::PostReact,
    ], true));

    foreach (['/blog/moderation', '/blog/manage/categories', '/blog/manage/tags'] as $path) {
        get($path)->assertForbidden();
    }

    get('/blog')->assertOk()
        ->assertSee('/blog/posts/create', false)
        ->assertSee('/blog/drafts', false)
        ->assertSee('/blog/bookmarks', false)
        ->assertDontSee('/blog/moderation', false)
        ->assertDontSee('/blog/manage/categories', false)
        ->assertDontSee('/blog/manage/tags', false);

    bindLivewireSliceFourAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::PostModerate);
    get('/blog/moderation')->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('<link rel="canonical"', false)
        ->assertDontSee('application/ld+json', false);
    get('/blog')->assertOk()
        ->assertSee('/blog/moderation', false)
        ->assertDontSee('/blog/manage/categories', false)
        ->assertDontSee('/blog/manage/tags', false);

    bindLivewireSliceFourAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::CategoryPin);
    get('/blog/manage/categories')->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('<link rel="canonical"', false)
        ->assertDontSee('application/ld+json', false);
    get('/blog')->assertOk()
        ->assertDontSee('/blog/moderation', false)
        ->assertSee('/blog/manage/categories', false)
        ->assertDontSee('/blog/manage/tags', false);

    bindLivewireSliceFourAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::TagDelete);
    get('/blog/manage/tags')->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('<link rel="canonical"', false)
        ->assertDontSee('application/ld+json', false);
    get('/blog')->assertOk()
        ->assertDontSee('/blog/moderation', false)
        ->assertDontSee('/blog/manage/categories', false)
        ->assertSee('/blog/manage/tags', false);
});

it('strictly scopes moderation queue types to granted PostModerate and CommentModerate and protects UserSuspend-only actors', function (): void {
    $category = BlogCategory::factory()->create(['name' => 'Moderation', 'slug' => 'moderation-cat']);
    $post = BlogPost::factory()->pending()->create([
        'category_id' => $category->id,
        'author_id' => 'user-contrib',
        'title' => 'Queued Blog Article',
        'slug' => 'queued-blog-article',
        'body' => 'POST_QUEUE_SECRET_CONTENT',
        'published_at' => Carbon::now()->subMinute(),
    ]);
    $comment = BlogComment::factory()->flagged()->create([
        'post_id' => $post->id,
        'author_id' => 'user-contrib',
        'body' => 'COMMENT_QUEUE_SECRET_CONTENT',
    ]);
    BlogFlag::factory()->create([
        'user_id' => 'user-ada',
        'flaggable_type' => 'comment',
        'flaggable_id' => $comment->id,
        'reason' => BlogFlagReason::Spam,
        'notes' => 'Suspicious external ad link',
    ]);
    BlogUserSuspension::factory()->create([
        'user_id' => 'user-contrib',
        'reason' => 'Repeated spam links',
        'suspended_until' => Carbon::now()->addDays(5),
    ]);

    bindLivewireSliceFourActors('user-mod');

    // UserSuspend ONLY -> zero queue items leaked, suspensions table visible with striping.
    bindLivewireSliceFourAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::UserSuspend);
    get('/blog/moderation')
        ->assertOk()
        ->assertDontSee('POST_QUEUE_SECRET_CONTENT')
        ->assertDontSee('COMMENT_QUEUE_SECRET_CONTENT')
        ->assertSee('Repeated spam links')
        ->assertSee('data-blog-suspensions-table', false)
        ->assertSee('odd:bg-(--blog-surface)', false)
        ->assertSee('even:bg-(--blog-surface-subtle)/60', false);

    get('/blog/moderation?type=post')
        ->assertOk()
        ->assertDontSee('POST_QUEUE_SECRET_CONTENT');

    Livewire::test(ModerationScreen::class)
        ->call('moderateItem', 'post', $post->id, BlogContentStatus::Active->value)
        ->assertForbidden();

    // PostModerate ONLY -> sees only post, zero comments, zero suspensions.
    bindLivewireSliceFourAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::PostModerate);
    get('/blog/moderation')
        ->assertOk()
        ->assertSee('POST_QUEUE_SECRET_CONTENT')
        ->assertDontSee('COMMENT_QUEUE_SECRET_CONTENT')
        ->assertDontSee('Repeated spam links')
        ->assertDontSee('data-blog-suspensions-table', false);

    get('/blog/moderation?type=comment')
        ->assertOk()
        ->assertDontSee('POST_QUEUE_SECRET_CONTENT')
        ->assertDontSee('COMMENT_QUEUE_SECRET_CONTENT');

    Livewire::test(ModerationScreen::class)
        ->call('moderateItem', 'comment', $comment->id, BlogContentStatus::Active->value)
        ->assertForbidden();
    Livewire::test(ModerationScreen::class)
        ->call('unsuspendUser', 'user-contrib')
        ->assertForbidden();

    // CommentModerate ONLY -> sees only comment + flag breakdown.
    bindLivewireSliceFourAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::CommentModerate);
    get('/blog/moderation')
        ->assertOk()
        ->assertSee('COMMENT_QUEUE_SECRET_CONTENT')
        ->assertSee('Suspicious external ad link')
        ->assertDontSee('POST_QUEUE_SECRET_CONTENT');

    // Full moderator -> transitions post and comment statuses, resolves flags, and creates/lifts suspensions.
    bindLivewireSliceFourAuthorizer(static fn (): bool => true);
    get('/blog/moderation')
        ->assertOk()
        ->assertSee('data-blog-moderation-table', false)
        ->assertSee('odd:bg-(--blog-surface)', false)
        ->assertSee('even:bg-(--blog-surface-subtle)/60', false);

    Livewire::test(ModerationScreen::class)
        ->call('moderateItem', 'comment', $comment->id, BlogContentStatus::Active->value)
        ->assertSet('actionError', null)
        ->call('moderateItem', 'post', $post->id, BlogContentStatus::Spam->value)
        ->assertSet('actionError', null)
        ->call('moderateItem', 'post', $post->id, BlogContentStatus::Flagged->value)
        ->assertSet('actionError', null)
        ->call('moderateItem', 'post', $post->id, BlogContentStatus::PendingModeration->value)
        ->assertSet('actionError', null);

    expect($comment->fresh()?->status)->toBe(BlogContentStatus::Active)
        ->and($comment->fresh()?->approved_at)->not->toBeNull()
        ->and(BlogFlag::query()->where('flaggable_type', 'comment')->where('flaggable_id', $comment->id)->whereNull('resolved_at')->count())->toBe(0)
        ->and($post->fresh()?->status)->toBe(BlogContentStatus::PendingModeration);

    Livewire::test(ModerationScreen::class)
        ->call('selectTab', 'suspensions')
        ->call('suspendUser')
        ->assertHasErrors(['suspendUserId', 'suspendReason'])
        ->set('suspendUserId', 'user-ada')
        ->set('suspendReason', 'Cooling-off period')
        ->set('suspendedUntil', '2020-01-01')
        ->call('suspendUser')
        ->assertHasErrors(['suspendedUntil'])
        ->set('suspendedUntil', '2030-06-01')
        ->call('suspendUser')
        ->assertSet('actionError', null)
        ->assertSee('Cooling-off period')
        ->call('unsuspendUser', 'user-ada')
        ->assertSet('actionError', null);

    expect(BlogUserSuspension::query()->where('user_id', 'user-ada')->active()->count())->toBe(0);
});

it('manages enabled and disabled categories on categories.manage with CategoryRules validation and ability gating', function (): void {
    bindLivewireSliceFourActors('user-editor');
    bindLivewireSliceFourAuthorizer(static fn (): bool => true);

    $active = BlogCategory::factory()->create(['name' => 'Active Category', 'slug' => 'active-category', 'order' => 1]);
    $disabled = BlogCategory::factory()->disabled()->create(['name' => 'Dormant Category', 'slug' => 'dormant-category', 'order' => 2]);

    get('/blog/manage/categories')
        ->assertOk()
        ->assertSee('Active Category')
        ->assertSee('Dormant Category')
        ->assertSee('data-blog-categories-table', false)
        ->assertSee('odd:bg-(--blog-surface)', false)
        ->assertSee('even:bg-(--blog-surface-subtle)/60', false);

    Livewire::test(CategoriesManageScreen::class)
        ->call('saveCategory')
        ->assertHasErrors(['name'])
        ->set('name', 'Invalid Slug Category')
        ->set('slug', 'Bad Slug!')
        ->set('order', '-1')
        ->call('saveCategory')
        ->assertHasErrors(['slug', 'order'])
        ->set('slug', 'active-category')
        ->set('order', '0')
        ->call('saveCategory')
        ->assertHasErrors(['slug'])
        ->set('name', 'Active Category')
        ->set('slug', 'unique-slug-same-name')
        ->call('saveCategory')
        ->assertHasErrors(['name'])
        ->set('name', 'Architecture')
        ->set('slug', 'architecture')
        ->set('description', 'System architecture articles.')
        ->set('order', '3')
        ->call('saveCategory')
        ->assertHasNoErrors();

    $created = BlogCategory::query()->where('slug', 'architecture')->firstOrFail();
    expect($created->name)->toBe('Architecture')
        ->and($created->order)->toBe(3);

    Livewire::test(CategoriesManageScreen::class)
        ->call('startEdit', $created->id)
        ->set('name', 'System Architecture')
        ->set('slug', 'system-architecture')
        ->call('saveCategory')
        ->assertHasNoErrors()
        ->call('togglePin', $created->id)
        ->call('toggleEnabled', $created->id);

    expect($created->fresh()?->slug)->toBe('system-architecture')
        ->and($created->fresh()?->is_pinned)->toBeTrue()
        ->and($created->fresh()?->is_enabled)->toBeFalse()
        ->and(BlogSlugRedirect::query()->where('entity_type', 'category')->where('old_slug', 'architecture')->exists())->toBeTrue();

    Livewire::test(CategoriesManageScreen::class)->call('deleteCategory', $created->id);
    expect(BlogCategory::query()->find($created->id))->toBeNull();

    // Selective CategoryPin-only actor can toggle pin, cannot save/enable/delete.
    bindLivewireSliceFourAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::CategoryPin);
    Livewire::test(CategoriesManageScreen::class)->call('togglePin', $disabled->id);
    expect($disabled->fresh()?->is_pinned)->toBeTrue();
    Livewire::test(CategoriesManageScreen::class)->call('toggleEnabled', $active->id)->assertForbidden();
    Livewire::test(CategoriesManageScreen::class)->set('name', 'Blocked')->call('saveCategory')->assertForbidden();
    Livewire::test(CategoriesManageScreen::class)->call('deleteCategory', $disabled->id)->assertForbidden();
});

it('manages tags with post counts and pagination on tags.manage with TagRules validation and ability gating', function (): void {
    bindLivewireSliceFourActors('user-editor');
    bindLivewireSliceFourAuthorizer(static fn (): bool => true);

    $category = BlogCategory::factory()->create(['name' => 'General', 'slug' => 'general']);
    $eloquent = BlogTag::factory()->create(['name' => 'Eloquent', 'slug' => 'eloquent']);
    $post = BlogPost::factory()->create(['category_id' => $category->id, 'title' => 'Tagged Article', 'slug' => 'tagged-article']);
    $post->tags()->sync([$eloquent->id]);

    for ($i = 1; $i <= 22; $i++) {
        BlogTag::factory()->create(['name' => sprintf('Topic %02d', $i), 'slug' => sprintf('topic-%02d', $i)]);
    }

    get('/blog/manage/tags')
        ->assertOk()
        ->assertSee('Eloquent')
        ->assertSee('data-blog-tags-table', false)
        ->assertSee('odd:bg-(--blog-surface)', false)
        ->assertSee('even:bg-(--blog-surface-subtle)/60', false)
        ->assertSee('data-blog-pagination', false);

    Livewire::test(TagsManageScreen::class)
        ->call('saveTag')
        ->assertHasErrors(['name'])
        ->set('name', 'Invalid Tag')
        ->set('slug', 'Bad_Slug')
        ->call('saveTag')
        ->assertHasErrors(['slug'])
        ->set('slug', 'eloquent')
        ->call('saveTag')
        ->assertHasErrors(['slug'])
        ->set('name', 'Octane')
        ->set('slug', 'octane')
        ->call('saveTag')
        ->assertHasNoErrors();

    $octane = BlogTag::query()->where('slug', 'octane')->firstOrFail();
    Livewire::test(TagsManageScreen::class)
        ->call('startEdit', $octane->id)
        ->set('name', 'Laravel Octane')
        ->set('slug', 'laravel-octane')
        ->call('saveTag')
        ->assertHasNoErrors();
    expect($octane->fresh()?->slug)->toBe('laravel-octane');

    Livewire::test(TagsManageScreen::class)->call('deleteTag', $octane->id);
    expect(BlogTag::query()->find($octane->id))->toBeNull();

    // Selective TagDelete-only actor can delete, cannot create/update.
    bindLivewireSliceFourAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::TagDelete);
    Livewire::test(TagsManageScreen::class)->set('name', 'Denied Tag')->call('saveTag')->assertForbidden();
    Livewire::test(TagsManageScreen::class)->call('deleteTag', $eloquent->id);
    expect(BlogTag::query()->find($eloquent->id))->toBeNull();
});

it('exposes and enforces inline Pin, Lock, Enable, and Unpublish controls on post.show and post.edit with non-public redirects', function (): void {
    $category = BlogCategory::factory()->create(['name' => 'Security', 'slug' => 'security']);
    $post = BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
        'title' => 'Inline Controls Article',
        'slug' => 'inline-controls-article',
        'is_pinned' => false,
        'is_locked' => false,
        'is_enabled' => true,
        'published_at' => Carbon::now()->subHour(),
    ]);

    // Guests and unprivileged members see zero Pin/Lock/Enable/Unpublish buttons.
    bindLivewireSliceFourActors(null);
    get('/blog/posts/inline-controls-article')->assertOk()
        ->assertDontSee('data-blog-toggle-pin', false)
        ->assertDontSee('data-blog-toggle-lock', false)
        ->assertDontSee('data-blog-toggle-enable', false)
        ->assertDontSee('data-blog-unpublish', false);

    bindLivewireSliceFourActors('user-ada');
    bindLivewireSliceFourAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => in_array($ctx->ability, [
        BlogAbility::PostUpdate,
        BlogAbility::CommentCreate,
    ], true));
    get('/blog/posts/inline-controls-article')->assertOk()
        ->assertDontSee('data-blog-toggle-pin', false)
        ->assertDontSee('data-blog-toggle-lock', false)
        ->assertDontSee('data-blog-toggle-enable', false)
        ->assertDontSee('data-blog-unpublish', false);

    Livewire::test(PostShowScreen::class, ['post' => 'inline-controls-article'])
        ->call('toggleState', 'pin')
        ->assertForbidden();

    // Editor with full abilities can pin, lock (Unlock remains usable!), enable/disable, and unpublish cleanly.
    bindLivewireSliceFourActors('user-editor');
    bindLivewireSliceFourAuthorizer(static fn (): bool => true);

    get('/blog/posts/inline-controls-article')->assertOk()
        ->assertSee('data-blog-toggle-pin', false)
        ->assertSee('data-blog-toggle-lock', false)
        ->assertSee('data-blog-toggle-enable', false)
        ->assertSee('data-blog-unpublish', false);

    Livewire::test(PostShowScreen::class, ['post' => 'inline-controls-article'])
        ->call('toggleState', 'pin')
        ->assertSee('Pinned')
        ->call('toggleState', 'lock')
        ->assertSee('This article is locked.')
        ->assertDontSee('data-blog-comment-input', false)
        ->assertSee('data-blog-toggle-lock', false)
        ->call('toggleState', 'lock');

    expect($post->fresh()?->is_pinned)->toBeTrue()
        ->and($post->fresh()?->is_locked)->toBeFalse();

    // Disabling on post.show redirects to post.edit when PostUpdate is held; re-enabling on post.edit keeps editor on post.edit.
    Livewire::test(PostShowScreen::class, ['post' => 'inline-controls-article'])
        ->call('toggleState', 'enable')
        ->assertRedirect('/blog/posts/inline-controls-article/edit');
    expect($post->fresh()?->is_enabled)->toBeFalse();

    Livewire::test(PostEditScreen::class, ['post' => 'inline-controls-article'])
        ->call('toggleState', 'enable');
    expect($post->fresh()?->is_enabled)->toBeTrue();

    // Inline unpublish from post.show redirects to post.edit when PostUpdate is granted.
    Livewire::test(PostShowScreen::class, ['post' => 'inline-controls-article'])
        ->call('unpublishPost')
        ->assertRedirect('/blog/posts/inline-controls-article/edit');
    expect($post->fresh()?->published_at)->toBeNull();

    // Restore published state, test redirect to drafts when PostUpdate is denied but PostPublish is held.
    BlogPost::query()->whereKey($post->id)->update(['published_at' => Carbon::now()->subHour(), 'is_enabled' => true]);
    bindLivewireSliceFourAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => in_array($ctx->ability, [
        BlogAbility::PostEnable,
        BlogAbility::PostPublish,
    ], true));

    Livewire::test(PostShowScreen::class, ['post' => 'inline-controls-article'])
        ->call('unpublishPost')
        ->assertRedirect('/blog/drafts');

    // Without PostUpdate or drafts access, disabling on post.show redirects to index.
    BlogPost::query()->whereKey($post->id)->update(['published_at' => Carbon::now()->subHour(), 'is_enabled' => true]);
    bindLivewireSliceFourAuthorizer(static fn (BlogAuthorizationContext $ctx): bool => $ctx->ability === BlogAbility::PostEnable);
    Livewire::test(PostShowScreen::class, ['post' => 'inline-controls-article'])
        ->call('toggleState', 'enable')
        ->assertRedirect('/blog');
    expect($post->fresh()?->is_enabled)->toBeFalse();
});

it('returns not_found without creating new records when saving a deleted or missing category or tag editingId', function (): void {
    bindLivewireSliceFourActors('user-editor');
    bindLivewireSliceFourAuthorizer(static fn (): bool => true);

    $category = BlogCategory::factory()->create(['name' => 'Transient Category', 'slug' => 'transient-category']);
    $categoryScreen = Livewire::test(CategoriesManageScreen::class)
        ->call('startEdit', $category->id);
    $category->delete();

    $categoryScreen
        ->set('name', 'Recreated Category')
        ->set('slug', 'recreated-category')
        ->call('saveCategory')
        ->assertSet('actionError', (string) __('blog-livewire::blog.categories_manage.not_found'));

    expect(BlogCategory::query()->count())->toBe(0);

    $tag = BlogTag::factory()->create(['name' => 'Transient Tag', 'slug' => 'transient-tag']);
    $tagScreen = Livewire::test(TagsManageScreen::class)
        ->call('startEdit', $tag->id);
    $tag->delete();

    $tagScreen
        ->set('name', 'Recreated Tag')
        ->set('slug', 'recreated-tag')
        ->call('saveTag')
        ->assertSet('actionError', (string) __('blog-livewire::blog.tags_manage.not_found'));

    expect(BlogTag::query()->count())->toBe(0);
});
