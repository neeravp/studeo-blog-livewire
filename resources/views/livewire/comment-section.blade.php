<div class="space-y-4">
    @if ($actionError !== null)
        <x-studeo::alert variant="danger" data-blog-comment-error>{{ $actionError }}</x-studeo::alert>
    @endif

    @if ($actionNotice !== null)
        <x-studeo::alert variant="success" data-blog-comment-notice>{{ $actionNotice }}</x-studeo::alert>
    @endif

    @if ($comments === [])
        <x-blog-livewire::empty-state
            :title="__('blog-livewire::blog.post.no_comments_title')"
            :description="__('blog-livewire::blog.post.no_comments_description')"
        />
    @else
        <ul class="space-y-3">
            @foreach ($comments as $comment)
                @php
                    $commentBookmarkLabel = $comment['viewerBookmarked']
                        ? __('blog-livewire::blog.post.remove_bookmark')
                        : __('blog-livewire::blog.post.bookmark_comment');
                @endphp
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
                            @if ($comment['abilities']['canVote'])
                                <button
                                    type="button"
                                    wire:click="toggleReaction({{ $comment['id'] }}, 'like')"
                                    data-blog-comment-like="{{ $comment['id'] }}"
                                    aria-pressed="{{ $comment['viewerVote'] === 'like' ? 'true' : 'false' }}"
                                    aria-label="{{ __('blog-livewire::blog.post.like_comment') }}"
                                    title="{{ __('blog-livewire::blog.post.like_comment') }}"
                                    data-blog-tooltip="{{ __('blog-livewire::blog.post.vote_like') }}"
                                    class="studeo-blog-icon-btn inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border transition-colors {{ $comment['viewerVote'] === 'like' ? 'border-(--blog-accent) bg-[color-mix(in_srgb,var(--blog-accent)_12%,transparent)] text-(--blog-accent)' : 'border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent)' }}"
                                >
                                    <x-blog-livewire::icon :name="$comment['viewerVote'] === 'like' ? 'hand-thumb-up-solid' : 'hand-thumb-up'" class="size-3.5" />
                                </button>
                            @endif

                            <span
                                data-blog-comment-score="{{ $comment['id'] }}"
                                class="inline-flex h-7 items-center gap-1 rounded-(--blog-radius-control) border px-2 tabular-nums {{ $comment['viewerVote'] === 'like' ? 'border-(--blog-accent) bg-[color-mix(in_srgb,var(--blog-accent)_12%,transparent)] font-semibold text-(--blog-accent)' : ($comment['viewerVote'] === 'dislike' ? 'border-(--blog-danger) bg-[color-mix(in_srgb,var(--blog-danger)_12%,transparent)] font-semibold text-(--blog-danger)' : 'border-(--blog-border) bg-(--blog-surface-subtle)') }}"
                            >
                                <span>{{ $comment['score'] }}</span>
                                <span>{{ __('blog-livewire::blog.metrics.votes') }}</span>
                            </span>

                            @if ($comment['abilities']['canVote'])
                                <button
                                    type="button"
                                    wire:click="toggleReaction({{ $comment['id'] }}, 'dislike')"
                                    data-blog-comment-dislike="{{ $comment['id'] }}"
                                    aria-pressed="{{ $comment['viewerVote'] === 'dislike' ? 'true' : 'false' }}"
                                    aria-label="{{ __('blog-livewire::blog.post.dislike_comment') }}"
                                    title="{{ __('blog-livewire::blog.post.dislike_comment') }}"
                                    data-blog-tooltip="{{ __('blog-livewire::blog.post.vote_dislike') }}"
                                    class="studeo-blog-icon-btn inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border transition-colors {{ $comment['viewerVote'] === 'dislike' ? 'border-(--blog-danger) bg-[color-mix(in_srgb,var(--blog-danger)_12%,transparent)] text-(--blog-danger)' : 'border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-danger) hover:text-(--blog-danger)' }}"
                                >
                                    <x-blog-livewire::icon :name="$comment['viewerVote'] === 'dislike' ? 'hand-thumb-down-solid' : 'hand-thumb-down'" class="size-3.5" />
                                </button>
                            @endif

                            @if ($comment['abilities']['canBookmark'])
                                <button
                                    type="button"
                                    wire:click="toggleReaction({{ $comment['id'] }}, 'bookmark')"
                                    data-blog-comment-bookmark="{{ $comment['id'] }}"
                                    aria-pressed="{{ $comment['viewerBookmarked'] ? 'true' : 'false' }}"
                                    aria-label="{{ $commentBookmarkLabel }}"
                                    title="{{ $commentBookmarkLabel }}"
                                    data-blog-tooltip="{{ $comment['viewerBookmarked'] ? __('blog-livewire::blog.post.bookmarked') : __('blog-livewire::blog.post.bookmark') }}"
                                    class="studeo-blog-icon-btn inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border transition-colors {{ $comment['viewerBookmarked'] ? 'border-(--blog-accent) bg-[color-mix(in_srgb,var(--blog-accent)_10%,transparent)] text-(--blog-accent)' : 'border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent)' }}"
                                >
                                    <x-blog-livewire::icon :name="$comment['viewerBookmarked'] ? 'bookmark-solid' : 'bookmark'" class="size-3.5" />
                                </button>
                            @elseif ($comment['viewerBookmarked'])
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

                    @if ($editingCommentId === $comment['id'])
                        <form wire:submit="saveEdit" data-blog-comment-edit-form="{{ $comment['id'] }}" class="space-y-2.5">
                            <textarea
                                wire:model="editBody"
                                rows="3"
                                data-blog-comment-edit-input="{{ $comment['id'] }}"
                                class="w-full rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) p-2.5 text-sm text-(--blog-text) focus:border-(--blog-accent) focus:outline-none"
                            ></textarea>
                            @error('editBody')
                                <p class="text-xs font-medium text-(--blog-danger)">{{ $message }}</p>
                            @enderror
                            <div class="flex flex-wrap justify-end gap-2">
                                <x-studeo::button type="button" variant="secondary" size="sm" wire:click="cancelEdit">
                                    {{ __('blog-livewire::blog.post.comment_cancel') }}
                                </x-studeo::button>
                                <x-studeo::button type="submit" variant="primary" size="sm" data-blog-comment-edit-save="{{ $comment['id'] }}">
                                    {{ __('blog-livewire::blog.post.comment_save') }}
                                </x-studeo::button>
                            </div>
                        </form>
                    @else
                        <div class="studeo-blog-prose-inline break-words text-sm">
                            {!! $comment['bodyHtml'] !!}
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-end gap-1.5 border-t border-(--blog-border)/70 pt-2.5 text-xs">
                        @if ($comment['abilities']['canUpdate'])
                            <button
                                type="button"
                                wire:click="startEdit({{ $comment['id'] }}, {{ \Illuminate\Support\Js::from($comment['body']) }})"
                                data-blog-comment-edit="{{ $comment['id'] }}"
                                aria-label="{{ __('blog-livewire::blog.post.edit_comment') }}"
                                title="{{ __('blog-livewire::blog.post.edit_comment') }}"
                                data-blog-tooltip="{{ __('blog-livewire::blog.post.comment_edit') }}"
                                class="studeo-blog-icon-btn inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent) transition-colors"
                            >
                                <x-blog-livewire::icon name="pencil-square" class="size-3.5" />
                            </button>
                        @endif

                        @if ($comment['abilities']['canDelete'])
                            <div class="inline-flex items-center gap-1" data-blog-confirm-group>
                                <button
                                    type="button"
                                    data-blog-confirm-arm
                                    data-blog-comment-delete-arm="{{ $comment['id'] }}"
                                    aria-label="{{ __('blog-livewire::blog.post.delete_comment') }}"
                                    title="{{ __('blog-livewire::blog.post.delete_comment') }}"
                                    data-blog-tooltip="{{ __('blog-livewire::blog.post.comment_delete') }}"
                                    class="studeo-blog-icon-btn inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-danger) hover:border-(--blog-danger) transition-colors"
                                >
                                    <x-blog-livewire::icon name="trash" class="size-3.5" />
                                </button>
                                <span data-blog-confirm-panel class="hidden inline-flex items-center gap-1">
                                    <button
                                        type="button"
                                        data-blog-confirm-cancel
                                        class="inline-flex cursor-pointer items-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) px-2 py-1 font-medium text-(--blog-muted)"
                                    >
                                        {{ __('blog-livewire::blog.post.comment_cancel') }}
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="deleteComment({{ $comment['id'] }})"
                                        data-blog-comment-delete="{{ $comment['id'] }}"
                                        class="inline-flex cursor-pointer items-center rounded-(--blog-radius-control) bg-(--blog-danger) px-2 py-1 font-medium text-white"
                                    >
                                        {{ __('blog-livewire::blog.post.comment_confirm_delete') }}
                                    </button>
                                </span>
                            </div>
                        @endif

                        @if ($comment['abilities']['canFlag'])
                            <button
                                type="button"
                                wire:click="openFlag({{ $comment['id'] }})"
                                data-blog-flag-trigger="comment-{{ $comment['id'] }}"
                                aria-label="{{ __('blog-livewire::blog.post.report_comment') }}"
                                title="{{ __('blog-livewire::blog.post.report_comment') }}"
                                data-blog-tooltip="{{ __('blog-livewire::blog.post.flag') }}"
                                class="studeo-blog-icon-btn inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-danger) hover:text-(--blog-danger) transition-colors"
                            >
                                <x-blog-livewire::icon name="flag" class="size-3.5" />
                            </button>
                        @endif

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
                            wire:click="openShare({{ $comment['id'] }})"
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

    @if ($isLocked)
        <p class="text-xs text-(--blog-muted)">{{ __('blog-livewire::blog.post.locked_comment_notice') }}</p>
    @elseif ($canCreate)
        <x-studeo::card>
            <form wire:submit="createComment" data-blog-comment-form class="space-y-3">
                <label for="blog-new-comment" class="block text-sm font-medium text-(--blog-text)">
                    {{ __('blog-livewire::blog.post.comment_label') }}
                </label>
                <textarea
                    id="blog-new-comment"
                    wire:model="newBody"
                    rows="3"
                    data-blog-comment-input
                    placeholder="{{ __('blog-livewire::blog.post.comment_placeholder') }}"
                    class="w-full rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) p-3 text-sm text-(--blog-text) placeholder:text-(--blog-muted) focus:border-(--blog-accent) focus:outline-none"
                ></textarea>
                @error('newBody')
                    <p class="text-xs font-medium text-(--blog-danger)">{{ $message }}</p>
                @enderror
                <div class="flex justify-end">
                    <x-studeo::button type="submit" variant="primary" size="sm" data-blog-comment-submit>
                        {{ __('blog-livewire::blog.post.comment_submit') }}
                    </x-studeo::button>
                </div>
            </form>
        </x-studeo::card>
    @endif
</div>
