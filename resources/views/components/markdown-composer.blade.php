@props([
    'label' => null,
    'placeholder' => '',
    'bodyModel' => 'body',
    'activeTab' => 'write',
    'switchAction' => 'switchTab',
    'previewHtml' => '',
    'canUploadImages' => false,
    'uploadModel' => null,
    'uploadError' => null,
    'bodyError' => null,
    'rows' => 14,
])
@php
    $toolbarButtons = [
        ['key' => 'heading', 'text' => 'H2'],
        ['key' => 'bold', 'text' => 'B'],
        ['key' => 'italic', 'text' => 'I'],
        ['key' => 'underline', 'text' => 'U'],
        ['key' => 'strike', 'text' => 'S'],
        ['key' => 'code', 'text' => 'Code'],
        ['key' => 'code-block', 'text' => 'Block'],
        ['key' => 'quote', 'text' => 'Quote'],
        ['key' => 'ul', 'text' => 'List'],
        ['key' => 'ol', 'text' => '1.'],
        ['key' => 'table', 'text' => 'Table'],
        ['key' => 'link', 'text' => 'Link'],
    ];
    $composerLabel = $label ?? __('blog-livewire::blog.composer.body_label');
@endphp
<div data-blog-composer class="space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label class="text-sm font-medium text-(--blog-text)">
            {{ $composerLabel }}
        </label>

        <div class="inline-flex rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-0.5 shadow-xs" role="tablist">
            <button
                type="button"
                role="tab"
                wire:click="{{ $switchAction }}('write')"
                data-composer-tab="write"
                aria-selected="{{ $activeTab !== 'preview' ? 'true' : 'false' }}"
                class="inline-flex h-7 cursor-pointer items-center rounded-(--blog-radius-control) px-2.5 text-xs font-medium transition-colors {{ $activeTab !== 'preview' ? 'bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs' : 'text-(--blog-muted) hover:text-(--blog-text)' }}"
            >
                {{ __('blog-livewire::blog.composer.tab_write') }}
            </button>
            <button
                type="button"
                role="tab"
                wire:click="{{ $switchAction }}('preview')"
                data-composer-tab="preview"
                aria-selected="{{ $activeTab === 'preview' ? 'true' : 'false' }}"
                class="inline-flex h-7 cursor-pointer items-center rounded-(--blog-radius-control) px-2.5 text-xs font-medium transition-colors {{ $activeTab === 'preview' ? 'bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs' : 'text-(--blog-muted) hover:text-(--blog-text)' }}"
            >
                {{ __('blog-livewire::blog.composer.tab_preview') }}
            </button>
        </div>
    </div>

    <div class="rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) overflow-hidden">
        <div class="flex flex-wrap items-center gap-1 border-b border-(--blog-border) bg-(--blog-surface-subtle) px-2.5 py-2">
            @foreach ($toolbarButtons as $item)
                <button
                    type="button"
                    data-composer-action="{{ $item['key'] }}"
                    title="{{ __("blog-livewire::blog.composer.toolbar.{$item['key']}") }}"
                    class="inline-flex h-7 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) px-2 text-xs font-medium text-(--blog-text) hover:border-(--blog-accent) hover:text-(--blog-accent) transition-colors"
                >
                    {{ $item['text'] }}
                </button>
            @endforeach

            @if ($canUploadImages && $uploadModel !== null)
                <button
                    type="button"
                    data-composer-upload-trigger
                    class="ml-auto inline-flex h-7 cursor-pointer items-center gap-1 rounded-(--blog-radius-control) border border-(--blog-accent) bg-(--blog-surface) px-2.5 text-xs font-medium text-(--blog-accent) hover:bg-[color-mix(in_srgb,var(--blog-accent)_10%,transparent)] transition-colors"
                >
                    {{ __('blog-livewire::blog.composer.upload_image') }}
                </button>
                <input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    wire:model="{{ $uploadModel }}"
                    data-composer-file-input
                    class="sr-only"
                >
            @endif
        </div>

        <div data-composer-dropzone class="{{ $activeTab === 'preview' ? 'hidden' : '' }}">
            <textarea
                wire:model="{{ $bodyModel }}"
                data-composer-textarea
                rows="{{ $rows }}"
                placeholder="{{ $placeholder }}"
                class="w-full resize-y border-0 bg-(--blog-surface) p-3 font-(family-name:--blog-font-mono) text-sm text-(--blog-text) placeholder:text-(--blog-muted) focus:outline-none"
            ></textarea>
            @if ($canUploadImages && $uploadModel !== null)
                <p class="border-t border-(--blog-border) bg-(--blog-surface-subtle)/60 px-3 py-1.5 text-xs text-(--blog-muted)">
                    {{ __('blog-livewire::blog.composer.upload_hint') }}
                </p>
            @endif
        </div>

        @if ($activeTab === 'preview')
            <div data-composer-preview class="min-h-48 p-4 studeo-blog-prose break-words">
                @if (trim((string) $previewHtml) === '')
                    <p class="text-sm text-(--blog-muted)">{{ __('blog-livewire::blog.composer.empty_preview') }}</p>
                @else
                    {!! $previewHtml !!}
                @endif
            </div>
        @endif
    </div>

    @if ($uploadError !== null)
        <p data-composer-upload-error class="text-xs font-medium text-(--blog-danger)">{{ $uploadError }}</p>
    @endif

    @if ($bodyError !== null && $bodyError !== '')
        <p data-composer-body-error class="text-xs font-medium text-(--blog-danger)">{{ $bodyError }}</p>
    @endif
</div>
