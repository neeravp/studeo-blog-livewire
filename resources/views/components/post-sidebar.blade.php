@props(['post', 'relatedPosts' => [], 'sidebarView' => null])
<aside class="space-y-5">
    @if (isset($before) && $before->isNotEmpty())
        <div data-blog-host-sidebar="post">
            {{ $before }}
        </div>
    @elseif ($sidebarView !== null && view()->exists($sidebarView))
        <div data-blog-host-sidebar="post">
            @include($sidebarView, ['post' => $post, 'relatedPosts' => $relatedPosts])
        </div>
    @endif
    <x-studeo::card>
        <x-slot:header>
            <x-studeo::heading :level="2" size="sm">{{ __('blog-livewire::blog.post.details_heading') }}</x-studeo::heading>
        </x-slot:header>

        <dl class="space-y-2.5 text-sm">
            <div class="flex items-center justify-between gap-2">
                <dt class="text-(--blog-muted)">{{ __('blog-livewire::blog.post.category_label') }}</dt>
                <dd>
                    <a href="{{ $post['categoryUrl'] }}" class="font-medium text-(--blog-accent) hover:underline">
                        {{ $post['categoryName'] }}
                    </a>
                </dd>
            </div>
            <div class="flex items-center justify-between gap-2">
                <dt class="text-(--blog-muted)">{{ __('blog-livewire::blog.post.status_label') }}</dt>
                <dd>
                    <x-studeo::badge :variant="$post['isLocked'] ? 'warning' : 'success'" size="sm">
                        {{ $post['isLocked'] ? __('blog-livewire::blog.post.status_locked') : __('blog-livewire::blog.post.status_open') }}
                    </x-studeo::badge>
                </dd>
            </div>
            <div class="flex items-center justify-between gap-2 tabular-nums">
                <dt class="text-(--blog-muted)">{{ __('blog-livewire::blog.post.reading_time_label') }}</dt>
                <dd class="font-semibold text-(--blog-text)">{{ __('blog-livewire::blog.metrics.reading_time', ['minutes' => $post['readingTimeMinutes']]) }}</dd>
            </div>
            <div class="flex items-center justify-between gap-2 tabular-nums">
                <dt class="text-(--blog-muted)">{{ ucfirst(__('blog-livewire::blog.metrics.comments')) }}</dt>
                <dd class="font-semibold text-(--blog-text)">{{ $post['commentsCount'] }}</dd>
            </div>
            <div class="flex items-center justify-between gap-2 tabular-nums">
                <dt class="text-(--blog-muted)">{{ ucfirst(__('blog-livewire::blog.metrics.views')) }}</dt>
                <dd class="font-semibold text-(--blog-text)">{{ $post['viewsCount'] }}</dd>
            </div>
        </dl>
    </x-studeo::card>

    <x-studeo::card data-blog-related-posts>
        <x-slot:header>
            <x-studeo::heading :level="2" size="sm">{{ __('blog-livewire::blog.post.related_heading') }}</x-studeo::heading>
        </x-slot:header>

        @if ($relatedPosts === [])
            <p class="text-sm text-(--blog-muted)">{{ __('blog-livewire::blog.post.related_empty') }}</p>
        @else
            <ul class="space-y-3">
                @foreach ($relatedPosts as $item)
                    <li class="space-y-1 border-b border-(--blog-border) pb-3 last:border-b-0 last:pb-0">
                        <a href="{{ $item['url'] }}" class="block text-sm font-medium leading-snug text-(--blog-text) hover:text-(--blog-accent) transition-colors break-words">
                            {{ $item['title'] }}
                        </a>
                        <div class="flex flex-wrap items-center gap-2 text-xs tabular-nums text-(--blog-muted)">
                            <span>{{ __('blog-livewire::blog.metrics.reading_time', ['minutes' => $item['readingTimeMinutes']]) }}</span>
                            <span aria-hidden="true">·</span>
                            <span>{{ $item['votesScore'] }} {{ __('blog-livewire::blog.metrics.votes') }}</span>
                            <span>{{ $item['commentsCount'] }} {{ __('blog-livewire::blog.metrics.comments') }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-studeo::card>

    @if (isset($after) && $after->isNotEmpty())
        {{ $after }}
    @endif
</aside>
