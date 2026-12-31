<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cucian;
use App\Models\DetailCucian;
use App\Models\PermintaanHapus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LaundryStorageController extends Controller
{
    /**
     * @var array<string, string>
     */
    private array $daftarStatus = [
        Cucian::STATUS_DIPROSES => 'Processing',
        Cucian::STATUS_SIAP_DIAMBIL => 'Ready for Pickup',
        Cucian::STATUS_SUDAH_DIAMBIL => 'Picked Up',
    ];

    /**
     * Tampilkan daftar nota cucian aktif dengan paginasi, pencarian (?search=), dan filter status (?status=).
     */
    public function index(Request $request): JsonResponse
    {
        $rawSearch = $request->query('search', '');
        $rawStatus = $request->query('status', '');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        $status = is_string($rawStatus) ? $rawStatus : '';
        $perPage = max(1, min(50, (int) $request->query('per_page', 10)));

        $query = Cucian::aktif()->with(['details', 'penempatanAktif.rak']);

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('no_nota', 'like', '%'.$search.'%')
                    ->orWhere('nama_pelanggan', 'like', '%'.$search.'%')
                    ->orWhere('kode_lacak', 'like', '%'.$search.'%');
            });
        }

        if ($status !== '' && array_key_exists($status, $this->daftarStatus)) {
            $query->where('status_cucian', $status);
        }

        $paginator = $query->orderByDesc('tanggal_masuk')->paginate($perPage);

        return response()->json([
            'data' => $paginator->getCollection()->map(fn (Cucian $c): array => $this->formatCucian($c))->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Tampilkan detail satu nota aktif beserta rincian layanan, rak aktif, dan pengajuan revisi.
     */
    public function show(Cucian $cucian): JsonResponse
    {
        $this->pastikanNotaAktif($cucian);

        $cucian->load(['details.layanan', 'diterimaOleh', 'permintaanHapus', 'penempatanAktif.rak']);

        return response()->json([
            'data' => $this->formatCucian($cucian, true),
        ]);
    }

    /**
     * Buat nota cucian baru beserta snapshot tarif layanan dan opsi bayar langsung.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'array'],
            'jumlah.*' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999'],
            'bayar_sekarang' => ['nullable', 'boolean'],
        ], [
            'nama_pelanggan.required' => 'Customer name is required.',
            'jumlah.required' => 'Please fill in the quantity for at least one service.',
            'jumlah.*.numeric' => 'Quantity must be a number.',
        ]);

        $items = $this->siapkanItemLayanan($validated['jumlah']);

        $cucian = DB::transaction(function () use ($validated, $items, $request): Cucian {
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

            return $cucian->load(['details.layanan', 'diterimaOleh', 'permintaanHapus', 'penempatanAktif.rak']);
        });

        return response()->json([
            'message' => "Receipt {$cucian->no_nota} was created. Tracking code: {$cucian->kode_lacak}.",
            'data' => $this->formatCucian($cucian, true),
        ], 201);
    }

    /**
     * Perbarui nama pelanggan; perubahan status manual ditolak agar flow Gudang terjaga.
     */
    public function update(Request $request, Cucian $cucian): JsonResponse
    {
        return DB::transaction(function () use ($request, $cucian): JsonResponse {
            $locked = Cucian::query()->whereKey($cucian->getKey())->lockForUpdate()->firstOrFail();

            $this->pastikanNotaAktif($locked);

            if ($locked->status_cucian === Cucian::STATUS_SUDAH_DIAMBIL) {
                return response()->json([
                    'message' => 'Picked-up receipts can no longer be edited.',
                ], 422);
            }

            $validated = $request->validate([
                'nama_pelanggan' => ['required', 'string', 'max:100'],
                'status_cucian' => ['nullable', 'string'],
            ], [
                'nama_pelanggan.required' => 'Customer name is required.',
            ]);

            if (array_key_exists('status_cucian', $validated) && $validated['status_cucian'] !== null && $validated['status_cucian'] !== $locked->status_cucian) {
                $message = 'Laundry status can only become Ready for Pickup when Warehouse places it into a rack.';

                return response()->json([
                    'message' => $message,
                    'errors' => ['status_cucian' => [$message]],
                ], 422);
            }

            $locked->update([
                'nama_pelanggan' => trim($validated['nama_pelanggan']),
            ]);

            return response()->json([
                'message' => "Receipt {$locked->no_nota} was updated.",
                'data' => $this->formatCucian($locked->load(['details.layanan', 'diterimaOleh', 'permintaanHapus', 'penempatanAktif.rak']), true),
            ]);
        }, 3);
    }

    /**
     * Catat pembayaran nota dan hitung kembalian.
     */
    public function pay(Request $request, Cucian $cucian): JsonResponse
    {
        return DB::transaction(function () use ($request, $cucian): JsonResponse {
            $locked = Cucian::query()->whereKey($cucian->getKey())->lockForUpdate()->firstOrFail();

            $this->pastikanNotaAktif($locked);

            if ($locked->status_bayar === Cucian::BAYAR_LUNAS) {
                return response()->json([
                    'message' => 'This receipt is already paid.',
                ], 422);
            }

            $total = $locked->load('details')->totalTagihan();
            $this->validateTotal($total);

            $amountDue = $locked->amountDue();

            $validated = $request->validate([
                'uang_diterima' => ['required', 'numeric', 'decimal:0,2', 'max:9999999999.99', 'gte:'.$amountDue],
            ], [
                'uang_diterima.required' => 'Please enter the amount received.',
                'uang_diterima.gte' => 'Amount received must be at least Rp '.number_format($amountDue, 2, ',', '.').'.',
            ]);

            $received = round((float) $validated['uang_diterima'], 2);
            $change = round($received - $amountDue, 2);

            $locked->update([
                'status_bayar' => Cucian::BAYAR_LUNAS,
                'jumlah_bayar' => $total,
                'uang_diterima' => $received,
                'kembalian' => $change,
                'selisih_bayar' => 0,
                'refund_diselesaikan_pada' => null,
                'dibayar_pada' => now(),
            ]);

            return response()->json([
                'message' => 'Payment recorded. Change: Rp '.number_format($change, 2, ',', '.').'.',
                'change' => $change,
                'data' => $this->formatCucian($locked->load(['details.layanan', 'diterimaOleh', 'permintaanHapus', 'penempatanAktif.rak']), true),
            ]);
        }, 3);
    }

    /**
     * Konfirmasi pengembalian kelebihan bayar (refund) setelah revisi nota menurunkan total.
     */
    public function confirmRefund(Request $request, Cucian $cucian): JsonResponse
    {
        return DB::transaction(function () use ($request, $cucian): JsonResponse {
            $locked = Cucian::query()->whereKey($cucian->getKey())->lockForUpdate()->firstOrFail();

            $this->pastikanNotaAktif($locked);

            if (! $locked->hasPendingRefund()) {
                return response()->json([
                    'message' => 'No pending refund is due for this receipt.',
                ], 422);
            }

            $refundAmount = $locked->refundDue();
            $newTotal = $locked->load('details')->totalTagihan();
            $now = now();

            $locked->update([
                'jumlah_bayar' => $newTotal,
                'selisih_bayar' => 0,
                'refund_diselesaikan_pada' => $now,
            ]);

            $latestAppeal = $locked->permintaanHapus()
                ->where('status_verifikasi', PermintaanHapus::STATUS_DISETUJUI)
                ->orderByDesc('diputuskan_pada')
                ->orderByDesc('id_permintaan')
                ->first();

            if ($latestAppeal && is_array($latestAppeal->penyesuaian_bayar) && ($latestAppeal->penyesuaian_bayar['type'] ?? null) === 'refund_due') {
                $adj = $latestAppeal->penyesuaian_bayar;
                $adj['refund_settled_at'] = $now->toISOString();
                $adj['refund_settled_by'] = $request->user()?->name;
                $latestAppeal->update(['penyesuaian_bayar' => $adj]);
            }

            return response()->json([
                'message' => 'Refund of Rp '.number_format($refundAmount, 2, ',', '.').' confirmed. Receipt balance settled.',
                'refund_amount' => $refundAmount,
                'data' => $this->formatCucian($locked->load(['details.layanan', 'diterimaOleh', 'permintaanHapus', 'penempatanAktif.rak']), true),
            ]);
        }, 3);
    }

    /**
     * Verifikasi pengambilan cucian (wajib Ready for Pickup, Paid, tanpa refund tertunda, & tanpa edit appeal pending).
     */
    public function pickup(Cucian $cucian): JsonResponse
    {
        return DB::transaction(function () use ($cucian): JsonResponse {
            $locked = Cucian::query()->whereKey($cucian->getKey())->lockForUpdate()->firstOrFail();

            $this->pastikanNotaAktif($locked);

            if ($locked->status_cucian !== Cucian::STATUS_SIAP_DIAMBIL) {
                return response()->json([
                    'message' => 'Only receipts placed on a rack (Ready for Pickup) by Warehouse can be handed over.',
                ], 422);
            }

            if ($locked->status_bayar !== Cucian::BAYAR_LUNAS) {
                return response()->json([
                    'message' => 'Payment must be settled (Paid) before verifying pickup.',
                ], 422);
            }

            if ($locked->hasPendingRefund()) {
                return response()->json([
                    'message' => 'Confirm the pending overpayment refund before verifying pickup.',
                ], 422);
            }

            $hasPendingAppeal = $locked->permintaanHapus()
                ->where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)
                ->exists();

            if ($hasPendingAppeal) {
                return response()->json([
                    'message' => 'Cannot verify pickup while an edit appeal is pending approval.',
                ], 422);
            }

            $locked->update([
                'status_cucian' => Cucian::STATUS_SUDAH_DIAMBIL,
                'waktu_diambil' => now(),
            ]);

            if (Schema::hasTable('penempatan_rak')) {
                DB::table('penempatan_rak')
                    ->where('id_cucian', $locked->id_cucian)
                    ->whereNull('keluar_rak_pada')
                    ->update(['keluar_rak_pada' => now()]);
            }

            return response()->json([
                'message' => "Receipt {$locked->no_nota} was handed over to the customer.",
                'data' => $this->formatCucian($locked->load(['details.layanan', 'diterimaOleh', 'permintaanHapus', 'penempatanAktif.rak']), true),
            ]);
        }, 3);
    }

    /**
     * Alias lama untuk kompatibilitas endpoint request-delete.
     */
    public function requestDelete(Request $request, Cucian $cucian): JsonResponse
    {
        return $this->requestEdit($request, $cucian);
    }

    /**
     * Kasir mengajukan revisi / aju banding nota untuk diverifikasi Owner/Manajemen Gudang.
     */
    public function requestEdit(Request $request, Cucian $cucian): JsonResponse
    {
        return DB::transaction(function () use ($request, $cucian): JsonResponse {
            $locked = Cucian::query()->whereKey($cucian->getKey())->lockForUpdate()->firstOrFail();

            $this->pastikanNotaAktif($locked);

            if ($locked->status_cucian === Cucian::STATUS_SUDAH_DIAMBIL) {
                return response()->json([
                    'message' => 'Picked-up receipts can no longer be appealed for edits.',
                ], 422);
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

            $masihMenunggu = $locked->permintaanHapus()
                ->where('status_verifikasi', PermintaanHapus::STATUS_MENUNGGU)
                ->exists();

            if ($masihMenunggu) {
                return response()->json([
                    'message' => 'An edit appeal for this receipt is already pending verification.',
                ], 422);
            }

            $locked->load('details.layanan');
            $beforeSnapshot = [
                'nama_pelanggan' => $locked->nama_pelanggan,
                'total_tagihan' => $locked->totalTagihan(),
                'details' => $locked->details->map(fn (DetailCucian $d): array => [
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
                if ($trimmed !== '' && $trimmed !== $locked->nama_pelanggan) {
                    $proposedName = $trimmed;
                }
            }

            $proposedItems = null;
            if (array_key_exists('jumlah', $validated) && is_array($validated['jumlah'])) {
                $existingRates = $locked->details->mapWithKeys(
                    fn (DetailCucian $d): array => [(int) $d->id_layanan => (float) $d->tarif_saat_transaksi]
                )->all();

                $candidateItems = $this->siapkanItemRevisi($validated['jumlah'], $existingRates);

                if ($this->itemsChanged($locked, $candidateItems)) {
                    $proposedItems = $candidateItems;
                }
            }

            if ($proposedName === null && $proposedItems === null) {
                $message = 'Please change the customer name or at least one service quantity to submit an edit request.';

                return response()->json([
                    'message' => $message,
                    'errors' => ['alasan_pengajuan' => [$message]],
                ], 422);
            }

            $permintaan = $locked->permintaanHapus()->create([
                'diajukan_oleh' => $request->user()->id,
                'alasan_pengajuan' => trim($validated['alasan_pengajuan']),
                'nama_pelanggan_baru' => $proposedName,
                'perubahan_layanan' => $proposedItems,
                'data_sebelumnya' => $beforeSnapshot,
                'status_verifikasi' => PermintaanHapus::STATUS_MENUNGGU,
                'diajukan_pada' => now(),
            ]);

            return response()->json([
                'message' => 'Edit appeal submitted. Waiting for Warehouse Manager or Owner approval.',
                'data' => [
                    'id_permintaan' => (int) $permintaan->id_permintaan,
                    'id_cucian' => (int) $permintaan->id_cucian,
                    'alasan_pengajuan' => (string) $permintaan->alasan_pengajuan,
                    'nama_pelanggan_baru' => $permintaan->nama_pelanggan_baru,
                    'perubahan_layanan' => $permintaan->perubahan_layanan,
                    'data_sebelumnya' => $permintaan->data_sebelumnya,
                    'proposed_total' => $permintaan->proposedTotal(),
                    'status_verifikasi' => (string) $permintaan->status_verifikasi,
                    'diajukan_pada' => $permintaan->diajukan_pada?->toISOString(),
                ],
            ], 201);
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCucian(Cucian $cucian, bool $includeRelations = false): array
    {
        $activePlacement = $cucian->relationLoaded('penempatanAktif') ? $cucian->penempatanAktif->first() : null;
        $activeRack = $activePlacement ? [
            'id_penempatan' => (int) $activePlacement->id_penempatan,
            'id_rak' => (int) $activePlacement->id_rak,
            'kode_rak' => $activePlacement->rak?->kode_rak,
            'nama_rak' => $activePlacement->rak?->nama_rak,
            'berat_kg' => (float) $activePlacement->berat_kg,
            'masuk_rak_pada' => $activePlacement->masuk_rak_pada?->toISOString(),
        ] : null;

        $payload = [
            'id_cucian' => (int) $cucian->id_cucian,
            'no_nota' => (string) $cucian->no_nota,
            'kode_lacak' => (string) $cucian->kode_lacak,
            'nama_pelanggan' => (string) $cucian->nama_pelanggan,
            'status_cucian' => (string) $cucian->status_cucian,
            'status_label' => $this->daftarStatus[$cucian->status_cucian] ?? $cucian->status_cucian,
            'status_bayar' => (string) $cucian->status_bayar,
            'total_tagihan' => $cucian->relationLoaded('details') ? $cucian->totalTagihan() : 0.0,
            'jumlah_bayar' => $cucian->jumlah_bayar !== null ? (float) $cucian->jumlah_bayar : null,
            'uang_diterima' => $cucian->uang_diterima !== null ? (float) $cucian->uang_diterima : null,
            'kembalian' => $cucian->kembalian !== null ? (float) $cucian->kembalian : null,
            'selisih_bayar' => round((float) ($cucian->selisih_bayar ?? 0), 2),
            'amount_due' => $cucian->relationLoaded('details') ? $cucian->amountDue() : 0.0,
            'refund_due' => $cucian->hasPendingRefund() ? $cucian->refundDue() : 0.0,
            'refund_diselesaikan_pada' => $cucian->refund_diselesaikan_pada?->toISOString(),
            'active_rack' => $activeRack,
            'tanggal_masuk' => $cucian->tanggal_masuk?->toISOString(),
            'dibayar_pada' => $cucian->dibayar_pada?->toISOString(),
            'waktu_diambil' => $cucian->waktu_diambil?->toISOString(),
        ];

        if ($includeRelations) {
            $payload['diterima_oleh'] = $cucian->relationLoaded('diterimaOleh') && $cucian->diterimaOleh
                ? ['id' => $cucian->diterimaOleh->id, 'name' => $cucian->diterimaOleh->name]
                : null;
            $payload['details'] = $cucian->relationLoaded('details')
                ? $cucian->details->map(fn (DetailCucian $d): array => [
                    'id_detail_cucian' => (int) $d->id_detail_cucian,
                    'id_layanan' => (int) $d->id_layanan,
                    'nama_layanan' => $d->relationLoaded('layanan') ? $d->layanan?->nama_layanan : null,
                    'satuan' => $d->relationLoaded('layanan') ? $d->layanan?->satuan : null,
                    'jumlah' => (float) $d->jumlah,
                    'tarif_saat_transaksi' => (float) $d->tarif_saat_transaksi,
                    'subtotal' => round($d->subtotal(), 2),
                ])->values()->all()
                : [];
            $payload['permintaan_hapus'] = $cucian->relationLoaded('permintaanHapus')
                ? $cucian->permintaanHapus->map(fn (PermintaanHapus $p): array => [
                    'id_permintaan' => (int) $p->id_permintaan,
                    'alasan_pengajuan' => (string) $p->alasan_pengajuan,
                    'nama_pelanggan_baru' => $p->nama_pelanggan_baru,
                    'perubahan_layanan' => $p->perubahan_layanan,
                    'data_sebelumnya' => $p->data_sebelumnya,
                    'penyesuaian_bayar' => $p->penyesuaian_bayar,
                    'proposed_total' => $p->proposedTotal(),
                    'status_verifikasi' => (string) $p->status_verifikasi,
                    'diajukan_pada' => $p->diajukan_pada?->toISOString(),
                ])->values()->all()
                : [];
        }

        return $payload;
    }

    private function pastikanNotaAktif(Cucian $cucian): void
    {
        if ($cucian->dihapus_pada !== null) {
            abort(404, 'Receipt not found.');
        }
    }

    /**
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

        $this->validateTotal(array_sum(array_map(
            fn (array $item): float => DetailCucian::calculateSubtotal($item['jumlah'], $item['tarif_saat_transaksi']),
            $items
        )));

        return $items;
    }

    /**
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

        $this->validateTotal(array_sum(array_map(
            fn (array $item): float => DetailCucian::calculateSubtotal($item['jumlah'], $item['tarif_saat_transaksi']),
            $items
        )));

        return $items;
    }

    /**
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

    private function validateTotal(float $total): void
    {
        if (! is_finite($total) || round($total, 2) > 9999999999.99) {
            throw ValidationException::withMessages([
                'jumlah' => 'Receipt total exceeds the supported payment limit. Reduce the quantities or split the receipt.',
            ]);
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
