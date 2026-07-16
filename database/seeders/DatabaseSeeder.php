<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ReformSeeder::class,
            CitizenReportSeeder::class,
            AssessmentMethodologySeeder::class,
        ]);
    }
}
