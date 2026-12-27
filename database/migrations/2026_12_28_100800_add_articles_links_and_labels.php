<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/**
 * Sites seeded before the articles feature get the "المقالات" menu link and the new labels,
 * without touching anything the team already edited. (A fresh install gets them from the seeder.)
 */
return new class extends Migration
{
    public function up(): void
    {
        $link = ['label' => 'المقالات', 'href' => '/articles'];

        foreach (['header', 'footer'] as $list) {
            $links = Setting::get('navigation', $list);

            if (! is_array($links) || in_array('/articles', array_column($links, 'href'), true)) {
                continue;
            }

            $at = array_search('/works', array_column($links, 'href'), true);
            array_splice($links, $at === false ? count($links) : $at + 1, 0, [$link]);
            Setting::put('navigation', $list, $links);
        }

        $labels = [
            'title' => 'المقالات', 'empty' => 'لا توجد مقالات منشورة بعد.', 'read_more' => 'اقرأ المقال ◂', 'back' => 'كل المقالات',
            'all' => 'الكل', 'related' => 'مقالات ذات صلة', 'previous' => 'السابق', 'next' => 'التالي',
            'categories_label' => 'التصنيفات', 'pages_label' => 'صفحات المقالات',
        ];

        foreach ($labels as $key => $value) {
            if (Setting::get('articles', $key) === null) {
                Setting::put('articles', $key, $value);
            }
        }
    }

    public function down(): void
    {
        // Nothing to undo: the link and labels are ordinary editable settings.
    }
};
