<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database secara idempotent.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Raffata Pratama',
                'email' => 'pemilik@boimlaundry.test',
                'role' => User::ROLE_PEMILIK,
                'is_active' => true,
            ],
            [
                'name' => 'Syahdan Alfarizi',
                'email' => 'gudang@boimlaundry.test',
                'role' => User::ROLE_MANAJEMEN_GUDANG,
                'is_active' => true,
            ],
            [
                'name' => 'Dyandra Putra',
                'email' => 'kasir@boimlaundry.test',
                'role' => User::ROLE_KASIR,
                'is_active' => true,
            ],
            [
                'name' => 'Inactive Staff Demo',
                'email' => 'nonaktif@boimlaundry.test',
                'role' => User::ROLE_KASIR,
                'is_active' => false,
            ],
        ];

        foreach ($accounts as $account) {
            User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make(app()->environment('local', 'testing') ? 'password123' : Str::random(48)),
                    'role' => $account['role'],
                    'is_active' => $account['is_active'],
                    'email_verified_at' => now(),
                ],
            );
        }

        $this->call(DemoAccountSeeder::class);
        $this->call(RakSeeder::class);
        $this->call(LayananSeeder::class);
        $this->call(CucianDemoSeeder::class);
        $this->call(PenempatanRakSeeder::class);
    }
}
