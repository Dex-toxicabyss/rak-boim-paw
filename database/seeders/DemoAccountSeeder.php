<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoAccountSeeder extends Seeder
{
    /**
     * Ensure the published demo account exists (idempotent).
     *
     * This account always gets the same well-known password so it matches
     * the credentials documented in the README, in every environment.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'demo@boimlaundry.test'],
            [
                'name' => 'Demo Account',
                'password' => Hash::make('demo12345'),
                'role' => User::ROLE_PEMILIK,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
