<div>
    @php
        $shell = $navigation['shell'] ?? [];
        $feedLayout = $shell['feedLayout'] ?? 'list';
        $breadcrumbs = [
            ['label' => __('blog-livewire::blog.breadcrumbs.blog'), 'url' => $navigation['indexUrl']],
            ['label' => __('blog-livewire::blog.breadcrumbs.search'), 'url' => null],
        ];
    @endphp
    <x-blog-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="space-y-1">
                    <x-studeo::heading :level="1" size="xl" class="tracking-tight">{{ __('blog-livewire::blog.search.title') }}</x-studeo::heading>
                    <p class="text-sm sm:text-base text-(--blog-muted)">{{ __('blog-livewire::blog.search.subtitle') }}</p>
                </div>
                @if ($hasQuery)
                    <x-studeo::badge variant="neutral" size="md" class="tabular-nums">
                        {{ __('blog-livewire::blog.search.results_for', ['count' => $feed['pagination']['total'], 'query' => $query]) }}
                    </x-studeo::badge>
                @endif
            </div>

            <form wire:submit="submitSearch" class="flex flex-wrap items-center gap-2.5">
                <div class="min-w-0 flex-1">
                    <x-studeo::input
                        type="search"
                        name="q"
                        wire:model="q"
                        :placeholder="__('blog-livewire::blog.search.input_placeholder')"
                        aria-label="{{ __('blog-livewire::blog.nav.search_label') }}"
                    />
                </div>
                <x-studeo::button type="submit" variant="primary" size="md">
                    {{ __('blog-livewire::blog.search.submit') }}
                </x-studeo::button>
                @if ($hasQuery)
                    <x-studeo::button type="button" variant="secondary" size="md" wire:click="clearSearch">
                        {{ __('blog-livewire::blog.search.clear') }}
                    </x-studeo::button>
                @endif
            </form>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            <section class="space-y-4 lg:col-span-8 min-w-0">
                @if (! $hasQuery)
                    <x-blog-livewire::empty-state
                        :title="__('blog-livewire::blog.search.prompt_title')"
                        :description="__('blog-livewire::blog.search.prompt_description')"
                        :action-label="__('blog-livewire::blog.category.all_articles')"
                        :action-url="$navigation['indexUrl']"
                    />
                @elseif ($feed['items'] === [])
                    <x-blog-livewire::empty-state
                        :title="__('blog-livewire::blog.search.empty_title')"
                        :description="__('blog-livewire::blog.search.empty_description')"
                        :action-label="__('blog-livewire::blog.search.clear')"
                        wire-action="clearSearch"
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
