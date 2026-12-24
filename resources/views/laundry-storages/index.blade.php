@extends('layouts.app')

@section('title', 'Laundry Receipts — Rak Boim')
@section('topbar_context', 'Warehouse Laundry · Receipts')

@section('content')
    <div class="space-y-5">
        {{-- Header & tombol nota baru --}}
        <section class="liquid-card glass-surface animate-glass-in rounded-[24px] p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <span class="text-[11px] font-semibold tracking-wide text-[#52525B]">
                        Front Desk · Laundry Receipts
                    </span>
                    <h1 class="mt-0.5 text-xl font-bold tracking-tight text-[#1D1D1F]">Laundry Receipts</h1>
                    <p class="mt-1 text-xs text-[#52525B]">
                        Search receipts by receipt number, customer name, or tracking code.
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
                            class="{{ $status === $nilai ? 'btn-obsidian' : 'btn-glass liquid-pill' }} px-3.5 py-1.5 text-xs">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                    <input type="search" name="search" value="{{ $search }}"
                        aria-label="Search receipts by number, customer name, or tracking code"
                        placeholder="Receipt no, name, or tracking code..."
                        class="glass-input min-w-0 flex-1 rounded-full px-4 py-1.5 text-xs font-medium placeholder:text-[#52525B] sm:w-64 sm:flex-initial">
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
                    <p class="text-sm font-semibold text-[#1D1D1F]">No receipts match the current filter.</p>
                    <a href="{{ route('laundries.index') }}" class="btn-glass liquid-pill mt-3 px-4 py-2 text-xs">
                        Reset Filter
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table role="table" class="responsive-table w-full min-w-[760px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-[#1D1D1F]/10 text-[11px] font-semibold text-[#52525B] uppercase">
                                <th class="px-3 py-3">Receipt</th>
                                <th class="px-3 py-3">Customer</th>
                                <th class="px-3 py-3">Received</th>
                                <th class="px-3 py-3 text-right">Total</th>
                                <th class="px-3 py-3">Payment</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#1D1D1F]/8">
                            @foreach ($daftarCucian as $cucian)
                                @php
                                    $lunas = $cucian->status_bayar === 'lunas';
                                    $diproses = $cucian->status_cucian === 'diproses';
                                @endphp
                                <tr class="transition hover:bg-white/60">
                                    <td data-label="Receipt" class="px-3 py-3.5">
                                        <div class="font-mono font-semibold text-[#1D1D1F]">{{ $cucian->no_nota }}</div>
                                        <div class="mt-0.5 font-mono text-[11px] text-[#52525B]">
                                            {{ $cucian->kode_lacak }}
                                        </div>
                                    </td>
                                    <td data-label="Customer" class="px-3 py-3.5 font-semibold text-[#1D1D1F]">
                                        {{ $cucian->nama_pelanggan }}
                                    </td>
                                    <td data-label="Received" class="px-3 py-3.5 text-[#52525B]">
                                        {{ $cucian->tanggal_masuk?->format('d M Y H:i') }}
                                    </td>
                                    <td data-label="Total" class="px-3 py-3.5 text-right font-mono text-[#1D1D1F]">
                                        Rp {{ number_format($cucian->totalTagihan(), 0, ',', '.') }}
                                    </td>
                                    <td data-label="Payment" class="px-3 py-3.5">
                                        <span class="status-pill liquid-pill">
                                            <span class="status-dot {{ $lunas ? 'dot-success' : 'dot-warning' }}"></span>
                                            <span>{{ $lunas ? 'Paid' : 'Unpaid' }}</span>
                                        </span>
                                    </td>
                                    <td data-label="Status" class="px-3 py-3.5">
                                        <span class="status-pill liquid-pill">
                                            <span class="status-dot {{ $diproses ? 'dot-warning' : 'dot-success' }}"></span>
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
