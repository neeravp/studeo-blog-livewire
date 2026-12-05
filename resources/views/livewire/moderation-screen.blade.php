<div>
    @php
        $breadcrumbs = [
            ['label' => __('blog-livewire::blog.breadcrumbs.blog'), 'url' => $navigation['indexUrl']],
            ['label' => __('blog-livewire::blog.breadcrumbs.moderation'), 'url' => null],
        ];
    @endphp

    <x-blog-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-(--blog-border) pb-5">
                <div class="space-y-1">
                    <x-studeo::heading :level="1" size="xl">{{ __('blog-livewire::blog.moderation.title') }}</x-studeo::heading>
                    <x-studeo::text class="text-sm text-(--blog-muted)">{{ __('blog-livewire::blog.moderation.subtitle') }}</x-studeo::text>
                </div>

                @if ($canViewQueue && $canSuspend)
                    <div class="inline-flex rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-1 shadow-xs" role="tablist">
                        <button
                            type="button"
                            role="tab"
                            wire:click="selectTab('queue')"
                            data-blog-moderation-tab="queue"
                            aria-selected="{{ $activeTab === 'queue' ? 'true' : 'false' }}"
                            class="inline-flex h-8 cursor-pointer items-center rounded-(--blog-radius-control) px-3 text-sm font-medium transition-colors {{ $activeTab === 'queue' ? 'bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs' : 'text-(--blog-muted) hover:text-(--blog-text)' }}"
                        >
                            {{ __('blog-livewire::blog.moderation.tabs.queue') }}
                        </button>
                        <button
                            type="button"
                            role="tab"
                            wire:click="selectTab('suspensions')"
                            data-blog-moderation-tab="suspensions"
                            aria-selected="{{ $activeTab === 'suspensions' ? 'true' : 'false' }}"
                            class="inline-flex h-8 cursor-pointer items-center rounded-(--blog-radius-control) px-3 text-sm font-medium transition-colors {{ $activeTab === 'suspensions' ? 'bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs' : 'text-(--blog-muted) hover:text-(--blog-text)' }}"
                        >
                            {{ __('blog-livewire::blog.moderation.tabs.suspensions') }}
                        </button>
                    </div>
                @endif
            </div>

            @if ($actionError !== null)
                <x-studeo::alert variant="danger" data-blog-action-error>{{ $actionError }}</x-studeo::alert>
            @endif

            @if ($statusMessage !== null)
                <x-studeo::alert variant="success" data-blog-status-banner>{{ $statusMessage }}</x-studeo::alert>
            @endif

            @if ($canViewQueue && $activeTab === 'queue')
                <div class="space-y-4">
                    @if (count($grantedTypes) > 1)
                        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('blog-livewire::blog.moderation.filter_label') }}">
                            <button
                                type="button"
                                wire:click="selectType('')"
                                data-blog-moderation-type=""
                                aria-pressed="{{ $activeTypeFilter === '' ? 'true' : 'false' }}"
                                class="inline-flex h-8 cursor-pointer items-center rounded-full border px-3.5 text-xs sm:text-sm font-medium transition-colors {{ $activeTypeFilter === '' ? 'border-(--blog-accent) bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs' : 'border-(--blog-border) bg-(--blog-surface) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-text)' }}"
                            >
                                {{ __('blog-livewire::blog.moderation.types.all') }}
                            </button>
                            @foreach ($grantedTypes as $typeOption)
                                <button
                                    type="button"
                                    wire:click="selectType('{{ $typeOption }}')"
                                    data-blog-moderation-type="{{ $typeOption }}"
                                    aria-pressed="{{ $activeTypeFilter === $typeOption ? 'true' : 'false' }}"
                                    class="inline-flex h-8 cursor-pointer items-center rounded-full border px-3.5 text-xs sm:text-sm font-medium transition-colors {{ $activeTypeFilter === $typeOption ? 'border-(--blog-accent) bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs' : 'border-(--blog-border) bg-(--blog-surface) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-text)' }}"
                                >
                                    {{ __("blog-livewire::blog.moderation.types.{$typeOption}") }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                    @if ($queue['items'] === [])
                        <x-blog-livewire::empty-state
                            :title="__('blog-livewire::blog.moderation.empty_queue_title')"
                            :description="__('blog-livewire::blog.moderation.empty_queue_description')"
                        />
                    @else
                        <x-studeo::card>
                            <div class="overflow-x-auto">
                                <table data-blog-moderation-table class="w-full min-w-[44rem] text-left text-sm">
                                    <thead>
                                        <tr class="border-b border-(--blog-border) text-xs uppercase tracking-wide text-(--blog-muted)">
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.moderation.columns.item') }}</th>
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.moderation.columns.content') }}</th>
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.moderation.columns.author') }}</th>
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.moderation.columns.status') }}</th>
                                            <th class="py-2.5 font-semibold text-right">{{ __('blog-livewire::blog.moderation.columns.actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($queue['items'] as $item)
                                            <tr
                                                wire:key="mod-row-{{ $item['key'] }}"
                                                data-blog-moderation-row="{{ $item['key'] }}"
                                                class="border-b border-(--blog-border) align-top odd:bg-(--blog-surface) even:bg-(--blog-surface-subtle)/60"
                                            >
                                                <td class="py-3 pr-4 space-y-1.5">
                                                    <x-studeo::badge variant="accent" size="sm">{{ $item['contentTypeLabel'] }}</x-studeo::badge>
                                                    @if ($item['targetUrl'] !== null)
                                                        <a href="{{ $item['targetUrl'] }}" class="block font-medium text-(--blog-text) hover:text-(--blog-accent) transition-colors">
                                                            {{ $item['postTitle'] }}
                                                        </a>
                                                    @else
                                                        <p class="font-medium text-(--blog-text)">{{ $item['postTitle'] }}</p>
                                                    @endif
                                                </td>
                                                <td class="py-3 pr-4 space-y-2 max-w-md">
                                                    <div class="{{ $item['isInline'] ? 'studeo-blog-prose-inline' : 'studeo-blog-prose' }} text-xs sm:text-sm break-words">
                                                        {!! $item['bodyHtml'] !!}
                                                    </div>
                                                    @if ($item['unresolvedFlagsCount'] > 0)
                                                        <div class="rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface-subtle) p-2.5 space-y-1.5 text-xs">
                                                            <p class="font-semibold text-(--blog-warning)">
                                                                {{ trans_choice('blog-livewire::blog.moderation.flags_label', $item['unresolvedFlagsCount'], ['count' => $item['unresolvedFlagsCount']]) }}
                                                            </p>
                                                            <ul class="space-y-1">
                                                                @foreach ($item['flags'] as $flag)
                                                                    <li class="text-(--blog-muted)">
                                                                        <span class="font-medium text-(--blog-text)">{{ $flag['reasonLabel'] }}</span>
                                                                        @if ($flag['notes'] !== null && $flag['notes'] !== '')
                                                                            <span>— {{ $flag['notes'] }}</span>
                                                                        @endif
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="py-3 pr-4 text-xs text-(--blog-muted) whitespace-nowrap">
                                                    <p class="font-medium text-(--blog-text)">{{ $item['author']['name'] }}</p>
                                                    @if ($item['author']['username'] !== null)
                                                        <p>{{ '@'.$item['author']['username'] }}</p>
                                                    @endif
                                                </td>
                                                <td class="py-3 pr-4 whitespace-nowrap">
                                                    <x-studeo::badge :variant="$item['statusVariant']" size="sm">{{ $item['statusLabel'] }}</x-studeo::badge>
                                                </td>
                                                <td class="py-3 text-right whitespace-nowrap">
                                                    @if ($item['canModerate'])
                                                        <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                            <x-studeo::button
                                                                type="button"
                                                                variant="primary"
                                                                size="sm"
                                                                wire:click="moderateItem('{{ $item['contentType'] }}', {{ $item['contentId'] }}, 'active')"
                                                                data-blog-moderate-action="active"
                                                            >
                                                                {{ __('blog-livewire::blog.moderation.approve') }}
                                                            </x-studeo::button>
                                                            <x-studeo::button
                                                                type="button"
                                                                variant="danger"
                                                                size="sm"
                                                                wire:click="moderateItem('{{ $item['contentType'] }}', {{ $item['contentId'] }}, 'spam')"
                                                                data-blog-moderate-action="spam"
                                                            >
                                                                {{ __('blog-livewire::blog.moderation.mark_spam') }}
                                                            </x-studeo::button>
                                                            <x-studeo::button
                                                                type="button"
                                                                variant="secondary"
                                                                size="sm"
                                                                wire:click="moderateItem('{{ $item['contentType'] }}', {{ $item['contentId'] }}, 'pending_moderation')"
                                                                data-blog-moderate-action="pending_moderation"
                                                            >
                                                                {{ __('blog-livewire::blog.moderation.hold') }}
                                                            </x-studeo::button>
                                                            <x-studeo::button
                                                                type="button"
                                                                variant="secondary"
                                                                size="sm"
                                                                wire:click="moderateItem('{{ $item['contentType'] }}', {{ $item['contentId'] }}, 'flagged')"
                                                                data-blog-moderate-action="flagged"
                                                            >
                                                                {{ __('blog-livewire::blog.moderation.flag') }}
                                                            </x-studeo::button>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </x-studeo::card>

                        <x-blog-livewire::pagination :pagination="$queue['pagination']" />
                    @endif
                </div>
            @endif

            @if ($canSuspend && $activeTab === 'suspensions' && $suspensions !== null)
                <div class="space-y-6">
                    <x-studeo::card>
                        <x-slot:header>
                            <x-studeo::heading :level="2" size="sm">{{ __('blog-livewire::blog.moderation.suspend_heading') }}</x-studeo::heading>
                        </x-slot:header>

                        <form wire:submit="suspendUser" data-blog-suspend-form class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <x-studeo::input
                                id="blog-suspend-user-id"
                                wire:model="suspendUserId"
                                name="suspendUserId"
                                :label="__('blog-livewire::blog.moderation.user_id_label')"
                                :placeholder="__('blog-livewire::blog.moderation.user_id_placeholder')"
                                :error="$errors->first('suspendUserId')"
                            />
                            <x-studeo::input
                                id="blog-suspend-reason"
                                wire:model="suspendReason"
                                name="suspendReason"
                                :label="__('blog-livewire::blog.moderation.reason_label')"
                                :placeholder="__('blog-livewire::blog.moderation.reason_placeholder')"
                                :error="$errors->first('suspendReason')"
                            />
                            <x-studeo::input
                                id="blog-suspend-until"
                                wire:model="suspendedUntil"
                                type="date"
                                name="suspendedUntil"
                                :label="__('blog-livewire::blog.moderation.until_label')"
                                :hint="__('blog-livewire::blog.moderation.until_hint')"
                                :error="$errors->first('suspendedUntil')"
                            />

                            <div class="sm:col-span-3 flex justify-end">
                                <x-studeo::button type="submit" variant="primary" size="sm" data-blog-suspend-submit>
                                    {{ __('blog-livewire::blog.moderation.suspend_submit') }}
                                </x-studeo::button>
                            </div>
                        </form>
                    </x-studeo::card>

                    @if ($suspensions['items'] === [])
                        <x-blog-livewire::empty-state
                            :title="__('blog-livewire::blog.moderation.empty_suspensions_title')"
                            :description="__('blog-livewire::blog.moderation.empty_suspensions_description')"
                        />
                    @else
                        <x-studeo::card>
                            <div class="overflow-x-auto">
                                <table data-blog-suspensions-table class="w-full min-w-[40rem] text-left text-sm">
                                    <thead>
                                        <tr class="border-b border-(--blog-border) text-xs uppercase tracking-wide text-(--blog-muted)">
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.moderation.suspension_columns.user') }}</th>
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.moderation.suspension_columns.reason') }}</th>
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.moderation.suspension_columns.expires') }}</th>
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('blog-livewire::blog.moderation.suspension_columns.created') }}</th>
                                            <th class="py-2.5 font-semibold text-right">{{ __('blog-livewire::blog.moderation.suspension_columns.actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($suspensions['items'] as $suspension)
                                            <tr
                                                wire:key="susp-row-{{ $suspension['id'] }}"
                                                data-blog-suspension-row="{{ $suspension['userId'] }}"
                                                class="border-b border-(--blog-border) odd:bg-(--blog-surface) even:bg-(--blog-surface-subtle)/60"
                                            >
                                                <td class="py-3 pr-4">
                                                    <p class="font-medium text-(--blog-text)">{{ $suspension['user']['name'] }}</p>
                                                    <p class="text-xs font-mono text-(--blog-muted)">{{ $suspension['userId'] }}</p>
                                                </td>
                                                <td class="py-3 pr-4 text-(--blog-text)">{{ $suspension['reason'] }}</td>
                                                <td class="py-3 pr-4 whitespace-nowrap text-xs">
                                                    @if ($suspension['isPermanent'])
                                                        <x-studeo::badge variant="danger" size="sm">{{ __('blog-livewire::blog.moderation.permanent') }}</x-studeo::badge>
                                                    @else
                                                        <time datetime="{{ $suspension['suspendedUntilIso'] }}">{{ $suspension['suspendedUntilDate'] }}</time>
                                                    @endif
                                                </td>
                                                <td class="py-3 pr-4 whitespace-nowrap text-xs text-(--blog-muted)">
                                                    <time datetime="{{ $suspension['createdAtIso'] }}">{{ $suspension['createdAtHuman'] }}</time>
                                                </td>
                                                <td class="py-3 text-right whitespace-nowrap">
                                                    <x-studeo::button
                                                        type="button"
                                                        variant="secondary"
                                                        size="sm"
                                                        wire:click="unsuspendUser('{{ $suspension['userId'] }}')"
                                                        data-blog-unsuspend-user="{{ $suspension['userId'] }}"
                                                    >
                                                        {{ __('blog-livewire::blog.moderation.unsuspend') }}
                                                    </x-studeo::button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </x-studeo::card>

                        <x-blog-livewire::pagination :pagination="$suspensions['pagination']" />
                    @endif
                </div>
            @endif
        </div>
    </x-blog-livewire::shell>
</div>
