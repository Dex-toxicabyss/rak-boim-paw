<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PenempatanRak;
use App\Models\Rak;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class RackController extends Controller
{
    /**
     * Tampilkan daftar rak beserta beban aktif, filter kapasitas/status, dan ringkasan gudang.
     */
    public function index(Request $request): JsonResponse
    {
        $filter = is_string($request->query('filter')) ? $request->query('filter') : 'all';
        $statusFilter = is_string($request->query('status')) ? $request->query('status') : 'all';
        $search = trim(is_string($request->query('q')) ? $request->query('q') : '');

        $activeLoads = $this->resolveActiveLoadsByRack();
        $activePlacements = $this->resolveActivePlacementsByRack();

        $allRacks = Rak::orderBy('kode_rak')->get()->map(function (Rak $rak) use ($activeLoads, $activePlacements): array {
            return $this->formatRack($rak, $activeLoads[(int) $rak->id_rak] ?? 0.0, $activePlacements->get((int) $rak->id_rak, collect()));
        });

        $summary = [
            'total' => $allRacks->count(),
            'active' => $allRacks->where('aktif', true)->count(),
            'inactive' => $allRacks->where('aktif', false)->count(),
            'high_load' => $allRacks->filter(fn (array $r): bool => $r['aktif'] && $r['persen'] > 80)->count(),
            'total_load_kg' => round((float) $allRacks->where('aktif', true)->sum('beban_aktif_kg'), 2),
            'total_capacity_kg' => round((float) $allRacks->where('aktif', true)->sum('kapasitas_kg'), 2),
        ];

        $filtered = $this->applyFilters($allRacks, $filter, $statusFilter, $search);

        return response()->json([
            'summary' => $summary,
            'data' => $filtered->all(),
        ]);
    }

    /**
     * Tampilkan detail satu slot rak beserta beban aktif saat ini.
     */
    public function show(Rak $rack): JsonResponse
    {
        $activeLoad = $this->resolveActiveLoadForRack((int) $rack->id_rak);
        $activeItems = $this->resolveActivePlacementsByRack()->get((int) $rack->id_rak, collect());

        return response()->json([
            'data' => $this->formatRack($rack, $activeLoad, $activeItems),
        ]);
    }

    /**
     * Tambah slot rak baru ke basis data.
     */
    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'kode_rak' => is_string($request->input('kode_rak')) ? strtoupper(trim($request->input('kode_rak'))) : $request->input('kode_rak'),
        ]);

        $validated = $request->validate([
            'kode_rak' => ['required', 'string', 'max:30', 'unique:rak,kode_rak'],
            'nama_rak' => ['required', 'string', 'max:100'],
            'kapasitas_kg' => ['required', 'numeric', 'min:1', 'max:500'],
        ], [
            'kode_rak.required' => 'Rack code is required.',
            'kode_rak.unique' => 'This rack code is already registered.',
            'nama_rak.required' => 'Rack label is required.',
            'kapasitas_kg.required' => 'Maximum capacity is required.',
            'kapasitas_kg.min' => 'Maximum capacity must be at least 1 Kg.',
        ]);

        $rak = Rak::create([
            'kode_rak' => $validated['kode_rak'],
            'nama_rak' => trim($validated['nama_rak']),
            'kapasitas_kg' => $validated['kapasitas_kg'],
            'aktif' => true,
        ]);

        return response()->json([
            'message' => "Rack {$rak->kode_rak} ({$rak->nama_rak}) was added successfully.",
            'data' => $this->formatRack($rak, 0.0),
        ], 201);
    }

    /**
     * Perbarui data rak dengan guard kapasitas minimal sebesar beban aktif.
     */
    public function update(Request $request, Rak $rack): JsonResponse
    {
        return DB::transaction(function () use ($request, $rack): JsonResponse {
            $locked = Rak::query()->whereKey($rack->getKey())->lockForUpdate()->firstOrFail();

            $request->merge([
                'kode_rak' => is_string($request->input('kode_rak')) ? strtoupper(trim($request->input('kode_rak'))) : $request->input('kode_rak'),
            ]);

            $validated = $request->validate([
                'kode_rak' => ['required', 'string', 'max:30', Rule::unique('rak', 'kode_rak')->ignore($locked->id_rak, 'id_rak')],
                'nama_rak' => ['required', 'string', 'max:100'],
                'kapasitas_kg' => ['required', 'numeric', 'min:1', 'max:500'],
            ], [
                'kode_rak.required' => 'Rack code is required.',
                'kode_rak.unique' => 'This rack code is already used by another rack.',
                'nama_rak.required' => 'Rack label is required.',
                'kapasitas_kg.required' => 'Maximum capacity is required.',
                'kapasitas_kg.min' => 'Maximum capacity must be at least 1 Kg.',
            ]);

            $activeLoad = $this->resolveActiveLoadForRack((int) $locked->id_rak);
            if ((float) $validated['kapasitas_kg'] < $activeLoad) {
                $formatted = number_format($activeLoad, 2);
                $message = "Cannot reduce capacity below current active load ({$formatted} Kg).";

                return response()->json([
                    'message' => $message,
                    'errors' => ['kapasitas_kg' => [$message]],
                ], 422);
            }

            $locked->update([
                'kode_rak' => $validated['kode_rak'],
                'nama_rak' => trim($validated['nama_rak']),
                'kapasitas_kg' => $validated['kapasitas_kg'],
            ]);

            return response()->json([
                'message' => "Rack {$locked->kode_rak} was updated successfully.",
                'data' => $this->formatRack($locked->fresh(), $activeLoad),
            ]);
        }, 3);
    }

    /**
     * Aktifkan atau nonaktifkan rak; tolak penonaktifan bila masih menyimpan cucian aktif.
     */
    public function toggleStatus(Rak $rack): JsonResponse
    {
        return DB::transaction(function () use ($rack): JsonResponse {
            $locked = Rak::query()->whereKey($rack->getKey())->lockForUpdate()->firstOrFail();
            $activeLoad = $this->resolveActiveLoadForRack((int) $locked->id_rak);

            if ($locked->aktif && $activeLoad > 0) {
                $message = 'Cannot deactivate rack with active laundry inside. Please move items to another rack first.';

                return response()->json([
                    'message' => $message,
                    'errors' => ['rak' => [$message]],
                ], 422);
            }

            $locked->update(['aktif' => ! $locked->aktif]);
            $action = $locked->aktif ? 'activated' : 'deactivated';

            return response()->json([
                'message' => "Rack {$locked->kode_rak} was {$action} successfully.",
                'data' => $this->formatRack($locked, $activeLoad),
            ]);
        }, 3);
    }

    /**
     * @param  Collection<int, PenempatanRak>|null  $activeItems
     * @return array<string, mixed>
     */
    private function formatRack(Rak $rak, float $activeLoad, ?Collection $activeItems = null): array
    {
        $capacity = (float) $rak->kapasitas_kg;
        $pct = $capacity > 0 ? (int) min(100, max(0, round(($activeLoad / $capacity) * 100))) : 0;
        $items = ($activeItems ?? collect())->map(fn (PenempatanRak $p): array => [
            'id_penempatan' => (int) $p->id_penempatan,
            'id_cucian' => (int) $p->id_cucian,
            'no_nota' => $p->cucian?->no_nota,
            'kode_lacak' => $p->cucian?->kode_lacak,
            'nama_pelanggan' => $p->cucian?->nama_pelanggan,
            'status_cucian' => $p->cucian?->status_cucian,
            'status_bayar' => $p->cucian?->status_bayar,
            'berat_kg' => (float) $p->berat_kg,
            'masuk_rak_pada' => $p->masuk_rak_pada?->toISOString(),
        ])->values()->all();

        return [
            'id_rak' => (int) $rak->id_rak,
            'kode_rak' => (string) $rak->kode_rak,
            'nama_rak' => (string) $rak->nama_rak,
            'kapasitas_kg' => round($capacity, 2),
            'beban_aktif_kg' => round($activeLoad, 2),
            'sisa_kapasitas_kg' => max(0.0, round($capacity - $activeLoad, 2)),
            'persen' => $pct,
            'aktif' => (bool) $rak->aktif,
            'active_items' => $items,
        ];
    }

    /**
     * @return Collection<int, Collection<int, PenempatanRak>>
     */
    private function resolveActivePlacementsByRack(): Collection
    {
        if (! Schema::hasTable('penempatan_rak') || ! Schema::hasTable('cucian')) {
            return collect();
        }

        return PenempatanRak::with('cucian')
            ->whereNull('keluar_rak_pada')
            ->whereHas('cucian', fn ($q) => $q->whereNull('dihapus_pada'))
            ->orderByDesc('masuk_rak_pada')
            ->get()
            ->groupBy('id_rak');
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $racks
     * @return Collection<int, array<string, mixed>>
     */
    private function applyFilters(Collection $racks, string $filter, string $statusFilter, string $search): Collection
    {
        return $racks
            ->when($search !== '', function (Collection $col) use ($search): Collection {
                $needle = mb_strtolower($search);

                return $col->filter(
                    fn (array $r): bool => str_contains(mb_strtolower($r['kode_rak']), $needle)
                        || str_contains(mb_strtolower($r['nama_rak']), $needle)
                );
            })
            ->when($statusFilter === 'active', fn (Collection $col): Collection => $col->where('aktif', true))
            ->when($statusFilter === 'inactive', fn (Collection $col): Collection => $col->where('aktif', false))
            ->filter(function (array $r) use ($filter): bool {
                $pct = (int) $r['persen'];

                return match ($filter) {
                    'available' => $r['aktif'] && $pct <= 80,
                    'high' => $r['aktif'] && $pct > 80 && $pct < 100,
                    'full' => $r['aktif'] && $pct >= 100,
                    'high_or_full' => $r['aktif'] && $pct > 80,
                    'active' => $r['aktif'],
                    'inactive' => ! $r['aktif'],
                    default => true,
                };
            })
            ->values();
    }

    /**
     * @return array<int, float>
     */
    private function resolveActiveLoadsByRack(): array
    {
        if (! Schema::hasTable('penempatan_rak')) {
            return [];
        }

        $query = DB::table('penempatan_rak as pr')
            ->selectRaw('pr.id_rak, SUM(pr.berat_kg) as total_load');

        if (Schema::hasColumn('penempatan_rak', 'keluar_rak_pada')) {
            $query->whereNull('pr.keluar_rak_pada');
        }

        if (Schema::hasTable('cucian') && Schema::hasColumn('cucian', 'dihapus_pada')) {
            $query->leftJoin('cucian as c', 'c.id_cucian', '=', 'pr.id_cucian')
                ->whereNull('c.dihapus_pada');
        }

        $loads = [];
        foreach ($query->groupBy('pr.id_rak')->get() as $row) {
            $loads[(int) $row->id_rak] = (float) ($row->total_load ?? 0);
        }

        return $loads;
    }

    private function resolveActiveLoadForRack(int $rackId): float
    {
        $loads = $this->resolveActiveLoadsByRack();

        return $loads[$rackId] ?? 0.0;
    }
}
