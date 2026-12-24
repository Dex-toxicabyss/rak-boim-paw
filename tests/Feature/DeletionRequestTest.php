<?php

namespace Tests\Feature;

use App\Models\Cucian;
use App\Models\PermintaanHapus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DeletionRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_search_finds_old_receipts_and_excludes_deleted_matches(): void
    {
        $this->seed();
        $owner = User::where('email', 'pemilik@boimlaundry.test')->firstOrFail();
        $oldReceipt = Cucian::orderBy('id_cucian')->firstOrFail();
        for ($i = 0; $i < 55; $i++) {
            $receipt = $oldReceipt->replicate();
            $receipt->no_nota = "RB-SEARCH-{$i}";
            $receipt->kode_lacak = "TRK-SEARCH-{$i}";
            $receipt->nama_pelanggan = 'Another customer';
            $receipt->save();
        }

        foreach ([$oldReceipt->no_nota, $oldReceipt->kode_lacak, strtolower($oldReceipt->nama_pelanggan)] as $search) {
            $this->actingAs($owner)->get(route('deletions.index', ['tab' => 'direct', 'search' => $search]))
                ->assertOk()
                ->assertViewHas('activeReceipts', fn ($receipts): bool => $receipts->contains('id_cucian', $oldReceipt->id_cucian))
                ->assertSee($oldReceipt->no_nota);
        }

        $oldReceipt->update(['dihapus_pada' => now()]);
        $this->get(route('deletions.index', ['tab' => 'direct', 'search' => $oldReceipt->kode_lacak]))
            ->assertOk()
            ->assertViewHas('activeReceipts', fn ($receipts): bool => $receipts->total() === 0);
    }

    public static function queueTabs(): array
    {
        return [
            'pending' => ['pending', PermintaanHapus::STATUS_MENUNGGU],
            'approved' => ['approved', PermintaanHapus::STATUS_DISETUJUI],
            'rejected' => ['rejected', PermintaanHapus::STATUS_DITOLAK],
        ];
    }

    #[DataProvider('queueTabs')]
    public function test_every_queue_entry_remains_reachable_beyond_thirty_records(string $tab, string $status): void
    {
        $this->seed();
        $owner = User::where('email', 'pemilik@boimlaundry.test')->firstOrFail();
        $receipt = Cucian::firstOrFail();
        $oldest = null;
        for ($i = 0; $i < 31; $i++) {
            $entry = PermintaanHapus::create([
                'id_cucian' => $receipt->id_cucian,
                'diajukan_oleh' => $owner->id,
                'alasan_pengajuan' => "Queue record {$i}",
                'status_verifikasi' => $status,
                'diajukan_pada' => now()->subDays(31 - $i),
                'diputuskan_pada' => $tab === 'pending' ? null : now()->subDays(31 - $i),
            ]);
            $oldest ??= $entry;
        }

        $response = $this->actingAs($owner)->get(route('deletions.index', ['tab' => $tab, 'page' => 3]))
            ->assertOk()
            ->assertViewHas('rows', fn ($rows): bool => $rows->total() === 31 && $rows->contains('id_permintaan', $oldest->id_permintaan))
            ->assertSee('Queue record 0');
        $this->assertStringContainsString("tab={$tab}", $response->viewData('rows')->previousPageUrl());
    }

    public function test_direct_search_is_paginated_and_rejects_malformed_input(): void
    {
        $this->seed();
        $owner = User::where('email', 'pemilik@boimlaundry.test')->firstOrFail();
        $receipt = Cucian::firstOrFail();
        for ($i = 0; $i < 17; $i++) {
            $copy = $receipt->replicate();
            $copy->no_nota = "RB-FILTER-{$i}";
            $copy->kode_lacak = "TRK-FILTER-{$i}";
            $copy->save();
        }
        $response = $this->actingAs($owner)->get(route('deletions.index', ['tab' => 'direct', 'search' => 'RB-FILTER']))
            ->assertOk();
        $receipts = $response->viewData('activeReceipts');
        $this->assertSame(17, $receipts->total());
        $this->assertCount(15, $receipts);
        $this->assertStringContainsString('search=RB-FILTER', $receipts->nextPageUrl());
        $this->get($receipts->nextPageUrl())->assertOk()->assertSee('RB-FILTER-0');

        $this->get(route('deletions.index', ['search' => ['invalid']]))
            ->assertSessionHasErrors('search');
        $this->get(route('deletions.index', ['search' => str_repeat('a', 101)]))
            ->assertSessionHasErrors('search');
        $this->get(route('deletions.index', ['tab' => 'unknown']))
            ->assertOk()->assertViewHas('tab', 'pending');
    }

    public function test_kasir_receives_403_on_deletion_approvals(): void
    {
        $this->seed();
        $kasir = User::where('email', 'kasir@boimlaundry.test')->firstOrFail();

        $this->actingAs($kasir)->get(route('deletions.index'))->assertForbidden();
        $this->actingAs($kasir)->get(route('deletions.index', ['tab' => 'approved']))->assertForbidden();
    }

    public function test_approve_soft_deletes_cucian_releases_rack_and_reject_keeps_receipt_active(): void
    {
        $this->seed();
        $gudang = User::where('email', 'gudang@boimlaundry.test')->firstOrFail();
        $kasir = User::where('email', 'kasir@boimlaundry.test')->firstOrFail();

        $cucianApprove = Cucian::whereNull('dihapus_pada')->firstOrFail();
        $cucianReject = Cucian::whereNull('dihapus_pada')
            ->where('id_cucian', '!=', $cucianApprove->id_cucian)
            ->firstOrFail();

        $approveReq = PermintaanHapus::create([
            'id_cucian' => $cucianApprove->id_cucian,
            'diajukan_oleh' => $kasir->id,
            'alasan_pengajuan' => 'Duplicate intake entry',
            'status_verifikasi' => PermintaanHapus::STATUS_MENUNGGU,
            'diajukan_pada' => now(),
        ]);

        $siblingReq = PermintaanHapus::create([
            'id_cucian' => $cucianApprove->id_cucian,
            'diajukan_oleh' => $kasir->id,
            'alasan_pengajuan' => 'Second request for same receipt',
            'status_verifikasi' => PermintaanHapus::STATUS_MENUNGGU,
            'diajukan_pada' => now(),
        ]);

        $rejectReq = PermintaanHapus::create([
            'id_cucian' => $cucianReject->id_cucian,
            'diajukan_oleh' => $kasir->id,
            'alasan_pengajuan' => 'Requested by mistake',
            'status_verifikasi' => PermintaanHapus::STATUS_MENUNGGU,
            'diajukan_pada' => now(),
        ]);

        $rackId = DB::table('rak')->value('id_rak');
        $this->assertNotNull($rackId, 'Seeder must create at least one rack for placement assertions.');

        DB::table('penempatan_rak')->insert([
            'id_cucian' => $cucianApprove->id_cucian,
            'id_rak' => $rackId,
            'dicatat_oleh' => $gudang->id,
            'berat_kg' => 4.5,
            'keluar_rak_pada' => null,
        ]);

        $this->actingAs($gudang)->post(route('deletions.approve', $approveReq))->assertRedirect();

        $this->assertSame(PermintaanHapus::STATUS_DISETUJUI, $approveReq->fresh()->status_verifikasi);
        $this->assertSame(PermintaanHapus::STATUS_DISETUJUI, $siblingReq->fresh()->status_verifikasi);
        $this->assertSame($gudang->id, $approveReq->fresh()->diputuskan_oleh);
        $this->assertNotNull($cucianApprove->fresh()->dihapus_pada);

        $this->assertDatabaseMissing('penempatan_rak', [
            'id_cucian' => $cucianApprove->id_cucian,
            'keluar_rak_pada' => null,
        ]);

        $this->get(route('public.tracking', ['kode' => $cucianApprove->kode_lacak]))
            ->assertOk()
            ->assertSee('Tracking code not found');

        // Re-approving an already processed request must be rejected, not re-stamped.
        $this->actingAs($gudang)->post(route('deletions.approve', $approveReq))->assertSessionHasErrors('status');

        $this->actingAs($gudang)->post(route('deletions.reject', $rejectReq))->assertRedirect();

        $this->assertSame(PermintaanHapus::STATUS_DITOLAK, $rejectReq->fresh()->status_verifikasi);
        $this->assertNull($cucianReject->fresh()->dihapus_pada);

        $this->actingAs($gudang)->delete(route('deletions.direct', $cucianReject))->assertRedirect();
        $this->assertNotNull($cucianReject->fresh()->dihapus_pada);

        // Deleting an already deleted receipt must be rejected, not re-stamped.
        $this->actingAs($gudang)->delete(route('deletions.direct', $cucianReject))->assertSessionHasErrors('status');
        $this->assertNotNull($cucianReject->fresh()->dihapus_pada);
    }
}
