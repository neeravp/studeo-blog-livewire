<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Http\Request;
use Studeo\Blog\Actions\RecordBlogPostViewAction;
use Studeo\Blog\Models\BlogPost;

/**
 * Records post views at most once per session on initial non-Livewire non-bot GET requests.
 */
final class BlogPostViewRecorder
{
    public const string SESSION_KEY = 'blog.viewed_posts';

    private const string BOT_PATTERN = '/(?:bot|crawl|spider|slurp|facebookexternalhit|whatsapp|curl\/|wget\/|python-requests|go-http-client|scrapy|lighthouse)/i';

    public function __construct(
        private readonly RecordBlogPostViewAction $recordView,
    ) {}

    public function recordOnce(Request $request, BlogPost $post): bool
    {
        if ($this->shouldSkip($request)) {
            return false;
        }

        $viewed = $this->viewedPostIds($request);

        if (in_array($post->id, $viewed, true)) {
            return false;
        }

        ($this->recordView)($post);
        $viewed[] = $post->id;
        $request->session()->put(self::SESSION_KEY, $viewed);

        return true;
    }

    private function shouldSkip(Request $request): bool
    {
        return ! $request->isMethod('GET')
            || $request->hasHeader('X-Livewire')
            || ! $request->hasSession()
            || $this->isBotUserAgent($request->userAgent());
    }

    private function isBotUserAgent(?string $userAgent): bool
    {
        return is_string($userAgent) && $userAgent !== '' && preg_match(self::BOT_PATTERN, $userAgent) === 1;
    }

    /**
     * @return list<int>
     */
    private function viewedPostIds(Request $request): array
    {
        $raw = $request->session()->get(self::SESSION_KEY, []);

        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_map('intval', array_filter($raw, is_numeric(...))));
    }
}
