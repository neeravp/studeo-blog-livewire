@props(['seo' => null, 'title' => null])
@php
    $head = \Studeo\BlogLivewire\Support\SeoHeadViewData::from(
        $seo instanceof \Studeo\Seo\Data\SeoMetaData ? $seo : null,
        is_string($title) ? $title : null,
        app(\Studeo\Blog\Services\BlogSeoService::class),
    );
    $nonceAttr = $head->cspNonce !== null && $head->cspNonce !== '' ? ' nonce="'.e($head->cspNonce).'"' : '';
@endphp
<title>{{ $head->documentTitle }}</title>
@if ($head->description !== null && $head->description !== '')
<meta name="description" content="{{ $head->description }}">
@endif
<meta name="robots" content="{{ $head->robots }}">
@if ($head->canonicalUrl !== null && $head->canonicalUrl !== '')
<link rel="canonical" href="{{ $head->canonicalUrl }}">
@endif
@if ($head->openGraph !== null)
@if ($head->openGraph->title !== null)<meta property="og:title" content="{{ $head->openGraph->title }}">@endif
@if ($head->openGraph->description !== null)<meta property="og:description" content="{{ $head->openGraph->description }}">@endif
@if ($head->openGraph->url !== null)<meta property="og:url" content="{{ $head->openGraph->url }}">@endif
<meta property="og:type" content="{{ $head->openGraph->type }}">
@if ($head->openGraph->siteName !== null)<meta property="og:site_name" content="{{ $head->openGraph->siteName }}">@endif
@if ($head->openGraph->imageUrl !== null)<meta property="og:image" content="{{ $head->openGraph->imageUrl }}">@endif
@if ($head->openGraph->imageAlt !== null)<meta property="og:image:alt" content="{{ $head->openGraph->imageAlt }}">@endif
@if ($head->openGraph->imageWidth !== null)<meta property="og:image:width" content="{{ $head->openGraph->imageWidth }}">@endif
@if ($head->openGraph->imageHeight !== null)<meta property="og:image:height" content="{{ $head->openGraph->imageHeight }}">@endif
@if ($head->openGraph->locale !== null)<meta property="og:locale" content="{{ $head->openGraph->locale }}">@endif
@if ($head->publishedTime !== null)<meta property="article:published_time" content="{{ $head->publishedTime }}">@endif
@if ($head->modifiedTime !== null)<meta property="article:modified_time" content="{{ $head->modifiedTime }}">@endif
@foreach ($head->openGraph->articleTags as $articleTag)
<meta property="article:tag" content="{{ $articleTag }}">
@endforeach
@endif
@if ($head->twitter !== null)
<meta name="twitter:card" content="{{ $head->twitter->card }}">
@if ($head->twitter->title !== null)<meta name="twitter:title" content="{{ $head->twitter->title }}">@endif
@if ($head->twitter->description !== null)<meta name="twitter:description" content="{{ $head->twitter->description }}">@endif
@if ($head->twitter->imageUrl !== null)<meta name="twitter:image" content="{{ $head->twitter->imageUrl }}">@endif
@if ($head->twitter->imageAlt !== null)<meta name="twitter:image:alt" content="{{ $head->twitter->imageAlt }}">@endif
@if ($head->twitter->site !== null)<meta name="twitter:site" content="{{ $head->twitter->site }}">@endif
@if ($head->twitter->creator !== null)<meta name="twitter:creator" content="{{ $head->twitter->creator }}">@endif
@endif
@if ($head->jsonLd !== null && $head->jsonLd !== '')
<script type="application/ld+json"{!! $nonceAttr !!}>{!! $head->jsonLd !!}</script>
@endif
