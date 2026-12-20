<?php

namespace Tests\Feature;

use App\Models\Cucian;
use App\Models\PenempatanRak;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorageAndReportFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_warehouse_staff_can_access_storages_but_cannot_access_reports(): void
    {
        $staff = User::factory()->create(['role' => 'manajemen_gudang']);

        $this->actingAs($staff)
            ->get(route('storages.index'))
            ->assertOk();

        $this->actingAs($staff)
            ->get(route('reports.index'))
            ->assertForbidden();
    }

    public function test_owner_can_access_reports_and_export_csv(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);

        $this->actingAs($owner)
            ->get(route('reports.index'))
            ->assertOk();

        $response = $this->actingAs($owner)
            ->get(route('reports.export.csv'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
    }

    public function test_placing_and_moving_laundry_preserves_history(): void
    {
        $staff = User::factory()->create(['role' => 'manajemen_gudang']);
        $rakAsal = Rak::create([
            'kode_rak' => 'RAK-A1',
            'nama_rak' => 'Rak Asal',
            'kapasitas_kg' => 50,
            'aktif' => true,
        ]);
        $rakTujuan = Rak::create([
            'kode_rak' => 'RAK-B1',
            'nama_rak' => 'Rak Tujuan',
            'kapasitas_kg' => 50,
            'aktif' => true,
        ]);
        $cucian = Cucian::create([
            'no_nota' => 'NOTA-TEST-001',
            'kode_lacak' => 'TRK-TEST-001',
            'nama_pelanggan' => 'Budi Santoso',
            'status_cucian' => 'dicuci',
            'diterima_oleh' => $staff->id,
        ]);

        // Simpan ke rak asal
        $this->actingAs($staff)
            ->post(route('storages.store'), [
                'id_cucian' => $cucian->id_cucian,
                'id_rak' => $rakAsal->id_rak,
                'berat_kg' => 5.5,
            ])
            ->assertRedirect(route('storages.index'));

        $penempatan = PenempatanRak::firstOrFail();

        // Pindah ke rak tujuan
        $this->actingAs($staff)
            ->post(route('storages.move', $penempatan->id_penempatan), [
                'id_rak_asal' => $rakAsal->id_rak,
                'id_rak_tujuan' => $rakTujuan->id_rak,
            ])
            ->assertRedirect(route('storages.index'));

        $this->assertNotNull($penempatan->fresh()->keluar_rak_pada);
        $this->assertDatabaseHas('penempatan_rak', [
            'id_cucian' => $cucian->id_cucian,
            'id_rak' => $rakTujuan->id_rak,
            'keluar_rak_pada' => null,
        ]);
    }
}
