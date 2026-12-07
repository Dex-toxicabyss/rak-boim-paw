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
            'quickActions' => $this->buildQuickActions($user),
            'roleHeadline' => $this->resolveRoleHeadline($user),
        ]);
    }

    /**
     * Ambil ringkasan KPI & daftar cucian aktif secara defensif tanpa memaksa tabel tim lain.
     *
     * @return array{has_table: bool, total_active: int, unclaimed: int, claimed: int, items: Collection<int, array<string, mixed>>}
     */
    private function resolveLaundryStats(string $search): array
    {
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
                'items' => collect(),
            ];
        }

        $statusCol = Schema::hasColumn($table, 'status')
            ? 'status'
            : (Schema::hasColumn($table, 'storage_status') ? 'storage_status' : null);

        $activeStatuses = ['di_gudang', 'tersimpan', 'siap_diambil'];
        $claimedStatuses = ['diambil', 'selesai'];

        if ($statusCol !== null) {
            $unclaimed = (int) DB::table($table)->whereIn($statusCol, $activeStatuses)->count();
            $claimed = (int) DB::table($table)->whereIn($statusCol, $claimedStatuses)->count();
            $totalActive = $unclaimed;
        } else {
            $unclaimed = (int) DB::table($table)->count();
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

        $query = DB::table($table . ' as li')->select('li.*');

        if ($hasRacks && Schema::hasColumn('racks', 'rack_code')) {
            $query->leftJoin('racks as r', 'r.id', '=', 'li.rack_id')
                ->addSelect('r.rack_code as joined_rack_code');
        }

        if ($serviceTable !== null) {
            $query->leftJoin($serviceTable['table'] . ' as s', 's.id', '=', 'li.' . $serviceTable['fk'])
                ->addSelect('s.' . $serviceTable['name'] . ' as joined_service_name');
            if (Schema::hasColumn($serviceTable['table'], $serviceTable['unit'])) {
                $query->addSelect('s.' . $serviceTable['unit'] . ' as joined_service_unit');
            }
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($sub) use ($table, $like, $notaCol, $trackingCol): void {
                if (Schema::hasColumn($table, 'customer_name')) {
                    $sub->orWhere('li.customer_name', 'like', $like);
                }
                if ($notaCol !== null) {
                    $sub->orWhere('li.' . $notaCol, 'like', $like);
                }
                if ($trackingCol !== null) {
                    $sub->orWhere('li.' . $trackingCol, 'like', $like);
                }
            });
        } elseif ($statusCol !== null) {
            $query->whereIn('li.' . $statusCol, $activeStatuses);
        }

        $rows = $query->orderByDesc('li.id')->limit(6)->get();

        $items = $rows->map(function (object $row) use ($notaCol, $trackingCol, $weightCol, $statusCol): array {
            $notaCode = $notaCol !== null ? (string) ($row->{$notaCol} ?? '-') : ('#' . ($row->id ?? '-'));
            $rawTracking = $trackingCol !== null ? (string) ($row->{$trackingCol} ?? '') : '';
            $trackingCode = $rawTracking !== ''
                ? (str_starts_with(strtoupper($rawTracking), 'TRK-') ? $rawTracking : 'TRK-' . strtoupper($rawTracking))
                : 'TRK-' . str_pad((string) ($row->id ?? 0), 4, '0', STR_PAD_LEFT);

            $unit = strtoupper((string) ($row->joined_service_unit ?? 'Kg'));
            $unitLabel = $unit === 'PCS' ? 'Pcs' : 'Kg';
            $weightVal = $weightCol !== null ? (float) ($row->{$weightCol} ?? 0) : 0.0;

            $rawStatus = $statusCol !== null ? (string) ($row->{$statusCol} ?? 'di_gudang') : 'di_gudang';
            $isClaimed = in_array($rawStatus, ['diambil', 'selesai'], true);

            return [
                'nota_code' => $notaCode,
                'customer_name' => (string) ($row->customer_name ?? 'Pelanggan'),
                'tracking_code' => $trackingCode,
                'service_name' => (string) ($row->joined_service_name ?? 'Layanan Laundry'),
                'weight_label' => number_format($weightVal, $unitLabel === 'Pcs' ? 0 : 2) . ' ' . $unitLabel,
                'rack_code' => (string) ($row->joined_rack_code ?? '-'),
                'status_tone' => $isClaimed ? 'success' : 'warning',
                'status_label' => match ($rawStatus) {
                    'diambil', 'selesai' => 'Sudah Diambil',
                    'siap_diambil' => 'Siap Diambil',
                    default => 'Belum Diambil',
                },
            ];
        });

        return [
            'has_table' => true,
            'total_active' => $totalActive,
            'unclaimed' => $unclaimed,
            'claimed' => $claimed,
            'items' => $items,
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
     * Ambil daftar rak dan agregasi kapasitas gudang secara defensif.
     *
     * @return array{has_table: bool, capacity: array<string, int|float>, racks: Collection<int, array<string, mixed>>}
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

        $mappedRacks = $allRacks->take(6)->map(function (object $rack): array {
            $load = (float) ($rack->current_load_kg ?? 0);
            $max = (float) ($rack->max_capacity_kg ?? 0);
            $pct = $max > 0 ? (int) min(100, max(0, round(($load / $max) * 100))) : 0;

            return [
                'rack_code' => (string) ($rack->rack_code ?? 'RAK'),
                'name' => (string) ($rack->name ?? ($rack->rack_code ?? 'Rak Gudang')),
                'current_load_kg' => $load,
                'max_capacity_kg' => $max,
                'percentage' => $pct,
                'status' => (string) ($rack->status ?? 'tersedia'),
            ];
        });

        return [
            'has_table' => true,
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
            'label' => '+ Input Cucian',
            'url' => $inputUrl,
            'variant' => 'primary',
            'enabled' => $inputUrl !== '#',
        ];

        $publicUrl = $firstUrl(['public.tracking', 'cek-cucian']);
        $actions[] = [
            'label' => 'Cek Kode Lacak',
            'url' => $publicUrl,
            'variant' => 'secondary',
            'enabled' => $publicUrl !== '#',
        ];

        if ($user->hasRole(User::ROLE_PEMILIK, User::ROLE_MANAJEMEN_GUDANG)) {
            $approvalUrl = $firstUrl(['delete-requests.index']);
            $actions[] = [
                'label' => 'Persetujuan Hapus',
                'url' => $approvalUrl,
                'variant' => 'secondary',
                'enabled' => $approvalUrl !== '#',
            ];
        }

        if ($user->isPemilik()) {
            $usersUrl = $firstUrl(['users.index']);
            $actions[] = [
                'label' => 'Kelola Akun Staf',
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
                'eyebrow' => 'Ringkasan Gudang · Pemilik',
                'title' => 'Dashboard Rak Boim',
                'description' => 'Pantau beban 6 rak, cucian belum diambil, antrean persetujuan hapus, dan manajemen akun staf.',
            ],
            User::ROLE_MANAJEMEN_GUDANG => [
                'eyebrow' => 'Ringkasan Gudang · Manajemen',
                'title' => 'Kontrol Operasional Gudang',
                'description' => 'Kelola kapasitas slot rak, perpindahan barang antar rak, dan verifikasi pengajuan hapus dari Kasir.',
            ],
            default => [
                'eyebrow' => 'Ringkasan Gudang · Kasir',
                'title' => 'Meja Operasional Kasir',
                'description' => 'Catat cucian masuk ke rak yang tersedia, perbarui status pengambilan, dan pantau kode lacak nota.',
            ],
        };
    }
}
