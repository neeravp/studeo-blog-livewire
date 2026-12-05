<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Studeo\Blog\Data\BlogAuthorData;

/**
 * Formats non-PII author displays, plain-text excerpts, and timestamps for Blog presenters.
 */
final class BlogDisplayFormatter
{
    /**
     * @return array{name: string, username: ?string, avatarUrl: ?string}
     */
    public function presentAuthor(?BlogAuthorData $author): array
    {
        if (! $author instanceof BlogAuthorData) {
            return [
                'name' => (string) __('blog-livewire::blog.author.fallback'),
                'username' => null,
                'avatarUrl' => null,
            ];
        }

        return [
            'name' => $author->name,
            'username' => $author->username,
            'avatarUrl' => $author->avatar_url,
        ];
    }

    public function presentExcerpt(?string $explicitExcerpt, string $bodyHtml, string $body, int $limit = 180): string
    {
        if ($this->hasExplicitExcerpt($explicitExcerpt)) {
            /** @var string $explicitExcerpt */
            return Str::limit($this->collapseWhitespace($explicitExcerpt), 240);
        }

        $source = $bodyHtml !== '' ? $bodyHtml : $body;
        $plain = html_entity_decode(strip_tags($source), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::limit($this->collapseWhitespace($plain), $limit);
    }

    public function humanDate(CarbonInterface|string|null $value): string
    {
        $carbon = $this->parseDate($value);

        return $carbon instanceof CarbonInterface ? $carbon->diffForHumans() : '';
    }

    public function isoDate(CarbonInterface|string|null $value): string
    {
        $carbon = $this->parseDate($value);

        return $carbon instanceof CarbonInterface ? $carbon->toIso8601String() : '';
    }

    private function hasExplicitExcerpt(?string $explicitExcerpt): bool
    {
        return $explicitExcerpt !== null && trim($explicitExcerpt) !== '';
    }

    private function collapseWhitespace(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private function parseDate(CarbonInterface|string|null $value): ?CarbonInterface
    {
        if ($value instanceof CarbonInterface) {
            return $value;
        }

        if ($this->hasDateString($value)) {
            /** @var string $value */
            return Carbon::parse($value);
        }

        return null;
    }

    private function hasDateString(mixed $value): bool
    {
        return is_string($value) && $value !== '';
    }
}
