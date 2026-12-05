<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Studeo\Blog\Contracts\BlogActorResolver;
use Studeo\Blog\Contracts\BlogAuthorContract;
use Studeo\Blog\Data\BlogAuthorData;
use Studeo\Blog\Enums\BlogSlugEntityType;
use Studeo\Blog\Models\BlogCategory;
use Studeo\Blog\Models\BlogComment;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Models\BlogReputationLedger;
use Studeo\Blog\Models\BlogSlugRedirect;
use Studeo\Blog\Models\BlogTag;
use Studeo\BlogLivewire\Livewire\IndexScreen;
use Studeo\BlogLivewire\Livewire\LeaderboardScreen;
use Studeo\BlogLivewire\Livewire\SearchScreen;

use function Pest\Laravel\get;

function bindTestBlogActors(?string $actorId = null): void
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

function blogFeedMarkup(string $html): string
{
    $start = strpos($html, 'data-blog-feed');
    $end = strpos($html, '<aside', $start === false ? 0 : $start);

    if ($start === false || $end === false) {
        return $html;
    }

    return substr($html, $start, $end - $start);
}

/**
 * @return list<string>
 */
function extractFeedSlugs(string $feedHtml): array
{
    preg_match_all('/data-post-slug="([^"]+)"/', $feedHtml, $matches);

    return $matches[1];
}

it('renders the public blog index with discovery sidebars, sorts, reading time, excerpt override, and canonical seo', function (): void {
    bindTestBlogActors(null);

    $pinnedCategory = BlogCategory::factory()->pinned()->create([
        'name' => 'Announcements',
        'slug' => 'announcements',
        'description' => 'Official blog releases',
        'order' => 1,
    ]);
    $engineering = BlogCategory::factory()->create([
        'name' => 'Engineering',
        'slug' => 'engineering',
        'description' => 'Backend architecture and database guides',
        'order' => 2,
    ]);
    $disabledCategory = BlogCategory::factory()->disabled()->create([
        'name' => 'Secret Editorial',
        'slug' => 'secret-editorial',
    ]);

    $eloquentTag = BlogTag::factory()->create(['name' => 'Eloquent', 'slug' => 'eloquent']);
    $livewireTag = BlogTag::factory()->create(['name' => 'Livewire', 'slug' => 'livewire']);

    $pinnedPost = BlogPost::factory()->pinned()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-ada',
        'title' => 'Dual Database Testing Architecture',
        'slug' => 'dual-database-testing-architecture',
        'excerpt' => 'Explicit author summary overriding Markdown extraction.',
        'body' => implode(' ', array_fill(0, 420, 'architecture')),
        'views_count' => 120,
        'likes_count' => 12,
        'comments_count' => 1,
        'published_at' => Carbon::now()->subHours(2),
    ]);
    $pinnedPost->tags()->sync([$eloquentTag->id, $livewireTag->id]);

    $popularPost = BlogPost::factory()->create([
        'category_id' => $pinnedCategory->id,
        'author_id' => 'user-grace',
        'title' => 'High Impact Query Tuning',
        'slug' => 'high-impact-query-tuning',
        'excerpt' => null,
        'body' => 'Use eager loading and **composite** indexes across PostgreSQL and ++MySQL++.',
        'views_count' => 320,
        'likes_count' => 95,
        'comments_count' => 2,
        'published_at' => Carbon::now()->subHours(5),
    ]);
    $popularPost->tags()->sync([$eloquentTag->id]);

    $commentedPost = BlogPost::factory()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-linus',
        'title' => 'Most Discussed Release Notes',
        'slug' => 'most-discussed-release-notes',
        'excerpt' => null,
        'body' => 'Community discussion thread notes.',
        'views_count' => 90,
        'likes_count' => 4,
        'comments_count' => 18,
        'published_at' => Carbon::now()->subHours(12),
    ]);
    BlogComment::factory()->create([
        'post_id' => $commentedPost->id,
        'author_id' => 'user-ada',
        'body' => 'Great release overview.',
    ]);

    // Hidden / non-public posts that must never appear in discovery or counts.
    BlogPost::factory()->draft()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-ada',
        'title' => 'Unpublished Draft Post',
        'slug' => 'unpublished-draft-post',
    ]);
    BlogPost::factory()->scheduled()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-ada',
        'title' => 'Future Scheduled Post',
        'slug' => 'future-scheduled-post',
    ]);
    BlogPost::factory()->disabled()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-linus',
        'title' => 'Disabled Hidden Post',
        'slug' => 'disabled-hidden-post',
    ]);
    BlogPost::factory()->pending()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-linus',
        'title' => 'Pending Moderation Post',
        'slug' => 'pending-moderation-post',
    ]);
    BlogPost::factory()->create([
        'category_id' => $disabledCategory->id,
        'author_id' => 'user-linus',
        'title' => 'Post In Disabled Category',
        'slug' => 'post-in-disabled-category',
    ]);

    $response = get('/blog')->assertOk();
    $response->assertSee('Dual Database Testing Architecture')
        ->assertSee('Explicit author summary overriding Markdown extraction.')
        ->assertSee('3 min read')
        ->assertSee('High Impact Query Tuning')
        ->assertSee('Most Discussed Release Notes')
        ->assertSee('Announcements')
        ->assertSee('Engineering')
        ->assertSee('Eloquent')
        ->assertSee('Ada Lovelace')
        ->assertSee('@adalovelace')
        ->assertSee('/blog/posts/dual-database-testing-architecture')
        ->assertDontSee('Unpublished Draft Post')
        ->assertDontSee('Future Scheduled Post')
        ->assertDontSee('Disabled Hidden Post')
        ->assertDontSee('Pending Moderation Post')
        ->assertDontSee('Post In Disabled Category')
        ->assertDontSee('Secret Editorial')
        ->assertDontSee('Write Post')
        ->assertDontSee('Drafts')
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('<link rel="canonical" href="http://localhost/blog">', false)
        ->assertSee('application/ld+json', false);

    // Popular sort keeps pinned first, then sorts by likes/views descending; emits noindex, follow.
    $popularResponse = get('/blog?sort=popular')->assertOk();
    $popularFeed = blogFeedMarkup((string) $popularResponse->getContent());

    expect(extractFeedSlugs($popularFeed))->toBe([
        'dual-database-testing-architecture',
        'high-impact-query-tuning',
        'most-discussed-release-notes',
    ]);
    $popularResponse->assertSee('<meta name="robots" content="noindex, follow">', false)
        ->assertSee('<link rel="canonical" href="http://localhost/blog">', false);

    // Most commented sort keeps pinned first, then orders by comments_count descending.
    $commentedFeed = blogFeedMarkup((string) get('/blog?sort=most_commented')->assertOk()->getContent());
    expect(extractFeedSlugs($commentedFeed))->toBe([
        'dual-database-testing-architecture',
        'most-discussed-release-notes',
        'high-impact-query-tuning',
    ]);

    // Oldest sort keeps pinned first, then orders oldest published_at first.
    $oldestFeed = blogFeedMarkup((string) get('/blog?sort=oldest')->assertOk()->getContent());
    expect(extractFeedSlugs($oldestFeed))->toBe([
        'dual-database-testing-architecture',
        'most-discussed-release-notes',
        'high-impact-query-tuning',
    ]);

    // Livewire reactivity updates sort and resets cleanly without exposing Write Post/Drafts for Slice 1.
    $livewire = Livewire::test(IndexScreen::class);
    $livewire->call('selectSort', 'most_commented')
        ->assertSet('sort', 'most_commented')
        ->assertViewHas('feed', static fn (array $feed): bool => $feed['items'][1]['slug'] === 'most-discussed-release-notes');
    $livewire->call('resetFilters')
        ->assertSet('sort', 'latest')
        ->assertViewHas('feed', static fn (array $feed): bool => count($feed['items']) === 3);
});

it('paginates the blog index cleanly across page 2 with self-referencing canonical url', function (): void {
    bindTestBlogActors(null);

    $category = BlogCategory::factory()->create(['name' => 'Guides', 'slug' => 'guides']);

    for ($i = 1; $i <= 23; $i++) {
        BlogPost::factory()->create([
            'category_id' => $category->id,
            'author_id' => 'user-ada',
            'title' => sprintf('Paginated Post %02d', $i),
            'slug' => sprintf('paginated-post-%02d', $i),
            'published_at' => Carbon::now()->subMinutes(30 - $i),
        ]);
    }

    $pageTwo = get('/blog?page=2')->assertOk();
    $pageTwoFeed = blogFeedMarkup((string) $pageTwo->getContent());

    expect($pageTwoFeed)->toContain('Paginated Post 03')
        ->and($pageTwoFeed)->not->toContain('Paginated Post 23');

    $pageTwo->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('<link rel="canonical" href="http://localhost/blog?page=2">', false);
});

it('renders enabled categories, handles post-auth retired 301 redirects, and fails closed on disabled or private targets', function (): void {
    bindTestBlogActors(null);

    $category = BlogCategory::factory()->create([
        'name' => 'Backend Architecture',
        'slug' => 'backend-architecture',
        'description' => 'Service boundaries and persistence.',
    ]);
    $disabledCategory = BlogCategory::factory()->disabled()->create([
        'name' => 'Retired Staff',
        'slug' => 'retired-staff',
    ]);

    BlogSlugRedirect::factory()->create([
        'entity_type' => BlogSlugEntityType::Category->value,
        'entity_id' => $category->id,
        'old_slug' => 'old-backend',
    ]);
    BlogSlugRedirect::factory()->create([
        'entity_type' => BlogSlugEntityType::Category->value,
        'entity_id' => $disabledCategory->id,
        'old_slug' => 'old-staff-category',
    ]);

    BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
        'title' => 'Designing Category Boundaries',
        'slug' => 'designing-category-boundaries',
    ]);

    get('/blog/categories/backend-architecture')
        ->assertOk()
        ->assertSee('Backend Architecture')
        ->assertSee('Designing Category Boundaries')
        ->assertSee('BreadcrumbList')
        ->assertSee('<link rel="canonical" href="http://localhost/blog/categories/backend-architecture">', false);

    get('/blog/categories/old-backend')
        ->assertStatus(301)
        ->assertRedirect('http://localhost/blog/categories/backend-architecture');

    get('/blog/categories/retired-staff')->assertNotFound();
    get('/blog/categories/old-staff-category')->assertNotFound();
    get('/blog/categories/does-not-exist')->assertNotFound();

    // Private blog blocks guest BEFORE redirect resolution so retired slugs never leak.
    config(['blog.guest_access.allow_reading' => false]);
    get('/blog/categories/old-backend')->assertStatus(401);

    // Authenticated viewer with allow_reading=false still receives fail-closed SEO without private category name.
    bindTestBlogActors('user-ada');
    get('/blog/categories/backend-architecture')
        ->assertOk()
        ->assertSee('<title>Category · Laravel</title>', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('<link rel="canonical"', false)
        ->assertDontSee('application/ld+json', false);
});

it('renders tag screens, handles post-auth retired tag 301 redirects, and fails closed when reading is disabled', function (): void {
    bindTestBlogActors(null);

    $category = BlogCategory::factory()->create(['name' => 'PHP', 'slug' => 'php']);
    $tag = BlogTag::factory()->create(['name' => 'PHPStan', 'slug' => 'phpstan']);

    BlogSlugRedirect::factory()->create([
        'entity_type' => BlogSlugEntityType::Tag->value,
        'entity_id' => $tag->id,
        'old_slug' => 'static-analysis',
    ]);

    $taggedPost = BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-grace',
        'title' => 'Level 8 Generics Guide',
        'slug' => 'level-8-generics-guide',
    ]);
    $taggedPost->tags()->sync([$tag->id]);

    BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
        'title' => 'Unrelated CSS Post',
        'slug' => 'unrelated-css-post',
    ]);

    $draftTaggedPost = BlogPost::factory()->draft()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
        'title' => 'Draft Tagged Post',
        'slug' => 'draft-tagged-post',
    ]);
    $draftTaggedPost->tags()->sync([$tag->id]);

    get('/blog/tags/phpstan')
        ->assertOk()
        ->assertSee('PHPStan')
        ->assertSee('Level 8 Generics Guide')
        ->assertDontSee('Unrelated CSS Post')
        ->assertDontSee('Draft Tagged Post')
        ->assertSee('BreadcrumbList')
        ->assertSee('<link rel="canonical" href="http://localhost/blog/tags/phpstan">', false);

    get('/blog/tags/static-analysis')
        ->assertStatus(301)
        ->assertRedirect('http://localhost/blog/tags/phpstan');

    get('/blog/tags/missing-tag')->assertNotFound();

    config(['blog.guest_access.allow_reading' => false]);
    get('/blog/tags/static-analysis')->assertStatus(401);
});

it('searches public content cleanly, handles blank queries, and emits noindex nofollow with zero json-ld', function (): void {
    bindTestBlogActors(null);

    $category = BlogCategory::factory()->create(['name' => 'Guides', 'slug' => 'guides']);
    BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
        'title' => 'QuantumIndexer Guide',
        'slug' => 'quantum-indexer-guide',
    ]);

    BlogPost::factory()->disabled()->create([
        'category_id' => $category->id,
        'author_id' => 'user-linus',
        'title' => 'Disabled QuantumIndexer Secret',
        'slug' => 'disabled-quantum-indexer-secret',
    ]);
    BlogPost::factory()->draft()->create([
        'category_id' => $category->id,
        'author_id' => 'user-linus',
        'title' => 'Draft QuantumIndexer Secret',
        'slug' => 'draft-quantum-indexer-secret',
    ]);

    get('/blog/search')
        ->assertOk()
        ->assertSee('Search the blog')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee('<link rel="canonical" href="http://localhost/blog/search">', false)
        ->assertDontSee('application/ld+json', false);

    get('/blog/search?q=QuantumIndexer')
        ->assertOk()
        ->assertSee('QuantumIndexer Guide')
        ->assertDontSee('Disabled QuantumIndexer Secret')
        ->assertDontSee('Draft QuantumIndexer Secret')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('application/ld+json', false);

    Livewire::test(SearchScreen::class)
        ->set('q', 'QuantumIndexer')
        ->call('submitSearch')
        ->assertSee('QuantumIndexer Guide')
        ->call('clearSearch')
        ->assertSet('q', '');
});

it('renders striped leaderboard tables and gates my reputation behind authentication', function (): void {
    bindTestBlogActors(null);

    BlogReputationLedger::factory()->create([
        'user_id' => 'user-ada',
        'actor_id' => 'user-grace',
        'points' => 50,
        'action' => 'post_published',
        'created_at' => Carbon::now()->subDays(2),
    ]);
    BlogReputationLedger::factory()->create([
        'user_id' => 'user-grace',
        'actor_id' => null,
        'points' => 60,
        'action' => 'comment_approved',
        'created_at' => Carbon::now()->subDays(15),
    ]);
    BlogReputationLedger::factory()->create([
        'user_id' => 'user-linus',
        'actor_id' => null,
        'points' => 100,
        'action' => 'post_published',
        'created_at' => Carbon::now()->subDays(60),
    ]);

    // Guest view: sees all-time rankings in a striped table, never sees My Reputation even when ?tab=reputation is requested.
    get('/blog/leaderboard?tab=reputation')
        ->assertOk()
        ->assertSee('data-blog-leaderboard-table', false)
        ->assertSee('odd:bg-(--blog-surface) even:bg-(--blog-surface-subtle)/60', false)
        ->assertSee('Linus Torvalds')
        ->assertSee('Grace Hopper')
        ->assertSee('Ada Lovelace')
        ->assertDontSee('My Reputation')
        ->assertDontSee('data-blog-reputation-entry', false);

    // Week period narrows to recent 7-day entries.
    get('/blog/leaderboard?period=week')
        ->assertOk()
        ->assertSee('Ada Lovelace')
        ->assertDontSee('Linus Torvalds')
        ->assertSee('<meta name="robots" content="noindex, follow">', false);

    // Authenticated view: sees My Reputation tab and striped personal reputation ledger table.
    bindTestBlogActors('user-ada');
    Route::getRoutes()->refreshNameLookups();

    get('/blog/leaderboard?tab=reputation')
        ->assertOk()
        ->assertSee('My Reputation')
        ->assertSee('data-blog-reputation-table', false)
        ->assertSee('odd:bg-(--blog-surface) even:bg-(--blog-surface-subtle)/60', false)
        ->assertSee('data-blog-reputation-entry', false)
        ->assertSee('+50')
        ->assertSee('Grace Hopper')
        ->assertSee('<meta name="robots" content="noindex, follow">', false);

    Livewire::test(LeaderboardScreen::class)
        ->call('selectPeriod', 'month')
        ->assertSet('period', 'month')
        ->call('selectTab', 'reputation')
        ->assertSet('tab', 'reputation')
        ->assertSee('data-blog-reputation-entry', false);
});
