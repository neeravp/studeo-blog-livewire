<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Route;
use Studeo\Blog\Screens;
use Studeo\BlogLivewire\Http\Middleware\EnsureBlogScreenAccess;
use Studeo\BlogLivewire\Http\Middleware\RedirectRetiredBlogSlug;
use Studeo\BlogLivewire\Livewire\Screen;

/**
 * Registers package web routes for each provided Blog screen using canonical Screens metadata.
 */
final class ScreenRoutes
{
    public static function register(ScreenMap $map): void
    {
        if (self::shouldSkipRegistration($map)) {
            return;
        }

        Route::middleware(self::configuredMiddleware())->group(function () use ($map): void {
            foreach (self::orderedComponents($map->components()) as $key => $component) {
                self::registerScreen($key, $component);
            }
        });
    }

    private static function shouldSkipRegistration(ScreenMap $map): bool
    {
        return $map->components() === []
            || Facade::getFacadeApplication() === null
            || ! Router::hasMacro('livewire');
    }

    /**
     * @param  array<string, class-string<Screen>>  $components
     * @return array<string, class-string<Screen>>
     */
    private static function orderedComponents(array $components): array
    {
        $static = array_filter(
            $components,
            static fn (string $component, string $key): bool => ! str_contains(Screens::path($key), '{'),
            ARRAY_FILTER_USE_BOTH,
        );
        $parameterized = array_filter(
            $components,
            static fn (string $component, string $key): bool => str_contains(Screens::path($key), '{'),
            ARRAY_FILTER_USE_BOTH,
        );

        return [...$static, ...$parameterized];
    }

    private static function registerScreen(string $key, string $component): void
    {
        $middleware = [EnsureBlogScreenAccess::for($key)];

        if (RedirectRetiredBlogSlug::supports($key)) {
            $middleware[] = RedirectRetiredBlogSlug::for($key);
        }

        $route = Route::livewire(Screens::path($key), $component)
            ->name(Screens::name($key))
            ->middleware($middleware);

        if ($key === 'post.show') {
            $route->where('post', '(?!create$)[^/]+');
        }
    }

    /**
     * @return list<string>
     */
    private static function configuredMiddleware(): array
    {
        $configured = config('blog-livewire.middleware', ['web']);

        if (! is_array($configured)) {
            return ['web'];
        }

        $items = array_values(array_filter(
            $configured,
            static fn (mixed $item): bool => is_string($item) && $item !== '',
        ));

        return $items !== [] ? $items : ['web'];
    }
}
