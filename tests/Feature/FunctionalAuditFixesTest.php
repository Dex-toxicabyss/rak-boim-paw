<?php

namespace Tests\Feature;

use App\Models\Cucian;
use App\Models\Layanan;
use App\Models\PenempatanRak;
use App\Models\PermintaanHapus;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FunctionalAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_excludes_inactive_racks_separates_kpis_formats_mixed_units_and_builds_sales_chart(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_PEMILIK]);
        $gudang = User::factory()->create(['role' => User::ROLE_MANAJEMEN_GUDANG]);
        $kasir = User::factory()->create(['role' => User::ROLE_KASIR]);

        $activeRack = Rak::create(['kode_rak' => 'RAK-ACT', 'nama_rak' => 'Active Rack', 'kapasitas_kg' => 20, 'aktif' => true]);
        Rak::create(['kode_rak' => 'RAK-OFF', 'nama_rak' => 'Inactive Rack', 'kapasitas_kg' => 100, 'aktif' => false]);
        for ($i = 1; $i <= 6; $i++) {
            Rak::create(['kode_rak' => "RAK-0{$i}", 'nama_rak' => "Extra {$i}", 'kapasitas_kg' => 10, 'aktif' => true]);
        }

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
            ->assertViewHas('warehouseCapacity', fn (array $c): bool => (float) $c['max_capacity_kg'] === 80.0)
            ->assertViewHas('chartPeriod', 'month')
            ->assertViewHas('salesChart', fn (array $chart): bool => ($chart['month']['total_paid_revenue'] ?? 0) === 58000.0
                && ($chart['month']['total_billed'] ?? 0) === 74000.0
                && ($chart['month']['unpaid_amount'] ?? 0) === 16000.0
                && ($chart['month']['collection_rate'] ?? 0) === 78
                && count($chart['month']['y_ticks'] ?? []) === 5
                && count($chart['month']['tx_ticks'] ?? []) === 5
                && ! empty($chart['month']['peak_label']))
            ->assertSee('Sales Overview')
            ->assertSee('Revenue')
            ->assertSee('Orders')
            ->assertSee('Bars')
            ->assertSee('Trend')
            ->assertSee('Collected')
            ->assertSee('Outstanding')
            ->assertSee('78% collected')
            ->assertSee('Peak Month')
            ->assertSee('Open Sales Report')
            ->assertSee('reports?start_date=', false)
            ->assertSee('7 active rack slots')
            ->assertSee('RAK-ACT')
            ->assertSee('RAK-06')
            ->assertSee('Weekly')
            ->assertSee('Monthly')
            ->assertSee('3.50 Kg · 1 Pcs')
            ->assertDontSee('RAK-OFF');

        // Cashier must NOT receive Owner /reports drilldown links inside the chart.
        $this->actingAs($kasir)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sales Overview')
            ->assertDontSee('Open Sales Report')
            ->assertDontSee('reports?start_date=', false);

        // Warehouse manager quick action must point to storages instead of forbidden laundries.create.
        $this->actingAs($gudang)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Place to Rack')
            ->assertDontSee('+ Add Laundry');

        // Rack inventory total capacity excludes inactive racks.
        $this->actingAs($owner)->get(route('racks.index'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $s): bool => (float) $s['total_capacity_kg'] === 80.0);
        Sanctum::actingAs($owner);
        $this->getJson('/api/racks')->assertOk()->assertJsonPath('summary.total_capacity_kg', 80);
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

        // With only 1 active rack, Move button / Move Rack form must not be rendered.
        $this->actingAs($owner)->get(route('racks.index'))
            ->assertOk()
            ->assertSee('RB-COR-01')
            ->assertSee('Budi Rack')
            ->assertSee(route('laundries.show', $cucian))
            ->assertDontSee('move-placement-modal-');

        $this->actingAs($owner)->get(route('laundries.show', $cucian))
            ->assertOk()
            ->assertSee('Edit Name')
            ->assertDontSee('Move to Another Rack');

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

    public function test_payment_cash_and_change_persist_and_appear_in_services_table(): void
    {
        $kasir = User::factory()->create(['role' => User::ROLE_KASIR]);
        $svc = Layanan::create(['nama_layanan' => 'Regular Wash', 'kategori' => 'kiloan', 'satuan' => 'kg', 'tarif_aktif' => 10200, 'minimal_jumlah' => 1, 'durasi_jam' => 24, 'aktif' => true]);

        $receipt = Cucian::create([
            'no_nota' => 'RB-CASH-01',
            'kode_lacak' => 'TRK-CASH01',
            'nama_pelanggan' => 'Cash Buyer',
            'diterima_oleh' => $kasir->id,
            'tanggal_masuk' => now(),
            'status_cucian' => Cucian::STATUS_SIAP_DIAMBIL,
            'status_bayar' => Cucian::BAYAR_BELUM_LUNAS,
        ]);
        $receipt->details()->create(['id_layanan' => $svc->id_layanan, 'jumlah' => 10, 'tarif_saat_transaksi' => 10200]);

        $this->actingAs($kasir)->patch(route('laundries.pay', $receipt), ['uang_diterima' => 200000])
            ->assertRedirect(route('laundries.show', $receipt));

        $receipt->refresh();
        $this->assertSame('102000.00', $receipt->jumlah_bayar);
        $this->assertSame('200000.00', $receipt->uang_diterima);
        $this->assertSame('98000.00', $receipt->kembalian);

        $this->actingAs($kasir)->get(route('laundries.show', $receipt))
            ->assertOk()
            ->assertSee('Payment (Cash Received)')
            ->assertSee('Rp 200.000,00')
            ->assertSee('Change')
            ->assertSee('Rp 98.000,00');
    }

    public function test_paid_receipt_edit_lowering_total_tracks_refund_due_blocks_pickup_and_shows_history_modal(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_PEMILIK]);
        $gudang = User::factory()->create(['role' => User::ROLE_MANAJEMEN_GUDANG]);
        $kasir = User::factory()->create(['role' => User::ROLE_KASIR]);
        $svc = Layanan::create(['nama_layanan' => 'Wash Iron', 'kategori' => 'kiloan', 'satuan' => 'kg', 'tarif_aktif' => 10000, 'minimal_jumlah' => 1, 'durasi_jam' => 24, 'aktif' => true]);

        $receipt = Cucian::create([
            'no_nota' => 'RB-REF-01',
            'kode_lacak' => 'TRK-REF01',
            'nama_pelanggan' => 'Refund Buyer',
            'diterima_oleh' => $kasir->id,
            'tanggal_masuk' => now(),
            'status_cucian' => Cucian::STATUS_SIAP_DIAMBIL,
            'status_bayar' => Cucian::BAYAR_BELUM_LUNAS,
        ]);
        $receipt->details()->create(['id_layanan' => $svc->id_layanan, 'jumlah' => 15, 'tarif_saat_transaksi' => 10000]);

        $this->actingAs($kasir)->patch(route('laundries.pay', $receipt), ['uang_diterima' => 200000]);
        $this->assertSame('150000.00', $receipt->fresh()->jumlah_bayar);

        // Cashier appeals quantity down from 15 kg (150k) to 10.2 kg (102k)
        $this->actingAs($kasir)->post(route('laundries.request-edit', $receipt), [
            'nama_pelanggan_baru' => 'Refund Buyer',
            'jumlah' => [$svc->id_layanan => 10.2],
            'alasan_pengajuan' => 'Scale recount showed 10.2 kg instead of 15 kg.',
        ])->assertRedirect(route('laundries.show', $receipt));

        // While appeal is pending, pickup must be blocked
        $this->actingAs($kasir)->patch(route('laundries.pickup', $receipt))
            ->assertSessionHas('error');
        $this->assertSame(Cucian::STATUS_SIAP_DIAMBIL, $receipt->fresh()->status_cucian);

        $appeal = PermintaanHapus::firstOrFail();
        $this->actingAs($gudang)->post(route('edit-approvals.approve', $appeal))->assertRedirect();

        $receipt->refresh();
        $this->assertSame('150000.00', $receipt->jumlah_bayar);
        $this->assertSame('48000.00', $receipt->selisih_bayar);
        $this->assertTrue($receipt->hasPendingRefund());

        // Warehouse can inspect full diff details in Approved tab
        $this->actingAs($gudang)->get(route('edit-approvals.index', ['tab' => 'approved']))
            ->assertOk()
            ->assertSee('View Details')
            ->assertSee("edit-detail-modal-{$appeal->id_permintaan}", false)
            ->assertSee('15 kg')
            ->assertSee('10.2 kg')
            ->assertSee('Rp 48.000,00');

        // Pickup blocked until refund is confirmed
        $this->actingAs($kasir)->patch(route('laundries.pickup', $receipt))
            ->assertSessionHas('error');
        $this->assertSame(Cucian::STATUS_SIAP_DIAMBIL, $receipt->fresh()->status_cucian);

        // Cashier confirms refund
        $this->actingAs($kasir)->get(route('laundries.show', $receipt))
            ->assertOk()
            ->assertSee('Refund Due (Overpaid)')
            ->assertSee('Confirm Refund');

        $this->actingAs($kasir)->patch(route('laundries.refund', $receipt))
            ->assertRedirect(route('laundries.show', $receipt));

        $receipt->refresh();
        $this->assertSame('102000.00', $receipt->jumlah_bayar);
        $this->assertSame('0.00', $receipt->selisih_bayar);
        $this->assertNotNull($receipt->refund_diselesaikan_pada);

        // Now pickup succeeds
        $this->actingAs($kasir)->patch(route('laundries.pickup', $receipt))
            ->assertRedirect(route('laundries.show', $receipt));
        $this->assertSame(Cucian::STATUS_SUDAH_DIAMBIL, $receipt->fresh()->status_cucian);

        // Reports reflect net settled revenue (102k) cleanly with zero refund due
        $this->actingAs($owner)->get(route('reports.index'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $s): bool => (float) $s['paid_revenue'] === 102000.0 && (float) $s['refund_due_amount'] === 0.0);
    }

    public function test_owner_editing_another_owner_preserves_owner_option_and_edit_approval_keeps_credit_if_total_rises(): void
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
            'uang_diterima' => 20000,
            'kembalian' => 0,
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
        $this->assertSame('20000.00', $receipt->jumlah_bayar);
        $this->assertSame('-20000.00', $receipt->selisih_bayar);
        $this->assertSame(20000.0, $receipt->amountDue());

        // Paying 50k against 20k balance due yields 30k change and settles total 40k
        $this->actingAs($kasir)->patch(route('laundries.pay', $receipt), ['uang_diterima' => 50000])
            ->assertRedirect(route('laundries.show', $receipt));
        $receipt->refresh();
        $this->assertSame(Cucian::BAYAR_LUNAS, $receipt->status_bayar);
        $this->assertSame('40000.00', $receipt->jumlah_bayar);
        $this->assertSame('50000.00', $receipt->uang_diterima);
        $this->assertSame('30000.00', $receipt->kembalian);
        $this->assertSame('0.00', $receipt->selisih_bayar);
    }

    public function test_reports_filter_by_tanggal_masuk_and_payment_status_excluding_rack_logs_and_no_backticks(): void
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
            ->assertDontSee('`tanggal_masuk`')
            ->assertViewHas('summary', fn (array $s): bool => (float) $s['paid_revenue'] === 30000.0 && $s['total_transactions'] === 1);
    }
}
