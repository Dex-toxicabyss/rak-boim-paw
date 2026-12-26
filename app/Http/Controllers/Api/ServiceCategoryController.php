<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Layanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceCategoryController extends Controller
{
    /**
     * Tampilkan daftar paket layanan & tarif dengan filter kategori, status, dan pencarian.
     */
    public function index(Request $request): JsonResponse
    {
        $kategori = is_string($request->query('kategori')) ? $request->query('kategori') : 'all';
        $statusFilter = is_string($request->query('status')) ? $request->query('status') : 'all';
        $search = trim(is_string($request->query('q')) ? $request->query('q') : '');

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
            ->get()
            ->map(fn (Layanan $l): array => $this->formatService($l))
            ->values()
            ->all();

        return response()->json([
            'summary' => [
                'total' => Layanan::count(),
                'active' => Layanan::where('aktif', true)->count(),
                'inactive' => Layanan::where('aktif', false)->count(),
            ],
            'data' => $layanans,
        ]);
    }

    /**
     * Tampilkan detail satu paket layanan.
     */
    public function show(Layanan $service): JsonResponse
    {
        return response()->json([
            'data' => $this->formatService($service),
        ]);
    }

    /**
     * Tambah paket layanan & tarif baru ke katalog.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_layanan' => ['required', 'string', 'max:100', 'unique:layanan,nama_layanan'],
            'kategori' => ['required', Rule::in(['kiloan', 'express', 'satuan'])],
            'satuan' => ['required', Rule::in(['kg', 'pcs', 'm', 'trip'])],
            'tarif_aktif' => ['required', 'numeric', 'decimal:0,2', 'min:500', 'max:9999999999.99'],
            'minimal_jumlah' => ['required', 'numeric', 'decimal:0,2', 'min:0.1', 'max:9999'],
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

        return response()->json([
            'message' => "Service {$service->nama_layanan} was added to the catalog.",
            'data' => $this->formatService($service),
        ], 201);
    }

    /**
     * Perbarui detail & tarif aktif layanan (nota lama tetap memakai snapshot tarif).
     */
    public function update(Request $request, Layanan $service): JsonResponse
    {
        $validated = $request->validate([
            'nama_layanan' => ['required', 'string', 'max:100', Rule::unique('layanan', 'nama_layanan')->ignore($service->id_layanan, 'id_layanan')],
            'kategori' => ['required', Rule::in(['kiloan', 'express', 'satuan'])],
            'satuan' => ['required', Rule::in(['kg', 'pcs', 'm', 'trip'])],
            'tarif_aktif' => ['required', 'numeric', 'decimal:0,2', 'min:500', 'max:9999999999.99'],
            'minimal_jumlah' => ['required', 'numeric', 'decimal:0,2', 'min:0.1', 'max:9999'],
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

        return response()->json([
            'message' => "Service {$service->nama_layanan} was updated successfully.",
            'data' => $this->formatService($service->fresh()),
        ]);
    }

    /**
     * Aktifkan atau nonaktifkan paket layanan dari katalog transaksi baru.
     */
    public function toggleStatus(Layanan $service): JsonResponse
    {
        $service->update(['aktif' => ! $service->aktif]);
        $action = $service->aktif ? 'activated' : 'deactivated';

        return response()->json([
            'message' => "Service {$service->nama_layanan} was {$action} successfully.",
            'data' => $this->formatService($service),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatService(Layanan $service): array
    {
        return [
            'id_layanan' => (int) $service->id_layanan,
            'nama_layanan' => (string) $service->nama_layanan,
            'kategori' => (string) $service->kategori,
            'satuan' => (string) $service->satuan,
            'tarif_aktif' => (float) $service->tarif_aktif,
            'minimal_jumlah' => (float) $service->minimal_jumlah,
            'durasi_jam' => (int) $service->durasi_jam,
            'aktif' => (bool) $service->aktif,
        ];
    }
}
