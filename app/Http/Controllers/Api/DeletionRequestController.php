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
     * Tampilkan antrean verifikasi revisi nota (aju banding), riwayat keputusan, atau nota aktif untuk arsip darurat.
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

        $paginator = PermintaanHapus::with(['cucian.details.layanan', 'pengaju', 'pemutus'])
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
                'nama_pelanggan_baru' => $p->nama_pelanggan_baru,
                'perubahan_layanan' => $p->perubahan_layanan,
                'data_sebelumnya' => $p->data_sebelumnya,
                'penyesuaian_bayar' => $p->penyesuaian_bayar,
                'item_diffs' => $p->itemDiffs(),
                'proposed_total' => $p->proposedTotal(),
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
     * Setujui pengajuan revisi (aju banding): terapkan perubahan ke nota tanpa menghapusnya.
     */
    public function approve(Request $request, PermintaanHapus $permintaan): JsonResponse
    {
        $actorId = $request->user()->id;

        $result = DB::transaction(function () use ($permintaan, $actorId): array {
            $cucian = Cucian::query()->whereKey($permintaan->id_cucian)->lockForUpdate()->first();

            $locked = PermintaanHapus::query()
                ->whereKey($permintaan->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null || $locked->status_verifikasi !== PermintaanHapus::STATUS_MENUNGGU) {
                return ['ok' => false, 'message' => 'This edit request has already been processed.'];
            }

            if ($cucian === null || $cucian->dihapus_pada !== null) {
                return ['ok' => false, 'message' => 'This receipt has already been archived and cannot be edited.'];
            }

            if ($cucian->status_cucian === Cucian::STATUS_SUDAH_DIAMBIL) {
                return ['ok' => false, 'message' => 'Picked-up receipts can no longer be edited.'];
            }

            $paymentAdjustment = null;

            if ($locked->nama_pelanggan_baru !== null && trim($locked->nama_pelanggan_baru) !== '') {
                $cucian->nama_pelanggan = trim($locked->nama_pelanggan_baru);
            }

            if (is_array($locked->perubahan_layanan) && $locked->perubahan_layanan !== []) {
                $cucian->details()->delete();
                foreach ($locked->perubahan_layanan as $item) {
                    $cucian->details()->create([
                        'id_layanan' => (int) $item['id_layanan'],
                        'jumlah' => round((float) $item['jumlah'], 2),
                        'tarif_saat_transaksi' => round((float) $item['tarif_saat_transaksi'], 2),
                    ]);
                }

                $newTotal = $cucian->load('details')->totalTagihan();
                $prevPaid = round((float) ($cucian->jumlah_bayar ?? 0), 2);

                if ($cucian->status_bayar === Cucian::BAYAR_LUNAS || $prevPaid > 0) {
                    $diff = round($prevPaid - $newTotal, 2);

                    if ($diff > 0) {
                        $cucian->status_bayar = Cucian::BAYAR_LUNAS;
                        $cucian->jumlah_bayar = $prevPaid;
                        $cucian->selisih_bayar = $diff;
                        $cucian->refund_diselesaikan_pada = null;
                        $paymentAdjustment = [
                            'type' => 'refund_due',
                            'previous_paid' => $prevPaid,
                            'new_total' => $newTotal,
                            'diff' => $diff,
                            'refund_due' => $diff,
                            'previous_cash_received' => $cucian->uang_diterima !== null ? (float) $cucian->uang_diterima : null,
                            'previous_change' => $cucian->kembalian !== null ? (float) $cucian->kembalian : null,
                        ];
                    } elseif ($diff < 0) {
                        $cucian->status_bayar = Cucian::BAYAR_BELUM_LUNAS;
                        $cucian->jumlah_bayar = $prevPaid;
                        $cucian->selisih_bayar = $diff;
                        $cucian->refund_diselesaikan_pada = null;
                        $paymentAdjustment = [
                            'type' => 'balance_due',
                            'previous_paid' => $prevPaid,
                            'new_total' => $newTotal,
                            'diff' => $diff,
                            'amount_due' => abs($diff),
                            'previous_cash_received' => $cucian->uang_diterima !== null ? (float) $cucian->uang_diterima : null,
                            'previous_change' => $cucian->kembalian !== null ? (float) $cucian->kembalian : null,
                        ];
                    } else {
                        $cucian->status_bayar = Cucian::BAYAR_LUNAS;
                        $cucian->jumlah_bayar = $newTotal;
                        $cucian->selisih_bayar = 0;
                        $cucian->refund_diselesaikan_pada = null;
                        $paymentAdjustment = [
                            'type' => 'settled',
                            'previous_paid' => $prevPaid,
                            'new_total' => $newTotal,
                            'diff' => 0.0,
                        ];
                    }
                }
            }

            $cucian->save();

            $now = now();
            $locked->update([
                'status_verifikasi' => PermintaanHapus::STATUS_DISETUJUI,
                'penyesuaian_bayar' => $paymentAdjustment,
                'diputuskan_oleh' => $actorId,
                'diputuskan_pada' => $now,
            ]);

            PermintaanHapus::where('id_cucian', $locked->id_cucian)
                ->where('id_permintaan', '!=', $locked->id_permintaan)
                ->where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)
                ->update([
                    'status_verifikasi' => PermintaanHapus::STATUS_DITOLAK,
                    'diputuskan_oleh' => $actorId,
                    'diputuskan_pada' => $now,
                ]);

            return [
                'ok' => true,
                'nota' => $cucian->no_nota,
                'payment_adjustment' => $paymentAdjustment,
                'status_bayar' => $cucian->status_bayar,
                'jumlah_bayar' => (float) $cucian->jumlah_bayar,
                'selisih_bayar' => round((float) ($cucian->selisih_bayar ?? 0), 2),
                'total_tagihan' => $cucian->load('details')->totalTagihan(),
                'nama_pelanggan' => $cucian->nama_pelanggan,
            ];
        });

        if (! $result['ok']) {
            return response()->json([
                'message' => $result['message'],
            ], 422);
        }

        $message = "Edit request approved. Receipt {$result['nota']} has been updated.";
        $adj = $result['payment_adjustment'];
        if (is_array($adj) && ($adj['type'] ?? null) === 'balance_due') {
            $message .= ' Balance due: Rp '.number_format((float) $adj['amount_due'], 2, ',', '.').' (previous payment kept as credit).';
        } elseif (is_array($adj) && ($adj['type'] ?? null) === 'refund_due') {
            $message .= ' Overpayment refund due: Rp '.number_format((float) $adj['refund_due'], 2, ',', '.').'.';
        }

        return response()->json([
            'message' => $message,
            'data' => [
                'id_permintaan' => (int) $permintaan->id_permintaan,
                'status_verifikasi' => PermintaanHapus::STATUS_DISETUJUI,
                'payment_adjustment' => $adj,
                'status_bayar' => $result['status_bayar'],
                'jumlah_bayar' => $result['jumlah_bayar'],
                'selisih_bayar' => $result['selisih_bayar'],
                'total_tagihan' => $result['total_tagihan'],
                'nama_pelanggan' => $result['nama_pelanggan'],
            ],
        ]);
    }

    /**
     * Tolak pengajuan revisi dari Kasir (nota tetap seperti semula).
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
                'message' => 'This edit request has already been processed.',
            ], 422);
        }

        return response()->json([
            'message' => 'Edit request was rejected; the receipt remains unchanged.',
            'data' => [
                'id_permintaan' => (int) $permintaan->id_permintaan,
                'status_verifikasi' => PermintaanHapus::STATUS_DITOLAK,
            ],
        ]);
    }

    /**
     * Arsip darurat (soft-delete) nota untuk koreksi kesalahan input internal.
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
                    'status_verifikasi' => PermintaanHapus::STATUS_DITOLAK,
                    'diputuskan_oleh' => $actorId,
                    'diputuskan_pada' => $now,
                ]);

            return true;
        });

        if (! $deleted) {
            return response()->json([
                'message' => 'This receipt has already been archived.',
            ], 422);
        }

        return response()->json([
            'message' => "Receipt {$cucian->no_nota} was archived and released from any active rack.",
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
