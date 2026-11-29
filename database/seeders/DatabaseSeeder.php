<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@example.com'], [
            'name' => 'Admin',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        User::firstOrCreate(['email' => 'customer@example.com'], [
            'name' => 'Demo Customer',
            'password' => Hash::make('password'),
            'role' => 'customer',
        ]);

        if (! Product::exists()) {
            Product::factory(10)->create();
        }
    }
}
