<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cucian;
use App\Models\PermintaanHapus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DeletionRequestController extends Controller
{
    /**
     * Tampilkan antrean verifikasi penghapusan, riwayat keputusan, atau nota aktif untuk hapus langsung.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tab' => ['nullable', 'string'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $statuses = [
            'pending' => PermintaanHapus::STATUS_MENUNGGU,
            'approved' => PermintaanHapus::STATUS_DISETUJUI,
            'rejected' => PermintaanHapus::STATUS_DITOLAK,
        ];

        $tab = $validated['tab'] ?? 'pending';
        $tab = isset($statuses[$tab]) || $tab === 'direct' ? $tab : 'pending';
        $search = trim($validated['search'] ?? '');
        $perPage = (int) ($validated['per_page'] ?? 15);

        $summary = [
            'pending' => PermintaanHapus::where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)->count(),
            'approved' => PermintaanHapus::where('status_verifikasi', PermintaanHapus::STATUS_DISETUJUI)->count(),
            'rejected' => PermintaanHapus::where('status_verifikasi', PermintaanHapus::STATUS_DITOLAK)->count(),
        ];

        if ($tab === 'direct') {
            $paginator = Cucian::query()
                ->whereNull('dihapus_pada')
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->whereLike('no_nota', "%{$search}%")
                            ->orWhereLike('nama_pelanggan', "%{$search}%")
                            ->orWhereLike('kode_lacak', "%{$search}%");
                    });
                })
                ->orderByDesc('id_cucian')
                ->paginate($perPage);

            return response()->json([
                'tab' => $tab,
                'summary' => $summary,
                'data' => $paginator->getCollection()->map(fn (Cucian $c): array => [
                    'id_cucian' => (int) $c->id_cucian,
                    'no_nota' => (string) $c->no_nota,
                    'kode_lacak' => (string) $c->kode_lacak,
                    'nama_pelanggan' => (string) $c->nama_pelanggan,
                    'status_cucian' => (string) $c->status_cucian,
                    'status_bayar' => (string) $c->status_bayar,
                ])->values()->all(),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ]);
        }

        $paginator = PermintaanHapus::with(['cucian', 'pengaju', 'pemutus'])
            ->where('status_verifikasi', $statuses[$tab])
            ->orderByDesc($tab === 'pending' ? 'diajukan_pada' : 'diputuskan_pada')
            ->orderByDesc('id_permintaan')
            ->paginate($perPage);

        return response()->json([
            'tab' => $tab,
            'summary' => $summary,
            'data' => $paginator->getCollection()->map(fn (PermintaanHapus $p): array => [
                'id_permintaan' => (int) $p->id_permintaan,
                'id_cucian' => (int) $p->id_cucian,
                'no_nota' => $p->cucian?->no_nota,
                'nama_pelanggan' => $p->cucian?->nama_pelanggan,
                'alasan_pengajuan' => (string) $p->alasan_pengajuan,
                'status_verifikasi' => (string) $p->status_verifikasi,
                'pengaju' => $p->pengaju ? ['id' => $p->pengaju->id, 'name' => $p->pengaju->name] : null,
                'pemutus' => $p->pemutus ? ['id' => $p->pemutus->id, 'name' => $p->pemutus->name] : null,
                'diajukan_pada' => $p->diajukan_pada?->toISOString(),
                'diputuskan_pada' => $p->diputuskan_pada?->toISOString(),
            ])->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Setujui permintaan hapus: soft-delete nota & lepaskan beban rak aktif.
     */
    public function approve(Request $request, PermintaanHapus $permintaan): JsonResponse
    {
        $actorId = $request->user()->id;

        $approved = DB::transaction(function () use ($permintaan, $actorId): bool {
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
                'diputuskan_oleh' => $actorId,
                'diputuskan_pada' => $now,
            ]);

            PermintaanHapus::where('id_cucian', $locked->id_cucian)
                ->where('id_permintaan', '!=', $locked->id_permintaan)
                ->where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)
                ->update([
                    'status_verifikasi' => PermintaanHapus::STATUS_DISETUJUI,
                    'diputuskan_oleh' => $actorId,
                    'diputuskan_pada' => $now,
                ]);

            $this->softDeleteReceiptAndReleaseRack((int) $locked->id_cucian, $now);

            return true;
        });

        if (! $approved) {
            return response()->json([
                'message' => 'This deletion request has already been processed.',
            ], 422);
        }

        $nota = $permintaan->cucian?->no_nota ?? "#{$permintaan->id_cucian}";

        return response()->json([
            'message' => "Deletion request approved. Receipt {$nota} was archived and released from racks.",
            'data' => [
                'id_permintaan' => (int) $permintaan->id_permintaan,
                'status_verifikasi' => PermintaanHapus::STATUS_DISETUJUI,
            ],
        ]);
    }

    /**
     * Tolak permintaan hapus dari Kasir (nota tetap aktif).
     */
    public function reject(Request $request, PermintaanHapus $permintaan): JsonResponse
    {
        $actorId = $request->user()->id;

        $rejected = DB::transaction(function () use ($permintaan, $actorId): bool {
            $locked = PermintaanHapus::query()
                ->whereKey($permintaan->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null || $locked->status_verifikasi !== PermintaanHapus::STATUS_MENUNGGU) {
                return false;
            }

            $locked->update([
                'status_verifikasi' => PermintaanHapus::STATUS_DITOLAK,
                'diputuskan_oleh' => $actorId,
                'diputuskan_pada' => now(),
            ]);

            return true;
        });

        if (! $rejected) {
            return response()->json([
                'message' => 'This deletion request has already been processed.',
            ], 422);
        }

        return response()->json([
            'message' => 'Deletion request was rejected; the receipt remains active.',
            'data' => [
                'id_permintaan' => (int) $permintaan->id_permintaan,
                'status_verifikasi' => PermintaanHapus::STATUS_DITOLAK,
            ],
        ]);
    }

    /**
     * Hapus langsung (soft-delete) nota untuk koreksi kesalahan input internal.
     */
    public function directDelete(Request $request, Cucian $cucian): JsonResponse
    {
        $actorId = $request->user()->id;

        $deleted = DB::transaction(function () use ($cucian, $actorId): bool {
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
                    'diputuskan_oleh' => $actorId,
                    'diputuskan_pada' => $now,
                ]);

            return true;
        });

        if (! $deleted) {
            return response()->json([
                'message' => 'This receipt has already been deleted.',
            ], 422);
        }

        return response()->json([
            'message' => "Receipt {$cucian->no_nota} was soft-deleted and released from any active rack.",
            'data' => [
                'id_cucian' => (int) $cucian->id_cucian,
                'deleted' => true,
            ],
        ]);
    }

    private function softDeleteReceiptAndReleaseRack(int $cucianId, mixed $timestamp): void
    {
        Cucian::where('id_cucian', $cucianId)
            ->whereNull('dihapus_pada')
            ->update([
                'dihapus_pada' => $timestamp,
            ]);

        if (Schema::hasTable('penempatan_rak')) {
            DB::table('penempatan_rak')
                ->where('id_cucian', $cucianId)
                ->whereNull('keluar_rak_pada')
                ->update(['keluar_rak_pada' => $timestamp]);
        }
    }
}
