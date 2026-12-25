<?php

namespace App\Http\Controllers;

use App\Models\Cucian;
use App\Models\PermintaanHapus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DeletionRequestController extends Controller
{
    /**
     * Tampilkan antrean verifikasi penghapusan, riwayat keputusan, dan daftar nota aktif untuk koreksi internal.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'tab' => ['nullable', 'string'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $statuses = [
            'pending' => PermintaanHapus::STATUS_MENUNGGU,
            'approved' => PermintaanHapus::STATUS_DISETUJUI,
            'rejected' => PermintaanHapus::STATUS_DITOLAK,
        ];
        $tab = $validated['tab'] ?? 'pending';
        $tab = isset($statuses[$tab]) || $tab === 'direct' ? $tab : 'pending';
        $search = trim($validated['search'] ?? '');
        $rows = null;
        $activeReceipts = null;

        if ($tab === 'direct') {
            $activeReceipts = Cucian::query()
                ->whereNull('dihapus_pada')
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->whereLike('no_nota', "%{$search}%")
                            ->orWhereLike('nama_pelanggan', "%{$search}%")
                            ->orWhereLike('kode_lacak', "%{$search}%");
                    });
                })
                ->orderByDesc('id_cucian')
                ->paginate(15)
                ->withQueryString();
        } else {
            $rows = PermintaanHapus::with(['cucian', 'pengaju', 'pemutus'])
                ->where('status_verifikasi', $statuses[$tab])
                ->orderByDesc($tab === 'pending' ? 'diajukan_pada' : 'diputuskan_pada')
                ->orderByDesc('id_permintaan')
                ->paginate(15)
                ->withQueryString();
        }

        $summary = [
            'pending' => PermintaanHapus::where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)->count(),
            'approved' => PermintaanHapus::where('status_verifikasi', PermintaanHapus::STATUS_DISETUJUI)->count(),
            'rejected' => PermintaanHapus::where('status_verifikasi', PermintaanHapus::STATUS_DITOLAK)->count(),
        ];

        return view('deletion-requests.index', [
            'tab' => $tab,
            'search' => $search,
            'rows' => $rows,
            'activeReceipts' => $activeReceipts,
            'summary' => $summary,
        ]);
    }

    /**
     * Setujui permintaan hapus dalam transaksi: tandai disetujui, soft-delete nota, & lepaskan beban rak aktif.
     */
    public function approve(PermintaanHapus $permintaan): RedirectResponse
    {
        $approved = DB::transaction(function () use ($permintaan): bool {
            Cucian::query()->whereKey($permintaan->id_cucian)->lockForUpdate()->firstOrFail();

            $locked = PermintaanHapus::query()
                ->whereKey($permintaan->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null || $locked->status_verifikasi !== PermintaanHapus::STATUS_MENUNGGU) {
                return false;
            }

            $now = now();

            $locked->update([
                'status_verifikasi' => PermintaanHapus::STATUS_DISETUJUI,
                'diputuskan_oleh' => auth()->id(),
                'diputuskan_pada' => $now,
            ]);

            PermintaanHapus::where('id_cucian', $locked->id_cucian)
                ->where('id_permintaan', '!=', $locked->id_permintaan)
                ->where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)
                ->update([
                    'status_verifikasi' => PermintaanHapus::STATUS_DISETUJUI,
                    'diputuskan_oleh' => auth()->id(),
                    'diputuskan_pada' => $now,
                ]);

            $this->softDeleteReceiptAndReleaseRack((int) $locked->id_cucian, $now);

            return true;
        });

        if (! $approved) {
            return back()->withErrors(['status' => 'This deletion request has already been processed.']);
        }

        $nota = $permintaan->cucian?->no_nota ?? "#{$permintaan->id_cucian}";

        return back()->with('success', "Deletion request approved. Receipt {$nota} was archived and released from racks.");
    }

    /**
     * Tolak permintaan hapus dari Kasir (nota cucian tetap aktif di gudang).
     */
    public function reject(PermintaanHapus $permintaan): RedirectResponse
    {
        $rejected = DB::transaction(function () use ($permintaan): bool {
            $locked = PermintaanHapus::query()
                ->whereKey($permintaan->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null || $locked->status_verifikasi !== PermintaanHapus::STATUS_MENUNGGU) {
                return false;
            }

            $locked->update([
                'status_verifikasi' => PermintaanHapus::STATUS_DITOLAK,
                'diputuskan_oleh' => auth()->id(),
                'diputuskan_pada' => now(),
            ]);

            return true;
        });

        if (! $rejected) {
            return back()->withErrors(['status' => 'This deletion request has already been processed.']);
        }

        return back()->with('success', 'Deletion request was rejected; the receipt remains active.');
    }

    /**
     * Hapus langsung (soft-delete) nota untuk koreksi kesalahan input internal oleh Owner/Warehouse Manager.
     */
    public function directDelete(Cucian $cucian): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($cucian): bool {
            $locked = Cucian::query()
                ->whereKey($cucian->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null || $locked->dihapus_pada !== null) {
                return false;
            }

            $now = now();

            $this->softDeleteReceiptAndReleaseRack((int) $locked->id_cucian, $now);

            PermintaanHapus::where('id_cucian', $locked->id_cucian)
                ->where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)
                ->update([
                    'status_verifikasi' => PermintaanHapus::STATUS_DISETUJUI,
                    'diputuskan_oleh' => auth()->id(),
                    'diputuskan_pada' => $now,
                ]);

            return true;
        });

        if (! $deleted) {
            return back()->withErrors(['status' => 'This receipt has already been deleted.']);
        }

        return back()->with('success', "Receipt {$cucian->no_nota} was soft-deleted and released from any active rack.");
    }

    /**
     * Tandai dihapus_pada pada cucian (sekali saja, tanpa menimpa jejak waktu hapus lama) dan tutup penempatan_rak aktif.
     */
    private function softDeleteReceiptAndReleaseRack(int $cucianId, mixed $timestamp): void
    {
        Cucian::where('id_cucian', $cucianId)
            ->whereNull('dihapus_pada')
            ->update([
                'dihapus_pada' => $timestamp,
            ]);

        DB::table('penempatan_rak')
            ->where('id_cucian', $cucianId)
            ->whereNull('keluar_rak_pada')
            ->update(['keluar_rak_pada' => $timestamp]);
    }
}
