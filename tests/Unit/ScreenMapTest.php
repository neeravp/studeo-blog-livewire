<?php

declare(strict_types=1);

use Studeo\Blog\Screens;
use Studeo\BlogLivewire\Livewire\Screen;
use Studeo\BlogLivewire\ScreenComponents;
use Studeo\BlogLivewire\ScreenMap;

final class StubUnitScreen extends Screen
{
    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::gallery.index';

        return $viewName;
    }
}

it('accepts canonical blog screen keys and exposes components', function (): void {
    $map = new ScreenMap([
        'index' => StubUnitScreen::class,
        'drafts' => StubUnitScreen::class,
    ]);

    expect($map->provides('index'))->toBeTrue()
        ->and($map->provides('drafts'))->toBeTrue()
        ->and($map->provides('category'))->toBeFalse()
        ->and($map->components())->toBe([
            'index' => StubUnitScreen::class,
            'drafts' => StubUnitScreen::class,
        ]);
});

it('rejects unknown screen keys not declared in Studeo Blog Screens', function (): void {
    expect(fn () => new ScreenMap(['unknown.screen' => StubUnitScreen::class]))
        ->toThrow(InvalidArgumentException::class, 'Unknown screen [unknown.screen].');
});

it('keeps ScreenComponents synchronized with canonical Screens keys', function (): void {
    $components = ScreenComponents::all();
    $canonical = Screens::all();

    expect($components)->toBeArray();

    foreach (array_keys($components) as $key) {
        expect($canonical)->toHaveKey($key);
    }
});
