<?php

namespace App\Http\Controllers;

use App\Models\Cucian;
use App\Models\PenempatanRak;
use App\Models\Rak;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->start_date)->startOfDay()
            : now()->startOfMonth();

        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->end_date)->endOfDay()
            : now()->endOfDay();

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
        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->start_date)->startOfDay()
            : now()->startOfMonth();

        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->end_date)->endOfDay()
            : now()->endOfDay();

        $logs = PenempatanRak::with(['cucian', 'rak', 'pencatat'])
            ->whereBetween('masuk_rak_pada', [$startDate, $endDate])
            ->latest('masuk_rak_pada')
            ->get();

        $filename = 'laporan-penempatan-rak-'.$startDate->format('Ymd').'-'.$endDate->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Receipt', 'Customer', 'Rack', 'Weight (kg)', 'Recorded By', 'Entered At', 'Released At']);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->cucian?->no_nota ?? '-',
                    $log->cucian?->nama_pelanggan ?? 'Unknown',
                    $log->rak?->kode_rak ?? '-',
                    number_format((float) $log->berat_kg, 2, '.', ''),
                    $log->pencatat?->name ?? '-',
                    $log->masuk_rak_pada?->format('Y-m-d H:i') ?? '-',
                    $log->keluar_rak_pada?->format('Y-m-d H:i') ?? 'Active',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
