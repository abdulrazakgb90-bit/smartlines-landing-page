<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $titles = collect(ReferenceData::get('products'));

        foreach ($titles as $i => $row) {
            $blocks = ReferenceData::blocks($row['blocks']);

            $product = Product::updateOrCreate(['slug' => $row['slug']], [
                'name' => $row['name'],
                'name_latin' => $row['name_latin'],
                'icon' => $row['icon'],
                'glow' => $row['glow'],
                'card_summary' => $row['card_summary'],
                'list_summary' => $row['list_summary'],
                'external_url' => null,
                'draft_blocks' => $blocks,
                'published_blocks' => $blocks,
                'sort_order' => $i + 1,
                'is_visible' => true,
            ]);

            $product->seo()->updateOrCreate([], ['title' => $row['seo_title']]);
        }
    }
}
