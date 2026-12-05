@props(['pagination', 'livewire' => true])
@if ($pagination['lastPage'] > 1)
    <nav
        data-blog-pagination
        aria-label="{{ __('blog-livewire::blog.pagination.nav_label') }}"
        class="flex flex-wrap items-center justify-between gap-3 rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) px-4 py-3 text-sm"
    >
        <p class="text-xs sm:text-sm text-(--blog-muted) tabular-nums">
            {{ __('blog-livewire::blog.pagination.summary', ['from' => $pagination['from'], 'to' => $pagination['to'], 'total' => $pagination['total']]) }}
        </p>

        <div class="flex flex-wrap items-center gap-1.5">
            @if ($pagination['previousUrl'] !== null)
                <a
                    href="{{ $pagination['previousUrl'] }}"
                    @if ($livewire) wire:click.prevent="gotoPage({{ $pagination['currentPage'] - 1 }})" @endif
                    class="inline-flex h-8 items-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) px-3 text-xs sm:text-sm font-medium text-(--blog-text) transition-colors hover:border-(--blog-accent) hover:text-(--blog-accent)"
                >
                    {{ __('blog-livewire::blog.pagination.previous') }}
                </a>
            @endif

            @foreach ($pagination['pages'] as $entry)
                @if ($entry['page'] === null)
                    <span class="px-1.5 text-xs text-(--blog-muted)">...</span>
                @elseif ($entry['current'])
                    <span
                        aria-current="page"
                        class="inline-flex size-8 items-center justify-center rounded-(--blog-radius-control) bg-(--blog-accent) text-xs sm:text-sm font-semibold tabular-nums text-(--blog-accent-foreground)"
                    >
                        {{ $entry['page'] }}
                    </span>
                @else
                    <a
                        href="{{ $entry['url'] }}"
                        @if ($livewire) wire:click.prevent="gotoPage({{ $entry['page'] }})" @endif
                        aria-label="{{ __('blog-livewire::blog.pagination.page_label', ['page' => $entry['page']]) }}"
                        class="inline-flex size-8 items-center justify-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) text-xs sm:text-sm font-medium tabular-nums text-(--blog-text) transition-colors hover:border-(--blog-accent) hover:text-(--blog-accent)"
                    >
                        {{ $entry['page'] }}
                    </a>
                @endif
            @endforeach

            @if ($pagination['nextUrl'] !== null)
                <a
                    href="{{ $pagination['nextUrl'] }}"
                    @if ($livewire) wire:click.prevent="gotoPage({{ $pagination['currentPage'] + 1 }})" @endif
                    class="inline-flex h-8 items-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) px-3 text-xs sm:text-sm font-medium text-(--blog-text) transition-colors hover:border-(--blog-accent) hover:text-(--blog-accent)"
                >
                    {{ __('blog-livewire::blog.pagination.next') }}
                </a>
            @endif
        </div>
    </nav>
@endif
