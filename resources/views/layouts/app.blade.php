<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — Rak Boim')</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script>
        try {
            if (window.localStorage.getItem('rakboim_sidebar_expanded') === 'true') {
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
    $roleBadge = match ($role) {
        'pemilik' => 'PEMILIK',
        'manajemen_gudang', 'manajemen' => 'MANAJEMEN',
        default => 'KASIR',
    };
    $roleDisplay = $user?->roleLabel() ?? 'Kasir';

    $nameParts = preg_split('/\s+/', trim((string) ($user?->name ?? 'Petugas')));
    $userInitials = collect($nameParts)
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'RB';

    $firstRoute = function (array $candidates): string {
        foreach ($candidates as $name) {
            if (\Illuminate\Support\Facades\Route::has($name)) {
                return route($name);
            }
        }
        return '#';
    };

    $dashboardUrl = $firstRoute(['dashboard']);
    $gudangUrl = $firstRoute(['laundry-storages.index', 'laundry-items.index', 'laundry.index']);
    $gudangCreateUrl = $firstRoute(['laundry-storages.create', 'laundry-items.create', 'laundry-storages.index', 'laundry-items.index']);
    $racksUrl = $firstRoute(['racks.index']);
    $historyUrl = $firstRoute(['storage-logs.index', 'storage-history.index']);
    $deleteReqUrl = $firstRoute(['delete-requests.index']);
    $servicesUrl = $firstRoute(['service-categories.index', 'services.index']);
    $usersUrl = $firstRoute(['users.index']);
    $usersCreateUrl = $firstRoute(['users.create', 'users.index']);
    $reportsUrl = $firstRoute(['reports.index', 'storage-logs.index']);
    $publicUrl = $firstRoute(['public.tracking', 'cek-cucian']);
    $logoutUrl = $firstRoute(['logout']);

    $pendingDeleteCount = isset($kpis['pending_delete'])
        ? (int) $kpis['pending_delete']
        : (
            \Illuminate\Support\Facades\Schema::hasTable('delete_requests')
            ? (
                \Illuminate\Support\Facades\Schema::hasColumn('delete_requests', 'status')
                ? (int) \Illuminate\Support\Facades\DB::table('delete_requests')->where('status', 'pending')->count()
                : (int) \Illuminate\Support\Facades\DB::table('delete_requests')->count()
            )
            : 0
        );

    $sidebarLoadPct = isset($warehouseCapacity['percentage'])
        ? (int) $warehouseCapacity['percentage']
        : (
            \Illuminate\Support\Facades\Schema::hasTable('racks')
            ? (function (): int {
                $totalLoad = (float) \Illuminate\Support\Facades\DB::table('racks')->sum('current_load_kg');
                $totalMax = (float) \Illuminate\Support\Facades\DB::table('racks')->sum('max_capacity_kg');
                return $totalMax > 0 ? (int) min(100, round(($totalLoad / $totalMax) * 100)) : 0;
            })()
            : 0
        );
@endphp
<body class="titanium-backdrop text-[#1D1D1F] antialiased">
    {{-- Studio Monochrome Mesh Orbs --}}
    <div class="titanium-mesh" aria-hidden="true">
        <div class="titanium-orb orb-graphite"></div>
        <div class="titanium-orb orb-studio-white"></div>
        <div class="titanium-orb orb-cool-silver"></div>
        <div class="titanium-orb orb-soft-charcoal"></div>
    </div>

    <div class="relative z-10 mx-auto max-w-[1440px] p-3 sm:p-5 lg:p-6">
        <div class="glass-outer-frame rounded-[28px] p-4 sm:p-5 lg:p-6">
            {{-- Top Floating Pill Bar (Logo hanya di sini — tidak diduplikasi di sidebar) --}}
            <header class="glass-surface mb-5 flex flex-wrap items-center justify-between gap-3 rounded-full px-4 py-2.5 sm:px-5">
                <div class="flex items-center gap-3 sm:gap-4">
                    <button
                        type="button"
                        data-sidebar-toggle
                        aria-label="Buka menu navigasi"
                        class="btn-glass inline-flex h-9 w-9 items-center justify-center rounded-full lg:hidden"
                    >
                        <svg class="h-4 w-4 text-[#1D1D1F]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                            <path d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                    </button>

                    <a href="{{ $dashboardUrl }}" class="shrink-0">
                        <x-brand-logo :size="36" />
                    </a>

                    <span class="hidden text-xs font-medium text-[#6E6E73] xl:inline-block">
                        @yield('topbar_context', 'Selamat bertugas, ' . ($user?->name ?? 'Petugas'))
                    </span>
                </div>

                {{-- Search Bar Top Pill --}}
                <form action="{{ $dashboardUrl }}" method="GET" class="order-3 w-full md:order-2 md:max-w-md md:flex-1">
                    <label for="topbar-search" class="sr-only">Cari nomor nota, kode lacak, atau nama pelanggan</label>
                    <div class="relative flex items-center">
                        <svg class="pointer-events-none absolute left-3.5 h-4 w-4 text-[#6E6E73]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" />
                        </svg>
                        <input
                            id="topbar-search"
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="Cari nomor nota, kode lacak, atau nama pelanggan..."
                            class="glass-input w-full rounded-full py-2 pl-10 pr-4 text-xs font-medium text-[#1D1D1F] placeholder:text-[#6E6E73]"
                        >
                    </div>
                </form>

                {{-- Role & Identity Pill --}}
                <div class="order-2 flex items-center gap-2.5 md:order-3">
                    <span class="inline-flex items-center rounded-full bg-[#1D1D1F] px-3 py-1 font-mono text-[10px] font-bold tracking-wider text-white">
                        {{ $roleBadge }}
                    </span>
                    <span class="hidden text-xs font-semibold text-[#1D1D1F] sm:inline-block">
                        {{ $user?->name ?? 'Tamu' }}
                    </span>
                </div>
            </header>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-start">
                {{-- Mobile Drawer Backdrop --}}
                <div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-[#1D1D1F]/25 backdrop-blur-xs lg:hidden"></div>

                {{-- Collapsible Clear Frosted Light Glass Sidebar (72px Collapsed ↔ 292px Expanded V10) --}}
                <aside
                    id="app-sidebar"
                    aria-label="Navigasi Utama"
                    class="glass-sidebar-clear fixed inset-y-4 left-4 z-40 flex w-[292px] -translate-x-full items-stretch overflow-hidden rounded-[28px] transition-transform duration-200 lg:sticky lg:top-6 lg:z-10 lg:shrink-0 lg:translate-x-0"
                >
                    {{-- Left Pane: Toggle Header, Search ⌘K, Nav Menu, Beban Gudang, & Footer --}}
                    <div class="sidebar-nav-pane flex flex-col justify-between">
                        <div class="space-y-2.5">
                            {{-- Top Toggle Bar (No Duplicate Logo) --}}
                            <div class="flex h-10 items-center justify-between">
                                <span class="sidebar-label pl-1 text-xs font-bold tracking-tight text-[#1D1D1F]">
                                    Menu Utama
                                </span>
                                <button
                                    type="button"
                                    data-sidebar-collapse-toggle
                                    aria-expanded="false"
                                    aria-label="Perluas atau kecilkan sidebar"
                                    title="Perluas / Kecilkan sidebar"
                                    class="sidebar-nav-item mx-auto flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-full border border-white/80 bg-white/65 text-[#1D1D1F] shadow-xs hover:bg-white lg:mx-0 lg:ml-auto lg:mr-[4px]"
                                >
                                    <svg class="sidebar-chevron h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m9 18 6-6-6-6" />
                                    </svg>
                                </button>
                            </div>

                            {{-- Recessed Search ⌘K Trigger (Hanya tampil saat Expanded) --}}
                            <button
                                type="button"
                                data-focus-search
                                class="sidebar-recessed flex w-full cursor-pointer items-center justify-between rounded-xl border border-white/65 bg-black/[0.04] px-2.5 text-left transition hover:bg-black/[0.07]"
                            >
                                <span class="inline-flex items-center gap-2 text-[11px] font-medium text-[#52525B]">
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="11" cy="11" r="7" />
                                        <path d="m20 20-3.5-3.5" />
                                    </svg>
                                    <span>Cari cepat...</span>
                                </span>
                                <kbd class="rounded-md bg-white/75 px-1.5 py-0.5 font-mono text-[10px] font-bold text-[#1D1D1F]">
                                    ⌘K
                                </kbd>
                            </button>

                            {{-- Menu Navigasi Sesuai Peran --}}
                            <nav class="space-y-1">
                                {{-- Dashboard --}}
                                <a
                                    href="{{ $dashboardUrl }}"
                                    title="Dashboard"
                                    class="sidebar-nav-item {{ request()->routeIs('dashboard') ? 'bg-[#1D1D1F] text-white shadow-sm font-semibold' : 'text-[#52525B] hover:bg-white/50 hover:text-[#1D1D1F] font-medium' }} flex h-11 items-center rounded-xl"
                                >
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center">
                                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                            <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                            <rect x="3" y="14" width="7" height="7" rx="1.5" />
                                            <rect x="14" y="14" width="7" height="7" rx="1.5" />
                                        </svg>
                                    </span>
                                    <span class="sidebar-label pr-2.5 text-xs">Dashboard</span>
                                </a>

                                {{-- Gudang Cucian (Zona Dyandra — guarded) --}}
                                <a
                                    href="{{ $gudangUrl }}"
                                    title="Gudang Cucian"
                                    class="sidebar-nav-item {{ request()->routeIs('laundry-storages.*', 'laundry-items.*') ? 'bg-[#1D1D1F] text-white shadow-sm font-semibold' : 'text-[#52525B] hover:bg-white/50 hover:text-[#1D1D1F] font-medium' }} {{ $gudangUrl === '#' ? 'opacity-70' : '' }} flex h-11 items-center rounded-xl"
                                >
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center">
                                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                                            <path d="m3.3 7 8.7 5 8.7-5M12 22V12" />
                                        </svg>
                                    </span>
                                    <span class="sidebar-label pr-2.5 text-xs">Gudang Cucian</span>
                                </a>

                                @if (in_array($role, ['pemilik', 'manajemen_gudang', 'manajemen'], true))
                                    {{-- Master Rak (Zona Syahdan — guarded) --}}
                                    <a
                                        href="{{ $racksUrl }}"
                                        title="Master Rak"
                                        class="sidebar-nav-item {{ request()->routeIs('racks.*') ? 'bg-[#1D1D1F] text-white shadow-sm font-semibold' : 'text-[#52525B] hover:bg-white/50 hover:text-[#1D1D1F] font-medium' }} {{ $racksUrl === '#' ? 'opacity-70' : '' }} flex h-11 items-center rounded-xl"
                                    >
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center">
                                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <rect x="3" y="4" width="18" height="16" rx="2" />
                                                <path d="M3 10h18M9 4v16M15 4v16" />
                                            </svg>
                                        </span>
                                        <span class="sidebar-label pr-2.5 text-xs">Master Rak</span>
                                    </a>

                                    {{-- Histori Penyimpanan (Zona Jefri — guarded) --}}
                                    <a
                                        href="{{ $historyUrl }}"
                                        title="Histori Penyimpanan"
                                        class="sidebar-nav-item {{ request()->routeIs('storage-logs.*', 'storage-history.*') ? 'bg-[#1D1D1F] text-white shadow-sm font-semibold' : 'text-[#52525B] hover:bg-white/50 hover:text-[#1D1D1F] font-medium' }} {{ $historyUrl === '#' ? 'opacity-70' : '' }} flex h-11 items-center rounded-xl"
                                    >
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center">
                                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                                                <path d="M3 3v5h5M12 7v5l3 2" />
                                            </svg>
                                        </span>
                                        <span class="sidebar-label pr-2.5 text-xs">Histori Penyimpanan</span>
                                    </a>

                                    {{-- Persetujuan Hapus (Zona Adhwa — guarded) --}}
                                    <a
                                        href="{{ $deleteReqUrl }}"
                                        title="Persetujuan Hapus"
                                        class="sidebar-nav-item {{ request()->routeIs('delete-requests.*') ? 'bg-[#1D1D1F] text-white shadow-sm font-semibold' : 'text-[#52525B] hover:bg-white/50 hover:text-[#1D1D1F] font-medium' }} {{ $deleteReqUrl === '#' ? 'opacity-70' : '' }} flex h-11 items-center rounded-xl"
                                    >
                                        <span class="relative flex h-11 w-11 shrink-0 items-center justify-center">
                                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                                <path d="M12 8v4M12 16h.01" />
                                            </svg>
                                            @if ($pendingDeleteCount > 0)
                                                <span
                                                    class="sidebar-pending-dot absolute top-2.5 right-2.5 h-2 w-2 rounded-full bg-[#D70015] ring-2 ring-white"
                                                    aria-hidden="true"
                                                ></span>
                                            @endif
                                        </span>
                                        <span class="sidebar-label flex flex-1 items-center justify-between gap-2 pr-2.5 text-xs">
                                            <span class="truncate">Persetujuan Hapus</span>
                                            @if ($pendingDeleteCount > 0)
                                                <span class="sidebar-pending-count items-center justify-center rounded-full bg-[#D70015] px-1.5 py-0.5 font-mono text-[10px] font-bold leading-none text-white">
                                                    {{ $pendingDeleteCount }}
                                                </span>
                                            @endif
                                        </span>
                                    </a>
                                @endif

                                @if ($role === 'pemilik')
                                    {{-- Layanan & Tarif (Zona Adhwa — guarded) --}}
                                    <a
                                        href="{{ $servicesUrl }}"
                                        title="Layanan &amp; Tarif"
                                        class="sidebar-nav-item {{ request()->routeIs('service-categories.*', 'services.*') ? 'bg-[#1D1D1F] text-white shadow-sm font-semibold' : 'text-[#52525B] hover:bg-white/50 hover:text-[#1D1D1F] font-medium' }} {{ $servicesUrl === '#' ? 'opacity-70' : '' }} flex h-11 items-center rounded-xl"
                                    >
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center">
                                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z" />
                                                <path d="M7 7h.01" />
                                            </svg>
                                        </span>
                                        <span class="sidebar-label pr-2.5 text-xs">Layanan &amp; Tarif</span>
                                    </a>

                                    {{-- Manajemen User (Zona Raffata — Eksklusif Pemilik) --}}
                                    <a
                                        href="{{ $usersUrl }}"
                                        title="Manajemen User"
                                        class="sidebar-nav-item {{ request()->routeIs('users.*') ? 'bg-[#1D1D1F] text-white shadow-sm font-semibold' : 'text-[#52525B] hover:bg-white/50 hover:text-[#1D1D1F] font-medium' }} flex h-11 items-center rounded-xl"
                                    >
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center">
                                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                                <circle cx="9" cy="7" r="4" />
                                                <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                                            </svg>
                                        </span>
                                        <span class="sidebar-label pr-2.5 text-xs">Manajemen User</span>
                                    </a>

                                    {{-- Laporan (Khusus Pemilik — guarded dengan Route::has) --}}
                                    <a
                                        href="{{ $reportsUrl }}"
                                        title="Laporan"
                                        class="sidebar-nav-item {{ request()->routeIs('reports.*') ? 'bg-[#1D1D1F] text-white shadow-sm font-semibold' : 'text-[#52525B] hover:bg-white/50 hover:text-[#1D1D1F] font-medium' }} {{ $reportsUrl === '#' ? 'opacity-70' : '' }} flex h-11 items-center rounded-xl"
                                    >
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center">
                                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 3v18h18" />
                                                <path d="M18 17V9" />
                                                <path d="M13 17V5" />
                                                <path d="M8 17v-3" />
                                            </svg>
                                        </span>
                                        <span class="sidebar-label pr-2.5 text-xs">Laporan</span>
                                    </a>
                                @endif
                            </nav>
                        </div>

                        {{-- Bottom Cluster: Recessed Beban Gudang Card + Profil User + Logout --}}
                        <div class="mt-4 space-y-2.5">
                            <div class="sidebar-recessed rounded-2xl border border-white/65 bg-black/[0.04] px-3">
                                <div class="mb-1.5 flex items-center justify-between text-[11px]">
                                    <span class="font-semibold text-[#52525B]">Beban Gudang</span>
                                    <span class="font-mono font-bold text-[#1D1D1F]">{{ $sidebarLoadPct }}%</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#1D1D1F]/10">
                                    @if ($sidebarLoadPct > 0)
                                        <div class="h-full rounded-full bg-[#1D1D1F]" style="width: {{ $sidebarLoadPct }}%"></div>
                                    @endif
                                </div>
                            </div>

                            <div class="space-y-1.5 border-t border-[#1D1D1F]/10 pt-2.5">
                                <div class="flex h-11 items-center" title="{{ ($user?->name ?? 'Petugas') . ' · ' . $roleDisplay }}">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-full border border-white/85 bg-[#1D1D1F]/8 font-mono text-[11px] font-bold text-[#1D1D1F]">
                                            {{ $userInitials }}
                                        </span>
                                    </span>
                                    <div class="sidebar-label min-w-0 pr-2 leading-tight">
                                        <p class="truncate text-xs font-semibold text-[#1D1D1F]">
                                            {{ $user?->name ?? 'Petugas' }}
                                        </p>
                                        <p class="truncate text-[10px] font-medium text-[#52525B]">
                                            {{ $roleDisplay }}
                                        </p>
                                    </div>
                                </div>

                                <form action="{{ $logoutUrl }}" method="POST">
                                    @csrf
                                    <button
                                        type="submit"
                                        title="Logout"
                                        class="sidebar-nav-item btn-danger-soft flex h-11 w-full cursor-pointer items-center rounded-xl border border-transparent text-[#52525B]"
                                    >
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center">
                                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                                <polyline points="16 17 21 12 16 7" />
                                                <line x1="21" y1="12" x2="9" y2="12" />
                                            </svg>
                                        </span>
                                        <span class="sidebar-label pr-2.5 text-xs font-semibold">Logout</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Right AKSI Strip (V10 — Tampil di Mode Expanded / Mobile Drawer) --}}
                    <div class="sidebar-aksi-strip flex flex-col items-center gap-3 bg-white/70 backdrop-blur-xl">
                        <span class="font-mono text-[9px] font-bold tracking-wider text-[#52525B] uppercase">
                            AKSI
                        </span>

                        <a
                            href="{{ $gudangCreateUrl }}"
                            title="Input Cucian"
                            class="{{ $gudangCreateUrl === '#' ? 'opacity-65' : '' }} flex h-10 w-10 items-center justify-center rounded-xl border border-[#1D1D1F]/8 bg-white/85 text-[#1D1D1F] shadow-xs transition hover:bg-white"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M12 5v14M5 12h14" />
                            </svg>
                        </a>

                        <a
                            href="{{ $publicUrl }}"
                            title="Cek Kode Lacak Publik"
                            class="{{ $publicUrl === '#' ? 'opacity-65' : '' }} flex h-10 w-10 items-center justify-center rounded-xl border border-[#1D1D1F]/8 bg-white/85 text-[#1D1D1F] shadow-xs transition hover:bg-white"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="7" />
                                <path d="m20 20-3.5-3.5" />
                            </svg>
                        </a>

                        @if ($role === 'pemilik')
                            <a
                                href="{{ $usersCreateUrl }}"
                                title="Tambah Staf"
                                class="flex h-10 w-10 items-center justify-center rounded-xl border border-[#1D1D1F]/8 bg-white/85 text-[#1D1D1F] shadow-xs transition hover:bg-white"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                    <circle cx="8.5" cy="7" r="4" />
                                    <path d="M20 8v6M17 11h6" />
                                </svg>
                            </a>

                            <a
                                href="{{ $reportsUrl }}"
                                title="Laporan"
                                class="{{ $reportsUrl === '#' ? 'opacity-65' : '' }} flex h-10 w-10 items-center justify-center rounded-xl border border-[#1D1D1F]/8 bg-white/85 text-[#1D1D1F] shadow-xs transition hover:bg-white"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 3v18h18" />
                                    <path d="M18 17V9" />
                                    <path d="M13 17V5" />
                                    <path d="M8 17v-3" />
                                </svg>
                            </a>
                        @endif
                    </div>
                </aside>

                {{-- Main Workspace --}}
                <main class="min-w-0 flex-1 space-y-5">
                    @if (session('success') || session('status'))
                        <div role="status" class="glass-surface animate-glass-in flex items-center gap-2.5 rounded-2xl px-4 py-3 text-xs font-medium text-[#1D1D1F]">
                            <span class="status-dot dot-success"></span>
                            <span>{{ session('success') ?? session('status') }}</span>
                        </div>
                    @endif

                    @if (session('error'))
                        <div role="alert" class="glass-surface animate-glass-in flex items-center gap-2.5 rounded-2xl px-4 py-3 text-xs font-medium text-[#1D1D1F]">
                            <span class="status-dot dot-danger"></span>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    </div>
</body>
</html>
