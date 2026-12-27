<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Site content from the approved reference. No users are created here:
     * run `php artisan app:create-admin` for the first admin.
     */
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            ProductSeeder::class,
            ServiceSeeder::class,
            PageSeeder::class,
            PlaceholderContentSeeder::class,
        ]);
    }
}
