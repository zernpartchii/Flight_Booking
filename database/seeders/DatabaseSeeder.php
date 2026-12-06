<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Essential data only. Demonstration flights are separate:
     *   php artisan db:seed --class=DemoDataSeeder
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            AirportSeeder::class,
        ]);
    }
}
