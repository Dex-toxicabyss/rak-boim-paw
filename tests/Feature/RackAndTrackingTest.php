<?php

namespace Tests\Feature;

use App\Models\Rak;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class RackAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_tracking_ignores_array_inputs(): void
    {
        foreach (['kode[]=x', 'kode[nested][]=x', 'kode='] as $query) {
            $this->get(route('public.tracking').'?'.$query)
                ->assertOk()
                ->assertViewHas('kode', '')
                ->assertViewHas('result', null);
        }
    }

    public function test_kasir_is_blocked_with_403_on_rack_inventory_routes(): void
    {
        $this->seed();
        $kasir = User::where('email', 'kasir@boimlaundry.test')->firstOrFail();

        $this->actingAs($kasir)->get(route('racks.index'))->assertForbidden();
        $this->actingAs($kasir)->get(route('racks.create'))->assertForbidden();
        $this->actingAs($kasir)->post(route('racks.store'), [
            'kode_rak' => 'RAK-99',
            'nama_rak' => 'Illegal Rack',
            'kapasitas_kg' => 20,
        ])->assertForbidden();
    }

    public function test_warehouse_manager_can_view_filter_create_update_and_toggle_empty_rack(): void
    {
        $this->seed();
        $gudang = User::where('email', 'gudang@boimlaundry.test')->firstOrFail();

        $this->actingAs($gudang)->get(route('racks.index'))
            ->assertOk()
            ->assertSee('RAK-01')
            ->assertSee('Kilo Rack A')
            ->assertSee('RAK-06')
            ->assertDontSee('width: 0%', false);

        $filtered = $this->actingAs($gudang)->get(route('racks.index', ['q' => 'Express']))
            ->assertOk()
            ->assertSee('RAK-03');
        $rackListHtml = Str::between($filtered->getContent(), 'aria-label="Rack Slots List"', '</section>');
        $this->assertStringContainsString('RAK-03', $rackListHtml);
        $this->assertStringNotContainsString('RAK-01', $rackListHtml);

        $this->actingAs($gudang)->post(route('racks.store'), [
            'kode_rak' => 'rak-07',
            'nama_rak' => 'Express Overflow Rack',
            'kapasitas_kg' => 25,
        ])->assertRedirect(route('racks.index'));

        $rak = Rak::where('kode_rak', 'RAK-07')->firstOrFail();
        $this->assertSame('Express Overflow Rack', $rak->nama_rak);
        $this->assertTrue($rak->aktif);

        $this->actingAs($gudang)->put(route('racks.update', $rak), [
            'kode_rak' => 'RAK-07',
            'nama_rak' => 'Express Overflow Updated',
            'kapasitas_kg' => 30,
        ])->assertRedirect(route('racks.index'));

        $this->assertSame('Express Overflow Updated', $rak->fresh()->nama_rak);

        $this->actingAs($gudang)->patch(route('racks.toggle', $rak))->assertRedirect();
        $this->assertFalse($rak->fresh()->aktif);
    }

    public function test_rack_deactivation_and_capacity_reduction_are_blocked_when_active_load_exists(): void
    {
        $this->seed();
        $owner = User::where('email', 'pemilik@boimlaundry.test')->firstOrFail();
        $rack = Rak::where('kode_rak', 'RAK-01')->firstOrFail();

        $hadCucian = Schema::hasTable('cucian');
        $hadPenempatan = Schema::hasTable('penempatan_rak');

        if (! $hadCucian) {
            Schema::create('cucian', function (Blueprint $table): void {
                $table->id('id_cucian');
                $table->string('no_nota')->unique();
                $table->string('kode_lacak')->unique();
                $table->string('nama_pelanggan');
                $table->unsignedBigInteger('diterima_oleh')->default(1);
                $table->string('status_cucian')->default('diproses');
                $table->string('status_bayar')->default('lunas');
                $table->decimal('jumlah_bayar', 12, 2)->default(21000);
                $table->timestamp('waktu_diambil')->nullable();
                $table->timestamp('dihapus_pada')->nullable();
            });
        }

        if (! $hadPenempatan) {
            Schema::create('penempatan_rak', function (Blueprint $table): void {
                $table->id('id_penempatan');
                $table->unsignedBigInteger('id_cucian');
                $table->unsignedBigInteger('id_rak');
                $table->decimal('berat_kg', 8, 2);
                $table->timestamp('keluar_rak_pada')->nullable();
            });
        }

        try {
            $cucianId = DB::table('cucian')->insertGetId([
                'no_nota' => 'RB-888',
                'kode_lacak' => 'TRK-888B',
                'nama_pelanggan' => 'Surya',
                'diterima_oleh' => $owner->id,
                'status_cucian' => 'diproses',
                'status_bayar' => 'lunas',
                'jumlah_bayar' => 35000,
                'dihapus_pada' => null,
            ]);

            DB::table('penempatan_rak')->insert([
                'id_cucian' => $cucianId,
                'id_rak' => $rack->id_rak,
                'dicatat_oleh' => $owner->id,
                'berat_kg' => 12.5,
                'keluar_rak_pada' => null,
            ]);

            $this->actingAs($owner)
                ->from(route('racks.index'))
                ->patch(route('racks.toggle', $rack))
                ->assertSessionHasErrors('rak');

            $this->assertTrue($rack->fresh()->aktif);

            $this->actingAs($owner)
                ->from(route('racks.edit', $rack))
                ->put(route('racks.update', $rack), [
                    'kode_rak' => $rack->kode_rak,
                    'nama_rak' => $rack->nama_rak,
                    'kapasitas_kg' => 10.0,
                ])
                ->assertSessionHasErrors('kapasitas_kg');
        } finally {
            if (! $hadPenempatan) {
                Schema::dropIfExists('penempatan_rak');
            }
            if (! $hadCucian) {
                Schema::dropIfExists('cucian');
            }
        }
    }

    public function test_public_tracking_works_without_login_and_hides_soft_deleted_receipts(): void
    {
        $this->get(route('public.tracking', ['kode' => 'TRK-NOTFOUND']))
            ->assertOk()
            ->assertSee('Tracking code not found')
            ->assertDontSee('Staff Sign In');

        $hadCucian = Schema::hasTable('cucian');
        if (! $hadCucian) {
            Schema::create('cucian', function (Blueprint $table): void {
                $table->id('id_cucian');
                $table->string('no_nota')->unique();
                $table->string('kode_lacak')->unique();
                $table->string('nama_pelanggan');
                $table->unsignedBigInteger('diterima_oleh')->default(1);
                $table->string('status_cucian')->default('diproses');
                $table->string('status_bayar')->default('lunas');
                $table->decimal('jumlah_bayar', 12, 2)->default(21000);
                $table->timestamp('waktu_diambil')->nullable();
                $table->timestamp('dihapus_pada')->nullable();
            });
        }

        try {
            $actorId = User::where('email', 'kasir@boimlaundry.test')->value('id')
                ?? User::factory()->create()->id;

            DB::table('cucian')->insert([
                [
                    'no_nota' => 'RB-777',
                    'kode_lacak' => 'TRK-777A',
                    'nama_pelanggan' => 'Kamila',
                    'diterima_oleh' => $actorId,
                    'status_cucian' => 'siap_diambil',
                    'status_bayar' => 'lunas',
                    'jumlah_bayar' => 28000,
                    'dihapus_pada' => null,
                ],
                [
                    'no_nota' => 'RB-999',
                    'kode_lacak' => 'TRK-999Z',
                    'nama_pelanggan' => 'Deleted Customer',
                    'diterima_oleh' => $actorId,
                    'status_cucian' => 'diproses',
                    'status_bayar' => 'belum_lunas',
                    'jumlah_bayar' => 0,
                    'dihapus_pada' => now(),
                ],
            ]);

            $this->get(route('public.tracking', ['kode' => 'trk-777a']))
                ->assertOk()
                ->assertSee('RB-777')
                ->assertSee('Kamila')
                ->assertSee('Ready for Pickup')
                ->assertSee('Paid');

            $this->get(route('public.tracking', ['kode' => 'RB-777']))
                ->assertOk()
                ->assertSee('TRK-777A')
                ->assertSee('Kamila');

            $this->get(route('public.tracking', ['kode' => 'TRK-999Z']))
                ->assertOk()
                ->assertDontSee('Deleted Customer')
                ->assertSee('Tracking code not found');
        } finally {
            if (! $hadCucian) {
                Schema::dropIfExists('cucian');
            }
        }
    }
}
