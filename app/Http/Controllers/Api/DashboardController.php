<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SalesChartBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /**
     * Kembalikan ringkasan KPI, kapasitas rak, dan daftar cucian aktif dalam format JSON.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $search = trim(is_string($request->query('q')) ? $request->query('q') : '');

        $laundry = $this->resolveCucianStats($search);
        $rackSummary = $this->resolveRackSummary();
        $pendingEdit = $this->resolvePendingDeletes();
        $salesChart = SalesChartBuilder::build();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'role_label' => $user->roleLabel(),
            ],
            'search' => $search,
            'kpis' => [
                'total_active' => $laundry['total_active'],
                'unclaimed' => $laundry['unclaimed'],
                'claimed' => $laundry['claimed'],
                'ready_pickup' => $laundry['ready_pickup'],
                'pending_delete' => $pendingEdit,
                'pending_edit' => $pendingEdit,
                'high_load_racks' => $rackSummary['high_load_racks'],
            ],
            'warehouse_capacity' => $rackSummary['capacity'],
            'racks' => $rackSummary['racks'],
            'active_items' => $laundry['items'],
            'sales_chart' => $salesChart,
        ]);
    }

    /**
     * Hitung KPI & daftar cucian aktif dari tabel `cucian` secara defensif.
     *
     * @return array{total_active: int, unclaimed: int, claimed: int, ready_pickup: int, items: array<int, array<string, mixed>>}
     */
    private function resolveCucianStats(string $search): array
    {
        if (! Schema::hasTable('cucian')) {
            return [
                'total_active' => 0,
                'unclaimed' => 0,
                'claimed' => 0,
                'ready_pickup' => 0,
                'items' => [],
            ];
        }

        $activeStatuses = ['diproses', 'Diproses', 'di_gudang', 'tersimpan', 'belum_diambil', 'siap_diambil', 'Siap Diambil'];
        $readyStatuses = ['siap_diambil', 'Siap Diambil'];
        $claimedStatuses = ['sudah_diambil', 'Sudah Diambil', 'diambil', 'selesai'];

        $baseCount = fn () => DB::table('cucian')->whereNull('dihapus_pada');
        $totalActive = (int) $baseCount()->whereIn('status_cucian', $activeStatuses)->count();
        $readyPickup = (int) $baseCount()->whereIn('status_cucian', $readyStatuses)->count();
        $claimed = (int) $baseCount()->whereIn('status_cucian', $claimedStatuses)->count();

        $query = DB::table('cucian as c')
            ->select([
                'c.id_cucian',
                'c.no_nota',
                'c.kode_lacak',
                'c.nama_pelanggan',
                'c.status_cucian',
                'c.status_bayar',
                'c.tanggal_masuk',
            ])
            ->whereNull('c.dihapus_pada');

        if (Schema::hasTable('penempatan_rak') && Schema::hasTable('rak')) {
            $query->leftJoin('penempatan_rak as pr', function ($join): void {
                $join->on('pr.id_cucian', '=', 'c.id_cucian')
                    ->whereNull('pr.keluar_rak_pada');
            })
                ->leftJoin('rak as r', 'r.id_rak', '=', 'pr.id_rak')
                ->addSelect('r.kode_rak', 'pr.berat_kg');
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($sub) use ($like): void {
                $sub->where('c.no_nota', 'like', $like)
                    ->orWhere('c.kode_lacak', 'like', $like)
                    ->orWhere('c.nama_pelanggan', 'like', $like);
            });
        } else {
            $query->whereIn('c.status_cucian', $activeStatuses);
        }

        $items = $query
            ->orderByDesc('c.id_cucian')
            ->limit($search !== '' ? 10 : 6)
            ->get()
            ->map(fn (object $row): array => [
                'id_cucian' => (int) $row->id_cucian,
                'no_nota' => (string) $row->no_nota,
                'kode_lacak' => (string) $row->kode_lacak,
                'nama_pelanggan' => (string) $row->nama_pelanggan,
                'status_cucian' => (string) $row->status_cucian,
                'status_bayar' => (string) $row->status_bayar,
                'kode_rak' => $row->kode_rak ?? null,
                'berat_kg' => isset($row->berat_kg) ? (float) $row->berat_kg : null,
                'tanggal_masuk' => $row->tanggal_masuk,
            ])
            ->values()
            ->all();

        return [
            'total_active' => $totalActive,
            'unclaimed' => $totalActive,
            'claimed' => $claimed,
            'ready_pickup' => $readyPickup,
            'items' => $items,
        ];
    }

    /**
     * Hitung utilisasi tiap rak dari tabel `rak` dan `penempatan_rak` aktif.
     *
     * @return array{high_load_racks: int, capacity: array<string, int|float>, racks: array<int, array<string, mixed>>}
     */
    private function resolveRackSummary(): array
    {
        if (! Schema::hasTable('rak')) {
            return [
                'high_load_racks' => 0,
                'capacity' => [
                    'current_load_kg' => 0.0,
                    'max_capacity_kg' => 0.0,
                    'percentage' => 0,
                    'rack_count' => 0,
                ],
                'racks' => [],
            ];
        }

        $activeLoads = [];
        if (Schema::hasTable('penempatan_rak')) {
            $loadQuery = DB::table('penempatan_rak as pr')
                ->selectRaw('pr.id_rak, SUM(pr.berat_kg) as total_load')
                ->whereNull('pr.keluar_rak_pada');

            if (Schema::hasTable('cucian')) {
                $loadQuery->leftJoin('cucian as c', 'c.id_cucian', '=', 'pr.id_cucian')
                    ->whereNull('c.dihapus_pada');
            }

            foreach ($loadQuery->groupBy('pr.id_rak')->get() as $row) {
                $activeLoads[$row->id_rak] = (float) ($row->total_load ?? 0);
            }
        }

        $racks = DB::table('rak')
            ->when(Schema::hasColumn('rak', 'aktif'), fn ($q) => $q->where('aktif', true))
            ->orderBy('kode_rak')
            ->get()
            ->map(function (object $rack) use ($activeLoads): array {
                $load = (float) ($activeLoads[$rack->id_rak] ?? 0);
                $max = (float) ($rack->kapasitas_kg ?? 0);
                $pct = $max > 0 ? (int) min(100, max(0, round(($load / $max) * 100))) : 0;

                return [
                    'id_rak' => (int) $rack->id_rak,
                    'kode_rak' => (string) $rack->kode_rak,
                    'nama_rak' => (string) ($rack->nama_rak ?? $rack->kode_rak),
                    'aktif' => (bool) $rack->aktif,
                    'current_load_kg' => round($load, 2),
                    'max_capacity_kg' => round($max, 2),
                    'percentage' => $pct,
                    'status' => $pct >= 100 ? 'penuh' : ($pct > 80 ? 'hampir_penuh' : ($pct === 0 ? 'kosong' : 'tersedia')),
                ];
            })
            ->values();

        $totalLoad = (float) $racks->sum('current_load_kg');
        $totalMax = (float) $racks->sum('max_capacity_kg');

        return [
            'high_load_racks' => $racks->filter(fn (array $r): bool => $r['percentage'] > 80 || $r['status'] === 'penuh')->count(),
            'capacity' => [
                'current_load_kg' => round($totalLoad, 2),
                'max_capacity_kg' => round($totalMax, 2),
                'percentage' => $totalMax > 0 ? (int) min(100, round(($totalLoad / $totalMax) * 100)) : 0,
                'rack_count' => $racks->count(),
            ],
            'racks' => $racks->all(),
        ];
    }

    /**
     * Hitung jumlah pengajuan penghapusan nota yang masih menunggu verifikasi.
     */
    private function resolvePendingDeletes(): int
    {
        if (! Schema::hasTable('permintaan_hapus')) {
            return 0;
        }

        return (int) DB::table('permintaan_hapus')
            ->whereIn('status_verifikasi', ['menunggu', 'Menunggu Verifikasi', 'menunggu_verifikasi', 'pending'])
            ->count();
    }
}
