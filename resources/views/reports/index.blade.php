@extends('layouts.app')

@section('title', 'Sales Transaction History — Rak Boim')
@section('topbar_context', 'Reports · Sales Transaction History')

@section('content')
    <div class="space-y-5">
        {{-- Header & Filters --}}
        <section class="liquid-card glass-surface animate-glass-in rounded-[24px] p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-ink">
                        Sales Transaction History
                    </h1>
                    <p class="mt-1 text-xs text-muted">
                        Every active customer receipt within the selected date range. View weekly and monthly charts on the Dashboard.
                    </p>
                </div>

                <a
                    href="{{ route('reports.export.csv', array_filter(['start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d'), 'payment_status' => $paymentStatus === 'all' ? null : $paymentStatus, 'search' => $search])) }}"
                    class="btn-glass liquid-pill shrink-0 self-start px-4 py-2 text-xs font-semibold"
                >
                    Export CSV
                </a>
            </div>

            <form method="GET" action="{{ route('reports.index') }}" class="mt-4 flex flex-wrap items-end gap-2.5 border-t border-ink/8 pt-4">
                <div class="min-w-[140px] flex-1 sm:flex-initial">
                    <label for="start_date" class="mb-1 block text-[11px] font-semibold uppercase tracking-wider text-muted">
                        Start Date
                    </label>
                    <input
                        type="date"
                        id="start_date"
                        name="start_date"
                        value="{{ $startDate->format('Y-m-d') }}"
                        class="glass-input w-full rounded-full px-3.5 py-1.5 font-mono text-xs font-medium"
                    >
                </div>
                <div class="min-w-[140px] flex-1 sm:flex-initial">
                    <label for="end_date" class="mb-1 block text-[11px] font-semibold uppercase tracking-wider text-muted">
                        End Date
                    </label>
                    <input
                        type="date"
                        id="end_date"
                        name="end_date"
                        value="{{ $endDate->format('Y-m-d') }}"
                        class="glass-input w-full rounded-full px-3.5 py-1.5 font-mono text-xs font-medium"
                    >
                </div>
                <div class="min-w-[120px]">
                    <label for="payment_status" class="mb-1 block text-[11px] font-semibold uppercase tracking-wider text-muted">
                        Payment
                    </label>
                    <select
                        id="payment_status"
                        name="payment_status"
                        class="glass-input w-full rounded-full px-3.5 py-1.5 text-xs font-medium"
                    >
                        <option value="all" @selected($paymentStatus === 'all')>All</option>
                        <option value="lunas" @selected($paymentStatus === 'lunas')>Paid</option>
                        <option value="belum_lunas" @selected($paymentStatus === 'belum_lunas')>Unpaid</option>
                    </select>
                </div>
                <div class="min-w-[170px] flex-1 sm:max-w-[240px]">
                    <label for="search" class="mb-1 block text-[11px] font-semibold uppercase tracking-wider text-muted">
                        Search
                    </label>
                    <input
                        type="search"
                        id="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Receipt or name..."
                        class="glass-input w-full rounded-full px-3.5 py-1.5 text-xs font-medium placeholder:text-muted"
                    >
                </div>
                <button type="submit" class="btn-obsidian px-4 py-2 text-xs font-semibold">
                    Apply Filter
                </button>
            </form>

            @php
                $todayStr = now()->format('Y-m-d');
                $weekAgoStr = now()->subDays(6)->format('Y-m-d');
                $monthStartStr = now()->startOfMonth()->format('Y-m-d');
                $isCustomDates = $startDate->format('Y-m-d') !== $monthStartStr || $endDate->format('Y-m-d') !== $todayStr;
            @endphp
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span class="inline-flex max-w-full items-center rounded-full border border-ink/8 bg-ink/[0.045] px-3 py-1 font-mono text-[11px] font-semibold leading-snug text-ink">
                    Period: {{ $startDate->format('d M Y') }} – {{ $endDate->format('d M Y') }}
                </span>
                <a href="{{ route('reports.index', ['start_date' => $todayStr, 'end_date' => $todayStr]) }}" class="btn-glass liquid-pill px-3 py-1 text-[11px] font-semibold">Today</a>
                <a href="{{ route('reports.index', ['start_date' => $weekAgoStr, 'end_date' => $todayStr]) }}" class="btn-glass liquid-pill px-3 py-1 text-[11px] font-semibold">Last 7 Days</a>
                <a href="{{ route('reports.index', ['start_date' => $monthStartStr, 'end_date' => $todayStr]) }}" class="btn-glass liquid-pill px-3 py-1 text-[11px] font-semibold">This Month</a>
                @if ($paymentStatus !== 'all' || $search !== '' || $isCustomDates)
                    <a href="{{ route('reports.index') }}" class="btn-glass liquid-pill px-3 py-1 text-[11px] font-semibold">
                        Reset
                    </a>
                @endif
            </div>
        </section>

        <x-validation-summary />

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-1 rounded-[24px] p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Total Transactions</p>
                <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-ink">{{ number_format($summary['total_transactions']) }}</p>
                <p class="mt-1 text-xs text-muted">Active receipts in selected period.</p>
            </article>

            <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-1 rounded-[24px] p-5">
                <div class="flex items-center gap-2">
                    <span class="status-dot dot-success shrink-0" aria-hidden="true"></span>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Paid Revenue</p>
                </div>
                <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-ink">Rp {{ number_format((float) $summary['paid_revenue'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-muted">{{ $summary['paid_count'] }} settled receipts.</p>
                @if (($summary['refund_due_amount'] ?? 0) > 0)
                    <p class="mt-1 font-mono text-[11px] font-semibold text-warning-ink">Refund due: Rp {{ number_format((float) $summary['refund_due_amount'], 0, ',', '.') }}</p>
                @endif
            </article>

            <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-2 rounded-[24px] p-5">
                <div class="flex items-center gap-2">
                    <span class="status-dot {{ $summary['unpaid_amount'] > 0 ? 'dot-warning' : 'dot-success' }} shrink-0" aria-hidden="true"></span>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Unpaid Balance</p>
                </div>
                <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-ink">Rp {{ number_format((float) $summary['unpaid_amount'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-muted">{{ $summary['unpaid_count'] }} awaiting payment.</p>
            </article>

            <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-2 rounded-[24px] p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Total Billed</p>
                <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-ink">Rp {{ number_format((float) $summary['total_billed'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-muted">Combined value of matching receipts.</p>
            </article>
        </div>

        {{-- Transaction History Table (7 balanced columns to avoid 1280px clipping) --}}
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
                    <table role="table" class="responsive-table w-full text-left text-xs">
                        <thead class="border-b border-ink/10 text-[11px] font-semibold uppercase tracking-wider text-muted">
                            <tr>
                                <th class="pb-3 pr-3">Receipt</th>
                                <th class="pb-3 px-2.5">Customer &amp; Cashier</th>
                                <th class="pb-3 px-2.5">Services</th>
                                <th class="pb-3 px-2.5">Date &amp; Rack</th>
                                <th class="pb-3 px-2.5">Status</th>
                                <th class="pb-3 px-2.5">Payment</th>
                                <th class="pb-3 pl-2.5 text-right">Total</th>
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
                                    $statusDot = match ($receipt->status_cucian) {
                                        'siap_diambil' => 'dot-warning',
                                        'sudah_diambil' => 'dot-success',
                                        default => 'dot-obsidian',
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
                                    <td data-label="Receipt" class="whitespace-nowrap py-3 pr-3">
                                        <a href="{{ route('laundries.show', $receipt) }}" class="font-mono text-xs font-bold text-ink underline underline-offset-4">
                                            {{ $receipt->no_nota }}
                                        </a>
                                        <div class="mt-0.5 font-mono text-[11px] text-muted">{{ $receipt->kode_lacak }}</div>
                                    </td>
                                    <td data-label="Customer & Cashier" class="px-2.5 py-3">
                                        <div class="font-semibold text-ink">{{ $receipt->nama_pelanggan }}</div>
                                        <div class="mt-0.5 text-[11px] text-muted">{{ $receipt->diterimaOleh?->name ?? '-' }}</div>
                                    </td>
                                    <td data-label="Services" class="max-w-[200px] px-2.5 py-3 text-muted">
                                        {{ $servicesText !== '' ? $servicesText : '-' }}
                                    </td>
                                    <td data-label="Date & Rack" class="whitespace-nowrap px-2.5 py-3">
                                        <div class="font-mono text-muted">{{ $receipt->tanggal_masuk?->format('d M Y H:i') ?? '-' }}</div>
                                        <div class="mt-0.5">
                                            @if ($activePlacement?->rak)
                                                <a href="{{ route('racks.index', ['q' => $activePlacement->rak->kode_rak]) }}" class="inline-flex items-center rounded-full border border-ink/8 bg-ink/[0.045] px-2 py-0.5 font-mono text-[10px] font-semibold text-ink hover:bg-white/80">
                                                    {{ $activePlacement->rak->kode_rak }}
                                                </a>
                                            @elseif ($receipt->status_cucian === 'sudah_diambil')
                                                <span class="text-[11px] text-muted">Released</span>
                                            @else
                                                <span class="text-[11px] text-muted">Unassigned</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td data-label="Status" class="whitespace-nowrap px-2.5 py-3">
                                        <span class="status-pill liquid-pill">
                                            <span class="status-dot {{ $statusDot }}" aria-hidden="true"></span>
                                            <span>{{ $statusLabel }}</span>
                                        </span>
                                    </td>
                                    <td data-label="Payment" class="whitespace-nowrap px-2.5 py-3">
                                        <span class="status-pill liquid-pill">
                                            <span class="status-dot {{ $payDot }}" aria-hidden="true"></span>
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
                                    <td data-label="Total" class="whitespace-nowrap py-3 pl-2.5 text-right font-mono font-bold text-ink">
                                        Rp {{ number_format($amount, 0, ',', '.') }}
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
