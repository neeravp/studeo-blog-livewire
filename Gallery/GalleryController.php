<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Gallery;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Studeo\Blog\Screens;
use Studeo\BlogLivewire\ScreenMap;
use Studeo\Seo\Data\SeoMetaData;
use Studeo\Seo\Enums\RobotsDirective;

/**
 * Renders the local/testing contract gallery listing every canonical Blog screen and its status.
 */
final class GalleryController
{
    public function __invoke(ScreenMap $map, ViewFactory $views): View
    {
        $rows = [];

        foreach (Screens::all() as $key => $screen) {
            $provided = $map->provides($key);
            $rows[] = [
                'key' => $key,
                'name' => $screen['name'],
                'path' => $screen['path'],
                'requires' => implode(', ', $screen['requires']),
                'then' => $this->formatTransitions($screen['then']),
                'provided' => $provided,
                'link' => $this->screenLink($provided, $screen['path']),
            ];
        }

        $seo = new SeoMetaData(
            title: 'Blog Livewire Gallery',
            robots: RobotsDirective::NoIndexNoFollow,
            isPublic: false,
        );

        /** @var view-string $viewName */
        $viewName = 'blog-livewire::gallery.index';

        return $views->make($viewName, [
            'rows' => $rows,
            'seo' => $seo,
        ]);
    }

    /**
     * @param  array<string, string>  $then
     */
    private function formatTransitions(array $then): string
    {
        $pairs = array_map(
            static fn (string $verb, string $target): string => "{$verb}={$target}",
            array_keys($then),
            $then,
        );

        return implode(', ', $pairs);
    }

    private function screenLink(bool $provided, string $path): ?string
    {
        if (! $provided || str_contains($path, '{')) {
            return null;
        }

        return url($path);
    }
}
