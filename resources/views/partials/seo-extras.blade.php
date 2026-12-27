{{-- JSON-LD (Organization, BreadcrumbList, Article) and the analytics snippet, built from validated data only. --}}
@foreach (($page['props']['seo']['json_ld'] ?? []) as $schema)
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endforeach
@php($analyticsId = (string) \App\Models\Setting::get('seo', 'analytics_id', ''))
@if ($analyticsId !== '' && preg_match(\App\Http\Requests\Admin\SeoSettingsRequest::ANALYTICS_PATTERN, $analyticsId))
    @if (str_starts_with($analyticsId, 'GTM-'))
        <script nonce="{{ Vite::cspNonce() }}">(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $analyticsId }}');</script>
    @else
        <script async nonce="{{ Vite::cspNonce() }}" src="https://www.googletagmanager.com/gtag/js?id={{ $analyticsId }}"></script>
        <script nonce="{{ Vite::cspNonce() }}">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ $analyticsId }}');</script>
    @endif
@endif
