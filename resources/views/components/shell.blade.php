@props(['navigation', 'breadcrumbs' => []])
@php
    $shell = array_merge([
        'stickyNav' => true,
        'showNav' => true,
        'showBrand' => true,
        'showPageHeader' => true,
        'showTopicBar' => true,
        'feedLayout' => 'list',
        'heroView' => null,
        'discoverySidebarView' => null,
        'postSidebarView' => null,
    ], is_array($navigation['shell'] ?? null) ? $navigation['shell'] : []);
    $hasHeroSlot = isset($hero) && $hero->isNotEmpty();
    $hasHeroView = $shell['heroView'] !== null && view()->exists($shell['heroView']);
@endphp
<div class="min-h-screen flex flex-col">
    @if ($hasHeroSlot || $hasHeroView)
        <div data-blog-host-hero>
            @if ($hasHeroSlot)
                {{ $hero }}
            @elseif ($hasHeroView)
                @include($shell['heroView'], ['navigation' => $navigation, 'screen' => $navigation['active']])
            @endif
        </div>
    @endif

    @if ($shell['showNav'])
        <header
            data-blog-nav
            data-blog-nav-sticky="{{ $shell['stickyNav'] ? 'true' : 'false' }}"
            class="{{ $shell['stickyNav'] ? 'studeo-blog-nav-sticky z-30' : 'relative z-20' }} border-b border-(--blog-border) bg-(--blog-surface)/95 backdrop-blur-xs"
        >
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-center gap-2 sm:gap-5 min-w-0">
                    @if ($shell['showBrand'])
                        <a data-blog-nav-brand href="{{ $navigation['indexUrl'] }}" class="inline-flex items-center gap-2.5 font-semibold tracking-tight text-(--blog-text) hover:text-(--blog-accent) transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-(color:--studeo-color-focus-ring) rounded-(--blog-radius-control)">
                            <span class="inline-flex size-8 items-center justify-center rounded-(--blog-radius-control) bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                                </svg>
                            </span>
                            <span class="text-base font-bold">{{ __('blog-livewire::blog.nav.brand') }}</span>
                        </a>
                    @endif

                <nav aria-label="Blog navigation" class="flex flex-wrap items-center gap-1 text-sm">
                    @php
                        $postsActive = in_array($navigation['active'], ['index', 'category', 'tag', 'post.show'], true);
                        $leaderboardActive = $navigation['active'] === 'leaderboard' && $navigation['activeTab'] !== 'reputation';
                        $reputationActive = $navigation['active'] === 'leaderboard' && $navigation['activeTab'] === 'reputation';
                    @endphp
                    <a href="{{ $navigation['indexUrl'] }}"
                        @if ($postsActive) aria-current="page" @endif
                        class="rounded-(--blog-radius-control) px-3 py-1.5 font-medium transition-colors {{ $postsActive ? 'bg-[color-mix(in_srgb,var(--blog-accent)_12%,transparent)] text-(--blog-accent)' : 'text-(--blog-muted) hover:bg-(--blog-surface-subtle) hover:text-(--blog-text)' }}">
                        {{ __('blog-livewire::blog.nav.posts') }}
                    </a>
                    <a href="{{ $navigation['leaderboardUrl'] }}"
                        @if ($leaderboardActive) aria-current="page" @endif
                        class="rounded-(--blog-radius-control) px-3 py-1.5 font-medium transition-colors {{ $leaderboardActive ? 'bg-[color-mix(in_srgb,var(--blog-accent)_12%,transparent)] text-(--blog-accent)' : 'text-(--blog-muted) hover:bg-(--blog-surface-subtle) hover:text-(--blog-text)' }}">
                        {{ __('blog-livewire::blog.nav.leaderboard') }}
                    </a>
                    @if ($navigation['authenticated'] && $navigation['reputationUrl'] !== null)
                        <a href="{{ $navigation['reputationUrl'] }}"
                            @if ($reputationActive) aria-current="page" @endif
                            class="rounded-(--blog-radius-control) px-3 py-1.5 font-medium transition-colors {{ $reputationActive ? 'bg-[color-mix(in_srgb,var(--blog-accent)_12%,transparent)] text-(--blog-accent)' : 'text-(--blog-muted) hover:bg-(--blog-surface-subtle) hover:text-(--blog-text)' }}">
                            {{ __('blog-livewire::blog.nav.reputation') }}
                        </a>
                    @endif
                    @foreach ($navigation['optionalLinks'] as $link)
                        <a href="{{ $link['url'] }}"
                            data-blog-nav-link="{{ $link['key'] }}"
                            @if ($link['active']) aria-current="page" @endif
                            class="rounded-(--blog-radius-control) px-3 py-1.5 font-medium transition-colors {{ $link['active'] ? 'bg-[color-mix(in_srgb,var(--blog-accent)_12%,transparent)] text-(--blog-accent)' : 'text-(--blog-muted) hover:bg-(--blog-surface-subtle) hover:text-(--blog-text)' }}">
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </nav>
            </div>

            <form method="get" action="{{ $navigation['searchUrl'] }}" data-blog-search-form class="flex w-full items-center gap-2 sm:w-auto sm:min-w-64 lg:w-72">
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-(--blog-muted)">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <input
                        type="search"
                        name="q"
                        value="{{ $navigation['searchQuery'] }}"
                        placeholder="{{ __('blog-livewire::blog.nav.search_placeholder') }}"
                        aria-label="{{ __('blog-livewire::blog.nav.search_label') }}"
                        class="h-9 w-full rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) pl-9 pr-3 text-sm text-(--blog-text) placeholder:text-(--blog-muted) transition-colors focus:border-(--blog-accent) focus:bg-(--blog-surface) focus:outline-none"
                    >
                </div>
                <button type="submit" class="inline-flex h-9 shrink-0 items-center justify-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) px-3 text-xs font-medium text-(--blog-text) transition-colors hover:border-(--blog-accent) hover:text-(--blog-accent) sm:hidden">
                    {{ __('blog-livewire::blog.nav.search_submit') }}
                </button>
            </form>
        </div>
        </header>
    @endif

    <div class="mx-auto w-full max-w-7xl flex-1 space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        @if ($breadcrumbs !== [])
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs sm:text-sm text-(--blog-muted)">
                @foreach ($breadcrumbs as $crumb)
                    @if (! $loop->first)
                        <svg class="size-3.5 shrink-0 opacity-60" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                    @endif
                    @if (! empty($crumb['url']) && ! $loop->last)
                        <a href="{{ $crumb['url'] }}" class="hover:text-(--blog-accent) transition-colors">{{ $crumb['label'] }}</a>
                    @else
                        <span class="font-medium text-(--blog-text)">{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif

        @if (session()->has('blog_status'))
            <x-studeo::alert variant="success" data-blog-flash-status>
                {{ session('blog_status') }}
            </x-studeo::alert>
        @endif

        @if (session()->has('blog_error'))
            <x-studeo::alert variant="danger" data-blog-flash-error>
                {{ session('blog_error') }}
            </x-studeo::alert>
        @endif

        {{ $slot }}
    </div>
</div>
