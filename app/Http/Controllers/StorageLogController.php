<?php

namespace App\Http\Controllers;

use App\Models\Cucian;
use App\Models\PenempatanRak;
use App\Models\Rak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StorageLogController extends Controller
{
    public function index(Request $request)
    {
        $query = PenempatanRak::with(['cucian', 'rak', 'pencatat'])
            ->latest('masuk_rak_pada');

        if ($request->filled('rack_id')) {
            $query->where('id_rak', $request->rack_id);
        }

        if ($request->filled('status') && $request->status === 'active') {
            $query->whereNull('keluar_rak_pada');
        } elseif ($request->filled('status') && $request->status === 'released') {
            $query->whereNotNull('keluar_rak_pada');
        }

        $logs = $query->paginate(15)->withQueryString();
        $racks = Rak::where('aktif', true)->orderBy('kode_rak')->get();
        $cucians = Cucian::whereNull('dihapus_pada')->latest()->get();

        return view('storage-logs.index', compact('logs', 'racks', 'cucians'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_cucian' => ['required', 'exists:cucian,id_cucian'],
            'id_rak' => ['required', 'exists:rak,id_rak'],
            'berat_kg' => ['required', 'numeric', 'gt:0'],
        ]);

        $rak = Rak::findOrFail($validated['id_rak']);
        $bebanAktif = PenempatanRak::where('id_rak', $rak->id_rak)
            ->whereNull('keluar_rak_pada')
            ->sum('berat_kg');

        if (($bebanAktif + $validated['berat_kg']) > $rak->kapasitas_kg) {
            $sisa = max(0, $rak->kapasitas_kg - $bebanAktif);

            return back()
                ->withInput()
                ->withErrors(['berat_kg' => "Rack capacity exceeded. Remaining capacity for {$rak->kode_rak}: {$sisa} kg."]);
        }

        DB::transaction(function () use ($validated, $request) {
            PenempatanRak::create([
                'id_cucian' => $validated['id_cucian'],
                'id_rak' => $validated['id_rak'],
                'dicatat_oleh' => $request->user()->id,
                'berat_kg' => $validated['berat_kg'],
                'masuk_rak_pada' => now(),
            ]);

            Cucian::where('id_cucian', $validated['id_cucian'])
                ->update(['status_cucian' => 'siap_diambil']);
        });

        return redirect()->route('storages.index')
            ->with('success', 'Laundry successfully placed into the rack.');
    }

    public function move(Request $request, PenempatanRak $penempatan)
    {
        if ($penempatan->keluar_rak_pada !== null) {
            return back()->withErrors(['id_rak_tujuan' => 'This laundry item has already been released from the rack.']);
        }

        $validated = $request->validate([
            'id_rak_tujuan' => ['required', 'exists:rak,id_rak', 'different:id_rak_asal'],
        ]);

        if ((int) $validated['id_rak_tujuan'] === (int) $penempatan->id_rak) {
            return back()->withErrors(['id_rak_tujuan' => 'Please select a different destination rack.']);
        }

        $rakTujuan = Rak::findOrFail($validated['id_rak_tujuan']);
        $bebanAktif = PenempatanRak::where('id_rak', $rakTujuan->id_rak)
            ->whereNull('keluar_rak_pada')
            ->sum('berat_kg');

        if (($bebanAktif + $penempatan->berat_kg) > $rakTujuan->kapasitas_kg) {
            $sisa = max(0, $rakTujuan->kapasitas_kg - $bebanAktif);

            return back()
                ->withInput()
                ->withErrors(['id_rak_tujuan' => "Destination rack capacity exceeded. Remaining capacity for {$rakTujuan->kode_rak}: {$sisa} kg."]);
        }

        DB::transaction(function () use ($penempatan, $rakTujuan, $request) {
            $penempatan->update([
                'keluar_rak_pada' => now(),
            ]);

            PenempatanRak::create([
                'id_cucian' => $penempatan->id_cucian,
                'id_rak' => $rakTujuan->id_rak,
                'dicatat_oleh' => $request->user()->id,
                'berat_kg' => $penempatan->berat_kg,
                'masuk_rak_pada' => now(),
            ]);
        });

        return redirect()->route('storages.index')
            ->with('success', "Laundry successfully moved to {$rakTujuan->kode_rak}.");
    }
}
