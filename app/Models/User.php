<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_PEMILIK = 'pemilik';

    public const ROLE_MANAJEMEN_GUDANG = 'manajemen_gudang';

    public const ROLE_KASIR = 'kasir';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Cek apakah akun berperan sebagai Pemilik.
     */
    public function isPemilik(): bool
    {
        return $this->role === self::ROLE_PEMILIK;
    }

    /**
     * Cek apakah akun berperan sebagai Manajemen Gudang.
     */
    public function isManajemenGudang(): bool
    {
        return $this->role === self::ROLE_MANAJEMEN_GUDANG;
    }

    /**
     * Cek apakah akun berperan sebagai Kasir.
     */
    public function isKasir(): bool
    {
        return $this->role === self::ROLE_KASIR;
    }

    /**
     * Cek apakah peran akun termasuk dalam daftar peran yang diizinkan.
     */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Label manusiawi peran akun untuk tampilan antarmuka.
     */
    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_PEMILIK => 'Owner',
            self::ROLE_MANAJEMEN_GUDANG => 'Warehouse Manager',
            default => 'Cashier',
        };
    }
}
