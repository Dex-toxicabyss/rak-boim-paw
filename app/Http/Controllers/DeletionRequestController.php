<?php

namespace App\Http\Controllers;

use App\Models\Cucian;
use App\Models\PermintaanHapus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeletionRequestController extends Controller
{
    /**
     * Tampilkan antrean verifikasi penghapusan, riwayat keputusan, dan daftar nota aktif untuk koreksi internal.
     */
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'pending');

        $pending = PermintaanHapus::with(['cucian', 'pengaju'])
            ->where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)
            ->orderByDesc('diajukan_pada')
            ->get();

        $approved = PermintaanHapus::with(['cucian', 'pengaju', 'pemutus'])
            ->where('status_verifikasi', PermintaanHapus::STATUS_DISETUJUI)
            ->orderByDesc('diputuskan_pada')
            ->limit(30)
            ->get();

        $rejected = PermintaanHapus::with(['cucian', 'pengaju', 'pemutus'])
            ->where('status_verifikasi', PermintaanHapus::STATUS_DITOLAK)
            ->orderByDesc('diputuskan_pada')
            ->limit(30)
            ->get();

        $activeReceipts = Cucian::query()
            ->whereNull('dihapus_pada')
            ->orderByDesc('id_cucian')
            ->limit(50)
            ->get();

        $summary = [
            'pending' => $pending->count(),
            'approved' => PermintaanHapus::where('status_verifikasi', PermintaanHapus::STATUS_DISETUJUI)->count(),
            'rejected' => PermintaanHapus::where('status_verifikasi', PermintaanHapus::STATUS_DITOLAK)->count(),
        ];

        return view('deletion-requests.index', [
            'tab' => in_array($tab, ['pending', 'approved', 'rejected'], true) ? $tab : 'pending',
            'pending' => $pending,
            'approved' => $approved,
            'rejected' => $rejected,
            'activeReceipts' => $activeReceipts,
            'summary' => $summary,
        ]);
    }

    /**
     * Tolak permintaan hapus dari Kasir (nota cucian tetap aktif di gudang).
     */
    public function reject(PermintaanHapus $permintaan): RedirectResponse
    {
        if ($permintaan->status_verifikasi !== PermintaanHapus::STATUS_MENUNGGU) {
            return back()->withErrors(['status' => 'This deletion request has already been processed.']);
        }

        $permintaan->update([
            'status_verifikasi' => PermintaanHapus::STATUS_DITOLAK,
            'diputuskan_oleh' => auth()->id(),
            'diputuskan_pada' => now(),
        ]);

        return back()->with('success', 'Deletion request was rejected; the receipt remains active.');
    }
}
