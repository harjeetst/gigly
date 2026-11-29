<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Reference data every installation needs.
        $this->call(TaxonomySeeder::class);

        // Demo accounts have published passwords and must never reach production.
        if (app()->isProduction()) {
            $this->command?->warn('Skipping demo data in production.');

            return;
        }

        $this->call(DemoSeeder::class);
    }
}
