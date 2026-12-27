<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Builds the `site` prop shared with every public page (header, footer,
 * WhatsApp button) from the settings table.
 */
class SiteSettings
{
    public static function titleSeparator(): string
    {
        return Setting::get('general', 'title_separator', ' | ');
    }

    public static function brandName(): string
    {
        return Setting::get('general', 'name_ar', config('app.name'));
    }

    /**
     * @return array<string, mixed>
     */
    public static function forFrontend(): array
    {
        $s = fn (string $group, string $key, mixed $default = null) => Setting::get($group, $key, $default);

        return [
            'brand' => [
                'name' => $s('general', 'name_en'),
                'home_label' => $s('general', 'name_ar'),
            ],
            'ui' => [
                'menu' => $s('ui', 'menu'),
                'theme_title' => $s('ui', 'theme_title'),
                'switch_to_light' => $s('ui', 'switch_to_light'),
                'switch_to_dark' => $s('ui', 'switch_to_dark'),
                'footer_nav_label' => $s('footer', 'nav_label'),
            ],
            'nav' => $s('navigation', 'header', []),
            'cta' => $s('navigation', 'cta'),
            'footer' => [
                'tagline' => $s('footer', 'tagline'),
                'links' => $s('navigation', 'footer', []),
                'email' => $s('contact', 'email'),
                'address' => $s('contact', 'address', []),
                'social_title' => $s('social', 'title'),
                'socials' => array_map(
                    fn (array $item) => [...$item, 'url' => $item['url'] ?: '#'],
                    $s('social', 'items', []),
                ),
                'copyright' => $s('footer', 'copyright'),
                'legal' => $s('navigation', 'legal', []),
            ],
            'whatsapp' => [
                'number' => $s('contact', 'whatsapp_number'),
                'message' => $s('contact', 'whatsapp_message'),
                'label' => $s('contact', 'whatsapp_label'),
            ],
        ];
    }
}
