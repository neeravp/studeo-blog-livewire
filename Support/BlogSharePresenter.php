<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\Seo\Data\SeoMetaData;
use Studeo\Seo\Data\ShareCardData;

/**
 * Resolves and projects fail-closed social share card payloads for blog posts and flat comments.
 */
final class BlogSharePresenter
{
    public const array TARGET_TYPES = ['post', 'comment'];

    public function __construct(
        private readonly BlogSeoService $seo,
    ) {}

    public static function normalizeTargetType(?string $targetType): string
    {
        $candidate = is_string($targetType) ? strtolower(trim($targetType)) : 'post';

        return in_array($candidate, self::TARGET_TYPES, true) ? $candidate : 'post';
    }

    /**
     * @return array<string, mixed>
     */
    public function forPost(BlogPost $post, ?SeoMetaData $seoMeta = null): array
    {
        return $this->forTarget($post, 'post', null, $seoMeta);
    }

    /**
     * @return array<string, mixed>
     */
    public function forTarget(
        BlogPost $post,
        string $targetType,
        ?int $targetId = null,
        ?SeoMetaData $seoMeta = null,
    ): array {
        $normalized = self::normalizeTargetType($targetType);
        $resolvedId = $normalized === 'post' ? null : $this->positiveId($targetId);
        $card = $this->resolveCard($post, $normalized, $resolvedId, $seoMeta);

        return $this->presentShareCard($card, $normalized, $resolvedId);
    }

    /**
     * @return array<string, mixed>
     */
    public function presentShareCard(ShareCardData $card, string $targetType, ?int $targetId = null): array
    {
        if (! $card->isPublic) {
            return $this->privateShareCard($card, $targetType, $targetId);
        }

        return [
            'isPublic' => true,
            'targetType' => $targetType,
            'targetId' => $targetId,
            'canonicalUrl' => $card->canonicalUrl,
            'shareUrl' => $card->shareUrl,
            'title' => $card->title,
            'excerpt' => $card->excerpt,
            'eyebrow' => $card->eyebrow,
            'authorName' => $card->author?->name,
            'authorHandle' => $card->author?->handle,
            'tags' => array_values($card->tags),
            'stats' => $card->stats,
            'imageUrl' => $card->imageUrl,
            'imageAlt' => $card->imageAlt,
        ];
    }

    private function resolveCard(BlogPost $post, string $targetType, ?int $targetId, ?SeoMetaData $seoMeta): ShareCardData
    {
        if ($targetType === 'post') {
            return $this->cachedPostCard($seoMeta) ?? $this->seo->forPostShareCard($post, generateImage: false);
        }

        return $this->seo->forPostShareCard($post, commentId: $targetId, generateImage: false);
    }

    private function cachedPostCard(?SeoMetaData $seoMeta): ?ShareCardData
    {
        return $seoMeta instanceof SeoMetaData ? $seoMeta->shareCard : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function privateShareCard(ShareCardData $card, string $targetType, ?int $targetId): array
    {
        return [
            'isPublic' => false,
            'targetType' => $targetType,
            'targetId' => $targetId,
            'canonicalUrl' => $card->canonicalUrl,
            'shareUrl' => $card->shareUrl,
            'title' => null,
            'excerpt' => null,
            'eyebrow' => null,
            'authorName' => null,
            'authorHandle' => null,
            'tags' => [],
            'stats' => [],
            'imageUrl' => null,
            'imageAlt' => null,
        ];
    }

    private function positiveId(?int $id): ?int
    {
        return $id !== null && $id > 0 ? $id : null;
    }
}
