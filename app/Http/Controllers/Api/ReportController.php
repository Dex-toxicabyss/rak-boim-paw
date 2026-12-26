<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cucian;
use App\Models\PenempatanRak;
use App\Models\Rak;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    /**
     * Kembalikan laporan penempatan rak, ringkasan periode, dan utilisasi rak dalam format JSON.
     */
    public function index(Request $request): JsonResponse
    {
        [$startDate, $endDate] = $this->resolvePeriod($request);
        $perPage = max(1, min(50, (int) $request->query('per_page', 20)));

        $paginator = PenempatanRak::with(['cucian', 'rak', 'pencatat'])
            ->whereBetween('masuk_rak_pada', [$startDate, $endDate])
            ->latest('masuk_rak_pada')
            ->paginate($perPage);

        $totalPlacements = PenempatanRak::whereBetween('masuk_rak_pada', [$startDate, $endDate])->count();
        $totalWeightKg = (float) PenempatanRak::whereBetween('masuk_rak_pada', [$startDate, $endDate])->sum('berat_kg');
        $activeInRack = PenempatanRak::whereNull('keluar_rak_pada')->count();
        $totalOrders = Cucian::whereNull('dihapus_pada')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $rackSummary = Rak::where('aktif', true)
            ->withSum(['penempatanAktif as beban_aktif' => function ($q): void {
                $q->whereNull('keluar_rak_pada');
            }], 'berat_kg')
            ->orderBy('kode_rak')
            ->get()
            ->map(fn (Rak $r): array => [
                'id_rak' => (int) $r->id_rak,
                'kode_rak' => (string) $r->kode_rak,
                'nama_rak' => (string) $r->nama_rak,
                'kapasitas_kg' => (float) $r->kapasitas_kg,
                'beban_aktif_kg' => round((float) ($r->beban_aktif ?? 0), 2),
            ])
            ->values()
            ->all();

        return response()->json([
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
            ],
            'summary' => [
                'total_placements' => $totalPlacements,
                'total_weight_kg' => round($totalWeightKg, 2),
                'active_in_rack' => $activeInRack,
                'total_orders' => $totalOrders,
            ],
            'rack_summary' => $rackSummary,
            'logs' => $paginator->getCollection()->map(fn (PenempatanRak $log): array => [
                'id_penempatan' => (int) $log->id_penempatan,
                'no_nota' => $log->cucian?->no_nota,
                'nama_pelanggan' => $log->cucian?->nama_pelanggan,
                'kode_rak' => $log->rak?->kode_rak,
                'berat_kg' => (float) $log->berat_kg,
                'dicatat_oleh' => $log->pencatat?->name,
                'masuk_rak_pada' => $log->masuk_rak_pada?->toISOString(),
                'keluar_rak_pada' => $log->keluar_rak_pada?->toISOString(),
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
}
