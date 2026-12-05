<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Studeo\Blog\Contracts\BlogActorResolver;
use Studeo\Blog\Contracts\BlogAuthorContract;
use Studeo\Blog\Data\BlogAuthorData;
use Studeo\Blog\Enums\BlogReactionType;
use Studeo\Blog\Enums\BlogSlugEntityType;
use Studeo\Blog\Models\BlogCategory;
use Studeo\Blog\Models\BlogComment;
use Studeo\Blog\Models\BlogImage;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Models\BlogReaction;
use Studeo\Blog\Models\BlogSlugRedirect;
use Studeo\Blog\Models\BlogTag;
use Studeo\BlogLivewire\Livewire\PostShowScreen;
use Studeo\BlogLivewire\Support\BlogPostViewRecorder;

use function Pest\Laravel\flushSession;
use function Pest\Laravel\get;

function bindSliceTwoBlogActors(?string $actorId = null): void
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
        /**
         * @var array<string, BlogAuthorData>
         */
        private array $authors;

        public function __construct()
        {
            $this->authors = [
                'user-ada' => new BlogAuthorData('user-ada', 'Ada Lovelace', 'adalovelace', 'https://example.test/avatars/ada.png'),
                'user-grace' => new BlogAuthorData('user-grace', 'Grace Hopper', 'ghopper', null),
                'user-linus' => new BlogAuthorData('user-linus', 'Linus Torvalds', 'ltorvalds', null),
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

/**
 * @return array<int, array<string, mixed>>
 */
function extractBlogJsonLdGraph(string $html): array
{
    $matched = preg_match('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $matches);
    expect($matched)->toBe(1);

    $decoded = json_decode($matches[1] ?? '', true, flags: JSON_THROW_ON_ERROR);
    expect($decoded)->toBeArray();

    /** @var array<int, array<string, mixed>> $items */
    $items = isset($decoded['@graph']) && is_array($decoded['@graph']) ? $decoded['@graph'] : [$decoded];

    return $items;
}

function assertAppearsBefore(string $html, string $first, string $second): void
{
    $firstPos = strpos($html, $first);
    $secondPos = strpos($html, $second);

    expect($firstPos)->toBeInt()
        ->and($secondPos)->toBeInt()
        ->and((int) $firstPos)->toBeLessThan((int) $secondPos);
}

it('renders public post.show with featured image, prose, striped GFM tables, flat comments, related posts, and BlogPosting JSON-LD', function (): void {
    Storage::fake('public');
    bindSliceTwoBlogActors('user-grace');

    $category = BlogCategory::factory()->create(['name' => 'Engineering', 'slug' => 'engineering']);
    $laravel = BlogTag::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
    $pgsql = BlogTag::factory()->create(['name' => 'PostgreSQL', 'slug' => 'postgresql']);
    $ulid = strtolower((string) Str::ulid());
    $cover = BlogImage::factory()->create([
        'user_id' => 'user-ada',
        'directory' => "images/{$ulid}-160-320",
        'width' => 320,
        'height' => 240,
    ]);

    $post = BlogPost::factory()->pinned()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
        'title' => 'Dual Database Testing Architecture',
        'slug' => 'dual-database-testing-architecture',
        'excerpt' => 'Run PostgreSQL and MySQL suites cleanly with isolated databases.',
        'body' => "Write suites with ++isolated databases++.\n\n| Engine | Config |\n| --- | --- |\n| PostgreSQL | phpunit.xml.dist |\n| MySQL | phpunit.mysql.xml.dist |\n\n<script>alert('xss')</script>\n\n".implode(' ', array_fill(0, 220, 'testing')),
        'featured_image_id' => $cover->id,
        'views_count' => 100,
        'likes_count' => 14,
        'dislikes_count' => 1,
        'bookmarks_count' => 3,
        'comments_count' => 2,
        'published_at' => Carbon::now()->subHours(2),
    ]);
    $post->tags()->sync([$laravel->id, $pgsql->id]);

    $olderLowVote = BlogComment::factory()->create([
        'post_id' => $post->id,
        'author_id' => 'user-linus',
        'body' => 'Check ++older inline++ note <script>bad()</script>',
        'likes_count' => 2,
        'created_at' => Carbon::now()->subMinutes(120),
    ]);
    $newerHighVote = BlogComment::factory()->create([
        'post_id' => $post->id,
        'author_id' => 'user-ada',
        'body' => 'Use separate phpunit files for dual databases.',
        'likes_count' => 15,
        'created_at' => Carbon::now()->subMinutes(30),
    ]);
    BlogComment::factory()->pending()->create([
        'post_id' => $post->id,
        'author_id' => 'user-linus',
        'body' => 'Pending comment must stay hidden',
    ]);

    BlogReaction::factory()->create([
        'user_id' => 'user-grace',
        'reactable_type' => 'post',
        'reactable_id' => $post->id,
        'scope' => 'vote',
        'type' => BlogReactionType::Like,
    ]);
    BlogReaction::factory()->bookmark()->create([
        'user_id' => 'user-grace',
        'reactable_type' => 'post',
        'reactable_id' => $post->id,
    ]);
    BlogReaction::factory()->create([
        'user_id' => 'user-grace',
        'reactable_type' => 'comment',
        'reactable_id' => $newerHighVote->id,
        'scope' => 'vote',
        'type' => BlogReactionType::Like,
    ]);

    $related = BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-linus',
        'title' => 'Related Migration Practices',
        'slug' => 'related-migration-practices',
    ]);

    $response = get("/blog/posts/{$post->slug}?comment={$newerHighVote->id}")->assertOk();
    $html = (string) $response->getContent();

    $response->assertSee('Dual Database Testing Architecture')
        ->assertSee('Run PostgreSQL and MySQL suites cleanly with isolated databases.')
        ->assertSee('2 min read')
        ->assertSee('data-blog-featured-image', false)
        ->assertSee($cover->directory)
        ->assertSee('<u>isolated databases</u>', false)
        ->assertSee('<table>', false)
        ->assertSee('&lt;script&gt;alert(\'xss\')&lt;/script&gt;', false)
        ->assertDontSee("<script>alert('xss')</script>", false)
        ->assertSee('<u>older inline</u>', false)
        ->assertDontSee('<script>bad()</script>', false)
        ->assertDontSee('Pending comment must stay hidden')
        ->assertSee('id="comment-'.$olderLowVote->id.'"', false)
        ->assertSee('id="comment-'.$newerHighVote->id.'"', false)
        ->assertSee('data-highlighted="true"', false)
        ->assertSee('data-viewer-vote="like"', false)
        ->assertSee('data-viewer-bookmarked="true"', false)
        ->assertSee('Related Migration Practices')
        ->assertSee('Ada Lovelace')
        ->assertSee('@adalovelace')
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('<link rel="canonical" href="http://localhost/blog/posts/dual-database-testing-architecture">', false)
        ->assertSee('<meta property="og:type" content="article">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

    // Default comment order is oldest first.
    assertAppearsBefore($html, 'id="comment-'.$olderLowVote->id.'"', 'id="comment-'.$newerHighVote->id.'"');

    // Verify BlogPosting + BreadcrumbList JSON-LD and NO QAPage schema.
    $graph = extractBlogJsonLdGraph($html);
    $types = array_map(static fn (array $node): string => (string) ($node['@type'] ?? ''), $graph);

    expect($types)->toContain('BlogPosting')
        ->and($types)->toContain('BreadcrumbList')
        ->and($types)->not->toContain('QAPage')
        ->and($html)->not->toContain('acceptedAnswer')
        ->and($post->fresh()?->views_count)->toBe(101);
});

it('supports flat comment sorting (oldest, newest, votes), keeps canonical clean, and opens post/comment share dialogs', function (): void {
    bindSliceTwoBlogActors(null);

    $category = BlogCategory::factory()->create(['name' => 'Guides', 'slug' => 'guides']);
    $post = BlogPost::factory()->locked()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
        'title' => 'Comment Sorting And Deep Links',
        'slug' => 'comment-sorting-and-deep-links',
        'views_count' => 50,
    ]);

    $first = BlogComment::factory()->create([
        'post_id' => $post->id,
        'author_id' => 'user-grace',
        'body' => 'Oldest low-vote comment',
        'likes_count' => 1,
        'created_at' => Carbon::now()->subMinutes(120),
    ]);
    $second = BlogComment::factory()->create([
        'post_id' => $post->id,
        'author_id' => 'user-linus',
        'body' => 'Middle highest-vote comment',
        'likes_count' => 20,
        'created_at' => Carbon::now()->subMinutes(60),
    ]);
    $third = BlogComment::factory()->create([
        'post_id' => $post->id,
        'author_id' => 'user-ada',
        'body' => 'Newest medium-vote comment',
        'likes_count' => 7,
        'created_at' => Carbon::now()->subMinutes(10),
    ]);

    // Default (oldest): first -> second -> third
    $oldestHtml = (string) get("/blog/posts/{$post->slug}")->assertOk()->getContent();
    assertAppearsBefore($oldestHtml, 'Oldest low-vote comment', 'Middle highest-vote comment');
    assertAppearsBefore($oldestHtml, 'Middle highest-vote comment', 'Newest medium-vote comment');

    // Votes sort via query string: second (20) -> third (7) -> first (1), canonical strips comment_sort.
    $votesResponse = get("/blog/posts/{$post->slug}?comment_sort=votes")->assertOk();
    $votesHtml = (string) $votesResponse->getContent();
    assertAppearsBefore($votesHtml, 'Middle highest-vote comment', 'Newest medium-vote comment');
    assertAppearsBefore($votesHtml, 'Newest medium-vote comment', 'Oldest low-vote comment');
    $votesResponse->assertSee('<link rel="canonical" href="http://localhost/blog/posts/comment-sorting-and-deep-links">', false);

    // Livewire comment sort + share dialog deep links.
    $component = Livewire::test(PostShowScreen::class, ['post' => $post->slug]);
    $component->call('selectCommentSort', 'newest')
        ->assertSet('commentSort', 'newest')
        ->assertViewHas('comments', static fn (array $comments): bool => $comments[0]['id'] === $third->id && $comments[2]['id'] === $first->id);

    $component->call('openShare', 'comment', $second->id)
        ->assertSet('shareOpen', true)
        ->assertSee('data-blog-share-dialog', false)
        ->assertSee("http://localhost/blog/posts/comment-sorting-and-deep-links#comment-{$second->id}");

    $component->call('closeShare')
        ->assertSet('shareOpen', false)
        ->assertDontSee('data-blog-share-dialog', false);
});

it('deduplicates view counts per session, skips bots, and isolates distinct sessions', function (): void {
    bindSliceTwoBlogActors(null);

    $category = BlogCategory::factory()->create();
    $post = BlogPost::factory()->create([
        'category_id' => $category->id,
        'slug' => 'view-dedup-post',
        'views_count' => 25,
    ]);

    // Bot request does not increment.
    get('/blog/posts/view-dedup-post', ['HTTP_USER_AGENT' => 'Googlebot/2.1'])->assertOk();
    expect($post->fresh()?->views_count)->toBe(25);

    // Initial GET increments once; repeat GET in same session does not increment.
    get('/blog/posts/view-dedup-post')->assertOk();
    expect($post->fresh()?->views_count)->toBe(26)
        ->and(session(BlogPostViewRecorder::SESSION_KEY))->toBe([$post->id]);

    get('/blog/posts/view-dedup-post?comment_sort=votes')->assertOk();
    expect($post->fresh()?->views_count)->toBe(26);

    // Livewire reactivity does not double-count.
    Livewire::test(PostShowScreen::class, ['post' => $post->slug])
        ->call('selectCommentSort', 'newest');
    expect($post->fresh()?->views_count)->toBe(26);

    // Fresh session increments once.
    flushSession();
    get('/blog/posts/view-dedup-post')->assertOk();
    expect($post->fresh()?->views_count)->toBe(27);
});

it('handles retired post 301 redirects post-auth, returns 404 on non-public states, and fails closed when guest reading is disabled', function (): void {
    bindSliceTwoBlogActors(null);

    $category = BlogCategory::factory()->create(['slug' => 'releases']);
    $disabledCategory = BlogCategory::factory()->disabled()->create(['slug' => 'hidden-releases']);

    $publicPost = BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
        'title' => 'Public Release Guide',
        'slug' => 'public-release-guide',
    ]);
    $draftPost = BlogPost::factory()->draft()->create([
        'category_id' => $category->id,
        'slug' => 'draft-only-post',
    ]);
    $scheduledPost = BlogPost::factory()->scheduled()->create([
        'category_id' => $category->id,
        'slug' => 'scheduled-only-post',
    ]);
    $disabledPost = BlogPost::factory()->disabled()->create([
        'category_id' => $category->id,
        'slug' => 'disabled-only-post',
    ]);
    $pendingPost = BlogPost::factory()->pending()->create([
        'category_id' => $category->id,
        'slug' => 'pending-only-post',
    ]);
    $flaggedPost = BlogPost::factory()->flagged()->create([
        'category_id' => $category->id,
        'slug' => 'flagged-only-post',
    ]);
    $spamPost = BlogPost::factory()->spam()->create([
        'category_id' => $category->id,
        'slug' => 'spam-only-post',
    ]);
    $hiddenCatPost = BlogPost::factory()->create([
        'category_id' => $disabledCategory->id,
        'slug' => 'hidden-category-post',
    ]);

    BlogSlugRedirect::factory()->create([
        'entity_type' => BlogSlugEntityType::Post->value,
        'entity_id' => $publicPost->id,
        'old_slug' => 'old-release-guide',
    ]);
    BlogSlugRedirect::factory()->create([
        'entity_type' => BlogSlugEntityType::Post->value,
        'entity_id' => $disabledPost->id,
        'old_slug' => 'old-disabled-release',
    ]);
    BlogSlugRedirect::factory()->create([
        'entity_type' => BlogSlugEntityType::Post->value,
        'entity_id' => $draftPost->id,
        'old_slug' => 'old-draft-release',
    ]);

    // Retired public post slug redirects 301; retired non-public slugs and non-public posts return 404.
    get('/blog/posts/old-release-guide')
        ->assertStatus(301)
        ->assertRedirect('http://localhost/blog/posts/public-release-guide');

    foreach ([
        '/blog/posts/old-disabled-release',
        '/blog/posts/old-draft-release',
        '/blog/posts/does-not-exist',
        '/blog/posts/draft-only-post',
        '/blog/posts/scheduled-only-post',
        '/blog/posts/disabled-only-post',
        '/blog/posts/pending-only-post',
        '/blog/posts/flagged-only-post',
        '/blog/posts/spam-only-post',
        '/blog/posts/hidden-category-post',
    ] as $notFoundPath) {
        get($notFoundPath)->assertNotFound();
    }

    get('/blog/posts/create')->assertStatus(401);

    expect($draftPost->fresh()?->views_count)->toBe(0)
        ->and($scheduledPost->fresh()?->views_count)->toBe(0)
        ->and($disabledPost->fresh()?->views_count)->toBe(0)
        ->and($pendingPost->fresh()?->views_count)->toBe(0)
        ->and($flaggedPost->fresh()?->views_count)->toBe(0)
        ->and($spamPost->fresh()?->views_count)->toBe(0)
        ->and($hiddenCatPost->fresh()?->views_count)->toBe(0);

    // Pending/disabled comment share cards fail closed cleanly.
    $pendingComment = BlogComment::factory()->pending()->create([
        'post_id' => $publicPost->id,
        'author_id' => 'user-linus',
        'body' => 'Secret pending comment',
    ]);
    Livewire::test(PostShowScreen::class, ['post' => $publicPost->slug])
        ->call('openShare', 'comment', $pendingComment->id)
        ->assertDontSee('Secret pending comment');

    // Private blog: guests are rejected BEFORE redirect resolution (401 without login route, 302 with login route).
    config(['blog.guest_access.allow_reading' => false]);
    get('/blog/posts/public-release-guide')->assertStatus(401);
    get('/blog/posts/old-release-guide')->assertStatus(401);

    Route::get('/login', static fn (): string => 'login-page')->name('login');
    Route::getRoutes()->refreshNameLookups();
    get('/blog/posts/old-release-guide')->assertRedirect(route('login'));

    // Authenticated viewer with allow_reading=false receives fail-closed SEO (noindex, fallback title, zero JSON-LD) and scrubbed share card.
    bindSliceTwoBlogActors('user-ada');
    get('/blog/posts/public-release-guide')
        ->assertOk()
        ->assertSee('<title>Article · Laravel</title>', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('<link rel="canonical"', false)
        ->assertDontSee('application/ld+json', false);

    Livewire::test(PostShowScreen::class, ['post' => $publicPost->slug])
        ->call('openShare', 'post')
        ->assertSee('Guest reading is currently disabled')
        ->assertDontSee('meta property="og:title"', false);
});
