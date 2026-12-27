<!DOCTYPE html>
@php($isPublic = str_starts_with($page['component'] ?? '', 'public/'))
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(app()->getLocale(), ['ar', 'fa', 'he', 'ur']) ? 'rtl' : 'ltr' }}" @class(['dark' => $isPublic || ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        @if ($isPublic)
            {{-- Public site: dark by default, the visitor's choice is kept in localStorage (sl-theme). Runs before first paint, so there is no flash. --}}
            <script nonce="{{ Vite::cspNonce() }}">
                (function() {
                    try {
                        if (localStorage.getItem('sl-theme') === 'light') {
                            document.documentElement.classList.remove('dark');
                        }
                    } catch (e) {}
                })();
            </script>

            <style nonce="{{ Vite::cspNonce() }}">
                html { background-color: #f7f7fb; color-scheme: light; }
                html.dark { background-color: #101017; color-scheme: dark; }
            </style>
        @else
        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script nonce="{{ Vite::cspNonce() }}">
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style nonce="{{ Vite::cspNonce() }}">
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>
        @endif

        @php($siteIcons = \App\Support\SiteIcon::urls())
        <link rel="icon" type="image/png" sizes="32x32" href="{{ $siteIcons[32] }}">
        <link rel="icon" type="image/png" sizes="192x192" href="{{ $siteIcons[192] }}">
        <link rel="apple-touch-icon" href="{{ $siteIcons[180] }}">

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            @include('partials.seo-fallback')
        </x-inertia::head>
        @if ($isPublic)
            @include('partials.seo-extras')
        @endif
    </head>
    <body @class(['font-sans', 'antialiased' => ! $isPublic, 'sl-body' => $isPublic])>
        <x-inertia::app />
    </body>
</html>
