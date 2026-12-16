@extends('layouts.app')

@section('title', 'Rack Inventory — Rak Boim')
@section('topbar_context', 'Rack Inventory · Warehouse Capacity Control')

@section('content')
    {{-- Row 1: Header & Summary Stats --}}
    <section class="liquid-card glass-surface animate-glass-in rounded-[24px] p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-[#1D1D1F]">
                    Rack Inventory Master ({{ $summary['total'] }} Slots)
                </h1>
                <p class="mt-1 text-xs text-[#52525B]">
                    Monitor capacity, active status, and available warehouse rack slots.
                </p>
            </div>

            <a href="{{ route('racks.create') }}" class="btn-obsidian shrink-0 px-4 py-2 text-xs">
                + Add Rack
            </a>
        </div>

        <div class="mt-3.5 flex flex-wrap items-center gap-2">
            <span class="inline-flex h-7 items-center rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                Capacity: {{ number_format($summary['total_load_kg'], 1) }} / {{ number_format($summary['total_capacity_kg'], 0) }} Kg
            </span>
            <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                <span class="status-dot dot-success"></span>
                <span>Active: {{ $summary['active'] }}</span>
            </span>
            <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                <span class="status-dot dot-danger"></span>
                <span>Inactive: {{ $summary['inactive'] }}</span>
            </span>
            <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                <span class="status-dot {{ $summary['high_load'] > 0 ? 'dot-warning' : 'dot-success' }}"></span>
                <span>&gt;80% / Full: {{ $summary['high_load'] }}</span>
            </span>
        </div>
    </section>

    {{-- Row 2: Filter Pills & Search --}}
    <section class="liquid-card glass-surface animate-glass-in delay-1 rounded-[24px] p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $loadTabs = [
                        'all' => 'All',
                        'available' => 'Available',
                        'high' => '>80% Load',
                        'full' => 'Full',
                    ];
                @endphp
                @foreach ($loadTabs as $key => $label)
                    <a
                        href="{{ route('racks.index', array_filter(['filter' => $key === 'all' ? null : $key, 'status' => $statusFilter === 'all' ? null : $statusFilter, 'q' => $search])) }}"
                        class="{{ $filter === $key ? 'btn-obsidian' : 'btn-glass liquid-pill' }} px-3.5 py-1.5 text-xs"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @php
                    $statusTabs = [
                        'all' => 'All Statuses',
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ];
                @endphp
                <div class="liquid-pill inline-flex items-center gap-1 rounded-full p-1">
                    @foreach ($statusTabs as $key => $label)
                        <a
                            href="{{ route('racks.index', array_filter(['filter' => $filter === 'all' ? null : $filter, 'status' => $key === 'all' ? null : $key, 'q' => $search])) }}"
                            class="{{ $statusFilter === $key ? 'obsidian-pill text-white' : 'text-[#52525B] hover:text-[#1D1D1F]' }} rounded-full px-3 py-1 text-[11px] font-semibold transition"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <form action="{{ route('racks.index') }}" method="GET" class="flex items-center gap-2">
                    @if ($filter !== 'all')
                        <input type="hidden" name="filter" value="{{ $filter }}">
                    @endif
                    @if ($statusFilter !== 'all')
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                    @endif
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        autocomplete="off"
                        spellcheck="false"
                        aria-label="Search racks by code or label"
                        placeholder="Search code or label..."
                        class="glass-input w-52 rounded-full px-3.5 py-1.5 text-xs font-medium placeholder:text-[#52525B] sm:w-56"
                    >
                    <button type="submit" class="btn-glass liquid-pill px-3.5 py-1.5 text-xs font-semibold">
                        Search
                    </button>
                    @if ($filter !== 'all' || $statusFilter !== 'all' || $search !== '')
                        <a href="{{ route('racks.index') }}" class="btn-glass liquid-pill px-3.5 py-1.5 text-xs font-semibold">
                            Reset
                        </a>
                    @endif
                </form>
            </div>
        </div>
    </section>

    @if ($errors->any())
        <div role="alert" data-error-shake class="liquid-card glass-surface t-toast flex items-center gap-2.5 rounded-2xl border border-[#D70015]/25 px-4 py-3 text-xs font-medium text-[#991B1B]">
            <span class="status-dot dot-danger"></span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- Row 3: 6-Slot Bento Rack Card Grid --}}
    <section aria-label="Rack Slots List">
        @if ($raks->isEmpty())
            <div class="liquid-card glass-surface animate-glass-in delay-2 rounded-[24px] p-6">
                <div class="liquid-inset rounded-2xl px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-[#1D1D1F]">No storage racks match the active filter.</p>
                    <a href="{{ route('racks.index') }}" class="btn-glass liquid-pill mt-3 px-4 py-2 text-xs">
                        Reset Filters
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($raks as $rak)
                    @php
                        $pct = (int) $rak->getAttribute('persen');
                        $loadKg = (float) $rak->getAttribute('beban_aktif');
                        $capKg = (float) $rak->kapasitas_kg;
                        $hasLoad = $loadKg > 0;

                        $barColor = match (true) {
                            $pct >= 100 => 'bg-[#D70015]',
                            $pct > 80 => 'bg-[#D97706]',
                            default => 'bg-[#1D1D1F]',
                        };

                        $loadTextColor = match (true) {
                            $pct >= 100 => 'text-[#D70015]',
                            $pct > 80 => 'text-[#D97706]',
                            default => 'text-[#52525B]',
                        };

                        $capacityDot = match (true) {
                            $pct >= 100 => 'dot-danger',
                            $pct > 80 => 'dot-warning',
                            default => 'dot-success',
                        };

                        $capacityLabel = match (true) {
                            $pct >= 100 => 'Full',
                            $pct > 80 => '>80% Load',
                            default => 'Available',
                        };

                        $historyUrl = match (true) {
                            \Illuminate\Support\Facades\Route::has('storages.index') => route('storages.index', ['rack' => $rak->id_rak]),
                            \Illuminate\Support\Facades\Route::has('storage-logs.index') => route('storage-logs.index', ['rack' => $rak->id_rak]),
                            default => null,
                        };
                    @endphp

                    <article
                        style="--stagger-index: {{ min($loop->index, 11) }};"
                        class="liquid-card glass-surface glass-card-hover cascade-item flex flex-col justify-between rounded-[24px] p-5"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="liquid-pill rounded-full px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#1D1D1F]">
                                        {{ $rak->kode_rak }}
                                    </span>
                                    <span class="status-pill liquid-pill">
                                        <span class="status-dot {{ $rak->aktif ? 'dot-success' : 'dot-danger' }}"></span>
                                        <span>{{ $rak->aktif ? 'Active' : 'Inactive' }}</span>
                                    </span>
                                </div>

                                <span class="status-pill liquid-pill">
                                    <span class="status-dot {{ $capacityDot }}"></span>
                                    <span>{{ $capacityLabel }}</span>
                                </span>
                            </div>

                            <h2 class="mt-3 text-base font-bold tracking-tight text-[#1D1D1F]">
                                {{ $rak->nama_rak }}
                            </h2>

                            <div class="mt-1 flex items-center justify-between font-mono text-xs {{ $loadTextColor }}">
                                <span>{{ number_format($loadKg, 1) }} / {{ number_format($capKg, 0) }} Kg</span>
                                <span>{{ $pct }}%</span>
                            </div>

                            <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-[#1D1D1F]/10">
                                @if ($pct > 0)
                                    <div class="animate-bar-x h-full rounded-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                                @endif
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-[#1D1D1F]/8 pt-3.5">
                            <a href="{{ route('racks.edit', $rak) }}" class="btn-glass liquid-pill px-3 py-1.5 text-xs font-semibold">
                                Edit
                            </a>

                            @if ($historyUrl)
                                <a href="{{ $historyUrl }}" class="btn-glass liquid-pill px-3 py-1.5 text-xs font-semibold">
                                    History
                                </a>
                            @else
                                <span
                                    aria-disabled="true"
                                    title="Rack history becomes available once Storage Logs module is connected"
                                    class="liquid-pill inline-flex cursor-not-allowed items-center rounded-full px-3 py-1.5 text-xs font-medium text-[#52525B] opacity-60"
                                >
                                    History
                                </span>
                            @endif

                            @if ($rak->aktif && $hasLoad)
                                <button
                                    type="button"
                                    disabled
                                    aria-disabled="true"
                                    title="Cannot deactivate while active laundry is stored on this rack"
                                    class="liquid-pill ml-auto inline-flex cursor-not-allowed items-center rounded-full px-3 py-1.5 text-xs font-semibold text-[#52525B] opacity-60"
                                >
                                    Locked
                                </button>
                            @else
                                <button
                                    type="button"
                                    data-modal-open="rack-toggle-modal-{{ $rak->id_rak }}"
                                    class="btn-glass liquid-pill {{ $rak->aktif ? 'btn-danger-soft' : '' }} ml-auto px-3 py-1.5 text-xs font-semibold"
                                >
                                    {{ $rak->aktif ? 'Deactivate' : 'Activate' }}
                                </button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection

@push('modals')
    @foreach ($raks as $rak)
        @php
            $hasLoad = ((float) $rak->getAttribute('beban_aktif')) > 0;
        @endphp
        @if (! ($rak->aktif && $hasLoad))
            <div
                id="rack-toggle-modal-{{ $rak->id_rak }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="rack-toggle-title-{{ $rak->id_rak }}"
                aria-hidden="true"
                class="t-modal-backdrop"
            >
                <div class="t-modal-panel liquid-card glass-surface rounded-[22px] p-6">
                    <div class="flex items-start gap-3">
                        <span class="liquid-pill flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-[#D70015]/30 font-mono text-sm font-bold text-[#D70015]" aria-hidden="true">
                            !
                        </span>
                        <div>
                            <h3 id="rack-toggle-title-{{ $rak->id_rak }}" class="text-base font-bold text-[#1D1D1F]">
                                {{ $rak->aktif ? "Deactivate {$rak->kode_rak}?" : "Activate {$rak->kode_rak}?" }}
                            </h3>
                            <p class="mt-0.5 text-[11px] font-medium text-[#52525B]">
                                Rack Availability Guard &middot; {{ $rak->nama_rak }}
                            </p>
                        </div>
                    </div>

                    <p class="mt-3 text-xs leading-relaxed text-[#52525B]">
                        {{ $rak->aktif
                            ? 'Deactivated racks cannot be selected for new laundry placements until reactivated.'
                            : 'Activating this rack makes its full capacity immediately available for warehouse placements.' }}
                    </p>

                    <div class="mt-5 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            data-modal-close
                            data-modal-autofocus
                            class="btn-glass liquid-pill cursor-pointer px-4 py-2 text-xs font-semibold"
                        >
                            Cancel
                        </button>
                        <form action="{{ route('racks.toggle', $rak) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                class="btn-obsidian {{ $rak->aktif ? 'btn-danger-solid' : '' }} cursor-pointer px-4 py-2 text-xs font-semibold"
                            >
                                {{ $rak->aktif ? 'Deactivate Rack' : 'Activate Rack' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endforeach
@endpush
