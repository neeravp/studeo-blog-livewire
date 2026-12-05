@php
    $layout = config('blog-livewire.layout', 'blog-livewire::layouts.app');
@endphp
@component($layout, ['seo' => $seo ?? null, 'title' => __('blog-livewire::blog.gallery.title')])
<div class="mx-auto max-w-5xl space-y-6 px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <x-studeo::heading :level="1" size="xl">{{ __('blog-livewire::blog.gallery.title') }}</x-studeo::heading>
            <x-studeo::text class="mt-1 text-sm">{{ __('blog-livewire::blog.gallery.subtitle') }}</x-studeo::text>
        </div>
        <div class="flex items-center gap-3">
            <span id="blog-token-probe" data-blog-token-probe class="studeo-blog-token-probe inline-flex items-center border px-2.5 py-1 text-xs font-medium">Tokens Active</span>
            <x-studeo::badge variant="accent">Blog Ready</x-studeo::badge>
            <x-studeo::button id="blog-primary-probe" variant="primary" size="sm">UI Kit</x-studeo::button>
        </div>
    </div>

    <x-studeo::card>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-(color:--studeo-color-border)">
                        <th class="py-2 pr-4 font-semibold">Key</th>
                        <th class="py-2 pr-4 font-semibold">Route Name</th>
                        <th class="py-2 pr-4 font-semibold">Path</th>
                        <th class="py-2 pr-4 font-semibold">Requires</th>
                        <th class="py-2 pr-4 font-semibold">Then</th>
                        <th class="py-2 font-semibold">State</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr data-screen="{{ $row['key'] }}" class="border-b border-(color:--studeo-color-border) odd:bg-(--blog-surface) even:bg-(--blog-surface-subtle)/60">
                            <td class="py-2 pr-4 font-(family-name:--studeo-font-family-mono)">{{ $row['key'] }}</td>
                            <td class="py-2 pr-4">{{ $row['name'] }}</td>
                            <td class="py-2 pr-4">
                                @if ($row['link'] !== null)
                                    <x-studeo::link :href="$row['link']">{{ $row['path'] }}</x-studeo::link>
                                @else
                                    {{ $row['path'] }}
                                @endif
                            </td>
                            <td class="py-2 pr-4">{{ $row['requires'] }}</td>
                            <td class="py-2 pr-4">{{ $row['then'] !== '' ? $row['then'] : '-' }}</td>
                            <td class="py-2">
                                <x-studeo::badge :variant="$row['provided'] ? 'success' : 'neutral'" size="sm">
                                    {{ $row['provided'] ? 'provided' : 'planned' }}
                                </x-studeo::badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-studeo::card>
</div>
@endcomponent
