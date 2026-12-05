<div>
    @php
        $breadcrumbs = [
            ['label' => __('blog-livewire::blog.breadcrumbs.blog'), 'url' => $navigation['indexUrl']],
            ['label' => __('blog-livewire::blog.breadcrumbs.categories_manage'), 'url' => null],
        ];
    @endphp

    <x-blog-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="space-y-6">
            <div class="space-y-1 border-b border-(--blog-border) pb-5">
                <x-studeo::heading :level="1" size="xl">{{ __('blog-livewire::blog.categories_manage.title') }}</x-studeo::heading>
                <x-studeo::text class="text-sm text-(--blog-muted)">{{ __('blog-livewire::blog.categories_manage.subtitle') }}</x-studeo::text>
            </div>

            @if ($actionError !== null)
                <x-studeo::alert variant="danger" data-blog-action-error>{{ $actionError }}</x-studeo::alert>
            @endif

            @if ($statusMessage !== null)
                <x-studeo::alert variant="success" data-blog-status-banner>{{ $statusMessage }}</x-studeo::alert>
            @endif

            @if ($canSubmitForm)
                <x-studeo::card>
                    <x-slot:header>
                        <x-studeo::heading :level="2" size="sm">
                            {{ $editingId !== null ? __('blog-livewire::blog.categories_manage.edit_heading') : __('blog-livewire::blog.categories_manage.create_heading') }}
                        </x-studeo::heading>
                    </x-slot:header>

                    <form wire:submit="saveCategory" data-blog-category-form class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <x-studeo::input
                            id="blog-category-name"
                            wire:model="name"
                            name="name"
                            :label="__('blog-livewire::blog.categories_manage.name_label')"
                            :placeholder="__('blog-livewire::blog.categories_manage.name_placeholder')"
                            :error="$errors->first('name')"
                        />
                        <x-studeo::input
                            id="blog-category-slug"
                            wire:model="slug"
                            name="slug"
                            :label="__('blog-livewire::blog.categories_manage.slug_label')"
                            :placeholder="__('blog-livewire::blog.categories_manage.slug_placeholder')"
                            :hint="__('blog-livewire::blog.categories_manage.slug_hint')"
                            :error="$errors->first('slug')"
                        />
                        <x-studeo::input
                            id="blog-category-description"
                            wire:model="description"
                            name="description"
                            :label="__('blog-livewire::blog.categories_manage.description_label')"
                            :placeholder="__('blog-livewire::blog.categories_manage.description_placeholder')"
                            :error="$errors->first('description')"
                        />
                        <x-studeo::input
                            id="blog-category-order"
                            wire:model="order"
                            type="number"
                            name="order"
                            :label="__('blog-livewire::blog.categories_manage.order_label')"
                            :error="$errors->first('order')"
                        />

                        <div class="sm:col-span-2 flex flex-wrap items-center justify-end gap-2">
                            @if ($editingId !== null)
                                <x-studeo::button type="button" variant="secondary" size="sm" wire:click="cancelEdit" data-blog-category-cancel>
                                    {{ __('blog-livewire::blog.categories_manage.cancel_edit') }}
                                </x-studeo::button>
                            @endif
                            <x-studeo::button type="submit" variant="primary" size="sm" data-blog-category-submit>
                                {{ $editingId !== null ? __('blog-livewire::blog.categories_manage.update_submit') : __('blog-livewire::blog.categories_manage.create_submit') }}
                            </x-studeo::button>
                        </div>
                    </form>
                </x-studeo::card>
            @endif

            @if ($categories === [])
                <x-blog-livewire::empty-state
                    :title="__('blog-livewire::blog.categories_manage.empty_title')"
                    :description="__('blog-livewire::blog.categories_manage.empty_description')"
                />
            @else
                <x-studeo::card>
                    <div class="overflow-x-auto">
                        <table data-blog-categories-table class="w-full min-w-[44rem] text-left text-sm">
                            <thead>
                                <tr class="border-b border-(--blog-border) text-xs uppercase tracking-wide text-(--blog-muted)">
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.categories_manage.columns.name') }}</th>
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.categories_manage.columns.order') }}</th>
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.categories_manage.columns.posts') }}</th>
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.categories_manage.columns.state') }}</th>
                                    <th class="py-2.5 font-semibold text-right">{{ __('blog-livewire::blog.categories_manage.columns.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($categories as $category)
                                    <tr
                                        wire:key="category-row-{{ $category['id'] }}"
                                        data-blog-category-row="{{ $category['id'] }}"
                                        class="border-b border-(--blog-border) align-top odd:bg-(--blog-surface) even:bg-(--blog-surface-subtle)/60"
                                    >
                                        <td class="py-3 pr-4 space-y-0.5">
                                            <div class="flex flex-wrap items-center gap-2">
                                                @if ($category['url'] !== null)
                                                    <a href="{{ $category['url'] }}" class="font-semibold text-(--blog-text) hover:text-(--blog-accent) transition-colors">
                                                        {{ $category['name'] }}
                                                    </a>
                                                @else
                                                    <span class="font-semibold text-(--blog-text)">{{ $category['name'] }}</span>
                                                @endif
                                                <span class="text-xs font-mono text-(--blog-muted)">/{{ $category['slug'] }}</span>
                                            </div>
                                            @if ($category['description'] !== null && $category['description'] !== '')
                                                <p class="text-xs text-(--blog-muted)">{{ $category['description'] }}</p>
                                            @endif
                                        </td>
                                        <td class="py-3 pr-4 tabular-nums text-(--blog-muted)">{{ $category['order'] }}</td>
                                        <td class="py-3 pr-4 tabular-nums font-medium">{{ $category['postsCount'] }}</td>
                                        <td class="py-3 pr-4 whitespace-nowrap">
                                            <div class="inline-flex flex-wrap items-center gap-1.5">
                                                <x-studeo::badge :variant="$category['isEnabled'] ? 'success' : 'neutral'" size="sm">
                                                    {{ $category['isEnabled'] ? __('blog-livewire::blog.categories_manage.enabled') : __('blog-livewire::blog.categories_manage.disabled') }}
                                                </x-studeo::badge>
                                                @if ($category['isPinned'])
                                                    <x-studeo::badge variant="accent" size="sm">{{ __('blog-livewire::blog.categories_manage.pinned') }}</x-studeo::badge>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                @if ($category['canUpdate'])
                                                    <x-studeo::button
                                                        type="button"
                                                        variant="secondary"
                                                        size="sm"
                                                        wire:click="startEdit({{ $category['id'] }})"
                                                        data-blog-category-edit="{{ $category['id'] }}"
                                                    >
                                                        {{ __('blog-livewire::blog.categories_manage.edit') }}
                                                    </x-studeo::button>
                                                @endif
                                                @if ($category['canPin'])
                                                    <x-studeo::button
                                                        type="button"
                                                        variant="secondary"
                                                        size="sm"
                                                        wire:click="togglePin({{ $category['id'] }})"
                                                        data-blog-category-pin="{{ $category['id'] }}"
                                                    >
                                                        {{ $category['isPinned'] ? __('blog-livewire::blog.categories_manage.unpin') : __('blog-livewire::blog.categories_manage.pin') }}
                                                    </x-studeo::button>
                                                @endif
                                                @if ($category['canEnable'])
                                                    <x-studeo::button
                                                        type="button"
                                                        variant="secondary"
                                                        size="sm"
                                                        wire:click="toggleEnabled({{ $category['id'] }})"
                                                        data-blog-category-enable="{{ $category['id'] }}"
                                                    >
                                                        {{ $category['isEnabled'] ? __('blog-livewire::blog.categories_manage.disable') : __('blog-livewire::blog.categories_manage.enable') }}
                                                    </x-studeo::button>
                                                @endif
                                                @if ($category['canDelete'])
                                                    <div data-blog-confirm-group class="inline-flex items-center gap-1">
                                                        <x-studeo::button
                                                            type="button"
                                                            variant="danger"
                                                            size="sm"
                                                            data-blog-confirm-arm
                                                            data-blog-category-delete="{{ $category['id'] }}"
                                                        >
                                                            {{ __('blog-livewire::blog.categories_manage.delete') }}
                                                        </x-studeo::button>
                                                        <div data-blog-confirm-panel class="hidden">
                                                            <div class="inline-flex items-center gap-1">
                                                                <x-studeo::button
                                                                    type="button"
                                                                    variant="danger"
                                                                    size="sm"
                                                                    wire:click="deleteCategory({{ $category['id'] }})"
                                                                    data-blog-confirm-category-delete="{{ $category['id'] }}"
                                                                >
                                                                    {{ __('blog-livewire::blog.categories_manage.confirm_delete') }}
                                                                </x-studeo::button>
                                                                <x-studeo::button type="button" variant="secondary" size="sm" data-blog-confirm-cancel>
                                                                    {{ __('blog-livewire::blog.post.comment_cancel') }}
                                                                </x-studeo::button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-studeo::card>
            @endif
        </div>
    </x-blog-livewire::shell>
</div>
