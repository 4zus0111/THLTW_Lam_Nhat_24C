<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            ProductSeeder::class,
            VoucherSeeder::class,
            CartSeeder::class,
            OrderSeeder::class,
            InventorySeeder::class,
            PostSeeder::class,
            SystemSeeder::class,
            ContactSeeder::class,
        ]);
    }
}
