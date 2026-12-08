<?php

namespace App\Http\Controllers;

use App\Models\User;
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
        $search = trim((string) $request->query('q', ''));

        $laundryStats = $this->resolveLaundryStats($search);
        $rackSummary = $this->resolveRacksAndCapacity();
        $pendingDeletes = $this->resolvePendingDeletes();

        $kpis = [
            'total_active' => $laundryStats['total_active'],
            'unclaimed' => $laundryStats['unclaimed'],
            'claimed' => $laundryStats['claimed'],
            'pending_delete' => $pendingDeletes,
        ];

        return view('dashboard', [
            'user' => $user,
            'search' => $search,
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
                'pending_delete' => $pendingDeletes,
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

        $statusCol = Schema::hasColumn($table, 'status')
            ? 'status'
            : (Schema::hasColumn($table, 'storage_status') ? 'storage_status' : null);

        $inProgressStatuses = ['di_gudang', 'tersimpan', 'diproses', 'belum_diambil'];
        $readyStatuses = ['siap_diambil'];
        $activeStatuses = array_merge($inProgressStatuses, $readyStatuses);
        $claimedStatuses = ['diambil', 'selesai'];

        if ($statusCol !== null) {
            $inProgressCount = (int) DB::table($table)->whereIn($statusCol, $inProgressStatuses)->count();
            $readyPickup = (int) DB::table($table)->whereIn($statusCol, $readyStatuses)->count();
            $claimed = (int) DB::table($table)->whereIn($statusCol, $claimedStatuses)->count();
            $unclaimed = $inProgressCount + $readyPickup;
            $totalActive = $unclaimed;
        } else {
            $unclaimed = (int) DB::table($table)->count();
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

        $buildBaseQuery = function () use ($table, $hasRacks, $serviceTable, $search, $notaCol, $trackingCol) {
            $query = DB::table($table.' as li')->select('li.*');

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

        $mapRow = function (object $row) use ($notaCol, $trackingCol, $weightCol, $statusCol, $claimedStatuses): array {
            $notaCode = $notaCol !== null ? (string) ($row->{$notaCol} ?? '-') : ('#'.($row->id ?? '-'));
            $rawTracking = $trackingCol !== null ? (string) ($row->{$trackingCol} ?? '') : '';
            $trackingCode = $rawTracking !== ''
                ? (str_starts_with(strtoupper($rawTracking), 'TRK-') ? $rawTracking : 'TRK-'.strtoupper($rawTracking))
                : 'TRK-'.str_pad((string) ($row->id ?? 0), 4, '0', STR_PAD_LEFT);

            $unit = strtoupper((string) ($row->joined_service_unit ?? 'Kg'));
            $unitLabel = $unit === 'PCS' ? 'Pcs' : 'Kg';
            $weightVal = $weightCol !== null ? (float) ($row->{$weightCol} ?? 0) : 0.0;

            $rawStatus = $statusCol !== null ? (string) ($row->{$statusCol} ?? 'di_gudang') : 'di_gudang';
            $statusGroup = match (true) {
                in_array($rawStatus, $claimedStatuses, true) => 'sudah_diambil',
                $rawStatus === 'siap_diambil' => 'siap_diambil',
                default => 'diproses',
            };

            $detailUrl = null;
            if (isset($row->id)) {
                if (Route::has('laundry-storages.show')) {
                    $detailUrl = route('laundry-storages.show', $row->id);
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
                'status_group' => $statusGroup,
                'status_tone' => $statusGroup === 'diproses' ? 'warning' : 'success',
                'status_label' => match ($statusGroup) {
                    'sudah_diambil' => 'Picked Up',
                    'siap_diambil' => 'Ready for Pickup',
                    default => 'In Progress',
                },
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
     * Definisi 3 kolom status operasional untuk Workspace Board.
     *
     * @return array<int, array<string, mixed>>
     */
    private function emptyBoardColumns(): array
    {
        return [
            [
                'key' => 'diproses',
                'label' => 'In Progress',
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
        if (! Schema::hasTable('delete_requests')) {
            return 0;
        }

        if (Schema::hasColumn('delete_requests', 'status')) {
            return (int) DB::table('delete_requests')->where('status', 'pending')->count();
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
                'name' => (string) ($rack->name ?? ($rack->rack_code ?? 'Warehouse Rack')),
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

        $inputUrl = $firstUrl(['laundry-storages.create', 'laundry-items.create', 'laundry-storages.index', 'laundry-items.index']);
        $actions[] = [
            'label' => '+ Add Laundry',
            'url' => $inputUrl,
            'variant' => 'primary',
            'enabled' => $inputUrl !== '#',
        ];

        $publicUrl = $firstUrl(['public.tracking', 'cek-cucian']);
        $actions[] = [
            'label' => 'Check Tracking Code',
            'url' => $publicUrl,
            'variant' => 'secondary',
            'enabled' => $publicUrl !== '#',
        ];

        if ($user->hasRole(User::ROLE_PEMILIK, User::ROLE_MANAJEMEN_GUDANG)) {
            $approvalUrl = $firstUrl(['delete-requests.index']);
            $actions[] = [
                'label' => 'Delete Approvals',
                'url' => $approvalUrl,
                'variant' => 'secondary',
                'enabled' => $approvalUrl !== '#',
            ];
        }

        if ($user->isPemilik()) {
            $usersUrl = $firstUrl(['users.index']);
            $actions[] = [
                'label' => 'Manage Staff Accounts',
                'url' => $usersUrl,
                'variant' => 'secondary',
                'enabled' => $usersUrl !== '#',
            ];
        }

        return $actions;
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
                'description' => 'Monitor 6 rack loads, unclaimed laundry, delete approval queue, and staff account management.',
            ],
            User::ROLE_MANAJEMEN_GUDANG => [
                'eyebrow' => 'Warehouse Overview · Manager',
                'title' => 'Warehouse Operations Control',
                'description' => 'Manage rack slot capacity, transfer items between racks, and review delete requests from Cashiers.',
            ],
            default => [
                'eyebrow' => 'Warehouse Overview · Cashier',
                'title' => 'Cashier Operations Desk',
                'description' => 'Log incoming laundry onto available racks, update pickup statuses, and track receipt codes.',
            ],
        };
    }
}
