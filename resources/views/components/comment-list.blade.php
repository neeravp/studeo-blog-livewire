@props(['comments' => []])
@if ($comments === [])
    <x-blog-livewire::empty-state
        :title="__('blog-livewire::blog.post.no_comments_title')"
        :description="__('blog-livewire::blog.post.no_comments_description')"
    />
@else
    <ul class="space-y-3">
        @foreach ($comments as $comment)
            <li
                id="{{ $comment['domId'] }}"
                data-blog-comment="{{ $comment['id'] }}"
                data-highlighted="{{ $comment['highlighted'] ? 'true' : 'false' }}"
                data-viewer-vote="{{ $comment['viewerVote'] ?? '' }}"
                data-viewer-bookmarked="{{ $comment['viewerBookmarked'] ? 'true' : 'false' }}"
                class="studeo-blog-anchor-target rounded-(--blog-radius-container) border bg-(--blog-surface) p-4 sm:p-5 shadow-xs space-y-3 {{ $comment['highlighted'] ? 'border-(--blog-accent) ring-1 ring-[color-mix(in_srgb,var(--blog-accent)_25%,transparent)]' : 'border-(--blog-border)' }}"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-(--blog-muted)">
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <x-studeo::avatar :name="$comment['author']['name']" :src="$comment['author']['avatarUrl']" size="xs" />
                        <span class="truncate font-semibold text-(--blog-text)">{{ $comment['author']['name'] }}</span>
                        @if ($comment['author']['username'] !== null)
                            <span>{{ '@'.$comment['author']['username'] }}</span>
                        @endif
                        @if ($comment['createdAtHuman'] !== '')
                            <span aria-hidden="true">·</span>
                            <time datetime="{{ $comment['createdAtIso'] }}">{{ $comment['createdAtHuman'] }}</time>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <span
                            class="inline-flex h-7 items-center gap-1 rounded-(--blog-radius-control) border px-2 tabular-nums {{ $comment['viewerVote'] === 'like' ? 'border-(--blog-accent) bg-[color-mix(in_srgb,var(--blog-accent)_12%,transparent)] font-semibold text-(--blog-accent)' : ($comment['viewerVote'] === 'dislike' ? 'border-(--blog-danger) bg-[color-mix(in_srgb,var(--blog-danger)_12%,transparent)] font-semibold text-(--blog-danger)' : 'border-(--blog-border) bg-(--blog-surface-subtle)') }}"
                        >
                            <span>{{ $comment['score'] }}</span>
                            <span>{{ __('blog-livewire::blog.metrics.votes') }}</span>
                        </span>
                        @if ($comment['viewerBookmarked'])
                            <span
                                aria-label="{{ __('blog-livewire::blog.post.viewer_bookmarked') }}"
                                title="{{ __('blog-livewire::blog.post.viewer_bookmarked') }}"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-(--blog-radius-control) border border-(--blog-accent) bg-[color-mix(in_srgb,var(--blog-accent)_10%,transparent)] text-(--blog-accent)"
                            >
                                <x-blog-livewire::icon name="bookmark-solid" class="size-3.5" />
                            </span>
                        @endif
                    </div>
                </div>

                <div class="studeo-blog-prose-inline break-words text-sm">
                    {!! $comment['bodyHtml'] !!}
                </div>

                <div class="flex flex-wrap items-center justify-end gap-1.5 border-t border-(--blog-border)/70 pt-2.5 text-xs">
                    <a
                        href="#{{ $comment['domId'] }}"
                        data-blog-comment-permalink="{{ $comment['id'] }}"
                        aria-label="{{ __('blog-livewire::blog.post.comment_permalink') }}"
                        title="{{ __('blog-livewire::blog.post.comment_permalink') }}"
                        data-blog-tooltip="{{ __('blog-livewire::blog.post.comment_permalink') }}"
                        class="studeo-blog-icon-btn inline-flex h-7 w-7 items-center justify-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent) transition-colors"
                    >
                        <x-blog-livewire::icon name="hashtag" class="size-3.5" />
                    </a>
                    <button
                        type="button"
                        data-blog-copy
                        data-blog-copy-value="{{ $comment['shareUrl'] }}"
                        aria-label="{{ __('blog-livewire::blog.post.copy_comment_link') }}"
                        title="{{ __('blog-livewire::blog.post.copy_comment_link') }}"
                        data-blog-tooltip="{{ __('blog-livewire::blog.share.copy_link') }}"
                        data-blog-tooltip-copied="{{ __('blog-livewire::blog.share.copied') }}"
                        data-blog-copied-label="{{ __('blog-livewire::blog.share.copied') }}"
                        class="studeo-blog-icon-btn inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent) transition-colors"
                    >
                        <span data-blog-copy-default class="inline-flex items-center justify-center">
                            <x-blog-livewire::icon name="link" class="size-3.5" />
                        </span>
                        <span data-blog-copy-done class="hidden items-center justify-center text-(--blog-success)">
                            <x-blog-livewire::icon name="check" class="size-3.5" />
                        </span>
                    </button>
                    <button
                        type="button"
                        wire:click="openShare('comment', {{ $comment['id'] }})"
                        data-blog-share-trigger="comment-{{ $comment['id'] }}"
                        aria-label="{{ __('blog-livewire::blog.post.share_comment') }}"
                        title="{{ __('blog-livewire::blog.post.share_comment') }}"
                        data-blog-tooltip="{{ __('blog-livewire::blog.share.button') }}"
                        class="studeo-blog-icon-btn inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent) transition-colors"
                    >
                        <x-blog-livewire::icon name="share" class="size-3.5" />
                    </button>
                </div>
            </li>
        @endforeach
    </ul>
@endif
