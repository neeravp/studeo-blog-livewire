@props(['categories', 'tags', 'trending' => [], 'popular' => [], 'indexUrl' => '/blog', 'sidebarView' => null])
<aside class="space-y-5">
    @if (isset($before) && $before->isNotEmpty())
        <div data-blog-host-sidebar="discovery">
            {{ $before }}
        </div>
    @elseif ($sidebarView !== null && view()->exists($sidebarView))
        <div data-blog-host-sidebar="discovery">
            @include($sidebarView, ['categories' => $categories, 'tags' => $tags, 'trending' => $trending, 'popular' => $popular, 'indexUrl' => $indexUrl])
        </div>
    @endif
    <x-studeo::card data-blog-categories>
        <x-slot:header>
            <div class="flex items-center justify-between gap-2">
                <x-studeo::heading :level="2" size="sm">{{ __('blog-livewire::blog.sidebar.categories') }}</x-studeo::heading>
                <a href="{{ $indexUrl }}" class="text-xs font-medium text-(--blog-muted) hover:text-(--blog-accent) transition-colors">
                    {{ __('blog-livewire::blog.sidebar.all_articles') }}
                </a>
            </div>
        </x-slot:header>

        @if ($categories === [])
            <p class="text-sm text-(--blog-muted)">{{ __('blog-livewire::blog.sidebar.no_categories') }}</p>
        @else
            <ul class="space-y-1">
                @foreach ($categories as $category)
                    <li>
                        <a
                            href="{{ $category['url'] }}"
                            @if ($category['active']) aria-current="page" @endif
                            class="flex items-center justify-between gap-2 rounded-(--blog-radius-control) px-2.5 py-2 text-sm transition-colors {{ $category['active'] ? 'bg-[color-mix(in_srgb,var(--blog-accent)_12%,transparent)] font-semibold text-(--blog-accent)' : 'text-(--blog-text) hover:bg-(--blog-surface-subtle)' }}"
                        >
                            <span class="flex items-center gap-2 min-w-0">
                                @if ($category['isPinned'])
                                    <svg class="size-3.5 shrink-0 text-(--blog-accent)" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path d="M10.75 3.25a.75.75 0 0 0-1.5 0v1.564a5.5 5.5 0 0 0-3.516 3.516H4.17a.75.75 0 0 0 0 1.5h1.366a5.523 5.523 0 0 0 0 1.34H4.17a.75.75 0 0 0 0 1.5h1.564A5.5 5.5 0 0 0 9.25 16.186v1.564a.75.75 0 0 0 1.5 0v-1.564a5.5 5.5 0 0 0 3.516-3.516h1.564a.75.75 0 0 0 0-1.5h-1.366a5.523 5.523 0 0 0 0-1.34h1.366a.75.75 0 0 0 0-1.5h-1.564A5.5 5.5 0 0 0 10.75 4.814V3.25Z" />
                                    </svg>
                                @endif
                                <span class="truncate">{{ $category['name'] }}</span>
                            </span>
                            <span class="rounded-full bg-(--blog-surface-subtle) px-2 py-0.5 text-xs font-medium tabular-nums text-(--blog-muted)">
                                {{ $category['postsCount'] }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-studeo::card>

    <x-studeo::card data-blog-tags>
        <x-slot:header>
            <x-studeo::heading :level="2" size="sm">{{ __('blog-livewire::blog.sidebar.tags') }}</x-studeo::heading>
        </x-slot:header>

        @if ($tags === [])
            <p class="text-sm text-(--blog-muted)">{{ __('blog-livewire::blog.sidebar.no_tags') }}</p>
        @else
            <div class="flex flex-wrap gap-1.5">
                @foreach ($tags as $tag)
                    <a
                        href="{{ $tag['url'] }}"
                        @if ($tag['active']) aria-current="page" @endif
                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition-colors {{ $tag['active'] ? 'border-(--blog-accent) bg-[color-mix(in_srgb,var(--blog-accent)_12%,transparent)] text-(--blog-accent)' : 'border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent)' }}"
                    >
                        <span>#{{ $tag['name'] }}</span>
                        <span class="tabular-nums opacity-75">{{ $tag['postsCount'] }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </x-studeo::card>

    @if ($trending !== [])
        <x-studeo::card data-blog-trending>
            <x-slot:header>
                <div class="flex items-center gap-2">
                    <svg class="size-4 text-(--blog-warning)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0 1 12 21 8.25 8.25 0 0 1 6.038 7.047 8.287 8.287 0 0 0 9 9.601a8.983 8.983 0 0 1 3.361-6.867 8.21 8.21 0 0 0 3 2.48Z" />
                    </svg>
                    <x-studeo::heading :level="2" size="sm">{{ __('blog-livewire::blog.sidebar.trending') }}</x-studeo::heading>
                </div>
            </x-slot:header>
            <ul class="space-y-3">
                @foreach ($trending as $item)
                    <li class="space-y-1">
                        <a href="{{ $item['url'] }}" class="block text-sm font-medium leading-snug text-(--blog-text) hover:text-(--blog-accent) transition-colors break-words">
                            {{ $item['title'] }}
                        </a>
                        <div class="flex items-center gap-3 text-xs tabular-nums text-(--blog-muted)">
                            <span>{{ $item['likesCount'] }} {{ __('blog-livewire::blog.metrics.votes') }}</span>
                            <span>{{ $item['commentsCount'] }} {{ __('blog-livewire::blog.metrics.comments') }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-studeo::card>
    @endif

    @if ($popular !== [])
        <x-studeo::card data-blog-popular>
            <x-slot:header>
                <div class="flex items-center gap-2">
                    <svg class="size-4 text-(--blog-accent)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                    </svg>
                    <x-studeo::heading :level="2" size="sm">{{ __('blog-livewire::blog.sidebar.popular') }}</x-studeo::heading>
                </div>
            </x-slot:header>
            <ul class="space-y-3">
                @foreach ($popular as $item)
                    <li class="space-y-1">
                        <a href="{{ $item['url'] }}" class="block text-sm font-medium leading-snug text-(--blog-text) hover:text-(--blog-accent) transition-colors break-words">
                            {{ $item['title'] }}
                        </a>
                        <div class="flex items-center gap-3 text-xs tabular-nums text-(--blog-muted)">
                            <span>{{ $item['likesCount'] }} {{ __('blog-livewire::blog.metrics.votes') }}</span>
                            <span>{{ $item['commentsCount'] }} {{ __('blog-livewire::blog.metrics.comments') }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-studeo::card>
    @endif

    @if (isset($after) && $after->isNotEmpty())
        {{ $after }}
    @endif
</aside>
