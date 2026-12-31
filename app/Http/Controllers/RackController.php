<?php

namespace App\Http\Controllers;

use App\Models\Cucian;
use App\Models\PenempatanRak;
use App\Models\Rak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RackController extends Controller
{
    /**
     * Tampilkan halaman Rack Inventory dengan filter kapasitas & status + pencarian.
     */
    public function index(Request $request): View
    {
        $filter = (is_string($request->query('filter')) ? $request->query('filter') : 'all');
        $statusFilter = (is_string($request->query('status')) ? $request->query('status') : 'all');
        $search = trim((is_string($request->query('q')) ? $request->query('q') : ''));

        $activeLoads = $this->resolveActiveLoadsByRack();
        $activePlacementsByRack = $this->resolveActivePlacementsByRack();

        $allRacks = Rak::orderBy('kode_rak')->get()->map(function (Rak $rak) use ($activeLoads, $activePlacementsByRack): Rak {
            $load = $activeLoads[$rak->id_rak] ?? 0.0;
            $capacity = (float) $rak->kapasitas_kg;
            $pct = $capacity > 0 ? (int) min(100, max(0, round(($load / $capacity) * 100))) : 0;

            $rak->setAttribute('beban_aktif', round($load, 2));
            $rak->setAttribute('sisa_kapasitas_kg', max(0.0, round($capacity - $load, 2)));
            $rak->setAttribute('persen', $pct);
            $rak->setAttribute('active_items', $activePlacementsByRack->get((int) $rak->id_rak, collect()));

            return $rak;
        });

        $summary = [
            'total' => $allRacks->count(),
            'active' => $allRacks->where('aktif', true)->count(),
            'inactive' => $allRacks->where('aktif', false)->count(),
            'high_load' => $allRacks->filter(fn (Rak $r): bool => $r->aktif && (int) $r->getAttribute('persen') > 80)->count(),
            'total_load_kg' => round((float) $allRacks->where('aktif', true)->sum(fn (Rak $r): float => (float) $r->getAttribute('beban_aktif')), 2),
            'total_capacity_kg' => round((float) $allRacks->where('aktif', true)->sum('kapasitas_kg'), 2),
        ];

        $raks = $this->applyFilters($allRacks, $filter, $statusFilter, $search);
        $activeRacks = $allRacks->where('aktif', true)->values();
        $unassignedReceipts = (Schema::hasTable('cucian') && Schema::hasTable('penempatan_rak'))
            ? Cucian::aktif()
                ->where('status_cucian', '!=', Cucian::STATUS_SUDAH_DIAMBIL)
                ->whereDoesntHave('penempatanAktif')
                ->orderByDesc('tanggal_masuk')
                ->get()
            : collect();

        return view('racks.index', [
            'raks' => $raks,
            'activeRacks' => $activeRacks,
            'unassignedReceipts' => $unassignedReceipts,
            'filter' => $filter,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'summary' => $summary,
        ]);
    }

    /**
     * Tampilkan formulir penambahan slot rak baru.
     */
    public function create(): View
    {
        return view('racks.create');
    }

    /**
     * Simpan slot rak baru ke basis data.
     */
    public function store(Request $request): RedirectResponse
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

        return redirect()
            ->route('racks.index')
            ->with('success', "Rack {$rak->kode_rak} ({$rak->nama_rak}) was added successfully.");
    }

    /**
     * Tampilkan formulir pembaruan data & kapasitas rak.
     */
    public function edit(Rak $rack): View
    {
        $activeLoad = $this->resolveActiveLoadForRack((int) $rack->id_rak);

        return view('racks.edit', [
            'rack' => $rack,
            'activeLoad' => $activeLoad,
        ]);
    }

    /**
     * Perbarui data rak dengan guard agar kapasitas baru tidak lebih kecil dari beban tersimpan.
     */
    public function update(Request $request, Rak $rack): RedirectResponse
    {
        return DB::transaction(function () use ($request, $rack): RedirectResponse {
            $rack = Rak::query()->whereKey($rack->getKey())->lockForUpdate()->firstOrFail();

            $request->merge([
                'kode_rak' => is_string($request->input('kode_rak')) ? strtoupper(trim($request->input('kode_rak'))) : $request->input('kode_rak'),
            ]);

            $validated = $request->validate([
                'kode_rak' => ['required', 'string', 'max:30', Rule::unique('rak', 'kode_rak')->ignore($rack->id_rak, 'id_rak')],
                'nama_rak' => ['required', 'string', 'max:100'],
                'kapasitas_kg' => ['required', 'numeric', 'min:1', 'max:500'],
            ], [
                'kode_rak.required' => 'Rack code is required.',
                'kode_rak.unique' => 'This rack code is already used by another rack.',
                'nama_rak.required' => 'Rack label is required.',
                'kapasitas_kg.required' => 'Maximum capacity is required.',
                'kapasitas_kg.min' => 'Maximum capacity must be at least 1 Kg.',
            ]);

            $activeLoad = $this->resolveActiveLoadForRack((int) $rack->id_rak);
            if ((float) $validated['kapasitas_kg'] < $activeLoad) {
                $formatted = number_format($activeLoad, 2);

                return back()
                    ->withInput()
                    ->withErrors(['kapasitas_kg' => "Cannot reduce capacity below current active load ({$formatted} Kg)."]);
            }

            $rack->update([
                'kode_rak' => $validated['kode_rak'],
                'nama_rak' => trim($validated['nama_rak']),
                'kapasitas_kg' => $validated['kapasitas_kg'],
            ]);

            return redirect()
                ->route('racks.index')
                ->with('success', "Rack {$rack->kode_rak} was updated successfully.");
        }, 3);
    }

    /**
     * Aktifkan atau nonaktifkan rak; tolak penonaktifan bila masih menyimpan cucian aktif.
     */
    public function toggleStatus(Rak $rack): RedirectResponse
    {
        return DB::transaction(function () use ($rack): RedirectResponse {
            $rack = Rak::query()->whereKey($rack->getKey())->lockForUpdate()->firstOrFail();

            if ($rack->aktif && $this->resolveActiveLoadForRack((int) $rack->id_rak) > 0) {
                return back()->withErrors([
                    'rak' => 'Cannot deactivate rack with active laundry inside. Please move items to another rack first.',
                ]);
            }

            $rack->update(['aktif' => ! $rack->aktif]);
            $action = $rack->aktif ? 'activated' : 'deactivated';

            return back()->with('success', "Rack {$rack->kode_rak} was {$action} successfully.");
        }, 3);
    }

    /**
     * Terapkan filter kapasitas, status aktif/nonaktif, dan pencarian teks.
     *
     * @param  Collection<int, Rak>  $racks
     * @return Collection<int, Rak>
     */
    private function applyFilters(Collection $racks, string $filter, string $statusFilter, string $search): Collection
    {
        return $racks
            ->when($search !== '', function (Collection $col) use ($search): Collection {
                $needle = mb_strtolower($search);

                return $col->filter(
                    fn (Rak $r): bool => str_contains(mb_strtolower($r->kode_rak), $needle)
                        || str_contains(mb_strtolower($r->nama_rak), $needle)
                );
            })
            ->when($statusFilter === 'active', fn (Collection $col): Collection => $col->where('aktif', true))
            ->when($statusFilter === 'inactive', fn (Collection $col): Collection => $col->where('aktif', false))
            ->filter(function (Rak $r) use ($filter): bool {
                $pct = (int) $r->getAttribute('persen');

                return match ($filter) {
                    'available' => $r->aktif && $pct <= 80,
                    'high' => $r->aktif && $pct > 80 && $pct < 100,
                    'full' => $r->aktif && $pct >= 100,
                    'high_or_full' => $r->aktif && $pct > 80,
                    'active' => $r->aktif,
                    'inactive' => ! $r->aktif,
                    default => true,
                };
            })
            ->values();
    }

    /**
     * Hitung total beban aktif seluruh rak secara defensif (`penempatan_rak`).
     *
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

    /**
     * Ambil daftar penempatan aktif beserta data nota per rak untuk korelasi langsung Rak ↔ Cucian.
     *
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
     * Hitung beban aktif satu rak secara defensif.
     */
    private function resolveActiveLoadForRack(int $rackId): float
    {
        $loads = $this->resolveActiveLoadsByRack();

        return $loads[$rackId] ?? 0.0;
    }
}
