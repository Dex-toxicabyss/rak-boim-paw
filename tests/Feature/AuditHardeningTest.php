<?php

namespace Tests\Feature;

use App\Models\Cucian;
use App\Models\Layanan;
use App\Models\PenempatanRak;
use App\Models\Rak;
use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuditHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_array_filters_render_without_server_errors(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pemilik']));
        foreach (['/dashboard?q[]=x', '/users?q[]=x', '/users?role[]=x', '/racks?q[]=x', '/racks?filter[]=x', '/racks?status[]=x', '/services?q[]=x', '/services?kategori[]=x', '/services?status[]=x'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_array_values_are_rejected_before_normalization_on_create_and_update(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $staff = User::factory()->create(['role' => 'kasir']);
        $rack = Rak::create(['kode_rak' => 'SAFE', 'nama_rak' => 'Safe', 'kapasitas_kg' => 20, 'aktif' => true]);
        $this->actingAs($owner);
        $userData = ['name' => 'Test', 'email' => ['invalid'], 'role' => 'kasir', 'password' => 'Example123'];
        $this->post(route('users.store'), $userData)->assertSessionHasErrors('email');
        $this->get(route('users.create'))->assertOk();
        $this->put(route('users.update', $staff), $userData)->assertSessionHasErrors('email');
        $this->get(route('users.edit', $staff))->assertOk();
        $rackData = ['kode_rak' => ['invalid'], 'nama_rak' => 'Test', 'kapasitas_kg' => 20];
        $this->post(route('racks.store'), $rackData)->assertSessionHasErrors('kode_rak');
        $this->get(route('racks.create'))->assertOk();
        $this->put(route('racks.update', $rack), $rackData)->assertSessionHasErrors('kode_rak');
        $this->get(route('racks.edit', $rack))->assertOk();
        $this->assertSame('SAFE', $rack->fresh()->kode_rak);
    }

    public function test_service_limits_apply_to_creation_and_updates(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pemilik']));
        $data = ['nama_layanan' => 'Boundary', 'kategori' => 'satuan', 'satuan' => 'pcs', 'tarif_aktif' => 500, 'minimal_jumlah' => 1, 'durasi_jam' => 24];
        $service = Layanan::create($data + ['aktif' => true]);
        foreach (['tarif_aktif' => 10000000000, 'minimal_jumlah' => 10000] as $field => $value) {
            $payload = array_replace($data, ['nama_layanan' => 'New boundary', $field => $value]);
            $this->post(route('services.store'), $payload)->assertSessionHasErrors($field);
            $this->put(route('services.update', $service), $payload)->assertSessionHasErrors($field);
        }
        $this->post(route('services.store'), array_replace($data, ['nama_layanan' => 'Max allowed', 'tarif_aktif' => '9999999999.99', 'minimal_jumlah' => '9999']))->assertSessionHasNoErrors();
    }

    public function test_receipt_total_overflow_is_rejected_even_when_payment_is_deferred(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $service = Layanan::create(['nama_layanan' => 'Expensive', 'kategori' => 'satuan', 'satuan' => 'pcs', 'tarif_aktif' => '9999999999.99', 'minimal_jumlah' => 1, 'durasi_jam' => 24, 'aktif' => true]);
        foreach ([false, true] as $payNow) {
            $this->post(route('laundries.store'), ['nama_pelanggan' => 'Boundary', 'jumlah' => [$service->id_layanan => 2], 'bayar_sekarang' => $payNow])->assertSessionHasErrors('jumlah');
        }
        $this->assertDatabaseCount('cucian', 0);
        $this->post(route('laundries.store'), ['nama_pelanggan' => 'Boundary', 'jumlah' => [$service->id_layanan => 1], 'bayar_sekarang' => true])->assertSessionHasNoErrors();
        $this->assertSame('9999999999.99', Cucian::firstOrFail()->jumlah_bayar);
    }

    public function test_mutations_recheck_a_stale_receipt_after_pickup_or_payment(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $this->actingAs($owner);
        $receipt = Cucian::create(['no_nota' => 'RB-STALE', 'kode_lacak' => 'TRK-STALE', 'nama_pelanggan' => 'Original', 'diterima_oleh' => $owner->id, 'status_cucian' => 'siap_diambil']);
        $stale = $receipt->fresh();
        Route::bind('cucian', fn () => $stale);
        $receipt->update(['status_cucian' => 'sudah_diambil', 'waktu_diambil' => now()->subDay(), 'status_bayar' => 'lunas', 'jumlah_bayar' => 500, 'dibayar_pada' => now()->subDay()]);
        $pickupTime = $receipt->waktu_diambil->toDateTimeString();
        $paymentTime = $receipt->dibayar_pada->toDateTimeString();
        $this->put(route('laundries.update', $receipt), ['nama_pelanggan' => 'Changed', 'status_cucian' => 'diproses'])->assertSessionHas('error');
        $this->patch(route('laundries.pickup', $receipt))->assertSessionHas('error');
        $this->patch(route('laundries.pay', $receipt), ['uang_diterima' => 1000])->assertSessionHas('error');
        $receipt->refresh();
        $this->assertSame('Original', $receipt->nama_pelanggan);
        $this->assertSame('sudah_diambil', $receipt->status_cucian);
        $this->assertSame($pickupTime, $receipt->waktu_diambil->toDateTimeString());
        $this->assertSame($paymentTime, $receipt->dibayar_pada->toDateTimeString());
        $this->assertSame('500.00', $receipt->jumlah_bayar);
    }

    public function test_stale_rack_is_reloaded_before_toggle_and_capacity_update(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $this->actingAs($owner);
        $rack = Rak::create(['kode_rak' => 'RAK-STALE', 'nama_rak' => 'Stale rack', 'kapasitas_kg' => 20, 'aktif' => false]);
        $stale = $rack->fresh();
        Route::bind('rack', fn () => $stale);
        $rack->update(['aktif' => true]);
        $receipt = Cucian::create(['no_nota' => 'RB-RACK', 'kode_lacak' => 'TRK-RACK', 'nama_pelanggan' => 'Test', 'diterima_oleh' => $owner->id]);
        PenempatanRak::create(['id_cucian' => $receipt->id_cucian, 'id_rak' => $rack->id_rak, 'dicatat_oleh' => $owner->id, 'berat_kg' => 15, 'masuk_rak_pada' => now()]);
        $this->patch(route('racks.toggle', $rack))->assertSessionHasErrors('rak');
        $this->put(route('racks.update', $rack), ['kode_rak' => 'RAK-STALE', 'nama_rak' => 'Changed', 'kapasitas_kg' => 10])->assertSessionHasErrors('kapasitas_kg');
        $this->assertTrue($rack->fresh()->aktif);
        $this->assertSame('20.00', $rack->fresh()->kapasitas_kg);
    }

    public function test_stale_deleted_receipt_cannot_be_mutated(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $this->actingAs($owner);
        $receipt = Cucian::create(['no_nota' => 'RB-ARCHIVED', 'kode_lacak' => 'TRK-ARCHIVED', 'nama_pelanggan' => 'Test', 'diterima_oleh' => $owner->id, 'status_cucian' => 'siap_diambil']);
        $stale = $receipt->fresh();
        Route::bind('cucian', fn () => $stale);
        $receipt->update(['dihapus_pada' => now()]);
        $this->patch(route('laundries.pickup', $receipt))->assertNotFound();
        $this->patch(route('laundries.pay', $receipt), ['uang_diterima' => 1000])->assertNotFound();
        $this->put(route('laundries.update', $receipt), ['nama_pelanggan' => 'Changed', 'status_cucian' => 'diproses'])->assertNotFound();
        $this->assertSame('siap_diambil', $receipt->fresh()->status_cucian);
    }

    public function test_production_demo_seeding_does_not_create_published_owner_credentials(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('db:seed', ['--class' => DemoAccountSeeder::class, '--force' => true])->assertSuccessful();
        $this->assertDatabaseMissing('users', ['email' => 'demo@boimlaundry.test']);
        $demo = User::factory()->create(['email' => 'demo@boimlaundry.test', 'password' => Hash::make('demo12345'), 'role' => 'pemilik', 'remember_token' => 'old-token']);
        $this->artisan('db:seed', ['--class' => DemoAccountSeeder::class, '--force' => true])->assertSuccessful();
        $this->assertFalse($demo->fresh()->is_active);
        $this->assertNull($demo->fresh()->remember_token);
        $this->actingAs($demo->fresh())->get('/dashboard')->assertRedirect('/login');
    }

    public function test_production_preserves_demo_account_with_rotated_password(): void
    {
        $this->app['env'] = 'production';
        $demo = User::factory()->create(['email' => 'demo@boimlaundry.test', 'password' => Hash::make('PrivatePassword456'), 'role' => 'pemilik']);
        $this->artisan('db:seed', ['--class' => DemoAccountSeeder::class, '--force' => true])->assertSuccessful();
        $this->assertTrue($demo->fresh()->is_active);
        $this->assertTrue(Hash::check('PrivatePassword456', $demo->fresh()->password));
    }
}
