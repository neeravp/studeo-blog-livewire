<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Studeo\Blog\Contracts\BlogActorResolver;
use Studeo\Blog\Screens;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces canonical guest-read and authenticated access rules for Blog Livewire screens.
 */
final class EnsureBlogScreenAccess
{
    public function __construct(private readonly BlogActorResolver $actors) {}

    public static function for(string $screenKey): string
    {
        return self::class.':'.$screenKey;
    }

    public function handle(Request $request, Closure $next, string $screenKey): Response
    {
        if ($this->allowsRequest($screenKey)) {
            return $next($request);
        }

        return $this->denyAccess();
    }

    private function allowsRequest(string $screenKey): bool
    {
        return $this->actors->resolveActorId() !== null || Screens::allowsGuest($screenKey);
    }

    private function denyAccess(): Response
    {
        $routeName = config('blog-livewire.login_route', 'login');

        if ($this->hasLoginRoute($routeName)) {
            /** @var string $routeName */
            return redirect()->guest(route($routeName));
        }

        abort(401);
    }

    private function hasLoginRoute(mixed $routeName): bool
    {
        return is_string($routeName) && $routeName !== '' && Route::has($routeName);
    }
}
