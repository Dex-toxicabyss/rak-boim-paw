<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cucian;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    /**
     * Kembalikan riwayat transaksi penjualan (hanya history transaksi + ringkasan omzet) dalam format JSON.
     */
    public function index(Request $request): JsonResponse
    {
        [$startDate, $endDate, $paymentStatus, $search] = $this->resolveFilters($request);
        $perPage = max(1, min(50, (int) $request->query('per_page', 20)));

        $baseQuery = Cucian::aktif()
            ->whereBetween('tanggal_masuk', [$startDate, $endDate])
            ->when($paymentStatus !== 'all', fn (Builder $q) => $q->where('status_bayar', $paymentStatus))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->whereLike('no_nota', "%{$search}%")
                        ->orWhereLike('nama_pelanggan', "%{$search}%")
                        ->orWhereLike('kode_lacak', "%{$search}%");
                });
            });

        $allMatching = (clone $baseQuery)->with('details')->get();
        $paidCount = 0;
        $unpaidCount = 0;
        $paidRevenue = 0.0;
        $unpaidAmount = 0.0;
        $refundDueAmount = 0.0;
        $totalBilled = 0.0;

        foreach ($allMatching as $receipt) {
            $bill = $receipt->totalTagihan();
            $paid = (float) ($receipt->jumlah_bayar ?? 0);
            $totalBilled += $bill;
            $paidRevenue += $paid;
            if ($receipt->status_bayar === Cucian::BAYAR_LUNAS) {
                $paidCount++;
                if ($receipt->hasPendingRefund()) {
                    $refundDueAmount += $receipt->refundDue();
                }
            } else {
                $unpaidCount++;
                $unpaidAmount += max(0.0, round($bill - $paid, 2));
            }
        }

        $paginator = (clone $baseQuery)
            ->with(['details.layanan', 'diterimaOleh', 'penempatanAktif.rak'])
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id_cucian')
            ->paginate($perPage);

        return response()->json([
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
            ],
            'filters' => [
                'payment_status' => $paymentStatus,
                'search' => $search,
            ],
            'summary' => [
                'total_transactions' => $allMatching->count(),
                'paid_count' => $paidCount,
                'unpaid_count' => $unpaidCount,
                'paid_revenue' => round($paidRevenue, 2),
                'unpaid_amount' => round($unpaidAmount, 2),
                'refund_due_amount' => round($refundDueAmount, 2),
                'total_billed' => round($totalBilled, 2),
            ],
            'transactions' => $paginator->getCollection()->map(function (Cucian $receipt): array {
                $activePlacement = $receipt->penempatanAktif->first();
                $services = $receipt->details->map(fn ($d): string => trim(
                    ($d->layanan?->nama_layanan ?? "Service #{$d->id_layanan}").' ('.(float) $d->jumlah.' '.($d->layanan?->satuan ?? '').')'
                ))->values()->all();

                return [
                    'id_cucian' => (int) $receipt->id_cucian,
                    'no_nota' => (string) $receipt->no_nota,
                    'kode_lacak' => (string) $receipt->kode_lacak,
                    'nama_pelanggan' => (string) $receipt->nama_pelanggan,
                    'services' => $services,
                    'status_cucian' => (string) $receipt->status_cucian,
                    'status_bayar' => (string) $receipt->status_bayar,
                    'total_tagihan' => $receipt->totalTagihan(),
                    'jumlah_bayar' => (float) $receipt->jumlah_bayar,
                    'uang_diterima' => $receipt->uang_diterima !== null ? (float) $receipt->uang_diterima : null,
                    'kembalian' => $receipt->kembalian !== null ? (float) $receipt->kembalian : null,
                    'selisih_bayar' => round((float) ($receipt->selisih_bayar ?? 0), 2),
                    'amount_due' => $receipt->amountDue(),
                    'refund_due' => $receipt->hasPendingRefund() ? $receipt->refundDue() : 0.0,
                    'cashier' => $receipt->diterimaOleh?->name,
                    'kode_rak' => $activePlacement?->rak?->kode_rak,
                    'tanggal_masuk' => $receipt->tanggal_masuk?->toISOString(),
                    'dibayar_pada' => $receipt->dibayar_pada?->toISOString(),
                    'waktu_diambil' => $receipt->waktu_diambil?->toISOString(),
                ];
            })->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string, 3: string}
     */
    private function resolveFilters(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'string', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'string', 'date_format:Y-m-d'],
            'payment_status' => ['nullable', 'string'],
            'search' => ['nullable', 'string', 'max:100'],
        ], [
            'start_date.date_format' => 'Start date must be a valid date in YYYY-MM-DD format.',
            'end_date.date_format' => 'End date must be a valid date in YYYY-MM-DD format.',
        ]);

        $startDate = ! empty($validated['start_date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['start_date'])->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $endDate = ! empty($validated['end_date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['end_date'])->endOfDay()
            : now()->endOfDay();

        if ($startDate->gt($endDate)) {
            throw ValidationException::withMessages([
                'end_date' => 'End date must be on or after the start date.',
            ]);
        }

        $paymentStatus = in_array($validated['payment_status'] ?? 'all', ['all', Cucian::BAYAR_LUNAS, Cucian::BAYAR_BELUM_LUNAS], true)
            ? ($validated['payment_status'] ?? 'all')
            : 'all';

        $search = trim($validated['search'] ?? '');

        return [$startDate, $endDate, $paymentStatus, $search];
    }
}
