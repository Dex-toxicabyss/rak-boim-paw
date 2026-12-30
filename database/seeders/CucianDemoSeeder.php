<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CucianDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('layanan') || DB::table('layanan')->count() === 0) {
            $this->command?->warn('Data layanan belum ada, CucianDemoSeeder dilewati.');

            return;
        }

        $kasirId = DB::table('users')->where('email', 'kasir@boimlaundry.test')->value('id');
        $layanan = DB::table('layanan')->where('aktif', true)->orderBy('id_layanan')->get();

        if ($layanan->isEmpty() || $kasirId === null) {
            $this->command?->warn('Layanan kasir atau akun kasir belum ada. Seeder cucian dilewati.');

            return;
        }

        $daftarNota = [[
            'no_nota' => 'RB-DEMO-0001',
            'kode_lacak' => 'TRK-DM0001',
            'nama_pelanggan' => 'Kamila',
            'status_cucian' => 'siap_diambil',
            'status_bayar' => 'lunas',
            'layanan' => [[0, 3.5], [1, 1]]],

            ['no_nota' => 'RB-DEMO-0002',
                'kode_lacak' => 'TRK-DM0002',
                'nama_pelanggan' => 'John',
                'status_cucian' => 'diproses',
                'status_bayar' => 'belum_lunas',
                'layanan' => [[0, 2]]],

            ['no_nota' => 'RB-DEMO-0003',
                'kode_lacak' => 'TRK-DM0003',
                'nama_pelanggan' => 'Jefri',
                'status_cucian' => 'sudah_diambil',
                'status_bayar' => 'lunas',
                'layanan' => [[1, 4], [2, 1]]],

            ['no_nota' => 'RB-DEMO-0004',
                'kode_lacak' => 'TRK-DM0004',
                'nama_pelanggan' => 'Arif',
                'status_cucian' => 'diproses',
                'status_bayar' => 'belum_lunas',
                'layanan' => [[2, 2], [0, 5]]],

            ['no_nota' => 'RB-DEMO-0005',
                'kode_lacak' => 'TRK-DM0005',
                'nama_pelanggan' => 'Rahman',
                'status_cucian' => 'siap_diambil',
                'status_bayar' => 'belum_lunas',
                'layanan' => [[3, 1]]],

            ['no_nota' => 'RB-DEMO-0006',
                'kode_lacak' => 'TRK-DM0006',
                'nama_pelanggan' => 'Hakim',
                'status_cucian' => 'diproses',
                'status_bayar' => 'lunas',
                'layanan' => [[0, 6.2]]],
        ];

        foreach ($daftarNota as $urutan => $nota) {
            if (DB::table('cucian')->where('no_nota', $nota['no_nota'])->exists()) {
                continue;
            }
            $tanggal = now()->subDays(6 - $urutan);

            // Untuk simpan data nota dan ambil ID Cucian yang baru dibuat
            $idCucian = DB::table('cucian')->insertGetId([
                'no_nota' => $nota['no_nota'],
                'kode_lacak' => $nota['kode_lacak'],
                'nama_pelanggan' => $nota['nama_pelanggan'],
                'diterima_oleh' => $kasirId,
                'tanggal_masuk' => $tanggal,
                'status_cucian' => $nota['status_cucian'],
                'status_bayar' => $nota['status_bayar'],
                'waktu_diambil' => $nota['status_cucian'] === 'sudah_diambil' ? now()->subDay() : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Untuk simpan detail layanan dengan tarifnya saat transaksi
            $total = 0;

            foreach ($nota['layanan'] as [$index, $jumlah]) {
                $item = $layanan[$index % $layanan->count()];
                $jumlah = max($jumlah, (float) $item->minimal_jumlah);

                DB::table('detail_cucian')->insert([
                    'id_cucian' => $idCucian,
                    'id_layanan' => $item->id_layanan,
                    'jumlah' => $jumlah,
                    'tarif_saat_transaksi' => $item->tarif_aktif,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $total += $jumlah * $item->tarif_aktif;
            }

            if ($nota['status_bayar'] === 'lunas') {
                DB::table('cucian')->where('id_cucian', $idCucian)->update([
                    'jumlah_bayar' => round($total, 2),
                    'dibayar_pada' => $tanggal,
                ]);
            }
        }
    }
}
