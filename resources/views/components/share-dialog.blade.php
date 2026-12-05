@props(['shareCard'])
@php
    $targetBadge = $shareCard['targetType'] === 'comment'
        ? __('blog-livewire::blog.share.target_comment')
        : __('blog-livewire::blog.share.target_post');
@endphp
<div
    wire:keydown.escape.window="closeShare"
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
>
    <div
        wire:click="closeShare"
        aria-hidden="true"
        class="fixed inset-0 bg-black/55 backdrop-blur-xs"
    ></div>
    <div
        role="dialog"
        aria-modal="true"
        aria-labelledby="blog-share-dialog-title"
        data-blog-share-dialog
        class="relative z-10 w-full max-w-lg rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-5 sm:p-6 shadow-xl space-y-4"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="space-y-1">
                <x-studeo::badge variant="accent" size="sm">{{ $targetBadge }}</x-studeo::badge>
                <x-studeo::heading :level="2" size="lg" id="blog-share-dialog-title">
                    {{ __('blog-livewire::blog.share.title') }}
                </x-studeo::heading>
            </div>
            <x-studeo::button
                type="button"
                variant="ghost"
                size="sm"
                wire:click="closeShare"
                data-blog-share-close
                :aria-label="__('blog-livewire::blog.share.close')"
            >
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </x-studeo::button>
        </div>

        @if ($shareCard['isPublic'])
            <div class="rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface-subtle) p-4 space-y-2.5">
                @if ($shareCard['imageUrl'] !== null)
                    <img
                        src="{{ $shareCard['imageUrl'] }}"
                        alt="{{ $shareCard['imageAlt'] ?? $shareCard['title'] ?? '' }}"
                        class="w-full rounded-(--blog-radius-control) border border-(--blog-border) object-cover"
                    >
                @endif
                @if ($shareCard['eyebrow'] !== null)
                    <p class="text-xs font-semibold uppercase tracking-wider text-(--blog-accent)">{{ $shareCard['eyebrow'] }}</p>
                @endif
                @if ($shareCard['title'] !== null)
                    <p class="text-base font-semibold text-(--blog-text) break-words">{{ $shareCard['title'] }}</p>
                @endif
                @if ($shareCard['excerpt'] !== null && $shareCard['excerpt'] !== '')
                    <p class="text-sm leading-relaxed text-(--blog-muted) break-words">{{ $shareCard['excerpt'] }}</p>
                @endif
                @if ($shareCard['authorName'] !== null || $shareCard['tags'] !== [])
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs text-(--blog-muted)">
                        @if ($shareCard['authorName'] !== null)
                            <span>
                                <strong class="font-medium text-(--blog-text)">{{ $shareCard['authorName'] }}</strong>
                                @if ($shareCard['authorHandle'] !== null)
                                    <span>{{ '@'.$shareCard['authorHandle'] }}</span>
                                @endif
                            </span>
                        @endif
                        @if ($shareCard['tags'] !== [])
                            <div class="flex flex-wrap gap-1">
                                @foreach ($shareCard['tags'] as $tagName)
                                    <span class="rounded-full border border-(--blog-border) bg-(--blog-surface) px-2 py-0.5">#{{ $tagName }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @else
            <x-studeo::alert variant="info">
                {{ __('blog-livewire::blog.share.private_notice') }}
            </x-studeo::alert>
        @endif

        <div class="space-y-1.5">
            <label for="blog-share-url-input" class="block text-xs font-medium text-(--blog-muted)">
                {{ __('blog-livewire::blog.share.url_label') }}
            </label>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <input
                    id="blog-share-url-input"
                    data-blog-share-url-input
                    type="url"
                    readonly
                    value="{{ $shareCard['shareUrl'] }}"
                    class="h-9 min-w-0 flex-1 rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) px-3 font-(family-name:--blog-font-mono) text-xs text-(--blog-text) focus:border-(--blog-accent) focus:outline-none"
                >
                <x-studeo::button
                    type="button"
                    variant="primary"
                    size="md"
                    data-blog-copy="#blog-share-url-input"
                    data-blog-copy-share-url
                >
                    <span data-blog-copy-default class="inline-flex items-center gap-1.5">
                        <x-blog-livewire::icon name="link" class="size-4" />
                        <span>{{ __('blog-livewire::blog.share.copy_link') }}</span>
                    </span>
                    <span data-blog-copy-done class="hidden items-center gap-1.5">
                        <x-blog-livewire::icon name="check" class="size-4" />
                        <span>{{ __('blog-livewire::blog.share.copied') }}</span>
                    </span>
                </x-studeo::button>
            </div>
        </div>
    </div>
</div>
