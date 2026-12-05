<div>
    @php
        $breadcrumbs = [
            ['label' => __('blog-livewire::blog.breadcrumbs.blog'), 'url' => $navigation['indexUrl']],
            ['label' => __('blog-livewire::blog.breadcrumbs.leaderboard'), 'url' => null],
        ];
    @endphp
    <x-blog-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-(--blog-border) pb-5">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 inline-flex size-10 shrink-0 items-center justify-center rounded-(--blog-radius-container) bg-[color-mix(in_srgb,var(--blog-warning)_14%,transparent)] text-(--blog-warning)">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" />
                    </svg>
                </span>
                <div class="space-y-1">
                    <x-studeo::heading :level="1" size="xl" class="tracking-tight">{{ __('blog-livewire::blog.leaderboard.title') }}</x-studeo::heading>
                    <p class="text-sm sm:text-base text-(--blog-muted)">{{ __('blog-livewire::blog.leaderboard.subtitle') }}</p>
                </div>
            </div>

            @if ($authenticated)
                <div class="inline-flex rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-1 shadow-xs" role="tablist">
                    <button
                        type="button"
                        role="tab"
                        wire:click="selectTab('rankings')"
                        data-blog-leaderboard-tab="rankings"
                        aria-selected="{{ $activeTab === 'rankings' ? 'true' : 'false' }}"
                        class="inline-flex h-8 cursor-pointer items-center rounded-(--blog-radius-control) px-3 text-sm font-medium transition-colors {{ $activeTab === 'rankings' ? 'bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs' : 'text-(--blog-muted) hover:text-(--blog-text)' }}"
                    >
                        {{ __('blog-livewire::blog.leaderboard.tabs.rankings') }}
                    </button>
                    <button
                        type="button"
                        role="tab"
                        wire:click="selectTab('reputation')"
                        data-blog-leaderboard-tab="reputation"
                        aria-selected="{{ $activeTab === 'reputation' ? 'true' : 'false' }}"
                        class="inline-flex h-8 cursor-pointer items-center rounded-(--blog-radius-control) px-3 text-sm font-medium transition-colors {{ $activeTab === 'reputation' ? 'bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs' : 'text-(--blog-muted) hover:text-(--blog-text)' }}"
                    >
                        {{ __('blog-livewire::blog.leaderboard.tabs.reputation') }}
                    </button>
                </div>
            @endif
        </div>

        @if ($authenticated && $activeTab === 'reputation' && $reputation !== null)
            <div class="space-y-4">
                <div class="space-y-1">
                    <x-studeo::heading :level="2" size="md">{{ __('blog-livewire::blog.reputation.title') }}</x-studeo::heading>
                    <p class="text-sm text-(--blog-muted)">{{ __('blog-livewire::blog.reputation.subtitle') }}</p>
                </div>

                @if ($reputation['items'] === [])
                    <x-blog-livewire::empty-state
                        :title="__('blog-livewire::blog.reputation.empty_title')"
                        :description="__('blog-livewire::blog.reputation.empty_description')"
                        :action-label="__('blog-livewire::blog.category.all_articles')"
                        :action-url="$navigation['indexUrl']"
                    />
                @else
                    <x-studeo::card>
                        <div class="overflow-x-auto">
                            <table data-blog-reputation-table class="w-full text-left text-sm">
                                <thead>
                                    <tr class="border-b border-(--blog-border) text-xs font-semibold uppercase tracking-wide text-(--blog-muted)">
                                        <th class="py-2.5 pr-4">{{ __('blog-livewire::blog.leaderboard.columns.delta') }}</th>
                                        <th class="py-2.5 pr-4">{{ __('blog-livewire::blog.leaderboard.columns.action') }}</th>
                                        <th class="py-2.5 pr-4">{{ __('blog-livewire::blog.leaderboard.columns.actor') }}</th>
                                        <th class="py-2.5 text-right">{{ __('blog-livewire::blog.leaderboard.columns.date') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($reputation['items'] as $entry)
                                        <tr data-blog-reputation-entry class="border-b border-(--blog-border) last:border-b-0 odd:bg-(--blog-surface) even:bg-(--blog-surface-subtle)/60">
                                            <td class="py-3 pr-4 whitespace-nowrap">
                                                <x-studeo::badge :variant="$entry['positive'] ? 'success' : 'danger'" size="md" class="tabular-nums font-semibold">
                                                    {{ $entry['signedPoints'] }}
                                                </x-studeo::badge>
                                            </td>
                                            <td class="py-3 pr-4 font-medium text-(--blog-text)">
                                                {{ $entry['actionLabel'] }}
                                            </td>
                                            <td class="py-3 pr-4 text-xs text-(--blog-muted)">
                                                @if ($entry['actor'] !== null)
                                                    {{ __('blog-livewire::blog.reputation.by_actor', ['name' => $entry['actor']['name']]) }}
                                                @else
                                                    {{ __('blog-livewire::blog.reputation.system_actor') }}
                                                @endif
                                            </td>
                                            <td class="py-3 text-right text-xs text-(--blog-muted) whitespace-nowrap">
                                                @if ($entry['createdAtHuman'] !== '')
                                                    <time datetime="{{ $entry['createdAtIso'] }}">{{ $entry['createdAtHuman'] }}</time>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </x-studeo::card>

                    <x-blog-livewire::pagination :pagination="$reputation['pagination']" />
                @endif
            </div>
        @else
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Leaderboard period">
                    @foreach (\Studeo\BlogLivewire\Support\BlogListingQuery::PERIODS as $periodOption)
                        @php
                            $isPeriodActive = $period === $periodOption;
                        @endphp
                        <button
                            type="button"
                            wire:click="selectPeriod('{{ $periodOption }}')"
                            data-blog-leaderboard-period="{{ $periodOption }}"
                            aria-pressed="{{ $isPeriodActive ? 'true' : 'false' }}"
                            class="inline-flex h-8 cursor-pointer items-center rounded-full border px-3.5 text-xs sm:text-sm font-medium transition-colors {{ $isPeriodActive ? 'border-(--blog-accent) bg-(--blog-accent) text-(--blog-accent-foreground) shadow-xs' : 'border-(--blog-border) bg-(--blog-surface) text-(--blog-muted) hover:border-(--blog-accent) hover:text-(--blog-text)' }}"
                        >
                            {{ __("blog-livewire::blog.leaderboard.periods.{$periodOption}") }}
                        </button>
                    @endforeach
                </div>

                @if ($rankings === [])
                    <x-blog-livewire::empty-state
                        :title="__('blog-livewire::blog.leaderboard.empty_title')"
                        :description="__('blog-livewire::blog.leaderboard.empty_description')"
                    />
                @else
                    <x-studeo::card>
                        <div class="overflow-x-auto">
                            <table data-blog-leaderboard-table class="w-full text-left text-sm">
                                <thead>
                                    <tr class="border-b border-(--blog-border) text-xs font-semibold uppercase tracking-wide text-(--blog-muted)">
                                        <th class="py-2.5 pr-4">{{ __('blog-livewire::blog.leaderboard.columns.rank') }}</th>
                                        <th class="py-2.5 pr-4">{{ __('blog-livewire::blog.leaderboard.columns.contributor') }}</th>
                                        <th class="py-2.5 pr-4">{{ __('blog-livewire::blog.leaderboard.columns.activity') }}</th>
                                        <th class="py-2.5 text-right">{{ __('blog-livewire::blog.leaderboard.columns.points') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rankings as $row)
                                        @php
                                            $rankBadgeClass = match ($row['rank']) {
                                                1 => 'border-amber-400/50 bg-amber-500/15 text-amber-700 dark:text-amber-300',
                                                2 => 'border-slate-400/50 bg-slate-500/15 text-slate-700 dark:text-slate-300',
                                                3 => 'border-orange-400/50 bg-orange-500/15 text-orange-700 dark:text-orange-300',
                                                default => 'border-(--blog-border) bg-(--blog-surface-subtle) text-(--blog-muted)',
                                            };
                                        @endphp
                                        <tr data-blog-leaderboard-row data-rank="{{ $row['rank'] }}" class="border-b border-(--blog-border) last:border-b-0 odd:bg-(--blog-surface) even:bg-(--blog-surface-subtle)/60">
                                            <td class="py-3 pr-4 whitespace-nowrap">
                                                <span class="inline-flex size-8 items-center justify-center rounded-full border text-xs font-bold tabular-nums {{ $rankBadgeClass }}">
                                                    #{{ $row['rank'] }}
                                                </span>
                                            </td>
                                            <td class="py-3 pr-4 min-w-0">
                                                <div class="flex items-center gap-3 min-w-0">
                                                    <x-studeo::avatar :name="$row['author']['name']" :src="$row['author']['avatarUrl']" size="md" />
                                                    <div class="min-w-0">
                                                        <p class="truncate text-sm sm:text-base font-semibold text-(--blog-text)">{{ $row['author']['name'] }}</p>
                                                        @if ($row['author']['username'] !== null)
                                                            <p class="truncate text-xs text-(--blog-muted)">{{ '@'.$row['author']['username'] }}</p>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3 pr-4 text-xs text-(--blog-muted) tabular-nums whitespace-nowrap">
                                                {{ __('blog-livewire::blog.leaderboard.activity_count', ['count' => $row['activityCount']]) }}
                                            </td>
                                            <td class="py-3 text-right whitespace-nowrap">
                                                <span class="inline-flex items-center gap-1.5 rounded-full border border-(--blog-border) bg-(--blog-surface-subtle) px-3 py-1 text-sm font-bold tabular-nums text-(--blog-text)">
                                                    <span class="text-(--blog-accent)">{{ $row['totalPoints'] }}</span>
                                                    <span class="text-xs font-medium text-(--blog-muted)">{{ __('blog-livewire::blog.leaderboard.points_label') }}</span>
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </x-studeo::card>
                @endif
            </div>
        @endif
    </x-blog-livewire::shell>
</div>
