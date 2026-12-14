<?php

namespace App\Http\Controllers;

use App\Models\Cucian;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaundryStorageController extends Controller
{
    private array $daftarStatus = [
        Cucian::STATUS_DIPROSES => 'Processing',
        Cucian::STATUS_SIAP_DIAMBIL => 'Ready for Pickup',
        Cucian::STATUS_SUDAH_DIAMBIL => 'Picked Up',
    ];

    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $query = Cucian::aktif()->with('details');

        // Cari barang berdasarkan Nomor nota, nama pelanggan, atau kode lacak
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_nota', 'like', '%'.$search.'%')
                    ->orWhere('nama_pelangggan', 'like', '%'.$search.'%')
                    ->orWhere('kode_lacak', 'like', '%'.$search.'%');
            });
        }

        // Filter status
        if ($status && array_key_exists($status, $this->daftarStatus)) {
            $query->where('status_bayar', $status);
        }

        // Sort data, dan paginasi 10 data per halaman
        $daftarCucian = $query->orderByDesc('tanggal_masuk')
            ->paginate(10)
            ->withQueryString();

        // return data ke view supaya tampil
        return view('laundry-storages.index', [
            'daftarCucian' => $daftarCucian,
            'search' => $search,
            'status' => $status,
            'daftarStatus' => $this->daftarStatus,
        ]);
    }

    // Tampilkan detail satu nota dan deskripsinya
    public function show(Cucian $cucian): View
    {
        if ($cucian->dihapus_pada !== null) {
            abort(404);
        }

        $cucian->load(['details', 'diterimaOleh']);

        return view('laundry-storages.show', [
            'cucian' => $cucian,
            'daftarStatus' => $this->daftarStatus,
        ]);
    }
}
