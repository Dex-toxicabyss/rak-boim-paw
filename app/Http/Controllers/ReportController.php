<?php

namespace App\Http\Controllers;

use App\Models\Cucian;
use App\Models\PenempatanRak;
use App\Models\Rak;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$startDate, $endDate] = $this->resolvePeriod($request);

        $logs = PenempatanRak::with(['cucian', 'rak', 'pencatat'])
            ->whereBetween('masuk_rak_pada', [$startDate, $endDate])
            ->latest('masuk_rak_pada')
            ->paginate(20)
            ->withQueryString();

        $totalPlacements = PenempatanRak::whereBetween('masuk_rak_pada', [$startDate, $endDate])->count();
        $totalWeightKg = PenempatanRak::whereBetween('masuk_rak_pada', [$startDate, $endDate])->sum('berat_kg');
        $activeInRack = PenempatanRak::whereNull('keluar_rak_pada')->count();
        $totalOrders = Cucian::whereNull('dihapus_pada')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $rackSummary = Rak::where('aktif', true)
            ->withSum(['penempatanAktif as beban_aktif' => function ($q) {
                $q->whereNull('keluar_rak_pada');
            }], 'berat_kg')
            ->orderBy('kode_rak')
            ->get();

        return view('reports.index', compact(
            'logs',
            'startDate',
            'endDate',
            'totalPlacements',
            'totalWeightKg',
            'activeInRack',
            'totalOrders',
            'rackSummary'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$startDate, $endDate] = $this->resolvePeriod($request);

        $logs = PenempatanRak::with(['cucian', 'rak', 'pencatat'])
            ->whereBetween('masuk_rak_pada', [$startDate, $endDate])
            ->latest('masuk_rak_pada')
            ->get();

        $filename = 'laporan-penempatan-rak-'.$startDate->format('Ymd').'-'.$endDate->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Receipt', 'Customer', 'Rack', 'Weight (kg)', 'Recorded By', 'Entered At', 'Released At'], ',', '"', '');

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $this->csvText($log->cucian?->no_nota ?? '-'),
                    $this->csvText($log->cucian?->nama_pelanggan ?? 'Unknown'),
                    $this->csvText($log->rak?->kode_rak ?? '-'),
                    number_format((float) $log->berat_kg, 2, '.', ''),
                    $this->csvText($log->pencatat?->name ?? '-'),
                    $log->masuk_rak_pada?->format('Y-m-d H:i') ?? '-',
                    $log->keluar_rak_pada?->format('Y-m-d H:i') ?? 'Active',
                ], ',', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolvePeriod(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'string', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'string', 'date_format:Y-m-d'],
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

        return [$startDate, $endDate];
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
