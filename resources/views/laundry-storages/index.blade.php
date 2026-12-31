@extends('layouts.app')

@section('title', 'Laundry Receipts — Rak Boim')
@section('topbar_context', 'Warehouse Laundry · Receipts')

@section('content')
    <div class="space-y-5">
        {{-- Header & tombol nota baru --}}
        <section class="liquid-card glass-surface animate-glass-in rounded-[24px] p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <span class="text-[11px] font-semibold tracking-wide text-muted">
                        Front Desk · Laundry Receipts
                    </span>
                    <h1 class="mt-0.5 text-xl font-bold tracking-tight text-ink">Laundry Receipts</h1>
                    <p class="mt-1 text-xs text-muted">
                        Search receipts by receipt number, customer name, or tracking code. Each row shows live warehouse rack position.
                    </p>
                </div>

                @if (auth()->user()->hasRole('pemilik', 'kasir'))
                    <a href="{{ route('laundries.create') }}" class="btn-obsidian shrink-0 px-4 py-2 text-xs">
                        + New Receipt
                    </a>
                @endif
            </div>
        </section>

        {{-- Filter status & pencarian --}}
        <section class="liquid-card glass-surface animate-glass-in delay-1 rounded-[24px] p-4 sm:p-5">
            <form action="{{ route('laundries.index') }}" method="GET"
                class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('laundries.index', array_filter(['search' => $search])) }}"
                        class="{{ ! $status ? 'btn-obsidian' : 'btn-glass liquid-pill' }} px-3.5 py-1.5 text-xs">
                        All
                    </a>
                    @foreach ($daftarStatus as $nilai => $label)
                        <a href="{{ route('laundries.index', array_filter(['status' => $nilai, 'search' => $search])) }}"
                            @if ($status === $nilai) aria-current="page" @endif
                            class="{{ $status === $nilai ? 'btn-obsidian' : 'btn-glass liquid-pill' }} px-3.5 py-1.5 text-xs">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                    <input type="search" name="search" value="{{ $search }}"
                        aria-label="Search receipts by number, customer name, or tracking code"
                        placeholder="Receipt, name, or code..."
                        class="glass-input min-w-0 flex-1 rounded-full px-4 py-1.5 text-xs font-medium placeholder:text-muted sm:w-56 sm:flex-initial">
                    @if ($status)
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    <button type="submit" class="btn-glass liquid-pill shrink-0 px-3.5 py-1.5 text-xs font-semibold">
                        Search
                    </button>
                    @if ($status || $search !== '')
                        <a href="{{ route('laundries.index') }}" class="btn-glass liquid-pill shrink-0 px-3.5 py-1.5 text-xs font-semibold">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Tabel nota --}}
        <section class="liquid-card glass-surface animate-glass-in delay-2 rounded-[24px] p-5">
            @if ($daftarCucian->isEmpty())
                <div class="liquid-inset rounded-2xl px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-ink">No receipts match the current filter.</p>
                    <a href="{{ route('laundries.index') }}" class="btn-glass liquid-pill mt-3 px-4 py-2 text-xs">
                        Reset Filter
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table role="table" class="responsive-table w-full min-w-[820px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-ink/10 text-[11px] font-semibold text-muted uppercase">
                                <th class="px-3 py-3">Receipt</th>
                                <th class="px-3 py-3">Customer</th>
                                <th class="px-3 py-3">Rack</th>
                                <th class="px-3 py-3">Received</th>
                                <th class="px-3 py-3 text-right">Total</th>
                                <th class="px-3 py-3">Payment</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink/8">
                            @foreach ($daftarCucian as $cucian)
                                @php
                                    $lunas = $cucian->status_bayar === 'lunas';
                                    $diproses = $cucian->status_cucian === 'diproses';
                                    $activePlacement = $cucian->penempatanAktif->first();
                                    $canManageRacks = auth()->user()->hasRole('pemilik', 'manajemen_gudang');
                                @endphp
                                <tr class="transition hover:bg-white/60">
                                    <td data-label="Receipt" class="px-3 py-3.5">
                                        <a href="{{ route('laundries.show', $cucian) }}" class="receipt-link font-mono font-semibold text-ink underline underline-offset-4">{{ $cucian->no_nota }}</a>
                                        <div class="mt-0.5 font-mono text-[11px] text-muted">
                                            {{ $cucian->kode_lacak }}
                                        </div>
                                    </td>
                                    <td data-label="Customer" class="px-3 py-3.5 font-semibold text-ink">
                                        {{ $cucian->nama_pelanggan }}
                                    </td>
                                    <td data-label="Rack" class="whitespace-nowrap px-3 py-3.5">
                                        @if ($activePlacement?->rak)
                                            @if ($canManageRacks)
                                                <a href="{{ route('racks.index', ['q' => $activePlacement->rak->kode_rak]) }}"
                                                    class="liquid-pill glass-pill inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 font-mono text-[11px] font-bold text-ink hover:bg-white/80">
                                                    <span>{{ $activePlacement->rak->kode_rak }}</span>
                                                    <span class="font-normal text-muted">&middot; {{ number_format((float) $activePlacement->berat_kg, 1) }} kg</span>
                                                </a>
                                            @else
                                                <span class="liquid-pill glass-pill inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 font-mono text-[11px] font-bold text-ink">
                                                    <span>{{ $activePlacement->rak->kode_rak }}</span>
                                                    <span class="font-normal text-muted">&middot; {{ number_format((float) $activePlacement->berat_kg, 1) }} kg</span>
                                                </span>
                                            @endif
                                        @elseif ($cucian->status_cucian === 'sudah_diambil')
                                            <span class="font-mono text-[11px] text-muted">Released</span>
                                        @else
                                            <span class="font-mono text-[11px] text-muted">Not on Rack</span>
                                        @endif
                                    </td>
                                    <td data-label="Received" class="px-3 py-3.5 text-muted">
                                        {{ $cucian->tanggal_masuk?->format('d M Y H:i') }}
                                    </td>
                                    <td data-label="Total" class="px-3 py-3.5 text-right font-mono text-ink">
                                        Rp {{ number_format($cucian->totalTagihan(), 2, ',', '.') }}
                                    </td>
                                    <td data-label="Payment" class="px-3 py-3.5">
                                        <span class="status-pill liquid-pill">
                                            <span class="status-dot {{ $lunas ? 'dot-success' : 'dot-warning' }}"></span>
                                            <span>{{ $lunas ? 'Paid' : 'Unpaid' }}</span>
                                        </span>
                                    </td>
                                    <td data-label="Status" class="px-3 py-3.5">
                                        @php
                                            $rowStatusDot = match ($cucian->status_cucian) {
                                                'siap_diambil' => 'dot-warning',
                                                'sudah_diambil' => 'dot-success',
                                                default => 'dot-obsidian',
                                            };
                                        @endphp
                                        <span class="status-pill liquid-pill">
                                            <span class="status-dot {{ $rowStatusDot }}" aria-hidden="true"></span>
                                            <span>{{ $daftarStatus[$cucian->status_cucian] ?? $cucian->status_cucian }}</span>
                                        </span>
                                    </td>
                                    <td data-label="Actions" class="px-3 py-3.5 text-right">
                                        <a href="{{ route('laundries.show', $cucian) }}"
                                            class="btn-glass liquid-pill px-3 py-1.5 text-xs font-semibold">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $daftarCucian->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
