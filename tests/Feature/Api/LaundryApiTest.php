<?php

namespace Tests\Feature\Api;

use App\Models\Cucian;
use App\Models\Layanan;
use App\Models\PenempatanRak;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LaundryApiTest extends TestCase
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

    private function createService(): Layanan
    {
        return Layanan::create([
            'nama_layanan' => 'Cuci Lipat',
            'kategori' => 'kiloan',
            'satuan' => 'kg',
            'tarif_aktif' => 7000,
            'minimal_jumlah' => 2,
            'durasi_jam' => 24,
            'aktif' => true,
        ]);
    }

    public function test_cashier_can_create_update_pay_pickup_and_release_rack(): void
    {
        $kasir = $this->createUser(User::ROLE_KASIR, 'kasir@boimlaundry.test');
        $service = $this->createService();
        $rack = Rak::create([
            'kode_rak' => 'C-01',
            'nama_rak' => 'Front Rack',
            'kapasitas_kg' => 30,
            'aktif' => true,
        ]);

        Sanctum::actingAs($kasir);

        $created = $this->postJson('/api/laundries', [
            'nama_pelanggan' => 'Andi',
            'jumlah' => [$service->id_layanan => 3],
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.status_cucian', Cucian::STATUS_DIPROSES)
            ->assertJsonPath('data.status_bayar', Cucian::BAYAR_BELUM_LUNAS)
            ->assertJsonPath('data.total_tagihan', 21000);

        $cucianId = $created->json('data.id_cucian');

        $this->getJson('/api/laundries?search=Andi')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1);

        $this->getJson("/api/laundries/{$cucianId}")
            ->assertOk()
            ->assertJsonPath('data.nama_pelanggan', 'Andi');

        $this->putJson("/api/laundries/{$cucianId}", [
            'nama_pelanggan' => 'Andi Wijaya',
            'status_cucian' => Cucian::STATUS_SIAP_DIAMBIL,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['status_cucian']);

        $this->putJson("/api/laundries/{$cucianId}", [
            'nama_pelanggan' => 'Andi Wijaya',
        ])->assertOk()
            ->assertJsonPath('data.nama_pelanggan', 'Andi Wijaya');

        $placement = PenempatanRak::create([
            'id_cucian' => $cucianId,
            'id_rak' => $rack->id_rak,
            'dicatat_oleh' => $kasir->id,
            'berat_kg' => 3,
            'masuk_rak_pada' => now(),
        ]);
        Cucian::whereKey($cucianId)->update(['status_cucian' => Cucian::STATUS_SIAP_DIAMBIL]);

        // Unpaid pickup must be rejected.
        $this->patchJson("/api/laundries/{$cucianId}/pickup")
            ->assertStatus(422);

        $this->patchJson("/api/laundries/{$cucianId}/pay", [
            'uang_diterima' => 25000,
        ])->assertOk()
            ->assertJsonPath('change', 4000)
            ->assertJsonPath('data.status_bayar', Cucian::BAYAR_LUNAS);

        $this->patchJson("/api/laundries/{$cucianId}/pay", [
            'uang_diterima' => 25000,
        ])->assertStatus(422);

        $this->patchJson("/api/laundries/{$cucianId}/pickup")
            ->assertOk()
            ->assertJsonPath('data.status_cucian', Cucian::STATUS_SUDAH_DIAMBIL);

        $this->assertNotNull($placement->fresh()->keluar_rak_pada);

        $this->putJson("/api/laundries/{$cucianId}", [
            'nama_pelanggan' => 'Andi Edit',
        ])->assertStatus(422);
    }

    public function test_rbac_and_request_delete_rules_on_laundries_api(): void
    {
        $gudang = $this->createUser(User::ROLE_MANAJEMEN_GUDANG, 'gudang@boimlaundry.test');
        $kasir = $this->createUser(User::ROLE_KASIR, 'kasir@boimlaundry.test');
        $owner = $this->createUser(User::ROLE_PEMILIK, 'owner@boimlaundry.test');
        $service = $this->createService();

        $cucian = Cucian::create([
            'no_nota' => 'RB-20261227-3003',
            'kode_lacak' => 'TRK-DEL001',
            'nama_pelanggan' => 'Dina',
            'diterima_oleh' => $kasir->id,
            'tanggal_masuk' => now(),
            'status_cucian' => Cucian::STATUS_DIPROSES,
            'status_bayar' => Cucian::BAYAR_BELUM_LUNAS,
        ]);
        $cucian->details()->create([
            'id_layanan' => $service->id_layanan,
            'jumlah' => 2,
            'tarif_saat_transaksi' => 7000,
        ]);

        Sanctum::actingAs($gudang);
        $this->getJson('/api/laundries')->assertOk();
        $this->postJson('/api/laundries', [])->assertForbidden();

        Sanctum::actingAs($owner);
        $this->postJson("/api/laundries/{$cucian->id_cucian}/request-edit", [
            'nama_pelanggan_baru' => 'Dina Updated',
            'alasan_pengajuan' => 'Kesalahan input pelanggan di nota ini.',
        ])->assertForbidden();

        Sanctum::actingAs($kasir);
        $this->postJson("/api/laundries/{$cucian->id_cucian}/request-edit", [
            'nama_pelanggan_baru' => 'Dina Updated',
            'alasan_pengajuan' => 'Kesalahan input pelanggan di nota ini.',
        ])->assertCreated()
            ->assertJsonPath('data.status_verifikasi', 'menunggu')
            ->assertJsonPath('data.nama_pelanggan_baru', 'Dina Updated');

        $this->postJson("/api/laundries/{$cucian->id_cucian}/request-edit", [
            'nama_pelanggan_baru' => 'Dina Twice',
            'alasan_pengajuan' => 'Pengajuan ganda yang harus ditolak.',
        ])->assertStatus(422);
    }
}
