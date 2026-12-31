@extends('layouts.app')

@section('title', 'Sales Transaction History — Rak Boim')
@section('topbar_context', 'Reports · Sales Transaction History')

@section('content')
    <div class="space-y-5">
        {{-- Header & Filters --}}
        <section class="liquid-card glass-surface animate-glass-in rounded-[24px] p-5">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                <div>
                    <span class="font-mono text-[11px] font-semibold tracking-wider text-muted uppercase">
                        Owner Reports · Transaction History
                    </span>
                    <h1 class="mt-1 text-xl font-bold tracking-tight text-ink">
                        Sales Transaction History
                    </h1>
                    <p class="mt-1 text-xs text-muted">
                        Complete list of customer laundry receipts within the selected date range. View weekly and monthly sales charts on the Dashboard.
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
                    <div>
                        <label for="payment_status" class="mb-1 block font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">
                            Payment
                        </label>
                        <select
                            id="payment_status"
                            name="payment_status"
                            class="glass-input rounded-full px-3.5 py-1.5 text-xs font-medium"
                        >
                            <option value="all" @selected($paymentStatus === 'all')>All</option>
                            <option value="lunas" @selected($paymentStatus === 'lunas')>Paid</option>
                            <option value="belum_lunas" @selected($paymentStatus === 'belum_lunas')>Unpaid</option>
                        </select>
                    </div>
                    <div>
                        <label for="search" class="mb-1 block font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">
                            Search
                        </label>
                        <input
                            type="search"
                            id="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Receipt or customer..."
                            class="glass-input w-44 rounded-full px-3.5 py-1.5 text-xs font-medium placeholder:text-muted"
                        >
                    </div>
                    <button type="submit" class="btn-obsidian px-4 py-2 text-xs font-semibold">
                        Apply Filter
                    </button>
                    <a
                        href="{{ route('reports.export.csv', array_filter(['start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d'), 'payment_status' => $paymentStatus === 'all' ? null : $paymentStatus, 'search' => $search])) }}"
                        class="btn-glass liquid-pill px-4 py-2 text-xs font-semibold"
                    >
                        Export CSV
                    </a>
                </form>
            </div>

            <div class="mt-3.5 flex flex-wrap items-center gap-2">
                <span class="inline-flex h-7 items-center rounded-full border border-ink/8 bg-ink/[0.045] px-3 font-mono text-[11px] font-semibold text-ink">
                    Period: {{ $startDate->format('d M Y') }} – {{ $endDate->format('d M Y') }}
                </span>
                @if ($paymentStatus !== 'all' || $search !== '')
                    <a href="{{ route('reports.index', ['start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}" class="btn-glass liquid-pill h-7 px-3 text-[11px] font-semibold">
                        Clear Filters
                    </a>
                @endif
            </div>
        </section>

        <x-validation-summary />

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-1 rounded-[24px] p-5">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">Total Transactions</p>
                <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-ink">{{ number_format($summary['total_transactions']) }}</p>
                <p class="mt-1 text-[11px] text-muted">Active receipts in selected period.</p>
            </article>

            <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-1 rounded-[24px] p-5">
                <div class="flex items-center gap-2">
                    <span class="status-dot dot-success"></span>
                    <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">Paid Revenue</p>
                </div>
                <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-ink">Rp {{ number_format((float) $summary['paid_revenue'], 0, ',', '.') }}</p>
                <p class="mt-1 text-[11px] text-muted">
                    {{ $summary['paid_count'] }} settled receipts.
                    @if (($summary['refund_due_amount'] ?? 0) > 0)
                        <span class="font-semibold text-warning-ink">Refund due: Rp {{ number_format((float) $summary['refund_due_amount'], 0, ',', '.') }}.</span>
                    @endif
                </p>
            </article>

            <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-2 rounded-[24px] p-5">
                <div class="flex items-center gap-2">
                    <span class="status-dot dot-warning"></span>
                    <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">Unpaid Balance</p>
                </div>
                <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-ink">Rp {{ number_format((float) $summary['unpaid_amount'], 0, ',', '.') }}</p>
                <p class="mt-1 text-[11px] text-muted">{{ $summary['unpaid_count'] }} awaiting payment.</p>
            </article>

            <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-2 rounded-[24px] p-5">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">Total Billed</p>
                <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-ink">Rp {{ number_format((float) $summary['total_billed'], 0, ',', '.') }}</p>
                <p class="mt-1 text-[11px] text-muted">Combined value of matching receipts.</p>
            </article>
        </div>

        {{-- Transaction History Table --}}
        <section class="liquid-card glass-surface animate-glass-in delay-3 rounded-[24px] p-5" aria-label="Sales Transaction History Table">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-ink">Transaction History</h2>
                    <p class="mt-0.5 text-xs text-muted">Every active laundry receipt filtered by transaction date.</p>
                </div>
                <a href="{{ route('dashboard') }}" class="btn-glass liquid-pill px-3.5 py-1.5 text-xs font-semibold">
                    View Charts on Dashboard &rarr;
                </a>
            </div>

            @if ($transactions->isEmpty())
                <div class="liquid-inset rounded-2xl px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-ink">No sales transactions found for this filter.</p>
                    <p class="mt-1 text-xs text-muted">Try expanding the date range or resetting the payment filter.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="responsive-table w-full min-w-[920px] text-left text-xs">
                        <thead class="border-b border-ink/10 font-mono text-[10px] font-semibold uppercase tracking-wider text-muted">
                            <tr>
                                <th class="pb-3 pr-4">Receipt</th>
                                <th class="pb-3 px-3">Customer</th>
                                <th class="pb-3 px-3">Services</th>
                                <th class="pb-3 px-3">Date</th>
                                <th class="pb-3 px-3">Cashier</th>
                                <th class="pb-3 px-3">Rack</th>
                                <th class="pb-3 px-3">Laundry Status</th>
                                <th class="pb-3 px-3">Payment</th>
                                <th class="pb-3 pl-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink/8">
                            @foreach ($transactions as $receipt)
                                @php
                                    $isPaid = $receipt->status_bayar === 'lunas';
                                    $hasRefundDue = $receipt->hasPendingRefund();
                                    $paidCredit = round((float) ($receipt->jumlah_bayar ?? 0), 2);
                                    $activePlacement = $receipt->penempatanAktif->first();
                                    $statusLabel = match ($receipt->status_cucian) {
                                        'siap_diambil' => 'Ready for Pickup',
                                        'sudah_diambil' => 'Picked Up',
                                        default => 'Processing',
                                    };
                                    $servicesText = $receipt->details->map(fn ($d): string => trim(
                                        ($d->layanan?->nama_layanan ?? "Service #{$d->id_layanan}").' ('.(float) $d->jumlah.' '.($d->layanan?->satuan ?? '').')'
                                    ))->implode(', ');
                                    $amount = $receipt->details->isNotEmpty() ? $receipt->totalTagihan() : $paidCredit;
                                    $payLabel = match (true) {
                                        $hasRefundDue => 'Paid · Refund Due',
                                        $isPaid => 'Paid',
                                        $paidCredit > 0 => 'Balance Due',
                                        default => 'Unpaid',
                                    };
                                    $payDot = ($isPaid && ! $hasRefundDue) ? 'dot-success' : 'dot-warning';
                                @endphp
                                <tr
                                    style="--stagger-index: {{ min($loop->index, 11) }};"
                                    class="cascade-item transition hover:bg-white/40"
                                >
                                    <td data-label="Receipt" class="py-3 pr-4 whitespace-nowrap">
                                        <a href="{{ route('laundries.show', $receipt) }}" class="font-mono text-xs font-bold text-ink underline underline-offset-4">
                                            {{ $receipt->no_nota }}
                                        </a>
                                        <div class="mt-0.5 font-mono text-[10px] text-muted">{{ $receipt->kode_lacak }}</div>
                                    </td>
                                    <td data-label="Customer" class="px-3 py-3 font-semibold text-ink">
                                        {{ $receipt->nama_pelanggan }}
                                    </td>
                                    <td data-label="Services" class="px-3 py-3 max-w-[220px] text-muted">
                                        {{ $servicesText !== '' ? $servicesText : '-' }}
                                    </td>
                                    <td data-label="Date" class="whitespace-nowrap px-3 py-3 font-mono text-muted">
                                        {{ $receipt->tanggal_masuk?->format('d M Y H:i') ?? '-' }}
                                    </td>
                                    <td data-label="Cashier" class="whitespace-nowrap px-3 py-3 text-muted">
                                        {{ $receipt->diterimaOleh?->name ?? '-' }}
                                    </td>
                                    <td data-label="Rack" class="whitespace-nowrap px-3 py-3">
                                        @if ($activePlacement?->rak)
                                            <a href="{{ route('racks.index', ['q' => $activePlacement->rak->kode_rak]) }}" class="inline-flex items-center rounded-full border border-ink/8 bg-ink/[0.045] px-2.5 py-0.5 font-mono text-[10px] font-semibold text-ink hover:bg-white/80">
                                                {{ $activePlacement->rak->kode_rak }}
                                            </a>
                                        @elseif ($receipt->status_cucian === 'sudah_diambil')
                                            <span class="text-muted">Released</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td data-label="Laundry Status" class="whitespace-nowrap px-3 py-3">
                                        <span class="status-pill liquid-pill">
                                            <span class="status-dot {{ $receipt->status_cucian === 'diproses' ? 'dot-warning' : 'dot-success' }}"></span>
                                            <span>{{ $statusLabel }}</span>
                                        </span>
                                    </td>
                                    <td data-label="Payment" class="whitespace-nowrap px-3 py-3">
                                        <span class="status-pill liquid-pill">
                                            <span class="status-dot {{ $payDot }}"></span>
                                            <span>{{ $payLabel }}</span>
                                        </span>
                                        @if ($hasRefundDue)
                                            <div class="mt-0.5 font-mono text-[10px] font-semibold text-warning-ink">Refund Rp {{ number_format($receipt->refundDue(), 0, ',', '.') }}</div>
                                        @elseif (! $isPaid && $paidCredit > 0)
                                            <div class="mt-0.5 font-mono text-[10px] font-semibold text-warning-ink">Due Rp {{ number_format($receipt->amountDue(), 0, ',', '.') }}</div>
                                        @elseif ($isPaid && $receipt->dibayar_pada)
                                            <div class="mt-0.5 font-mono text-[10px] text-muted">{{ $receipt->dibayar_pada->format('d M Y H:i') }}</div>
                                        @endif
                                    </td>
                                    <td data-label="Total" class="whitespace-nowrap py-3 pl-3 text-right font-mono font-bold text-ink">
                                        Rp {{ number_format($amount, 2, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $transactions->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
