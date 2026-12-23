<?php

namespace App\Http\Controllers;

use App\Models\Cucian;
use App\Models\PermintaanHapus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
     * Setujui permintaan hapus dalam transaksi: tandai disetujui, soft-delete nota, & lepaskan beban rak aktif.
     */
    public function approve(PermintaanHapus $permintaan): RedirectResponse
    {
        if ($permintaan->status_verifikasi !== PermintaanHapus::STATUS_MENUNGGU) {
            return back()->withErrors(['status' => 'This deletion request has already been processed.']);
        }

        DB::transaction(function () use ($permintaan): void {
            $now = now();

            $permintaan->update([
                'status_verifikasi' => PermintaanHapus::STATUS_DISETUJUI,
                'diputuskan_oleh' => auth()->id(),
                'diputuskan_pada' => $now,
            ]);

            PermintaanHapus::where('id_cucian', $permintaan->id_cucian)
                ->where('id_permintaan', '!=', $permintaan->id_permintaan)
                ->where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)
                ->update([
                    'status_verifikasi' => PermintaanHapus::STATUS_DISETUJUI,
                    'diputuskan_oleh' => auth()->id(),
                    'diputuskan_pada' => $now,
                ]);

            $this->softDeleteReceiptAndReleaseRack((int) $permintaan->id_cucian, $now);
        });

        $nota = $permintaan->cucian?->no_nota ?? "#{$permintaan->id_cucian}";

        return back()->with('success', "Deletion request approved. Receipt {$nota} was archived and released from racks.");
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

    /**
     * Hapus langsung (soft-delete) nota untuk koreksi kesalahan input internal oleh Owner/Warehouse Manager.
     */
    public function directDelete(Cucian $cucian): RedirectResponse
    {
        if ($cucian->dihapus_pada !== null) {
            return back()->withErrors(['status' => 'This receipt has already been deleted.']);
        }

        DB::transaction(function () use ($cucian): void {
            $now = now();

            $this->softDeleteReceiptAndReleaseRack((int) $cucian->id_cucian, $now);

            PermintaanHapus::where('id_cucian', $cucian->id_cucian)
                ->where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)
                ->update([
                    'status_verifikasi' => PermintaanHapus::STATUS_DISETUJUI,
                    'diputuskan_oleh' => auth()->id(),
                    'diputuskan_pada' => $now,
                ]);
        });

        return back()->with('success', "Receipt {$cucian->no_nota} was soft-deleted and released from any active rack.");
    }

    /**
     * Tandai dihapus_pada pada cucian dan tutup penempatan_rak aktif secara defensif.
     */
    private function softDeleteReceiptAndReleaseRack(int $cucianId, mixed $timestamp): void
    {
        Cucian::where('id_cucian', $cucianId)->update([
            'dihapus_pada' => $timestamp,
        ]);

        if (Schema::hasTable('penempatan_rak') && Schema::hasColumn('penempatan_rak', 'keluar_rak_pada')) {
            $cucianFk = Schema::hasColumn('penempatan_rak', 'id_cucian') ? 'id_cucian' : 'cucian_id';

            DB::table('penempatan_rak')
                ->where($cucianFk, $cucianId)
                ->whereNull('keluar_rak_pada')
                ->update(['keluar_rak_pada' => $timestamp]);
        }
    }
}
