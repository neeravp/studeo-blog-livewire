<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Studeo\Blog\Contracts\BlogActorResolver;
use Studeo\Blog\Contracts\BlogAuthorContract;
use Studeo\Blog\Contracts\BlogAuthorizationContext;
use Studeo\Blog\Contracts\BlogAuthorizer;
use Studeo\Blog\Data\BlogAuthorData;
use Studeo\Blog\Models\BlogCategory;
use Studeo\Blog\Models\BlogComment;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Models\BlogTag;

use function Pest\Laravel\get;

function bindStepFiveSixActors(?string $actorId = null): void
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
        public function resolveAuthor(string $authorId): ?BlogAuthorData
        {
            return match ($authorId) {
                'user-ada' => new BlogAuthorData('user-ada', 'Ada Lovelace', 'adalovelace', null),
                'user-grace' => new BlogAuthorData('user-grace', 'Grace Hopper', 'ghopper', null),
                default => null,
            };
        }

        public function resolveAuthors(array $authorIds): array
        {
            $resolved = [];

            foreach ($authorIds as $id) {
                $author = $this->resolveAuthor($id);

                if ($author !== null) {
                    $resolved[$id] = $author;
                }
            }

            return $resolved;
        }
    });

    app()->bind(BlogAuthorizer::class, static fn (): BlogAuthorizer => new class implements BlogAuthorizer
    {
        public function allows(BlogAuthorizationContext $context): bool
        {
            return true;
        }
    });
}

it('renders post.show as full-width editorial reading layout with single SVG icon action bars and tooltips', function (): void {
    bindStepFiveSixActors('user-grace');

    $category = BlogCategory::factory()->create(['name' => 'Engineering', 'slug' => 'engineering']);
    $post = BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
        'title' => 'Editorial Reading Flow Post',
        'slug' => 'editorial-reading-flow-post',
        'published_at' => Carbon::now()->subHour(),
    ]);
    $comment = BlogComment::factory()->create([
        'post_id' => $post->id,
        'author_id' => 'user-ada',
        'body' => 'Insightful editorial note.',
    ]);
    $ownComment = BlogComment::factory()->create([
        'post_id' => $post->id,
        'author_id' => 'user-grace',
        'body' => 'Own comment for edit and delete icons.',
    ]);

    $response = get("/blog/posts/{$post->slug}")->assertOk();
    $html = (string) $response->getContent();

    // Horizontal action bar beneath article prose; old cramped vertical vote rail removed; single share trigger for post.
    expect($html)->toContain('data-blog-post-actions')
        ->and($html)->not->toContain('sm:w-20 sm:shrink-0 sm:flex-col')
        ->and(substr_count($html, 'data-blog-share-trigger="post"'))->toBe(1);

    // Every post and comment action button uses an inline SVG icon + accessible aria-label + tooltip while keeping data-blog-* hooks.
    $expectedPostHooks = [
        'data-blog-post-like',
        'data-blog-post-dislike',
        'data-blog-post-bookmark',
        'data-blog-copy-value="http://localhost/blog/posts/'.$post->slug.'"',
        'data-blog-share-trigger="post"',
        'data-blog-flag-trigger="post"',
    ];

    foreach ($expectedPostHooks as $hook) {
        expect($html)->toContain($hook);
    }

    $dom = new DOMDocument;
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);

    foreach ([
        '//*[@data-blog-post-like]',
        '//*[@data-blog-post-dislike]',
        '//*[@data-blog-post-bookmark]',
        '//*[@data-blog-post-actions]//*[@data-blog-copy]',
        '//*[@data-blog-share-trigger="post"]',
        '//*[@data-blog-flag-trigger="post"]',
        "//*[@data-blog-comment-like=\"{$comment->id}\"]",
        "//*[@data-blog-comment-dislike=\"{$comment->id}\"]",
        "//*[@data-blog-comment-bookmark=\"{$comment->id}\"]",
        "//*[@data-blog-flag-trigger=\"comment-{$comment->id}\"]",
        "//*[@data-blog-comment-permalink=\"{$comment->id}\"]",
        "//*[@data-blog-comment=\"{$comment->id}\"]//*[@data-blog-copy]",
        "//*[@data-blog-share-trigger=\"comment-{$comment->id}\"]",
        "//*[@data-blog-comment-edit=\"{$ownComment->id}\"]",
        "//*[@data-blog-comment-delete-arm=\"{$ownComment->id}\"]",
    ] as $expr) {
        $nodes = $xpath->query($expr);
        expect($nodes)->toBeInstanceOf(DOMNodeList::class);
        assert($nodes instanceof DOMNodeList);
        expect($nodes->length)->toBe(1, "Expected 1 node for {$expr}");
        $node = $nodes->item(0);
        expect($node)->toBeInstanceOf(DOMElement::class);
        assert($node instanceof DOMElement);
        $svgs = $xpath->query('.//*[local-name()="svg"]', $node);
        expect($svgs)->toBeInstanceOf(DOMNodeList::class);
        assert($svgs instanceof DOMNodeList);
        expect($node->getAttribute('aria-label'))->not->toBe('', "Missing aria-label on {$expr}")
            ->and($node->getAttribute('data-blog-tooltip'))->not->toBe('', "Missing data-blog-tooltip on {$expr}")
            ->and($svgs->length)->toBeGreaterThanOrEqual(1, "Missing SVG icon on {$expr}");
    }
});

it('supports non-sticky host-embedded shell toggles and single-row topic bar across discovery screens', function (): void {
    bindStepFiveSixActors(null);

    $category = BlogCategory::factory()->create(['name' => 'Architecture', 'slug' => 'architecture']);
    $tag = BlogTag::factory()->create(['name' => 'Livewire', 'slug' => 'livewire']);
    $post = BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
        'title' => 'Shell Flexibility Guide',
        'slug' => 'shell-flexibility-guide',
        'published_at' => Carbon::now()->subHour(),
    ]);
    $post->tags()->sync([$tag->id]);

    // Defaults: sticky nav, brand visible, page header visible, single-row non-sticky topic bar visible.
    $defaultHtml = (string) get('/blog')->assertOk()->getContent();
    expect($defaultHtml)->toContain('data-blog-nav-sticky="true"')
        ->and($defaultHtml)->toContain('data-blog-nav-brand')
        ->and($defaultHtml)->toContain('data-blog-page-header')
        ->and($defaultHtml)->toContain('data-blog-topic-bar')
        ->and((string) get('/blog/categories/architecture')->assertOk()->getContent())->toContain('data-blog-topic-bar')
        ->and((string) get('/blog/tags/livewire')->assertOk()->getContent())->toContain('data-blog-topic-bar');

    // Host-embedded options: non-sticky nav, suppressed brand & header, hidden topic bar.
    config([
        'blog-livewire.sticky_nav' => false,
        'blog-livewire.show_brand' => false,
        'blog-livewire.show_page_header' => false,
        'blog-livewire.show_topic_bar' => false,
    ]);

    $embeddedHtml = (string) get('/blog')->assertOk()->getContent();
    expect($embeddedHtml)->toContain('data-blog-nav-sticky="false"')
        ->and($embeddedHtml)->not->toContain('studeo-blog-nav-sticky')
        ->and($embeddedHtml)->not->toContain('data-blog-nav-brand')
        ->and($embeddedHtml)->not->toContain('data-blog-page-header')
        ->and($embeddedHtml)->not->toContain('data-blog-topic-bar');

    // Fully suppressed nav bar when show_nav = false.
    config(['blog-livewire.show_nav' => false]);
    $noNavHtml = (string) get('/blog')->assertOk()->getContent();
    expect($noNavHtml)->not->toContain('data-blog-nav');
});

it('supports editorial magazine feed layout with featured lead story and 2-column grid', function (): void {
    bindStepFiveSixActors(null);

    $category = BlogCategory::factory()->create(['name' => 'Engineering', 'slug' => 'engineering']);
    $tag = BlogTag::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);

    foreach (['First Lead Story', 'Second Magazine Card', 'Third Magazine Card'] as $idx => $title) {
        $post = BlogPost::factory()->create([
            'category_id' => $category->id,
            'author_id' => 'user-ada',
            'title' => $title,
            'slug' => 'editorial-story-'.$idx,
            'published_at' => Carbon::now()->subMinutes(10 + $idx),
        ]);
        $post->tags()->sync([$tag->id]);
    }

    config(['blog-livewire.feed_layout' => 'editorial']);

    $indexHtml = (string) get('/blog')->assertOk()->getContent();
    expect($indexHtml)->toContain('data-blog-feed-layout="editorial"')
        ->and($indexHtml)->toContain('data-blog-featured-lead="true"')
        ->and($indexHtml)->toContain('data-blog-magazine-grid')
        ->and($indexHtml)->toContain('md:grid-cols-2');

    // Category, Tag, and Search also use the 2-column magazine grid in editorial mode.
    expect((string) get('/blog/categories/engineering')->assertOk()->getContent())->toContain('data-blog-magazine-grid')
        ->and((string) get('/blog/tags/laravel')->assertOk()->getContent())->toContain('data-blog-magazine-grid')
        ->and((string) get('/blog/search?q=Magazine')->assertOk()->getContent())->toContain('data-blog-magazine-grid');

    // Invalid feed_layout falls back safely to list.
    config(['blog-livewire.feed_layout' => 'unknown-layout']);
    $fallbackHtml = (string) get('/blog')->assertOk()->getContent();
    expect($fallbackHtml)->toContain('data-blog-feed-layout="list"')
        ->and($fallbackHtml)->not->toContain('data-blog-featured-lead="true"');
});

it('renders optional host hero and sidebar view hooks when configured and fails safe when absent', function (): void {
    bindStepFiveSixActors(null);
    View::addNamespace('test-fixtures', __DIR__.'/../Fixtures/views');

    $category = BlogCategory::factory()->create(['name' => 'Engineering', 'slug' => 'engineering']);
    $post = BlogPost::factory()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
        'title' => 'Host Hook Story',
        'slug' => 'host-hook-story',
        'published_at' => Carbon::now()->subHour(),
    ]);

    config([
        'blog-livewire.hero_view' => 'test-fixtures::host-hero',
        'blog-livewire.discovery_sidebar_view' => 'test-fixtures::host-discovery-sidebar',
        'blog-livewire.post_sidebar_view' => 'test-fixtures::host-post-sidebar',
    ]);

    $indexHtml = (string) get('/blog')->assertOk()->getContent();
    expect($indexHtml)->toContain('data-blog-host-hero')
        ->and($indexHtml)->toContain('data-test-host-hero="true"')
        ->and($indexHtml)->toContain('data-blog-host-sidebar="discovery"')
        ->and($indexHtml)->toContain('data-test-host-discovery-cta="true"');

    $showHtml = (string) get("/blog/posts/{$post->slug}")->assertOk()->getContent();
    expect($showHtml)->toContain('data-blog-host-hero')
        ->and($showHtml)->toContain('data-blog-host-sidebar="post"')
        ->and($showHtml)->toContain('data-test-host-post-cta="true"')
        ->and($showHtml)->toContain('host-hook-story');

    // Missing view names fail safe without throwing.
    config([
        'blog-livewire.hero_view' => 'nonexistent::missing-hero',
        'blog-livewire.discovery_sidebar_view' => 'nonexistent::missing-discovery',
        'blog-livewire.post_sidebar_view' => 'nonexistent::missing-post',
    ]);

    $safeIndexHtml = (string) get('/blog')->assertOk()->getContent();
    expect($safeIndexHtml)->not->toContain('data-blog-host-hero')
        ->and($safeIndexHtml)->not->toContain('data-blog-host-sidebar');

    $safeHtml = (string) get("/blog/posts/{$post->slug}")->assertOk()->getContent();
    expect($safeHtml)->not->toContain('data-blog-host-hero')
        ->and($safeHtml)->not->toContain('data-blog-host-sidebar');
});
