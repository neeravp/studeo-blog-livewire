<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Studeo\Blog\Contracts\BlogAuthorContract;
use Studeo\Blog\Contracts\BlogAuthorizationContext;
use Studeo\Blog\Contracts\BlogAuthorizer;
use Studeo\Blog\Data\BlogAuthorData;
use Studeo\Blog\Data\BlogPostDetailData;
use Studeo\Blog\Enums\BlogAbility;
use Studeo\Blog\Models\BlogCategory;
use Studeo\Blog\Models\BlogComment;
use Studeo\Blog\Models\BlogImage;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Models\BlogTag;
use Studeo\Blog\Queries\GetBlogPostBySlugQuery;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\Livewire\PostShowScreen;
use Studeo\BlogLivewire\ScreenMap;
use Studeo\BlogLivewire\Support\BlogDisplayFormatter;
use Studeo\BlogLivewire\Support\BlogPostAbilities;
use Studeo\BlogLivewire\Support\BlogPostPresenter;
use Studeo\BlogLivewire\Support\BlogPostViewRecorder;
use Studeo\BlogLivewire\Support\BlogSharePresenter;
use Studeo\BlogLivewire\Tests\TestCase;

uses(TestCase::class);

it('records post views once per session on initial non-Livewire non-bot GET requests', function (): void {
    $category = BlogCategory::factory()->create();
    $post = BlogPost::factory()->create([
        'category_id' => $category->id,
        'views_count' => 10,
    ]);

    $session = new Store('test', new ArraySessionHandler(10));
    $session->start();

    $makeRequest = static function (string $method = 'GET', array $headers = [], ?string $ua = 'Mozilla/5.0 Chrome/125.0') use ($session, $post): Request {
        $server = ['HTTP_USER_AGENT' => $ua];

        foreach ($headers as $name => $value) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
        }

        $request = Request::create('/blog/posts/'.$post->slug, $method, server: $server);
        $request->setLaravelSession($session);

        return $request;
    };

    $recorder = app(BlogPostViewRecorder::class);

    // Livewire XHR, POST, sessionless, and bot requests are ignored.
    $sessionless = Request::create('/blog/posts/'.$post->slug, 'GET');
    expect($recorder->recordOnce($sessionless, $post))->toBeFalse()
        ->and($recorder->recordOnce($makeRequest('POST'), $post))->toBeFalse()
        ->and($recorder->recordOnce($makeRequest('GET', ['X-Livewire' => 'true']), $post))->toBeFalse()
        ->and($recorder->recordOnce($makeRequest('GET', [], 'Googlebot/2.1 (+http://www.google.com/bot.html)'), $post))->toBeFalse()
        ->and($recorder->recordOnce($makeRequest('GET', [], 'curl/8.7.1'), $post))->toBeFalse()
        ->and($recorder->recordOnce($makeRequest('GET', [], 'Twitterbot/1.0'), $post))->toBeFalse()
        ->and($post->fresh()?->views_count)->toBe(10);

    // Initial browser GET (including HeadlessChrome) records once and deduplicates repeat GETs in the same session.
    expect($recorder->recordOnce($makeRequest('GET', [], 'Mozilla/5.0 HeadlessChrome/125.0'), $post))->toBeTrue()
        ->and($post->fresh()?->views_count)->toBe(11)
        ->and($recorder->recordOnce($makeRequest('GET'), $post))->toBeFalse()
        ->and($post->fresh()?->views_count)->toBe(11);

    // Fresh session increments once again.
    $session->flush();
    expect($recorder->recordOnce($makeRequest('GET'), $post))->toBeTrue()
        ->and($post->fresh()?->views_count)->toBe(12);
});

it('evaluates post and comment abilities with scalar IDs and locked-post guards', function (): void {
    $authorizer = new class implements BlogAuthorizer
    {
        /** @var list<array{actor: string, ability: BlogAbility, subject: mixed}> */
        public array $recorded = [];

        public function allows(BlogAuthorizationContext $context): bool
        {
            $this->recorded[] = [
                'actor' => $context->actorId,
                'ability' => $context->ability,
                'subject' => $context->subject,
            ];

            return $context->ability !== BlogAbility::PostDelete;
        }
    };

    app()->bind(BlogAuthorizer::class, static fn (): BlogAuthorizer => $authorizer);

    $category = BlogCategory::factory()->create();
    $openPost = BlogPost::factory()->create(['category_id' => $category->id, 'is_locked' => false]);
    $lockedPost = BlogPost::factory()->locked()->create(['category_id' => $category->id]);

    $abilities = app(BlogPostAbilities::class);

    // Guests get all false without invoking BlogAuthorizer.
    $guestPost = $abilities->forPost(null, $openPost);
    $guestComment = $abilities->forComment(null, 55, false);

    expect($guestPost)->toBe([
        'canUpdate' => false,
        'canDelete' => false,
        'canPublish' => false,
        'canPin' => false,
        'canLock' => false,
        'canEnable' => false,
        'canReact' => false,
        'canVote' => false,
        'canBookmark' => false,
        'canFlag' => false,
        'canComment' => false,
    ])
        ->and($guestComment)->toBe([
            'canUpdate' => false,
            'canDelete' => false,
            'canReact' => false,
            'canVote' => false,
            'canBookmark' => false,
            'canFlag' => false,
        ])
        ->and($authorizer->recorded)->toBe([]);

    // Open post grants CommentCreate and evaluates scalar post ID subject.
    $openAbilities = $abilities->forPost('user-ada', $openPost);
    $openCommentAbilities = $abilities->forComment('user-ada', 55, false);

    expect($openAbilities['canUpdate'])->toBeTrue()
        ->and($openAbilities['canDelete'])->toBeFalse()
        ->and($openAbilities['canComment'])->toBeTrue()
        ->and($openCommentAbilities)->toBe([
            'canUpdate' => true,
            'canDelete' => true,
            'canReact' => true,
            'canVote' => true,
            'canBookmark' => true,
            'canFlag' => true,
        ])
        ->and($authorizer->recorded[0]['subject'])->toBe($openPost->id);

    // Locked post denies canComment and comment canUpdate while keeping delete/react/flag evaluated.
    $lockedAbilities = $abilities->forPost('user-ada', $lockedPost);
    $lockedCommentAbilities = $abilities->forComment('user-ada', 55, true);

    expect($lockedAbilities['canComment'])->toBeFalse()
        ->and($lockedAbilities['canLock'])->toBeTrue()
        ->and($lockedCommentAbilities['canUpdate'])->toBeFalse()
        ->and($lockedCommentAbilities['canDelete'])->toBeTrue()
        ->and($lockedCommentAbilities['canReact'])->toBeTrue()
        ->and($lockedCommentAbilities['canFlag'])->toBeTrue();
});

it('projects flat post details, featured images, deep links, editUrl gating, and fail-closed share cards', function (): void {
    Storage::fake('public');

    app()->bind(BlogAuthorContract::class, static fn () => new class implements BlogAuthorContract
    {
        public function resolveAuthor(string $authorId): ?BlogAuthorData
        {
            return $authorId === 'user-ada' ? new BlogAuthorData('user-ada', 'Ada Lovelace', 'adalovelace', null) : null;
        }

        public function resolveAuthors(array $authorIds): array
        {
            return ['user-ada' => new BlogAuthorData('user-ada', 'Ada Lovelace', 'adalovelace', null)];
        }
    });

    $category = BlogCategory::factory()->create(['name' => 'Architecture', 'slug' => 'architecture']);
    $tag = BlogTag::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
    $ulid = strtolower((string) Str::ulid());
    $image = BlogImage::factory()->create([
        'user_id' => 'user-ada',
        'directory' => "images/{$ulid}-160-320",
        'width' => 320,
        'height' => 240,
    ]);

    $post = BlogPost::factory()->pinned()->create([
        'category_id' => $category->id,
        'author_id' => 'user-ada',
        'title' => 'Flat Comment Post',
        'slug' => 'flat-comment-post',
        'excerpt' => '  Explicit teaser summary.  ',
        'body' => 'Body with ++underline++ and '.implode(' ', array_fill(0, 220, 'words')),
        'featured_image_id' => $image->id,
        'published_at' => Carbon::now()->subHour(),
    ]);
    $post->tags()->sync([$tag->id]);
    $post->load(['category', 'tags', 'featuredImage']);

    $comment = BlogComment::factory()->create([
        'post_id' => $post->id,
        'author_id' => 'user-ada',
        'body' => 'First ++flat++ comment',
    ]);

    $detail = app(GetBlogPostBySlugQuery::class)('flat-comment-post', null, 'oldest');
    expect($detail)->not->toBeNull();
    assert($detail instanceof BlogPostDetailData);

    // Runtime ScreenMap now provides post.edit so actor holding PostUpdate gets editUrl; a custom ScreenMap without post.edit keeps editUrl null.
    $presenter = app(BlogPostPresenter::class);
    $presented = $presenter->presentPost($detail, $post, 'votes', 'user-ada', true, $comment->id);

    expect($presented['commentSort'])->toBe('votes')
        ->and($presented['highlightedCommentId'])->toBe($comment->id)
        ->and($presented['post']['excerpt'])->toBe('Explicit teaser summary.')
        ->and($presented['post']['featuredImageUrl'])->toContain($image->directory)
        ->and($presented['post']['featuredImageSrcset'])->toContain('160w')
        ->and($presented['post']['readingTimeMinutes'])->toBe(2)
        ->and($presented['post']['editUrl'])->toBe('/blog/posts/flat-comment-post/edit')
        ->and($presented['post'])->not->toHaveKey('answers')
        ->and($presented['post']['author'])->toBe([
            'name' => 'Ada Lovelace',
            'username' => 'adalovelace',
            'avatarUrl' => null,
        ])
        ->and($presented['comments'])->toHaveCount(1)
        ->and($presented['comments'][0]['domId'])->toBe("comment-{$comment->id}")
        ->and($presented['comments'][0]['highlighted'])->toBeTrue()
        ->and($presented['comments'][0]['shareUrl'])->toEndWith("#comment-{$comment->id}");

    // Custom ScreenMap without post.edit keeps editUrl null even when actor holds PostUpdate.
    $withoutEditPresenter = new BlogPostPresenter(
        app(BlogDisplayFormatter::class),
        app(BlogSeoService::class),
        app(BlogPostAbilities::class),
        new ScreenMap(['post.show' => PostShowScreen::class]),
    );
    $withoutEdit = $withoutEditPresenter->presentPost($detail, $post, 'oldest', 'user-ada');
    expect($withoutEdit['post']['editUrl'])->toBeNull();

    // Share presenter normalizes post/comment only and fails closed when guest reading is off.
    $sharePresenter = app(BlogSharePresenter::class);
    expect(BlogSharePresenter::normalizeTargetType('answer'))->toBe('post')
        ->and(BlogSharePresenter::normalizeTargetType('comment'))->toBe('comment')
        ->and(BlogSharePresenter::normalizeTargetType(null))->toBe('post');

    $publicCommentCard = $sharePresenter->forTarget($post, 'comment', $comment->id);
    expect($publicCommentCard['isPublic'])->toBeTrue()
        ->and($publicCommentCard['targetType'])->toBe('comment')
        ->and($publicCommentCard['targetId'])->toBe($comment->id)
        ->and($publicCommentCard['shareUrl'])->toEndWith("#comment-{$comment->id}")
        ->and($publicCommentCard['title'])->toBe('Flat Comment Post');

    config(['blog.guest_access.allow_reading' => false]);
    $privateCard = $sharePresenter->forTarget($post, 'post');
    expect($privateCard['isPublic'])->toBeFalse()
        ->and($privateCard['title'])->toBeNull()
        ->and($privateCard['excerpt'])->toBeNull()
        ->and($privateCard['authorName'])->toBeNull()
        ->and($privateCard['tags'])->toBe([])
        ->and($privateCard['imageUrl'])->toBeNull();
});
