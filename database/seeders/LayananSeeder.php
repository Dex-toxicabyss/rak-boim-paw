<?php

namespace Database\Seeders;

use App\Models\Layanan;
use Illuminate\Database\Seeder;

class LayananSeeder extends Seeder
{
    /**
     * Seed 36 paket layanan resmi Boim Laundry (13 Kiloan/Express + 23 Satuan) secara idempotent.
     */
    public function run(): void
    {
        $items = [
            // 13 Paket Kiloan & Express
            ['Cuci Kering Lipat Reguler', 'kiloan', 'kg', 6000, 2.00, 48],
            ['Cuci Kering Setrika Reguler', 'kiloan', 'kg', 8000, 2.00, 48],
            ['Setrika Saja Reguler', 'kiloan', 'kg', 5000, 2.00, 24],
            ['Cuci Kering Lipat 1 Hari', 'express', 'kg', 9000, 2.00, 24],
            ['Cuci Kering Setrika 1 Hari', 'express', 'kg', 11000, 2.00, 24],
            ['Cuci Kering Lipat Express 6 Jam', 'express', 'kg', 13000, 2.00, 6],
            ['Cuci Kering Setrika Express 6 Jam', 'express', 'kg', 15000, 2.00, 6],
            ['Cuci Kering Setrika Express 3 Jam', 'express', 'kg', 18000, 2.00, 3],
            ['Setrika Express 6 Jam', 'express', 'kg', 9000, 2.00, 6],
            ['Cuci Pakaian Bayi Reguler', 'kiloan', 'kg', 10000, 2.00, 48],
            ['Cuci Pakaian Bayi Express', 'express', 'kg', 14000, 2.00, 12],
            ['Cuci Handuk & Keset Kiloan', 'kiloan', 'kg', 8500, 2.00, 48],
            ['Cuci Sprei Kiloan', 'kiloan', 'kg', 9500, 2.00, 48],

            // 23 Layanan Satuan
            ['Bedcover Single', 'satuan', 'pcs', 25000, 1.00, 72],
            ['Bedcover Double / King', 'satuan', 'pcs', 35000, 1.00, 72],
            ['Selimut Tipis', 'satuan', 'pcs', 15000, 1.00, 48],
            ['Selimut Tebal / Bulu', 'satuan', 'pcs', 22000, 1.00, 48],
            ['Sprei Set Single', 'satuan', 'pcs', 15000, 1.00, 48],
            ['Sprei Set Double', 'satuan', 'pcs', 20000, 1.00, 48],
            ['Jas / Blazer', 'satuan', 'pcs', 25000, 1.00, 48],
            ['Setelan Jas Lengkap', 'satuan', 'pcs', 35000, 1.00, 48],
            ['Kebaya / Gaun Pesta', 'satuan', 'pcs', 30000, 1.00, 72],
            ['Jaket Kulit / Sintetis', 'satuan', 'pcs', 35000, 1.00, 72],
            ['Jaket Tebal / Hoodie', 'satuan', 'pcs', 18000, 1.00, 48],
            ['Sepatu Kanvas / Sneakers', 'satuan', 'pcs', 30000, 1.00, 72],
            ['Sepatu Kulit / Suede', 'satuan', 'pcs', 40000, 1.00, 72],
            ['Tas Ransel / Sekolah', 'satuan', 'pcs', 25000, 1.00, 72],
            ['Koper Kabin', 'satuan', 'pcs', 45000, 1.00, 72],
            ['Boneka Kecil (<30 cm)', 'satuan', 'pcs', 15000, 1.00, 48],
            ['Boneka Besar (>=30 cm)', 'satuan', 'pcs', 30000, 1.00, 72],
            ['Bantal / Guling', 'satuan', 'pcs', 20000, 1.00, 72],
            ['Helm Half Face', 'satuan', 'pcs', 20000, 1.00, 48],
            ['Helm Full Face', 'satuan', 'pcs', 25000, 1.00, 48],
            ['Gorden Tipis (per meter)', 'satuan', 'm', 12000, 1.00, 72],
            ['Gorden Tebal / Blackout (per meter)', 'satuan', 'm', 18000, 1.00, 72],
            ['Karpet Standar (per meter persegi)', 'satuan', 'm', 20000, 1.00, 96],
        ];

        foreach ($items as [$nama, $kategori, $satuan, $tarif, $minimal, $durasi]) {
            Layanan::updateOrCreate(
                ['nama_layanan' => $nama],
                [
                    'kategori' => $kategori,
                    'satuan' => $satuan,
                    'tarif_aktif' => $tarif,
                    'minimal_jumlah' => $minimal,
                    'durasi_jam' => $durasi,
                    'aktif' => true,
                ],
            );
        }
    }
}
