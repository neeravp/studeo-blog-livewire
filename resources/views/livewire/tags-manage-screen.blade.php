<div>
    @php
        $breadcrumbs = [
            ['label' => __('blog-livewire::blog.breadcrumbs.blog'), 'url' => $navigation['indexUrl']],
            ['label' => __('blog-livewire::blog.breadcrumbs.tags_manage'), 'url' => null],
        ];
    @endphp

    <x-blog-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="space-y-6">
            <div class="space-y-1 border-b border-(--blog-border) pb-5">
                <x-studeo::heading :level="1" size="xl">{{ __('blog-livewire::blog.tags_manage.title') }}</x-studeo::heading>
                <x-studeo::text class="text-sm text-(--blog-muted)">{{ __('blog-livewire::blog.tags_manage.subtitle') }}</x-studeo::text>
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
                            {{ $editingId !== null ? __('blog-livewire::blog.tags_manage.edit_heading') : __('blog-livewire::blog.tags_manage.create_heading') }}
                        </x-studeo::heading>
                    </x-slot:header>

                    <form wire:submit="saveTag" data-blog-tag-form class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <x-studeo::input
                            id="blog-tag-name"
                            wire:model="name"
                            name="name"
                            :label="__('blog-livewire::blog.tags_manage.name_label')"
                            :placeholder="__('blog-livewire::blog.tags_manage.name_placeholder')"
                            :error="$errors->first('name')"
                        />
                        <x-studeo::input
                            id="blog-tag-slug"
                            wire:model="slug"
                            name="slug"
                            :label="__('blog-livewire::blog.tags_manage.slug_label')"
                            :placeholder="__('blog-livewire::blog.tags_manage.slug_placeholder')"
                            :hint="__('blog-livewire::blog.tags_manage.slug_hint')"
                            :error="$errors->first('slug')"
                        />

                        <div class="sm:col-span-2 flex flex-wrap items-center justify-end gap-2">
                            @if ($editingId !== null)
                                <x-studeo::button type="button" variant="secondary" size="sm" wire:click="cancelEdit" data-blog-tag-cancel>
                                    {{ __('blog-livewire::blog.tags_manage.cancel_edit') }}
                                </x-studeo::button>
                            @endif
                            <x-studeo::button type="submit" variant="primary" size="sm" data-blog-tag-submit>
                                {{ $editingId !== null ? __('blog-livewire::blog.tags_manage.update_submit') : __('blog-livewire::blog.tags_manage.create_submit') }}
                            </x-studeo::button>
                        </div>
                    </form>
                </x-studeo::card>
            @endif

            @if ($tags['items'] === [])
                <x-blog-livewire::empty-state
                    :title="__('blog-livewire::blog.tags_manage.empty_title')"
                    :description="__('blog-livewire::blog.tags_manage.empty_description')"
                />
            @else
                <x-studeo::card>
                    <div class="overflow-x-auto">
                        <table data-blog-tags-table class="w-full min-w-[36rem] text-left text-sm">
                            <thead>
                                <tr class="border-b border-(--blog-border) text-xs uppercase tracking-wide text-(--blog-muted)">
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.tags_manage.columns.name') }}</th>
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.tags_manage.columns.slug') }}</th>
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.tags_manage.columns.posts') }}</th>
                                    <th class="py-2.5 font-semibold text-right">{{ __('blog-livewire::blog.tags_manage.columns.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($tags['items'] as $tag)
                                    <tr
                                        wire:key="tag-row-{{ $tag['id'] }}"
                                        data-blog-tag-row="{{ $tag['id'] }}"
                                        class="border-b border-(--blog-border) odd:bg-(--blog-surface) even:bg-(--blog-surface-subtle)/60"
                                    >
                                        <td class="py-3 pr-4">
                                            <a href="{{ $tag['url'] }}" class="font-semibold text-(--blog-text) hover:text-(--blog-accent) transition-colors">
                                                #{{ $tag['name'] }}
                                            </a>
                                        </td>
                                        <td class="py-3 pr-4 font-mono text-xs text-(--blog-muted)">{{ $tag['slug'] }}</td>
                                        <td class="py-3 pr-4 tabular-nums font-medium">{{ $tag['postsCount'] }}</td>
                                        <td class="py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                @if ($tag['canUpdate'])
                                                    <x-studeo::button
                                                        type="button"
                                                        variant="secondary"
                                                        size="sm"
                                                        wire:click="startEdit({{ $tag['id'] }})"
                                                        data-blog-tag-edit="{{ $tag['id'] }}"
                                                    >
                                                        {{ __('blog-livewire::blog.tags_manage.edit') }}
                                                    </x-studeo::button>
                                                @endif
                                                @if ($tag['canDelete'])
                                                    <div data-blog-confirm-group class="inline-flex items-center gap-1">
                                                        <x-studeo::button
                                                            type="button"
                                                            variant="danger"
                                                            size="sm"
                                                            data-blog-confirm-arm
                                                            data-blog-tag-delete="{{ $tag['id'] }}"
                                                        >
                                                            {{ __('blog-livewire::blog.tags_manage.delete') }}
                                                        </x-studeo::button>
                                                        <div data-blog-confirm-panel class="hidden">
                                                            <div class="inline-flex items-center gap-1">
                                                                <x-studeo::button
                                                                    type="button"
                                                                    variant="danger"
                                                                    size="sm"
                                                                    wire:click="deleteTag({{ $tag['id'] }})"
                                                                    data-blog-confirm-tag-delete="{{ $tag['id'] }}"
                                                                >
                                                                    {{ __('blog-livewire::blog.tags_manage.confirm_delete') }}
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

                <x-blog-livewire::pagination :pagination="$tags['pagination']" />
            @endif
        </div>
    </x-blog-livewire::shell>
</div>
