@props(['filters'])
<div class="flex flex-wrap items-center justify-between gap-3 rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-2 sm:px-3 sm:py-2.5 shadow-xs">
    <div class="flex flex-wrap items-center gap-1" role="group" aria-label="Sort articles">
        @foreach (\Studeo\BlogLivewire\Support\BlogListingQuery::SORTS as $sortOption)
            @php
                $isActiveSort = $filters['sort'] === $sortOption;
            @endphp
            <button
                type="button"
                wire:click="selectSort('{{ $sortOption }}')"
                data-blog-sort="{{ $sortOption }}"
                aria-pressed="{{ $isActiveSort ? 'true' : 'false' }}"
                class="inline-flex h-8 cursor-pointer items-center rounded-(--blog-radius-control) px-2.5 text-xs sm:text-sm font-medium transition-colors {{ $isActiveSort ? 'bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs' : 'text-(--blog-muted) hover:bg-(--blog-surface-subtle) hover:text-(--blog-text)' }}"
            >
                {{ __("blog-livewire::blog.filters.sorts.{$sortOption}") }}
            </button>
        @endforeach
    </div>

    @if ($filters['hasActive'])
        <button
            type="button"
            wire:click="resetFilters"
            data-blog-filters-reset
            class="inline-flex h-7 cursor-pointer items-center rounded-(--blog-radius-control) px-2 text-xs font-medium text-(--blog-muted) underline decoration-dotted underline-offset-2 hover:text-(--blog-accent)"
        >
            {{ __('blog-livewire::blog.filters.reset') }}
        </button>
    @endif
</div>
