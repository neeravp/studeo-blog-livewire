<div>
    @php
        $shell = $navigation['shell'] ?? [];
        $breadcrumbs = [
            ['label' => __('blog-livewire::blog.breadcrumbs.blog'), 'url' => $navigation['indexUrl']],
            ['label' => $post['categoryName'], 'url' => $post['categoryUrl']],
            ['label' => $post['title'], 'url' => null],
        ];
        $postBookmarkLabel = $post['viewerBookmarked']
            ? __('blog-livewire::blog.post.remove_bookmark')
            : __('blog-livewire::blog.post.bookmark_article');
    @endphp
    <x-blog-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    @if ($post['isPinned'])
                        <x-studeo::badge variant="accent" size="sm">{{ __('blog-livewire::blog.badges.pinned') }}</x-studeo::badge>
                    @endif
                    @if ($post['isLocked'])
                        <x-studeo::badge variant="warning" size="sm">{{ __('blog-livewire::blog.badges.locked') }}</x-studeo::badge>
                    @endif
                    @if (! $post['isEnabled'])
                        <x-studeo::badge variant="neutral" size="sm">{{ __('blog-livewire::blog.badges.disabled') }}</x-studeo::badge>
                    @endif
                    <a
                        href="{{ $post['categoryUrl'] }}"
                        class="inline-flex items-center rounded-full border border-(--blog-border) bg-(--blog-surface-subtle) px-2.5 py-0.5 text-xs font-medium text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent) transition-colors"
                    >
                        {{ $post['categoryName'] }}
                    </a>
                    <span
                        data-blog-reading-time
                        class="inline-flex items-center rounded-full bg-(--blog-surface-subtle) px-2.5 py-0.5 text-xs font-medium tabular-nums text-(--blog-muted)"
                    >
                        {{ __('blog-livewire::blog.metrics.reading_time', ['minutes' => $post['readingTimeMinutes']]) }}
                    </span>
                </div>

                @if ($post['abilities']['canPin'] || $post['abilities']['canLock'] || $post['abilities']['canEnable'] || $post['abilities']['canPublish'] || $post['editUrl'] !== null)
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($post['abilities']['canPin'] || $post['abilities']['canLock'] || $post['abilities']['canEnable'] || $post['abilities']['canPublish'])
                            <div data-blog-post-mod-controls class="inline-flex flex-wrap items-center gap-1.5">
                                @if ($post['abilities']['canPin'])
                                    <x-studeo::button
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        wire:click="toggleState('pin')"
                                        data-blog-toggle-pin
                                    >
                                        {{ $post['isPinned'] ? __('blog-livewire::blog.post.unpin') : __('blog-livewire::blog.post.pin') }}
                                    </x-studeo::button>
                                @endif
                                @if ($post['abilities']['canLock'])
                                    <x-studeo::button
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        wire:click="toggleState('lock')"
                                        data-blog-toggle-lock
                                    >
                                        {{ $post['isLocked'] ? __('blog-livewire::blog.post.unlock') : __('blog-livewire::blog.post.lock') }}
                                    </x-studeo::button>
                                @endif
                                @if ($post['abilities']['canEnable'])
                                    <x-studeo::button
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        wire:click="toggleState('enable')"
                                        data-blog-toggle-enable
                                    >
                                        {{ $post['isEnabled'] ? __('blog-livewire::blog.post.disable') : __('blog-livewire::blog.post.enable') }}
                                    </x-studeo::button>
                                @endif
                                @if ($post['abilities']['canPublish'])
                                    <x-studeo::button
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        wire:click="unpublishPost"
                                        data-blog-unpublish
                                    >
                                        {{ __('blog-livewire::blog.post.unpublish') }}
                                    </x-studeo::button>
                                @endif
                            </div>
                        @endif
                        @if ($post['editUrl'] !== null)
                            <x-studeo::link variant="button" :href="$post['editUrl']" data-blog-edit-post>{{ __('blog-livewire::blog.post.edit') }}</x-studeo::link>
                        @endif
                    </div>
                @endif
            </div>

            <x-studeo::heading :level="1" size="xl" class="tracking-tight break-words">
                {{ $post['title'] }}
            </x-studeo::heading>

            @if ($post['excerpt'] !== null)
                <p data-blog-post-excerpt class="text-base leading-relaxed text-(--blog-muted) break-words">
                    {{ $post['excerpt'] }}
                </p>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 text-xs sm:text-sm text-(--blog-muted)">
                <div class="flex flex-wrap items-center gap-3 tabular-nums">
                    @if ($post['publishedAtHuman'] !== '')
                        <time datetime="{{ $post['publishedAtIso'] }}">
                            {{ __('blog-livewire::blog.post.published', ['time' => $post['publishedAtHuman']]) }}
                        </time>
                        <span aria-hidden="true">·</span>
                    @endif
                    <span data-blog-post-views>{{ __('blog-livewire::blog.post.views_label', ['count' => $post['viewsCount']]) }}</span>
                    <span aria-hidden="true">·</span>
                    <span>{{ trans_choice('blog-livewire::blog.post.comments_heading', $post['commentsCount'], ['count' => $post['commentsCount']]) }}</span>
                </div>

                @if ($post['tags'] !== [])
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach ($post['tags'] as $tag)
                            <a
                                href="{{ $tag['url'] }}"
                                class="inline-flex items-center rounded-full border border-(--blog-border) bg-(--blog-surface-subtle) px-2.5 py-0.5 text-xs font-medium text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent) transition-colors"
                            >
                                #{{ $tag['name'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if ($post['isLocked'])
            <x-studeo::alert variant="warning">
                {{ __('blog-livewire::blog.post.locked_notice') }}
            </x-studeo::alert>
        @endif

        @if ($actionError !== null)
            <x-studeo::alert variant="danger" data-blog-action-error>{{ $actionError }}</x-studeo::alert>
        @endif

        @if ($actionNotice !== null)
            <x-studeo::alert variant="success" data-blog-action-notice>{{ $actionNotice }}</x-studeo::alert>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            <section class="space-y-6 lg:col-span-8 min-w-0">
                <article
                    id="{{ $post['domId'] }}"
                    data-blog-post
                    data-viewer-vote="{{ $post['viewerVote'] ?? '' }}"
                    data-viewer-bookmarked="{{ $post['viewerBookmarked'] ? 'true' : 'false' }}"
                    class="rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-5 sm:p-7 shadow-xs space-y-6"
                >
                    @if ($post['featuredImageUrl'] !== null)
                        <figure class="overflow-hidden rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle)">
                            <img
                                data-blog-featured-image
                                src="{{ $post['featuredImageUrl'] }}"
                                @if ($post['featuredImageSrcset'] !== null) srcset="{{ $post['featuredImageSrcset'] }}" @endif
                                alt="{{ $post['title'] }}"
                                class="max-h-96 w-full object-cover"
                            >
                        </figure>
                    @endif

                    <div class="studeo-blog-prose min-w-0 overflow-x-auto break-words">
                        {!! $post['bodyHtml'] !!}
                    </div>

                    <div
                        data-blog-post-actions
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-(--blog-border) pt-4"
                    >
                        <div class="flex flex-wrap items-center gap-2 text-xs tabular-nums">
                            @if ($post['abilities']['canVote'])
                                <button
                                    type="button"
                                    wire:click="toggleReaction('post', {{ $post['id'] }}, 'like')"
                                    data-blog-post-like
                                    aria-pressed="{{ $post['viewerVote'] === 'like' ? 'true' : 'false' }}"
                                    aria-label="{{ __('blog-livewire::blog.post.like_article') }}"
                                    title="{{ __('blog-livewire::blog.post.like_article') }}"
                                    data-blog-tooltip="{{ __('blog-livewire::blog.post.like_article') }}"
                                    class="studeo-blog-icon-btn inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border transition-colors {{ $post['viewerVote'] === 'like' ? 'border-(--blog-accent) bg-[color-mix(in_srgb,var(--blog-accent)_12%,transparent)] text-(--blog-accent)' : 'border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent)' }}"
                                >
                                    <x-blog-livewire::icon :name="$post['viewerVote'] === 'like' ? 'hand-thumb-up-solid' : 'hand-thumb-up'" class="size-4" />
                                </button>
                            @endif

                            <span
                                data-blog-score="{{ $post['score'] }}"
                                class="inline-flex h-8 items-center gap-1 rounded-(--blog-radius-control) border px-2.5 font-semibold {{ $post['viewerVote'] === 'like' ? 'border-(--blog-accent) bg-[color-mix(in_srgb,var(--blog-accent)_10%,transparent)] text-(--blog-accent)' : ($post['viewerVote'] === 'dislike' ? 'border-(--blog-danger) bg-[color-mix(in_srgb,var(--blog-danger)_10%,transparent)] text-(--blog-danger)' : 'border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-text)') }}"
                            >
                                <span>{{ $post['score'] }}</span>
                                <span class="font-normal text-(--blog-muted)">{{ __('blog-livewire::blog.metrics.votes') }}</span>
                            </span>

                            @if ($post['abilities']['canVote'])
                                <button
                                    type="button"
                                    wire:click="toggleReaction('post', {{ $post['id'] }}, 'dislike')"
                                    data-blog-post-dislike
                                    aria-pressed="{{ $post['viewerVote'] === 'dislike' ? 'true' : 'false' }}"
                                    aria-label="{{ __('blog-livewire::blog.post.dislike_article') }}"
                                    title="{{ __('blog-livewire::blog.post.dislike_article') }}"
                                    data-blog-tooltip="{{ __('blog-livewire::blog.post.dislike_article') }}"
                                    class="studeo-blog-icon-btn inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border transition-colors {{ $post['viewerVote'] === 'dislike' ? 'border-(--blog-danger) bg-[color-mix(in_srgb,var(--blog-danger)_12%,transparent)] text-(--blog-danger)' : 'border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-danger) hover:text-(--blog-danger)' }}"
                                >
                                    <x-blog-livewire::icon :name="$post['viewerVote'] === 'dislike' ? 'hand-thumb-down-solid' : 'hand-thumb-down'" class="size-4" />
                                </button>
                            @endif

                            @if ($post['abilities']['canBookmark'])
                                <button
                                    type="button"
                                    wire:click="toggleReaction('post', {{ $post['id'] }}, 'bookmark')"
                                    data-blog-post-bookmark
                                    aria-pressed="{{ $post['viewerBookmarked'] ? 'true' : 'false' }}"
                                    aria-label="{{ $postBookmarkLabel }}"
                                    title="{{ $postBookmarkLabel }}"
                                    data-blog-tooltip="{{ $postBookmarkLabel }}"
                                    class="studeo-blog-icon-btn inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-(--blog-radius-control) border px-2.5 font-medium transition-colors {{ $post['viewerBookmarked'] ? 'border-(--blog-accent) bg-[color-mix(in_srgb,var(--blog-accent)_10%,transparent)] text-(--blog-accent)' : 'border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent)' }}"
                                >
                                    <x-blog-livewire::icon :name="$post['viewerBookmarked'] ? 'bookmark-solid' : 'bookmark'" class="size-4" />
                                    <span class="font-semibold text-(--blog-text)">{{ $post['bookmarksCount'] }}</span>
                                </button>
                            @else
                                <span
                                    aria-label="{{ __('blog-livewire::blog.post.bookmarks_label') }}"
                                    class="inline-flex h-8 items-center gap-1.5 rounded-(--blog-radius-control) border px-2.5 {{ $post['viewerBookmarked'] ? 'border-(--blog-accent) bg-[color-mix(in_srgb,var(--blog-accent)_10%,transparent)] text-(--blog-accent)' : 'border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted)' }}"
                                >
                                    <x-blog-livewire::icon :name="$post['viewerBookmarked'] ? 'bookmark-solid' : 'bookmark'" class="size-4" />
                                    <span class="font-semibold text-(--blog-text)">{{ $post['bookmarksCount'] }}</span>
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                            <button
                                type="button"
                                data-blog-copy
                                data-blog-copy-value="{{ $post['shareUrl'] }}"
                                aria-label="{{ __('blog-livewire::blog.post.copy_article_link') }}"
                                title="{{ __('blog-livewire::blog.post.copy_article_link') }}"
                                data-blog-tooltip="{{ __('blog-livewire::blog.share.copy_link') }}"
                                data-blog-tooltip-copied="{{ __('blog-livewire::blog.share.copied') }}"
                                data-blog-copied-label="{{ __('blog-livewire::blog.share.copied') }}"
                                class="studeo-blog-icon-btn inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent) transition-colors"
                            >
                                <span data-blog-copy-default class="inline-flex items-center justify-center">
                                    <x-blog-livewire::icon name="link" class="size-4" />
                                </span>
                                <span data-blog-copy-done class="hidden items-center justify-center text-(--blog-success)">
                                    <x-blog-livewire::icon name="check" class="size-4" />
                                </span>
                            </button>

                            <button
                                type="button"
                                wire:click="openShare('post')"
                                data-blog-share-trigger="post"
                                aria-label="{{ __('blog-livewire::blog.post.share_article') }}"
                                title="{{ __('blog-livewire::blog.post.share_article') }}"
                                data-blog-tooltip="{{ __('blog-livewire::blog.share.button') }}"
                                class="studeo-blog-icon-btn inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent) transition-colors"
                            >
                                <x-blog-livewire::icon name="share" class="size-4" />
                            </button>

                            @if ($post['abilities']['canFlag'])
                                <button
                                    type="button"
                                    wire:click="openFlag('post', {{ $post['id'] }})"
                                    data-blog-flag-trigger="post"
                                    aria-label="{{ __('blog-livewire::blog.post.report_article') }}"
                                    title="{{ __('blog-livewire::blog.post.report_article') }}"
                                    data-blog-tooltip="{{ __('blog-livewire::blog.post.flag') }}"
                                    class="studeo-blog-icon-btn inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-danger) hover:text-(--blog-danger) transition-colors"
                                >
                                    <x-blog-livewire::icon name="flag" class="size-4" />
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) px-3.5 py-2.5 text-xs">
                        <x-studeo::avatar :name="$post['author']['name']" :src="$post['author']['avatarUrl']" size="sm" />
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-(--blog-text)">{{ $post['author']['name'] }}</p>
                            <div class="flex items-center gap-1.5 text-(--blog-muted)">
                                @if ($post['author']['username'] !== null)
                                    <span>{{ '@'.$post['author']['username'] }}</span>
                                @endif
                                @if ($post['publishedAtHuman'] !== '')
                                    <span aria-hidden="true">·</span>
                                    <time datetime="{{ $post['publishedAtIso'] }}">{{ $post['publishedAtHuman'] }}</time>
                                @endif
                            </div>
                        </div>
                    </div>
                </article>

                <div data-blog-comments-section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <x-studeo::heading :level="2" size="lg">
                            {{ trans_choice('blog-livewire::blog.post.comments_heading', count($comments), ['count' => count($comments)]) }}
                        </x-studeo::heading>

                        <div
                            class="inline-flex rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-1 shadow-xs"
                            role="group"
                            aria-label="{{ __('blog-livewire::blog.post.comment_sort_label') }}"
                        >
                            @foreach (\Studeo\BlogLivewire\Support\BlogListingQuery::COMMENT_SORTS as $sortOption)
                                @php
                                    $isSortActive = $commentSort === $sortOption;
                                @endphp
                                <button
                                    type="button"
                                    wire:click="selectCommentSort('{{ $sortOption }}')"
                                    data-blog-comment-sort="{{ $sortOption }}"
                                    aria-pressed="{{ $isSortActive ? 'true' : 'false' }}"
                                    class="inline-flex h-8 cursor-pointer items-center rounded-(--blog-radius-control) px-3 text-xs sm:text-sm font-medium transition-colors {{ $isSortActive ? 'bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs' : 'text-(--blog-muted) hover:text-(--blog-text)' }}"
                                >
                                    {{ __("blog-livewire::blog.post.comment_sorts.{$sortOption}") }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <livewire:blog-livewire.comment-section
                        :post-id="$post['id']"
                        :comments="$comments"
                        :can-create="$post['abilities']['canComment']"
                        :is-locked="$post['isLocked']"
                        :key="'comments-'.$post['id'].'-'.$commentSort"
                    />
                </div>
            </section>

            <div class="lg:col-span-4 min-w-0">
                <x-blog-livewire::post-sidebar
                    :post="$post"
                    :related-posts="$relatedPosts"
                    :sidebar-view="$shell['postSidebarView'] ?? null"
                />
            </div>
        </div>
    </x-blog-livewire::shell>

    @if ($shareOpen && $shareCard !== null)
        <x-blog-livewire::share-dialog :share-card="$shareCard" />
    @endif

    <livewire:blog-livewire.flag-modal />
</div>
