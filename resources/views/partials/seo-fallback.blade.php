{{-- Head tags for when the SSR server is not answering: the same values the Vue SeoHead renders. --}}
@php($seo = $page['props']['seo'] ?? null)
@if ($seo)
    <title data-inertia="">{{ $seo['title'] }}</title>
    @if ($seo['description'])
        <meta data-inertia="description" name="description" content="{{ $seo['description'] }}">
    @endif
    @if ($seo['no_index'])
        <meta data-inertia="robots" name="robots" content="noindex">
    @endif
    @if ($seo['canonical'])
        <link data-inertia="canonical" rel="canonical" href="{{ $seo['canonical'] }}">
    @endif
    @foreach (($seo['og'] ?? []) as $key => $value)
        <meta data-inertia="og-{{ $key }}" property="og:{{ $key }}" content="{{ $value }}">
    @endforeach
    @foreach (($seo['twitter'] ?? []) as $key => $value)
        <meta data-inertia="tw-{{ $key }}" name="twitter:{{ $key }}" content="{{ $value }}">
    @endforeach
@else
    <title>{{ config('app.name', 'Laravel') }}</title>
@endif
