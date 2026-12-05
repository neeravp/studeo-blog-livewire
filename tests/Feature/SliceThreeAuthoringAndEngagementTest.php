<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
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
use Studeo\Blog\Models\BlogImage;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Models\BlogReaction;
use Studeo\Blog\Models\BlogReputationLedger;
use Studeo\Blog\Models\BlogSlugRedirect;
use Studeo\Blog\Models\BlogTag;
use Studeo\Blog\Models\BlogUserSuspension;
use Studeo\BlogLivewire\Livewire\BookmarksScreen;
use Studeo\BlogLivewire\Livewire\CommentSection;
use Studeo\BlogLivewire\Livewire\DraftsScreen;
use Studeo\BlogLivewire\Livewire\FlagModal;
use Studeo\BlogLivewire\Livewire\PostCreateScreen;
use Studeo\BlogLivewire\Livewire\PostEditScreen;
use Studeo\BlogLivewire\Livewire\PostShowScreen;

use function Pest\Laravel\get;

function bindSliceThreeActors(?string $actorId = null): void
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
                'user-contrib' => new BlogAuthorData('user-contrib', 'Clara Contributor', 'ccontrib', null),
                'user-editor' => new BlogAuthorData('user-editor', 'Evelyn Editor', 'eeditor', null),
                'user-reviewer' => new BlogAuthorData('user-reviewer', 'Sam Reviewer', 'sreviewer', null),
                'user-reader' => new BlogAuthorData('user-reader', 'Regular Reader', 'reader', null),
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

function bindSliceThreeAuthorizer(Closure $callback): void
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

function bindContributorAuthorizer(): void
{
    bindSliceThreeAuthorizer(static function (BlogAuthorizationContext $ctx): bool {
        if ($ctx->actorId === 'user-contrib') {
            return match ($ctx->ability) {
                BlogAbility::PostCreate,
                BlogAbility::CommentCreate,
                BlogAbility::PostReact,
                BlogAbility::CommentReact,
                BlogAbility::PostFlag,
                BlogAbility::CommentFlag => true,
                BlogAbility::PostUpdate,
                BlogAbility::PostDelete => $ctx->subject === null || BlogPost::query()->whereKey($ctx->subject)->where('author_id', 'user-contrib')->exists(),
                BlogAbility::CommentUpdate,
                BlogAbility::CommentDelete => $ctx->subject === null || BlogComment::query()->whereKey($ctx->subject)->where('author_id', 'user-contrib')->exists(),
                default => false,
            };
        }

        if ($ctx->actorId === 'user-editor') {
            return true;
        }

        if ($ctx->actorId === 'user-reviewer') {
            return in_array($ctx->ability, [
                BlogAbility::CommentCreate,
                BlogAbility::CommentUpdate,
                BlogAbility::CommentDelete,
                BlogAbility::PostReact,
                BlogAbility::CommentReact,
                BlogAbility::PostFlag,
                BlogAbility::CommentFlag,
            ], true);
        }

        return false;
    });
}

function makeBlogSliceThreePngBytes(int $width = 160, int $height = 120): string
{
    $image = new Imagick;
    $image->newImage($width, $height, new ImagickPixel('#7c3aed'));
    $image->setImageFormat('png');

    return $image->getImageBlob();
}

it('requires authentication for authoring, drafts, and bookmarks, and gates post.create and drafts by BlogAbility', function (): void {
    bindSliceThreeActors(null);

    $category = BlogCategory::factory()->create(['name' => 'Engineering', 'slug' => 'engineering']);
    $post = BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-contrib',
        'title' => 'Guest Readonly Post',
        'slug' => 'guest-readonly-post',
    ]);

    foreach ([
        '/blog/posts/create',
        "/blog/posts/{$post->slug}/edit",
        '/blog/drafts',
        '/blog/bookmarks',
    ] as $authPath) {
        get($authPath)->assertStatus(401);
    }

    Route::get('/login', static fn (): string => 'login-page')->name('login');
    Route::getRoutes()->refreshNameLookups();

    foreach ([
        '/blog/posts/create',
        "/blog/posts/{$post->slug}/edit",
        '/blog/drafts',
        '/blog/bookmarks',
    ] as $authPath) {
        get($authPath)->assertRedirect(route('login'));
    }

    // Ordinary reader gets 403 on post.create, post.edit, and drafts, 200 on bookmarks, and sees no Write Post / Drafts nav links.
    bindSliceThreeActors('user-reader');
    bindContributorAuthorizer();

    get('/blog')->assertOk()
        ->assertDontSee('Write Post')
        ->assertDontSee('Drafts')
        ->assertSee('Bookmarks');
    get('/blog/posts/create')->assertForbidden();
    get("/blog/posts/{$post->slug}/edit")->assertForbidden();
    get('/blog/drafts')->assertForbidden();
    get('/blog/bookmarks')->assertOk()->assertSee('<meta name="robots" content="noindex, nofollow">', false);

    // Contributor without PostPublish sees Write Post + Drafts, 200 on post.create without Publish/Schedule controls.
    bindSliceThreeActors('user-contrib');
    get('/blog/posts/create')
        ->assertOk()
        ->assertSee('Save Draft')
        ->assertDontSee('Publish Now')
        ->assertDontSee('Schedule')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('application/ld+json', false);
});

it('lets a contributor upload cover + inline images, preview underline and striped GFM table, save drafts, and handles pending moderation redirects', function (): void {
    Storage::fake('public');
    bindSliceThreeActors('user-contrib');
    bindContributorAuthorizer();

    $engineering = BlogCategory::factory()->create(['name' => 'Engineering', 'slug' => 'engineering']);
    BlogCategory::factory()->disabled()->create(['name' => 'Hidden', 'slug' => 'hidden']);
    $laravelTag = BlogTag::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);

    get('/blog/posts/create')
        ->assertOk()
        ->assertSee('Engineering')
        ->assertDontSee('Hidden');

    $coverFile = UploadedFile::fake()->createWithContent('cover.png', makeBlogSliceThreePngBytes());
    $inlineFile = UploadedFile::fake()->createWithContent('diagram.png', makeBlogSliceThreePngBytes());
    $badFile = UploadedFile::fake()->createWithContent('bad.txt', 'not an image');

    $component = Livewire::test(PostCreateScreen::class);
    $component->call('save')->assertHasErrors(['categoryId', 'title', 'body']);

    $component->set('coverUpload', $badFile)
        ->assertSet('coverError', fn (?string $err): bool => is_string($err) && $err !== '');

    $component->set('coverUpload', $coverFile)
        ->assertSet('coverError', null);

    $coverImage = BlogImage::query()->latest('id')->firstOrFail();
    expect($component->get('featuredImageId'))->toBe($coverImage->id);

    $component->set('imageUpload', $inlineFile)
        ->assertSet('uploadError', null);

    $inlineImage = BlogImage::query()->latest('id')->firstOrFail();
    expect($inlineImage->id)->not->toBe($coverImage->id)
        ->and($component->get('body'))->toContain($inlineImage->directory);

    $body = $component->get('body')."\n\nDraft with ++underlined++ prose.\n\n| Col | Val |\n| --- | --- |\n| A | 1 |\n<script>bad()</script>";

    $component->set('categoryId', $engineering->id)
        ->set('title', 'Contributor Draft Story')
        ->set('slug', 'contributor-draft-story')
        ->set('excerpt', 'Short editorial teaser override.')
        ->set('body', $body)
        ->set('selectedTags', [$laravelTag->name])
        ->set('tagsInput', 'Livewire')
        ->call('switchTab', 'preview')
        ->assertSee('<u>underlined</u>', false)
        ->assertSee('<table>', false)
        ->assertDontSee('<script>bad()', false)
        ->call('save')
        ->assertRedirect('/blog/posts/contributor-draft-story/edit');

    $created = BlogPost::query()->where('slug', 'contributor-draft-story')->firstOrFail();
    expect($created->author_id)->toBe('user-contrib')
        ->and($created->published_at)->toBeNull()
        ->and($created->excerpt)->toBe('Short editorial teaser override.')
        ->and($created->featured_image_id)->toBe($coverImage->id)
        ->and($coverImage->fresh()?->imageable_id)->toBe($created->id)
        ->and($inlineImage->fresh()?->imageable_id)->toBe($created->id)
        ->and($created->tags()->pluck('name')->all())->toEqualCanonicalizing(['Laravel', 'Livewire']);

    // Submitting profanity routes into PendingModeration -> redirects to drafts with pending flash notice.
    Livewire::test(PostCreateScreen::class)
        ->set('categoryId', $engineering->id)
        ->set('title', 'Casino keyword submission')
        ->set('body', 'Contains casino spam word.')
        ->call('save')
        ->assertRedirect('/blog/drafts');

    $pending = BlogPost::query()->where('title', 'Casino keyword submission')->firstOrFail();
    expect($pending->status)->toBe(BlogContentStatus::PendingModeration);
});

it('supports publisher publish-now and schedule on post.create and full editorial lifecycle plus cover clear on post.edit', function (): void {
    Storage::fake('public');
    bindSliceThreeActors('user-editor');
    bindContributorAuthorizer();

    $engineering = BlogCategory::factory()->create(['name' => 'Engineering', 'slug' => 'engineering']);
    $guides = BlogCategory::factory()->create(['name' => 'Guides', 'slug' => 'guides']);
    $coverFile = UploadedFile::fake()->createWithContent('hero.png', makeBlogSliceThreePngBytes());

    // Publisher sees Publish Now and Schedule controls.
    get('/blog/posts/create')
        ->assertOk()
        ->assertSee('Publish Now')
        ->assertSee('Schedule');

    // Immediate publish redirects to post.show.
    Livewire::test(PostCreateScreen::class)
        ->set('categoryId', $engineering->id)
        ->set('title', 'Immediate Publisher Post')
        ->set('slug', 'immediate-publisher-post')
        ->set('body', 'Published immediately with ++editorial++ polish.')
        ->set('publishMode', 'publish')
        ->call('save')
        ->assertRedirect('/blog/posts/immediate-publisher-post');

    $published = BlogPost::query()->where('slug', 'immediate-publisher-post')->firstOrFail();
    expect($published->isPublished())->toBeTrue();

    // Schedule mode validates future timestamp and redirects to post.edit.
    $futureAt = Carbon::now()->addDays(2)->format('Y-m-d\TH:i');
    Livewire::test(PostCreateScreen::class)
        ->set('categoryId', $engineering->id)
        ->set('title', 'Scheduled Publisher Post')
        ->set('slug', 'scheduled-publisher-post')
        ->set('body', 'Scheduled for future release.')
        ->set('publishMode', 'schedule')
        ->set('publishedAt', $futureAt)
        ->call('save')
        ->assertRedirect('/blog/posts/scheduled-publisher-post/edit');

    $scheduled = BlogPost::query()->where('slug', 'scheduled-publisher-post')->firstOrFail();
    expect($scheduled->isScheduled())->toBeTrue();

    // post.edit loads non-public posts (draft, scheduled, pending, disabled), allows updating + slug redirect + cover upload & clear.
    $draftPost = BlogPost::factory()->draft()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-contrib',
        'title' => 'Non Public Draft Post',
        'slug' => 'non-public-draft-post',
    ]);
    $disabledPost = BlogPost::factory()->disabled()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-contrib',
        'title' => 'Disabled Editorial Post',
        'slug' => 'disabled-editorial-post',
    ]);
    $pendingPost = BlogPost::factory()->pending()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-contrib',
        'title' => 'Pending Editorial Post',
        'slug' => 'pending-editorial-post',
    ]);

    get('/blog/posts/missing-slug/edit')->assertNotFound();
    get("/blog/posts/{$disabledPost->slug}/edit")->assertOk()->assertSee('Disabled Editorial Post');
    get("/blog/posts/{$pendingPost->slug}/edit")->assertOk()->assertSee('Pending Editorial Post');

    $editComponent = Livewire::test(PostEditScreen::class, ['post' => $draftPost->slug]);
    $editComponent->set('coverUpload', $coverFile)
        ->set('categoryId', $guides->id)
        ->set('title', 'Updated Contributor Draft')
        ->set('slug', 'updated-contributor-draft')
        ->set('excerpt', 'Updated summary')
        ->set('body', 'Refined article body.')
        ->call('save')
        ->assertRedirect('/blog/posts/updated-contributor-draft/edit');

    $draftPost->refresh();
    expect($draftPost->title)->toBe('Updated Contributor Draft')
        ->and($draftPost->slug)->toBe('updated-contributor-draft')
        ->and($draftPost->featured_image_id)->not->toBeNull()
        ->and(BlogSlugRedirect::query()->where('old_slug', 'non-public-draft-post')->exists())->toBeTrue();

    // Clear featured image on post.edit sets featured_image_id back to null.
    Livewire::test(PostEditScreen::class, ['post' => 'updated-contributor-draft'])
        ->call('clearFeaturedImage')
        ->assertSet('featuredImageId', null)
        ->call('save');

    expect($draftPost->fresh()?->featured_image_id)->toBeNull();

    // Publish via PublishBlogPostAction, unpublish via UnpublishBlogPostAction, and delete via DeleteBlogPostAction.
    Livewire::test(PostEditScreen::class, ['post' => 'updated-contributor-draft'])
        ->call('publishNow')
        ->assertRedirect('/blog/posts/updated-contributor-draft');

    expect($draftPost->fresh()?->isPublished())->toBeTrue();

    Livewire::test(PostEditScreen::class, ['post' => 'updated-contributor-draft'])
        ->call('unpublishPost')
        ->assertRedirect('/blog/posts/updated-contributor-draft/edit');

    expect($draftPost->fresh()?->published_at)->toBeNull();

    Livewire::test(PostEditScreen::class, ['post' => 'updated-contributor-draft'])
        ->call('deletePost')
        ->assertRedirect('/blog');

    expect(BlogPost::query()->find($draftPost->id))->toBeNull();
});

it('scopes drafts cleanly for contributors vs Editorial Queue (All Authors) for publishers and preserves contributor reputation on publish', function (): void {
    bindSliceThreeActors('user-contrib');
    bindContributorAuthorizer();

    $category = BlogCategory::factory()->create(['name' => 'Architecture', 'slug' => 'architecture']);

    $contribDraft = BlogPost::factory()->draft()->create([
        'category_id' => $category->id,
        'author_id' => 'user-contrib',
        'title' => 'Contributor Queued Draft',
        'slug' => 'contributor-queued-draft',
    ]);
    $contribScheduled = BlogPost::factory()->scheduled()->create([
        'category_id' => $category->id,
        'author_id' => 'user-contrib',
        'title' => 'Contributor Queued Scheduled',
        'slug' => 'contributor-queued-scheduled',
    ]);
    $contribPublished = BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-contrib',
        'title' => 'Contributor Published Article',
        'slug' => 'contributor-published-article',
    ]);
    $editorDraft = BlogPost::factory()->draft()->create([
        'category_id' => $category->id,
        'author_id' => 'user-editor',
        'title' => 'Editor Private Draft',
        'slug' => 'editor-private-draft',
    ]);

    // Contributor sees only own draft, NO Editorial Queue toggle, and ?scope=all fails closed to own posts.
    get('/blog/drafts?scope=all')
        ->assertOk()
        ->assertSee('data-blog-drafts-table', false)
        ->assertSee('odd:bg-(--blog-surface) even:bg-(--blog-surface-subtle)/60', false)
        ->assertSee('Contributor Queued Draft')
        ->assertDontSee('Editor Private Draft')
        ->assertDontSee('Editorial Queue (All Authors)');

    $contribScreen = Livewire::test(DraftsScreen::class);
    $contribScreen->call('selectScope', 'all')
        ->assertSet('scope', 'mine')
        ->assertDontSee('Editor Private Draft')
        ->call('selectState', 'scheduled')
        ->assertSee('Contributor Queued Scheduled')
        ->call('selectState', 'published')
        ->assertSee('Contributor Published Article')
        ->call('selectState', 'all')
        ->assertSee('Contributor Queued Draft')
        ->assertSee('Contributor Published Article');

    // Contributor cannot invoke publishPost directly.
    Livewire::test(DraftsScreen::class)
        ->call('publishPost', $contribDraft->id)
        ->assertForbidden();

    expect($contribDraft->fresh()?->published_at)->toBeNull();

    // Editor sees Editorial Queue toggle, batch-resolved non-PII contributor bylines, and publishes contributor draft while preserving attribution & reputation.
    bindSliceThreeActors('user-editor');
    get('/blog/drafts')
        ->assertOk()
        ->assertSee('My Posts')
        ->assertSee('Editorial Queue (All Authors)')
        ->assertSee('Editor Private Draft')
        ->assertDontSee('Contributor Queued Draft');

    $editorScreen = Livewire::test(DraftsScreen::class);
    $editorScreen->call('selectScope', 'all')
        ->assertSet('scope', 'all')
        ->assertSee('Contributor Queued Draft')
        ->assertSee('Clara Contributor')
        ->assertDontSee('@example.com')
        ->call('publishPost', $contribDraft->id);

    $freshPublished = $contribDraft->fresh();
    expect($freshPublished?->isPublished())->toBeTrue()
        ->and($freshPublished?->author_id)->toBe('user-contrib')
        ->and($freshPublished?->first_published_awarded)->toBeTrue()
        ->and(BlogReputationLedger::query()
            ->where('user_id', 'user-contrib')
            ->where('action', 'post_published')
            ->where('reference_id', $contribDraft->id)
            ->exists())->toBeTrue();

    // Unpublish reverts back to draft.
    Livewire::test(DraftsScreen::class, ['scope' => 'all', 'state' => 'published'])
        ->call('unpublishPost', $contribDraft->id);

    expect($contribDraft->fresh()?->published_at)->toBeNull();
});

it('renders bookmarks across posts and flat comments with #comment-{id} deep links and handles post.show reactions, comment CRUD, locks, suspensions, and flagging', function (): void {
    bindSliceThreeActors('user-contrib');
    bindContributorAuthorizer();

    $category = BlogCategory::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
    $post = BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-contrib',
        'title' => 'Interactive Engagement Article',
        'slug' => 'interactive-engagement-article',
        'bookmarks_count' => 1,
        'comments_count' => 1,
    ]);
    $comment = BlogComment::factory()->create([
        'post_id' => $post->id,
        'author_id' => 'user-reviewer',
        'body' => 'Bookmarked ++comment++ note',
        'bookmarks_count' => 1,
    ]);
    BlogReaction::factory()->bookmark()->create([
        'user_id' => 'user-contrib',
        'reactable_type' => 'post',
        'reactable_id' => $post->id,
    ]);
    BlogReaction::factory()->bookmark()->create([
        'user_id' => 'user-contrib',
        'reactable_type' => 'comment',
        'reactable_id' => $comment->id,
    ]);

    // Bookmarks screen renders post and #comment-{id} deep links (never #answer-) and supports removeBookmark.
    get('/blog/bookmarks')
        ->assertOk()
        ->assertSee('Interactive Engagement Article')
        ->assertSee("/blog/posts/{$post->slug}#comment-{$comment->id}", false)
        ->assertDontSee('#answer-');

    Livewire::test(BookmarksScreen::class)
        ->call('removeBookmark', 'comment', $comment->id)
        ->assertDontSee('Bookmarked');

    expect($comment->fresh()?->bookmarks_count)->toBe(0);

    // Post author sees live Edit link, can self-bookmark, and self-vote fails gracefully without incrementing likes.
    get("/blog/posts/{$post->slug}")
        ->assertOk()
        ->assertSee('data-blog-edit-post', false)
        ->assertSee("/blog/posts/{$post->slug}/edit", false);

    Livewire::test(PostShowScreen::class, ['post' => $post->slug])
        ->call('toggleReaction', 'post', $post->id, 'like')
        ->assertSet('actionError', fn (?string $err): bool => is_string($err) && $err !== '');
    expect($post->fresh()?->likes_count)->toBe(0);

    // Reviewer can vote like/dislike/bookmark on post and comment, create/edit/delete flat comments, and flag post/comment.
    bindSliceThreeActors('user-reviewer');

    Livewire::test(PostShowScreen::class, ['post' => $post->slug])
        ->call('toggleReaction', 'post', $post->id, 'like')
        ->assertSet('actionError', null)
        ->call('toggleReaction', 'post', $post->id, 'bookmark')
        ->assertSet('actionError', null);

    expect($post->fresh()?->likes_count)->toBe(1)
        ->and($post->fresh()?->bookmarks_count)->toBe(2);

    $commentSection = Livewire::test(CommentSection::class, [
        'postId' => $post->id,
        'comments' => [],
        'canCreate' => true,
        'isLocked' => false,
    ]);
    $commentSection->set('newBody', 'Flat ++inline++ reviewer comment')
        ->call('createComment')
        ->assertDispatched('blog-post-mutated');

    $createdComment = BlogComment::query()->where('post_id', $post->id)->latest('id')->firstOrFail();
    expect($createdComment->author_id)->toBe('user-reviewer')
        ->and($post->fresh()?->comments_count)->toBe(2);

    // Link-heavy comment triggers PendingModeration notice cleanly.
    $commentSection->set('newBody', 'Links https://a.test https://b.test https://c.test')
        ->call('createComment')
        ->assertSet('actionNotice', fn (?string $msg): bool => is_string($msg) && $msg !== '');

    $commentSection->call('startEdit', $createdComment->id, $createdComment->body)
        ->set('editBody', 'Updated flat comment body')
        ->call('saveEdit')
        ->assertDispatched('blog-post-mutated');
    expect($createdComment->fresh()?->body)->toBe('Updated flat comment body');

    // Editor likes reviewer's comment, reviewer deletes own comment.
    bindSliceThreeActors('user-editor');
    Livewire::test(CommentSection::class, [
        'postId' => $post->id,
        'comments' => [],
        'canCreate' => true,
        'isLocked' => false,
    ])->call('toggleReaction', $createdComment->id, 'like')
        ->assertDispatched('blog-post-mutated');
    expect($createdComment->fresh()?->likes_count)->toBe(1);

    bindSliceThreeActors('user-reviewer');
    Livewire::test(CommentSection::class, [
        'postId' => $post->id,
        'comments' => [],
        'canCreate' => true,
        'isLocked' => false,
    ])->call('deleteComment', $createdComment->id)
        ->assertDispatched('blog-post-mutated');
    expect(BlogComment::query()->find($createdComment->id))->toBeNull();

    // Locked post rejects new comment creation with PostLockedException message.
    $post->update(['is_locked' => true]);
    Livewire::test(CommentSection::class, [
        'postId' => $post->id,
        'comments' => [],
        'canCreate' => true,
        'isLocked' => false,
    ])->set('newBody', 'Blocked on locked post')
        ->call('createComment')
        ->assertSet('actionError', fn (?string $err): bool => is_string($err) && $err !== '');

    // Suspended user reaction fails gracefully with UserSuspendedException message.
    BlogUserSuspension::factory()->create(['user_id' => 'user-reviewer', 'reason' => 'Spam']);
    Livewire::test(PostShowScreen::class, ['post' => $post->slug])
        ->call('toggleReaction', 'post', $post->id, 'dislike')
        ->assertSet('actionError', fn (?string $err): bool => is_string($err) && $err !== '');

    // FlagModal submits flag on post and handles duplicate unresolved flag cleanly.
    BlogUserSuspension::query()->where('user_id', 'user-reviewer')->delete();
    Livewire::test(FlagModal::class)
        ->call('openFlag', 'post', $post->id)
        ->assertSet('open', true)
        ->set('reason', BlogFlagReason::OffTopic->value)
        ->set('notes', 'Incorrect category')
        ->call('submitFlag')
        ->assertSet('open', false)
        ->assertDispatched('blog-post-mutated');

    expect(BlogFlag::query()->where('flaggable_type', 'post')->where('flaggable_id', $post->id)->count())->toBe(1);

    Livewire::test(FlagModal::class)
        ->call('openFlag', 'post', $post->id)
        ->set('reason', BlogFlagReason::Spam->value)
        ->call('submitFlag')
        ->assertSet('open', true)
        ->assertSet('formError', fn (?string $err): bool => is_string($err) && $err !== '');
});

it('re-enforces PostCreate and Drafts abilities on subsequent Livewire renders when permissions are revoked mid-session', function (): void {
    bindSliceThreeActors('user-contrib');
    bindContributorAuthorizer();

    $create = Livewire::test(PostCreateScreen::class)->assertOk();
    $drafts = Livewire::test(DraftsScreen::class)->assertOk();

    bindSliceThreeAuthorizer(static fn (): bool => false);

    $create->call('switchTab', 'preview')->assertForbidden();
    $drafts->call('selectState', 'all')->assertForbidden();
});
