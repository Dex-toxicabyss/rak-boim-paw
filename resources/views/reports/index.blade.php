@extends('layouts.app')

@section('title', 'Operational Reports - Rak Boim')
@section('topbar_context', 'Operational Reports · Owner Period Summary')

@section('content')
    <div class="space-y-5">
        {{-- Header & Period Filter --}}
        <section class="liquid-card glass-surface animate-glass-in rounded-[24px] p-5">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                <div>
                    <span class="font-mono text-[11px] font-semibold tracking-wider text-muted uppercase">
                        Owner Analytics · Period Report
                    </span>
                    <h1 class="mt-1 text-xl font-bold tracking-tight text-ink">
                        Operational Reports
                    </h1>
                    <p class="mt-1 text-xs text-muted">
                        Period-based summary of laundry placements, rack utilization, and movement logs.
                    </p>
                </div>

                <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-2">
                    <div>
                        <label for="start_date" class="mb-1 block font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">
                            Start Date
                        </label>
                        <input
                            type="date"
                            id="start_date"
                            name="start_date"
                            value="{{ $startDate->format('Y-m-d') }}"
                            class="glass-input rounded-full px-3.5 py-1.5 font-mono text-xs font-medium"
                        >
                    </div>
                    <div>
                        <label for="end_date" class="mb-1 block font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">
                            End Date
                        </label>
                        <input
                            type="date"
                            id="end_date"
                            name="end_date"
                            value="{{ $endDate->format('Y-m-d') }}"
                            class="glass-input rounded-full px-3.5 py-1.5 font-mono text-xs font-medium"
                        >
                    </div>
                    <button type="submit" class="btn-obsidian px-4 py-2 text-xs font-semibold">
                        Apply Filter
                    </button>
                    <a
                        href="{{ route('reports.export.csv', ['start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}"
                        class="btn-glass liquid-pill px-4 py-2 text-xs font-semibold"
                    >
                        Export CSV
                    </a>
                </form>
            </div>

            <div class="mt-3.5 flex flex-wrap items-center gap-2">
                <span class="inline-flex h-7 items-center rounded-full border border-ink/8 bg-ink/[0.045] px-3 font-mono text-[11px] font-semibold text-ink">
                    Period: {{ $startDate->format('d M Y') }} - {{ $endDate->format('d M Y') }}
                </span>
            </div>
        </section>

        <x-validation-summary />

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-1 rounded-[24px] p-5">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">Total Placements</p>
                <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-ink">{{ number_format($totalPlacements) }}</p>
                <p class="mt-1 text-[11px] text-muted">Placement entries recorded in this period.</p>
            </article>

            <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-1 rounded-[24px] p-5">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">Total Weight Placed</p>
                <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-ink">{{ number_format((float) $totalWeightKg, 2) }} kg</p>
                <p class="mt-1 text-[11px] text-muted">Combined verified weight entered into racks.</p>
            </article>

            <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-2 rounded-[24px] p-5">
                <div class="flex items-center gap-2">
                    <span class="status-dot dot-success"></span>
                    <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">Active Items in Racks</p>
                </div>
                <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-ink">{{ number_format($activeInRack) }}</p>
                <p class="mt-1 text-[11px] text-muted">Currently stored placements not yet released.</p>
            </article>

            <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-2 rounded-[24px] p-5">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">Orders in Period</p>
                <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-ink">{{ number_format($totalOrders) }}</p>
                <p class="mt-1 text-[11px] text-muted">Active receipts created during this period.</p>
            </article>
        </div>

        {{-- Rack Utilization Summary --}}
        <section class="liquid-card glass-surface animate-glass-in delay-2 rounded-[24px] p-5" aria-label="Rack Utilization Summary">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-ink">Rack Utilization Summary</h2>
                <p class="mt-0.5 text-xs text-muted">Current active load across every active warehouse rack.</p>
            </div>

            @if ($rackSummary->isEmpty())
                <div class="liquid-inset rounded-2xl px-6 py-8 text-center text-xs text-muted">
                    No active racks available for utilization summary.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-left text-xs">
                        <thead class="border-b border-ink/10 font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">
                            <tr>
                                <th class="pb-3 pr-4">Rack</th>
                                <th class="pb-3 px-3">Label</th>
                                <th class="pb-3 px-3">Active Load</th>
                                <th class="pb-3 px-3">Capacity</th>
                                <th class="pb-3 pl-3">Utilization</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink/8">
                            @foreach ($rackSummary as $rack)
                                @php
                                    $loadKg = (float) ($rack->beban_aktif ?? 0);
                                    $capKg = (float) $rack->kapasitas_kg;
                                    $pct = $capKg > 0 ? (int) min(100, max(0, round(($loadKg / $capKg) * 100))) : 0;
                                    $barColor = match (true) {
                                        $pct >= 100 => 'bg-danger',
                                        $pct > 80 => 'bg-warning',
                                        default => 'bg-ink',
                                    };
                                    $statusDot = match (true) {
                                        $pct >= 100 => 'dot-danger',
                                        $pct > 80 => 'dot-warning',
                                        default => 'dot-success',
                                    };
                                    $statusLabel = match (true) {
                                        $pct >= 100 => 'Full',
                                        $pct > 80 => '>80% Load',
                                        default => 'Available',
                                    };
                                @endphp
                                <tr
                                    style="--stagger-index: {{ min($loop->index, 11) }};"
                                    class="cascade-item transition hover:bg-white/40"
                                >
                                    <td class="py-3 pr-4">
                                        <span class="inline-flex items-center rounded-full border border-ink/8 bg-ink/[0.045] px-2.5 py-0.5 font-mono text-[11px] font-semibold text-ink">
                                            {{ $rack->kode_rak }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 font-semibold text-ink">{{ $rack->nama_rak }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 font-mono font-semibold text-ink">
                                        {{ number_format($loadKg, 1) }} kg
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 font-mono text-muted">
                                        {{ number_format($capKg, 1) }} kg
                                    </td>
                                    <td class="py-3 pl-3">
                                        <div class="flex items-center gap-3">
                                            <div class="h-1.5 min-w-24 flex-1 overflow-hidden rounded-full bg-ink/10">
                                                @if ($pct > 0)
                                                    <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                                                @endif
                                            </div>
                                            <span class="w-9 text-right font-mono text-[11px] font-semibold text-ink">{{ $pct }}%</span>
                                            <span class="status-pill liquid-pill">
                                                <span class="status-dot {{ $statusDot }}"></span>
                                                <span>{{ $statusLabel }}</span>
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Period Movement History --}}
        <section class="liquid-card glass-surface animate-glass-in delay-3 rounded-[24px] p-5" aria-label="Period Movement History">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-ink">Period Movement History</h2>
                <p class="mt-0.5 text-xs text-muted">Placements entered within the selected date range.</p>
            </div>

            @if ($logs->isEmpty())
                <div class="liquid-inset rounded-2xl px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-ink">No placement records found for this period.</p>
                    <p class="mt-1 text-xs text-muted">Try a wider date range to view earlier rack movements.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[780px] text-left text-xs">
                        <thead class="border-b border-ink/10 font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">
                            <tr>
                                <th class="pb-3 pr-4">Receipt</th>
                                <th class="pb-3 px-3">Rack</th>
                                <th class="pb-3 px-3">Weight</th>
                                <th class="pb-3 px-3">Recorded By</th>
                                <th class="pb-3 px-3">Entered At</th>
                                <th class="pb-3 pl-3">Released At</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink/8">
                            @foreach ($logs as $log)
                                <tr
                                    style="--stagger-index: {{ min($loop->index, 11) }};"
                                    class="cascade-item transition hover:bg-white/40"
                                >
                                    <td class="py-3 pr-4">
                                        <div class="font-mono text-xs font-semibold text-ink">
                                            {{ $log->cucian?->no_nota ?? '-' }}
                                        </div>
                                        <div class="mt-0.5 text-[11px] text-muted">
                                            {{ $log->cucian?->nama_pelanggan ?? 'Unknown' }}
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <span class="inline-flex items-center rounded-full border border-ink/8 bg-ink/[0.045] px-2.5 py-0.5 font-mono text-[11px] font-semibold text-ink">
                                            {{ $log->rak?->kode_rak ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 font-mono font-semibold text-ink">
                                        {{ number_format((float) $log->berat_kg, 2) }} kg
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-muted">
                                        {{ $log->pencatat?->name ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 font-mono text-muted">
                                        {{ $log->masuk_rak_pada?->format('Y-m-d H:i') ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap py-3 pl-3">
                                        @if ($log->keluar_rak_pada === null)
                                            <span class="status-pill liquid-pill">
                                                <span class="status-dot dot-success"></span>
                                                <span>Active</span>
                                            </span>
                                        @else
                                            <span class="font-mono text-muted">
                                                {{ $log->keluar_rak_pada->format('Y-m-d H:i') }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $logs->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
