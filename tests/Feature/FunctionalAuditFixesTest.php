<?php

namespace Tests\Feature;

use App\Models\Cucian;
use App\Models\Layanan;
use App\Models\PenempatanRak;
use App\Models\PermintaanHapus;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FunctionalAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_excludes_inactive_racks_separates_kpis_formats_mixed_units_and_builds_sales_chart(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_PEMILIK]);
        $kasir = User::factory()->create(['role' => User::ROLE_KASIR]);

        $activeRack = Rak::create(['kode_rak' => 'RAK-ACT', 'nama_rak' => 'Active Rack', 'kapasitas_kg' => 20, 'aktif' => true]);
        Rak::create(['kode_rak' => 'RAK-OFF', 'nama_rak' => 'Inactive Rack', 'kapasitas_kg' => 100, 'aktif' => false]);

        $kg = Layanan::create(['nama_layanan' => 'Cuci Kiloan', 'kategori' => 'kiloan', 'satuan' => 'kg', 'tarif_aktif' => 8000, 'minimal_jumlah' => 1, 'durasi_jam' => 24, 'aktif' => true]);
        $pcs = Layanan::create(['nama_layanan' => 'Bedcover', 'kategori' => 'satuan', 'satuan' => 'pcs', 'tarif_aktif' => 30000, 'minimal_jumlah' => 1, 'durasi_jam' => 48, 'aktif' => true]);

        $r1 = Cucian::create([
            'no_nota' => 'RB-MIX-01',
            'kode_lacak' => 'TRK-MIX01',
            'nama_pelanggan' => 'Mixed Unit',
            'diterima_oleh' => $kasir->id,
            'tanggal_masuk' => now(),
            'status_cucian' => Cucian::STATUS_DIPROSES,
            'status_bayar' => Cucian::BAYAR_LUNAS,
            'jumlah_bayar' => 58000,
            'dibayar_pada' => now(),
        ]);
        $r1->details()->createMany([
            ['id_layanan' => $kg->id_layanan, 'jumlah' => 3.5, 'tarif_saat_transaksi' => 8000],
            ['id_layanan' => $pcs->id_layanan, 'jumlah' => 1, 'tarif_saat_transaksi' => 30000],
        ]);

        $r2 = Cucian::create([
            'no_nota' => 'RB-RDY-02',
            'kode_lacak' => 'TRK-RDY02',
            'nama_pelanggan' => 'Ready Item',
            'diterima_oleh' => $kasir->id,
            'tanggal_masuk' => now()->subMonth(),
            'status_cucian' => Cucian::STATUS_SIAP_DIAMBIL,
            'status_bayar' => Cucian::BAYAR_BELUM_LUNAS,
        ]);
        $r2->details()->create(['id_layanan' => $kg->id_layanan, 'jumlah' => 2, 'tarif_saat_transaksi' => 8000]);

        PenempatanRak::create([
            'id_cucian' => $r2->id_cucian,
            'id_rak' => $activeRack->id_rak,
            'dicatat_oleh' => $owner->id,
            'berat_kg' => 2,
            'masuk_rak_pada' => now(),
        ]);

        $resp = $this->actingAs($owner)->get(route('dashboard', ['period' => 'month']));
        $resp->assertOk()
            ->assertViewHas('kpis', fn (array $k): bool => $k['total_active'] === 2 && $k['ready_pickup'] === 1)
            ->assertViewHas('warehouseCapacity', fn (array $c): bool => (float) $c['max_capacity_kg'] === 20.0)
            ->assertViewHas('chartPeriod', 'month')
            ->assertSee('Sales Overview')
            ->assertSee('Weekly')
            ->assertSee('Monthly')
            ->assertSee('3.50 Kg · 1 Pcs')
            ->assertDontSee('RAK-OFF');
    }

    public function test_racks_and_laundries_correlate_bidirectionally_and_storages_avoids_duplicate_toast(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_PEMILIK]);
        $rack = Rak::create(['kode_rak' => 'RAK-COR', 'nama_rak' => 'Correlation Rack', 'kapasitas_kg' => 30, 'aktif' => true]);
        $cucian = Cucian::create([
            'no_nota' => 'RB-COR-01',
            'kode_lacak' => 'TRK-COR01',
            'nama_pelanggan' => 'Budi Rack',
            'diterima_oleh' => $owner->id,
            'tanggal_masuk' => now(),
            'status_cucian' => Cucian::STATUS_DIPROSES,
            'status_bayar' => Cucian::BAYAR_BELUM_LUNAS,
        ]);

        $this->actingAs($owner)->post(route('storages.store'), [
            'id_cucian' => $cucian->id_cucian,
            'id_rak' => $rack->id_rak,
            'berat_kg' => 5.25,
            'redirect_to' => 'racks',
        ])->assertRedirect(route('racks.index'));

        $this->actingAs($owner)->get(route('racks.index'))
            ->assertOk()
            ->assertSee('RB-COR-01')
            ->assertSee('Budi Rack')
            ->assertSee(route('laundries.show', $cucian));

        $this->actingAs($owner)->get(route('laundries.index'))
            ->assertOk()
            ->assertSee('RAK-COR');

        $storagesHtml = $this->actingAs($owner)
            ->withSession(['success' => 'Placed once'])
            ->get(route('storages.index'))
            ->assertOk()
            ->getContent();
        $this->assertSame(1, substr_count($storagesHtml, 'Placed once'));
    }

    public function test_owner_editing_another_owner_preserves_owner_option_and_edit_approval_resets_paid_if_total_rises(): void
    {
        $owner1 = User::factory()->create(['role' => User::ROLE_PEMILIK]);
        $owner2 = User::factory()->create(['role' => User::ROLE_PEMILIK, 'name' => 'Second Owner']);
        $kasir = User::factory()->create(['role' => User::ROLE_KASIR]);

        $this->actingAs($owner1)->get(route('users.edit', $owner2))
            ->assertOk()
            ->assertSee('value="pemilik" selected', false);

        $svc = Layanan::create(['nama_layanan' => 'Regular Wash', 'kategori' => 'kiloan', 'satuan' => 'kg', 'tarif_aktif' => 10000, 'minimal_jumlah' => 1, 'durasi_jam' => 24, 'aktif' => true]);
        $receipt = Cucian::create([
            'no_nota' => 'RB-PAID-01',
            'kode_lacak' => 'TRK-PAID01',
            'nama_pelanggan' => 'Siti',
            'diterima_oleh' => $kasir->id,
            'tanggal_masuk' => now(),
            'status_cucian' => Cucian::STATUS_SIAP_DIAMBIL,
            'status_bayar' => Cucian::BAYAR_LUNAS,
            'jumlah_bayar' => 20000,
            'dibayar_pada' => now(),
        ]);
        $receipt->details()->create(['id_layanan' => $svc->id_layanan, 'jumlah' => 2, 'tarif_saat_transaksi' => 10000]);

        $this->actingAs($kasir)->post(route('laundries.request-edit', $receipt), [
            'nama_pelanggan_baru' => 'Siti Aisyah',
            'jumlah' => [$svc->id_layanan => 4],
            'alasan_pengajuan' => 'Customer actually dropped off 4 kg instead of 2 kg.',
        ])->assertRedirect(route('laundries.show', $receipt));

        $appeal = PermintaanHapus::firstOrFail();
        $this->actingAs($owner1)->post(route('edit-approvals.approve', $appeal))->assertRedirect();

        $receipt->refresh();
        $this->assertSame('Siti Aisyah', $receipt->nama_pelanggan);
        $this->assertSame(Cucian::BAYAR_BELUM_LUNAS, $receipt->status_bayar);
        $this->assertSame('0.00', $receipt->jumlah_bayar);
        $this->assertNull($receipt->dibayar_pada);
    }

    public function test_reports_filter_by_tanggal_masuk_and_payment_status_excluding_rack_logs(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_PEMILIK]);
        $svc = Layanan::create(['nama_layanan' => 'Wash', 'kategori' => 'kiloan', 'satuan' => 'kg', 'tarif_aktif' => 10000, 'minimal_jumlah' => 1, 'durasi_jam' => 24, 'aktif' => true]);

        $paid = Cucian::create([
            'no_nota' => 'RB-RPT-PAID',
            'kode_lacak' => 'TRK-RPT1',
            'nama_pelanggan' => 'Paid Buyer',
            'diterima_oleh' => $owner->id,
            'tanggal_masuk' => now(),
            'status_cucian' => Cucian::STATUS_SIAP_DIAMBIL,
            'status_bayar' => Cucian::BAYAR_LUNAS,
            'jumlah_bayar' => 30000,
            'dibayar_pada' => now(),
        ]);
        $paid->details()->create(['id_layanan' => $svc->id_layanan, 'jumlah' => 3, 'tarif_saat_transaksi' => 10000]);

        $unpaid = Cucian::create([
            'no_nota' => 'RB-RPT-UNPAID',
            'kode_lacak' => 'TRK-RPT2',
            'nama_pelanggan' => 'Unpaid Buyer',
            'diterima_oleh' => $owner->id,
            'tanggal_masuk' => now(),
            'status_cucian' => Cucian::STATUS_DIPROSES,
            'status_bayar' => Cucian::BAYAR_BELUM_LUNAS,
        ]);
        $unpaid->details()->create(['id_layanan' => $svc->id_layanan, 'jumlah' => 2, 'tarif_saat_transaksi' => 10000]);

        $this->actingAs($owner)->get(route('reports.index', ['payment_status' => 'lunas']))
            ->assertOk()
            ->assertSee('RB-RPT-PAID')
            ->assertDontSee('RB-RPT-UNPAID')
            ->assertDontSee('Rack Utilization Summary')
            ->assertViewHas('summary', fn (array $s): bool => (float) $s['paid_revenue'] === 30000.0 && $s['total_transactions'] === 1);
    }
}
