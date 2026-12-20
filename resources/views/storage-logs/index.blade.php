@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">
                Rack Placement & History
            </h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                Assign ready laundry to active racks, transfer items, and track movement logs.
            </p>
        </div>
    </div>

    @if (session('success'))
        <div class="liquid-card glass-surface rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div data-error-shake class="liquid-card glass-surface rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-800 dark:text-rose-200">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Simpan Cucian ke Rak --}}
    <div class="liquid-card glass-surface rounded-2xl p-6">
        <h2 class="text-base font-semibold text-slate-900 dark:text-white mb-4">
            Place Laundry into Rack
        </h2>

        <form action="{{ route('storages.store') }}" method="POST" class="grid grid-cols-1 gap-4 md:grid-cols-4 md:items-end">
            @csrf

            <div>
                <label for="id_cucian" class="block text-xs font-medium uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                    Laundry Receipt
                </label>
                <select name="id_cucian" id="id_cucian" required class="glass-input w-full rounded-xl px-3 py-2 text-sm">
                    <option value="">Select receipt...</option>
                    @foreach ($cucians as $cucian)
                        <option value="{{ $cucian->id_cucian }}" @selected(old('id_cucian') == $cucian->id_cucian)>
                            {{ $cucian->no_nota }} — {{ $cucian->nama_pelanggan }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="id_rak" class="block text-xs font-medium uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                    Destination Rack
                </label>
                <select name="id_rak" id="id_rak" required class="glass-input w-full rounded-xl px-3 py-2 text-sm">
                    <option value="">Select rack...</option>
                    @foreach ($racks as $rack)
                        <option value="{{ $rack->id_rak }}" @selected(old('id_rak') == $rack->id_rak)>
                            {{ $rack->kode_rak }} — {{ $rack->nama_rak }} ({{ number_format($rack->kapasitas_kg, 1) }} kg)
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="berat_kg" class="block text-xs font-medium uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                    Verified Weight (kg)
                </label>
                <input
                    type="number"
                    name="berat_kg"
                    id="berat_kg"
                    step="0.01"
                    min="0.01"
                    value="{{ old('berat_kg') }}"
                    placeholder="e.g. 5.50"
                    required
                    class="glass-input font-mono w-full rounded-xl px-3 py-2 text-sm"
                >
            </div>

            <div>
                <button type="submit" class="btn-obsidian w-full rounded-xl px-4 py-2 text-sm font-medium">
                    Save to Rack
                </button>
            </div>
        </form>
    </div>

    {{-- Filter & Histori Penempatan Rak --}}
    <div class="liquid-card glass-surface rounded-2xl p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-5">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">
                Placement & Transfer Logs
            </h2>

            <form method="GET" action="{{ route('storages.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="rack_id" class="glass-input rounded-xl px-3 py-1.5 text-xs">
                    <option value="">All Racks</option>
                    @foreach ($racks as $rack)
                        <option value="{{ $rack->id_rak }}" @selected(request('rack_id') == $rack->id_rak)>
                            {{ $rack->kode_rak }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="glass-input rounded-xl px-3 py-1.5 text-xs">
                    <option value="">All Statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active in Rack</option>
                    <option value="released" @selected(request('status') === 'released')>Released / Moved</option>
                </select>

                <button type="submit" class="btn-glass liquid-pill px-3 py-1.5 text-xs font-medium">
                    Filter
                </button>

                @if (request()->hasAny(['rack_id', 'status']))
                    <a href="{{ route('storages.index') }}" class="text-xs text-slate-500 hover:text-slate-800 dark:text-slate-400">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/60 dark:divide-slate-700/60 text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="pb-3 pr-4">Receipt</th>
                        <th class="pb-3 pr-4">Rack</th>
                        <th class="pb-3 pr-4">Weight</th>
                        <th class="pb-3 pr-4">Recorded By</th>
                        <th class="pb-3 pr-4">Entered At</th>
                        <th class="pb-3 pr-4">Status</th>
                        <th class="pb-3 text-right">Transfer</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/40 dark:divide-slate-700/40">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="py-3 pr-4">
                                <div class="font-mono text-xs font-semibold text-slate-900 dark:text-white">
                                    {{ $log->cucian?->no_nota ?? '-' }}
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ $log->cucian?->nama_pelanggan ?? 'Unknown' }}
                                </div>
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
                            <td class="py-3 pr-4">
                                @if (is_null($log->keluar_rak_pada))
                                    <span class="status-pill bg-emerald-500/15 text-emerald-700 dark:text-emerald-300">
                                        Active
                                    </span>
                                @else
                                    <span class="status-pill bg-slate-500/15 text-slate-600 dark:text-slate-300">
                                        Released
                                    </span>
                                    <div class="mt-0.5 font-mono text-[10px] text-slate-400">
                                        {{ $log->keluar_rak_pada->format('Y-m-d H:i') }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 text-right">
                                @if (is_null($log->keluar_rak_pada))
                                    <form action="{{ route('storages.move', $log->id_penempatan) }}" method="POST" class="inline-flex items-center gap-1.5">
                                        @csrf
                                        <input type="hidden" name="id_rak_asal" value="{{ $log->id_rak }}">
                                        <select name="id_rak_tujuan" required class="glass-input rounded-lg px-2 py-1 text-xs">
                                            <option value="">Move to...</option>
                                            @foreach ($racks as $rack)
                                                @if ($rack->id_rak !== $log->id_rak)
                                                    <option value="{{ $rack->id_rak }}">{{ $rack->kode_rak }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn-glass liquid-pill px-2.5 py-1 text-xs font-medium">
                                            Move
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                No rack placement logs found.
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