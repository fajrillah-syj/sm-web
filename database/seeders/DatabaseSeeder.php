<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Pastikan kode ini ada di dalam function run()
        User::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Admin K-Pop',
                'password' => Hash::make('password123'),
            ]
        );

        $this->call([
            KpopSeeder::class,
        ]);
    }
}