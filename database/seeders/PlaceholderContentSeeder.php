<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Work;
use Illuminate\Database\Seeder;

/** Works and clients from the reference are placeholders (PRD section 10): kept, but flagged. */
class PlaceholderContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (ReferenceData::get('works') as $i => $row) {
            Work::updateOrCreate(['title' => $row['title']], [
                'type' => $row['type'],
                'description' => $row['description'],
                'url' => $row['url'],
                'sort_order' => $i + 1,
                'is_visible' => true,
                'is_placeholder' => true,
            ]);
        }

        foreach (ReferenceData::get('clients') as $i => $row) {
            Client::updateOrCreate(['name' => $row['name']], [
                'sort_order' => $i + 1,
                'is_visible' => true,
                'is_placeholder' => true,
            ]);
        }
    }
}
