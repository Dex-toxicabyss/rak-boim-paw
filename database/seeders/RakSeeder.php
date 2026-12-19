<?php

namespace Database\Seeders;

use App\Models\Rak;
use Illuminate\Database\Seeder;

class RakSeeder extends Seeder
{
    /**
     * Seed 6 slot rak awal secara idempotent (total kapasitas gudang = 100.00 Kg).
     */
    public function run(): void
    {
        $racks = [
            ['kode_rak' => 'RAK-01', 'nama_rak' => 'Kilo Rack A', 'kapasitas_kg' => 20.00, 'aktif' => true],
            ['kode_rak' => 'RAK-02', 'nama_rak' => 'Kilo Rack B', 'kapasitas_kg' => 20.00, 'aktif' => true],
            ['kode_rak' => 'RAK-03', 'nama_rak' => 'Express Rack', 'kapasitas_kg' => 15.00, 'aktif' => true],
            ['kode_rak' => 'RAK-04', 'nama_rak' => 'Unit & Suit Rack', 'kapasitas_kg' => 15.00, 'aktif' => true],
            ['kode_rak' => 'RAK-05', 'nama_rak' => 'Bed Cover Rack', 'kapasitas_kg' => 15.00, 'aktif' => true],
            ['kode_rak' => 'RAK-06', 'nama_rak' => 'Reserve Rack F', 'kapasitas_kg' => 15.00, 'aktif' => true],
        ];

        foreach ($racks as $rack) {
            Rak::updateOrCreate(
                ['kode_rak' => $rack['kode_rak']],
                [
                    'nama_rak' => $rack['nama_rak'],
                    'kapasitas_kg' => $rack['kapasitas_kg'],
                    'aktif' => $rack['aktif'],
                ],
            );
        }
    }
}
