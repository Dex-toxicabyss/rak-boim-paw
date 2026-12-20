<?php

namespace Database\Seeders;

use App\Models\Cucian;
use App\Models\PenempatanRak;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Database\Seeder;

class PenempatanRakSeeder extends Seeder
{
    public function run(): void
    {
        $petugas = User::where('role', 'manajemen_gudang')->first()
            ?? User::where('role', 'pemilik')->first();

        if (! $petugas) {
            return;
        }

        $raks = Rak::orderBy('id_rak')->get();
        $cucians = Cucian::whereNull('dihapus_pada')
            ->where('status_cucian', '!=', Cucian::STATUS_SUDAH_DIAMBIL)
            ->orderBy('id_cucian')
            ->get();

        if ($raks->isEmpty() || $cucians->isEmpty()) {
            return;
        }

        // Contoh variasi beban aktif (normal, >80%, penuh 100%, dan biarkan ada slot 0%)
        $skenario = [
            ['rak_idx' => 0, 'cucian_idx' => 0, 'berat' => 10.00], // RAK-01 (20kg) -> 50% normal
            ['rak_idx' => 1, 'cucian_idx' => 1, 'berat' => 17.00], // RAK-02 (20kg) -> 85% (>80%)
            ['rak_idx' => 2, 'cucian_idx' => 2, 'berat' => 15.00], // RAK-03 (15kg) -> 100% penuh
            ['rak_idx' => 3, 'cucian_idx' => 3, 'berat' => 6.00],  // RAK-04 (15kg) -> 40% normal
        ];

        foreach ($skenario as $item) {
            if (! isset($raks[$item['rak_idx']], $cucians[$item['cucian_idx']])) {
                continue;
            }

            $cucian = $cucians[$item['cucian_idx']];

            PenempatanRak::updateOrCreate(
                [
                    'id_cucian' => $cucian->id_cucian,
                    'id_rak' => $raks[$item['rak_idx']]->id_rak,
                    'keluar_rak_pada' => null,
                ],
                [
                    'dicatat_oleh' => $petugas->id,
                    'berat_kg' => $item['berat'],
                    'masuk_rak_pada' => now()->subHours(rand(2, 24)),
                ]
            );

            if ($cucian->status_cucian !== Cucian::STATUS_SIAP_DIAMBIL) {
                $cucian->update(['status_cucian' => Cucian::STATUS_SIAP_DIAMBIL]);
            }
        }
    }
}
