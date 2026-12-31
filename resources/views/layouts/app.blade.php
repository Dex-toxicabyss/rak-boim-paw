<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — Rak Boim')</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script>
        try {
            var storedSidebar = window.localStorage.getItem('rakboim_sidebar_expanded');
            if (storedSidebar === 'true' || storedSidebar === '1') {
                document.documentElement.classList.add('sidebar-expanded');
            }
        } catch (e) {}
    </script>
    @fonts

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
@php
    $user = auth()->user();
    $role = $user?->role ?? 'kasir';
    $roleBadge = $user?->roleLabel() ?? match ($role) {
        'pemilik' => 'Owner',
        'manajemen_gudang', 'manajemen' => 'Warehouse Manager',
        default => 'Cashier',
    };
    $roleCompact = match ($role) {
        'pemilik' => 'Owner',
        'manajemen_gudang', 'manajemen' => 'Warehouse',
        default => 'Cashier',
    };

    $firstRoute = function (array $candidates): string {
        foreach ($candidates as $name) {
            if (\Illuminate\Support\Facades\Route::has($name)) {
                return route($name);
            }
        }
        return '#';
    };

    $dashboardUrl = $firstRoute(['dashboard']);
    $gudangUrl = $firstRoute(['cucian.index', 'laundries.index', 'laundry-storages.index', 'laundry-items.index', 'laundry.index']);
    $racksUrl = $firstRoute(['rak.index', 'racks.index']);
    $historyUrl = $firstRoute(['histori.index', 'storages.index', 'storage-logs.index', 'storage-history.index']);
    $deleteReqUrl = $firstRoute(['edit-approvals.index', 'persetujuan-hapus.index', 'deletions.index', 'delete-requests.index']);
    $servicesUrl = $firstRoute(['layanan.index', 'service-categories.index', 'services.index']);
    $usersUrl = $firstRoute(['users.index', 'akun.index']);
    $reportsUrl = $firstRoute(['laporan.index', 'reports.index', 'storage-logs.index', 'storages.index']);
    $logoutUrl = $firstRoute(['logout']);

    $pendingDeleteCount = isset($sidebarPantauan['pending_delete'])
        ? (int) $sidebarPantauan['pending_delete']
        : (
            isset($kpis['pending_delete'])
            ? (int) $kpis['pending_delete']
            : (function (): int {
                $tbl = match (true) {
                    \Illuminate\Support\Facades\Schema::hasTable('permintaan_hapus') => 'permintaan_hapus',
                    \Illuminate\Support\Facades\Schema::hasTable('delete_requests') => 'delete_requests',
                    default => null,
                };
                if ($tbl === null) {
                    return 0;
                }
                $col = match (true) {
                    \Illuminate\Support\Facades\Schema::hasColumn($tbl, 'status_verifikasi') => 'status_verifikasi',
                    \Illuminate\Support\Facades\Schema::hasColumn($tbl, 'status_permintaan') => 'status_permintaan',
                    \Illuminate\Support\Facades\Schema::hasColumn($tbl, 'status') => 'status',
                    default => null,
                };

                return $col !== null
                    ? (int) \Illuminate\Support\Facades\DB::table($tbl)->whereIn($col, ['menunggu', 'Menunggu Verifikasi', 'menunggu_verifikasi', 'pending'])->count()
                    : (int) \Illuminate\Support\Facades\DB::table($tbl)->count();
            })()
        );

    $readyPickupCount = isset($sidebarPantauan['ready_pickup'])
        ? (int) $sidebarPantauan['ready_pickup']
        : (function (): int {
            $tbl = match (true) {
                \Illuminate\Support\Facades\Schema::hasTable('cucian') => 'cucian',
                \Illuminate\Support\Facades\Schema::hasTable('laundry_items') => 'laundry_items',
                \Illuminate\Support\Facades\Schema::hasTable('laundry_storages') => 'laundry_storages',
                default => null,
            };
            if ($tbl === null) {
                return 0;
            }
            $col = \Illuminate\Support\Facades\Schema::hasColumn($tbl, 'status_cucian')
                ? 'status_cucian'
                : (
                    \Illuminate\Support\Facades\Schema::hasColumn($tbl, 'status')
                    ? 'status'
                    : (\Illuminate\Support\Facades\Schema::hasColumn($tbl, 'storage_status') ? 'storage_status' : null)
                );

            if ($col === null) {
                return 0;
            }

            $q = \Illuminate\Support\Facades\DB::table($tbl)->whereIn($col, ['siap_diambil', 'Siap Diambil']);
            if (\Illuminate\Support\Facades\Schema::hasColumn($tbl, 'dihapus_pada')) {
                $q->whereNull('dihapus_pada');
            }

            return (int) $q->count();
        })();

    $sidebarCapacity = isset($warehouseCapacity) && is_array($warehouseCapacity)
        ? $warehouseCapacity
        : (function (): array {
            if (\Illuminate\Support\Facades\Schema::hasTable('rak')) {
                $pkCol = \Illuminate\Support\Facades\Schema::hasColumn('rak', 'id_rak') ? 'id_rak' : 'id';
                $capCol = \Illuminate\Support\Facades\Schema::hasColumn('rak', 'kapasitas_kg') ? 'kapasitas_kg' : 'max_capacity_kg';
                $activeRackQuery = \Illuminate\Support\Facades\DB::table('rak')
                    ->when(\Illuminate\Support\Facades\Schema::hasColumn('rak', 'aktif'), fn ($q) => $q->where('aktif', true));
                $activeRackIds = (clone $activeRackQuery)->pluck($pkCol)->all();
                $totalMax = (float) (clone $activeRackQuery)->sum($capCol);
                $totalLoad = 0.0;

                if (\Illuminate\Support\Facades\Schema::hasTable('penempatan_rak') && $activeRackIds !== []) {
                    $prRakFk = \Illuminate\Support\Facades\Schema::hasColumn('penempatan_rak', 'id_rak') ? 'id_rak' : 'rack_id';
                    $prWeightCol = \Illuminate\Support\Facades\Schema::hasColumn('penempatan_rak', 'berat_kg') ? 'berat_kg' : 'weight_kg';
                    $q = \Illuminate\Support\Facades\DB::table('penempatan_rak as pr')
                        ->whereIn('pr.'.$prRakFk, $activeRackIds);
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penempatan_rak', 'keluar_rak_pada')) {
                        $q->whereNull('pr.keluar_rak_pada');
                    }
                    if (\Illuminate\Support\Facades\Schema::hasTable('cucian') && \Illuminate\Support\Facades\Schema::hasColumn('cucian', 'dihapus_pada')) {
                        $prCucianFk = \Illuminate\Support\Facades\Schema::hasColumn('penempatan_rak', 'id_cucian') ? 'id_cucian' : 'cucian_id';
                        $cucianPk = \Illuminate\Support\Facades\Schema::hasColumn('cucian', 'id_cucian') ? 'id_cucian' : 'id';
                        $q->leftJoin('cucian as c', 'c.'.$cucianPk, '=', 'pr.'.$prCucianFk)->whereNull('c.dihapus_pada');
                    }
                    $totalLoad = (float) $q->sum('pr.'.$prWeightCol);
                } elseif (\Illuminate\Support\Facades\Schema::hasColumn('rak', 'beban_saat_ini_kg')) {
                    $totalLoad = (float) (clone $activeRackQuery)->sum('beban_saat_ini_kg');
                }

                $pct = $totalMax > 0 ? (int) min(100, round(($totalLoad / $totalMax) * 100)) : 0;

                return [
                    'current_load_kg' => round($totalLoad, 2),
                    'max_capacity_kg' => round($totalMax, 2),
                    'percentage' => $pct,
                ];
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('racks')) {
                $totalLoad = (float) \Illuminate\Support\Facades\DB::table('racks')->sum('current_load_kg');
                $totalMax = (float) \Illuminate\Support\Facades\DB::table('racks')->sum('max_capacity_kg');
                $pct = $totalMax > 0 ? (int) min(100, round(($totalLoad / $totalMax) * 100)) : 0;

                return [
                    'current_load_kg' => round($totalLoad, 2),
                    'max_capacity_kg' => round($totalMax, 2),
                    'percentage' => $pct,
                ];
            }

            return ['current_load_kg' => 0.0, 'max_capacity_kg' => 0.0, 'percentage' => 0];
        })();

    $highLoadRacksCount = isset($sidebarPantauan['high_load_racks'])
        ? (int) $sidebarPantauan['high_load_racks']
        : (function (): int {
            if (\Illuminate\Support\Facades\Schema::hasTable('rak')) {
                $pkCol = \Illuminate\Support\Facades\Schema::hasColumn('rak', 'id_rak') ? 'id_rak' : 'id';
                $capCol = \Illuminate\Support\Facades\Schema::hasColumn('rak', 'kapasitas_kg') ? 'kapasitas_kg' : 'max_capacity_kg';
                $loads = [];

                if (\Illuminate\Support\Facades\Schema::hasTable('penempatan_rak')) {
                    $prRakFk = \Illuminate\Support\Facades\Schema::hasColumn('penempatan_rak', 'id_rak') ? 'id_rak' : 'rack_id';
                    $prWeightCol = \Illuminate\Support\Facades\Schema::hasColumn('penempatan_rak', 'berat_kg') ? 'berat_kg' : 'weight_kg';
                    $q = \Illuminate\Support\Facades\DB::table('penempatan_rak as pr')
                        ->selectRaw('pr.'.$prRakFk.' as rak_id, SUM(pr.'.$prWeightCol.') as total_load');
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penempatan_rak', 'keluar_rak_pada')) {
                        $q->whereNull('pr.keluar_rak_pada');
                    }
                    if (\Illuminate\Support\Facades\Schema::hasTable('cucian') && \Illuminate\Support\Facades\Schema::hasColumn('cucian', 'dihapus_pada')) {
                        $prCucianFk = \Illuminate\Support\Facades\Schema::hasColumn('penempatan_rak', 'id_cucian') ? 'id_cucian' : 'cucian_id';
                        $cucianPk = \Illuminate\Support\Facades\Schema::hasColumn('cucian', 'id_cucian') ? 'id_cucian' : 'id';
                        $q->leftJoin('cucian as c', 'c.'.$cucianPk, '=', 'pr.'.$prCucianFk)->whereNull('c.dihapus_pada');
                    }
                    foreach ($q->groupBy('pr.'.$prRakFk)->get() as $row) {
                        $loads[$row->rak_id] = (float) ($row->total_load ?? 0);
                    }
                }

                return \Illuminate\Support\Facades\DB::table('rak')
                    ->when(\Illuminate\Support\Facades\Schema::hasColumn('rak', 'aktif'), fn ($q) => $q->where('aktif', true))
                    ->get()->filter(function (object $rack) use ($pkCol, $capCol, $loads): bool {
                    $load = $loads[$rack->{$pkCol}] ?? (float) ($rack->beban_saat_ini_kg ?? 0);
                    $max = (float) ($rack->{$capCol} ?? 0);

                    return $max > 0 && (($load / $max) * 100) > 80;
                })->count();
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('racks')) {
                return \Illuminate\Support\Facades\DB::table('racks')->get()->filter(function (object $rack): bool {
                    $load = (float) ($rack->current_load_kg ?? 0);
                    $max = (float) ($rack->max_capacity_kg ?? 0);
                    $pct = $max > 0 ? ($load / $max) * 100 : 0;

                    return $pct > 80 || ($rack->status ?? '') === 'penuh';
                })->count();
            }

            return 0;
        })();

    $sidebarLoadPct = (int) ($sidebarCapacity['percentage'] ?? 0);
@endphp
<body class="titanium-backdrop text-ink antialiased">
    <a href="#main-content" class="skip-link">Skip to workspace</a>
    {{-- Sculpted Monochrome Chrome Wave Backdrop --}}
    <div class="titanium-mesh fixed inset-0 -z-10 overflow-hidden pointer-events-none" aria-hidden="true">
        <div class="liquid-dot-grid"></div>
        <div class="liquid-ribbon liquid-ribbon-1"></div>
        <div class="liquid-ribbon liquid-sheen-1"></div>
        <div class="liquid-ribbon liquid-ribbon-2"></div>
        <div class="liquid-ribbon liquid-sheen-2"></div>
        <div class="liquid-ribbon liquid-ribbon-3"></div>
        <div class="liquid-ribbon liquid-sheen-3"></div>
    </div>

    <div class="relative z-10 mx-auto max-w-[1440px] p-3 sm:p-5 lg:p-6">
        <div class="liquid-shell glass-outer-frame rounded-[28px] p-4 sm:p-5 lg:p-6">
            {{-- Top Floating Pill Bar (Single Brand & Identity Location) --}}
            <header class="liquid-chrome glass-topbar relative z-30 mb-5 flex items-center justify-between gap-2 rounded-full px-3 py-2 sm:gap-3 sm:px-5 sm:py-2.5">
                <div class="flex min-w-0 items-center gap-2.5 sm:gap-3.5">
                    <button
                        type="button"
                        data-sidebar-toggle
                        aria-controls="app-sidebar"
                        aria-expanded="false"
                        aria-label="Open navigation menu"
                        class="btn-glass liquid-pill inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full lg:hidden"
                    >
                        <svg class="h-4 w-4 text-ink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                            <path d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                    </button>

                    <a href="{{ $dashboardUrl }}" class="inline-flex min-h-[44px] shrink-0 items-center">
                        <x-brand-logo :size="36" :hideSubtitleMobile="true" />
                    </a>

                    <span class="hidden h-5 w-px bg-ink/12 md:inline-block" aria-hidden="true"></span>

                    <span class="hidden text-xs font-medium text-muted md:inline-block">
                        @yield('topbar_context', 'Welcome back, ' . ($user?->name ?? 'Staff'))
                    </span>
                </div>

                {{-- Tier 3: Tactile Account Dropdown Menu + Quick Command Pill (Single User Identity Block in Top Bar) --}}
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        data-cmdk-open
                        aria-label="Open Command Palette"
                        class="btn-glass liquid-pill hidden cursor-pointer items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold text-muted sm:inline-flex"
                    >
                        <span>Quick Jump</span>
                        <kbd class="t-kbd">Ctrl+K</kbd>
                    </button>

                    <div class="t-dropdown" data-dropdown>
                        <button
                            type="button"
                            data-dropdown-trigger
                            aria-expanded="false"
                            aria-haspopup="menu"
                            aria-label="Account menu"
                            class="t-dropdown-trigger liquid-pill flex min-h-[40px] shrink-0 cursor-pointer items-center gap-2 whitespace-nowrap rounded-full py-1 pl-1.5 pr-2.5 transition"
                        >
                            <span class="obsidian-pill inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-bold tracking-wide text-white sm:px-3">
                                <span class="sm:hidden">{{ $roleCompact }}</span>
                                <span class="hidden sm:inline">{{ $roleBadge }}</span>
                            </span>
                            <span class="hidden max-w-[140px] truncate text-xs font-semibold text-ink sm:inline-block">
                                {{ $user?->name ?? 'Guest' }}
                            </span>
                            <svg class="t-chevron h-3.5 w-3.5 shrink-0 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>

                        <div
                            data-dropdown-menu
                            role="menu"
                            aria-label="Account actions"
                            class="t-dropdown-menu liquid-card glass-surface rounded-2xl p-2 shadow-xl"
                        >
                            <div class="mb-1.5 rounded-xl bg-ink/[0.04] px-3 py-2">
                                <p class="truncate text-xs font-bold text-ink">{{ $user?->name ?? 'Guest' }}</p>
                                <p class="truncate font-mono text-[10px] text-muted">{{ $user?->email ?? '' }}</p>
                            </div>

                            <div class="space-y-0.5">
                                <button type="button" role="menuitem" data-cmdk-open class="t-dropdown-item cursor-pointer">
                                    <span>Command Palette</span>
                                    <kbd class="t-kbd">Ctrl+K</kbd>
                                </button>
                                <a href="{{ $dashboardUrl }}" role="menuitem" class="t-dropdown-item t-arrow-nudge">
                                    <span>Dashboard Overview</span>
                                    <span class="t-arrow-icon font-mono text-[10px] text-muted" aria-hidden="true">&rarr;</span>
                                </a>
                                @if ($user?->hasRole('pemilik') && $usersUrl !== '#')
                                    <a href="{{ $usersUrl }}" role="menuitem" class="t-dropdown-item t-arrow-nudge">
                                        <span>Manage Staff Accounts</span>
                                        <span class="t-arrow-icon font-mono text-[10px] text-muted" aria-hidden="true">&rarr;</span>
                                    </a>
                                @endif
                            </div>

                            <div class="my-1.5 h-px bg-ink/10"></div>

                            <form action="{{ $logoutUrl }}" method="POST">
                                @csrf
                                <button type="submit" role="menuitem" class="t-dropdown-item cursor-pointer text-danger-ink hover:bg-danger/8">
                                    <span>Sign Out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-start">
                {{-- Mobile Drawer Backdrop --}}
                <div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-ink/25 backdrop-blur-xs lg:hidden"></div>

                {{-- Single-Panel Collapsible True Liquid Glass Sidebar (72px <-> 252px, rounded-[28px], p-3) --}}
                <aside
                    id="app-sidebar"
                    aria-label="Primary Navigation"
                    class="liquid-chrome glass-sidebar-clear fixed inset-y-4 left-4 z-40 flex -translate-x-full flex-col justify-between overflow-y-auto transition-transform duration-200 lg:sticky lg:top-6 lg:z-10 lg:max-h-[calc(100dvh-3rem)] lg:shrink-0 lg:translate-x-0"
                >
                    <div>
                        {{-- Collapsed Header: Uniform 40x40px Expand Toggle + Search Trigger --}}
                        <div class="sidebar-collapsed-only mb-2 flex flex-col items-center gap-1.5">
                            <button
                                type="button"
                                data-sidebar-collapse-toggle
                                data-dock-item
                                data-dock-label="Expand Sidebar (Ctrl+B)"
                                aria-expanded="false"
                                aria-label="Expand sidebar"
                                class="sidebar-nav-item liquid-pill flex h-10 w-10 cursor-pointer items-center justify-center rounded-xl text-ink"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m9 18 6-6-6-6" />
                                </svg>
                            </button>

                            <button
                                type="button"
                                data-sidebar-search-trigger
                                data-dock-item
                                data-dock-label="Search Receipt or Tracking Code (/)"
                                aria-label="Search receipt or tracking code"
                                class="sidebar-nav-item flex h-10 w-10 cursor-pointer items-center justify-center rounded-xl bg-ink/[0.05] text-muted hover:bg-white/70 hover:text-ink"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="11" cy="11" r="7" />
                                    <path d="m20 20-3.5-3.5" />
                                </svg>
                            </button>
                        </div>

                        {{-- Expanded Header Row: Concentric Search Input [Ctrl+K] + Compact Collapse Toggle (<) --}}
                        <div class="sidebar-recessed mb-2.5 flex items-center gap-1.5">
                            <form
                                action="{{ $dashboardUrl }}"
                                method="GET"
                                class="liquid-pill sidebar-search-wrap flex h-9 min-w-0 flex-1 items-center gap-2 rounded-2xl px-3"
                            >
                                <label for="sidebar-search" class="sr-only">Search receipt or tracking code</label>
                                <svg class="h-3.5 w-3.5 shrink-0 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7" />
                                    <path d="m20 20-3.5-3.5" />
                                </svg>
                                <input
                                    id="sidebar-search"
                                    type="search"
                                    name="q"
                                    value="{{ is_string(request('q')) ? request('q') : '' }}"
                                    placeholder="Search receipts..."
                                    class="min-w-0 flex-1 bg-transparent text-xs font-medium text-ink placeholder:text-muted focus:outline-none"
                                >
                            </form>

                            <button
                                type="button"
                                data-sidebar-collapse-toggle
                                aria-expanded="false"
                                aria-label="Collapse sidebar"
                                title="Collapse sidebar (Ctrl+B)"
                                class="liquid-pill flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-2xl text-ink"
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m15 18-6-6 6-6" />
                                </svg>
                            </button>
                        </div>

                        {{-- Navigation Menu with Floating Sliding Active Pill (Single Vertical Axis) --}}
                        <nav data-sliding-nav class="relative space-y-1">
                            <span id="sidebar-active-pill" class="sidebar-sliding-pill" aria-hidden="true"></span>

                            {{-- Dashboard --}}
                            <a
                                href="{{ $dashboardUrl }}"
                                data-nav-link
                                data-dock-item
                                data-dock-label="Dashboard"
                                title="Dashboard"
                                @if (request()->routeIs('dashboard')) data-nav-active="true" aria-current="page" @endif
                                class="sidebar-nav-item {{ request()->routeIs('dashboard') ? 'sidebar-nav-active' : 'sidebar-nav-inactive' }} relative z-10 flex h-10 items-center"
                            >
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center">
                                    <svg class="h-[17px] w-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                        <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                        <rect x="3" y="14" width="7" height="7" rx="1.5" />
                                        <rect x="14" y="14" width="7" height="7" rx="1.5" />
                                    </svg>
                                </span>
                                <span class="sidebar-label flex-1 pr-1 text-xs">Dashboard</span>
                            </a>

                            {{-- Laundry Storage (Zona Dyandra — guarded) --}}
                            <a
                                href="{{ $gudangUrl }}"
                                data-nav-link
                                data-dock-item
                                data-dock-label="Laundry Storage"
                                title="Laundry Storage"
                                @if (request()->routeIs('cucian.*', 'laundries.*', 'laundry-storages.*', 'laundry-items.*')) data-nav-active="true" aria-current="page" @endif
                                class="sidebar-nav-item {{ request()->routeIs('cucian.*', 'laundries.*', 'laundry-storages.*', 'laundry-items.*') ? 'sidebar-nav-active' : 'sidebar-nav-inactive' }} {{ $gudangUrl === '#' ? 'opacity-70' : '' }} relative z-10 flex h-10 items-center"
                            >
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center">
                                    <svg class="h-[17px] w-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                                        <path d="m3.3 7 8.7 5 8.7-5M12 22V12" />
                                    </svg>
                                </span>
                                <span class="sidebar-label flex-1 pr-1 text-xs">Laundry Storage</span>
                            </a>

                            @if (in_array($role, ['pemilik', 'manajemen_gudang', 'manajemen'], true))
                                {{-- Rack Inventory (Zona Syahdan — guarded) --}}
                                <a
                                    href="{{ $racksUrl }}"
                                    data-nav-link
                                    data-dock-item
                                    data-dock-label="Rack Inventory"
                                    title="Rack Inventory"
                                    @if (request()->routeIs('rak.*', 'racks.*')) data-nav-active="true" aria-current="page" @endif
                                    class="sidebar-nav-item {{ request()->routeIs('rak.*', 'racks.*') ? 'sidebar-nav-active' : 'sidebar-nav-inactive' }} {{ $racksUrl === '#' ? 'opacity-70' : '' }} relative z-10 flex h-10 items-center"
                                >
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center">
                                        <svg class="h-[17px] w-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="4" width="18" height="16" rx="2" />
                                            <path d="M3 10h18M9 4v16M15 4v16" />
                                        </svg>
                                    </span>
                                    <span class="sidebar-label flex-1 pr-1 text-xs">Rack Inventory</span>
                                </a>

                                {{-- Storage History (Zona Jefri — guarded) --}}
                                <a
                                    href="{{ $historyUrl }}"
                                    data-nav-link
                                    data-dock-item
                                    data-dock-label="Storage History"
                                    title="Storage History"
                                    @if (request()->routeIs('histori.*', 'storages.*', 'storage-logs.*', 'storage-history.*')) data-nav-active="true" aria-current="page" @endif
                                    class="sidebar-nav-item {{ request()->routeIs('histori.*', 'storages.*', 'storage-logs.*', 'storage-history.*') ? 'sidebar-nav-active' : 'sidebar-nav-inactive' }} {{ $historyUrl === '#' ? 'opacity-70' : '' }} relative z-10 flex h-10 items-center"
                                >
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center">
                                        <svg class="h-[17px] w-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                                            <path d="M3 3v5h5M12 7v5l3 2" />
                                        </svg>
                                    </span>
                                    <span class="sidebar-label flex-1 pr-1 text-xs">Storage History</span>
                                </a>

                                {{-- Edit Approvals (Zona Adhwa — guarded) --}}
                                <a
                                    href="{{ $deleteReqUrl }}"
                                    data-nav-link
                                    data-dock-item
                                    data-dock-label="Edit Approvals{{ $pendingDeleteCount > 0 ? ' (' . $pendingDeleteCount . ')' : '' }}"
                                    title="Edit Approvals"
                                    @if (request()->routeIs('edit-approvals.*', 'persetujuan-hapus.*', 'deletions.*', 'delete-requests.*')) data-nav-active="true" aria-current="page" @endif
                                    class="sidebar-nav-item {{ request()->routeIs('edit-approvals.*', 'persetujuan-hapus.*', 'deletions.*', 'delete-requests.*') ? 'sidebar-nav-active' : 'sidebar-nav-inactive' }} {{ $deleteReqUrl === '#' ? 'opacity-70' : '' }} relative z-10 flex h-10 items-center"
                                >
                                    <span class="relative flex h-5 w-5 shrink-0 items-center justify-center">
                                        <svg class="h-[17px] w-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                            <path d="M12 8v4M12 16h.01" />
                                        </svg>
                                        @if ($pendingDeleteCount > 0)
                                            <span
                                                class="sidebar-pending-dot absolute -top-0.5 -right-1 h-2 w-2 rounded-full bg-danger ring-2 ring-white"
                                                aria-hidden="true"
                                            ></span>
                                        @endif
                                    </span>
                                    <span class="sidebar-label flex flex-1 items-center justify-between gap-2 pr-1 text-xs">
                                        <span class="truncate">Edit Approvals</span>
                                        @if ($pendingDeleteCount > 0)
                                            <span class="sidebar-pending-count items-center justify-center rounded-full bg-danger px-1.5 py-0.5 font-mono text-[10px] font-bold leading-none text-white">
                                                {{ $pendingDeleteCount }}
                                            </span>
                                        @endif
                                    </span>
                                </a>
                            @endif

                            @if ($role === 'pemilik')
                                {{-- Services & Pricing (Zona Adhwa — guarded) --}}
                                <a
                                    href="{{ $servicesUrl }}"
                                    data-nav-link
                                    data-dock-item
                                    data-dock-label="Services & Pricing"
                                    title="Services & Pricing"
                                    @if (request()->routeIs('layanan.*', 'service-categories.*', 'services.*')) data-nav-active="true" aria-current="page" @endif
                                    class="sidebar-nav-item {{ request()->routeIs('layanan.*', 'service-categories.*', 'services.*') ? 'sidebar-nav-active' : 'sidebar-nav-inactive' }} {{ $servicesUrl === '#' ? 'opacity-70' : '' }} relative z-10 flex h-10 items-center"
                                >
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center">
                                        <svg class="h-[17px] w-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z" />
                                            <path d="M7 7h.01" />
                                        </svg>
                                    </span>
                                    <span class="sidebar-label flex-1 pr-1 text-xs">Services &amp; Pricing</span>
                                </a>

                                {{-- User Management (Zona Raffata — Owner Exclusive) --}}
                                <a
                                    href="{{ $usersUrl }}"
                                    data-nav-link
                                    data-dock-item
                                    data-dock-label="User Management"
                                    title="User Management"
                                    @if (request()->routeIs('users.*', 'akun.*')) data-nav-active="true" aria-current="page" @endif
                                    class="sidebar-nav-item {{ request()->routeIs('users.*', 'akun.*') ? 'sidebar-nav-active' : 'sidebar-nav-inactive' }} relative z-10 flex h-10 items-center"
                                >
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center">
                                        <svg class="h-[17px] w-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                            <circle cx="9" cy="7" r="4" />
                                            <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                                        </svg>
                                    </span>
                                    <span class="sidebar-label flex-1 pr-1 text-xs">User Management</span>
                                </a>

                                {{-- Reports (Owner Exclusive — guarded with Route::has) --}}
                                <a
                                    href="{{ $reportsUrl }}"
                                    data-nav-link
                                    data-dock-item
                                    data-dock-label="Reports"
                                    title="Reports"
                                    @if (request()->routeIs('laporan.*', 'reports.*')) data-nav-active="true" aria-current="page" @endif
                                    class="sidebar-nav-item {{ request()->routeIs('laporan.*', 'reports.*') ? 'sidebar-nav-active' : 'sidebar-nav-inactive' }} {{ $reportsUrl === '#' ? 'opacity-70' : '' }} relative z-10 flex h-10 items-center"
                                >
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center">
                                        <svg class="h-[17px] w-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 3v18h18" />
                                            <path d="M18 17V9" />
                                            <path d="M13 17V5" />
                                            <path d="M8 17v-3" />
                                        </svg>
                                    </span>
                                    <span class="sidebar-label flex-1 pr-1 text-xs">Reports</span>
                                </a>
                            @endif
                        </nav>

                        {{-- Collapsed-only 3-Dot MONITORING Pill (focusable link for keyboard & touch) --}}
                        <div class="sidebar-collapsed-only mt-2.5 flex justify-center">
                            <a
                                href="{{ $dashboardUrl }}"
                                data-dock-item
                                data-dock-label="Monitoring: {{ $readyPickupCount }} Ready · {{ $highLoadRacksCount }} Racks >80% · {{ $pendingDeleteCount }} Pending Edits"
                                aria-label="Monitoring summary: {{ $readyPickupCount }} ready for pickup, {{ $highLoadRacksCount }} racks over 80 percent, {{ $pendingDeleteCount }} pending edits"
                                class="liquid-pill inline-flex min-h-[32px] items-center gap-1.5 rounded-full px-2 py-1.5"
                            >
                                <span class="status-dot dot-warning" aria-hidden="true"></span>
                                <span class="status-dot {{ $highLoadRacksCount > 0 ? 'dot-warning' : 'dot-success' }}" aria-hidden="true"></span>
                                <span class="status-dot {{ $pendingDeleteCount > 0 ? 'dot-danger' : 'dot-success' }}" aria-hidden="true"></span>
                            </a>
                        </div>

                        {{-- Expanded-only MONITORING 3 Live Rows (Aligned on same 12px left axis, clickable links) --}}
                        <div class="sidebar-recessed mt-3 border-t border-ink/8 px-3 pt-3">
                            <p class="text-[11px] font-bold tracking-wider text-muted uppercase">
                                Monitoring
                            </p>
                            <div class="mt-2 space-y-1 text-xs">
                                <a href="{{ $gudangUrl !== '#' ? $gudangUrl.'?status=siap_diambil' : $dashboardUrl }}" class="flex items-center justify-between gap-2 rounded-lg px-1 py-1 transition hover:bg-ink/5">
                                    <span class="inline-flex items-center gap-2 font-medium text-ink">
                                        <span class="status-dot dot-warning" aria-hidden="true"></span>
                                        <span class="whitespace-nowrap">Ready for Pickup</span>
                                    </span>
                                    <span class="font-mono font-bold text-ink">{{ $readyPickupCount }}</span>
                                </a>
                                @if (in_array($role, ['pemilik', 'manajemen_gudang', 'manajemen'], true) && $racksUrl !== '#')
                                    <a href="{{ $racksUrl }}" class="flex items-center justify-between gap-2 rounded-lg px-1 py-1 transition hover:bg-ink/5">
                                        <span class="inline-flex items-center gap-2 font-medium text-ink">
                                            <span class="status-dot {{ $highLoadRacksCount > 0 ? 'dot-warning' : 'dot-success' }}" aria-hidden="true"></span>
                                            <span class="whitespace-nowrap">Racks &gt;80%/Full</span>
                                        </span>
                                        <span class="font-mono font-bold text-ink">{{ $highLoadRacksCount }}</span>
                                    </a>
                                    <a href="{{ $deleteReqUrl }}" class="flex items-center justify-between gap-2 rounded-lg px-1 py-1 transition hover:bg-ink/5">
                                        <span class="inline-flex items-center gap-2 font-medium text-ink">
                                            <span class="status-dot {{ $pendingDeleteCount > 0 ? 'dot-danger' : 'dot-success' }}" aria-hidden="true"></span>
                                            <span class="whitespace-nowrap">Pending Edits</span>
                                        </span>
                                        <span class="font-mono font-bold text-ink">{{ $pendingDeleteCount }}</span>
                                    </a>
                                @else
                                    <div class="flex items-center justify-between gap-2 px-1 py-1">
                                        <span class="inline-flex items-center gap-2 font-medium text-ink">
                                            <span class="status-dot {{ $highLoadRacksCount > 0 ? 'dot-warning' : 'dot-success' }}" aria-hidden="true"></span>
                                            <span class="whitespace-nowrap">Racks &gt;80%/Full</span>
                                        </span>
                                        <span class="font-mono font-bold text-ink">{{ $highLoadRacksCount }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 px-1 py-1">
                                        <span class="inline-flex items-center gap-2 font-medium text-ink">
                                            <span class="status-dot {{ $pendingDeleteCount > 0 ? 'dot-danger' : 'dot-success' }}" aria-hidden="true"></span>
                                            <span class="whitespace-nowrap">Pending Edits</span>
                                        </span>
                                        <span class="font-mono font-bold text-ink">{{ $pendingDeleteCount }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Bottom Cluster: Recessed Warehouse Capacity Pill + Sign Out --}}
                    <div class="mt-3 space-y-2.5">
                        <div class="sidebar-recessed sidebar-recessed-bordered liquid-pill rounded-2xl px-3 py-2.5">
                            <div class="mb-1.5 space-y-0.5 text-xs">
                                <span class="block font-semibold text-muted">Warehouse Capacity</span>
                                <span class="block font-mono text-[11px] font-bold text-ink">
                                    {{ number_format((float) $sidebarCapacity['current_load_kg'], 1) }} / {{ number_format((float) $sidebarCapacity['max_capacity_kg'], 0) }} Kg
                                </span>
                            </div>
                            <div
                                class="h-1.5 w-full overflow-hidden rounded-full bg-ink/10"
                                role="progressbar"
                                aria-label="Warehouse capacity utilization"
                                aria-valuenow="{{ $sidebarLoadPct }}"
                                aria-valuemin="0"
                                aria-valuemax="100"
                            >
                                @if ($sidebarLoadPct > 0)
                                    <div class="animate-bar-x h-full rounded-full bg-ink" style="width: {{ $sidebarLoadPct }}%"></div>
                                @endif
                            </div>
                        </div>

                        <div class="border-t border-ink/10 pt-2.5">
                            <form id="global-logout-form" action="{{ $logoutUrl }}" method="POST">
                                @csrf
                                <button
                                    type="submit"
                                    data-dock-item
                                    data-dock-label="Sign Out"
                                    class="sidebar-nav-item sidebar-logout-btn btn-danger-soft flex h-10 cursor-pointer items-center rounded-xl border border-transparent text-muted"
                                >
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center">
                                        <svg class="h-[17px] w-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                            <polyline points="16 17 21 12 16 7" />
                                            <line x1="21" y1="12" x2="9" y2="12" />
                                        </svg>
                                    </span>
                                    <span class="sidebar-label flex-1 pr-1 text-left text-xs font-semibold">Sign Out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </aside>

                {{-- Main Workspace --}}
                <main id="main-content" tabindex="-1" class="min-w-0 flex-1 space-y-5">
                    @if (session('success') || session('status'))
                        <div role="status" data-toast-banner class="liquid-card glass-surface t-toast flex items-center justify-between gap-3 rounded-2xl px-4 py-3 text-xs font-medium text-ink">
                            <span class="flex items-center gap-2.5">
                                <svg class="t-success-check shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 13l4 4L19 7" />
                                </svg>
                                <span>{{ session('success') ?? session('status') }}</span>
                            </span>
                            <button type="button" data-dismiss-toast aria-label="Dismiss notification" class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-muted transition hover:bg-ink/8 hover:text-ink">&times;</button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div role="alert" data-error-shake data-toast-banner class="liquid-card glass-surface t-toast flex items-center justify-between gap-3 rounded-2xl border border-danger/25 px-4 py-3 text-xs font-medium text-ink">
                            <span class="flex items-center gap-2.5">
                                <span class="status-dot dot-danger shrink-0" aria-hidden="true"></span>
                                <span>{{ session('error') }}</span>
                            </span>
                            <button type="button" data-dismiss-toast aria-label="Dismiss alert" class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-muted transition hover:bg-ink/8 hover:text-ink">&times;</button>
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    </div>

    {{-- Tier 3: Global Command Palette (Ctrl+K) --}}
    <div
        id="cmdk-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cmdk-title"
        aria-hidden="true"
        class="t-modal-backdrop"
    >
        <div class="t-modal-panel t-cmdk-panel liquid-card glass-surface rounded-[22px] p-4 sm:p-5">
            <h2 id="cmdk-title" class="sr-only">Command Palette</h2>

            <div class="liquid-pill sidebar-search-wrap flex items-center gap-2.5 rounded-2xl px-3.5 py-2.5">
                <span class="obsidian-pill rounded-md px-2 py-0.5 font-mono text-[10px] font-bold text-white">Ctrl+K</span>
                <input
                    id="cmdk-search-input"
                    role="combobox"
                    aria-expanded="true"
                    aria-autocomplete="list"
                    aria-controls="cmdk-list"
                    aria-label="Find a module or action"
                    type="search"
                    data-modal-autofocus
                    autocomplete="off"
                    placeholder="Jump to module, user management, or action..."
                    class="min-w-0 flex-1 bg-transparent text-xs font-medium text-ink placeholder:text-muted focus:outline-none"
                >
                <button
                    type="button"
                    data-modal-close
                    aria-label="Close command palette"
                    class="t-kbd cursor-pointer hover:text-ink"
                >
                    Esc
                </button>
            </div>

            <div class="mt-3 flex items-center justify-between px-1">
                <span class="font-mono text-[10px] font-semibold tracking-wider text-muted uppercase">Quick Navigation</span>
                <span class="font-mono text-[10px] text-muted">{{ $roleBadge }}</span>
            </div>

            <div id="cmdk-list" role="listbox" aria-label="Modules and actions" class="mt-2 max-h-72 space-y-1 overflow-y-auto pr-0.5">
                <button
                    id="cmdk-opt-dashboard"
                    role="option"
                    aria-selected="true"
                    type="button"
                    data-cmdk-item
                    data-cmdk-label="Dashboard Overview"
                    data-cmdk-keywords="home kpi racks active laundry monitor"
                    data-cmdk-href="{{ $dashboardUrl }}"
                    class="t-cmdk-item is-selected cursor-pointer"
                >
                    <div>
                        <p class="text-xs font-semibold text-ink">Dashboard Overview</p>
                        <p class="text-[11px] text-muted">Warehouse KPIs, rack load monitor &amp; active receipts</p>
                    </div>
                </button>

                @if ($gudangUrl !== '#')
                    <button
                        id="cmdk-opt-laundries"
                        role="option"
                        aria-selected="false"
                        type="button"
                        data-cmdk-item
                        data-cmdk-label="Laundry Storage"
                        data-cmdk-keywords="cucian receipts orders pickup payment"
                        data-cmdk-href="{{ $gudangUrl }}"
                        class="t-cmdk-item cursor-pointer"
                    >
                        <div>
                            <p class="text-xs font-semibold text-ink">Laundry Storage</p>
                            <p class="text-[11px] text-muted">Manage receipts, payments, pickup verification &amp; appeals</p>
                        </div>
                    </button>
                @endif

                @if ($user?->hasRole('pemilik', 'manajemen_gudang') && $racksUrl !== '#')
                    <button
                        id="cmdk-opt-racks"
                        role="option"
                        aria-selected="false"
                        type="button"
                        data-cmdk-item
                        data-cmdk-label="Rack Inventory"
                        data-cmdk-keywords="rak warehouse capacity bins load"
                        data-cmdk-href="{{ $racksUrl }}"
                        class="t-cmdk-item cursor-pointer"
                    >
                        <div>
                            <p class="text-xs font-semibold text-ink">Rack Inventory</p>
                            <p class="text-[11px] text-muted">Inspect rack capacities, active status &amp; loads</p>
                        </div>
                    </button>
                @endif

                @if ($user?->hasRole('pemilik', 'manajemen_gudang') && $historyUrl !== '#')
                    <button
                        id="cmdk-opt-history"
                        role="option"
                        aria-selected="false"
                        type="button"
                        data-cmdk-item
                        data-cmdk-label="Storage History"
                        data-cmdk-keywords="histori log rack transfer in out audit"
                        data-cmdk-href="{{ $historyUrl }}"
                        class="t-cmdk-item cursor-pointer"
                    >
                        <div>
                            <p class="text-xs font-semibold text-ink">Storage History</p>
                            <p class="text-[11px] text-muted">Chronological Rack In, Transfer &amp; Rack Out trail</p>
                        </div>
                    </button>
                @endif

                @if ($user?->hasRole('pemilik', 'manajemen_gudang') && $deleteReqUrl !== '#')
                    <button
                        id="cmdk-opt-approvals"
                        role="option"
                        aria-selected="false"
                        type="button"
                        data-cmdk-item
                        data-cmdk-label="Edit Approvals"
                        data-cmdk-keywords="approve reject edit appeal revision pending queue"
                        data-cmdk-href="{{ $deleteReqUrl }}"
                        class="t-cmdk-item cursor-pointer"
                    >
                        <div>
                            <p class="text-xs font-semibold text-ink">Edit Approvals</p>
                            <p class="text-[11px] text-muted">Review cashier receipt edit appeals ({{ $pendingDeleteCount }} pending)</p>
                        </div>
                        <span class="liquid-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-semibold text-ink">
                            <span class="status-dot {{ $pendingDeleteCount > 0 ? 'dot-danger' : 'dot-success' }}" aria-hidden="true"></span>
                            <span>{{ $pendingDeleteCount }} Pending</span>
                        </span>
                    </button>
                @endif

                @if ($user?->hasRole('pemilik') && $servicesUrl !== '#')
                    <button
                        id="cmdk-opt-services"
                        role="option"
                        aria-selected="false"
                        type="button"
                        data-cmdk-item
                        data-cmdk-label="Services &amp; Pricing"
                        data-cmdk-keywords="layanan catalog tariff kg item express"
                        data-cmdk-href="{{ $servicesUrl }}"
                        class="t-cmdk-item cursor-pointer"
                    >
                        <div>
                            <p class="text-xs font-semibold text-ink">Services &amp; Pricing</p>
                            <p class="text-[11px] text-muted">Manage official laundry service catalog and rates</p>
                        </div>
                    </button>
                @endif

                @if ($user?->hasRole('pemilik') && $usersUrl !== '#')
                    <button
                        id="cmdk-opt-users"
                        role="option"
                        aria-selected="false"
                        type="button"
                        data-cmdk-item
                        data-cmdk-label="User Management"
                        data-cmdk-keywords="akun staff owner warehouse cashier accounts roles"
                        data-cmdk-href="{{ $usersUrl }}"
                        class="t-cmdk-item cursor-pointer"
                    >
                        <div>
                            <p class="text-xs font-semibold text-ink">User Management</p>
                            <p class="text-[11px] text-muted">Manage Owner, Warehouse Manager, and Cashier accounts</p>
                        </div>
                    </button>
                @endif

                @if ($user?->hasRole('pemilik') && \Illuminate\Support\Facades\Route::has('users.create'))
                    <button
                        id="cmdk-opt-add-staff"
                        role="option"
                        aria-selected="false"
                        type="button"
                        data-cmdk-item
                        data-cmdk-label="Add Staff Account"
                        data-cmdk-keywords="create new user staff cashier warehouse"
                        data-cmdk-href="{{ route('users.create') }}"
                        class="t-cmdk-item cursor-pointer"
                    >
                        <div>
                            <p class="text-xs font-semibold text-ink">Add Staff Account</p>
                            <p class="text-[11px] text-muted">Create a new Warehouse Manager or Cashier account</p>
                        </div>
                    </button>
                @endif

                @if ($user?->hasRole('pemilik') && $reportsUrl !== '#')
                    <button
                        id="cmdk-opt-reports"
                        role="option"
                        aria-selected="false"
                        type="button"
                        data-cmdk-item
                        data-cmdk-label="Reports &amp; Export"
                        data-cmdk-keywords="laporan revenue audit export"
                        data-cmdk-href="{{ $reportsUrl }}"
                        class="t-cmdk-item cursor-pointer"
                    >
                        <div>
                            <p class="text-xs font-semibold text-ink">Reports</p>
                            <p class="text-[11px] text-muted">Transaction history and CSV exports</p>
                        </div>
                    </button>
                @endif

                <button
                    id="cmdk-opt-sidebar"
                    role="option"
                    aria-selected="false"
                    type="button"
                    data-cmdk-item
                    data-cmdk-label="Toggle Sidebar Width"
                    data-cmdk-keywords="expand collapse sidebar dock"
                    data-cmdk-action="toggle-sidebar"
                    class="t-cmdk-item cursor-pointer"
                >
                    <div>
                        <p class="text-xs font-semibold text-ink">Toggle Sidebar Width</p>
                        <p class="text-[11px] text-muted">Switch between 72px dock mode and 252px expanded view</p>
                    </div>
                    <kbd class="t-kbd">Ctrl+B</kbd>
                </button>

                <button
                    id="cmdk-opt-logout"
                    role="option"
                    aria-selected="false"
                    type="button"
                    data-cmdk-item
                    data-cmdk-label="Sign Out"
                    data-cmdk-keywords="logout exit end session"
                    data-cmdk-action="logout"
                    class="t-cmdk-item cursor-pointer"
                >
                    <div>
                        <p class="text-xs font-semibold text-danger-ink">Sign Out</p>
                        <p class="text-[11px] text-muted">End active session and return to login screen</p>
                    </div>
                </button>
            </div>

            <div id="cmdk-empty" class="hidden py-6 text-center text-xs font-medium text-muted">
                No matching modules or actions found.
            </div>

            <div class="mt-3 flex items-center justify-between border-t border-ink/10 pt-2.5 font-mono text-[10px] text-muted">
                <span>↑↓ Navigate · Enter Open · Esc Close</span>
                <span class="font-semibold text-ink">Rak Boim Command Palette</span>
            </div>
        </div>
    </div>

    @stack('modals')

    {{-- Floating Dark Tooltips (outside container overflow — Tier 1 Traveling Geometry) --}}
    <div id="dock-tooltip" role="tooltip" class="floating-dark-tooltip font-medium" aria-hidden="true"></div>
    <div id="workspace-hover-tooltip" role="tooltip" class="floating-dark-tooltip font-mono" aria-hidden="true"></div>
</body>
</html>
