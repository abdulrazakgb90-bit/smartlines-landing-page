<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = ReferenceData::get('settings');

        // Visual identity: PRD section 5 and the logo files extracted from the reference.
        $settings['identity'] = [
            'logo_light' => '/images/brand/logo.svg',
            'logo_dark' => '/images/brand/logo-white.svg',
            'icon' => '/images/brand/icon.svg',
            'icon_white' => '/images/brand/icon-white.svg',
            'gradient' => ['#07858C', '#5029B5', '#452A90', '#7A1790'],
            'background_dark' => '#101017',
            'background_light' => '#f7f7fb',
            'font' => 'IBM Plex Sans Arabic',
        ];

        // The reference has no articles pages. These labels are new copy (not from the
        // reference) and are editable from the settings later.
        $settings['articles'] = [
            'title' => 'المقالات',
            'empty' => 'لا توجد مقالات منشورة بعد.',
            'read_more' => 'اقرأ المقال ◂',
            'back' => 'كل المقالات',
            'all' => 'الكل',
            'related' => 'مقالات ذات صلة',
            'previous' => 'السابق',
            'next' => 'التالي',
            'categories_label' => 'التصنيفات',
            'pages_label' => 'صفحات المقالات',
        ];

        // The header and footer lists come from the reference, which has no articles page:
        // the link is added after "أعمالنا" (new copy, like the labels above).
        $articlesLink = ['label' => 'المقالات', 'href' => '/articles'];

        foreach (['header', 'footer'] as $list) {
            $links = $settings['navigation'][$list];

            if (! in_array('/articles', array_column($links, 'href'), true)) {
                $at = array_search('/works', array_column($links, 'href'), true);
                array_splice($links, $at === false ? count($links) : $at + 1, 0, [$articlesLink]);
                $settings['navigation'][$list] = $links;
            }
        }

        foreach ($settings as $group => $values) {
            foreach ($values as $key => $value) {
                Setting::put($group, $key, $value);
            }
        }
    }
}
