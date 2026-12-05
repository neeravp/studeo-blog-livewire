@props(['title', 'description', 'actionLabel' => null, 'actionUrl' => null, 'wireAction' => null])
<div data-blog-empty class="rounded-(--blog-radius-container) border border-dashed border-(--blog-border) bg-(--blog-surface) px-6 py-12 text-center">
    <div class="mx-auto mb-3 inline-flex size-11 items-center justify-center rounded-full bg-[color-mix(in_srgb,var(--blog-accent)_10%,transparent)] text-(--blog-accent)">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859M12 3v8.25m0 0-3-3m3 3 3-3" />
        </svg>
    </div>
    <x-studeo::heading :level="2" size="md">{{ $title }}</x-studeo::heading>
    <p class="mx-auto mt-1.5 max-w-md text-sm text-(--blog-muted)">{{ $description }}</p>

    @if ($actionLabel !== null && $wireAction !== null)
        <div class="mt-4">
            <x-studeo::button type="button" variant="secondary" size="sm" wire:click="{{ $wireAction }}">
                {{ $actionLabel }}
            </x-studeo::button>
        </div>
    @elseif ($actionLabel !== null && $actionUrl !== null)
        <div class="mt-4">
            <x-studeo::link variant="button" :href="$actionUrl">{{ $actionLabel }}</x-studeo::link>
        </div>
    @endif
</div>
