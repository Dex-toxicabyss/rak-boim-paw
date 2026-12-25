<?php

namespace Tests\Feature;

use App\Models\Cucian;
use App\Models\PenempatanRak;
use App\Models\Rak;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorageAndReportFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_export_neutralizes_formulas_and_preserves_normal_text_and_numbers(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik', 'name' => '=1+1']);
        $rack = $this->makeRack(['kode_rak' => '+SUM(1,2)']);
        $receipt = $this->makeCucian($owner, ['no_nota' => '@SUM(1,2)']);
        PenempatanRak::create([
            'id_cucian' => $receipt->id_cucian,
            'id_rak' => $rack->id_rak,
            'dicatat_oleh' => $owner->id,
            'berat_kg' => 2.5,
            'masuk_rak_pada' => now(),
        ]);

        foreach (['=1+1', '+1+1', '-1+1', '@SUM(1,2)', '  =1+1', "\t=1+1", "\r=1+1", "\n=1+1", 'Dewi, "Laundry"', 'Éka'] as $name) {
            $receipt->update(['nama_pelanggan' => $name]);
            $response = $this->actingAs($owner)->get(route('reports.export.csv'))->assertOk();
            $stream = fopen('php://memory', 'r+');
            fwrite($stream, $response->streamedContent());
            rewind($stream);
            $header = fgetcsv($stream, 0, ',', '"', '');
            $row = fgetcsv($stream, 0, ',', '"', '');
            fclose($stream);

            $expected = in_array($name, ['Dewi, "Laundry"', 'Éka'], true) ? $name : "'".$name;
            $this->assertCount(7, $header);
            $this->assertSame(["'@SUM(1,2)", $expected, "'+SUM(1,2)", '2.50', "'=1+1"], array_slice($row, 0, 5));
        }
    }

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
            ->assertOk()
            ->assertSee('Operational Reports')
            ->assertSee('Export CSV');

        $response = $this->actingAs($owner)
            ->get(route('reports.export.csv'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
    }

    public function test_database_seeder_includes_placement_demo_data_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);

        $count = PenempatanRak::count();
        $this->assertGreaterThan(0, $count);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($count, PenempatanRak::count());
        $rakSatu = Rak::where('kode_rak', 'RAK-01')->firstOrFail();
        $this->assertDatabaseHas('penempatan_rak', [
            'id_rak' => $rakSatu->id_rak,
            'keluar_rak_pada' => null,
        ]);

        $pickedUpReceipt = Cucian::where('no_nota', 'RB-DEMO-0003')->firstOrFail();
        $this->assertDatabaseMissing('penempatan_rak', [
            'id_cucian' => $pickedUpReceipt->id_cucian,
        ]);
    }

    public function test_placing_and_moving_laundry_preserves_history(): void
    {
        $staff = User::factory()->create(['role' => 'manajemen_gudang']);
        $rakAsal = $this->makeRack(['kode_rak' => 'RAK-A1', 'nama_rak' => 'Rak Asal']);
        $rakTujuan = $this->makeRack(['kode_rak' => 'RAK-B1', 'nama_rak' => 'Rak Tujuan']);
        $cucian = $this->makeCucian($staff, ['no_nota' => 'NOTA-TEST-001']);

        $this->actingAs($staff)
            ->post(route('storages.store'), [
                'id_cucian' => $cucian->id_cucian,
                'id_rak' => $rakAsal->id_rak,
                'berat_kg' => 5.5,
            ])
            ->assertRedirect(route('storages.index'));

        $penempatan = PenempatanRak::firstOrFail();
        $this->assertSame(Cucian::STATUS_SIAP_DIAMBIL, $cucian->fresh()->status_cucian);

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

    public function test_store_rejects_inactive_rack_and_picked_up_or_deleted_receipt(): void
    {
        $staff = User::factory()->create(['role' => 'manajemen_gudang']);
        $activeRack = $this->makeRack(['kode_rak' => 'RAK-ACT', 'nama_rak' => 'Active Rack']);
        $inactiveRack = $this->makeRack([
            'kode_rak' => 'RAK-OFF',
            'nama_rak' => 'Inactive Rack',
            'aktif' => false,
        ]);
        $readyReceipt = $this->makeCucian($staff, ['no_nota' => 'RB-READY']);
        $pickedUpReceipt = $this->makeCucian($staff, [
            'no_nota' => 'RB-PICKED',
            'status_cucian' => Cucian::STATUS_SUDAH_DIAMBIL,
        ]);
        $deletedReceipt = $this->makeCucian($staff, [
            'no_nota' => 'RB-DELETED',
            'dihapus_pada' => now(),
        ]);

        $this->actingAs($staff)
            ->post(route('storages.store'), [
                'id_cucian' => $readyReceipt->id_cucian,
                'id_rak' => $inactiveRack->id_rak,
                'berat_kg' => 2,
            ])
            ->assertSessionHasErrors('id_rak');

        $this->actingAs($staff)
            ->post(route('storages.store'), [
                'id_cucian' => $pickedUpReceipt->id_cucian,
                'id_rak' => $activeRack->id_rak,
                'berat_kg' => 2,
            ])
            ->assertSessionHasErrors('id_cucian');

        $this->actingAs($staff)
            ->post(route('storages.store'), [
                'id_cucian' => $deletedReceipt->id_cucian,
                'id_rak' => $activeRack->id_rak,
                'berat_kg' => 2,
            ])
            ->assertSessionHasErrors('id_cucian');

        $this->assertDatabaseCount('penempatan_rak', 0);
    }

    public function test_store_prevents_duplicate_active_placement_and_capacity_overflow(): void
    {
        $staff = User::factory()->create(['role' => 'manajemen_gudang']);
        $rakKecil = $this->makeRack(['kode_rak' => 'RAK-KECIL', 'kapasitas_kg' => 10]);
        $rakBesar = $this->makeRack(['kode_rak' => 'RAK-BESAR', 'kapasitas_kg' => 20]);
        $cucianSatu = $this->makeCucian($staff, ['no_nota' => 'RB-DUP-1']);
        $cucianDua = $this->makeCucian($staff, ['no_nota' => 'RB-DUP-2']);

        $this->actingAs($staff)
            ->post(route('storages.store'), [
                'id_cucian' => $cucianSatu->id_cucian,
                'id_rak' => $rakKecil->id_rak,
                'berat_kg' => 7,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($staff)
            ->post(route('storages.store'), [
                'id_cucian' => $cucianSatu->id_cucian,
                'id_rak' => $rakBesar->id_rak,
                'berat_kg' => 1,
            ])
            ->assertSessionHasErrors('id_cucian');

        $this->actingAs($staff)
            ->post(route('storages.store'), [
                'id_cucian' => $cucianDua->id_cucian,
                'id_rak' => $rakKecil->id_rak,
                'berat_kg' => 4,
            ])
            ->assertSessionHasErrors('berat_kg');

        $this->assertDatabaseCount('penempatan_rak', 1);
        $this->assertSame(Cucian::STATUS_DIPROSES, $cucianDua->fresh()->status_cucian);

        $this->actingAs($staff)
            ->post(route('storages.store'), [
                'id_cucian' => $cucianDua->id_cucian,
                'id_rak' => $rakKecil->id_rak,
                'berat_kg' => 3,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('penempatan_rak', 2);
    }

    public function test_move_rejects_inactive_destination_capacity_overflow_released_item_and_picked_up_receipt(): void
    {
        $staff = User::factory()->create(['role' => 'manajemen_gudang']);
        $rakAsal = $this->makeRack(['kode_rak' => 'RAK-ASAL', 'kapasitas_kg' => 50]);
        $rakKecil = $this->makeRack(['kode_rak' => 'RAK-KECIL', 'kapasitas_kg' => 4]);
        $rakNonaktif = $this->makeRack([
            'kode_rak' => 'RAK-OFF',
            'kapasitas_kg' => 50,
            'aktif' => false,
        ]);
        $rakTujuan = $this->makeRack(['kode_rak' => 'RAK-TUJUAN', 'kapasitas_kg' => 50]);
        $cucian = $this->makeCucian($staff, ['no_nota' => 'RB-MOVE-1']);

        $this->actingAs($staff)
            ->post(route('storages.store'), [
                'id_cucian' => $cucian->id_cucian,
                'id_rak' => $rakAsal->id_rak,
                'berat_kg' => 5,
            ])
            ->assertSessionHasNoErrors();

        $penempatan = PenempatanRak::firstOrFail();

        $this->actingAs($staff)
            ->post(route('storages.move', $penempatan), ['id_rak_tujuan' => $rakKecil->id_rak])
            ->assertSessionHasErrors('id_rak_tujuan');

        $this->actingAs($staff)
            ->post(route('storages.move', $penempatan), ['id_rak_tujuan' => $rakNonaktif->id_rak])
            ->assertSessionHasErrors('id_rak_tujuan');

        $this->actingAs($staff)
            ->post(route('storages.move', $penempatan), ['id_rak_tujuan' => $rakAsal->id_rak])
            ->assertSessionHasErrors('id_rak_tujuan');

        $this->assertNull($penempatan->fresh()->keluar_rak_pada);
        $this->assertDatabaseCount('penempatan_rak', 1);

        $this->actingAs($staff)
            ->post(route('storages.move', $penempatan), ['id_rak_tujuan' => $rakTujuan->id_rak])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($penempatan->fresh()->keluar_rak_pada);
        $this->assertDatabaseCount('penempatan_rak', 2);

        $this->actingAs($staff)
            ->post(route('storages.move', $penempatan), ['id_rak_tujuan' => $rakAsal->id_rak])
            ->assertSessionHasErrors('id_rak_tujuan');

        $cucianAktif = $this->makeCucian($staff, ['no_nota' => 'RB-MOVE-PICKED']);
        $this->actingAs($staff)
            ->post(route('storages.store'), [
                'id_cucian' => $cucianAktif->id_cucian,
                'id_rak' => $rakAsal->id_rak,
                'berat_kg' => 2,
            ])
            ->assertSessionHasNoErrors();

        $penempatanAktif = PenempatanRak::where('id_cucian', $cucianAktif->id_cucian)
            ->whereNull('keluar_rak_pada')
            ->firstOrFail();
        $cucianAktif->update(['status_cucian' => Cucian::STATUS_SUDAH_DIAMBIL]);

        $this->actingAs($staff)
            ->post(route('storages.move', $penempatanAktif), ['id_rak_tujuan' => $rakTujuan->id_rak])
            ->assertSessionHasErrors('id_rak_tujuan');

        $this->assertNull($penempatanAktif->fresh()->keluar_rak_pada);
    }

    public function test_reports_reject_invalid_or_reversed_date_ranges(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);

        $this->actingAs($owner)
            ->get(route('reports.index', ['start_date' => 'not-a-date']))
            ->assertSessionHasErrors('start_date');

        $this->actingAs($owner)
            ->get(route('reports.index', [
                'start_date' => '2026-05-10',
                'end_date' => '2026-05-01',
            ]))
            ->assertSessionHasErrors('end_date');

        $this->actingAs($owner)
            ->get(route('reports.export.csv', ['end_date' => '2026-13-40']))
            ->assertSessionHasErrors('end_date');
    }

    public function test_storage_index_accepts_rack_query_alias_and_filters_by_rack(): void
    {
        $staff = User::factory()->create(['role' => 'manajemen_gudang']);
        $rakSatu = $this->makeRack(['kode_rak' => 'RAK-F1', 'kapasitas_kg' => 20]);
        $rakDua = $this->makeRack(['kode_rak' => 'RAK-F2', 'kapasitas_kg' => 20]);
        $cucianSatu = $this->makeCucian($staff, ['no_nota' => 'RB-FILTER-1']);
        $cucianDua = $this->makeCucian($staff, ['no_nota' => 'RB-FILTER-2']);

        PenempatanRak::create([
            'id_cucian' => $cucianSatu->id_cucian,
            'id_rak' => $rakSatu->id_rak,
            'dicatat_oleh' => $staff->id,
            'berat_kg' => 2,
            'masuk_rak_pada' => now(),
        ]);
        PenempatanRak::create([
            'id_cucian' => $cucianDua->id_cucian,
            'id_rak' => $rakDua->id_rak,
            'dicatat_oleh' => $staff->id,
            'berat_kg' => 3,
            'masuk_rak_pada' => now(),
        ]);

        $this->actingAs($staff)
            ->get(route('storages.index', ['rack' => $rakSatu->id_rak]))
            ->assertOk()
            ->assertSee('RB-FILTER-1')
            ->assertDontSee('RB-FILTER-2');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeRack(array $overrides = []): Rak
    {
        return Rak::create(array_merge([
            'kode_rak' => 'RAK-'.strtoupper(uniqid()),
            'nama_rak' => 'Test Rack',
            'kapasitas_kg' => 50,
            'aktif' => true,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeCucian(User $staff, array $overrides = []): Cucian
    {
        $suffix = strtoupper(uniqid());

        return Cucian::create(array_merge([
            'no_nota' => 'RB-TEST-'.$suffix,
            'kode_lacak' => 'TRK-'.$suffix,
            'nama_pelanggan' => 'Test Customer',
            'status_cucian' => Cucian::STATUS_DIPROSES,
            'diterima_oleh' => $staff->id,
        ], $overrides));
    }
}
