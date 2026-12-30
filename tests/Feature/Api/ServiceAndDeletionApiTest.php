<?php

namespace Tests\Feature\Api;

use App\Models\Cucian;
use App\Models\PenempatanRak;
use App\Models\PermintaanHapus;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ServiceAndDeletionApiTest extends TestCase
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

    public function test_owner_only_services_api_crud_and_toggle(): void
    {
        $owner = $this->createUser(User::ROLE_PEMILIK, 'owner@boimlaundry.test');
        $gudang = $this->createUser(User::ROLE_MANAJEMEN_GUDANG, 'gudang@boimlaundry.test');

        Sanctum::actingAs($gudang);
        $this->getJson('/api/services')->assertForbidden();

        Sanctum::actingAs($owner);
        $created = $this->postJson('/api/services', [
            'nama_layanan' => 'Cuci Karpet',
            'kategori' => 'satuan',
            'satuan' => 'm',
            'tarif_aktif' => 15000,
            'minimal_jumlah' => 1,
            'durasi_jam' => 48,
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.nama_layanan', 'Cuci Karpet')
            ->assertJsonPath('data.aktif', true);

        $id = $created->json('data.id_layanan');

        $this->getJson('/api/services?kategori=satuan&q=Karpet')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('summary.total', 1);

        $this->getJson("/api/services/{$id}")
            ->assertOk()
            ->assertJsonPath('data.satuan', 'm');

        $this->putJson("/api/services/{$id}", [
            'nama_layanan' => 'Cuci Karpet Premium',
            'kategori' => 'satuan',
            'satuan' => 'm',
            'tarif_aktif' => 20000,
            'minimal_jumlah' => 1,
            'durasi_jam' => 36,
        ])->assertOk()
            ->assertJsonPath('data.tarif_aktif', 20000);

        $this->patchJson("/api/services/{$id}/toggle")
            ->assertOk()
            ->assertJsonPath('data.aktif', false);
    }

    public function test_deletions_api_approve_reject_direct_delete_and_rbac(): void
    {
        $owner = $this->createUser(User::ROLE_PEMILIK, 'owner@boimlaundry.test');
        $gudang = $this->createUser(User::ROLE_MANAJEMEN_GUDANG, 'gudang@boimlaundry.test');
        $kasir = $this->createUser(User::ROLE_KASIR, 'kasir@boimlaundry.test');

        $rack = Rak::create([
            'kode_rak' => 'D-01',
            'nama_rak' => 'Back Rack',
            'kapasitas_kg' => 20,
            'aktif' => true,
        ]);

        $cucian1 = Cucian::create([
            'no_nota' => 'RB-20261227-4001',
            'kode_lacak' => 'TRK-APPR01',
            'nama_pelanggan' => 'Rina',
            'diterima_oleh' => $kasir->id,
            'tanggal_masuk' => now(),
            'status_cucian' => Cucian::STATUS_SIAP_DIAMBIL,
            'status_bayar' => Cucian::BAYAR_BELUM_LUNAS,
        ]);
        $placement = PenempatanRak::create([
            'id_cucian' => $cucian1->id_cucian,
            'id_rak' => $rack->id_rak,
            'dicatat_oleh' => $gudang->id,
            'berat_kg' => 4,
            'masuk_rak_pada' => now(),
        ]);
        $reqApprove = PermintaanHapus::create([
            'id_cucian' => $cucian1->id_cucian,
            'diajukan_oleh' => $kasir->id,
            'alasan_pengajuan' => 'Correcting customer name spelling on receipt.',
            'nama_pelanggan_baru' => 'Rina Corrected',
            'status_verifikasi' => PermintaanHapus::STATUS_MENUNGGU,
            'diajukan_pada' => now(),
        ]);

        $cucian2 = Cucian::create([
            'no_nota' => 'RB-20261227-4002',
            'kode_lacak' => 'TRK-REJ002',
            'nama_pelanggan' => 'Tono',
            'diterima_oleh' => $kasir->id,
            'tanggal_masuk' => now(),
            'status_cucian' => Cucian::STATUS_DIPROSES,
            'status_bayar' => Cucian::BAYAR_BELUM_LUNAS,
        ]);
        $reqReject = PermintaanHapus::create([
            'id_cucian' => $cucian2->id_cucian,
            'diajukan_oleh' => $kasir->id,
            'alasan_pengajuan' => 'Testing rejection of edit appeal request.',
            'nama_pelanggan_baru' => 'Tono Wrong',
            'status_verifikasi' => PermintaanHapus::STATUS_MENUNGGU,
            'diajukan_pada' => now(),
        ]);

        Sanctum::actingAs($kasir);
        $this->getJson('/api/edit-approvals')->assertForbidden();

        Sanctum::actingAs($gudang);
        $this->getJson('/api/edit-approvals?tab=pending')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('summary.pending', 2);

        $this->postJson("/api/edit-approvals/{$reqApprove->id_permintaan}/approve")
            ->assertOk()
            ->assertJsonPath('data.status_verifikasi', PermintaanHapus::STATUS_DISETUJUI)
            ->assertJsonPath('data.nama_pelanggan', 'Rina Corrected');

        $this->assertNull($cucian1->fresh()->dihapus_pada);
        $this->assertSame('Rina Corrected', $cucian1->fresh()->nama_pelanggan);
        $this->assertNull($placement->fresh()->keluar_rak_pada);

        $this->postJson("/api/edit-approvals/{$reqApprove->id_permintaan}/approve")
            ->assertStatus(422);

        Sanctum::actingAs($owner);
        $this->postJson("/api/edit-approvals/{$reqReject->id_permintaan}/reject")
            ->assertOk()
            ->assertJsonPath('data.status_verifikasi', PermintaanHapus::STATUS_DITOLAK);
        $this->assertSame('Tono', $cucian2->fresh()->nama_pelanggan);

        $this->getJson('/api/edit-approvals?tab=direct&search=TRK-REJ002')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->deleteJson("/api/edit-approvals/direct/{$cucian2->id_cucian}")
            ->assertOk()
            ->assertJsonPath('data.deleted', true);
        $this->assertNotNull($cucian2->fresh()->dihapus_pada);

        $this->deleteJson("/api/edit-approvals/direct/{$cucian2->id_cucian}")
            ->assertStatus(422);
    }
}
