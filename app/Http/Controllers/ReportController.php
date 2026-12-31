<?php

namespace App\Http\Controllers;

use App\Models\Cucian;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$startDate, $endDate, $paymentStatus, $search] = $this->resolveFilters($request);

        $baseQuery = $this->buildFilteredQuery($startDate, $endDate, $paymentStatus, $search);

        $allMatching = (clone $baseQuery)->with('details')->get();
        $summary = $this->computeSummary($allMatching);

        $transactions = (clone $baseQuery)
            ->with(['details.layanan', 'diterimaOleh', 'penempatanAktif.rak'])
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id_cucian')
            ->paginate(20)
            ->withQueryString();

        return view('reports.index', compact(
            'transactions',
            'startDate',
            'endDate',
            'paymentStatus',
            'search',
            'summary'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$startDate, $endDate, $paymentStatus, $search] = $this->resolveFilters($request);

        $transactions = $this->buildFilteredQuery($startDate, $endDate, $paymentStatus, $search)
            ->with(['details.layanan', 'diterimaOleh'])
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id_cucian')
            ->get();

        $filename = 'laporan-transaksi-penjualan-'.$startDate->format('Ymd').'-'.$endDate->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Receipt',
                'Tracking Code',
                'Customer',
                'Services',
                'Transaction Date',
                'Cashier',
                'Laundry Status',
                'Payment Status',
                'Total (Rp)',
            ], ',', '"', '');

            foreach ($transactions as $receipt) {
                $services = $receipt->details->map(function ($detail): string {
                    $name = $detail->layanan?->nama_layanan ?? "Service #{$detail->id_layanan}";
                    $unit = $detail->layanan?->satuan ?? '';

                    return trim($name.' ('.(float) $detail->jumlah.' '.$unit.')');
                })->implode('; ');

                $statusLabel = match ($receipt->status_cucian) {
                    Cucian::STATUS_SIAP_DIAMBIL => 'Ready for Pickup',
                    Cucian::STATUS_SUDAH_DIAMBIL => 'Picked Up',
                    default => 'Processing',
                };
                $paymentLabel = $receipt->status_bayar === Cucian::BAYAR_LUNAS ? 'Paid' : 'Unpaid';
                $total = $receipt->status_bayar === Cucian::BAYAR_LUNAS
                    ? (float) $receipt->jumlah_bayar
                    : $receipt->totalTagihan();

                fputcsv($handle, [
                    $this->csvText((string) $receipt->no_nota),
                    $this->csvText((string) $receipt->kode_lacak),
                    $this->csvText((string) $receipt->nama_pelanggan),
                    $this->csvText($services !== '' ? $services : '-'),
                    $receipt->tanggal_masuk?->format('Y-m-d H:i') ?? '-',
                    $this->csvText((string) ($receipt->diterimaOleh?->name ?? '-')),
                    $this->csvText($statusLabel),
                    $this->csvText($paymentLabel),
                    number_format($total, 2, '.', ''),
                ], ',', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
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

    private function buildFilteredQuery(Carbon $startDate, Carbon $endDate, string $paymentStatus, string $search): Builder
    {
        return Cucian::aktif()
            ->whereBetween('tanggal_masuk', [$startDate, $endDate])
            ->when($paymentStatus !== 'all', fn (Builder $q) => $q->where('status_bayar', $paymentStatus))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->whereLike('no_nota', "%{$search}%")
                        ->orWhereLike('nama_pelanggan', "%{$search}%")
                        ->orWhereLike('kode_lacak', "%{$search}%");
                });
            });
    }

    /**
     * @param  Collection<int, Cucian>  $items
     * @return array<string, int|float>
     */
    private function computeSummary($items): array
    {
        $paidCount = 0;
        $unpaidCount = 0;
        $paidRevenue = 0.0;
        $unpaidAmount = 0.0;
        $refundDueAmount = 0.0;
        $totalBilled = 0.0;

        foreach ($items as $receipt) {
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

        return [
            'total_transactions' => $items->count(),
            'paid_count' => $paidCount,
            'unpaid_count' => $unpaidCount,
            'paid_revenue' => round($paidRevenue, 2),
            'unpaid_amount' => round($unpaidAmount, 2),
            'refund_due_amount' => round($refundDueAmount, 2),
            'total_billed' => round($totalBilled, 2),
        ];
    }

    private function csvText(string $value): string
    {
        // Spreadsheet applications may ignore leading whitespace before a formula.
        if (preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
