<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (ReferenceData::get('pages') as $row) {
            $blocks = ReferenceData::blocks($row['blocks']);

            // The contact form's text fields get stable English keys; the product/service
            // list is built from the products and services tables, not copied here.
            $blocks = array_map(function (array $block) {
                if ($block['type'] === 'contact_form') {
                    // New copy (the reference form only prepared a mailto): editable in the block.
                    $block['data']['success_message'] = 'تم استلام طلبك بنجاح، وسنتواصل معك في أقرب وقت.';
                    $block['data']['error_message'] = 'تعذر إرسال طلبك. تحقق من الحقول المعلّمة وحاول مرة أخرى.';

                    $keys = ['name', 'phone', 'email', 'company', 'interest', 'contact_method', 'message'];

                    foreach ($block['data']['fields'] as $i => &$field) {
                        $field['key'] = $keys[$i];
                        unset($field['name']);

                        if ($field['key'] === 'interest') {
                            unset($field['options']);
                            $field['options_from'] = 'products_and_services';
                        }
                    }
                }

                return $block;
            }, $blocks);

            $page = Page::updateOrCreate(['slug' => $row['slug']], [
                'title' => $row['title'],
                'draft_blocks' => $blocks,
                'published_blocks' => $blocks,
                'status' => PageStatus::Published,
                'published_at' => now(),
            ]);

            $page->seo()->updateOrCreate([], ['title' => $row['seo_title']]);
        }
    }
}
