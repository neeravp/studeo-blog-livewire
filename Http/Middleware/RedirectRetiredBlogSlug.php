<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Studeo\Blog\Enums\BlogSlugEntityType;
use Studeo\Blog\Models\BlogCategory;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Models\BlogTag;
use Studeo\Blog\Queries\ResolveBlogSlugRedirectQuery;
use Studeo\Blog\Services\BlogSeoService;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves retired category, tag, and post slugs to permanent HTTP 301 canonical redirects when public.
 */
final class RedirectRetiredBlogSlug
{
    public function __construct(
        private readonly ResolveBlogSlugRedirectQuery $redirects,
        private readonly BlogSeoService $seo,
    ) {}

    public static function supports(string $screenKey): bool
    {
        return in_array($screenKey, ['category', 'tag', 'post.show'], true);
    }

    public static function for(string $screenKey): string
    {
        return self::class.':'.$screenKey;
    }

    public function handle(Request $request, Closure $next, string $screenKey): Response
    {
        $slug = $this->resolveSlug($request, $screenKey);

        if ($this->shouldPassThrough($screenKey, $slug)) {
            return $next($request);
        }

        /** @var string $slug */
        $redirect = ($this->redirects)($this->entityTypeFor($screenKey), $slug, onlyPublic: true);

        if ($redirect === null) {
            return $next($request);
        }

        return redirect()->to($this->seo->canonicalUrlForRedirect($redirect), 301);
    }

    private function resolveSlug(Request $request, string $screenKey): ?string
    {
        $param = $request->route($this->routeParameterFor($screenKey));

        return is_string($param) && $param !== '' ? $param : null;
    }

    private function routeParameterFor(string $screenKey): string
    {
        return $screenKey === 'post.show' ? 'post' : $screenKey;
    }

    private function shouldPassThrough(string $screenKey, ?string $slug): bool
    {
        return $slug === null || ! self::supports($screenKey) || $this->liveEntityExists($screenKey, $slug);
    }

    private function liveEntityExists(string $screenKey, string $slug): bool
    {
        return match ($screenKey) {
            'category' => BlogCategory::query()->enabled()->where('slug', $slug)->exists(),
            'post.show' => BlogPost::query()->publiclyVisible()->where('slug', $slug)->exists(),
            default => BlogTag::query()->where('slug', $slug)->exists(),
        };
    }

    private function entityTypeFor(string $screenKey): BlogSlugEntityType
    {
        return match ($screenKey) {
            'category' => BlogSlugEntityType::Category,
            'post.show' => BlogSlugEntityType::Post,
            default => BlogSlugEntityType::Tag,
        };
    }
}
