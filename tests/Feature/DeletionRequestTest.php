<?php

namespace Tests\Feature;

use App\Models\Cucian;
use App\Models\PermintaanHapus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DeletionRequestTest extends TestCase
{
    use RefreshDatabase;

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
