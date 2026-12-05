<div>
    @php
        $breadcrumbs = [
            ['label' => __('blog-livewire::blog.breadcrumbs.blog'), 'url' => $navigation['indexUrl']],
            ...($post['draftsUrl'] !== null ? [['label' => __('blog-livewire::blog.nav.drafts'), 'url' => $post['draftsUrl']]] : []),
            ['label' => __('blog-livewire::blog.edit.title'), 'url' => null],
        ];
        $categoryOptions = array_map(
            static fn (array $categoryOption): array => ['value' => $categoryOption['id'], 'label' => $categoryOption['name']],
            $categories,
        );
    @endphp
    <x-blog-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-(--blog-border) pb-4">
            <div class="space-y-1">
                <x-studeo::heading :level="1" size="xl" class="tracking-tight">{{ __('blog-livewire::blog.edit.title') }}</x-studeo::heading>
                <p class="text-sm sm:text-base text-(--blog-muted)">{{ __('blog-livewire::blog.edit.subtitle') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($post['canPin'] || $post['canLock'] || $post['canEnable'])
                    <div data-blog-post-mod-controls class="inline-flex flex-wrap items-center gap-1.5">
                        @if ($post['canPin'])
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
                        @if ($post['canLock'])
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
                        @if ($post['canEnable'])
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
                    </div>
                @endif
                @if ($post['showUrl'] !== null)
                    <x-studeo::link variant="button" :href="$post['showUrl']" data-blog-view-post>
                        {{ __('blog-livewire::blog.edit.view_article') }}
                    </x-studeo::link>
                @endif
                @if ($post['draftsUrl'] !== null)
                    <x-studeo::link variant="subtle" :href="$post['draftsUrl']" data-blog-back-drafts>
                        {{ __('blog-livewire::blog.edit.back_to_drafts') }}
                    </x-studeo::link>
                @endif
            </div>
        </div>

        @if (! $post['isPublic'])
            <x-studeo::alert variant="info" data-blog-nonpublic-notice>
                {{ __('blog-livewire::blog.edit.non_public_notice', ['editorial' => $post['editorialState'], 'moderation' => $post['moderationStatus']]) }}
            </x-studeo::alert>
        @endif

        @if ($formError !== null)
            <x-studeo::alert variant="danger" data-blog-form-error>{{ $formError }}</x-studeo::alert>
        @endif

        <x-studeo::card>
            <form wire:submit="save" data-blog-post-form class="space-y-6">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-studeo::select
                        id="blog-edit-category"
                        wire:model="categoryId"
                        data-blog-post-category
                        :label="__('blog-livewire::blog.create.category_label')"
                        :options="$categoryOptions"
                        :value="$categoryId === '' ? null : $categoryId"
                        :error="$errors->first('categoryId')"
                    />

                    <div class="space-y-1.5">
                        <label for="blog-edit-slug" class="block text-sm font-medium text-(--blog-text)">
                            {{ __('blog-livewire::blog.create.slug_label') }}
                        </label>
                        <input
                            id="blog-edit-slug"
                            type="text"
                            wire:model="slug"
                            data-blog-post-slug
                            class="h-10 w-full rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) px-3 text-sm text-(--blog-text) focus:border-(--blog-accent) focus:outline-none"
                        >
                        @error('slug')
                            <p class="text-xs font-medium text-(--blog-danger)">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="blog-edit-title" class="block text-sm font-medium text-(--blog-text)">
                        {{ __('blog-livewire::blog.create.title_label') }}
                    </label>
                    <input
                        id="blog-edit-title"
                        type="text"
                        wire:model="title"
                        data-blog-post-title
                        class="h-10 w-full rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) px-3 text-sm text-(--blog-text) focus:border-(--blog-accent) focus:outline-none"
                    >
                    @error('title')
                        <p class="text-xs font-medium text-(--blog-danger)">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="blog-edit-excerpt" class="block text-sm font-medium text-(--blog-text)">
                        {{ __('blog-livewire::blog.create.excerpt_label') }}
                    </label>
                    <textarea
                        id="blog-edit-excerpt"
                        rows="2"
                        wire:model="excerpt"
                        data-blog-post-excerpt
                        class="w-full rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) p-3 text-sm text-(--blog-text) focus:border-(--blog-accent) focus:outline-none"
                    ></textarea>
                    @error('excerpt')
                        <p class="text-xs font-medium text-(--blog-danger)">{{ $message }}</p>
                    @enderror
                </div>

                <x-blog-livewire::featured-image-field
                    :image-url="$featuredImageUrl"
                    :image-srcset="$featuredImageSrcset"
                    :featured-image-id="$featuredImageId"
                    :cover-error="$coverError"
                    :can-upload="$canUploadImages"
                />

                <x-blog-livewire::markdown-composer
                    body-model="body"
                    :active-tab="$composerTab"
                    :preview-html="$previewHtml"
                    :can-upload-images="$canUploadImages"
                    upload-model="imageUpload"
                    :upload-error="$uploadError"
                    :body-error="$errors->first('body')"
                />

                <div class="space-y-2.5">
                    <label for="blog-edit-tags" class="block text-sm font-medium text-(--blog-text)">
                        {{ __('blog-livewire::blog.create.tags_label') }}
                    </label>
                    @if ($tagSuggestions !== [])
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($tagSuggestions as $suggestion)
                                @php
                                    $isSelected = in_array($suggestion['name'], $selectedTags, true);
                                @endphp
                                <button
                                    type="button"
                                    wire:click="toggleTag({{ \Illuminate\Support\Js::from($suggestion['name']) }})"
                                    data-blog-tag-toggle="{{ $suggestion['name'] }}"
                                    aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                    class="inline-flex cursor-pointer items-center rounded-full border px-2.5 py-0.5 text-xs font-medium transition-colors {{ $isSelected ? 'border-(--blog-accent) bg-(--blog-accent) text-(--blog-accent-foreground)' : 'border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-accent)' }}"
                                >
                                    #{{ $suggestion['name'] }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <input
                        id="blog-edit-tags"
                        type="text"
                        wire:model="tagsInput"
                        data-blog-tags-input
                        placeholder="{{ __('blog-livewire::blog.create.tags_placeholder') }}"
                        class="h-10 w-full rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) px-3 text-sm text-(--blog-text) placeholder:text-(--blog-muted) focus:border-(--blog-accent) focus:outline-none"
                    >
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-(--blog-border) pt-4">
                    <x-studeo::button type="submit" variant="primary" data-blog-submit-post>
                        {{ __('blog-livewire::blog.edit.save') }}
                    </x-studeo::button>
                </div>
            </form>
        </x-studeo::card>

        @if ($post['canPublish'])
            <x-studeo::card>
                <div class="space-y-4">
                    <x-studeo::heading :level="2" size="md">{{ __('blog-livewire::blog.edit.lifecycle_heading') }}</x-studeo::heading>

                    <div class="flex flex-wrap items-end gap-4">
                        @if ($post['editorialState'] !== 'published')
                            <x-studeo::button type="button" variant="primary" wire:click="publishNow" data-blog-publish-now>
                                {{ __('blog-livewire::blog.edit.publish_now') }}
                            </x-studeo::button>
                        @endif

                        @if ($post['editorialState'] !== 'draft')
                            <x-studeo::button type="button" variant="secondary" wire:click="unpublishPost" data-blog-unpublish>
                                {{ __('blog-livewire::blog.edit.unpublish') }}
                            </x-studeo::button>
                        @endif

                        <form wire:submit="schedulePost" class="flex flex-wrap items-end gap-2">
                            <div class="space-y-1">
                                <label for="blog-edit-schedule" class="block text-xs font-medium text-(--blog-muted)">
                                    {{ __('blog-livewire::blog.edit.schedule_label') }}
                                </label>
                                <input
                                    id="blog-edit-schedule"
                                    type="datetime-local"
                                    wire:model="scheduledAt"
                                    data-blog-schedule-input
                                    class="h-9 rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) px-3 text-sm text-(--blog-text) focus:border-(--blog-accent) focus:outline-none"
                                >
                                @error('scheduledAt')
                                    <p class="text-xs font-medium text-(--blog-danger)">{{ $message }}</p>
                                @enderror
                            </div>
                            <x-studeo::button type="submit" variant="secondary" data-blog-schedule-submit>
                                {{ $post['editorialState'] === 'scheduled' ? __('blog-livewire::blog.edit.reschedule_submit') : __('blog-livewire::blog.edit.schedule_submit') }}
                            </x-studeo::button>
                        </form>
                    </div>
                </div>
            </x-studeo::card>
        @endif

        @if ($post['canDelete'])
            <x-studeo::card>
                <div class="flex flex-wrap items-center justify-between gap-4" data-blog-confirm-group>
                    <div class="space-y-0.5">
                        <x-studeo::heading :level="2" size="md">{{ __('blog-livewire::blog.edit.danger_heading') }}</x-studeo::heading>
                        <p class="text-sm text-(--blog-muted)">{{ __('blog-livewire::blog.edit.danger_description') }}</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <x-studeo::button type="button" variant="danger" data-blog-confirm-arm>
                            {{ __('blog-livewire::blog.edit.delete_arm') }}
                        </x-studeo::button>

                        <div data-blog-confirm-panel class="hidden flex flex-wrap items-center gap-2">
                            <span class="text-xs font-medium text-(--blog-danger)">{{ __('blog-livewire::blog.edit.delete_confirm_prompt') }}</span>
                            <x-studeo::button type="button" variant="secondary" size="sm" data-blog-confirm-cancel>
                                {{ __('blog-livewire::blog.edit.delete_cancel') }}
                            </x-studeo::button>
                            <x-studeo::button type="button" variant="danger" size="sm" wire:click="deletePost" data-blog-confirm-submit>
                                {{ __('blog-livewire::blog.edit.delete_confirm') }}
                            </x-studeo::button>
                        </div>
                    </div>
                </div>
            </x-studeo::card>
        @endif
    </x-blog-livewire::shell>
</div>
