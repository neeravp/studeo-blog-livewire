@props(['post', 'featured' => false])
@php
    $hasCover = $post['featuredImageUrl'] !== null;
@endphp
<article
    data-blog-post-card
    data-post-slug="{{ $post['slug'] }}"
    @if ($featured) data-blog-featured-lead="true" @endif
    class="group rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) shadow-xs transition-colors hover:border-[color-mix(in_srgb,var(--blog-accent)_45%,var(--blog-border))] {{ $featured ? 'p-5 sm:p-6' : 'p-4 sm:p-5 h-full flex flex-col' }}"
>
    <div class="{{ $featured && $hasCover ? 'grid grid-cols-1 gap-5 md:grid-cols-12 md:items-center' : ($featured ? 'space-y-3' : 'flex flex-1 flex-col') }}">
        @if ($hasCover)
            <a
                href="{{ $post['url'] }}"
                class="block overflow-hidden rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) {{ $featured ? 'md:col-span-6' : 'mb-4' }}"
            >
                <img
                    src="{{ $post['featuredImageUrl'] }}"
                    @if ($post['featuredImageSrcset'] !== null) srcset="{{ $post['featuredImageSrcset'] }}" @endif
                    alt="{{ $post['title'] }}"
                    loading="lazy"
                    class="w-full object-cover transition-transform duration-200 group-hover:scale-[1.01] {{ $featured ? 'h-56 sm:h-64' : 'h-44' }}"
                >
            </a>
        @endif

        <div class="{{ $featured && $hasCover ? 'md:col-span-6 space-y-3' : 'flex flex-1 flex-col space-y-2.5' }}">
            <div class="flex flex-wrap items-center gap-1.5">
                @if ($featured)
                    <x-studeo::badge variant="accent" size="sm">{{ __('blog-livewire::blog.post.featured_story') }}</x-studeo::badge>
                @endif
                @if ($post['isPinned'])
                    <x-studeo::badge variant="accent" size="sm">{{ __('blog-livewire::blog.badges.pinned') }}</x-studeo::badge>
                @endif
                @if ($post['isLocked'])
                    <x-studeo::badge variant="warning" size="sm">{{ __('blog-livewire::blog.badges.locked') }}</x-studeo::badge>
                @endif
                @if ($post['categoryName'] !== null && $post['categoryUrl'] !== null)
                    <a href="{{ $post['categoryUrl'] }}" class="inline-flex items-center rounded-full border border-(--blog-border) bg-(--blog-surface-subtle) px-2.5 py-0.5 text-xs font-medium text-(--blog-muted) transition-colors hover:border-(--blog-accent) hover:text-(--blog-accent)">
                        {{ $post['categoryName'] }}
                    </a>
                @endif
                <span class="inline-flex items-center rounded-full bg-(--blog-surface-subtle) px-2.5 py-0.5 text-xs font-medium tabular-nums text-(--blog-muted)">
                    {{ __('blog-livewire::blog.metrics.reading_time', ['minutes' => $post['readingTimeMinutes']]) }}
                </span>
            </div>

            <h2 class="font-semibold leading-snug tracking-tight break-words {{ $featured ? 'text-xl sm:text-2xl' : 'text-base sm:text-lg' }}">
                <a href="{{ $post['url'] }}" class="rounded-xs text-(--blog-text) transition-colors group-hover:text-(--blog-accent) focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-(color:--studeo-color-focus-ring)">
                    {{ $post['title'] }}
                </a>
            </h2>

            @if ($post['excerpt'] !== '')
                <p class="text-sm leading-relaxed text-(--blog-muted) break-words {{ $featured ? 'line-clamp-3 sm:text-base' : 'line-clamp-2' }}">
                    {{ $post['excerpt'] }}
                </p>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1 mt-auto">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach ($post['tags'] as $tag)
                        <a href="{{ $tag['url'] }}" class="inline-flex items-center rounded-full border border-(--blog-border) bg-(--blog-surface-subtle) px-2.5 py-0.5 text-xs font-medium text-(--blog-muted) transition-colors hover:border-(--blog-accent) hover:text-(--blog-accent)">
                            #{{ $tag['name'] }}
                        </a>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-3 text-xs tabular-nums text-(--blog-muted)">
                    <span><strong class="text-(--blog-text)">{{ $post['votesScore'] }}</strong> {{ __('blog-livewire::blog.metrics.votes') }}</span>
                    <span><strong class="text-(--blog-text)">{{ $post['commentsCount'] }}</strong> {{ __('blog-livewire::blog.metrics.comments') }}</span>
                    <span><strong class="text-(--blog-text)">{{ $post['viewsCount'] }}</strong> {{ __('blog-livewire::blog.metrics.views') }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2 border-t border-(--blog-border)/70 pt-2.5 text-xs text-(--blog-muted) min-w-0">
                <x-studeo::avatar :name="$post['author']['name']" :src="$post['author']['avatarUrl']" size="xs" />
                <span class="truncate font-medium text-(--blog-text)">{{ $post['author']['name'] }}</span>
                @if ($post['author']['username'] !== null)
                    <span class="truncate">{{ '@'.$post['author']['username'] }}</span>
                @endif
                @if ($post['publishedAtHuman'] !== '')
                    <span aria-hidden="true">·</span>
                    <time datetime="{{ $post['publishedAtIso'] }}" class="whitespace-nowrap">{{ $post['publishedAtHuman'] }}</time>
                @endif
            </div>
        </div>
    </div>
</article>
