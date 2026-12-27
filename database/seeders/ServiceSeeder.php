<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (ReferenceData::get('services') as $i => $row) {
            Service::updateOrCreate(['slug' => $row['slug']], [
                'name' => $row['name'],
                'summary' => $row['summary'],
                'bullets' => $row['bullets'],
                'art' => $row['art'],
                'sort_order' => $i + 1,
                'is_visible' => true,
            ]);
        }
    }
}
