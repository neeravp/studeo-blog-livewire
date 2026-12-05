<div>
    @php
        $breadcrumbs = [
            ['label' => __('blog-livewire::blog.breadcrumbs.blog'), 'url' => $navigation['indexUrl']],
            ['label' => __('blog-livewire::blog.nav.drafts'), 'url' => null],
        ];
    @endphp
    <x-blog-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-(--blog-border) pb-5">
            <div class="space-y-1">
                <x-studeo::heading :level="1" size="xl" class="tracking-tight">{{ __('blog-livewire::blog.drafts.title') }}</x-studeo::heading>
                <p class="text-sm sm:text-base text-(--blog-muted)">{{ __('blog-livewire::blog.drafts.subtitle') }}</p>
            </div>

            @if ($canWritePost)
                <x-studeo::link variant="button" :href="\Studeo\Blog\Screens::pathFor('post.create')" data-blog-write-link>
                    {{ __('blog-livewire::blog.nav.write') }}
                </x-studeo::link>
            @endif
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-1 shadow-xs" role="tablist">
                @foreach (\Studeo\BlogLivewire\Support\BlogDraftsPresenter::STATES as $stateOption)
                    @php
                        $isActiveState = $state === $stateOption;
                    @endphp
                    <button
                        type="button"
                        role="tab"
                        wire:click="selectState('{{ $stateOption }}')"
                        data-blog-draft-state="{{ $stateOption }}"
                        aria-selected="{{ $isActiveState ? 'true' : 'false' }}"
                        class="inline-flex h-8 cursor-pointer items-center rounded-(--blog-radius-control) px-3 text-xs sm:text-sm font-medium transition-colors {{ $isActiveState ? 'bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs' : 'text-(--blog-muted) hover:text-(--blog-text)' }}"
                    >
                        {{ __("blog-livewire::blog.drafts.states.{$stateOption}") }}
                    </button>
                @endforeach
            </div>

            @if ($canViewEditorialQueue)
                <div class="inline-flex rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-1 shadow-xs" role="group">
                    @foreach (\Studeo\BlogLivewire\Support\BlogDraftsPresenter::SCOPES as $scopeOption)
                        @php
                            $isActiveScope = $scope === $scopeOption;
                        @endphp
                        <button
                            type="button"
                            wire:click="selectScope('{{ $scopeOption }}')"
                            data-blog-draft-scope="{{ $scopeOption }}"
                            aria-pressed="{{ $isActiveScope ? 'true' : 'false' }}"
                            class="inline-flex h-8 cursor-pointer items-center rounded-(--blog-radius-control) px-3 text-xs sm:text-sm font-medium transition-colors {{ $isActiveScope ? 'bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs' : 'text-(--blog-muted) hover:text-(--blog-text)' }}"
                        >
                            {{ __("blog-livewire::blog.drafts.scopes.{$scopeOption}") }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($actionError !== null)
            <x-studeo::alert variant="danger" data-blog-action-error>{{ $actionError }}</x-studeo::alert>
        @endif

        @if ($actionNotice !== null)
            <x-studeo::alert variant="success" data-blog-action-notice>{{ $actionNotice }}</x-studeo::alert>
        @endif

        @if ($drafts['items'] === [])
            <x-blog-livewire::empty-state
                :title="__('blog-livewire::blog.drafts.empty_title')"
                :description="__('blog-livewire::blog.drafts.empty_description')"
            />
        @else
            <x-studeo::card>
                <div class="overflow-x-auto">
                    <table data-blog-drafts-table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-(--blog-border) text-xs font-semibold uppercase tracking-wide text-(--blog-muted)">
                                <th class="py-2.5 pr-4">{{ __('blog-livewire::blog.drafts.columns.title') }}</th>
                                @if ($scope === 'all')
                                    <th class="py-2.5 pr-4">{{ __('blog-livewire::blog.drafts.columns.author') }}</th>
                                @endif
                                <th class="py-2.5 pr-4">{{ __('blog-livewire::blog.drafts.columns.status') }}</th>
                                <th class="py-2.5 pr-4">{{ __('blog-livewire::blog.drafts.columns.updated') }}</th>
                                <th class="py-2.5 text-right">{{ __('blog-livewire::blog.drafts.columns.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($drafts['items'] as $row)
                                <tr
                                    data-blog-draft-row="{{ $row['id'] }}"
                                    class="border-b border-(--blog-border) last:border-b-0 odd:bg-(--blog-surface) even:bg-(--blog-surface-subtle)/60"
                                >
                                    <td class="py-3 pr-4">
                                        <div class="space-y-0.5">
                                            @if ($row['editUrl'] !== null)
                                                <a href="{{ $row['editUrl'] }}" class="font-medium text-(--blog-text) hover:text-(--blog-accent)">
                                                    {{ $row['title'] }}
                                                </a>
                                            @else
                                                <span class="font-medium text-(--blog-text)">{{ $row['title'] }}</span>
                                            @endif
                                            @if ($row['categoryName'] !== null)
                                                <p class="text-xs text-(--blog-muted)">{{ $row['categoryName'] }}</p>
                                            @endif
                                        </div>
                                    </td>
                                    @if ($scope === 'all')
                                        <td class="py-3 pr-4 text-xs text-(--blog-muted) whitespace-nowrap">
                                            <span class="font-medium text-(--blog-text)">{{ $row['author']['name'] }}</span>
                                            @if ($row['author']['username'] !== null)
                                                <span>{{ '@'.$row['author']['username'] }}</span>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="py-3 pr-4 whitespace-nowrap">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-studeo::badge :variant="$row['editorialState'] === 'published' ? 'success' : ($row['editorialState'] === 'scheduled' ? 'accent' : 'neutral')" size="sm">
                                                {{ $row['editorialLabel'] }}
                                            </x-studeo::badge>
                                            @if ($row['moderationStatus'] !== 'active')
                                                <x-studeo::badge variant="warning" size="sm">
                                                    {{ $row['moderationLabel'] }}
                                                </x-studeo::badge>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3 pr-4 text-xs text-(--blog-muted) whitespace-nowrap">
                                        @if ($row['timestampHuman'] !== '')
                                            <time datetime="{{ $row['timestampIso'] }}">{{ $row['timestampHuman'] }}</time>
                                        @endif
                                    </td>
                                    <td class="py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            @if ($row['editUrl'] !== null)
                                                <x-studeo::link variant="button" :href="$row['editUrl']" data-blog-draft-edit="{{ $row['id'] }}">
                                                    {{ __('blog-livewire::blog.drafts.actions.edit') }}
                                                </x-studeo::link>
                                            @endif
                                            @if ($row['showUrl'] !== null)
                                                <x-studeo::link variant="subtle" :href="$row['showUrl']">
                                                    {{ __('blog-livewire::blog.drafts.actions.view') }}
                                                </x-studeo::link>
                                            @endif
                                            @if ($row['canPublishNow'])
                                                <x-studeo::button
                                                    type="button"
                                                    variant="primary"
                                                    size="sm"
                                                    wire:click="publishPost({{ $row['id'] }})"
                                                    data-blog-draft-publish="{{ $row['id'] }}"
                                                >
                                                    {{ __('blog-livewire::blog.drafts.actions.publish') }}
                                                </x-studeo::button>
                                            @endif
                                            @if ($row['canUnpublish'])
                                                <x-studeo::button
                                                    type="button"
                                                    variant="secondary"
                                                    size="sm"
                                                    wire:click="unpublishPost({{ $row['id'] }})"
                                                    data-blog-draft-unpublish="{{ $row['id'] }}"
                                                >
                                                    {{ __('blog-livewire::blog.drafts.actions.unpublish') }}
                                                </x-studeo::button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-studeo::card>

            <x-blog-livewire::pagination :pagination="$drafts['pagination']" />
        @endif
    </x-blog-livewire::shell>
</div>
