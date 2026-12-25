<?php

namespace Tests\Feature;

use App\Models\Cucian;
use App\Models\Layanan;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DecimalAndFormRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private function service(string $rate = '500.01'): Layanan
    {
        return Layanan::create(['nama_layanan' => 'Decimal '.Layanan::count(), 'kategori' => 'kiloan', 'satuan' => 'kg', 'tarif_aktif' => $rate, 'minimal_jumlah' => '0.10', 'durasi_jam' => 24, 'aktif' => true]);
    }

    public function test_decimal_rate_survives_opening_and_saving_edit_form(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pemilik']));
        $service = $this->service('500.99');
        $html = $this->get(route('services.edit', $service))->assertOk()->getContent();
        preg_match('/name="tarif_aktif"[^>]*value="([^"]+)"/s', $html, $matches);
        $this->assertSame('500.99', $matches[1]);
        $this->put(route('services.update', $service), array_merge($service->only(['nama_layanan', 'kategori', 'satuan', 'minimal_jumlah', 'durasi_jam']), ['tarif_aktif' => $matches[1]]))->assertSessionHasNoErrors();
        $this->assertSame('500.99', $service->fresh()->tarif_aktif);
    }

    public function test_rounded_total_is_displayed_and_accepts_exact_payment(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $service = $this->service();
        $this->post(route('laundries.store'), ['nama_pelanggan' => 'Decimal', 'jumlah' => [$service->id_layanan => '1.01']])->assertSessionHasNoErrors();
        $receipt = Cucian::firstOrFail();
        $this->assertSame(505.01, $receipt->totalTagihan());
        $this->get(route('laundries.show', $receipt))->assertOk()->assertSee('Rp 505,01');
        $this->get('/cek-cucian?kode='.$receipt->kode_lacak)->assertOk()->assertSee('Rp 505,01');
        $this->patch(route('laundries.pay', $receipt), ['uang_diterima' => '505.00'])->assertSessionHasErrors('uang_diterima');
        $this->assertSame(Cucian::BAYAR_BELUM_LUNAS, $receipt->fresh()->status_bayar);
        $this->patch(route('laundries.pay', $receipt), ['uang_diterima' => '505.01'])->assertSessionHasNoErrors();
        $this->assertSame('505.01', $receipt->fresh()->jumlah_bayar);
        $this->assertSame(Cucian::BAYAR_LUNAS, $receipt->fresh()->status_bayar);
    }

    public function test_pay_now_preserves_subtotal_precision_and_rounds_only_final_total(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $a = $this->service();
        $b = $this->service();
        $this->post(route('laundries.store'), ['nama_pelanggan' => 'Ties', 'jumlah' => [$a->id_layanan => '0.50', $b->id_layanan => '0.50'], 'bayar_sekarang' => true])->assertSessionHasNoErrors();
        $receipt = Cucian::firstOrFail();
        $this->assertSame(250.005, $receipt->details->first()->subtotal());
        $this->assertSame(500.01, $receipt->totalTagihan());
        $this->assertSame('500.01', $receipt->jumlah_bayar);
    }

    public function test_invalid_array_input_recovers_all_create_forms(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pemilik']));
        $service = $this->service();
        $cases = [
            ['/users', '/users/create', 'name', ['name' => ['x'], 'email' => 'audit@example.test', 'role' => 'kasir', 'password' => 'Example123']],
            ['/racks', '/racks/create', 'nama_rak', ['kode_rak' => 'SAFE', 'nama_rak' => ['x'], 'kapasitas_kg' => ['x']]],
            ['/services', '/services/create', 'nama_layanan', ['nama_layanan' => ['x'], 'tarif_aktif' => ['x'], 'minimal_jumlah' => ['x'], 'durasi_jam' => ['x']]],
            ['/laundries', '/laundries/create', 'nama_pelanggan', ['nama_pelanggan' => ['x'], 'jumlah' => [$service->id_layanan => ['x']]]],
            ['/storages', '/storages', 'berat_kg', ['berat_kg' => ['x']]],
        ];
        foreach ($cases as [$post,$get,$field,$data]) {
            $this->from($get)->post($post, $data)->assertSessionHasErrors($field);
            $this->get($get)->assertOk();
        }
    }

    public function test_invalid_array_input_recovers_edit_and_receipt_forms(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $this->actingAs($owner);
        $staff = User::factory()->create(['role' => 'kasir']);
        $service = $this->service();
        $rack = Rak::create(['kode_rak' => 'SAFE', 'nama_rak' => 'Safe', 'kapasitas_kg' => 20, 'aktif' => true]);
        $receipt = Cucian::create(['no_nota' => 'RB-RECOVER', 'kode_lacak' => 'TRK-RECOVER', 'nama_pelanggan' => 'Original', 'diterima_oleh' => $owner->id, 'status_cucian' => 'diproses']);
        foreach ([
            [route('users.update', $staff), route('users.edit', $staff), ['name' => ['x']], 'name'],
            [route('racks.update', $rack), route('racks.edit', $rack), ['nama_rak' => ['x'], 'kapasitas_kg' => ['x']], 'nama_rak'],
            [route('services.update', $service), route('services.edit', $service), ['nama_layanan' => ['x'], 'tarif_aktif' => ['x'], 'minimal_jumlah' => ['x'], 'durasi_jam' => ['x']], 'nama_layanan'],
            [route('laundries.update', $receipt), route('laundries.edit', $receipt), ['nama_pelanggan' => ['x']], 'nama_pelanggan'],
        ] as [$url,$form,$payload,$field]) {
            $this->from($form)->put($url, $payload)->assertSessionHasErrors($field);
            $this->get($form)->assertOk();
        }
        $this->from(route('laundries.show', $receipt))->patch(route('laundries.pay', $receipt), ['uang_diterima' => ['x']])->assertSessionHasErrors('uang_diterima');
        $this->get(route('laundries.show', $receipt))->assertOk();
        $this->actingAs($staff);
        $this->post(route('laundries.request-delete', $receipt), ['alasan_pengajuan' => ['x']])->assertSessionHasErrors('alasan_pengajuan');
        $this->get(route('laundries.show', $receipt))->assertOk();
    }
}
