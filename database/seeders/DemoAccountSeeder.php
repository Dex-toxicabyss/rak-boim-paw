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
     * Demo credentials are only provisioned locally or in tests.
     * Production disables an existing account still using the published password.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $demo = User::where('email', 'demo@boimlaundry.test')->first();
            if ($demo && Hash::check('demo12345', $demo->password)) {
                $demo->update(['is_active' => false, 'remember_token' => null]);
            }

            return;
        }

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
