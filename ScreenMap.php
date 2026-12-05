<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire;

use InvalidArgumentException;
use Studeo\Blog\Screens;
use Studeo\BlogLivewire\Livewire\Screen;

/**
 * Validated map of provided Blog screen keys against the canonical Screens contract.
 */
final class ScreenMap
{
    /**
     * @param  array<string, class-string<Screen>>  $components
     */
    public function __construct(private readonly array $components)
    {
        $canonical = Screens::all();

        foreach (array_keys($components) as $key) {
            if (! array_key_exists($key, $canonical)) {
                throw new InvalidArgumentException("Unknown screen [{$key}].");
            }
        }
    }

    /**
     * @return array<string, class-string<Screen>>
     */
    public function components(): array
    {
        return $this->components;
    }

    public function provides(string $key): bool
    {
        return array_key_exists($key, $this->components);
    }
}
