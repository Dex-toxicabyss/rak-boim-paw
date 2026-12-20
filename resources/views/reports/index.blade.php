@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">
                Operational Reports
            </h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                Period-based summary of laundry placements, rack utilization, and movement logs.
            </p>
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="start_date" class="block text-[10px] font-medium uppercase tracking-wider text-slate-500 mb-1">Start Date</label>
                <input type="date" id="start_date" name="start_date" value="{{ $startDate->format('Y-m-d') }}" class="glass-input rounded-xl px-3 py-1.5 text-xs font-mono">
            </div>
            <div>
                <label for="end_date" class="block text-[10px] font-medium uppercase tracking-wider text-slate-500 mb-1">End Date</label>
                <input type="date" id="end_date" name="end_date" value="{{ $endDate->format('Y-m-d') }}" class="glass-input rounded-xl px-3 py-1.5 text-xs font-mono">
            </div>
            <button type="submit" class="btn-obsidian rounded-xl px-4 py-1.5 text-xs font-medium">
                Apply Filter
            </button>
            <a
                href="{{ route('reports.export.csv', ['start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}"
                class="btn-glass liquid-pill px-4 py-1.5 text-xs font-medium"
            >
                Export CSV
            </a>
        </form>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="liquid-card glass-surface rounded-2xl p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Placements</p>
            <p class="mt-2 font-mono text-2xl font-semibold text-slate-900 dark:text-white">{{ $totalPlacements }}</p>
        </div>
        <div class="liquid-card glass-surface rounded-2xl p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Weight Placed</p>
            <p class="mt-2 font-mono text-2xl font-semibold text-slate-900 dark:text-white">{{ number_format($totalWeightKg, 2) }} kg</p>
        </div>
        <div class="liquid-card glass-surface rounded-2xl p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Active Items in Racks</p>
            <p class="mt-2 font-mono text-2xl font-semibold text-emerald-600 dark:text-emerald-400">{{ $activeInRack }}</p>
        </div>
        <div class="liquid-card glass-surface rounded-2xl p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Orders in Period</p>
            <p class="mt-2 font-mono text-2xl font-semibold text-slate-900 dark:text-white">{{ $totalOrders }}</p>
        </div>
    </div>

    {{-- Placement Logs Table --}}
    <div class="liquid-card glass-surface rounded-2xl p-6">
        <h2 class="text-base font-semibold text-slate-900 dark:text-white mb-4">
            Period Movement History
        </h2>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/60 dark:divide-slate-700/60 text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="pb-3 pr-4">Receipt</th>
                        <th class="pb-3 pr-4">Rack</th>
                        <th class="pb-3 pr-4">Weight</th>
                        <th class="pb-3 pr-4">Recorded By</th>
                        <th class="pb-3 pr-4">Entered At</th>
                        <th class="pb-3">Released At</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/40 dark:divide-slate-700/40">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="py-3 pr-4 font-mono text-xs font-semibold text-slate-900 dark:text-white">
                                {{ $log->cucian?->no_nota ?? '-' }}
                            </td>
                            <td class="py-3 pr-4 font-mono text-xs text-slate-800 dark:text-slate-200">
                                {{ $log->rak?->kode_rak ?? '-' }}
                            </td>
                            <td class="py-3 pr-4 font-mono text-xs text-slate-800 dark:text-slate-200">
                                {{ number_format($log->berat_kg, 2) }} kg
                            </td>
                            <td class="py-3 pr-4 text-xs text-slate-600 dark:text-slate-300">
                                {{ $log->pencatat?->name ?? '-' }}
                            </td>
                            <td class="py-3 pr-4 font-mono text-xs text-slate-600 dark:text-slate-300">
                                {{ $log->masuk_rak_pada?->format('Y-m-d H:i') ?? '-' }}
                            </td>
                            <td class="py-3 font-mono text-xs text-slate-500 dark:text-slate-400">
                                {{ $log->keluar_rak_pada?->format('Y-m-d H:i') ?? 'Active' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                No placement records found for this period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection