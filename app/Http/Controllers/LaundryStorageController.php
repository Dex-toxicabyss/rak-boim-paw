<?php

namespace App\Http\Controllers;

use App\Models\Cucian;
use App\Models\DetailCucian;
use App\Models\PermintaanHapus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
     * Menampilkan daftar nota cucian, lengkap dengan pencarian dan filter status.
     */
    public function index(Request $request): View
    {
        $rawSearch = $request->query('search', '');
        $rawStatus = $request->query('status', '');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        $status = is_string($rawStatus) ? $rawStatus : '';

        // Hanya nota yang belum dihapus (scope aktif di Model Cucian).
        $query = Cucian::aktif()->with('details');

        // Cari berdasarkan nomor nota, nama pelanggan, atau kode lacak.
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_nota', 'like', '%'.$search.'%')
                    ->orWhere('nama_pelanggan', 'like', '%'.$search.'%')
                    ->orWhere('kode_lacak', 'like', '%'.$search.'%');
            });
        }

        // Filter status cucian, hanya jika nilainya valid.
        if ($status && array_key_exists($status, $this->daftarStatus)) {
            $query->where('status_cucian', $status);
        }

        // Urutkan dari nota terbaru, 10 data per halaman.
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
     * Menampilkan detail satu nota beserta rincian layanannya.
     */
    public function show(Cucian $cucian): View
    {
        $this->pastikanNotaAktif($cucian);

        $cucian->load(['details.layanan', 'diterimaOleh', 'permintaanHapus']);

        return view('laundry-storages.show', [
            'cucian' => $cucian,
            'daftarStatus' => $this->daftarStatus,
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
        // 1. Validasi dasar.
        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'array'],
            'jumlah.*' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999'],
        ], [
            'nama_pelanggan.required' => 'Customer name is required.',
            'jumlah.required' => 'Please fill in the quantity for at least one service.',
            'jumlah.*.numeric' => 'Quantity must be a number.',
        ]);

        // 2. Cek jumlah minimum & ambil tarif saat ini (snapshot).
        $items = $this->siapkanItemLayanan($validated['jumlah']);

        // 3. Simpan nota dan detailnya sekaligus (semua berhasil atau semua batal).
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

            // Pelanggan langsung membayar saat menyerahkan cucian.
            if ($request->boolean('bayar_sekarang')) {
                $cucian->update([
                    'status_bayar' => Cucian::BAYAR_LUNAS,
                    'jumlah_bayar' => $cucian->load('details')->totalTagihan(),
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
     * Menampilkan form ubah nota (nama pelanggan & status).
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
            'pilihanStatus' => [
                Cucian::STATUS_DIPROSES => 'Processing',
                Cucian::STATUS_SIAP_DIAMBIL => 'Ready for Pickup',
            ],
        ]);
    }

    /**
     * Menyimpan perubahan nota.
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
                'status_cucian' => ['required', Rule::in([Cucian::STATUS_DIPROSES, Cucian::STATUS_SIAP_DIAMBIL])],
            ], [
                'nama_pelanggan.required' => 'Customer name is required.',
                'status_cucian.in' => 'Status can only be Processing or Ready for Pickup.',
            ]);

            $cucian->update([
                'nama_pelanggan' => trim($validated['nama_pelanggan']),
                'status_cucian' => $validated['status_cucian'],
            ]);

            return redirect()
                ->route('laundries.show', $cucian)
                ->with('success', "Receipt {$cucian->no_nota} was updated.");
        }, 3);
    }

    // Mencatat pembayaran sebuah nota.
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

            $validated = $request->validate([
                'uang_diterima' => ['required', 'numeric', 'decimal:0,2', 'max:9999999999.99', 'gte:'.$total],
            ], [
                'uang_diterima.required' => 'Please enter the amount received.',
                'uang_diterima.gte' => 'Amount received must be at least Rp '.number_format($total, 2, ',', '.').'.',
            ]);

            $cucian->update([
                'status_bayar' => Cucian::BAYAR_LUNAS,
                'jumlah_bayar' => $total,
                'dibayar_pada' => now(),
            ]);

            $kembalian = $validated['uang_diterima'] - $total;

            return redirect()
                ->route('laundries.show', $cucian)
                ->with('success', 'Payment recorded. Change: Rp '.number_format($kembalian, 2, ',', '.').'.');
        }, 3);
    }

    // Memverifikasi pengambilan cucian oleh pelanggan.
    public function pickup(Cucian $cucian): RedirectResponse
    {
        return DB::transaction(function () use ($cucian): RedirectResponse {
            $cucian = Cucian::query()->whereKey($cucian->getKey())->lockForUpdate()->firstOrFail();

            $this->pastikanNotaAktif($cucian);

            if ($cucian->status_cucian !== Cucian::STATUS_SIAP_DIAMBIL) {
                return back()->with('error', 'Only receipts that are Ready for Pickup can be handed over.');
            }

            DB::transaction(function () use ($cucian) {
                $cucian->update([
                    'status_cucian' => Cucian::STATUS_SUDAH_DIAMBIL,
                    'waktu_diambil' => now(),
                ]);

                // Tutup penempatan rak yang masih aktif (tabel milik Jefri, Gelombang 3).
                if (Schema::hasTable('penempatan_rak')) {
                    DB::table('penempatan_rak')
                        ->where('id_cucian', $cucian->id_cucian)
                        ->whereNull('keluar_rak_pada')
                        ->update(['keluar_rak_pada' => now()]);
                }
            });

            return redirect()
                ->route('laundries.show', $cucian)
                ->with('success', "Receipt {$cucian->no_nota} was handed over to the customer.");
        }, 3);
    }

    // Kasir mengajukan penghapusan nota (belum benar-benar dihapus).
    public function requestDelete(Request $request, Cucian $cucian): RedirectResponse
    {
        return DB::transaction(function () use ($request, $cucian): RedirectResponse {
            $cucian = Cucian::query()->whereKey($cucian->getKey())->lockForUpdate()->firstOrFail();

            $this->pastikanNotaAktif($cucian);

            if ($cucian->status_cucian === Cucian::STATUS_SUDAH_DIAMBIL) {
                return back()->with('error', 'Picked-up receipts cannot be requested for deletion.');
            }

            $validated = $request->validate([
                'alasan_pengajuan' => ['required', 'string', 'min:10', 'max:500'],
            ], [
                'alasan_pengajuan.required' => 'Please write the reason for deletion.',
                'alasan_pengajuan.min' => 'The reason must be at least 10 characters.',
            ]);

            // Cegah pengajuan ganda selama masih ada yang menunggu.
            $masihMenunggu = $cucian->permintaanHapus()
                ->where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)
                ->exists();

            if ($masihMenunggu) {
                return back()->with('error', 'A deletion request for this receipt is already pending verification.');
            }

            $cucian->permintaanHapus()->create([
                'diajukan_oleh' => $request->user()->id,
                'alasan_pengajuan' => $validated['alasan_pengajuan'],
                'status_verifikasi' => PermintaanHapus::STATUS_MENUNGGU,
                'diajukan_pada' => now(),
            ]);

            return redirect()
                ->route('laundries.show', $cucian)
                ->with('success', 'Deletion request submitted. Waiting for Warehouse Manager or Owner verification.');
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
     * Input berbentuk [id_layanan => jumlah], contoh: [1 => 3.5, 4 => 1].
     */
    private function siapkanItemLayanan(array $jumlahPerLayanan): array
    {
        $items = [];

        foreach ($jumlahPerLayanan as $idLayanan => $jumlah) {
            // Kolom kosong atau 0 artinya layanan tidak dipilih.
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
                'tarif_saat_transaksi' => $layanan->tarif_aktif, // snapshot harga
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

    private function validateTotal(float $total): void
    {
        if (! is_finite($total) || round($total, 2) > 9999999999.99) {
            throw ValidationException::withMessages(['jumlah' => 'Receipt total exceeds the supported payment limit. Reduce the quantities or split the receipt.']);
        }
    }

    /**
     * Membuat nomor nota unik, contoh: RB-20261215-4821.
     */
    private function buatNomorNota(): string
    {
        do {
            $nomor = 'RB-'.now()->format('Ymd').'-'.random_int(1000, 9999);
        } while (Cucian::where('no_nota', $nomor)->exists());

        return $nomor;
    }

    /**
     * Membuat kode lacak unik untuk pelanggan, contoh: TRK-7QX2MD.
     */
    private function buatKodeLacak(): string
    {
        do {
            $kode = 'TRK-'.Str::upper(Str::random(6));
        } while (Cucian::where('kode_lacak', $kode)->exists());

        return $kode;
    }
}
