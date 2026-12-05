@props(['categories' => [], 'indexUrl' => '/blog', 'activeScreen' => 'index'])
@if ($categories !== [])
    <nav
        data-blog-topic-bar
        aria-label="{{ __('blog-livewire::blog.nav.topics_label') }}"
        class="studeo-blog-scroll-strip flex items-center gap-2 overflow-x-auto pb-1"
    >
        <a
            href="{{ $indexUrl }}"
            @if ($activeScreen === 'index') aria-current="page" @endif
            class="inline-flex shrink-0 items-center rounded-full border px-3.5 py-1.5 text-xs font-medium transition-colors {{ $activeScreen === 'index' ? 'border-(--blog-accent) bg-[color-mix(in_srgb,var(--blog-accent)_12%,transparent)] text-(--blog-accent)' : 'border-(--blog-border) bg-(--blog-surface) text-(--blog-text) hover:border-(--blog-accent) hover:text-(--blog-accent)' }}"
        >
            {{ __('blog-livewire::blog.sidebar.all_articles') }}
        </a>
        @foreach ($categories as $category)
            <a
                href="{{ $category['url'] }}"
                @if ($category['active']) aria-current="page" @endif
                class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-medium transition-colors {{ $category['active'] ? 'border-(--blog-accent) bg-[color-mix(in_srgb,var(--blog-accent)_12%,transparent)] text-(--blog-accent)' : 'border-(--blog-border) bg-(--blog-surface) text-(--blog-text) hover:border-(--blog-accent) hover:text-(--blog-accent)' }}"
            >
                <span>{{ $category['name'] }}</span>
                <span class="tabular-nums text-(--blog-muted)">{{ $category['postsCount'] }}</span>
            </a>
        @endforeach
    </nav>
@endif
