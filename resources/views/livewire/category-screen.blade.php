<div>
    @php
        $shell = $navigation['shell'] ?? [];
        $showTopicBar = $shell['showTopicBar'] ?? true;
        $feedLayout = $shell['feedLayout'] ?? 'list';
        $breadcrumbs = [
            ['label' => __('blog-livewire::blog.breadcrumbs.blog'), 'url' => $navigation['indexUrl']],
            ['label' => __('blog-livewire::blog.breadcrumbs.category'), 'url' => $navigation['indexUrl']],
            ['label' => $category['name'], 'url' => null],
        ];
    @endphp
    <x-blog-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        @if ($showTopicBar)
            <x-blog-livewire::topic-bar
                :categories="$categories"
                :index-url="$navigation['indexUrl']"
                :active-screen="$navigation['active']"
            />
        @endif

        <div class="flex flex-wrap items-end justify-between gap-4 rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-5 shadow-xs">
            <div class="space-y-1.5 min-w-0">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-(--blog-accent)">{{ __('blog-livewire::blog.category.eyebrow') }}</span>
                    @if ($category['isPinned'])
                        <x-studeo::badge variant="accent" size="sm">{{ __('blog-livewire::blog.badges.pinned') }}</x-studeo::badge>
                    @endif
                </div>
                <x-studeo::heading :level="1" size="xl" class="tracking-tight break-words">{{ $category['name'] }}</x-studeo::heading>
                @if ($category['description'])
                    <p class="text-sm sm:text-base text-(--blog-muted) break-words">{{ $category['description'] }}</p>
                @endif
            </div>
            <x-studeo::badge variant="neutral" size="md" class="tabular-nums">
                {{ __('blog-livewire::blog.index.count_label', ['count' => $feed['pagination']['total']]) }}
            </x-studeo::badge>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            <section class="space-y-4 lg:col-span-8 min-w-0">
                <x-blog-livewire::filter-toolbar :filters="$filters" />

                @if ($feed['items'] === [])
                    <x-blog-livewire::empty-state
                        :title="__('blog-livewire::blog.category.empty_title')"
                        :description="$filters['hasActive'] ? __('blog-livewire::blog.category.empty_filtered') : __('blog-livewire::blog.empty.index_empty')"
                        :action-label="$filters['hasActive'] ? __('blog-livewire::blog.filters.reset') : __('blog-livewire::blog.category.all_articles')"
                        :wire-action="$filters['hasActive'] ? 'resetFilters' : null"
                        :action-url="$filters['hasActive'] ? null : $navigation['indexUrl']"
                    />
                @else
                    <x-blog-livewire::post-feed :feed="$feed" :layout="$feedLayout" />

                    <x-blog-livewire::pagination :pagination="$feed['pagination']" />
                @endif
            </section>

            <div class="lg:col-span-4 min-w-0">
                <x-blog-livewire::discovery-sidebar
                    :categories="$categories"
                    :tags="$tags"
                    :index-url="$navigation['indexUrl']"
                    :sidebar-view="$shell['discoverySidebarView'] ?? null"
                />
            </div>
        </div>
    </x-blog-livewire::shell>
</div>
