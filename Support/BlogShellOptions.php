<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Contracts\Config\Repository;

/**
 * Resolves normalized host-embedding shell, layout, and optional view-hook configuration.
 */
final class BlogShellOptions
{
    public function __construct(
        private readonly Repository $config,
    ) {}

    /**
     * @return array{
     *     stickyNav: bool,
     *     showNav: bool,
     *     showBrand: bool,
     *     showPageHeader: bool,
     *     showTopicBar: bool,
     *     feedLayout: string,
     *     heroView: ?string,
     *     discoverySidebarView: ?string,
     *     postSidebarView: ?string,
     * }
     */
    public function resolve(): array
    {
        return [
            'stickyNav' => $this->boolOption('sticky_nav', true),
            'showNav' => $this->boolOption('show_nav', true),
            'showBrand' => $this->boolOption('show_brand', true),
            'showPageHeader' => $this->boolOption('show_page_header', true),
            'showTopicBar' => $this->boolOption('show_topic_bar', true),
            'feedLayout' => $this->normalizeFeedLayout($this->config->get('blog-livewire.feed_layout', 'list')),
            'heroView' => $this->nullableViewName('hero_view'),
            'discoverySidebarView' => $this->nullableViewName('discovery_sidebar_view'),
            'postSidebarView' => $this->nullableViewName('post_sidebar_view'),
        ];
    }

    private function boolOption(string $key, bool $default): bool
    {
        $value = $this->config->get("blog-livewire.{$key}", $default);

        return is_bool($value) ? $value : $default;
    }

    private function normalizeFeedLayout(mixed $value): string
    {
        return $value === 'editorial' ? 'editorial' : 'list';
    }

    private function nullableViewName(string $key): ?string
    {
        $value = $this->config->get("blog-livewire.{$key}");

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
