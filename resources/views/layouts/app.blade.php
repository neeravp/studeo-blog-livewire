@php
    $nonce = \Illuminate\Support\Facades\Vite::cspNonce();
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-blog-livewire::seo-head :seo="$seo ?? null" :title="$title ?? null" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style{!! $nonce ? ' nonce="'.e($nonce).'"' : '' !!}>#nprogress .bar { background: var(--blog-accent, var(--studeo-color-accent)) !important; }</style>
    @livewireStyles
</head>
<body>
    @persist('toasts')
        <x-studeo::toast-region />
    @endpersist
    <main class="studeo-blog-shell">
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>
