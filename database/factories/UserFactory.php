<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password123'),
            'role' => User::ROLE_KASIR,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Set peran akun menjadi Pemilik.
     */
    public function pemilik(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => User::ROLE_PEMILIK,
        ]);
    }

    /**
     * Set peran akun menjadi Manajemen Gudang.
     */
    public function manajemenGudang(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => User::ROLE_MANAJEMEN_GUDANG,
        ]);
    }

    /**
     * Set peran akun menjadi Kasir.
     */
    public function kasir(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => User::ROLE_KASIR,
        ]);
    }

    /**
     * Set akun menjadi nonaktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
