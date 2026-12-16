<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            ItemSeeder::class,
            BomSeeder::class,
            WorkOrderSeeder::class,
            OrderSeeder::class,
            MaterialOrderSeeder::class,
        ]);
    }
}
