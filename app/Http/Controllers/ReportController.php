<?php

namespace App\Http\Controllers;

use App\Models\Cucian;
use App\Models\PenempatanRak;
use App\Models\Rak;
use Carbon\Carbon;
use Illuminate\Http\Request;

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
}
