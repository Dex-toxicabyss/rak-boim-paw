@extends('layouts.app')

@section('title', 'Rack Inventory — Rak Boim')
@section('topbar_context', 'Rack Inventory · Warehouse Capacity Control')

@section('content')
    {{-- Row 1: Header & Summary Stats --}}
    <section class="liquid-card glass-surface animate-glass-in rounded-[24px] p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink">
                    Rack Inventory Master ({{ $summary['total'] }} Slots)
                </h1>
                <p class="mt-1 text-xs text-muted">
                    Monitor capacity, active status, and available warehouse rack slots.
                </p>
            </div>

            <a href="{{ route('racks.create') }}" class="btn-obsidian shrink-0 px-4 py-2 text-xs">
                + Add Rack
            </a>
        </div>

        <div class="mt-3.5 flex flex-wrap items-center gap-2">
            <span class="inline-flex h-7 items-center rounded-full border border-ink/8 bg-ink/[0.045] px-3 font-mono text-[11px] font-semibold text-ink">
                Capacity: {{ number_format($summary['total_load_kg'], 1) }} / {{ number_format($summary['total_capacity_kg'], 0) }} Kg
            </span>
            <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-ink/8 bg-ink/[0.045] px-3 font-mono text-[11px] font-semibold text-ink">
                <span class="status-dot dot-success"></span>
                <span>Active: {{ $summary['active'] }}</span>
            </span>
            <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-ink/8 bg-ink/[0.045] px-3 font-mono text-[11px] font-semibold text-ink">
                <span class="status-dot {{ $summary['inactive'] > 0 ? 'dot-danger' : 'dot-obsidian' }}" aria-hidden="true"></span>
                <span>Inactive: {{ $summary['inactive'] }}</span>
            </span>
            <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-ink/8 bg-ink/[0.045] px-3 font-mono text-[11px] font-semibold text-ink">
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
                        @if ($filter === $key) aria-current="page" @endif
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
                            class="{{ $statusFilter === $key ? 'obsidian-pill text-white' : 'text-muted hover:text-ink' }} rounded-full px-3 py-1 text-[11px] font-semibold transition"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <form action="{{ route('racks.index') }}" method="GET" class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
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
                        placeholder="Code or label..."
                        class="glass-input min-w-0 flex-1 rounded-full px-3.5 py-1.5 text-xs font-medium placeholder:text-muted sm:w-52 sm:flex-initial"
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

    <x-validation-summary />

    {{-- Row 3: 6-Slot Bento Rack Card Grid --}}
    <section aria-label="Rack Slots List">
        @if ($raks->isEmpty())
            <div class="liquid-card glass-surface animate-glass-in delay-2 rounded-[24px] p-6">
                <div class="liquid-inset rounded-2xl px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-ink">No storage racks match the active filter.</p>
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
                        $sisaKg = (float) $rak->getAttribute('sisa_kapasitas_kg');
                        $activeItems = $rak->getAttribute('active_items') ?? collect();
                        $hasLoad = $loadKg > 0;

                        $barColor = match (true) {
                            $pct >= 100 => 'bg-danger',
                            $pct > 80 => 'bg-warning',
                            default => 'bg-ink',
                        };

                        $loadTextColor = match (true) {
                            $pct >= 100 => 'text-danger',
                            $pct > 80 => 'text-warning-ink',
                            default => 'text-muted',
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
                                    <span class="liquid-pill rounded-full px-2.5 py-0.5 font-mono text-[11px] font-bold text-ink">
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

                            <h2 class="mt-3 text-base font-bold tracking-tight text-ink">
                                {{ $rak->nama_rak }}
                            </h2>

                            <div class="mt-1 flex items-center justify-between font-mono text-xs {{ $loadTextColor }}">
                                <span>{{ number_format($loadKg, 1) }} / {{ number_format($capKg, 0) }} Kg</span>
                                <span>{{ $pct }}%</span>
                            </div>

                            <div
                                class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-ink/10"
                                role="progressbar"
                                aria-label="{{ $rak->kode_rak }} load percentage"
                                aria-valuenow="{{ $pct }}"
                                aria-valuemin="0"
                                aria-valuemax="100"
                            >
                                @if ($pct > 0)
                                    <div class="animate-bar-x h-full rounded-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                                @endif
                            </div>

                            {{-- Stored Laundry Correlation List --}}
                            <div class="liquid-inset mt-4 rounded-2xl p-3">
                                <div class="mb-2 flex items-center justify-between gap-2">
                                    <span class="font-mono text-[10px] font-semibold tracking-wider text-muted uppercase">
                                        Stored Laundry ({{ $activeItems->count() }})
                                    </span>
                                    <span class="font-mono text-[10px] font-semibold text-muted">
                                        Avail: {{ number_format($sisaKg, 1) }} kg
                                    </span>
                                </div>

                                @if ($activeItems->isEmpty())
                                    <p class="py-1.5 text-[11px] text-muted">No laundry stored on this rack.</p>
                                @else
                                    <ul class="space-y-1.5">
                                        @foreach ($activeItems as $placement)
                                            @php
                                                $rcpt = $placement->cucian;
                                                $isPaid = $rcpt?->status_bayar === 'lunas';
                                            @endphp
                                            @if ($rcpt)
                                                <li class="flex items-center justify-between gap-2 rounded-xl bg-white/60 px-2.5 py-1.5 text-[11px]">
                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex min-w-0 items-baseline gap-1.5">
                                                            <a href="{{ route('laundries.show', $rcpt) }}" class="shrink-0 font-mono font-bold text-ink underline underline-offset-2 hover:opacity-80">
                                                                {{ $rcpt->no_nota }}
                                                            </a>
                                                            <span class="min-w-0 truncate text-muted">{{ $rcpt->nama_pelanggan }}</span>
                                                        </div>
                                                        <div class="mt-0.5 flex items-center gap-1.5 font-mono text-[10px] text-muted">
                                                            <span class="status-dot {{ $isPaid ? 'dot-success' : 'dot-warning' }}"></span>
                                                            <span>{{ $isPaid ? 'Paid' : 'Unpaid' }}</span>
                                                            <span>&middot;</span>
                                                            <span>{{ number_format((float) $placement->berat_kg, 2) }} kg</span>
                                                        </div>
                                                    </div>
                                                    @if (($activeRacks ?? collect())->count() > 1)
                                                        <button
                                                            type="button"
                                                            data-modal-open="move-placement-modal-{{ $placement->id_penempatan }}"
                                                            class="btn-glass liquid-pill shrink-0 cursor-pointer px-2.5 py-1 text-[10px] font-semibold"
                                                        >
                                                            Move
                                                        </button>
                                                    @endif
                                                </li>
                                            @endif
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-ink/8 pt-3.5">
                            @if ($rak->aktif && $sisaKg > 0 && ($unassignedReceipts ?? collect())->isNotEmpty())
                                <button
                                    type="button"
                                    data-modal-open="place-rack-modal-{{ $rak->id_rak }}"
                                    class="btn-obsidian cursor-pointer px-3 py-1.5 text-xs"
                                >
                                    + Place
                                </button>
                            @endif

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
                                    class="liquid-pill inline-flex cursor-not-allowed items-center rounded-full px-3 py-1.5 text-xs font-medium text-muted opacity-60"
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
                                    class="liquid-pill ml-auto inline-flex cursor-not-allowed items-center rounded-full px-3 py-1.5 text-xs font-semibold text-muted opacity-60"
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
            $sisaKg = (float) $rak->getAttribute('sisa_kapasitas_kg');
            $activeItems = $rak->getAttribute('active_items') ?? collect();
        @endphp

        @if ($rak->aktif && $sisaKg > 0 && ($unassignedReceipts ?? collect())->isNotEmpty())
            <div
                id="place-rack-modal-{{ $rak->id_rak }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="place-rack-title-{{ $rak->id_rak }}"
                aria-hidden="true"
                class="t-modal-backdrop"
            >
                <div class="t-modal-panel liquid-card glass-surface rounded-[22px] p-6">
                    <h3 id="place-rack-title-{{ $rak->id_rak }}" class="text-base font-bold text-ink">
                        Place Laundry into {{ $rak->kode_rak }}
                    </h3>
                    <p class="mt-1 text-xs text-muted">
                        {{ $rak->nama_rak }} &middot; Remaining capacity: {{ number_format($sisaKg, 2) }} kg. Placing a receipt marks it Ready for Pickup.
                    </p>

                    <form action="{{ route('storages.store') }}" method="POST" class="mt-4 space-y-3">
                        @csrf
                        <input type="hidden" name="id_rak" value="{{ $rak->id_rak }}">
                        <input type="hidden" name="redirect_to" value="racks">

                        <div>
                            <label for="place-cucian-{{ $rak->id_rak }}" class="mb-1 block text-xs font-semibold text-ink">
                                Unassigned Receipt
                            </label>
                            <select id="place-cucian-{{ $rak->id_rak }}" name="id_cucian" required class="glass-input w-full rounded-xl px-3 py-2 text-xs">
                                <option value="">Select receipt...</option>
                                @foreach ($unassignedReceipts as $rcpt)
                                    <option value="{{ $rcpt->id_cucian }}">
                                        {{ $rcpt->no_nota }} — {{ $rcpt->nama_pelanggan }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="place-berat-{{ $rak->id_rak }}" class="mb-1 block text-xs font-semibold text-ink">
                                Verified Weight (kg, max {{ number_format($sisaKg, 2) }})
                            </label>
                            <input
                                id="place-berat-{{ $rak->id_rak }}"
                                name="berat_kg"
                                type="number"
                                step="0.01"
                                min="0.01"
                                max="{{ $sisaKg }}"
                                required
                                placeholder="e.g., 4.50"
                                class="glass-input w-full rounded-xl px-3 py-2 font-mono text-xs"
                            >
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" data-modal-close class="btn-glass liquid-pill cursor-pointer px-4 py-2 text-xs font-semibold">
                                Cancel
                            </button>
                            <button type="submit" class="btn-obsidian cursor-pointer px-4 py-2 text-xs font-semibold">
                                Save to {{ $rak->kode_rak }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @if (($activeRacks ?? collect())->count() > 1)
            @foreach ($activeItems as $placement)
            @if ($placement->cucian)
                <div
                    id="move-placement-modal-{{ $placement->id_penempatan }}"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="move-placement-title-{{ $placement->id_penempatan }}"
                    aria-hidden="true"
                    class="t-modal-backdrop"
                >
                    <div class="t-modal-panel liquid-card glass-surface rounded-[22px] p-6">
                        <h3 id="move-placement-title-{{ $placement->id_penempatan }}" class="text-base font-bold text-ink">
                            Move {{ $placement->cucian->no_nota }} from {{ $rak->kode_rak }}
                        </h3>
                        <p class="mt-1 text-xs text-muted">
                            {{ $placement->cucian->nama_pelanggan }} &middot; {{ number_format((float) $placement->berat_kg, 2) }} kg
                        </p>

                        <form action="{{ route('storages.move', $placement) }}" method="POST" class="mt-4 space-y-3">
                            @csrf
                            <input type="hidden" name="redirect_to" value="racks">

                            <div>
                                <label for="move-dest-{{ $placement->id_penempatan }}" class="mb-1 block text-xs font-semibold text-ink">
                                    Destination Rack
                                </label>
                                <select id="move-dest-{{ $placement->id_penempatan }}" name="id_rak_tujuan" required class="glass-input w-full rounded-xl px-3 py-2 text-xs">
                                    <option value="">Select rack...</option>
                                    @foreach (($activeRacks ?? collect()) as $destRack)
                                        @if ((int) $destRack->id_rak !== (int) $rak->id_rak)
                                            <option value="{{ $destRack->id_rak }}">
                                                {{ $destRack->kode_rak }} — {{ $destRack->nama_rak }} (avail {{ number_format((float) $destRack->getAttribute('sisa_kapasitas_kg'), 1) }} kg)
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2">
                                <button type="button" data-modal-close class="btn-glass liquid-pill cursor-pointer px-4 py-2 text-xs font-semibold">
                                    Cancel
                                </button>
                                <button type="submit" class="btn-obsidian cursor-pointer px-4 py-2 text-xs font-semibold">
                                    Move Laundry
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        @endforeach
        @endif
    @endforeach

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
                        <span class="liquid-pill flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-danger/30 font-mono text-sm font-bold text-danger" aria-hidden="true">
                            !
                        </span>
                        <div>
                            <h3 id="rack-toggle-title-{{ $rak->id_rak }}" class="text-base font-bold text-ink">
                                {{ $rak->aktif ? "Deactivate {$rak->kode_rak}?" : "Activate {$rak->kode_rak}?" }}
                            </h3>
                            <p class="mt-0.5 text-[11px] font-medium text-muted">
                                Rack Availability Guard &middot; {{ $rak->nama_rak }}
                            </p>
                        </div>
                    </div>

                    <p class="mt-3 text-xs leading-relaxed text-muted">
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
