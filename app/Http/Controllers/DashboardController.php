<?php

namespace App\Http\Controllers;

use App\Models\DetailCucian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan ringkasan operasional gudang sesuai peran pengguna.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $search = trim((is_string($request->query('q')) ? $request->query('q') : ''));
        $rawPeriod = $request->query('period', 'week');
        $chartPeriod = is_string($rawPeriod) && $rawPeriod === 'month' ? 'month' : 'week';

        $laundryStats = $this->resolveLaundryStats($search);
        $rackSummary = $this->resolveRacksAndCapacity();
        $pendingEdits = $this->resolvePendingDeletes();
        $salesChart = $this->resolveSalesChart();

        $kpis = [
            'total_active' => $laundryStats['total_active'],
            'ready_pickup' => $laundryStats['ready_pickup'],
            'unclaimed' => $laundryStats['unclaimed'],
            'claimed' => $laundryStats['claimed'],
            'pending_delete' => $pendingEdits,
            'pending_edit' => $pendingEdits,
        ];

        return view('dashboard', [
            'user' => $user,
            'search' => $search,
            'chartPeriod' => $chartPeriod,
            'salesChart' => $salesChart,
            'kpis' => $kpis,
            'warehouseCapacity' => $rackSummary['capacity'],
            'racks' => $rackSummary['racks'],
            'hasRacksTable' => $rackSummary['has_table'],
            'hasLaundryTable' => $laundryStats['has_table'],
            'activeItems' => $laundryStats['items'],
            'boardColumns' => $laundryStats['board_columns'],
            'sidebarPantauan' => [
                'ready_pickup' => $laundryStats['ready_pickup'],
                'high_load_racks' => $rackSummary['high_load_racks'],
                'pending_delete' => $pendingEdits,
                'pending_edit' => $pendingEdits,
            ],
            'quickActions' => $this->buildQuickActions($user),
            'roleHeadline' => $this->resolveRoleHeadline($user),
        ]);
    }

    /**
     * Ambil ringkasan KPI, daftar List aktif, dan 3 kolom Board secara defensif tanpa memaksa tabel tim lain.
     *
     * @return array{
     *     has_table: bool,
     *     total_active: int,
     *     unclaimed: int,
     *     claimed: int,
     *     ready_pickup: int,
     *     items: Collection<int, array<string, mixed>>,
     *     board_columns: array<int, array<string, mixed>>
     * }
     */
    private function resolveLaundryStats(string $search): array
    {
        $emptyBoardColumns = $this->emptyBoardColumns();

        $hasCucianTable = Schema::hasTable('cucian');
        if ($hasCucianTable) {
            return $this->resolveCucianTableStats($search);
        }

        $table = match (true) {
            Schema::hasTable('laundry_items') => 'laundry_items',
            Schema::hasTable('laundry_storages') => 'laundry_storages',
            default => null,
        };

        if ($table === null) {
            return [
                'has_table' => false,
                'total_active' => 0,
                'unclaimed' => 0,
                'claimed' => 0,
                'ready_pickup' => 0,
                'items' => collect(),
                'board_columns' => $emptyBoardColumns,
            ];
        }

        $softDeleteCol = Schema::hasColumn($table, 'dihapus_pada')
            ? 'dihapus_pada'
            : (Schema::hasColumn($table, 'deleted_at') ? 'deleted_at' : null);

        $statusCol = Schema::hasColumn($table, 'status')
            ? 'status'
            : (Schema::hasColumn($table, 'storage_status') ? 'storage_status' : null);

        $inProgressStatuses = ['di_gudang', 'tersimpan', 'diproses', 'belum_diambil'];
        $readyStatuses = ['siap_diambil'];
        $activeStatuses = array_merge($inProgressStatuses, $readyStatuses);
        $claimedStatuses = ['sudah_diambil', 'diambil', 'selesai'];

        $countBase = function () use ($table, $softDeleteCol) {
            $q = DB::table($table);
            if ($softDeleteCol !== null) {
                $q->whereNull($softDeleteCol);
            }

            return $q;
        };

        if ($statusCol !== null) {
            $inProgressCount = (int) $countBase()->whereIn($statusCol, $inProgressStatuses)->count();
            $readyPickup = (int) $countBase()->whereIn($statusCol, $readyStatuses)->count();
            $claimed = (int) $countBase()->whereIn($statusCol, $claimedStatuses)->count();
            $unclaimed = $inProgressCount + $readyPickup;
            $totalActive = $unclaimed;
        } else {
            $unclaimed = (int) $countBase()->count();
            $readyPickup = 0;
            $claimed = 0;
            $totalActive = $unclaimed;
        }

        $hasRacks = Schema::hasTable('racks') && Schema::hasColumn($table, 'rack_id');
        $serviceTable = match (true) {
            Schema::hasTable('services') && Schema::hasColumn($table, 'service_id') => ['table' => 'services', 'fk' => 'service_id', 'name' => 'name', 'unit' => 'unit'],
            Schema::hasTable('service_categories') && Schema::hasColumn($table, 'service_category_id') => [
                'table' => 'service_categories',
                'fk' => 'service_category_id',
                'name' => Schema::hasColumn('service_categories', 'category_name') ? 'category_name' : 'name',
                'unit' => Schema::hasColumn('service_categories', 'unit_type') ? 'unit_type' : 'unit',
            ],
            default => null,
        };

        $notaCol = Schema::hasColumn($table, 'nota_code')
            ? 'nota_code'
            : (Schema::hasColumn($table, 'storage_code') ? 'storage_code' : null);
        $trackingCol = Schema::hasColumn($table, 'tracking_code')
            ? 'tracking_code'
            : (Schema::hasColumn($table, 'phone_last_4') ? 'phone_last_4' : null);
        $weightCol = Schema::hasColumn($table, 'weight_or_qty')
            ? 'weight_or_qty'
            : (Schema::hasColumn($table, 'laundry_weight') ? 'laundry_weight' : null);
        $paymentCol = Schema::hasColumn($table, 'status_bayar')
            ? 'status_bayar'
            : (Schema::hasColumn($table, 'payment_status') ? 'payment_status' : null);

        $buildBaseQuery = function () use ($table, $hasRacks, $serviceTable, $search, $notaCol, $trackingCol, $softDeleteCol) {
            $query = DB::table($table.' as li')->select('li.*');

            if ($softDeleteCol !== null) {
                $query->whereNull('li.'.$softDeleteCol);
            }

            if ($hasRacks && Schema::hasColumn('racks', 'rack_code')) {
                $query->leftJoin('racks as r', 'r.id', '=', 'li.rack_id')
                    ->addSelect('r.rack_code as joined_rack_code');
            }

            if ($serviceTable !== null) {
                $query->leftJoin($serviceTable['table'].' as s', 's.id', '=', 'li.'.$serviceTable['fk'])
                    ->addSelect('s.'.$serviceTable['name'].' as joined_service_name');
                if (Schema::hasColumn($serviceTable['table'], $serviceTable['unit'])) {
                    $query->addSelect('s.'.$serviceTable['unit'].' as joined_service_unit');
                }
            }

            if ($search !== '') {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($table, $like, $notaCol, $trackingCol): void {
                    if (Schema::hasColumn($table, 'customer_name')) {
                        $sub->orWhere('li.customer_name', 'like', $like);
                    }
                    if ($notaCol !== null) {
                        $sub->orWhere('li.'.$notaCol, 'like', $like);
                    }
                    if ($trackingCol !== null) {
                        $sub->orWhere('li.'.$trackingCol, 'like', $like);
                    }
                });
            }

            return $query;
        };

        $mapRow = function (object $row) use ($notaCol, $trackingCol, $weightCol, $statusCol, $paymentCol): array {
            $notaCode = $notaCol !== null ? (string) ($row->{$notaCol} ?? '-') : ('#'.($row->id ?? '-'));
            $rawTracking = $trackingCol !== null ? (string) ($row->{$trackingCol} ?? '') : '';
            $trackingCode = $rawTracking !== ''
                ? (str_starts_with(strtoupper($rawTracking), 'TRK-') ? $rawTracking : 'TRK-'.strtoupper($rawTracking))
                : 'TRK-'.str_pad((string) ($row->id ?? 0), 4, '0', STR_PAD_LEFT);

            $unit = strtoupper((string) ($row->joined_service_unit ?? 'Kg'));
            $unitLabel = match ($unit) {
                'PCS', 'SATUAN' => 'Pcs',
                'M', 'METER' => 'm',
                'TRIP' => 'Trip',
                default => 'Kg',
            };
            $weightVal = $weightCol !== null ? (float) ($row->{$weightCol} ?? 0) : 0.0;

            $rawStatus = $statusCol !== null ? (string) ($row->{$statusCol} ?? 'di_gudang') : 'di_gudang';
            $statusMeta = $this->mapStatusMeta($rawStatus);
            $rawPayment = $paymentCol !== null ? ($row->{$paymentCol} ?? null) : null;

            $detailUrl = null;
            if (isset($row->id)) {
                if (Route::has('laundry-storages.show')) {
                    $detailUrl = route('laundry-storages.show', $row->id);
                } elseif (Route::has('laundries.show')) {
                    $detailUrl = route('laundries.show', $row->id);
                } elseif (Route::has('laundry-items.show')) {
                    $detailUrl = route('laundry-items.show', $row->id);
                }
            }

            return [
                'nota_code' => $notaCode,
                'customer_name' => (string) ($row->customer_name ?? 'Customer'),
                'tracking_code' => $trackingCode,
                'service_name' => (string) ($row->joined_service_name ?? 'Laundry Service'),
                'weight_label' => number_format($weightVal, $unitLabel === 'Pcs' ? 0 : 2).' '.$unitLabel,
                'rack_code' => (string) ($row->joined_rack_code ?? '-'),
                'payment_label' => $this->mapPaymentLabel($rawPayment !== null ? (string) $rawPayment : null),
                'status_group' => $statusMeta['group'],
                'status_tone' => $statusMeta['tone'],
                'status_label' => $statusMeta['label'],
                'detail_url' => $detailUrl,
            ];
        };

        $listQuery = $buildBaseQuery();
        if ($search === '' && $statusCol !== null) {
            $listQuery->whereIn('li.'.$statusCol, $activeStatuses);
        }
        $items = $listQuery->orderByDesc('li.id')->limit($search !== '' ? 8 : 6)->get()->map($mapRow);

        $boardItems = $buildBaseQuery()->orderByDesc('li.id')->limit(18)->get()->map($mapRow);
        $grouped = $boardItems->groupBy('status_group');

        $boardColumns = collect($emptyBoardColumns)
            ->map(function (array $col) use ($grouped): array {
                $col['items'] = $grouped->get($col['key'], collect())->values();

                return $col;
            })
            ->all();

        return [
            'has_table' => true,
            'total_active' => $totalActive,
            'unclaimed' => $unclaimed,
            'claimed' => $claimed,
            'ready_pickup' => $readyPickup,
            'items' => $items,
            'board_columns' => $boardColumns,
        ];
    }

    /**
     * Ambil ringkasan KPI, daftar List aktif, dan kolom Board dari skema ERD Final 7 tabel (`cucian`).
     *
     * @return array{
     *     has_table: bool,
     *     total_active: int,
     *     unclaimed: int,
     *     claimed: int,
     *     ready_pickup: int,
     *     items: Collection<int, array<string, mixed>>,
     *     board_columns: array<int, array<string, mixed>>
     * }
     */
    private function resolveCucianTableStats(string $search): array
    {
        $table = 'cucian';
        $pkCol = Schema::hasColumn($table, 'id_cucian') ? 'id_cucian' : 'id';
        $softDeleteCol = Schema::hasColumn($table, 'dihapus_pada')
            ? 'dihapus_pada'
            : (Schema::hasColumn($table, 'deleted_at') ? 'deleted_at' : null);
        $statusCol = Schema::hasColumn($table, 'status_cucian')
            ? 'status_cucian'
            : (Schema::hasColumn($table, 'status') ? 'status' : null);
        $notaCol = match (true) {
            Schema::hasColumn($table, 'no_nota') => 'no_nota',
            Schema::hasColumn($table, 'nomor_nota') => 'nomor_nota',
            Schema::hasColumn($table, 'kode_nota') => 'kode_nota',
            Schema::hasColumn($table, 'nota_code') => 'nota_code',
            default => null,
        };
        $customerCol = Schema::hasColumn($table, 'nama_pelanggan')
            ? 'nama_pelanggan'
            : (Schema::hasColumn($table, 'customer_name') ? 'customer_name' : null);
        $trackingCol = Schema::hasColumn($table, 'kode_lacak')
            ? 'kode_lacak'
            : (Schema::hasColumn($table, 'tracking_code') ? 'tracking_code' : null);
        $paymentCol = Schema::hasColumn($table, 'status_bayar')
            ? 'status_bayar'
            : (Schema::hasColumn($table, 'payment_status') ? 'payment_status' : null);

        $inProgressStatuses = ['diproses', 'Diproses', 'di_gudang', 'tersimpan', 'belum_diambil'];
        $readyStatuses = ['siap_diambil', 'Siap Diambil'];
        $activeStatuses = array_merge($inProgressStatuses, $readyStatuses);
        $claimedStatuses = ['sudah_diambil', 'Sudah Diambil', 'diambil', 'selesai'];

        $countBase = function () use ($table, $softDeleteCol) {
            $q = DB::table($table);
            if ($softDeleteCol !== null) {
                $q->whereNull($softDeleteCol);
            }

            return $q;
        };

        if ($statusCol !== null) {
            $inProgressCount = (int) $countBase()->whereIn($statusCol, $inProgressStatuses)->count();
            $readyPickup = (int) $countBase()->whereIn($statusCol, $readyStatuses)->count();
            $claimed = (int) $countBase()->whereIn($statusCol, $claimedStatuses)->count();
            $unclaimed = $inProgressCount + $readyPickup;
            $totalActive = $unclaimed;
        } else {
            $unclaimed = (int) $countBase()->count();
            $readyPickup = 0;
            $claimed = 0;
            $totalActive = $unclaimed;
        }

        $hasPenempatan = Schema::hasTable('penempatan_rak') && Schema::hasTable('rak');
        $prCucianFk = $hasPenempatan
            ? (Schema::hasColumn('penempatan_rak', 'id_cucian') ? 'id_cucian' : (Schema::hasColumn('penempatan_rak', 'cucian_id') ? 'cucian_id' : null))
            : null;
        $prRakFk = $hasPenempatan
            ? (Schema::hasColumn('penempatan_rak', 'id_rak') ? 'id_rak' : (Schema::hasColumn('penempatan_rak', 'rack_id') ? 'rack_id' : null))
            : null;
        $prKeluarCol = $hasPenempatan && Schema::hasColumn('penempatan_rak', 'keluar_rak_pada') ? 'keluar_rak_pada' : null;
        $rakPk = Schema::hasTable('rak') ? (Schema::hasColumn('rak', 'id_rak') ? 'id_rak' : 'id') : 'id';
        $rakCodeCol = Schema::hasTable('rak') ? (Schema::hasColumn('rak', 'kode_rak') ? 'kode_rak' : 'rack_code') : 'kode_rak';

        $buildBaseQuery = function () use ($table, $pkCol, $softDeleteCol, $hasPenempatan, $prCucianFk, $prRakFk, $prKeluarCol, $rakPk, $rakCodeCol, $search, $customerCol, $notaCol, $trackingCol) {
            $query = DB::table($table.' as c')->select('c.*');

            if ($softDeleteCol !== null) {
                $query->whereNull('c.'.$softDeleteCol);
            }

            if ($hasPenempatan && $prCucianFk !== null && $prRakFk !== null) {
                $query->leftJoin('penempatan_rak as pr', function ($join) use ($pkCol, $prCucianFk, $prKeluarCol): void {
                    $join->on('pr.'.$prCucianFk, '=', 'c.'.$pkCol);
                    if ($prKeluarCol !== null) {
                        $join->whereNull('pr.'.$prKeluarCol);
                    }
                })
                    ->leftJoin('rak as r', 'r.'.$rakPk, '=', 'pr.'.$prRakFk)
                    ->addSelect('r.'.$rakCodeCol.' as joined_rack_code');

                if (Schema::hasColumn('penempatan_rak', 'berat_kg')) {
                    $query->addSelect('pr.berat_kg as joined_placement_weight');
                }
            }

            if ($search !== '') {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($like, $customerCol, $notaCol, $trackingCol): void {
                    if ($customerCol !== null) {
                        $sub->orWhere('c.'.$customerCol, 'like', $like);
                    }
                    if ($notaCol !== null) {
                        $sub->orWhere('c.'.$notaCol, 'like', $like);
                    }
                    if ($trackingCol !== null) {
                        $sub->orWhere('c.'.$trackingCol, 'like', $like);
                    }
                });
            }

            return $query;
        };

        $listQuery = $buildBaseQuery();
        if ($search === '' && $statusCol !== null) {
            $listQuery->whereIn('c.'.$statusCol, $activeStatuses);
        }
        $listRaw = $listQuery->orderByDesc('c.'.$pkCol)->limit($search !== '' ? 8 : 6)->get();
        $boardRaw = $buildBaseQuery()->orderByDesc('c.'.$pkCol)->limit(18)->get();

        $allIds = $listRaw->merge($boardRaw)->pluck($pkCol)->filter()->unique()->values()->all();
        $detailSummaries = $this->loadDetailCucianSummaries($allIds);

        $mapCucianRow = function (object $row) use ($pkCol, $notaCol, $customerCol, $trackingCol, $statusCol, $paymentCol, $detailSummaries): array {
            $rowId = $row->{$pkCol} ?? null;
            $notaCode = $notaCol !== null ? (string) ($row->{$notaCol} ?? '-') : ('#'.($rowId ?? '-'));
            $rawTracking = $trackingCol !== null ? (string) ($row->{$trackingCol} ?? '') : '';
            $trackingCode = $rawTracking !== ''
                ? (str_starts_with(strtoupper($rawTracking), 'TRK-') ? $rawTracking : 'TRK-'.strtoupper($rawTracking))
                : 'TRK-'.str_pad((string) ($rowId ?? 0), 4, '0', STR_PAD_LEFT);

            $detailInfo = $rowId !== null ? ($detailSummaries[$rowId] ?? null) : null;
            $weightLabel = $detailInfo !== null
                ? $detailInfo['weight_label']
                : number_format((float) ($row->joined_placement_weight ?? ($row->berat_kg ?? ($row->total_berat_kg ?? 0))), 2).' Kg';

            $rawStatus = $statusCol !== null ? (string) ($row->{$statusCol} ?? 'diproses') : 'diproses';
            $statusMeta = $this->mapStatusMeta($rawStatus);
            $rawPayment = $paymentCol !== null ? ($row->{$paymentCol} ?? null) : null;

            $detailUrl = null;
            if ($rowId !== null) {
                if (Route::has('cucian.show')) {
                    $detailUrl = route('cucian.show', $rowId);
                } elseif (Route::has('laundries.show')) {
                    $detailUrl = route('laundries.show', $rowId);
                } elseif (Route::has('laundry-storages.show')) {
                    $detailUrl = route('laundry-storages.show', $rowId);
                } elseif (Route::has('laundry-items.show')) {
                    $detailUrl = route('laundry-items.show', $rowId);
                }
            }

            return [
                'nota_code' => $notaCode,
                'customer_name' => $customerCol !== null ? (string) ($row->{$customerCol} ?? 'Customer') : 'Customer',
                'tracking_code' => $trackingCode,
                'service_name' => $detailInfo['service_name'] ?? 'Laundry Service',
                'weight_label' => $weightLabel,
                'rack_code' => (string) ($row->joined_rack_code ?? '-'),
                'payment_label' => $this->mapPaymentLabel($rawPayment !== null ? (string) $rawPayment : null),
                'status_group' => $statusMeta['group'],
                'status_tone' => $statusMeta['tone'],
                'status_label' => $statusMeta['label'],
                'detail_url' => $detailUrl,
            ];
        };

        $items = $listRaw->map($mapCucianRow);
        $boardItems = $boardRaw->map($mapCucianRow);
        $grouped = $boardItems->groupBy('status_group');

        $boardColumns = collect($this->emptyBoardColumns())
            ->map(function (array $col) use ($grouped): array {
                $col['items'] = $grouped->get($col['key'], collect())->values();

                return $col;
            })
            ->all();

        return [
            'has_table' => true,
            'total_active' => $totalActive,
            'unclaimed' => $unclaimed,
            'claimed' => $claimed,
            'ready_pickup' => $readyPickup,
            'items' => $items,
            'board_columns' => $boardColumns,
        ];
    }

    /**
     * Ambil ringkasan layanan dan total kuantitas/berat dari `detail_cucian` + `layanan`.
     *
     * @param  array<int, int|string>  $cucianIds
     * @return array<int|string, array{service_name: string, unit_label: string, total_qty: float}>
     */
    private function loadDetailCucianSummaries(array $cucianIds): array
    {
        if ($cucianIds === [] || ! Schema::hasTable('detail_cucian') || ! Schema::hasTable('layanan')) {
            return [];
        }

        $dcCucianFk = Schema::hasColumn('detail_cucian', 'id_cucian')
            ? 'id_cucian'
            : (Schema::hasColumn('detail_cucian', 'cucian_id') ? 'cucian_id' : null);
        $dcLayananFk = Schema::hasColumn('detail_cucian', 'id_layanan')
            ? 'id_layanan'
            : (Schema::hasColumn('detail_cucian', 'layanan_id') ? 'layanan_id' : null);
        if ($dcCucianFk === null || $dcLayananFk === null) {
            return [];
        }

        $layananPk = Schema::hasColumn('layanan', 'id_layanan') ? 'id_layanan' : 'id';
        $layananNameCol = Schema::hasColumn('layanan', 'nama_layanan') ? 'nama_layanan' : 'name';
        $layananUnitCol = Schema::hasColumn('layanan', 'satuan')
            ? 'satuan'
            : (Schema::hasColumn('layanan', 'unit') ? 'unit' : null);
        $qtyCol = Schema::hasColumn('detail_cucian', 'jumlah')
            ? 'jumlah'
            : (Schema::hasColumn('detail_cucian', 'jumlah_layanan')
                ? 'jumlah_layanan'
                : (Schema::hasColumn('detail_cucian', 'qty')
                    ? 'qty'
                    : (Schema::hasColumn('detail_cucian', 'berat_kg') ? 'berat_kg' : null)));

        $query = DB::table('detail_cucian as dc')
            ->join('layanan as l', 'l.'.$layananPk, '=', 'dc.'.$dcLayananFk)
            ->whereIn('dc.'.$dcCucianFk, $cucianIds)
            ->select([
                'dc.'.$dcCucianFk.' as parent_id',
                'l.'.$layananNameCol.' as service_name',
            ]);

        if ($layananUnitCol !== null) {
            $query->addSelect('l.'.$layananUnitCol.' as service_unit');
        }
        if ($qtyCol !== null) {
            $query->addSelect('dc.'.$qtyCol.' as qty_value');
        }

        $rows = $query->get()->groupBy('parent_id');
        $summaries = [];

        foreach ($rows as $parentId => $group) {
            $first = $group->first();
            $primaryName = (string) ($first->service_name ?? 'Laundry Service');
            $extraCount = $group->count() - 1;
            $label = $extraCount > 0 ? $primaryName.' (+'.$extraCount.')' : $primaryName;

            $totalsByUnit = [];
            foreach ($group as $item) {
                $rawUnit = strtoupper((string) ($item->service_unit ?? 'Kg'));
                $unitLabel = match ($rawUnit) {
                    'PCS', 'SATUAN' => 'Pcs',
                    'M', 'METER' => 'm',
                    'TRIP' => 'Trip',
                    default => 'Kg',
                };
                $totalsByUnit[$unitLabel] = ($totalsByUnit[$unitLabel] ?? 0.0) + (float) ($item->qty_value ?? 0);
            }

            $parts = [];
            foreach ($totalsByUnit as $unitLabel => $qty) {
                $parts[] = number_format($qty, $unitLabel === 'Pcs' ? 0 : 2).' '.$unitLabel;
            }

            $summaries[$parentId] = [
                'service_name' => $label,
                'weight_label' => $parts !== [] ? implode(' · ', $parts) : '0.00 Kg',
            ];
        }

        return $summaries;
    }

    /**
     * Petakan nilai status transaksi internal menjadi grup Board, badge tone, dan label UI Inggris.
     *
     * @return array{group: string, tone: string, label: string}
     */
    private function mapStatusMeta(string $rawStatus): array
    {
        $normalized = strtolower(str_replace(' ', '_', trim($rawStatus)));

        return match (true) {
            in_array($normalized, ['sudah_diambil', 'diambil', 'selesai'], true) => [
                'group' => 'sudah_diambil',
                'tone' => 'success',
                'label' => 'Picked Up',
            ],
            $normalized === 'siap_diambil' => [
                'group' => 'siap_diambil',
                'tone' => 'success',
                'label' => 'Ready for Pickup',
            ],
            default => [
                'group' => 'diproses',
                'tone' => 'warning',
                'label' => 'Processing',
            ],
        };
    }

    /**
     * Petakan status pembayaran menjadi label tooltip (`Paid` / `Unpaid`) bila kolom tersedia.
     */
    private function mapPaymentLabel(?string $rawPayment): ?string
    {
        if ($rawPayment === null || trim($rawPayment) === '') {
            return null;
        }

        return match (strtolower(str_replace(' ', '_', trim($rawPayment)))) {
            'lunas', 'paid' => 'Paid',
            'belum_lunas', 'unpaid', 'belum_bayar' => 'Unpaid',
            default => null,
        };
    }

    /**
     * Definisi 3 kolom status operasional untuk Workspace Board.
     *
     * @return array<int, array<string, mixed>>
     */
    private function emptyBoardColumns(): array
    {
        return [
            [
                'key' => 'diproses',
                'label' => 'Processing',
                'dot' => 'dot-warning',
                'items' => collect(),
            ],
            [
                'key' => 'siap_diambil',
                'label' => 'Ready for Pickup',
                'dot' => 'dot-success',
                'items' => collect(),
            ],
            [
                'key' => 'sudah_diambil',
                'label' => 'Picked Up',
                'dot' => 'dot-success',
                'items' => collect(),
            ],
        ];
    }

    /**
     * Hitung pengajuan hapus yang menunggu persetujuan secara defensif.
     */
    private function resolvePendingDeletes(): int
    {
        if (Schema::hasTable('permintaan_hapus')) {
            $col = match (true) {
                Schema::hasColumn('permintaan_hapus', 'status_verifikasi') => 'status_verifikasi',
                Schema::hasColumn('permintaan_hapus', 'status_permintaan') => 'status_permintaan',
                Schema::hasColumn('permintaan_hapus', 'status') => 'status',
                default => null,
            };

            if ($col !== null) {
                return (int) DB::table('permintaan_hapus')
                    ->whereIn($col, ['menunggu', 'Menunggu Verifikasi', 'menunggu_verifikasi', 'pending'])
                    ->count();
            }

            return (int) DB::table('permintaan_hapus')->count();
        }

        if (! Schema::hasTable('delete_requests')) {
            return 0;
        }

        if (Schema::hasColumn('delete_requests', 'status')) {
            return (int) DB::table('delete_requests')->whereIn('status', ['pending', 'menunggu'])->count();
        }

        return (int) DB::table('delete_requests')->count();
    }

    /**
     * Ambil daftar rak, agregasi kapasitas gudang, dan jumlah rak berbeban tinggi secara defensif.
     *
     * @return array{has_table: bool, high_load_racks: int, capacity: array<string, int|float>, racks: Collection<int, array<string, mixed>>}
     */
    private function resolveRacksAndCapacity(): array
    {
        if (Schema::hasTable('rak')) {
            return $this->resolveRakTableCapacity();
        }

        if (! Schema::hasTable('racks')) {
            $fallbackRacks = collect(['RAK-01', 'RAK-02', 'RAK-03', 'RAK-04', 'RAK-05', 'RAK-06'])
                ->map(fn (string $code): array => [
                    'rack_code' => $code,
                    'name' => $code,
                    'current_load_kg' => 0.0,
                    'max_capacity_kg' => 0.0,
                    'percentage' => 0,
                    'status' => 'kosong',
                ]);

            return [
                'has_table' => false,
                'high_load_racks' => 0,
                'capacity' => [
                    'current_load_kg' => 0.0,
                    'max_capacity_kg' => 0.0,
                    'percentage' => 0,
                    'rack_count' => 0,
                ],
                'racks' => $fallbackRacks,
            ];
        }

        $allRacks = DB::table('racks')->orderBy('rack_code')->get();
        $totalLoad = (float) $allRacks->sum(fn (object $r): float => (float) ($r->current_load_kg ?? 0));
        $totalMax = (float) $allRacks->sum(fn (object $r): float => (float) ($r->max_capacity_kg ?? 0));
        $totalPercentage = $totalMax > 0
            ? (int) min(100, round(($totalLoad / $totalMax) * 100))
            : 0;

        $highLoadRacks = $allRacks->filter(function (object $rack): bool {
            $load = (float) ($rack->current_load_kg ?? 0);
            $max = (float) ($rack->max_capacity_kg ?? 0);
            $pct = $max > 0 ? ($load / $max) * 100 : 0;

            return $pct > 80 || ($rack->status ?? '') === 'penuh';
        })->count();

        $mappedRacks = $allRacks->take(6)->map(function (object $rack): array {
            $load = (float) ($rack->current_load_kg ?? 0);
            $max = (float) ($rack->max_capacity_kg ?? 0);
            $pct = $max > 0 ? (int) min(100, max(0, round(($load / $max) * 100))) : 0;

            return [
                'rack_code' => (string) ($rack->rack_code ?? 'RAK'),
                'name' => (string) ($rack->name ?? ($rack->rack_code ?? 'Storage Rack')),
                'current_load_kg' => $load,
                'max_capacity_kg' => $max,
                'percentage' => $pct,
                'status' => (string) ($rack->status ?? 'tersedia'),
            ];
        });

        return [
            'has_table' => true,
            'high_load_racks' => $highLoadRacks,
            'capacity' => [
                'current_load_kg' => round($totalLoad, 2),
                'max_capacity_kg' => round($totalMax, 2),
                'percentage' => $totalPercentage,
                'rack_count' => $allRacks->count(),
            ],
            'racks' => $mappedRacks,
        ];
    }

    /**
     * Hitung beban aktif tiap rak dari tabel `rak` + `penempatan_rak` (`keluar_rak_pada IS NULL`).
     *
     * @return array{has_table: bool, high_load_racks: int, capacity: array<string, int|float>, racks: Collection<int, array<string, mixed>>}
     */
    private function resolveRakTableCapacity(): array
    {
        $pkCol = Schema::hasColumn('rak', 'id_rak') ? 'id_rak' : 'id';
        $codeCol = Schema::hasColumn('rak', 'kode_rak') ? 'kode_rak' : 'rack_code';
        $nameCol = Schema::hasColumn('rak', 'nama_rak') ? 'nama_rak' : (Schema::hasColumn('rak', 'name') ? 'name' : $codeCol);
        $capCol = Schema::hasColumn('rak', 'kapasitas_kg') ? 'kapasitas_kg' : 'max_capacity_kg';
        $loadFallbackCol = Schema::hasColumn('rak', 'beban_saat_ini_kg')
            ? 'beban_saat_ini_kg'
            : (Schema::hasColumn('rak', 'current_load_kg') ? 'current_load_kg' : null);

        $allRacks = DB::table('rak')
            ->when(Schema::hasColumn('rak', 'aktif'), fn ($q) => $q->where('aktif', true))
            ->orderBy($codeCol)
            ->get();

        $activeLoadsByRack = [];
        if (Schema::hasTable('penempatan_rak')) {
            $prRakFk = Schema::hasColumn('penempatan_rak', 'id_rak')
                ? 'id_rak'
                : (Schema::hasColumn('penempatan_rak', 'rack_id') ? 'rack_id' : null);
            $prWeightCol = Schema::hasColumn('penempatan_rak', 'berat_kg')
                ? 'berat_kg'
                : (Schema::hasColumn('penempatan_rak', 'weight_kg') ? 'weight_kg' : null);

            if ($prRakFk !== null && $prWeightCol !== null) {
                $loadQuery = DB::table('penempatan_rak as pr')
                    ->selectRaw('pr.'.$prRakFk.' as rak_id, SUM(pr.'.$prWeightCol.') as total_load');

                if (Schema::hasColumn('penempatan_rak', 'keluar_rak_pada')) {
                    $loadQuery->whereNull('pr.keluar_rak_pada');
                }

                if (Schema::hasTable('cucian') && Schema::hasColumn('cucian', 'dihapus_pada')) {
                    $prCucianFk = Schema::hasColumn('penempatan_rak', 'id_cucian')
                        ? 'id_cucian'
                        : (Schema::hasColumn('penempatan_rak', 'cucian_id') ? 'cucian_id' : null);
                    $cucianPk = Schema::hasColumn('cucian', 'id_cucian') ? 'id_cucian' : 'id';
                    if ($prCucianFk !== null) {
                        $loadQuery->leftJoin('cucian as c', 'c.'.$cucianPk, '=', 'pr.'.$prCucianFk)
                            ->whereNull('c.dihapus_pada');
                    }
                }

                foreach ($loadQuery->groupBy('pr.'.$prRakFk)->get() as $row) {
                    $activeLoadsByRack[$row->rak_id] = (float) ($row->total_load ?? 0);
                }
            }
        }

        $normalized = $allRacks->map(function (object $rack) use ($pkCol, $codeCol, $nameCol, $capCol, $loadFallbackCol, $activeLoadsByRack): array {
            $id = $rack->{$pkCol} ?? null;
            $load = ($id !== null && array_key_exists($id, $activeLoadsByRack))
                ? (float) $activeLoadsByRack[$id]
                : ($loadFallbackCol !== null ? (float) ($rack->{$loadFallbackCol} ?? 0) : 0.0);
            $max = (float) ($rack->{$capCol} ?? 0);
            $pct = $max > 0 ? (int) min(100, max(0, round(($load / $max) * 100))) : 0;

            return [
                'rack_code' => (string) ($rack->{$codeCol} ?? 'RAK'),
                'name' => (string) ($rack->{$nameCol} ?? ($rack->{$codeCol} ?? 'Storage Rack')),
                'current_load_kg' => round($load, 2),
                'max_capacity_kg' => round($max, 2),
                'percentage' => $pct,
                'status' => $pct >= 100 ? 'penuh' : ($pct === 0 ? 'kosong' : 'tersedia'),
            ];
        });

        $totalLoad = (float) $normalized->sum('current_load_kg');
        $totalMax = (float) $normalized->sum('max_capacity_kg');
        $totalPercentage = $totalMax > 0 ? (int) min(100, round(($totalLoad / $totalMax) * 100)) : 0;
        $highLoadRacks = $normalized->filter(fn (array $r): bool => $r['percentage'] > 80 || $r['status'] === 'penuh')->count();

        return [
            'has_table' => true,
            'high_load_racks' => $highLoadRacks,
            'capacity' => [
                'current_load_kg' => round($totalLoad, 2),
                'max_capacity_kg' => round($totalMax, 2),
                'percentage' => $totalPercentage,
                'rack_count' => $normalized->count(),
            ],
            'racks' => $normalized->values(),
        ];
    }

    /**
     * Susun tombol aksi cepat pada kartu Ringkasan Gudang sesuai peran.
     *
     * @return array<int, array{label: string, url: string, variant: string, enabled: bool}>
     */
    private function buildQuickActions(User $user): array
    {
        $firstUrl = function (array $names): string {
            foreach ($names as $name) {
                if (Route::has($name)) {
                    return route($name);
                }
            }

            return '#';
        };

        $actions = [];

        if ($user->isManajemenGudang()) {
            $placeUrl = $firstUrl(['storages.index', 'racks.index']);
            $actions[] = [
                'label' => 'Place to Rack',
                'url' => $placeUrl,
                'variant' => 'primary',
                'enabled' => $placeUrl !== '#',
            ];
        } else {
            $inputUrl = $firstUrl([
                'cucian.create',
                'laundries.create',
                'laundry-storages.create',
                'laundry-items.create',
                'cucian.index',
                'laundries.index',
                'laundry-storages.index',
                'laundry-items.index',
            ]);
            $actions[] = [
                'label' => '+ Add Laundry',
                'url' => $inputUrl,
                'variant' => 'primary',
                'enabled' => $inputUrl !== '#',
            ];
        }

        $publicUrl = $firstUrl(['cek-cucian', 'public.tracking']);
        $actions[] = [
            'label' => 'Track Code',
            'url' => $publicUrl,
            'variant' => 'secondary',
            'enabled' => $publicUrl !== '#',
        ];

        if ($user->hasRole(User::ROLE_PEMILIK, User::ROLE_MANAJEMEN_GUDANG)) {
            $approvalUrl = $firstUrl(['edit-approvals.index', 'persetujuan-hapus.index', 'deletions.index', 'delete-requests.index']);
            $actions[] = [
                'label' => 'Edit Approvals',
                'url' => $approvalUrl,
                'variant' => 'secondary',
                'enabled' => $approvalUrl !== '#',
            ];
        }

        if ($user->isPemilik()) {
            $usersUrl = $firstUrl(['users.index', 'akun.index']);
            $actions[] = [
                'label' => 'Manage Staff',
                'url' => $usersUrl,
                'variant' => 'secondary',
                'enabled' => $usersUrl !== '#',
            ];
        }

        return $actions;
    }

    /**
     * Bangun dataset grafik penjualan mingguan (8 minggu) dan bulanan (6 bulan) secara defensif.
     *
     * @return array<string, array<string, mixed>>
     */
    private function resolveSalesChart(): array
    {
        $now = now();
        $weekBuckets = [];
        for ($i = 7; $i >= 0; $i--) {
            $start = $now->copy()->startOfWeek()->subWeeks($i);
            $end = $start->copy()->endOfWeek();
            $key = $start->format('Y-m-d');
            $weekBuckets[$key] = [
                'key' => $key,
                'label' => $start->format('d M'),
                'range_label' => $start->format('d M').' – '.$end->format('d M'),
                'start' => $start,
                'end' => $end,
                'paid_revenue' => 0.0,
                'total_billed' => 0.0,
                'transactions' => 0,
                'paid_count' => 0,
            ];
        }

        $monthBuckets = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = $now->copy()->startOfMonth()->subMonths($i);
            $end = $start->copy()->endOfMonth();
            $key = $start->format('Y-m');
            $monthBuckets[$key] = [
                'key' => $key,
                'label' => $start->format('M y'),
                'range_label' => $start->format('F Y'),
                'start' => $start,
                'end' => $end,
                'paid_revenue' => 0.0,
                'total_billed' => 0.0,
                'transactions' => 0,
                'paid_count' => 0,
            ];
        }

        if (Schema::hasTable('cucian')) {
            $pkCol = Schema::hasColumn('cucian', 'id_cucian') ? 'id_cucian' : 'id';
            $dateCol = Schema::hasColumn('cucian', 'tanggal_masuk')
                ? 'tanggal_masuk'
                : (Schema::hasColumn('cucian', 'created_at') ? 'created_at' : null);
            $hasPaidAmount = Schema::hasColumn('cucian', 'jumlah_bayar');
            $hasPaymentStatus = Schema::hasColumn('cucian', 'status_bayar');

            if ($dateCol !== null) {
                $earliest = min(
                    reset($weekBuckets)['start'],
                    reset($monthBuckets)['start']
                );

                $rows = DB::table('cucian')
                    ->when(Schema::hasColumn('cucian', 'dihapus_pada'), fn ($q) => $q->whereNull('dihapus_pada'))
                    ->where($dateCol, '>=', $earliest)
                    ->where($dateCol, '<=', $now->copy()->endOfDay())
                    ->select(array_values(array_filter([
                        $pkCol.' as pk',
                        $dateCol.' as tx_date',
                        $hasPaymentStatus ? 'status_bayar' : null,
                        $hasPaidAmount ? 'jumlah_bayar' : null,
                    ])))
                    ->get();

                $billedByReceipt = [];
                if (
                    $rows->isNotEmpty()
                    && Schema::hasTable('detail_cucian')
                    && Schema::hasColumn('detail_cucian', 'tarif_saat_transaksi')
                ) {
                    $dcFk = Schema::hasColumn('detail_cucian', 'id_cucian') ? 'id_cucian' : 'cucian_id';
                    $qtyCol = Schema::hasColumn('detail_cucian', 'jumlah') ? 'jumlah' : 'jumlah_layanan';
                    $ids = $rows->pluck('pk')->all();
                    foreach (DB::table('detail_cucian')->whereIn($dcFk, $ids)->get() as $d) {
                        $rid = $d->{$dcFk};
                        $billedByReceipt[$rid] = ($billedByReceipt[$rid] ?? 0.0)
                            + DetailCucian::calculateSubtotal($d->{$qtyCol} ?? 0, $d->tarif_saat_transaksi ?? 0);
                    }
                }

                foreach ($rows as $row) {
                    if (empty($row->tx_date)) {
                        continue;
                    }
                    $txDate = Carbon::parse($row->tx_date);
                    $isPaid = $hasPaymentStatus && in_array(strtolower(trim((string) $row->status_bayar)), ['lunas', 'paid'], true);
                    $billed = round((float) ($billedByReceipt[$row->pk] ?? ($hasPaidAmount ? $row->jumlah_bayar : 0)), 2);
                    $paid = $isPaid ? round((float) ($hasPaidAmount ? ($row->jumlah_bayar ?? $billed) : $billed), 2) : 0.0;

                    $wKey = $txDate->copy()->startOfWeek()->format('Y-m-d');
                    if (isset($weekBuckets[$wKey])) {
                        $weekBuckets[$wKey]['transactions']++;
                        $weekBuckets[$wKey]['total_billed'] += $billed;
                        if ($isPaid) {
                            $weekBuckets[$wKey]['paid_count']++;
                            $weekBuckets[$wKey]['paid_revenue'] += $paid;
                        }
                    }

                    $mKey = $txDate->format('Y-m');
                    if (isset($monthBuckets[$mKey])) {
                        $monthBuckets[$mKey]['transactions']++;
                        $monthBuckets[$mKey]['total_billed'] += $billed;
                        if ($isPaid) {
                            $monthBuckets[$mKey]['paid_count']++;
                            $monthBuckets[$mKey]['paid_revenue'] += $paid;
                        }
                    }
                }
            }
        }

        $finalize = function (array $buckets): array {
            $points = [];
            $maxRevenue = 0.0;
            $maxTransactions = 0;
            $totalPaid = 0.0;
            $totalBilled = 0.0;
            $totalTx = 0;
            $paidCount = 0;

            foreach ($buckets as $b) {
                $paid = round($b['paid_revenue'], 2);
                $billed = round($b['total_billed'], 2);
                $maxRevenue = max($maxRevenue, $paid, $billed);
                $maxTransactions = max($maxTransactions, $b['transactions']);
                $totalPaid += $paid;
                $totalBilled += $billed;
                $totalTx += $b['transactions'];
                $paidCount += $b['paid_count'];
            }

            foreach ($buckets as $b) {
                $paid = round($b['paid_revenue'], 2);
                $billed = round($b['total_billed'], 2);
                $points[] = [
                    'key' => $b['key'],
                    'label' => $b['label'],
                    'range_label' => $b['range_label'],
                    'paid_revenue' => $paid,
                    'total_billed' => $billed,
                    'transactions' => $b['transactions'],
                    'paid_count' => $b['paid_count'],
                    'paid_pct' => $maxRevenue > 0 && $paid > 0 ? max(6, (int) round(($paid / $maxRevenue) * 100)) : 0,
                    'billed_pct' => $maxRevenue > 0 && $billed > 0 ? max(6, (int) round(($billed / $maxRevenue) * 100)) : 0,
                ];
            }

            return [
                'points' => $points,
                'max_revenue' => round($maxRevenue, 2),
                'max_transactions' => $maxTransactions,
                'total_paid_revenue' => round($totalPaid, 2),
                'total_billed' => round($totalBilled, 2),
                'total_transactions' => $totalTx,
                'paid_count' => $paidCount,
            ];
        };

        return [
            'week' => $finalize($weekBuckets),
            'month' => $finalize($monthBuckets),
        ];
    }

    /**
     * Subjudul konteks peran pada Dashboard Bento Grid.
     */
    private function resolveRoleHeadline(User $user): array
    {
        return match ($user->role) {
            User::ROLE_PEMILIK => [
                'eyebrow' => 'Warehouse Overview · Owner',
                'title' => 'Rak Boim Dashboard',
                'description' => 'Monitor rack loads, sales trends, ready pickups, pending edit appeals, and staff accounts.',
            ],
            User::ROLE_MANAJEMEN_GUDANG => [
                'eyebrow' => 'Warehouse Overview · Manager',
                'title' => 'Warehouse Operations Control',
                'description' => 'Manage rack capacities, place laundry into racks for pickup, and verify Cashier edit appeals.',
            ],
            default => [
                'eyebrow' => 'Warehouse Overview · Cashier',
                'title' => 'Cashier Operations Desk',
                'description' => 'Log incoming laundry, collect payments, verify ready pickups, and submit receipt edit appeals.',
            ],
        };
    }
}
