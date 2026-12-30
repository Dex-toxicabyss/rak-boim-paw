<?php

namespace Tests\Feature\Api;

use App\Models\Cucian;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StorageAndReportApiTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, string $email): User
    {
        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_storage_placement_move_and_capacity_guards(): void
    {
        $gudang = $this->createUser(User::ROLE_MANAJEMEN_GUDANG, 'gudang@boimlaundry.test');
        $kasir = $this->createUser(User::ROLE_KASIR, 'kasir@boimlaundry.test');

        $rack1 = Rak::create(['kode_rak' => 'E-01', 'nama_rak' => 'Rack 1', 'kapasitas_kg' => 10, 'aktif' => true]);
        $rack2 = Rak::create(['kode_rak' => 'E-02', 'nama_rak' => 'Rack 2', 'kapasitas_kg' => 10, 'aktif' => true]);

        $cucian = Cucian::create([
            'no_nota' => 'RB-20261227-5001',
            'kode_lacak' => 'TRK-STR001',
            'nama_pelanggan' => 'Fajar',
            'diterima_oleh' => $kasir->id,
            'tanggal_masuk' => now(),
            'status_cucian' => Cucian::STATUS_DIPROSES,
            'status_bayar' => Cucian::BAYAR_BELUM_LUNAS,
        ]);

        Sanctum::actingAs($kasir);
        $this->getJson('/api/storages')->assertForbidden();

        Sanctum::actingAs($gudang);
        $this->postJson('/api/storages', [
            'id_cucian' => $cucian->id_cucian,
            'id_rak' => $rack1->id_rak,
            'berat_kg' => 12,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['berat_kg']);

        $placed = $this->postJson('/api/storages', [
            'id_cucian' => $cucian->id_cucian,
            'id_rak' => $rack1->id_rak,
            'berat_kg' => 6,
        ]);

        $placed->assertCreated()
            ->assertJsonPath('data.kode_rak', 'E-01')
            ->assertJsonPath('data.is_active', true);

        $placementId = $placed->json('data.id_penempatan');
        $this->assertEquals(Cucian::STATUS_SIAP_DIAMBIL, $cucian->fresh()->status_cucian);

        $this->postJson("/api/storages/{$placementId}/move", [
            'id_rak_tujuan' => $rack1->id_rak,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['id_rak_tujuan']);

        $this->postJson("/api/storages/{$placementId}/move", [
            'id_rak_tujuan' => $rack2->id_rak,
        ])->assertOk()
            ->assertJsonPath('data.kode_rak', 'E-02');

        $this->getJson('/api/storages?status=active')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('summary.active', 1)
            ->assertJsonPath('summary.released', 1);
    }

    public function test_reports_api_owner_only_and_date_validation(): void
    {
        $owner = $this->createUser(User::ROLE_PEMILIK, 'owner@boimlaundry.test');
        $gudang = $this->createUser(User::ROLE_MANAJEMEN_GUDANG, 'gudang@boimlaundry.test');

        Rak::create(['kode_rak' => 'F-01', 'nama_rak' => 'Report Rack', 'kapasitas_kg' => 25, 'aktif' => true]);

        Sanctum::actingAs($gudang);
        $this->getJson('/api/reports')->assertForbidden();

        Sanctum::actingAs($owner);
        $this->getJson('/api/reports?start_date=2026-12-30&end_date=2026-12-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['end_date']);

        $this->getJson('/api/reports?start_date=2026-12-01&end_date=2026-12-31')
            ->assertOk()
            ->assertJsonStructure([
                'period' => ['start_date', 'end_date'],
                'filters' => ['payment_status', 'search'],
                'summary' => ['total_transactions', 'paid_count', 'unpaid_count', 'paid_revenue', 'unpaid_amount', 'total_billed'],
                'transactions',
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);
    }
}
