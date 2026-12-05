<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Attribute;
use Livewire\Attributes\Layout;

/**
 * Applies the configured Blog Livewire layout view dynamically when a screen renders.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class ConfiguredLayout extends Layout
{
    public function __construct()
    {
        parent::__construct($this->resolveLayout());
    }

    private function resolveLayout(): string
    {
        $layout = config('blog-livewire.layout', 'blog-livewire::layouts.app');

        if ($this->hasLayoutName($layout)) {
            /** @var string $layout */
            return $layout;
        }

        return 'blog-livewire::layouts.app';
    }

    private function hasLayoutName(mixed $layout): bool
    {
        return is_string($layout) && $layout !== '';
    }
}
