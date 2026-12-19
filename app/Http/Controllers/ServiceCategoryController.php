<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceCategoryController extends Controller
{
    /**
     * Tampilkan daftar layanan & tarif dengan filter kategori, status aktif, dan pencarian.
     */
    public function index(Request $request): View
    {
        $kategori = (string) $request->query('kategori', 'all');
        $statusFilter = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $layanans = Layanan::query()
            ->when(in_array($kategori, ['kiloan', 'express', 'satuan'], true), fn ($q) => $q->where('kategori', $kategori))
            ->when($statusFilter === 'active', fn ($q) => $q->where('aktif', true))
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('aktif', false))
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%'.$search.'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('nama_layanan', 'like', $like)
                        ->orWhere('kategori', 'like', $like)
                        ->orWhere('satuan', 'like', $like);
                });
            })
            ->orderBy('kategori')
            ->orderBy('nama_layanan')
            ->get();

        $summary = [
            'total' => Layanan::count(),
            'active' => Layanan::where('aktif', true)->count(),
            'inactive' => Layanan::where('aktif', false)->count(),
        ];

        return view('service-categories.index', [
            'layanans' => $layanans,
            'kategori' => $kategori,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'summary' => $summary,
        ]);
    }

    /**
     * Tampilkan formulir penambahan layanan baru.
     */
    public function create(): View
    {
        return view('service-categories.create', [
            'categories' => $this->categoryOptions(),
            'units' => $this->unitOptions(),
        ]);
    }

    /**
     * Simpan layanan & tarif baru ke basis data.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_layanan' => ['required', 'string', 'max:100', 'unique:layanan,nama_layanan'],
            'kategori' => ['required', Rule::in(['kiloan', 'express', 'satuan'])],
            'satuan' => ['required', Rule::in(['kg', 'pcs', 'm', 'trip'])],
            'tarif_aktif' => ['required', 'numeric', 'min:500'],
            'minimal_jumlah' => ['required', 'numeric', 'min:0.1'],
            'durasi_jam' => ['required', 'integer', 'min:1', 'max:720'],
        ], [
            'nama_layanan.required' => 'Service name is required.',
            'nama_layanan.unique' => 'This service name already exists in the catalog.',
            'tarif_aktif.min' => 'Tariff must be at least Rp 500.',
            'minimal_jumlah.min' => 'Minimum quantity must be at least 0.1.',
        ]);

        $service = Layanan::create([
            'nama_layanan' => trim($validated['nama_layanan']),
            'kategori' => $validated['kategori'],
            'satuan' => $validated['satuan'],
            'tarif_aktif' => $validated['tarif_aktif'],
            'minimal_jumlah' => $validated['minimal_jumlah'],
            'durasi_jam' => $validated['durasi_jam'],
            'aktif' => true,
        ]);

        return redirect()
            ->route('services.index')
            ->with('success', "Service {$service->nama_layanan} was added to the catalog.");
    }

    /**
     * Tampilkan formulir perubahan layanan & tarif.
     */
    public function edit(Layanan $service): View
    {
        return view('service-categories.edit', [
            'service' => $service,
            'categories' => $this->categoryOptions(),
            'units' => $this->unitOptions(),
        ]);
    }

    /**
     * Perbarui detail & tarif aktif layanan (nota lama tetap memakai tarif snapshot).
     */
    public function update(Request $request, Layanan $service): RedirectResponse
    {
        $validated = $request->validate([
            'nama_layanan' => ['required', 'string', 'max:100', Rule::unique('layanan', 'nama_layanan')->ignore($service->id_layanan, 'id_layanan')],
            'kategori' => ['required', Rule::in(['kiloan', 'express', 'satuan'])],
            'satuan' => ['required', Rule::in(['kg', 'pcs', 'm', 'trip'])],
            'tarif_aktif' => ['required', 'numeric', 'min:500'],
            'minimal_jumlah' => ['required', 'numeric', 'min:0.1'],
            'durasi_jam' => ['required', 'integer', 'min:1', 'max:720'],
        ], [
            'nama_layanan.required' => 'Service name is required.',
            'nama_layanan.unique' => 'Another service already uses this name.',
            'tarif_aktif.min' => 'Tariff must be at least Rp 500.',
        ]);

        $service->update([
            'nama_layanan' => trim($validated['nama_layanan']),
            'kategori' => $validated['kategori'],
            'satuan' => $validated['satuan'],
            'tarif_aktif' => $validated['tarif_aktif'],
            'minimal_jumlah' => $validated['minimal_jumlah'],
            'durasi_jam' => $validated['durasi_jam'],
        ]);

        return redirect()
            ->route('services.index')
            ->with('success', "Service {$service->nama_layanan} was updated successfully.");
    }

    /**
     * Aktifkan atau nonaktifkan paket layanan dari katalog transaksi baru.
     */
    public function toggleStatus(Layanan $service): RedirectResponse
    {
        $service->update(['aktif' => ! $service->aktif]);
        $action = $service->aktif ? 'activated' : 'deactivated';

        return back()->with('success', "Service {$service->nama_layanan} was {$action} successfully.");
    }

    /**
     * @return array<string, string>
     */
    private function categoryOptions(): array
    {
        return [
            'kiloan' => 'Per-Kg (Kiloan)',
            'express' => 'Express Service',
            'satuan' => 'Per-Item (Satuan)',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function unitOptions(): array
    {
        return [
            'kg' => 'Kilogram (kg)',
            'pcs' => 'Pieces (pcs)',
            'm' => 'Meter (m)',
            'trip' => 'Trip (trip)',
        ];
    }
}
