<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Studeo\Blog\Blog;
use Studeo\Blog\Contracts\BlogActorResolver;
use Studeo\Blog\Screens;
use Studeo\BlogLivewire\BlogLivewireServiceProvider;
use Studeo\BlogLivewire\Http\Middleware\EnsureBlogScreenAccess;
use Studeo\BlogLivewire\Http\Middleware\RedirectRetiredBlogSlug;
use Studeo\BlogLivewire\Livewire\BookmarksScreen;
use Studeo\BlogLivewire\Livewire\CategoriesManageScreen;
use Studeo\BlogLivewire\Livewire\CategoryScreen;
use Studeo\BlogLivewire\Livewire\DraftsScreen;
use Studeo\BlogLivewire\Livewire\IndexScreen;
use Studeo\BlogLivewire\Livewire\LeaderboardScreen;
use Studeo\BlogLivewire\Livewire\ModerationScreen;
use Studeo\BlogLivewire\Livewire\PostCreateScreen;
use Studeo\BlogLivewire\Livewire\PostEditScreen;
use Studeo\BlogLivewire\Livewire\PostShowScreen;
use Studeo\BlogLivewire\Livewire\Screen;
use Studeo\BlogLivewire\Livewire\SearchScreen;
use Studeo\BlogLivewire\Livewire\TagScreen;
use Studeo\BlogLivewire\Livewire\TagsManageScreen;
use Studeo\BlogLivewire\ScreenComponents;
use Studeo\BlogLivewire\ScreenMap;
use Studeo\BlogLivewire\ScreenRoutes;
use Studeo\Seo\Data\SeoMetaData;
use Studeo\Seo\Enums\RobotsDirective;

use function Pest\Laravel\get;

final class RouteTestGuestScreen extends Screen
{
    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'test-fixtures::stub-screen';

        return $viewName;
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return ['label' => 'guest-ok'];
    }

    protected function screenSeo(): SeoMetaData
    {
        return new SeoMetaData(title: 'Guest Screen Title', robots: RobotsDirective::NoIndexNoFollow, isPublic: false);
    }
}

final class RouteTestAuthScreen extends Screen
{
    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'test-fixtures::stub-screen';

        return $viewName;
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return ['label' => 'auth-ok'];
    }
}

it('publishes configuration defaults under blog-livewire-config and leaves core API route opt-out untouched', function (): void {
    expect(config('blog-livewire'))->toBe([
        'layout' => 'blog-livewire::layouts.app',
        'middleware' => ['web'],
        'login_route' => 'login',
        'sticky_nav' => true,
        'show_nav' => true,
        'show_brand' => true,
        'show_page_header' => true,
        'show_topic_bar' => true,
        'feed_layout' => 'list',
        'hero_view' => null,
        'discovery_sidebar_view' => null,
        'post_sidebar_view' => null,
    ])
        ->and(Blog::routesAreIgnored())->toBeFalse()
        ->and(ScreenComponents::all())->toBe([
            'index' => IndexScreen::class,
            'category' => CategoryScreen::class,
            'tag' => TagScreen::class,
            'search' => SearchScreen::class,
            'post.show' => PostShowScreen::class,
            'post.create' => PostCreateScreen::class,
            'post.edit' => PostEditScreen::class,
            'drafts' => DraftsScreen::class,
            'bookmarks' => BookmarksScreen::class,
            'leaderboard' => LeaderboardScreen::class,
            'moderation' => ModerationScreen::class,
            'categories.manage' => CategoriesManageScreen::class,
            'tags.manage' => TagsManageScreen::class,
        ]);

    $paths = ServiceProvider::pathsToPublish(BlogLivewireServiceProvider::class, 'blog-livewire-config');

    expect(array_values($paths))->toBe([config_path('blog-livewire.php')])
        ->and(array_keys($paths)[0])->toEndWith('config/blog-livewire.php');
});

it('registers all 13 canonical screen routes on boot with auth gating and post-auth slug redirects', function (): void {
    $routes = Route::getRoutes();
    $routes->refreshNameLookups();

    foreach (array_keys(Screens::all()) as $provided) {
        expect($routes->getByName(Screens::name($provided)))->not->toBeNull();
    }

    $showRoute = $routes->getByName(Screens::name('post.show'));
    expect($showRoute?->wheres['post'] ?? null)->toBe('(?!create$)[^/]+');

    foreach (['category', 'tag', 'post.show'] as $redirectScreen) {
        $route = $routes->getByName(Screens::name($redirectScreen));
        $middleware = $route?->gatherMiddleware() ?? [];
        $authIndex = array_search(EnsureBlogScreenAccess::for($redirectScreen), $middleware, true);
        $redirectIndex = array_search(RedirectRetiredBlogSlug::for($redirectScreen), $middleware, true);

        expect($authIndex)->toBeInt()
            ->and($redirectIndex)->toBeInt()
            ->and($authIndex)->toBeLessThan((int) $redirectIndex);
    }
});

it('registers screen routes static-before-parameterized, constrains post.show, and enforces guest read and auth access', function (): void {
    app('view')->addNamespace('test-fixtures', __DIR__.'/../Fixtures/views');

    // Deliberately pass post.show before post.create to prove static-first ordering and post constraint.
    ScreenRoutes::register(new ScreenMap([
        'index' => RouteTestGuestScreen::class,
        'post.show' => RouteTestGuestScreen::class,
        'post.create' => RouteTestAuthScreen::class,
    ]));

    Route::getRoutes()->refreshNameLookups();

    $indexRoute = Route::getRoutes()->getByName(Screens::name('index'));
    $showRoute = Route::getRoutes()->getByName(Screens::name('post.show'));
    $createRoute = Route::getRoutes()->getByName(Screens::name('post.create'));

    expect($indexRoute)->not->toBeNull()
        ->and($showRoute)->not->toBeNull()
        ->and($createRoute)->not->toBeNull();

    // Guest reading allowed for read screens by default.
    get('/blog')->assertOk()->assertSee('guest-ok');
    get('/blog/posts/hello-world')->assertOk()->assertSee('guest-ok');

    // Guest reading disabled + no login route -> 401.
    config(['blog.guest_access.allow_reading' => false]);
    get('/blog')->assertStatus(401);
    get('/blog/posts/hello-world')->assertStatus(401);

    // Auth screen without login route -> 401 (not captured by post.show).
    get('/blog/posts/create')->assertStatus(401);

    // Auth screen and denied guest screen with login route registered -> redirects to login.
    Route::get('/login', static fn (): string => 'login-page')->name('login');
    Route::getRoutes()->refreshNameLookups();
    get('/blog/posts/create')->assertRedirect(route('login'));
    get('/blog')->assertRedirect(route('login'));

    // Authenticated actor via BlogActorResolver -> 200 on read and auth screens.
    app()->bind(BlogActorResolver::class, static fn (): BlogActorResolver => new class('user-42') implements BlogActorResolver
    {
        public function __construct(private readonly ?string $actorId) {}

        public function resolveActorId(): ?string
        {
            return $this->actorId;
        }
    });

    get('/blog')->assertOk()->assertSee('guest-ok');
    get('/blog/posts/hello-world')->assertOk()->assertSee('guest-ok');
    get('/blog/posts/create')->assertOk()->assertSee('auth-ok');
});
