<div>
    @php
        $breadcrumbs = [
            ['label' => __('blog-livewire::blog.breadcrumbs.blog'), 'url' => $navigation['indexUrl']],
            ['label' => __('blog-livewire::blog.create.title'), 'url' => null],
        ];
        $submitLabel = match (true) {
            $canPublish && $publishMode === 'publish' => __('blog-livewire::blog.create.submit_publish'),
            $canPublish && $publishMode === 'schedule' => __('blog-livewire::blog.create.submit_schedule'),
            default => __('blog-livewire::blog.create.submit_draft'),
        };
        $categoryOptions = array_map(
            static fn (array $categoryOption): array => ['value' => $categoryOption['id'], 'label' => $categoryOption['name']],
            $categories,
        );
    @endphp
    <x-blog-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="space-y-1 border-b border-(--blog-border) pb-4">
            <x-studeo::heading :level="1" size="xl" class="tracking-tight">{{ __('blog-livewire::blog.create.title') }}</x-studeo::heading>
            <p class="text-sm sm:text-base text-(--blog-muted)">{{ __('blog-livewire::blog.create.subtitle') }}</p>
        </div>

        @if ($formError !== null)
            <x-studeo::alert variant="danger" data-blog-form-error>{{ $formError }}</x-studeo::alert>
        @endif

        <x-studeo::card>
            <form wire:submit="save" data-blog-post-form class="space-y-6">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-studeo::select
                        id="blog-create-category"
                        wire:model="categoryId"
                        data-blog-post-category
                        :label="__('blog-livewire::blog.create.category_label')"
                        :placeholder="__('blog-livewire::blog.create.category_placeholder')"
                        :options="$categoryOptions"
                        :value="$categoryId === '' ? null : $categoryId"
                        :error="$errors->first('categoryId')"
                    />

                    <div class="space-y-1.5">
                        <label for="blog-create-slug" class="block text-sm font-medium text-(--blog-text)">
                            {{ __('blog-livewire::blog.create.slug_label') }}
                        </label>
                        <input
                            id="blog-create-slug"
                            type="text"
                            wire:model="slug"
                            data-blog-post-slug
                            placeholder="{{ __('blog-livewire::blog.create.slug_placeholder') }}"
                            class="h-10 w-full rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) px-3 text-sm text-(--blog-text) placeholder:text-(--blog-muted) focus:border-(--blog-accent) focus:outline-none"
                        >
                        @error('slug')
                            <p class="text-xs font-medium text-(--blog-danger)">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="blog-create-title" class="block text-sm font-medium text-(--blog-text)">
                        {{ __('blog-livewire::blog.create.title_label') }}
                    </label>
                    <input
                        id="blog-create-title"
                        type="text"
                        wire:model="title"
                        data-blog-post-title
                        placeholder="{{ __('blog-livewire::blog.create.title_placeholder') }}"
                        class="h-10 w-full rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) px-3 text-sm text-(--blog-text) placeholder:text-(--blog-muted) focus:border-(--blog-accent) focus:outline-none"
                    >
                    @error('title')
                        <p class="text-xs font-medium text-(--blog-danger)">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="blog-create-excerpt" class="block text-sm font-medium text-(--blog-text)">
                        {{ __('blog-livewire::blog.create.excerpt_label') }}
                    </label>
                    <textarea
                        id="blog-create-excerpt"
                        rows="2"
                        wire:model="excerpt"
                        data-blog-post-excerpt
                        placeholder="{{ __('blog-livewire::blog.create.excerpt_placeholder') }}"
                        class="w-full rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) p-3 text-sm text-(--blog-text) placeholder:text-(--blog-muted) focus:border-(--blog-accent) focus:outline-none"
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
                    :placeholder="__('blog-livewire::blog.composer.body_placeholder')"
                    body-model="body"
                    :active-tab="$composerTab"
                    :preview-html="$previewHtml"
                    :can-upload-images="$canUploadImages"
                    upload-model="imageUpload"
                    :upload-error="$uploadError"
                    :body-error="$errors->first('body')"
                />

                <div class="space-y-2.5">
                    <label for="blog-create-tags" class="block text-sm font-medium text-(--blog-text)">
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
                        id="blog-create-tags"
                        type="text"
                        wire:model="tagsInput"
                        data-blog-tags-input
                        placeholder="{{ __('blog-livewire::blog.create.tags_placeholder') }}"
                        class="h-10 w-full rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) px-3 text-sm text-(--blog-text) placeholder:text-(--blog-muted) focus:border-(--blog-accent) focus:outline-none"
                    >
                </div>

                @if ($canPublish)
                    <div class="space-y-3 rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface-subtle)/40 p-4">
                        <p class="text-sm font-medium text-(--blog-text)">{{ __('blog-livewire::blog.create.publish_options_label') }}</p>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            @foreach (['draft', 'publish', 'schedule'] as $modeOption)
                                <label
                                    data-blog-publish-mode="{{ $modeOption }}"
                                    class="flex cursor-pointer items-center gap-2 rounded-(--blog-radius-control) border px-3 py-2 text-sm {{ $publishMode === $modeOption ? 'border-(--blog-accent) bg-[color-mix(in_srgb,var(--blog-accent)_8%,var(--blog-surface))] font-medium text-(--blog-text)' : 'border-(--blog-border) bg-(--blog-surface) text-(--blog-muted)' }}"
                                >
                                    <input
                                        type="radio"
                                        name="publishMode"
                                        wire:model.live="publishMode"
                                        value="{{ $modeOption }}"
                                    >
                                    <span>{{ __("blog-livewire::blog.create.modes.{$modeOption}") }}</span>
                                </label>
                            @endforeach
                        </div>

                        @if ($publishMode === 'schedule')
                            <div class="space-y-1.5 pt-1">
                                <label for="blog-create-published-at" class="block text-sm font-medium text-(--blog-text)">
                                    {{ __('blog-livewire::blog.create.schedule_at_label') }}
                                </label>
                                <input
                                    id="blog-create-published-at"
                                    type="datetime-local"
                                    wire:model="publishedAt"
                                    data-blog-scheduled-at-input
                                    class="h-10 w-full max-w-xs rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) px-3 text-sm text-(--blog-text) focus:border-(--blog-accent) focus:outline-none"
                                >
                                @error('publishedAt')
                                    <p class="text-xs font-medium text-(--blog-danger)">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif
                    </div>
                @else
                    <x-studeo::alert variant="info" data-blog-draft-only-notice>
                        {{ __('blog-livewire::blog.create.draft_only_notice') }}
                    </x-studeo::alert>
                @endif

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-(--blog-border) pt-4">
                    <x-studeo::link variant="subtle" :href="$navigation['indexUrl']">{{ __('blog-livewire::blog.create.cancel') }}</x-studeo::link>
                    <x-studeo::button type="submit" variant="primary" data-blog-submit-post>
                        {{ $submitLabel }}
                    </x-studeo::button>
                </div>
            </form>
        </x-studeo::card>
    </x-blog-livewire::shell>
</div>
