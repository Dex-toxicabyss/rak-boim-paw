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
     * Tampilkan antrean verifikasi revisi nota (aju banding), riwayat keputusan, dan arsip darurat internal.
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
            $rows = PermintaanHapus::with(['cucian.details.layanan', 'pengaju', 'pemutus'])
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
     * Setujui pengajuan revisi (aju banding): terapkan perubahan nama pelanggan / layanan ke nota tanpa menghapusnya.
     */
    public function approve(PermintaanHapus $permintaan): RedirectResponse
    {
        $result = DB::transaction(function () use ($permintaan): array {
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
                'diputuskan_oleh' => auth()->id(),
                'diputuskan_pada' => $now,
            ]);

            PermintaanHapus::where('id_cucian', $locked->id_cucian)
                ->where('id_permintaan', '!=', $locked->id_permintaan)
                ->where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)
                ->update([
                    'status_verifikasi' => PermintaanHapus::STATUS_DITOLAK,
                    'diputuskan_oleh' => auth()->id(),
                    'diputuskan_pada' => $now,
                ]);

            return [
                'ok' => true,
                'nota' => $cucian->no_nota,
                'payment_adjustment' => $paymentAdjustment,
            ];
        });

        if (! $result['ok']) {
            return back()->withErrors(['status' => $result['message']]);
        }

        $message = "Edit request approved. Receipt {$result['nota']} has been updated.";
        $adj = $result['payment_adjustment'];
        if (is_array($adj) && ($adj['type'] ?? null) === 'balance_due') {
            $message .= ' Balance due: Rp '.number_format((float) $adj['amount_due'], 2, ',', '.').' (previous payment kept as credit).';
        } elseif (is_array($adj) && ($adj['type'] ?? null) === 'refund_due') {
            $message .= ' Overpayment refund due: Rp '.number_format((float) $adj['refund_due'], 2, ',', '.').'.';
        }

        return back()->with('success', $message);
    }

    /**
     * Tolak pengajuan revisi dari Kasir (nota tetap seperti semula).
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
            return back()->withErrors(['status' => 'This edit request has already been processed.']);
        }

        return back()->with('success', 'Edit request was rejected; the receipt remains unchanged.');
    }

    /**
     * Arsip darurat (soft-delete) nota untuk koreksi internal oleh Owner/Warehouse Manager.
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
                    'status_verifikasi' => PermintaanHapus::STATUS_DITOLAK,
                    'diputuskan_oleh' => auth()->id(),
                    'diputuskan_pada' => $now,
                ]);

            return true;
        });

        if (! $deleted) {
            return back()->withErrors(['status' => 'This receipt has already been archived.']);
        }

        return back()->with('success', "Receipt {$cucian->no_nota} was archived and released from any active rack.");
    }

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
