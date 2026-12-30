<?php

namespace App\Http\Controllers;

use App\Models\Cucian;
use App\Models\PenempatanRak;
use App\Models\Rak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StorageLogController extends Controller
{
    public function index(Request $request)
    {
        $query = PenempatanRak::with(['cucian', 'rak', 'pencatat'])
            ->latest('masuk_rak_pada');

        $rackFilter = $request->filled('rack_id')
            ? $request->input('rack_id')
            : $request->input('rack');

        if (is_scalar($rackFilter) && $rackFilter !== '' && ctype_digit((string) $rackFilter)) {
            $query->where('id_rak', (int) $rackFilter);
        }

        $status = $request->input('status');
        if ($status === 'active') {
            $query->whereNull('keluar_rak_pada');
        } elseif ($status === 'released') {
            $query->whereNotNull('keluar_rak_pada');
        }

        $logs = $query->paginate(15)->withQueryString();
        $activeLoads = PenempatanRak::query()
            ->selectRaw('id_rak, SUM(berat_kg) as total_load')
            ->whereNull('keluar_rak_pada')
            ->whereHas('cucian', fn ($q) => $q->whereNull('dihapus_pada'))
            ->groupBy('id_rak')
            ->pluck('total_load', 'id_rak');

        $racks = Rak::orderBy('kode_rak')->get()->map(function (Rak $rack) use ($activeLoads): Rak {
            $load = (float) ($activeLoads[$rack->id_rak] ?? 0);
            $rack->setAttribute('beban_aktif', round($load, 2));
            $rack->setAttribute('sisa_kapasitas_kg', max(0.0, round((float) $rack->kapasitas_kg - $load, 2)));

            return $rack;
        });
        $activeRacks = $racks->where('aktif', true)->values();
        $cucians = Cucian::query()
            ->whereNull('dihapus_pada')
            ->where('status_cucian', '!=', Cucian::STATUS_SUDAH_DIAMBIL)
            ->whereDoesntHave('penempatanAktif')
            ->latest()
            ->get();
        $summary = [
            'total' => PenempatanRak::count(),
            'active' => PenempatanRak::whereNull('keluar_rak_pada')->count(),
            'released' => PenempatanRak::whereNotNull('keluar_rak_pada')->count(),
            'active_racks' => $activeRacks->count(),
        ];

        return view('storage-logs.index', compact('logs', 'racks', 'activeRacks', 'cucians', 'summary'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_cucian' => ['required', 'integer', 'exists:cucian,id_cucian'],
            'id_rak' => ['required', 'integer', 'exists:rak,id_rak'],
            'berat_kg' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
        ]);

        $beratKg = round((float) $validated['berat_kg'], 2);

        if ($beratKg <= 0) {
            throw ValidationException::withMessages([
                'berat_kg' => 'Weight must be greater than 0 kg.',
            ]);
        }

        DB::transaction(function () use ($validated, $beratKg, $request): void {
            $cucian = Cucian::query()
                ->whereKey($validated['id_cucian'])
                ->lockForUpdate()
                ->first();

            if (! $cucian) {
                throw ValidationException::withMessages([
                    'id_cucian' => 'The selected laundry receipt no longer exists.',
                ]);
            }

            if ($cucian->dihapus_pada !== null) {
                throw ValidationException::withMessages([
                    'id_cucian' => 'Deleted receipts cannot be placed into a rack.',
                ]);
            }

            if ($cucian->status_cucian === Cucian::STATUS_SUDAH_DIAMBIL) {
                throw ValidationException::withMessages([
                    'id_cucian' => 'Picked-up receipts cannot be placed into a rack.',
                ]);
            }

            $sudahDitempatkan = PenempatanRak::query()
                ->where('id_cucian', $cucian->id_cucian)
                ->whereNull('keluar_rak_pada')
                ->lockForUpdate()
                ->exists();

            if ($sudahDitempatkan) {
                throw ValidationException::withMessages([
                    'id_cucian' => 'This receipt is already stored in an active rack. Use Move to transfer it instead.',
                ]);
            }

            $rak = Rak::query()
                ->whereKey($validated['id_rak'])
                ->lockForUpdate()
                ->first();

            if (! $rak) {
                throw ValidationException::withMessages([
                    'id_rak' => 'The selected rack no longer exists.',
                ]);
            }

            if (! $rak->aktif) {
                throw ValidationException::withMessages([
                    'id_rak' => "Rack {$rak->kode_rak} is inactive and cannot accept new placements.",
                ]);
            }

            $bebanAktif = (float) PenempatanRak::query()
                ->where('id_rak', $rak->id_rak)
                ->whereNull('keluar_rak_pada')
                ->whereHas('cucian', fn ($q) => $q->whereNull('dihapus_pada'))
                ->sum('berat_kg');

            if (round($bebanAktif + $beratKg, 2) > round((float) $rak->kapasitas_kg, 2)) {
                $sisa = number_format(max(0, (float) $rak->kapasitas_kg - $bebanAktif), 2);

                throw ValidationException::withMessages([
                    'berat_kg' => "Rack capacity exceeded. Remaining capacity for {$rak->kode_rak}: {$sisa} kg.",
                ]);
            }

            PenempatanRak::create([
                'id_cucian' => $cucian->id_cucian,
                'id_rak' => $rak->id_rak,
                'dicatat_oleh' => $request->user()->id,
                'berat_kg' => $beratKg,
                'masuk_rak_pada' => now(),
            ]);

            $cucian->update(['status_cucian' => Cucian::STATUS_SIAP_DIAMBIL]);
        });

        return $this->redirectAfterMutation($request, (int) $validated['id_cucian'], 'Laundry successfully placed into the rack.');
    }

    public function move(Request $request, PenempatanRak $penempatan)
    {
        $validated = $request->validate([
            'id_rak_tujuan' => ['required', 'integer', 'exists:rak,id_rak'],
        ]);

        $rakTujuan = DB::transaction(function () use ($validated, $penempatan, $request): Rak {
            $cucian = Cucian::query()
                ->whereKey($penempatan->id_cucian)
                ->lockForUpdate()
                ->first();

            $current = PenempatanRak::query()
                ->whereKey($penempatan->id_penempatan)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $cucian || $cucian->dihapus_pada !== null) {
                throw ValidationException::withMessages([
                    'id_rak_tujuan' => 'This receipt is no longer active in storage.',
                ]);
            }

            if ($cucian->status_cucian === Cucian::STATUS_SUDAH_DIAMBIL) {
                throw ValidationException::withMessages([
                    'id_rak_tujuan' => 'Picked-up receipts can no longer be moved between racks.',
                ]);
            }

            if ($current->keluar_rak_pada !== null) {
                throw ValidationException::withMessages([
                    'id_rak_tujuan' => 'This laundry item has already been released from the rack.',
                ]);
            }

            if ((int) $validated['id_rak_tujuan'] === (int) $current->id_rak) {
                throw ValidationException::withMessages([
                    'id_rak_tujuan' => 'Please select a different destination rack.',
                ]);
            }

            $rakTujuan = Rak::query()
                ->whereKey($validated['id_rak_tujuan'])
                ->lockForUpdate()
                ->first();

            if (! $rakTujuan) {
                throw ValidationException::withMessages([
                    'id_rak_tujuan' => 'The selected destination rack no longer exists.',
                ]);
            }

            if (! $rakTujuan->aktif) {
                throw ValidationException::withMessages([
                    'id_rak_tujuan' => "Destination rack {$rakTujuan->kode_rak} is inactive and cannot accept laundry.",
                ]);
            }

            $bebanAktif = (float) PenempatanRak::query()
                ->where('id_rak', $rakTujuan->id_rak)
                ->whereNull('keluar_rak_pada')
                ->whereHas('cucian', fn ($q) => $q->whereNull('dihapus_pada'))
                ->sum('berat_kg');

            if (round($bebanAktif + (float) $current->berat_kg, 2) > round((float) $rakTujuan->kapasitas_kg, 2)) {
                $sisa = number_format(max(0, (float) $rakTujuan->kapasitas_kg - $bebanAktif), 2);

                throw ValidationException::withMessages([
                    'id_rak_tujuan' => "Destination rack capacity exceeded. Remaining capacity for {$rakTujuan->kode_rak}: {$sisa} kg.",
                ]);
            }

            $current->update([
                'keluar_rak_pada' => now(),
            ]);

            PenempatanRak::create([
                'id_cucian' => $current->id_cucian,
                'id_rak' => $rakTujuan->id_rak,
                'dicatat_oleh' => $request->user()->id,
                'berat_kg' => $current->berat_kg,
                'masuk_rak_pada' => now(),
            ]);

            return $rakTujuan;
        });

        return $this->redirectAfterMutation($request, (int) $penempatan->id_cucian, "Laundry successfully moved to {$rakTujuan->kode_rak}.");
    }

    private function redirectAfterMutation(Request $request, int $cucianId, string $message)
    {
        return match ($request->input('redirect_to')) {
            'racks' => redirect()->route('racks.index')->with('success', $message),
            'receipt' => redirect()->route('laundries.show', $cucianId)->with('success', $message),
            default => redirect()->route('storages.index')->with('success', $message),
        };
    }
}
