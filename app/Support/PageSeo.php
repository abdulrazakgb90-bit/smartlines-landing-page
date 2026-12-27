<?php

namespace App\Support;

use App\Models\Media;
use App\Models\SeoMeta;
use App\Models\Setting;
use DateTimeInterface;
use Illuminate\Support\Facades\Storage;

/**
 * The `seo` prop of a public page: everything for <title>, the meta, Open Graph and Twitter tags,
 * and the JSON-LD blocks. Order of preference for each value: what the team typed for this
 * page, then what the page itself offers (summary, excerpt, cover), then the site defaults
 * (settings group `seo`), then the footer tagline from the reference as the last description.
 */
class PageSeo
{
    /**
     * @param  array{
     *     path?: string,
     *     query?: array<string, scalar>,
     *     description?: string|null,
     *     image?: Media|null,
     *     type?: 'website'|'article',
     *     no_index?: bool,
     *     breadcrumbs?: array<int, array{name: string, path: string}>,
     *     article?: array{headline: string, published_at: ?DateTimeInterface, modified_at: ?DateTimeInterface},
     * }  $extra
     * @return array<string, mixed>
     */
    public static function for(?SeoMeta $seo, string $fallbackTitle, array $extra = []): array
    {
        $separator = SiteSettings::titleSeparator();
        $brand = SiteSettings::brandName();
        $path = $extra['path'] ?? '/'.ltrim(request()->path(), '/');
        $path = $path === '//' ? '/' : $path;

        $title = $seo?->title ?: $fallbackTitle.$separator.$brand;
        $description = self::clip($seo?->description ?: ($extra['description'] ?? null) ?: self::defaultDescription());
        $canonical = $seo?->canonical_url ?: self::url($path, $extra['query'] ?? []);
        $picked = self::pickImage($seo?->ogImage ?? $extra['image'] ?? null ?: self::defaultImage());
        $image = $picked['url'];

        $ogTitle = $seo?->og_title ?: $title;
        $ogDescription = self::clip($seo?->og_description ?: $description);

        $jsonLd = [];

        if ($path === '/') {
            $jsonLd[] = self::organization();
        }

        if (($extra['breadcrumbs'] ?? []) !== []) {
            $jsonLd[] = self::breadcrumbs($extra['breadcrumbs']);
        }

        if (isset($extra['article'])) {
            $jsonLd[] = self::article($extra['article'], $canonical, $description, $image);
        }

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'no_index' => (bool) ($seo?->no_index || ($extra['no_index'] ?? false) || Setting::get('seo', 'robots_block_all', false)),
            'og' => array_filter([
                'type' => $extra['type'] ?? 'website',
                'title' => $ogTitle,
                'description' => $ogDescription,
                'url' => $canonical,
                'image' => $image,
                'image:width' => $picked['width'],
                'image:height' => $picked['height'],
                'site_name' => $brand,
                'locale' => 'ar_SA',
            ]),
            'twitter' => array_filter([
                'card' => $picked['large'] ? 'summary_large_image' : 'summary',
                'title' => $ogTitle,
                'description' => $ogDescription,
                'image' => $image,
                'site' => self::twitterHandle(),
            ]),
            'json_ld' => $jsonLd,
        ];
    }

    /** An absolute URL on the site's own address (APP_URL), so canonicals and the sitemap agree. */
    public static function url(string $path, array $query = []): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $path = '/'.ltrim($path, '/');
        // Page 1 is the page itself: its canonical has no ?page=1.
        $query = array_filter($query, fn ($v, $k) => $v !== null && $v !== '' && ! ($k === 'page' && (int) $v === 1), ARRAY_FILTER_USE_BOTH);

        return $base.($path === '/' ? '/' : self::encodePath($path)).($query ? '?'.http_build_query($query) : '');
    }

    /** Percent-encode each segment (Arabic slugs), keeping the slashes. */
    public static function encodePath(string $path): string
    {
        return implode('/', array_map(fn (string $s) => rawurlencode(rawurldecode($s)), explode('/', $path)));
    }

    public static function defaultDescription(): ?string
    {
        $configured = trim((string) Setting::get('seo', 'default_description', ''));

        return $configured !== '' ? $configured : (Setting::get('footer', 'tagline') ?: null);
    }

    private static function defaultImage(): ?Media
    {
        $id = Setting::get('seo', 'default_og_image_id');

        return $id ? Media::find($id) : null;
    }

    private static function twitterHandle(): ?string
    {
        $handle = trim((string) Setting::get('seo', 'twitter_site', ''));

        return $handle !== '' ? '@'.ltrim($handle, '@') : null;
    }

    /**
     * The picture shown when the page is shared (WhatsApp, Telegram, X, Facebook). Never empty:
     * the page's own image, then the default share image from the SEO settings, then the site
     * icon the admins uploaded, then the SmartLines card that ships in public/icons.
     *
     * @return array{url: string, width: int|null, height: int|null, large: bool}
     */
    private static function pickImage(?Media $media): array
    {
        if ($media) {
            // About 1000 px wide is enough for a preview and keeps the file small: WhatsApp skips heavy images.
            $variant = collect($media->variants ?? [])->sortBy('width')->first(fn (array $v) => $v['width'] >= 1000)
                ?? collect($media->variants ?? [])->sortBy('width')->last();

            return [
                'url' => self::absolute(Storage::disk($media->disk)->url($variant['path'] ?? $media->path)),
                'width' => $variant['width'] ?? $media->width,
                'height' => $variant['height'] ?? $media->height,
                'large' => true,
            ];
        }

        if (SiteIcon::isCustom()) {
            return ['url' => self::absolute(SiteIcon::url(512)), 'width' => 512, 'height' => 512, 'large' => false];
        }

        return ['url' => self::absolute('/icons/share-default.png'), 'width' => 1200, 'height' => 630, 'large' => true];
    }

    private static function absolute(string $url): string
    {
        return str_starts_with($url, 'http') ? $url : rtrim((string) config('app.url'), '/').'/'.ltrim($url, '/');
    }

    private static function clip(?string $text): ?string
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');

        return mb_strlen($text) > 300 ? rtrim(mb_substr($text, 0, 297)).'…' : $text;
    }

    /** @return array<string, mixed> */
    private static function organization(): array
    {
        $logo = Setting::get('identity', 'logo_light');
        $sameAs = collect(Setting::get('social', 'items', []))
            ->pluck('url')->filter(fn ($u) => is_string($u) && preg_match('~^https?://~i', $u))->values()->all();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => SiteSettings::brandName(),
            'alternateName' => Setting::get('general', 'name_en'),
            'url' => self::url('/'),
            'logo' => $logo ? rtrim((string) config('app.url'), '/').$logo : null,
            'sameAs' => $sameAs ?: null,
        ]);
    }

    /**
     * @param  array<int, array{name: string, path: string}>  $items
     * @return array<string, mixed>
     */
    private static function breadcrumbs(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $item, int $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item['name'],
                'item' => self::url($item['path']),
            ], $items, array_keys($items)),
        ];
    }

    /**
     * @param  array{headline: string, published_at: ?DateTimeInterface, modified_at: ?DateTimeInterface}  $article
     * @return array<string, mixed>
     */
    private static function article(array $article, string $url, ?string $description, ?string $image): array
    {
        $organization = array_filter([
            '@type' => 'Organization',
            'name' => SiteSettings::brandName(),
            'url' => self::url('/'),
        ]);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $article['headline'],
            'description' => $description,
            'image' => $image ? [$image] : null,
            'datePublished' => $article['published_at']?->format(DATE_ATOM),
            'dateModified' => ($article['modified_at'] ?? $article['published_at'])?->format(DATE_ATOM),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'author' => $organization,
            'publisher' => $organization,
            'inLanguage' => 'ar',
        ]);
    }

    /** The label of the "home" crumb, from the reference's own footer link. */
    public static function homeLabel(): string
    {
        $home = collect(Setting::get('navigation', 'footer', []))->firstWhere('href', '/');

        return $home['label'] ?? SiteSettings::brandName();
    }
}
