<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\View\View;
use Livewire\Component;
use Studeo\Blog\Contracts\BlogActorResolver;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Base class for Blog Livewire screen components sharing the configured layout and SEO metadata contract.
 */
#[ConfiguredLayout]
abstract class Screen extends Component
{
    /**
     * @return view-string
     */
    abstract protected function screenView(): string;

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return [];
    }

    protected function screenSeo(): ?SeoMetaData
    {
        return null;
    }

    protected function screenTitle(): ?string
    {
        return null;
    }

    protected function actorId(): ?string
    {
        return app(BlogActorResolver::class)->resolveActorId();
    }

    protected function requireActorId(): string
    {
        $actorId = $this->actorId();

        if ($actorId === null) {
            abort(401);
        }

        return $actorId;
    }

    protected function flashStatus(?string $message): void
    {
        if ($this->canFlash($message)) {
            session()->flash('blog_status', (string) $message);
        }
    }

    protected function flashError(?string $message): void
    {
        if ($this->canFlash($message)) {
            session()->flash('blog_error', (string) $message);
        }
    }

    private function canFlash(?string $message): bool
    {
        return $message !== null && $message !== '' && app()->bound('session');
    }

    public function render(): ViewContract
    {
        $seo = $this->screenSeo();
        $view = app(ViewFactory::class)->make($this->screenView(), $this->screenData());

        if ($view instanceof View) {
            $view->__call('layoutData', [[
                'seo' => $seo,
                'title' => $seo?->isPublic === true ? ($seo->title ?? $this->screenTitle()) : $this->screenTitle(),
            ]]);
        }

        return $view;
    }
}
