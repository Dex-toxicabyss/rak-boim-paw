<?php

namespace App\Http\Controllers;

use App\Models\Cucian;
use App\Models\DetailCucian;
use App\Models\PenempatanRak;
use App\Models\PermintaanHapus;
use App\Models\Rak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LaundryStorageController extends Controller
{
    /**
     * Daftar status cucian: nilai di database => label di tampilan (English UI).
     */
    private array $daftarStatus = [
        Cucian::STATUS_DIPROSES => 'Processing',
        Cucian::STATUS_SIAP_DIAMBIL => 'Ready for Pickup',
        Cucian::STATUS_SUDAH_DIAMBIL => 'Picked Up',
    ];

    /**
     * Menampilkan daftar nota cucian, lengkap dengan pencarian, filter status, dan posisi rak aktif.
     */
    public function index(Request $request): View
    {
        $rawSearch = $request->query('search', '');
        $rawStatus = $request->query('status', '');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        $status = is_string($rawStatus) ? $rawStatus : '';

        $query = Cucian::aktif()->with(['details', 'penempatanAktif.rak']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_nota', 'like', '%'.$search.'%')
                    ->orWhere('nama_pelanggan', 'like', '%'.$search.'%')
                    ->orWhere('kode_lacak', 'like', '%'.$search.'%');
            });
        }

        if ($status && array_key_exists($status, $this->daftarStatus)) {
            $query->where('status_cucian', $status);
        }

        $daftarCucian = $query->orderByDesc('tanggal_masuk')
            ->paginate(10)
            ->withQueryString();

        return view('laundry-storages.index', [
            'daftarCucian' => $daftarCucian,
            'search' => $search,
            'status' => $status,
            'daftarStatus' => $this->daftarStatus,
        ]);
    }

    /**
     * Menampilkan detail satu nota beserta rincian layanan, posisi rak aktif, dan form aju banding.
     */
    public function show(Cucian $cucian): View
    {
        $this->pastikanNotaAktif($cucian);

        $cucian->load([
            'details.layanan',
            'diterimaOleh',
            'permintaanHapus.pengaju',
            'permintaanHapus.pemutus',
            'penempatanAktif.rak',
            'penempatanAktif.pencatat',
        ]);

        $existingServiceIds = $cucian->details->pluck('id_layanan')->all();
        $daftarLayananEdit = DB::table('layanan')
            ->where(function ($query) use ($existingServiceIds): void {
                $query->where('aktif', true);
                if ($existingServiceIds !== []) {
                    $query->orWhereIn('id_layanan', $existingServiceIds);
                }
            })
            ->orderBy('kategori')
            ->orderBy('nama_layanan')
            ->get();

        $activeRacks = $this->loadActiveRacksWithRemainingCapacity();

        return view('laundry-storages.show', [
            'cucian' => $cucian,
            'daftarStatus' => $this->daftarStatus,
            'daftarLayananEdit' => $daftarLayananEdit,
            'activeRacks' => $activeRacks,
        ]);
    }

    /**
     * Menampilkan form nota baru berisi semua layanan yang aktif.
     */
    public function create(): View
    {
        $daftarLayanan = DB::table('layanan')
            ->where('aktif', true)
            ->orderBy('kategori')
            ->orderBy('nama_layanan')
            ->get();

        return view('laundry-storages.create', [
            'daftarLayanan' => $daftarLayanan,
        ]);
    }

    /**
     * Menyimpan nota baru beserta detail layanannya.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'array'],
            'jumlah.*' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999'],
        ], [
            'nama_pelanggan.required' => 'Customer name is required.',
            'jumlah.required' => 'Please fill in the quantity for at least one service.',
            'jumlah.*.numeric' => 'Quantity must be a number.',
        ]);

        $items = $this->siapkanItemLayanan($validated['jumlah']);

        $cucian = DB::transaction(function () use ($validated, $items, $request) {
            $cucian = Cucian::create([
                'no_nota' => $this->buatNomorNota(),
                'kode_lacak' => $this->buatKodeLacak(),
                'nama_pelanggan' => trim($validated['nama_pelanggan']),
                'diterima_oleh' => $request->user()->id,
                'tanggal_masuk' => now(),
                'status_cucian' => Cucian::STATUS_DIPROSES,
                'status_bayar' => Cucian::BAYAR_BELUM_LUNAS,
            ]);

            foreach ($items as $item) {
                $cucian->details()->create($item);
            }

            if ($request->boolean('bayar_sekarang')) {
                $totalNow = $cucian->load('details')->totalTagihan();
                $cucian->update([
                    'status_bayar' => Cucian::BAYAR_LUNAS,
                    'jumlah_bayar' => $totalNow,
                    'uang_diterima' => $totalNow,
                    'kembalian' => 0,
                    'selisih_bayar' => 0,
                    'dibayar_pada' => now(),
                ]);
            }

            return $cucian;
        });

        return redirect()
            ->route('laundries.show', $cucian)
            ->with('success', "Receipt {$cucian->no_nota} was created. Tracking code: {$cucian->kode_lacak}.");
    }

    /**
     * Menampilkan form ubah nama pelanggan (status cucian hanya diubah oleh Gudang melalui penempatan rak).
     */
    public function edit(Cucian $cucian): View|RedirectResponse
    {
        $this->pastikanNotaAktif($cucian);

        if ($cucian->status_cucian === Cucian::STATUS_SUDAH_DIAMBIL) {
            return redirect()
                ->route('laundries.show', $cucian)
                ->with('error', 'Picked-up receipts can no longer be edited.');
        }

        return view('laundry-storages.edit', [
            'cucian' => $cucian,
            'daftarStatus' => $this->daftarStatus,
        ]);
    }

    /**
     * Menyimpan perubahan nama pelanggan; perubahan status manual ditolak agar flow Gudang terjaga.
     */
    public function update(Request $request, Cucian $cucian): RedirectResponse
    {
        return DB::transaction(function () use ($request, $cucian): RedirectResponse {
            $cucian = Cucian::query()->whereKey($cucian->getKey())->lockForUpdate()->firstOrFail();

            $this->pastikanNotaAktif($cucian);

            if ($cucian->status_cucian === Cucian::STATUS_SUDAH_DIAMBIL) {
                return redirect()
                    ->route('laundries.show', $cucian)
                    ->with('error', 'Picked-up receipts can no longer be edited.');
            }

            $validated = $request->validate([
                'nama_pelanggan' => ['required', 'string', 'max:100'],
                'status_cucian' => ['nullable', 'string'],
            ], [
                'nama_pelanggan.required' => 'Customer name is required.',
            ]);

            if (array_key_exists('status_cucian', $validated) && $validated['status_cucian'] !== null && $validated['status_cucian'] !== $cucian->status_cucian) {
                throw ValidationException::withMessages([
                    'status_cucian' => 'Laundry status can only become Ready for Pickup when Warehouse places it into a rack.',
                ]);
            }

            $cucian->update([
                'nama_pelanggan' => trim($validated['nama_pelanggan']),
            ]);

            return redirect()
                ->route('laundries.show', $cucian)
                ->with('success', "Receipt {$cucian->no_nota} was updated.");
        }, 3);
    }

    /**
     * Mencatat pembayaran sebuah nota.
     */
    public function pay(Request $request, Cucian $cucian): RedirectResponse
    {
        return DB::transaction(function () use ($request, $cucian): RedirectResponse {
            $cucian = Cucian::query()->whereKey($cucian->getKey())->lockForUpdate()->firstOrFail();

            $this->pastikanNotaAktif($cucian);

            if ($cucian->status_bayar === Cucian::BAYAR_LUNAS) {
                return back()->with('error', 'This receipt is already paid.');
            }

            $total = $cucian->load('details')->totalTagihan();
            $this->validateTotal($total);

            $amountDue = $cucian->amountDue();

            $validated = $request->validate([
                'uang_diterima' => ['required', 'numeric', 'decimal:0,2', 'max:9999999999.99', 'gte:'.$amountDue],
            ], [
                'uang_diterima.required' => 'Please enter the amount received.',
                'uang_diterima.gte' => 'Amount received must be at least Rp '.number_format($amountDue, 2, ',', '.').'.',
            ]);

            $received = round((float) $validated['uang_diterima'], 2);
            $kembalian = round($received - $amountDue, 2);

            $cucian->update([
                'status_bayar' => Cucian::BAYAR_LUNAS,
                'jumlah_bayar' => $total,
                'uang_diterima' => $received,
                'kembalian' => $kembalian,
                'selisih_bayar' => 0,
                'refund_diselesaikan_pada' => null,
                'dibayar_pada' => now(),
            ]);

            return redirect()
                ->route('laundries.show', $cucian)
                ->with('success', 'Payment recorded. Change: Rp '.number_format($kembalian, 2, ',', '.').'.');
        }, 3);
    }

    /**
     * Konfirmasi pengembalian kelebihan bayar (refund) setelah revisi nota menurunkan total.
     */
    public function confirmRefund(Cucian $cucian): RedirectResponse
    {
        return DB::transaction(function () use ($cucian): RedirectResponse {
            $cucian = Cucian::query()->whereKey($cucian->getKey())->lockForUpdate()->firstOrFail();

            $this->pastikanNotaAktif($cucian);

            if (! $cucian->hasPendingRefund()) {
                return back()->with('error', 'No pending refund is due for this receipt.');
            }

            $refundAmount = $cucian->refundDue();
            $newTotal = $cucian->load('details')->totalTagihan();
            $now = now();

            $cucian->update([
                'jumlah_bayar' => $newTotal,
                'selisih_bayar' => 0,
                'refund_diselesaikan_pada' => $now,
            ]);

            $latestAppeal = $cucian->permintaanHapus()
                ->where('status_verifikasi', PermintaanHapus::STATUS_DISETUJUI)
                ->orderByDesc('diputuskan_pada')
                ->orderByDesc('id_permintaan')
                ->first();

            if ($latestAppeal && is_array($latestAppeal->penyesuaian_bayar) && ($latestAppeal->penyesuaian_bayar['type'] ?? null) === 'refund_due') {
                $adj = $latestAppeal->penyesuaian_bayar;
                $adj['refund_settled_at'] = $now->toISOString();
                $adj['refund_settled_by'] = auth()->user()?->name;
                $latestAppeal->update(['penyesuaian_bayar' => $adj]);
            }

            return redirect()
                ->route('laundries.show', $cucian)
                ->with('success', 'Refund of Rp '.number_format($refundAmount, 2, ',', '.').' confirmed. Receipt balance settled.');
        }, 3);
    }

    /**
     * Memverifikasi pengambilan cucian: wajib Ready for Pickup, Paid, tanpa refund tertunda, dan tanpa edit appeal pending.
     */
    public function pickup(Cucian $cucian): RedirectResponse
    {
        return DB::transaction(function () use ($cucian): RedirectResponse {
            $cucian = Cucian::query()->whereKey($cucian->getKey())->lockForUpdate()->firstOrFail();

            $this->pastikanNotaAktif($cucian);

            if ($cucian->status_cucian !== Cucian::STATUS_SIAP_DIAMBIL) {
                return back()->with('error', 'Only receipts placed on a rack (Ready for Pickup) by Warehouse can be handed over.');
            }

            if ($cucian->status_bayar !== Cucian::BAYAR_LUNAS) {
                return back()->with('error', 'Payment must be settled (Paid) before verifying pickup.');
            }

            if ($cucian->hasPendingRefund()) {
                return back()->with('error', 'Confirm the pending overpayment refund before verifying pickup.');
            }

            $hasPendingAppeal = $cucian->permintaanHapus()
                ->where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)
                ->exists();

            if ($hasPendingAppeal) {
                return back()->with('error', 'Cannot verify pickup while an edit appeal is pending approval.');
            }

            $cucian->update([
                'status_cucian' => Cucian::STATUS_SUDAH_DIAMBIL,
                'waktu_diambil' => now(),
            ]);

            if (Schema::hasTable('penempatan_rak')) {
                DB::table('penempatan_rak')
                    ->where('id_cucian', $cucian->id_cucian)
                    ->whereNull('keluar_rak_pada')
                    ->update(['keluar_rak_pada' => now()]);
            }

            return redirect()
                ->route('laundries.show', $cucian)
                ->with('success', "Receipt {$cucian->no_nota} was handed over to the customer.");
        }, 3);
    }

    /**
     * Alias lama untuk kompatibilitas route request-delete.
     */
    public function requestDelete(Request $request, Cucian $cucian): RedirectResponse
    {
        return $this->requestEdit($request, $cucian);
    }

    /**
     * Kasir mengajukan revisi / aju banding nota (nama pelanggan dan/atau layanan/qty).
     */
    public function requestEdit(Request $request, Cucian $cucian): RedirectResponse
    {
        return DB::transaction(function () use ($request, $cucian): RedirectResponse {
            $cucian = Cucian::query()->whereKey($cucian->getKey())->lockForUpdate()->firstOrFail();

            $this->pastikanNotaAktif($cucian);

            if ($cucian->status_cucian === Cucian::STATUS_SUDAH_DIAMBIL) {
                return back()->with('error', 'Picked-up receipts can no longer be appealed for edits.');
            }

            $validated = $request->validate([
                'alasan_pengajuan' => ['required', 'string', 'min:10', 'max:500'],
                'nama_pelanggan_baru' => ['nullable', 'string', 'max:100'],
                'jumlah' => ['nullable', 'array'],
                'jumlah.*' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999'],
            ], [
                'alasan_pengajuan.required' => 'Please write the reason for this edit appeal.',
                'alasan_pengajuan.min' => 'The reason must be at least 10 characters.',
                'jumlah.*.numeric' => 'Quantity must be a number.',
            ]);

            $masihMenunggu = $cucian->permintaanHapus()
                ->where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)
                ->exists();

            if ($masihMenunggu) {
                return back()->with('error', 'An edit appeal for this receipt is already pending verification.');
            }

            $cucian->load('details.layanan');
            $beforeSnapshot = [
                'nama_pelanggan' => $cucian->nama_pelanggan,
                'total_tagihan' => $cucian->totalTagihan(),
                'details' => $cucian->details->map(fn (DetailCucian $d): array => [
                    'id_layanan' => (int) $d->id_layanan,
                    'nama_layanan' => (string) ($d->layanan?->nama_layanan ?? "Service #{$d->id_layanan}"),
                    'satuan' => (string) ($d->layanan?->satuan ?? ''),
                    'jumlah' => (float) $d->jumlah,
                    'tarif_saat_transaksi' => (float) $d->tarif_saat_transaksi,
                ])->values()->all(),
            ];

            $proposedName = null;
            if (array_key_exists('nama_pelanggan_baru', $validated) && $validated['nama_pelanggan_baru'] !== null) {
                $trimmed = trim($validated['nama_pelanggan_baru']);
                if ($trimmed !== '' && $trimmed !== $cucian->nama_pelanggan) {
                    $proposedName = $trimmed;
                }
            }

            $proposedItems = null;
            if (array_key_exists('jumlah', $validated) && is_array($validated['jumlah'])) {
                $existingRates = $cucian->details->mapWithKeys(
                    fn (DetailCucian $d): array => [(int) $d->id_layanan => (float) $d->tarif_saat_transaksi]
                )->all();

                $candidateItems = $this->siapkanItemRevisi($validated['jumlah'], $existingRates);

                if ($this->itemsChanged($cucian, $candidateItems)) {
                    $proposedItems = $candidateItems;
                }
            }

            if ($proposedName === null && $proposedItems === null) {
                throw ValidationException::withMessages([
                    'alasan_pengajuan' => 'Please change the customer name or at least one service quantity to submit an edit request.',
                ]);
            }

            $cucian->permintaanHapus()->create([
                'diajukan_oleh' => $request->user()->id,
                'alasan_pengajuan' => trim($validated['alasan_pengajuan']),
                'nama_pelanggan_baru' => $proposedName,
                'perubahan_layanan' => $proposedItems,
                'data_sebelumnya' => $beforeSnapshot,
                'status_verifikasi' => PermintaanHapus::STATUS_MENUNGGU,
                'diajukan_pada' => now(),
            ]);

            return redirect()
                ->route('laundries.show', $cucian)
                ->with('success', 'Edit appeal submitted. Waiting for Warehouse Manager or Owner approval.');
        }, 3);
    }

    /**
     * Nota yang sudah dihapus dianggap tidak ada (404).
     */
    private function pastikanNotaAktif(Cucian $cucian): void
    {
        if ($cucian->dihapus_pada !== null) {
            abort(404);
        }
    }

    /**
     * Ubah input jumlah per layanan menjadi baris detail_cucian.
     *
     * @param  array<int|string, mixed>  $jumlahPerLayanan
     * @return array<int, array<string, mixed>>
     */
    private function siapkanItemLayanan(array $jumlahPerLayanan): array
    {
        $items = [];

        foreach ($jumlahPerLayanan as $idLayanan => $jumlah) {
            if ($jumlah === null || (float) $jumlah <= 0) {
                continue;
            }

            $layanan = DB::table('layanan')
                ->where('id_layanan', $idLayanan)
                ->where('aktif', true)
                ->first();

            if (! $layanan) {
                throw ValidationException::withMessages([
                    'jumlah' => 'One of the selected services is no longer available.',
                ]);
            }

            if ($jumlah < $layanan->minimal_jumlah) {
                throw ValidationException::withMessages([
                    'jumlah.'.$idLayanan => "Minimum quantity for {$layanan->nama_layanan} is "
                        .(float) $layanan->minimal_jumlah." {$layanan->satuan}.",
                ]);
            }

            $items[] = [
                'id_layanan' => $layanan->id_layanan,
                'jumlah' => $jumlah,
                'tarif_saat_transaksi' => $layanan->tarif_aktif,
            ];
        }

        if ($items === []) {
            throw ValidationException::withMessages([
                'jumlah' => 'Please fill in the quantity for at least one service.',
            ]);
        }

        $this->validateTotal(array_sum(array_map(fn (array $item): float => DetailCucian::calculateSubtotal($item['jumlah'], $item['tarif_saat_transaksi']), $items)));

        return $items;
    }

    /**
     * Siapkan item revisi untuk aju banding nota (pertahankan tarif snapshot untuk layanan yang sudah ada).
     *
     * @param  array<int|string, mixed>  $jumlahPerLayanan
     * @param  array<int, float>  $existingRates
     * @return array<int, array<string, mixed>>
     */
    private function siapkanItemRevisi(array $jumlahPerLayanan, array $existingRates): array
    {
        $items = [];

        foreach ($jumlahPerLayanan as $idLayanan => $jumlah) {
            if ($jumlah === null || (float) $jumlah <= 0) {
                continue;
            }

            $serviceId = (int) $idLayanan;
            $isExisting = array_key_exists($serviceId, $existingRates);

            $layanan = DB::table('layanan')
                ->where('id_layanan', $serviceId)
                ->when(! $isExisting, fn ($q) => $q->where('aktif', true))
                ->first();

            if (! $layanan) {
                throw ValidationException::withMessages([
                    'jumlah' => 'One of the selected services is no longer available.',
                ]);
            }

            if ((float) $jumlah < (float) $layanan->minimal_jumlah) {
                throw ValidationException::withMessages([
                    'jumlah.'.$idLayanan => "Minimum quantity for {$layanan->nama_layanan} is "
                        .(float) $layanan->minimal_jumlah." {$layanan->satuan}.",
                ]);
            }

            $items[] = [
                'id_layanan' => $serviceId,
                'nama_layanan' => (string) $layanan->nama_layanan,
                'satuan' => (string) $layanan->satuan,
                'jumlah' => round((float) $jumlah, 2),
                'tarif_saat_transaksi' => $isExisting ? $existingRates[$serviceId] : (float) $layanan->tarif_aktif,
            ];
        }

        if ($items === []) {
            throw ValidationException::withMessages([
                'jumlah' => 'Please keep or enter a quantity for at least one service.',
            ]);
        }

        $this->validateTotal(array_sum(array_map(fn (array $item): float => DetailCucian::calculateSubtotal($item['jumlah'], $item['tarif_saat_transaksi']), $items)));

        return $items;
    }

    /**
     * Cek apakah daftar layanan usulan berbeda dari rincian nota saat ini.
     *
     * @param  array<int, array<string, mixed>>  $candidateItems
     */
    private function itemsChanged(Cucian $cucian, array $candidateItems): bool
    {
        $currentMap = [];
        foreach ($cucian->details as $d) {
            $currentMap[(int) $d->id_layanan] = round((float) $d->jumlah, 2);
        }
        ksort($currentMap);

        $proposedMap = [];
        foreach ($candidateItems as $item) {
            $proposedMap[(int) $item['id_layanan']] = round((float) $item['jumlah'], 2);
        }
        ksort($proposedMap);

        return $currentMap !== $proposedMap;
    }

    /**
     * Muat rak aktif beserta sisa kapasitas aktual (mengabaikan cucian soft-deleted).
     */
    private function loadActiveRacksWithRemainingCapacity()
    {
        if (! Schema::hasTable('rak')) {
            return collect();
        }

        $loads = [];
        if (Schema::hasTable('penempatan_rak')) {
            $loadRows = PenempatanRak::query()
                ->selectRaw('id_rak, SUM(berat_kg) as total_load')
                ->whereNull('keluar_rak_pada')
                ->whereHas('cucian', fn ($q) => $q->whereNull('dihapus_pada'))
                ->groupBy('id_rak')
                ->get();

            foreach ($loadRows as $row) {
                $loads[(int) $row->id_rak] = (float) ($row->total_load ?? 0);
            }
        }

        return Rak::where('aktif', true)->orderBy('kode_rak')->get()->map(function (Rak $rak) use ($loads): Rak {
            $load = $loads[(int) $rak->id_rak] ?? 0.0;
            $remaining = max(0.0, round((float) $rak->kapasitas_kg - $load, 2));
            $rak->setAttribute('beban_aktif', round($load, 2));
            $rak->setAttribute('sisa_kapasitas_kg', $remaining);

            return $rak;
        });
    }

    private function validateTotal(float $total): void
    {
        if (! is_finite($total) || round($total, 2) > 9999999999.99) {
            throw ValidationException::withMessages(['jumlah' => 'Receipt total exceeds the supported payment limit. Reduce the quantities or split the receipt.']);
        }
    }

    private function buatNomorNota(): string
    {
        do {
            $nomor = 'RB-'.now()->format('Ymd').'-'.random_int(1000, 9999);
        } while (Cucian::where('no_nota', $nomor)->exists());

        return $nomor;
    }

    private function buatKodeLacak(): string
    {
        do {
            $kode = 'TRK-'.Str::upper(Str::random(6));
        } while (Cucian::where('kode_lacak', $kode)->exists());

        return $kode;
    }
}
