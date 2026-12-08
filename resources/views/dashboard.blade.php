@extends('layouts.app')

@section('title', 'Dashboard — Rak Boim')

@section('content')
    @php
        $capPct = (int) ($warehouseCapacity['percentage'] ?? 0);
        $capBarColor = match (true) {
            $capPct >= 100 => 'bg-[#D70015]',
            $capPct > 80 => 'bg-[#D97706]',
            default => 'bg-[#1D1D1F]',
        };
        $deleteReqUrl = \Illuminate\Support\Facades\Route::has('delete-requests.index')
            ? route('delete-requests.index')
            : null;
        $boardCols = $boardColumns ?? [];
    @endphp

    {{-- Row 1: 4 Kartu KPI Liquid Glass Terpisah --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Statistik Operasional Utama">
        <article class="liquid-card glass-surface glass-kpi-primary glass-card-hover animate-glass-in flex flex-col justify-between rounded-[22px] p-5">
            <span class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-[#52525B] uppercase">
                <span class="status-dot dot-obsidian"></span>
                Total Cucian Aktif
            </span>
            <p
                class="mt-3 font-mono text-3xl font-bold tracking-tight text-[#1D1D1F]"
                data-countup="{{ $kpis['total_active'] }}"
            >
                {{ $kpis['total_active'] }}
            </p>
            <span class="mt-2 text-xs text-[#52525B]">Berada di rak gudang</span>
        </article>

        <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-1 flex flex-col justify-between rounded-[22px] p-5">
            <span class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-[#52525B] uppercase">
                <span class="status-dot dot-warning"></span>
                Belum Diambil
            </span>
            <p
                class="mt-3 font-mono text-3xl font-bold tracking-tight text-[#1D1D1F]"
                data-countup="{{ $kpis['unclaimed'] }}"
            >
                {{ $kpis['unclaimed'] }}
            </p>
            <span class="mt-2 text-xs text-[#52525B]">Menunggu diambil</span>
        </article>

        <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-2 flex flex-col justify-between rounded-[22px] p-5">
            <span class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-[#52525B] uppercase">
                <span class="status-dot dot-success"></span>
                Sudah Diambil
            </span>
            <p
                class="mt-3 font-mono text-3xl font-bold tracking-tight text-[#1D1D1F]"
                data-countup="{{ $kpis['claimed'] }}"
            >
                {{ $kpis['claimed'] }}
            </p>
            <span class="mt-2 text-xs text-[#52525B]">Telah diserahkan</span>
        </article>

        <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-3 flex flex-col justify-between rounded-[22px] p-5">
            <span class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-[#52525B] uppercase">
                <span class="status-dot dot-danger"></span>
                Pending Hapus
            </span>
            <p
                class="mt-3 font-mono text-3xl font-bold tracking-tight text-[#1D1D1F]"
                data-countup="{{ $kpis['pending_delete'] }}"
            >
                {{ $kpis['pending_delete'] }}
            </p>
            @if ($deleteReqUrl && $user->hasRole('pemilik', 'manajemen_gudang'))
                <a href="{{ $deleteReqUrl }}" class="mt-2 text-xs font-semibold text-[#1D1D1F] hover:underline">
                    Ajuan dari Kasir &rarr;
                </a>
            @else
                <span class="mt-2 text-xs text-[#52525B]">Ajuan dari Kasir</span>
            @endif
        </article>
    </section>

    {{-- Row 2: Ringkasan Gudang + Monitor Beban Rak Horizontal (scaleX) --}}
    <section class="grid grid-cols-1 gap-4 xl:grid-cols-12" aria-label="Ringkasan Gudang dan Beban Rak">
        <div class="liquid-card glass-surface glass-card-hover animate-glass-in delay-1 flex flex-col justify-between rounded-[24px] p-5 xl:col-span-6">
            <div>
                <span class="text-[11px] font-semibold tracking-wide text-[#52525B]">
                    {{ $roleHeadline['eyebrow'] }}
                </span>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-[#1D1D1F]">
                    {{ $roleHeadline['title'] }}
                </h1>
                <p class="mt-1.5 text-xs leading-relaxed text-[#52525B]">
                    {{ $roleHeadline['description'] }}
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    @foreach ($quickActions as $action)
                        <a
                            href="{{ $action['url'] }}"
                            class="{{ $action['variant'] === 'primary' ? 'btn-obsidian' : 'btn-glass liquid-pill' }} {{ $action['enabled'] ? '' : 'opacity-60' }} px-4 py-2 text-xs"
                            @if (! $action['enabled']) title="Menunggu integrasi modul tim terkait" @endif
                        >
                            {{ $action['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 border-t border-[#1D1D1F]/10 pt-4">
                <div class="mb-2 flex items-center justify-between text-xs">
                    <span class="font-medium text-[#52525B]">Kapasitas Gudang</span>
                    <span class="font-mono font-semibold text-[#1D1D1F]">
                        {{ number_format((float) $warehouseCapacity['current_load_kg'], 1) }}
                        /
                        {{ number_format((float) $warehouseCapacity['max_capacity_kg'], 0) }} Kg
                        &middot; {{ $capPct }}%
                    </span>
                </div>

                <div
                    class="h-2.5 w-full overflow-hidden rounded-full bg-[#1D1D1F]/8"
                    role="progressbar"
                    aria-valuenow="{{ $capPct }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-label="Persentase kapasitas gudang"
                >
                    @if ($capPct > 0)
                        <div
                            class="animate-bar-x {{ $capBarColor }} h-full rounded-full"
                            style="--bar-index: 0; width: {{ $capPct }}%"
                        ></div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Monitor Beban Rak Horizontal scaleX Staggered (0% Wajib Kosong Tanpa Titik Sisa) --}}
        <div class="liquid-card glass-surface glass-card-hover animate-glass-in delay-2 flex flex-col justify-between rounded-[24px] p-5 xl:col-span-6">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[#1D1D1F]">Monitor Beban Rak</h2>
                    <p class="mt-0.5 text-[11px] text-[#52525B]">
                        {{ $hasRacksTable ? 'Utilisasi beban horizontal 6 slot rak' : 'Mode siaga (tabel rak belum tersedia)' }}
                    </p>
                </div>
                <span class="liquid-pill glass-pill rounded-full px-3 py-1 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                    {{ $hasRacksTable ? $racks->count() . ' Slot Aktif' : '6 Slot Siaga' }}
                </span>
            </div>

            <div class="mt-4 space-y-2.5">
                @foreach ($racks as $rack)
                    @php
                        $pct = (int) ($rack['percentage'] ?? 0);
                        $pctClass = match (true) {
                            $pct >= 100 => 'text-[#D70015]',
                            $pct > 80 => 'text-[#D97706]',
                            $pct === 0 => 'text-[#52525B]',
                            default => 'text-[#1D1D1F]',
                        };
                        $fillClass = match (true) {
                            $pct >= 100 => 'bg-[#D70015]',
                            $pct > 80 => 'bg-[#D97706]',
                            default => 'bg-[#1D1D1F]',
                        };
                    @endphp
                    <div
                        class="grid grid-cols-[54px_1fr_40px] items-center gap-3"
                        title="{{ $rack['rack_code'] }}: {{ $rack['current_load_kg'] }} / {{ $rack['max_capacity_kg'] }} Kg"
                    >
                        <span class="font-mono text-[11px] font-bold text-[#52525B]">
                            {{ $rack['rack_code'] }}
                        </span>

                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-[#1D1D1F]/8">
                            @if ($pct > 0)
                                <div
                                    class="animate-bar-x {{ $fillClass }} h-full rounded-full"
                                    style="--bar-index: {{ $loop->index + 1 }}; width: {{ $pct }}%"
                                ></div>
                            @endif
                        </div>

                        <span class="{{ $pctClass }} text-right font-mono text-[11px] font-semibold">
                            {{ $pct }}%
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Row 3: Fluid Workspace — Segmented View Switcher (List | Board) + Cascade + Dark Hover Tooltip --}}
    <section class="liquid-card glass-surface animate-glass-in delay-3 rounded-[24px] p-5" aria-label="Daftar Cucian Aktif di Gudang">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold tracking-tight text-[#1D1D1F]">
                    Daftar Cucian Aktif di Gudang
                </h2>
                <p class="mt-0.5 text-xs text-[#52525B]">
                    @if ($search !== '')
                        Hasil pencarian untuk kata kunci "<span class="font-mono font-semibold text-[#1D1D1F]">{{ $search }}</span>"
                    @else
                        Menampilkan cucian aktif beserta kode lacak dan posisi rak gudang.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($search !== '')
                    <a href="{{ route('dashboard') }}" class="btn-glass liquid-pill px-3.5 py-1.5 text-xs">
                        Reset Filter
                    </a>
                @endif

                <span class="liquid-pill glass-pill rounded-full px-3 py-1 font-mono text-[11px] font-medium text-[#52525B]">
                    {{ $activeItems->count() }} data ditampilkan
                </span>

                {{-- Segmented View Switcher (List | Board — Dilarang Timeline) --}}
                <div
                    class="segmented-track liquid-pill"
                    data-segmented-switcher
                    data-storage-key="rakboim_workspace_view"
                    role="group"
                    aria-label="Beralih mode tampilan List atau Board"
                >
                    <span class="segmented-indicator" aria-hidden="true"></span>
                    <button type="button" data-view-target="list" aria-pressed="true" class="segmented-btn cursor-pointer">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round">
                            <line x1="8" y1="6" x2="21" y2="6" />
                            <line x1="8" y1="12" x2="21" y2="12" />
                            <line x1="8" y1="18" x2="21" y2="18" />
                            <line x1="3" y1="6" x2="3.01" y2="6" />
                            <line x1="3" y1="12" x2="3.01" y2="12" />
                            <line x1="3" y1="18" x2="3.01" y2="18" />
                        </svg>
                        <span>List</span>
                    </button>
                    <button type="button" data-view-target="board" aria-pressed="false" class="segmented-btn cursor-pointer">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="18" rx="1.5" />
                            <rect x="14" y="3" width="7" height="12" rx="1.5" />
                        </svg>
                        <span>Board</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Mode List --}}
        <div data-view-panel="list">
            @if ($activeItems->isEmpty())
                <div class="liquid-pill rounded-2xl px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-[#1D1D1F]">
                        {{ $hasLaundryTable ? 'Belum ada data cucian aktif yang cocok.' : 'Data transaksi cucian belum tersedia.' }}
                    </p>
                    <p class="mt-1 text-xs text-[#52525B]">
                        {{ $hasLaundryTable ? 'Tambahkan transaksi baru atau sesuaikan kata kunci pencarian Anda.' : 'Dashboard beroperasi dalam mode defensif menunggu migrasi tabel transaksi gudang.' }}
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-[#1D1D1F]/10 text-[11px] font-semibold tracking-wider text-[#52525B] uppercase">
                                <th class="px-3 py-3">No. Nota</th>
                                <th class="px-3 py-3">Pelanggan &amp; Kode Lacak</th>
                                <th class="px-3 py-3">Layanan</th>
                                <th class="px-3 py-3">Berat / Qty</th>
                                <th class="px-3 py-3">Kode Rak</th>
                                <th class="px-3 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#1D1D1F]/8">
                            @foreach ($activeItems as $item)
                                <tr
                                    tabindex="0"
                                    data-hover-tooltip
                                    data-tip-tracking="{{ $item['tracking_code'] }}"
                                    data-tip-rack="{{ $item['rack_code'] }}"
                                    data-tip-status="{{ $item['status_label'] }}"
                                    data-tip-nota="{{ $item['nota_code'] }}"
                                    @if (! empty($item['detail_url'])) data-tip-url="{{ $item['detail_url'] }}" @endif
                                    style="--stagger-index: {{ $loop->index }}"
                                    class="cascade-item cursor-pointer transition hover:bg-white/65 focus:bg-white/65 focus:outline-none"
                                >
                                    <td class="px-3 py-3.5 font-mono font-bold text-[#1D1D1F]">
                                        {{ $item['nota_code'] }}
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <div class="font-semibold text-[#1D1D1F]">{{ $item['customer_name'] }}</div>
                                        <div class="mt-0.5 font-mono text-[11px] text-[#52525B]">
                                            {{ $item['tracking_code'] }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5 text-[#4B4B50]">
                                        {{ $item['service_name'] }}
                                    </td>
                                    <td class="px-3 py-3.5 font-mono font-medium text-[#1D1D1F]">
                                        {{ $item['weight_label'] }}
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span class="liquid-pill glass-pill inline-flex rounded-lg px-2.5 py-1 font-mono text-[11px] font-bold text-[#1D1D1F]">
                                            {{ $item['rack_code'] }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span class="status-pill liquid-pill">
                                            <span class="status-dot {{ $item['status_tone'] === 'success' ? 'dot-success' : 'dot-warning' }}"></span>
                                            <span>{{ $item['status_label'] }}</span>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Mode Board: 3 Kolom Status Operasional (Diproses, Siap Diambil, Sudah Diambil) --}}
        <div data-view-panel="board" class="hidden">
            @php
                $totalBoardCount = collect($boardCols)->sum(fn (array $col): int => $col['items']->count());
            @endphp
            @if (! $hasLaundryTable && $totalBoardCount === 0)
                <div class="liquid-pill rounded-2xl px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-[#1D1D1F]">Data transaksi cucian belum tersedia.</p>
                    <p class="mt-1 text-xs text-[#52525B]">
                        Mode Board siap mengelompokkan nota ke kolom Diproses, Siap Diambil, dan Sudah Diambil setelah tabel transaksi aktif.
                    </p>
                </div>
            @endif

            <div class="{{ ! $hasLaundryTable && $totalBoardCount === 0 ? 'mt-4' : '' }} grid grid-cols-1 gap-4 lg:grid-cols-3">
                @foreach ($boardCols as $col)
                    <div class="liquid-card glass-surface rounded-2xl p-3.5">
                        <div class="mb-3 flex items-center justify-between gap-2 px-1">
                            <span class="inline-flex items-center gap-2 text-xs font-bold text-[#1D1D1F]">
                                <span class="status-dot {{ $col['dot'] }}"></span>
                                <span>{{ $col['label'] }}</span>
                            </span>
                            <span class="liquid-pill glass-pill rounded-full px-2.5 py-0.5 font-mono text-[10px] font-bold text-[#1D1D1F]">
                                {{ $col['items']->count() }}
                            </span>
                        </div>

                        <div class="space-y-2.5">
                            @forelse ($col['items'] as $card)
                                <article
                                    tabindex="0"
                                    data-hover-tooltip
                                    data-tip-tracking="{{ $card['tracking_code'] }}"
                                    data-tip-rack="{{ $card['rack_code'] }}"
                                    data-tip-status="{{ $card['status_label'] }}"
                                    data-tip-nota="{{ $card['nota_code'] }}"
                                    @if (! empty($card['detail_url'])) data-tip-url="{{ $card['detail_url'] }}" @endif
                                    style="--stagger-index: {{ $loop->index }}"
                                    class="liquid-card glass-surface glass-card-hover cascade-item cursor-pointer rounded-2xl p-3.5 focus:outline-none"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono text-[11px] font-bold text-[#1D1D1F]">
                                            {{ $card['nota_code'] }}
                                        </span>
                                        <span class="rounded-md bg-[#1D1D1F]/[0.06] px-2 py-0.5 font-mono text-[10px] font-bold text-[#1D1D1F]">
                                            {{ $card['rack_code'] }}
                                        </span>
                                    </div>

                                    <p class="mt-1.5 text-xs font-semibold text-[#1D1D1F]">
                                        {{ $card['customer_name'] }}
                                    </p>
                                    <p class="mt-0.5 truncate font-mono text-[10px] text-[#52525B]">
                                        {{ $card['tracking_code'] }} &middot; {{ $card['service_name'] }}
                                    </p>

                                    <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-[#1D1D1F]/6 pt-1.5">
                                        <span class="font-mono text-[10px] font-bold text-[#1D1D1F]">
                                            {{ $card['weight_label'] }}
                                        </span>
                                        <span class="status-pill liquid-pill py-0.5 text-[10px]">
                                            <span class="status-dot {{ $card['status_tone'] === 'success' ? 'dot-success' : 'dot-warning' }}"></span>
                                            <span>{{ $card['status_label'] }}</span>
                                        </span>
                                    </div>
                                </article>
                            @empty
                                <div class="rounded-xl border border-dashed border-[#1D1D1F]/12 bg-white/35 px-3 py-6 text-center text-[11px] text-[#52525B]">
                                    Tidak ada nota pada status {{ $col['label'] }}.
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
