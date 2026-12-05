<div>
    @php
        $shell = $navigation['shell'] ?? [];
        $showPageHeader = $shell['showPageHeader'] ?? true;
        $showTopicBar = $shell['showTopicBar'] ?? true;
        $feedLayout = $shell['feedLayout'] ?? 'list';
        $leadFirst = ($feed['pagination']['currentPage'] ?? 1) === 1 && ! ($filters['hasActive'] ?? false);
    @endphp
    <x-blog-livewire::shell :navigation="$navigation">
        @if ($showPageHeader)
            <div data-blog-page-header class="flex flex-wrap items-end justify-between gap-4 border-b border-(--blog-border) pb-5">
                <div class="space-y-1.5">
                    <x-studeo::heading :level="1" size="xl" class="tracking-tight">{{ __('blog-livewire::blog.index.title') }}</x-studeo::heading>
                    <p class="text-sm sm:text-base text-(--blog-muted)">{{ __('blog-livewire::blog.index.subtitle') }}</p>
                </div>
                <x-studeo::badge variant="neutral" size="md" class="tabular-nums">
                    {{ __('blog-livewire::blog.index.count_label', ['count' => $feed['pagination']['total']]) }}
                </x-studeo::badge>
            </div>
        @endif

        @if ($showTopicBar)
            <x-blog-livewire::topic-bar
                :categories="$categories"
                :index-url="$navigation['indexUrl']"
                :active-screen="$navigation['active']"
            />
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            <section class="space-y-4 lg:col-span-8 min-w-0">
                <x-blog-livewire::filter-toolbar :filters="$filters" />

                @if ($feed['items'] === [])
                    <x-blog-livewire::empty-state
                        :title="__('blog-livewire::blog.empty.index_title')"
                        :description="$filters['hasActive'] ? __('blog-livewire::blog.empty.index_filtered') : __('blog-livewire::blog.empty.index_empty')"
                        :action-label="$filters['hasActive'] ? __('blog-livewire::blog.filters.reset') : null"
                        :wire-action="$filters['hasActive'] ? 'resetFilters' : null"
                    />
                @else
                    <x-blog-livewire::post-feed :feed="$feed" :layout="$feedLayout" :lead-first="$leadFirst" />

                    <x-blog-livewire::pagination :pagination="$feed['pagination']" />
                @endif
            </section>

            <div class="lg:col-span-4 min-w-0">
                <x-blog-livewire::discovery-sidebar
                    :categories="$categories"
                    :tags="$tags"
                    :trending="$trending"
                    :popular="$popular"
                    :index-url="$navigation['indexUrl']"
                    :sidebar-view="$shell['discoverySidebarView'] ?? null"
                />
            </div>
        </div>
    </x-blog-livewire::shell>
</div>
