@extends('layouts.app')

@section('title', 'Storage History - Rak Boim')
@section('topbar_context', 'Storage History · Rack Placement & Transfer')

@section('content')
    <div class="space-y-5">
        {{-- Header & Summary --}}
        <section class="liquid-card glass-surface animate-glass-in rounded-[24px] p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <span class="font-mono text-[11px] font-semibold tracking-wider text-[#52525B] uppercase">
                        Warehouse Flow · Rack Assignment
                    </span>
                    <h1 class="mt-1 text-xl font-bold tracking-tight text-[#1D1D1F]">
                        Rack Placement &amp; History
                    </h1>
                    <p class="mt-1 text-xs text-[#52525B]">
                        Assign ready laundry to active racks, transfer items, and track movement logs.
                    </p>
                </div>

                <a href="{{ route('racks.index') }}" class="btn-glass liquid-pill shrink-0 px-4 py-2 text-xs font-semibold">
                    Rack Inventory
                </a>
            </div>

            <div class="mt-3.5 flex flex-wrap items-center gap-2">
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                    <span class="status-dot dot-obsidian"></span>
                    <span>Total Logs: {{ $summary['total'] }}</span>
                </span>
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                    <span class="status-dot dot-success"></span>
                    <span>Active in Rack: {{ $summary['active'] }}</span>
                </span>
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                    <span class="status-dot dot-warning"></span>
                    <span>Released: {{ $summary['released'] }}</span>
                </span>
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                    <span class="status-dot dot-success"></span>
                    <span>Active Racks: {{ $summary['active_racks'] }}</span>
                </span>
            </div>
        </section>

        @if (session('success'))
            <div role="status" class="liquid-card glass-surface animate-glass-in delay-1 flex items-start gap-2.5 rounded-2xl border border-[#15803D]/20 px-4 py-3 text-xs font-medium text-[#1D1D1F]">
                <span class="status-dot dot-success mt-1"></span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" data-error-shake class="liquid-card glass-surface animate-glass-in delay-1 flex items-start gap-2.5 rounded-2xl border border-[#D70015]/25 px-4 py-3 text-xs font-medium text-[#991B1B]">
                <span class="status-dot dot-danger mt-1"></span>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        {{-- Place Laundry into Rack --}}
        <section class="liquid-card glass-surface animate-glass-in delay-2 rounded-[24px] p-5">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-[#1D1D1F]">Place Laundry into Rack</h2>
                <p class="mt-0.5 text-xs text-[#52525B]">
                    Only receipts that are not picked up and not already stored in a rack are listed here.
                </p>
            </div>

            @if ($cucians->isEmpty() || $activeRacks->isEmpty())
                <div class="liquid-inset rounded-2xl px-4 py-4 text-xs text-[#52525B]">
                    No eligible receipts or active racks are available for placement right now.
                </div>
            @else
                <form action="{{ route('storages.store') }}" method="POST" class="grid grid-cols-1 gap-4 md:grid-cols-4 md:items-end">
                    @csrf

                    <div>
                        <label for="id_cucian" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                            Laundry Receipt
                        </label>
                        <select name="id_cucian" id="id_cucian" required class="glass-input w-full cursor-pointer rounded-2xl px-3 py-2.5 text-xs font-medium">
                            <option value="">Select receipt...</option>
                            @foreach ($cucians as $cucian)
                                <option value="{{ $cucian->id_cucian }}" @selected(old('id_cucian') == $cucian->id_cucian)>
                                    {{ $cucian->no_nota }} - {{ $cucian->nama_pelanggan }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="id_rak" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                            Destination Rack
                        </label>
                        <select name="id_rak" id="id_rak" required class="glass-input w-full cursor-pointer rounded-2xl px-3 py-2.5 text-xs font-medium">
                            <option value="">Select rack...</option>
                            @foreach ($activeRacks as $rack)
                                <option value="{{ $rack->id_rak }}" @selected(old('id_rak') == $rack->id_rak)>
                                    {{ $rack->kode_rak }} - {{ $rack->nama_rak }} ({{ number_format((float) $rack->kapasitas_kg, 1) }} kg)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="berat_kg" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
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
                            class="glass-input w-full rounded-2xl px-3 py-2.5 font-mono text-xs font-medium"
                        >
                    </div>

                    <div>
                        <button type="submit" class="btn-obsidian w-full px-4 py-2.5 text-xs font-semibold">
                            Save to Rack
                        </button>
                    </div>
                </form>
            @endif
        </section>

        {{-- Filters & Placement Logs --}}
        <section class="liquid-card glass-surface animate-glass-in delay-3 rounded-[24px] p-5">
            <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-[#1D1D1F]">Placement &amp; Transfer Logs</h2>
                    <p class="mt-0.5 text-xs text-[#52525B]">
                        Every rack move keeps the previous placement row as a released history entry.
                    </p>
                </div>

                <form method="GET" action="{{ route('storages.index') }}" class="flex flex-wrap items-center gap-2">
                    @php
                        $selectedRack = request('rack_id', request('rack'));
                    @endphp
                    <select name="rack_id" aria-label="Filter by rack" class="glass-input rounded-full px-3.5 py-1.5 text-xs font-medium">
                        <option value="">All Racks</option>
                        @foreach ($racks as $rack)
                            <option value="{{ $rack->id_rak }}" @selected((string) $selectedRack === (string) $rack->id_rak)>
                                {{ $rack->kode_rak }}{{ $rack->aktif ? '' : ' (Inactive)' }}
                            </option>
                        @endforeach
                    </select>

                    <select name="status" aria-label="Filter by placement status" class="glass-input rounded-full px-3.5 py-1.5 text-xs font-medium">
                        <option value="">All Statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active in Rack</option>
                        <option value="released" @selected(request('status') === 'released')>Released / Moved</option>
                    </select>

                    <button type="submit" class="btn-glass liquid-pill px-3.5 py-1.5 text-xs font-semibold">
                        Filter
                    </button>

                    @if (request()->hasAny(['rack_id', 'rack', 'status']))
                        <a href="{{ route('storages.index') }}" class="btn-glass liquid-pill px-3.5 py-1.5 text-xs font-semibold">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            @if ($logs->isEmpty())
                <div class="liquid-inset rounded-2xl px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-[#1D1D1F]">No rack placement logs found.</p>
                    <p class="mt-1 text-xs text-[#52525B]">Adjust the filters or place a receipt into an active rack.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[860px] text-left text-xs">
                        <thead class="border-b border-[#1D1D1F]/10 font-mono text-[10px] font-semibold uppercase tracking-wider text-[#52525B]">
                            <tr>
                                <th class="pb-3 pr-4">Receipt</th>
                                <th class="pb-3 px-3">Rack</th>
                                <th class="pb-3 px-3">Weight</th>
                                <th class="pb-3 px-3">Recorded By</th>
                                <th class="pb-3 px-3">Entered At</th>
                                <th class="pb-3 px-3">Status</th>
                                <th class="pb-3 pl-3 text-right">Transfer</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#1D1D1F]/8">
                            @foreach ($logs as $log)
                                <tr
                                    style="--stagger-index: {{ min($loop->index, 11) }};"
                                    class="cascade-item transition hover:bg-white/40"
                                >
                                    <td class="py-3 pr-4">
                                        <div class="font-mono text-xs font-semibold text-[#1D1D1F]">
                                            {{ $log->cucian?->no_nota ?? '-' }}
                                        </div>
                                        <div class="mt-0.5 text-[11px] text-[#52525B]">
                                            {{ $log->cucian?->nama_pelanggan ?? 'Unknown' }}
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <span class="inline-flex items-center rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-2.5 py-0.5 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                                            {{ $log->rak?->kode_rak ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 font-mono font-semibold text-[#1D1D1F]">
                                        {{ number_format((float) $log->berat_kg, 2) }} kg
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-[#52525B]">
                                        {{ $log->pencatat?->name ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 font-mono text-[#52525B]">
                                        {{ $log->masuk_rak_pada?->format('Y-m-d H:i') ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        @if ($log->keluar_rak_pada === null)
                                            <span class="status-pill liquid-pill">
                                                <span class="status-dot dot-success"></span>
                                                <span>Active</span>
                                            </span>
                                        @else
                                            <span class="status-pill liquid-pill">
                                                <span class="status-dot dot-obsidian"></span>
                                                <span>Released</span>
                                            </span>
                                            <div class="mt-1 font-mono text-[10px] text-[#52525B]">
                                                {{ $log->keluar_rak_pada->format('Y-m-d H:i') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3 pl-3 text-right">
                                        @if ($log->keluar_rak_pada === null)
                                            <form action="{{ route('storages.move', $log->id_penempatan) }}" method="POST" class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                                @csrf
                                                <input type="hidden" name="id_rak_asal" value="{{ $log->id_rak }}">
                                                <select name="id_rak_tujuan" required aria-label="Destination rack for {{ $log->cucian?->no_nota ?? 'laundry' }}" class="glass-input rounded-full px-2.5 py-1 text-[11px] font-medium">
                                                    <option value="">Move to...</option>
                                                    @foreach ($activeRacks as $rack)
                                                        @if ((int) $rack->id_rak !== (int) $log->id_rak)
                                                            <option value="{{ $rack->id_rak }}" @selected(old('id_rak_tujuan') == $rack->id_rak)>
                                                                {{ $rack->kode_rak }}
                                                            </option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="btn-glass liquid-pill px-3 py-1.5 text-[11px] font-semibold">
                                                    Move
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-[#52525B]">-</span>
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
