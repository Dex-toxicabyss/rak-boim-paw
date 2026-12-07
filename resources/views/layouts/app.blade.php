<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — Rak Boim')</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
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
    $racksUrl = $firstRoute(['racks.index']);
    $historyUrl = $firstRoute(['storage-logs.index', 'storage-history.index', 'reports.index']);
    $deleteReqUrl = $firstRoute(['delete-requests.index']);
    $servicesUrl = $firstRoute(['service-categories.index', 'services.index']);
    $usersUrl = $firstRoute(['users.index']);
    $publicUrl = $firstRoute(['public.tracking', 'cek-cucian']);
    $logoutUrl = $firstRoute(['logout']);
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
            {{-- Top Floating Pill Bar --}}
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

                {{-- Left Floating Pill Sidebar --}}
                <aside
                    id="app-sidebar"
                    aria-label="Navigasi Utama"
                    class="glass-surface fixed inset-y-4 left-4 z-40 flex w-60 -translate-x-full flex-col justify-between rounded-[24px] p-3.5 transition-transform duration-200 lg:sticky lg:top-6 lg:z-10 lg:w-56 lg:shrink-0 lg:translate-x-0"
                >
                    <nav class="space-y-1.5">
                        {{-- Dashboard (Semua role internal) --}}
                        <a
                            href="{{ $dashboardUrl }}"
                            class="{{ request()->routeIs('dashboard') ? 'bg-[#1D1D1F] text-white shadow-md' : 'text-[#1D1D1F] hover:bg-white/60' }} flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-xs font-semibold transition"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                <rect x="3" y="14" width="7" height="7" rx="1.5" />
                                <rect x="14" y="14" width="7" height="7" rx="1.5" />
                            </svg>
                            <span>Dashboard</span>
                        </a>

                        {{-- Gudang Cucian (Zona Dyandra — guarded) --}}
                        <a
                            href="{{ $gudangUrl }}"
                            class="{{ request()->routeIs('laundry-storages.*', 'laundry-items.*') ? 'bg-[#1D1D1F] text-white shadow-md' : 'text-[#1D1D1F] hover:bg-white/60' }} {{ $gudangUrl === '#' ? 'opacity-65' : '' }} flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-xs font-medium transition"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                                <path d="m3.3 7 8.7 5 8.7-5M12 22V12" />
                            </svg>
                            <span>Gudang Cucian</span>
                        </a>

                        @if (in_array($role, ['pemilik', 'manajemen_gudang', 'manajemen'], true))
                            {{-- Master Rak (Zona Syahdan — guarded) --}}
                            <a
                                href="{{ $racksUrl }}"
                                class="{{ request()->routeIs('racks.*') ? 'bg-[#1D1D1F] text-white shadow-md' : 'text-[#1D1D1F] hover:bg-white/60' }} {{ $racksUrl === '#' ? 'opacity-65' : '' }} flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-xs font-medium transition"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="16" rx="2" />
                                    <path d="M3 10h18M9 4v16M15 4v16" />
                                </svg>
                                <span>Master Rak</span>
                            </a>

                            {{-- Histori Penyimpanan (Zona Jefri — guarded) --}}
                            <a
                                href="{{ $historyUrl }}"
                                class="{{ request()->routeIs('storage-logs.*', 'storage-history.*', 'reports.*') ? 'bg-[#1D1D1F] text-white shadow-md' : 'text-[#1D1D1F] hover:bg-white/60' }} {{ $historyUrl === '#' ? 'opacity-65' : '' }} flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-xs font-medium transition"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                                    <path d="M3 3v5h5M12 7v5l3 2" />
                                </svg>
                                <span>Histori &amp; Laporan</span>
                            </a>

                            {{-- Persetujuan Hapus (Zona Adhwa — guarded) --}}
                            <a
                                href="{{ $deleteReqUrl }}"
                                class="{{ request()->routeIs('delete-requests.*') ? 'bg-[#1D1D1F] text-white shadow-md' : 'text-[#1D1D1F] hover:bg-white/60' }} {{ $deleteReqUrl === '#' ? 'opacity-65' : '' }} flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-xs font-medium transition"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                    <path d="M12 8v4M12 16h.01" />
                                </svg>
                                <span>Persetujuan Hapus</span>
                            </a>
                        @endif

                        @if ($role === 'pemilik')
                            {{-- Layanan & Tarif (Zona Adhwa — guarded) --}}
                            <a
                                href="{{ $servicesUrl }}"
                                class="{{ request()->routeIs('service-categories.*', 'services.*') ? 'bg-[#1D1D1F] text-white shadow-md' : 'text-[#1D1D1F] hover:bg-white/60' }} {{ $servicesUrl === '#' ? 'opacity-65' : '' }} flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-xs font-medium transition"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z" />
                                    <path d="M7 7h.01" />
                                </svg>
                                <span>Layanan &amp; Tarif</span>
                            </a>

                            {{-- Manajemen User (Zona Raffata — Eksklusif Pemilik) --}}
                            <a
                                href="{{ $usersUrl }}"
                                class="{{ request()->routeIs('users.*') ? 'bg-[#1D1D1F] text-white shadow-md' : 'text-[#1D1D1F] hover:bg-white/60' }} flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-xs font-semibold transition"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                                </svg>
                                <span>Manajemen User</span>
                            </a>
                        @endif

                        {{-- Cek Cucian Publik (Zona Syahdan — guarded) --}}
                        <a
                            href="{{ $publicUrl }}"
                            class="{{ $publicUrl === '#' ? 'opacity-65' : '' }} flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-xs font-medium text-[#1D1D1F] transition hover:bg-white/60"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                            <span>Cek Kode Lacak</span>
                        </a>
                    </nav>

                    <div class="mt-6 border-t border-[#1D1D1F]/10 pt-3.5">
                        <form action="{{ $logoutUrl }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="btn-glass btn-danger-glass w-full justify-start rounded-2xl px-3.5 py-2.5 text-xs font-semibold"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                    <polyline points="16 17 21 12 16 7" />
                                    <line x1="21" y1="12" x2="9" y2="12" />
                                </svg>
                                <span>Logout</span>
                            </button>
                        </form>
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
