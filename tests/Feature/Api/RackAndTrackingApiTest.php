<?php

namespace Tests\Feature\Api;

use App\Models\Cucian;
use App\Models\PenempatanRak;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RackAndTrackingApiTest extends TestCase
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

    public function test_public_tracking_api_finds_receipt_by_tracking_code_or_nota_and_hides_deleted(): void
    {
        $kasir = $this->createUser(User::ROLE_KASIR, 'kasir@boimlaundry.test');
        $rack = Rak::create([
            'kode_rak' => 'A-01',
            'nama_rak' => 'Main Shelf',
            'kapasitas_kg' => 25,
            'aktif' => true,
        ]);
        $cucian = Cucian::create([
            'no_nota' => 'RB-20261227-1001',
            'kode_lacak' => 'TRK-ABC123',
            'nama_pelanggan' => 'Budi',
            'diterima_oleh' => $kasir->id,
            'tanggal_masuk' => now(),
            'status_cucian' => Cucian::STATUS_SIAP_DIAMBIL,
            'status_bayar' => Cucian::BAYAR_LUNAS,
            'jumlah_bayar' => 15000,
        ]);
        PenempatanRak::create([
            'id_cucian' => $cucian->id_cucian,
            'id_rak' => $rack->id_rak,
            'dicatat_oleh' => $kasir->id,
            'berat_kg' => 5.5,
            'masuk_rak_pada' => now(),
        ]);

        $this->getJson('/api/tracking/trk-abc123')
            ->assertOk()
            ->assertJsonPath('data.nota', 'RB-20261227-1001')
            ->assertJsonPath('data.status_label', 'Ready for Pickup')
            ->assertJsonPath('data.is_paid', true)
            ->assertJsonPath('data.rack_label', 'A-01 · Main Shelf');

        $this->getJson('/api/tracking/RB-20261227-1001')
            ->assertOk()
            ->assertJsonPath('data.tracking_code', 'TRK-ABC123');

        $cucian->update(['dihapus_pada' => now()]);

        $this->getJson('/api/tracking/TRK-ABC123')->assertNotFound();
        $this->getJson('/api/tracking/TRK-MISSING')->assertNotFound();
    }

    public function test_racks_api_requires_owner_or_warehouse_manager(): void
    {
        $kasir = $this->createUser(User::ROLE_KASIR, 'kasir@boimlaundry.test');

        $this->getJson('/api/racks')->assertUnauthorized();

        Sanctum::actingAs($kasir);
        $this->getJson('/api/racks')->assertForbidden();
        $this->postJson('/api/racks', [])->assertForbidden();
    }

    public function test_rack_crud_and_active_load_guards(): void
    {
        $gudang = $this->createUser(User::ROLE_MANAJEMEN_GUDANG, 'gudang@boimlaundry.test');
        Sanctum::actingAs($gudang);

        $created = $this->postJson('/api/racks', [
            'kode_rak' => 'b-02',
            'nama_rak' => 'Overflow Rack',
            'kapasitas_kg' => 20,
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.kode_rak', 'B-02')
            ->assertJsonPath('data.aktif', true);

        $rackId = $created->json('data.id_rak');

        $this->getJson('/api/racks?q=b-02')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('summary.total', 1);

        $cucian = Cucian::create([
            'no_nota' => 'RB-20261227-2002',
            'kode_lacak' => 'TRK-LOAD01',
            'nama_pelanggan' => 'Siti',
            'diterima_oleh' => $gudang->id,
            'tanggal_masuk' => now(),
            'status_cucian' => Cucian::STATUS_SIAP_DIAMBIL,
            'status_bayar' => Cucian::BAYAR_BELUM_LUNAS,
        ]);
        PenempatanRak::create([
            'id_cucian' => $cucian->id_cucian,
            'id_rak' => $rackId,
            'dicatat_oleh' => $gudang->id,
            'berat_kg' => 12,
            'masuk_rak_pada' => now(),
        ]);

        $this->getJson("/api/racks/{$rackId}")
            ->assertOk()
            ->assertJsonPath('data.beban_aktif_kg', 12)
            ->assertJsonPath('data.persen', 60);

        $this->putJson("/api/racks/{$rackId}", [
            'kode_rak' => 'B-02',
            'nama_rak' => 'Overflow Rack',
            'kapasitas_kg' => 10,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['kapasitas_kg']);

        $this->patchJson("/api/racks/{$rackId}/toggle")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['rak']);

        PenempatanRak::where('id_rak', $rackId)->update(['keluar_rak_pada' => now()]);

        $this->putJson("/api/racks/{$rackId}", [
            'kode_rak' => 'B-02',
            'nama_rak' => 'Overflow Rack Updated',
            'kapasitas_kg' => 15,
        ])->assertOk()
            ->assertJsonPath('data.kapasitas_kg', 15);

        $this->patchJson("/api/racks/{$rackId}/toggle")
            ->assertOk()
            ->assertJsonPath('data.aktif', false);
    }
}
