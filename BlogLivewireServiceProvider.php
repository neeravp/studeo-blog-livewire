<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Studeo\BlogLivewire\Console\InstallCommand;
use Studeo\BlogLivewire\Livewire\CommentSection;
use Studeo\BlogLivewire\Livewire\FlagModal;

/**
 * Registers Studeo Blog Livewire configuration, views, translations, screen routes, widgets, and gallery.
 */
final class BlogLivewireServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/blog-livewire.php', 'blog-livewire');

        $this->app->singletonIf(
            ScreenMap::class,
            static fn (): ScreenMap => new ScreenMap(ScreenComponents::all()),
        );
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/resources/views', 'blog-livewire');
        $this->loadTranslationsFrom(__DIR__.'/resources/lang', 'blog-livewire');

        $this->publishes([
            __DIR__.'/config/blog-livewire.php' => $this->app->configPath('blog-livewire.php'),
        ], 'blog-livewire-config');

        $this->registerLivewireWidgets();
        $this->registerRoutes();

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class]);
        }
    }

    private function registerLivewireWidgets(): void
    {
        if (! $this->app->bound('livewire')) {
            return;
        }

        Livewire::component('blog-livewire.comment-section', CommentSection::class);
        Livewire::component('blog-livewire.flag-modal', FlagModal::class);
    }

    private function registerRoutes(): void
    {
        if (! $this->app->bound('router')) {
            return;
        }

        ScreenRoutes::register($this->app->make(ScreenMap::class));

        if ($this->app->environment(['local', 'testing'])) {
            $this->loadRoutesFrom(__DIR__.'/routes/gallery.php');
        }
    }
}
