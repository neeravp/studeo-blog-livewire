<div>
    @php
        $breadcrumbs = [
            ['label' => __('blog-livewire::blog.breadcrumbs.blog'), 'url' => $navigation['indexUrl']],
            ['label' => __('blog-livewire::blog.nav.bookmarks'), 'url' => null],
        ];
    @endphp
    <x-blog-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="space-y-1 border-b border-(--blog-border) pb-5">
            <x-studeo::heading :level="1" size="xl" class="tracking-tight">{{ __('blog-livewire::blog.bookmarks.title') }}</x-studeo::heading>
            <p class="text-sm sm:text-base text-(--blog-muted)">{{ __('blog-livewire::blog.bookmarks.subtitle') }}</p>
        </div>

        @if ($actionError !== null)
            <x-studeo::alert variant="danger" data-blog-action-error>{{ $actionError }}</x-studeo::alert>
        @endif

        @if ($bookmarks['items'] === [])
            <x-blog-livewire::empty-state
                :title="__('blog-livewire::blog.bookmarks.empty_title')"
                :description="__('blog-livewire::blog.bookmarks.empty_description')"
                :action-label="__('blog-livewire::blog.category.all_articles')"
                :action-url="$navigation['indexUrl']"
            />
        @else
            <ul class="space-y-4">
                @foreach ($bookmarks['items'] as $item)
                    <li
                        data-blog-bookmark-item="{{ $item['targetType'] }}-{{ $item['targetId'] }}"
                        class="rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-5 shadow-xs space-y-3"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-(--blog-muted)">
                                <x-studeo::badge variant="accent" size="sm">{{ $item['targetLabel'] }}</x-studeo::badge>
                                <span>{{ $item['author']['name'] }}</span>
                                @if ($item['bookmarkedAtHuman'] !== '')
                                    <span aria-hidden="true">·</span>
                                    <time datetime="{{ $item['bookmarkedAtIso'] }}">{{ $item['bookmarkedAtHuman'] }}</time>
                                @endif
                            </div>

                            <button
                                type="button"
                                wire:click="removeBookmark('{{ $item['targetType'] }}', {{ $item['targetId'] }})"
                                data-blog-bookmark-remove="{{ $item['targetType'] }}-{{ $item['targetId'] }}"
                                aria-label="{{ __('blog-livewire::blog.bookmarks.remove_aria') }}"
                                title="{{ __('blog-livewire::blog.bookmarks.remove') }}"
                                data-blog-tooltip="{{ __('blog-livewire::blog.bookmarks.remove') }}"
                                class="studeo-blog-icon-btn inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-accent) hover:border-(--blog-danger) hover:text-(--blog-danger) transition-colors"
                            >
                                <x-blog-livewire::icon name="bookmark-solid" class="size-4" />
                            </button>
                        </div>

                        <div class="space-y-1">
                            @if ($item['targetType'] === 'comment')
                                <p class="text-xs text-(--blog-muted)">{{ __('blog-livewire::blog.bookmarks.in_article') }}</p>
                            @endif
                            <a href="{{ $item['url'] }}" class="text-base font-semibold text-(--blog-text) hover:text-(--blog-accent) break-words">
                                {{ $item['postTitle'] }}
                            </a>
                        </div>

                        @if ($item['bodyHtml'] !== '')
                            <div class="studeo-blog-prose-inline text-sm text-(--blog-muted) break-words line-clamp-3">
                                {!! $item['bodyHtml'] !!}
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>

            <x-blog-livewire::pagination :pagination="$bookmarks['pagination']" />
        @endif
    </x-blog-livewire::shell>
</div>
