<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\Facades\Vite;
use Studeo\Seo\Data\OpenGraphData;
use Studeo\Seo\Data\SeoMetaData;
use Studeo\Seo\Data\TwitterCardData;
use Studeo\Seo\Enums\RobotsDirective;

it('renders public seo metadata, canonical link, social tags, and XSS-safe json-ld with optional csp nonce', function (): void {
    Vite::useCspNonce('nonce-xyz');

    $seo = new SeoMetaData(
        title: 'Shipping Modular Laravel Packages',
        description: 'Step by step guide',
        canonicalUrl: 'https://example.test/blog/posts/shipping-modular-packages',
        robots: RobotsDirective::IndexFollow,
        openGraph: new OpenGraphData(
            title: 'Shipping Modular Laravel Packages',
            description: 'Step by step guide',
            url: 'https://example.test/blog/posts/shipping-modular-packages',
            type: 'article',
            siteName: 'Studeo Blog',
            imageUrl: 'https://example.test/storage/images/cover.png',
            imageAlt: 'Cover illustration',
            imageWidth: 1200,
            imageHeight: 630,
            locale: 'en_US',
            publishedTime: new DateTimeImmutable('2026-11-22T10:00:00+00:00'),
            modifiedTime: new DateTimeImmutable('2026-11-23T00:00:00+00:00'),
            articleTags: ['Laravel', 'Architecture'],
        ),
        twitter: new TwitterCardData(
            card: 'summary_large_image',
            title: 'Shipping Modular Laravel Packages',
            description: 'Step by step guide',
            imageUrl: 'https://example.test/storage/images/cover.png',
            imageAlt: 'Cover illustration',
            site: '@studeo_dev',
            creator: '@neerav',
        ),
        jsonLd: [
            ['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => 'Shipping </script>?'],
        ],
        isPublic: true,
    );

    /** @var view-string $layoutView */
    $layoutView = 'blog-livewire::layouts.app';
    $html = app(ViewFactory::class)->make($layoutView, [
        'seo' => $seo,
        'title' => 'Fallback',
        'slot' => 'the blog body',
    ])->render();

    expect($html)->toContain('<title>Shipping Modular Laravel Packages · Laravel</title>')
        ->and($html)->toContain('<meta name="description" content="Step by step guide">')
        ->and($html)->toContain('<meta name="robots" content="index, follow">')
        ->and($html)->toContain('<link rel="canonical" href="https://example.test/blog/posts/shipping-modular-packages">')
        ->and($html)->toContain('<meta property="og:title" content="Shipping Modular Laravel Packages">')
        ->and($html)->toContain('<meta property="og:locale" content="en_US">')
        ->and($html)->toContain('<meta property="article:published_time" content="2026-11-22T10:00:00+00:00">')
        ->and($html)->toContain('<meta property="article:modified_time" content="2026-11-23T00:00:00+00:00">')
        ->and($html)->toContain('<meta property="article:tag" content="Laravel">')
        ->and($html)->toContain('<meta name="twitter:card" content="summary_large_image">')
        ->and($html)->toContain('<meta name="twitter:creator" content="@neerav">')
        ->and($html)->toContain('<script type="application/ld+json" nonce="nonce-xyz">')
        ->and($html)->not->toContain('</script>?')
        ->and($html)->toContain('var(--blog-accent, var(--studeo-color-accent))')
        ->and($html)->toContain('<div x-persist="toasts">')
        ->and($html)->toContain('data-studeo-toast-region')
        ->and($html)->toContain('<!-- Livewire Styles -->')
        ->and($html)->toContain('the blog body');
});

it('fails closed on non-public or null seo metadata by omitting canonical and json-ld and emitting noindex, nofollow', function (): void {
    $privateSeo = new SeoMetaData(
        title: 'Secret Draft',
        description: 'Hidden description',
        canonicalUrl: 'https://example.test/blog/posts/secret-draft',
        robots: RobotsDirective::NoIndexNoFollow,
        jsonLd: [
            ['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => 'Secret Draft'],
        ],
        isPublic: false,
    );

    $views = app(ViewFactory::class);
    /** @var view-string $seoHeadView */
    $seoHeadView = 'blog-livewire::components.seo-head';
    $privateHtml = $views->make($seoHeadView, ['seo' => $privateSeo])->render();

    expect($privateHtml)->toContain('<meta name="robots" content="noindex, nofollow">')
        ->and($privateHtml)->not->toContain('<link rel="canonical"')
        ->and($privateHtml)->not->toContain('application/ld+json')
        ->and($privateHtml)->not->toContain('Secret Draft');

    $nullHtml = $views->make($seoHeadView, ['seo' => null, 'title' => 'Blog Gallery'])->render();

    expect($nullHtml)->toContain('<title>Blog Gallery · Laravel</title>')
        ->and($nullHtml)->toContain('<meta name="robots" content="noindex, nofollow">')
        ->and($nullHtml)->not->toContain('application/ld+json');
});
