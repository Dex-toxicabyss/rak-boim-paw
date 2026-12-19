<?php

namespace Tests\Feature;

use App\Models\Layanan;
use App\Models\User;
use Database\Seeders\LayananSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_and_warehouse_receive_403_on_services_module(): void
    {
        $cashier = User::factory()->create([
            'role' => User::ROLE_KASIR,
            'is_active' => true,
        ]);

        $warehouse = User::factory()->create([
            'role' => User::ROLE_MANAJEMEN_GUDANG,
            'is_active' => true,
        ]);

        $this->actingAs($cashier)
            ->get(route('services.index'))
            ->assertForbidden();

        $this->actingAs($warehouse)
            ->get(route('services.index'))
            ->assertForbidden();
    }

    public function test_seeder_loads_36_services_idempotently_and_owner_can_manage_tariffs(): void
    {
        $this->seed(LayananSeeder::class);

        $this->assertDatabaseCount('layanan', 36);

        $this->seed(LayananSeeder::class);

        $this->assertDatabaseCount('layanan', 36);

        $owner = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('services.index'))
            ->assertOk()
            ->assertSee('Service');

        $service = Layanan::firstOrFail();

        $this->actingAs($owner)
            ->get(route('services.edit', $service))
            ->assertOk();
    }
}
