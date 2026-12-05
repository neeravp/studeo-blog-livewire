@props(['feed', 'layout' => 'list', 'leadFirst' => false])
@php
    $normalizedLayout = $layout === 'editorial' ? 'editorial' : 'list';
    $items = $feed['items'] ?? [];
    $leadPost = $normalizedLayout === 'editorial' && $leadFirst && $items !== [] ? $items[0] : null;
    $gridItems = $leadPost !== null ? array_slice($items, 1) : $items;
@endphp
@if ($normalizedLayout === 'editorial')
    <div data-blog-feed data-blog-feed-layout="editorial" class="space-y-6">
        @if ($leadPost !== null)
            <x-blog-livewire::post-card :post="$leadPost" :featured="true" />
        @endif

        @if ($gridItems !== [])
            <div data-blog-magazine-grid class="grid grid-cols-1 gap-5 md:grid-cols-2">
                @foreach ($gridItems as $post)
                    <x-blog-livewire::post-card :post="$post" />
                @endforeach
            </div>
        @endif
    </div>
@else
    <div data-blog-feed data-blog-feed-layout="list" class="space-y-3">
        @foreach ($items as $post)
            <x-blog-livewire::post-card :post="$post" />
        @endforeach
    </div>
@endif
