<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use DateTimeInterface;
use Illuminate\Support\Facades\Vite;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\Seo\Data\OpenGraphData;
use Studeo\Seo\Data\SeoMetaData;
use Studeo\Seo\Data\TwitterCardData;
use Studeo\Seo\Enums\RobotsDirective;

/**
 * Normalizes nullable SeoMetaData and title fallbacks for safe Blade <head> rendering.
 */
final readonly class SeoHeadViewData
{
    public function __construct(
        public string $documentTitle,
        public ?string $description,
        public string $robots,
        public ?string $canonicalUrl,
        public ?OpenGraphData $openGraph,
        public ?TwitterCardData $twitter,
        public ?string $publishedTime,
        public ?string $modifiedTime,
        public ?string $jsonLd,
        public ?string $cspNonce,
    ) {}

    public static function from(?SeoMetaData $seo, ?string $fallbackTitle, BlogSeoService $seoService): self
    {
        $appName = self::appName();
        $nonce = Vite::cspNonce();

        if (! $seo instanceof SeoMetaData) {
            return self::privateHead($fallbackTitle, $appName, RobotsDirective::NoIndexNoFollow->value, $nonce);
        }

        if (! $seo->isPublic) {
            return self::privateHead($fallbackTitle, $appName, $seo->robots->value, $nonce);
        }

        return self::publicHead($seo, $fallbackTitle, $appName, $nonce, $seoService);
    }

    private static function privateHead(?string $fallbackTitle, string $appName, string $robots, ?string $nonce): self
    {
        return new self(
            documentTitle: self::formatTitle($fallbackTitle, $appName),
            description: null,
            robots: $robots,
            canonicalUrl: null,
            openGraph: null,
            twitter: null,
            publishedTime: null,
            modifiedTime: null,
            jsonLd: null,
            cspNonce: $nonce,
        );
    }

    private static function publicHead(
        SeoMetaData $seo,
        ?string $fallbackTitle,
        string $appName,
        ?string $nonce,
        BlogSeoService $seoService,
    ): self {
        return new self(
            documentTitle: self::formatTitle($seo->title ?? $fallbackTitle, $appName),
            description: $seo->description,
            robots: $seo->robots->value,
            canonicalUrl: $seo->canonicalUrl,
            openGraph: $seo->openGraph,
            twitter: $seo->twitter,
            publishedTime: self::formatTimestamp($seo->openGraph?->publishedTime),
            modifiedTime: self::formatTimestamp($seo->openGraph?->modifiedTime),
            jsonLd: $seoService->serializeJsonLd($seo),
            cspNonce: $nonce,
        );
    }

    private static function formatTimestamp(DateTimeInterface|string|null $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format(DateTimeInterface::ATOM);
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function formatTitle(?string $pageTitle, string $appName): string
    {
        if (self::isNonEmptyString($pageTitle)) {
            return "{$pageTitle} · {$appName}";
        }

        return $appName;
    }

    private static function appName(): string
    {
        $configured = config('app.name', 'Laravel');

        return is_string($configured) && $configured !== '' ? $configured : 'Laravel';
    }

    private static function isNonEmptyString(?string $value): bool
    {
        return is_string($value) && $value !== '';
    }
}
