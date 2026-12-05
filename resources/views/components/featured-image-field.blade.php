@props([
    'imageUrl' => null,
    'imageSrcset' => null,
    'featuredImageId' => null,
    'coverError' => null,
    'canUpload' => false,
])
<div data-blog-cover-field class="rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface-subtle)/40 p-4 space-y-3">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div class="space-y-0.5">
            <p class="text-sm font-medium text-(--blog-text)">{{ __('blog-livewire::blog.cover.label') }}</p>
            <p class="text-xs text-(--blog-muted)">{{ __('blog-livewire::blog.cover.hint') }}</p>
        </div>

        @if ($imageUrl !== null || $featuredImageId !== null)
            <x-studeo::button
                type="button"
                variant="secondary"
                size="sm"
                wire:click="clearFeaturedImage"
                data-blog-cover-clear
            >
                {{ __('blog-livewire::blog.cover.clear') }}
            </x-studeo::button>
        @endif
    </div>

    @if ($imageUrl !== null)
        <figure class="overflow-hidden rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface)">
            <img
                data-blog-cover-preview
                src="{{ $imageUrl }}"
                @if ($imageSrcset !== null) srcset="{{ $imageSrcset }}" @endif
                alt="{{ __('blog-livewire::blog.cover.alt') }}"
                class="max-h-64 w-full object-cover"
            >
        </figure>
    @endif

    @if ($canUpload)
        <div>
            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-(--blog-accent)">
                <span>{{ __('blog-livewire::blog.cover.upload') }}</span>
                <input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    wire:model="coverUpload"
                    data-blog-cover-input
                    class="block text-xs text-(--blog-muted) file:mr-3 file:cursor-pointer file:rounded-(--blog-radius-control) file:border file:border-(--blog-border) file:bg-(--blog-surface) file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-(--blog-text)"
                >
            </label>
        </div>
    @endif

    @if ($coverError !== null)
        <p data-blog-cover-error class="text-xs font-medium text-(--blog-danger)">{{ $coverError }}</p>
    @endif
</div>
