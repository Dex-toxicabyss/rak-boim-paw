@extends('layouts.app')

@section('title', 'Services & Pricing — Rak Boim')
@section('topbar_context', 'Service Catalog & Pricing · Owner')

@section('content')
    {{-- Row 1: Header & Summary Stats --}}
    <section class="liquid-card glass-surface animate-glass-in rounded-[24px] p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-[#1D1D1F]">
                    Services &amp; Pricing Catalog
                </h1>
                <p class="mt-1 text-xs text-[#52525B]">
                    Tariff changes apply to new laundry receipts only; past transactions preserve snapshot pricing.
                </p>
            </div>

            <a href="{{ route('services.create') }}" class="btn-obsidian shrink-0 px-4 py-2 text-xs">
                + Add Service
            </a>
        </div>

        <div class="mt-3.5 flex flex-wrap items-center gap-2">
            <span class="inline-flex h-7 items-center rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                Total: {{ $summary['total'] }}
            </span>
            <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                <span class="status-dot dot-success"></span>
                <span>Active: {{ $summary['active'] }}</span>
            </span>
            <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                <span class="status-dot dot-danger"></span>
                <span>Inactive: {{ $summary['inactive'] }}</span>
            </span>
        </div>
    </section>

    {{-- Row 2: Category, Status Filters & Search --}}
    <section class="liquid-card glass-surface animate-glass-in delay-1 rounded-[24px] p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $categoryTabs = [
                        'all' => 'All Services',
                        'kiloan' => 'Per-Kg',
                        'express' => 'Express',
                        'satuan' => 'Per-Item',
                    ];
                @endphp
                @foreach ($categoryTabs as $key => $label)
                    <a
                        href="{{ route('services.index', array_filter(['kategori' => $key === 'all' ? null : $key, 'status' => $statusFilter === 'all' ? null : $statusFilter, 'q' => $search])) }}"
                        class="{{ $kategori === $key ? 'btn-obsidian' : 'btn-glass liquid-pill' }} px-3.5 py-1.5 text-xs"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="liquid-pill inline-flex items-center gap-1 rounded-full p-1">
                    @foreach (['all' => 'All', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                        <a
                            href="{{ route('services.index', array_filter(['kategori' => $kategori === 'all' ? null : $kategori, 'status' => $key === 'all' ? null : $key, 'q' => $search])) }}"
                            class="{{ $statusFilter === $key ? 'obsidian-pill text-white' : 'text-[#52525B] hover:text-[#1D1D1F]' }} rounded-full px-3 py-1 text-[11px] font-semibold transition"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <form action="{{ route('services.index') }}" method="GET" class="flex items-center gap-2">
                    @if ($kategori !== 'all')
                        <input type="hidden" name="kategori" value="{{ $kategori }}">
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
                        aria-label="Search services by name, category, or unit"
                        placeholder="Search service name..."
                        class="glass-input w-52 rounded-full px-3.5 py-1.5 text-xs font-medium placeholder:text-[#52525B] sm:w-56"
                    >
                    <button type="submit" class="btn-glass liquid-pill px-3.5 py-1.5 text-xs font-semibold">
                        Search
                    </button>
                    @if ($kategori !== 'all' || $statusFilter !== 'all' || $search !== '')
                        <a href="{{ route('services.index') }}" class="btn-glass liquid-pill px-3.5 py-1.5 text-xs font-semibold">
                            Reset
                        </a>
                    @endif
                </form>
            </div>
        </div>
    </section>

    {{-- Row 3: Services Table --}}
    <section class="liquid-card glass-surface animate-glass-in delay-2 rounded-[24px] p-5" aria-label="Services Catalog">
        @if ($layanans->isEmpty())
            <div class="liquid-inset rounded-2xl px-6 py-10 text-center">
                <p class="text-sm font-semibold text-[#1D1D1F]">No services match the active filter.</p>
                <a href="{{ route('services.index') }}" class="btn-glass liquid-pill mt-3 px-4 py-2 text-xs">
                    Reset Filters
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-[#1D1D1F]/10 font-mono text-[10px] font-semibold uppercase tracking-wider text-[#52525B]">
                        <tr>
                            <th class="pb-3 pr-4">Service Name</th>
                            <th class="pb-3 px-3">Category</th>
                            <th class="pb-3 px-3">Active Rate</th>
                            <th class="pb-3 px-3">Min / Duration</th>
                            <th class="pb-3 px-3">Status</th>
                            <th class="pb-3 pl-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1D1D1F]/8">
                        @foreach ($layanans as $item)
                            @php
                                $catLabel = match ($item->kategori) {
                                    'express' => 'Express',
                                    'satuan' => 'Per-Item',
                                    default => 'Per-Kg',
                                };
                            @endphp
                            <tr
                                style="--stagger-index: {{ min($loop->index, 11) }};"
                                class="cascade-item transition hover:bg-white/40"
                            >
                                <td class="py-3 pr-4 font-semibold text-[#1D1D1F]">
                                    {{ $item->nama_layanan }}
                                </td>
                                <td class="px-3 py-3">
                                    <span class="inline-flex items-center rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-2.5 py-0.5 font-mono text-[10px] font-semibold text-[#1D1D1F]">
                                        {{ $catLabel }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 font-mono font-semibold text-[#1D1D1F]">
                                    Rp {{ number_format((float) $item->tarif_aktif, 0, ',', '.') }} / {{ $item->satuan }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 font-mono text-[#52525B]">
                                    Min {{ rtrim(rtrim(number_format((float) $item->minimal_jumlah, 2, '.', ''), '0'), '.') }} {{ $item->satuan }} &middot; {{ $item->durasi_jam }}h
                                </td>
                                <td class="px-3 py-3">
                                    <span class="status-pill liquid-pill">
                                        <span class="status-dot {{ $item->aktif ? 'dot-success' : 'dot-danger' }}"></span>
                                        <span>{{ $item->aktif ? 'Active' : 'Inactive' }}</span>
                                    </span>
                                </td>
                                <td class="py-3 pl-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('services.edit', $item) }}" class="btn-glass liquid-pill px-3 py-1.5 text-xs font-semibold">
                                            Edit
                                        </a>
                                        <button
                                            type="button"
                                            data-modal-open="service-toggle-modal-{{ $item->id_layanan }}"
                                            class="btn-glass liquid-pill {{ $item->aktif ? 'btn-danger-soft' : '' }} cursor-pointer px-3 py-1.5 text-xs font-semibold"
                                        >
                                            {{ $item->aktif ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection

@push('modals')
    @foreach ($layanans as $item)
        <div
            id="service-toggle-modal-{{ $item->id_layanan }}"
            role="dialog"
            aria-modal="true"
            aria-labelledby="service-modal-title-{{ $item->id_layanan }}"
            aria-hidden="true"
            class="t-modal-backdrop"
        >
            <div class="t-modal-panel liquid-card glass-surface rounded-[22px] p-6">
                <div class="flex items-start gap-3">
                    <span class="liquid-pill flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-[#D70015]/30 font-mono text-sm font-bold text-[#D70015]" aria-hidden="true">
                        !
                    </span>
                    <div>
                        <h2 id="service-modal-title-{{ $item->id_layanan }}" class="text-base font-bold text-[#1D1D1F]">
                            {{ $item->aktif ? 'Deactivate Service Package?' : 'Activate Service Package?' }}
                        </h2>
                        <p class="mt-0.5 text-[11px] font-medium text-[#52525B]">
                            Tariff Catalog Control &middot; {{ $item->nama_layanan }}
                        </p>
                    </div>
                </div>

                <p class="mt-3 text-xs leading-relaxed text-[#52525B]">
                    {{ $item->aktif
                        ? 'Deactivated services cannot be chosen when creating new receipts, while existing receipts keep their snapshot pricing.'
                        : 'Activating restores this service package immediately for cashier intake.' }}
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
                    <form action="{{ route('services.toggle', $item) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            class="btn-obsidian {{ $item->aktif ? 'btn-danger-solid' : '' }} cursor-pointer px-4 py-2 text-xs font-semibold"
                        >
                            {{ $item->aktif ? 'Deactivate Service' : 'Activate Service' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@endpush