<?php

namespace Tests\Feature;

use App\Models\Cucian;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LaundryTransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $kasir;

    private User $gudang;

    private int $idCuciSetrika;

    private int $idBedcover;

    protected function setUp(): void
    {
        parent::setUp();

        // Tabel layanan milik Adhwa. Jika migrasinya belum ada, buat tiruan sesuai kontrak.
        if (! Schema::hasTable('layanan')) {
            Schema::create('layanan', function (Blueprint $table) {
                $table->id('id_layanan');
                $table->string('nama_layanan', 100);
                $table->string('kategori', 50);
                $table->string('satuan', 30);
                $table->decimal('tarif_aktif', 12, 2);
                $table->decimal('minimal_jumlah', 8, 2);
                $table->integer('durasi_jam')->default(0);
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });
        }

        $this->idCuciSetrika = DB::table('layanan')->insertGetId([
            'nama_layanan' => 'Test Cuci Setrika', 'kategori' => 'kiloan', 'satuan' => 'kg',
            'tarif_aktif' => 8000, 'minimal_jumlah' => 2, 'durasi_jam' => 48, 'aktif' => true,
        ]);

        $this->idBedcover = DB::table('layanan')->insertGetId([
            'nama_layanan' => 'Test Bedcover', 'kategori' => 'satuan', 'satuan' => 'pcs',
            'tarif_aktif' => 35000, 'minimal_jumlah' => 1, 'durasi_jam' => 72, 'aktif' => true,
        ]);

        $this->kasir = User::factory()->create(['role' => User::ROLE_KASIR]);
        $this->gudang = User::factory()->create(['role' => User::ROLE_MANAJEMEN_GUDANG]);
    }

    /**
     * Helper: Kasir membuat satu nota (3 kg cuci setrika + 1 bedcover = Rp 59.000).
     */
    private function buatNota(): Cucian
    {
        $this->actingAs($this->kasir)->post(route('laundries.store'), [
            'nama_pelanggan' => 'Daniel',
            'jumlah' => [$this->idCuciSetrika => 3, $this->idBedcover => 1],
        ]);

        return Cucian::latest('id_cucian')->firstOrFail();
    }

    public function test_kasir_can_create_multi_service_receipt_with_tariff_snapshot(): void
    {
        $cucian = $this->buatNota();

        $this->assertStringStartsWith('RB-', $cucian->no_nota);
        $this->assertStringStartsWith('TRK-', $cucian->kode_lacak);
        $this->assertSame(Cucian::STATUS_DIPROSES, $cucian->status_cucian);
        $this->assertCount(2, $cucian->details);
        $this->assertEquals(59000, $cucian->totalTagihan());

        // Tarif master naik, tetapi nota lama tidak boleh berubah (snapshot).
        DB::table('layanan')->where('id_layanan', $this->idCuciSetrika)->update(['tarif_aktif' => 9000]);
        $this->assertEquals(59000, $cucian->fresh()->totalTagihan());

        // Semua halaman nota bisa dibuka.
        $this->get(route('laundries.index'))->assertOk()->assertSee($cucian->no_nota);
        $this->get(route('laundries.show', $cucian))->assertOk()->assertSee('Test Bedcover');
        $this->get(route('laundries.create'))->assertOk()->assertSee('Test Cuci Setrika');
        $this->get(route('laundries.edit', $cucian))->assertOk()->assertSee('Daniel');
    }

    public function test_minimum_quantity_is_validated(): void
    {
        $response = $this->actingAs($this->kasir)->post(route('laundries.store'), [
            'nama_pelanggan' => 'Agus',
            'jumlah' => [$this->idCuciSetrika => 1.5],
        ]);

        $response->assertSessionHasErrors('jumlah.'.$this->idCuciSetrika);
        $this->assertDatabaseCount('cucian', 0);
    }

    public function test_invalid_receipt_preserves_customer_and_all_selected_quantities(): void
    {
        $this->actingAs($this->kasir)->from(route('laundries.create'))->post(route('laundries.store'), [
            'nama_pelanggan' => 'Review Customer',
            'jumlah' => [$this->idCuciSetrika => 1.5, $this->idBedcover => 1],
        ])->assertRedirect(route('laundries.create'))
            ->assertSessionHasErrors([
                'jumlah.'.$this->idCuciSetrika => 'Minimum quantity for Test Cuci Setrika is 2 kg.',
            ])
            ->assertSessionHasInput('nama_pelanggan', 'Review Customer')
            ->assertSessionHasInput('jumlah.'.$this->idCuciSetrika, 1.5)
            ->assertSessionHasInput('jumlah.'.$this->idBedcover, 1);
        $this->assertDatabaseCount('cucian', 0);
    }

    public function test_correction_guidance_matches_cashier_and_owner_permissions(): void
    {
        $cucian = $this->buatNota();

        $this->get(route('laundries.edit', $cucian))->assertOk()
            ->assertSee('request deletion from the receipt')
            ->assertDontSee('review this receipt in Deletions');

        $owner = User::factory()->create(['role' => User::ROLE_PEMILIK]);
        $this->actingAs($owner)->get(route('laundries.edit', $cucian))->assertOk()
            ->assertSee('review this receipt in Deletions')
            ->assertSee(route('deletions.index', ['tab' => 'direct', 'search' => $cucian->no_nota]))
            ->assertDontSee('request deletion from the receipt');
    }

    public function test_pickup_review_identifies_customer_payment_and_consequence_without_mutation(): void
    {
        $cucian = $this->buatNota();
        $cucian->update(['status_cucian' => Cucian::STATUS_SIAP_DIAMBIL]);

        $this->get(route('laundries.show', $cucian))->assertOk()
            ->assertSee('Confirm pickup?')
            ->assertSee($cucian->no_nota)
            ->assertSee('Daniel')
            ->assertSee('Unpaid — payment is still due')
            ->assertSee('You cannot undo pickup from this screen.');

        $this->assertSame(Cucian::STATUS_SIAP_DIAMBIL, $cucian->fresh()->status_cucian);
        $this->assertNull($cucian->fresh()->waktu_diambil);
    }

    public function test_payment_and_pickup_flow(): void
    {
        $cucian = $this->buatNota();

        // Uang kurang dari total ditolak.
        $this->patch(route('laundries.pay', $cucian), ['uang_diterima' => 50000])
            ->assertSessionHasErrors('uang_diterima');

        // Uang cukup: status menjadi lunas.
        $this->patch(route('laundries.pay', $cucian), ['uang_diterima' => 60000]);
        $this->assertSame(Cucian::BAYAR_LUNAS, $cucian->fresh()->status_bayar);

        // Belum siap diambil: pickup ditolak.
        $this->patch(route('laundries.pickup', $cucian));
        $this->assertSame(Cucian::STATUS_DIPROSES, $cucian->fresh()->status_cucian);

        // Ubah status menjadi siap diambil, lalu pickup berhasil.
        $this->put(route('laundries.update', $cucian), [
            'nama_pelanggan' => 'Daniel',
            'status_cucian' => Cucian::STATUS_SIAP_DIAMBIL,
        ]);
        $this->patch(route('laundries.pickup', $cucian));

        $cucian->refresh();
        $this->assertSame(Cucian::STATUS_SUDAH_DIAMBIL, $cucian->status_cucian);
        $this->assertNotNull($cucian->waktu_diambil);
    }

    public function test_only_kasir_can_request_deletion_and_duplicates_are_blocked(): void
    {
        $cucian = $this->buatNota();
        $alasan = ['alasan_pengajuan' => 'Customer cancelled the order at the counter.'];

        $this->post(route('laundries.request-delete', $cucian), $alasan);
        $this->post(route('laundries.request-delete', $cucian), $alasan);

        $this->assertDatabaseCount('permintaan_hapus', 1);
        $this->assertDatabaseHas('permintaan_hapus', [
            'id_cucian' => $cucian->id_cucian,
            'status_verifikasi' => 'menunggu',
        ]);
        $this->assertNull($cucian->fresh()->dihapus_pada);

        $this->actingAs($this->gudang)
            ->post(route('laundries.request-delete', $cucian), $alasan)
            ->assertForbidden();
    }

    public function test_manajemen_gudang_can_view_but_cannot_create_receipts(): void
    {
        $this->actingAs($this->gudang)->get(route('laundries.index'))->assertOk();
        $this->actingAs($this->gudang)->get(route('laundries.create'))->assertForbidden();
    }

    public function test_edge_cases_array_query_pay_now_picked_up_guards_and_soft_delete_404(): void
    {
        // Guest redirected to login
        $this->get(route('laundries.index'))->assertRedirect(route('login'));

        // Array query strings do not crash with HTTP 500
        $this->actingAs($this->kasir)
            ->get(route('laundries.index', ['search' => ['abc'], 'status' => ['diproses']]))
            ->assertOk();

        // Store with bayar_sekarang=1 marks paid immediately & trims name
        $this->actingAs($this->kasir)->post(route('laundries.store'), [
            'nama_pelanggan' => '  Rizky  ',
            'jumlah' => [$this->idCuciSetrika => 2],
            'bayar_sekarang' => '1',
        ])->assertRedirect();

        $cucian = Cucian::latest('id_cucian')->firstOrFail();
        $this->assertSame('Rizky', $cucian->nama_pelanggan);
        $this->assertSame(Cucian::BAYAR_LUNAS, $cucian->status_bayar);
        $this->assertEquals(16000, (float) $cucian->jumlah_bayar);

        // Quantity above max fails validation instead of DB overflow
        $this->actingAs($this->kasir)->post(route('laundries.store'), [
            'nama_pelanggan' => 'Overflow Test',
            'jumlah' => [$this->idCuciSetrika => 999999],
        ])->assertSessionHasErrors('jumlah.'.$this->idCuciSetrika);

        // Owner cannot submit cashier deletion request
        $owner = User::factory()->create(['role' => User::ROLE_PEMILIK]);
        $this->actingAs($owner)
            ->post(route('laundries.request-delete', $cucian), ['alasan_pengajuan' => 'Owner test reason here'])
            ->assertForbidden();

        // Mark picked up, then verify edit/update/request-delete are blocked
        $this->actingAs($this->kasir)->put(route('laundries.update', $cucian), [
            'nama_pelanggan' => 'Rizky',
            'status_cucian' => Cucian::STATUS_SIAP_DIAMBIL,
        ])->assertRedirect(route('laundries.show', $cucian));
        $this->actingAs($this->kasir)->patch(route('laundries.pickup', $cucian))
            ->assertRedirect(route('laundries.show', $cucian));

        $this->actingAs($this->kasir)->get(route('laundries.edit', $cucian))
            ->assertRedirect(route('laundries.show', $cucian));
        $this->actingAs($this->kasir)->put(route('laundries.update', $cucian), [
            'nama_pelanggan' => 'Edited After Pickup',
            'status_cucian' => Cucian::STATUS_DIPROSES,
        ])->assertRedirect(route('laundries.show', $cucian));
        $this->actingAs($this->kasir)->post(route('laundries.request-delete', $cucian), [
            'alasan_pengajuan' => 'Should be blocked after pickup.',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('permintaan_hapus', 0);

        // Soft-deleted receipt returns 404
        $cucian->update(['dihapus_pada' => now()]);
        $this->actingAs($this->kasir)->get(route('laundries.show', $cucian))->assertNotFound();
    }

    public function test_unpaid_receipt_can_be_picked_up_and_paid_later_and_uses_liquid_glass_pagination(): void
    {
        $cucian = $this->buatNota();

        // Move to Ready for Pickup while still unpaid
        $this->actingAs($this->kasir)->put(route('laundries.update', $cucian), [
            'nama_pelanggan' => 'Daniel',
            'status_cucian' => Cucian::STATUS_SIAP_DIAMBIL,
        ])->assertRedirect(route('laundries.show', $cucian));

        $this->actingAs($this->kasir)->get(route('laundries.show', $cucian))
            ->assertOk()
            ->assertSee('Unpaid receipt — pay now or settle after handover.');

        // Pickup succeeds even while unpaid
        $this->actingAs($this->kasir)->patch(route('laundries.pickup', $cucian))
            ->assertRedirect(route('laundries.show', $cucian));

        $cucian->refresh();
        $this->assertSame(Cucian::STATUS_SUDAH_DIAMBIL, $cucian->status_cucian);
        $this->assertSame(Cucian::BAYAR_BELUM_LUNAS, $cucian->status_bayar);

        // Payment form stays visible after pickup so customer can pay later
        $this->actingAs($this->kasir)->get(route('laundries.show', $cucian))
            ->assertOk()
            ->assertSee('Record Payment');

        $this->actingAs($this->kasir)->patch(route('laundries.pay', $cucian), ['uang_diterima' => 59000])
            ->assertRedirect(route('laundries.show', $cucian));

        $cucian->refresh();
        $this->assertSame(Cucian::BAYAR_LUNAS, $cucian->status_bayar);
        $this->assertEquals(59000, (float) $cucian->jumlah_bayar);
        $this->assertNotNull($cucian->dibayar_pada);

        // Seed extra receipts (> 10) to trigger pagination view and verify no dark-mode/blue classes
        for ($i = 1; $i <= 11; $i++) {
            DB::table('cucian')->insert([
                'no_nota' => sprintf('RB-PG-%03d', $i),
                'kode_lacak' => sprintf('TRK-PG%03d', $i),
                'nama_pelanggan' => "Customer {$i}",
                'diterima_oleh' => $this->kasir->id,
                'status_cucian' => Cucian::STATUS_DIPROSES,
                'status_bayar' => Cucian::BAYAR_BELUM_LUNAS,
            ]);
        }

        $this->actingAs($this->kasir)->get(route('laundries.index'))
            ->assertOk()
            ->assertSee('Pagination Navigation')
            ->assertSee('obsidian-pill')
            ->assertDontSee('dark:bg-gray-800')
            ->assertDontSee('focus:border-blue-300');
    }
}
