@extends('layouts.app')

@section('title', 'Edit Approvals — Rak Boim')
@section('topbar_context', 'Edit Approvals · Receipt Correction Appeals')

@section('content')
    {{-- Row 1: Header & Queue Summary --}}
    <section class="liquid-card glass-surface animate-glass-in rounded-[24px] p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink">
                    Edit Approval Queue
                </h1>
                <p class="mt-1 text-xs text-muted">
                    Review cashier receipt correction appeals (before vs proposed changes). Open details anytime to audit approved or rejected revisions.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-ink/8 bg-ink/[0.045] px-3 font-mono text-[11px] font-semibold text-ink">
                    <span class="status-dot {{ $summary['pending'] > 0 ? 'dot-danger' : 'dot-success' }}" aria-hidden="true"></span>
                    <span>Pending: {{ $summary['pending'] }}</span>
                </span>
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-ink/8 bg-ink/[0.045] px-3 font-mono text-[11px] font-semibold text-ink">
                    <span class="status-dot dot-success" aria-hidden="true"></span>
                    <span>Approved: {{ $summary['approved'] }}</span>
                </span>
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-ink/8 bg-ink/[0.045] px-3 font-mono text-[11px] font-semibold text-ink">
                    <span class="status-dot {{ $summary['rejected'] > 0 ? 'dot-warning' : 'dot-obsidian' }}" aria-hidden="true"></span>
                    <span>Rejected: {{ $summary['rejected'] }}</span>
                </span>
            </div>
        </div>
    </section>

    <x-validation-summary />

    {{-- Row 2: Status Tabs & Emergency Archive Trigger --}}
    <section class="liquid-card glass-surface animate-glass-in delay-1 rounded-[24px] p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $tabs = [
                        'pending' => "Pending Verification ({$summary['pending']})",
                        'approved' => "Approved ({$summary['approved']})",
                        'rejected' => "Rejected ({$summary['rejected']})",
                    ];
                @endphp
                @foreach ($tabs as $key => $label)
                    <a
                        href="{{ route('edit-approvals.index', ['tab' => $key]) }}"
                        @if ($tab === $key) aria-current="page" @endif
                        class="{{ $tab === $key ? 'btn-obsidian' : 'btn-glass liquid-pill' }} px-3.5 py-1.5 text-xs"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <a href="{{ route('edit-approvals.index', ['tab' => 'direct']) }}"
                @if ($tab === 'direct') aria-current="page" @endif
                class="{{ $tab === 'direct' ? 'btn-obsidian' : 'btn-glass liquid-pill' }} px-3.5 py-1.5 text-xs font-semibold">
                Archive Receipt
            </a>
        </div>
    </section>

    {{-- Row 3: Queue / History Table --}}
    @if ($tab === 'direct')
        <section class="liquid-card glass-surface rounded-[24px] p-5" aria-labelledby="receipt-search-title">
            <h2 id="receipt-search-title" class="text-base font-bold">Archive an erroneous receipt</h2>
            <p class="mt-1 text-sm text-muted">Emergency Owner/Warehouse Manager action. Archived receipts leave the active queue, customer tracking, and release their rack space.</p>
            <form action="{{ route('edit-approvals.index') }}" method="GET" class="mt-4 flex flex-wrap items-end gap-3">
                <input type="hidden" name="tab" value="direct">
                <div class="min-w-0 flex-1">
                    <label for="receipt-search" class="mb-1 block text-sm font-semibold">Receipt or customer</label>
                    <input id="receipt-search" type="search" name="search" value="{{ $search }}" maxlength="100"
                        class="glass-input w-full rounded-xl px-4 py-2.5 text-base" placeholder="Receipt number, tracking code, or name">
                </div>
                <button type="submit" class="btn-obsidian px-5 py-2.5 text-sm">Search</button>
                @if ($search !== '')
                    <a href="{{ route('edit-approvals.index', ['tab' => 'direct']) }}" class="btn-glass px-4 py-2.5 text-sm">Clear</a>
                @endif
            </form>
            <p role="status" class="mt-4 text-sm text-muted">{{ $activeReceipts->total() }} active receipts{{ $search !== '' ? ' matching your search' : '' }}.</p>
            <ul class="mt-3 divide-y divide-ink/10">
                @forelse ($activeReceipts as $receipt)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                        <div class="min-w-0 break-words">
                            <p class="font-mono text-sm font-bold">{{ $receipt->no_nota }}</p>
                            <p class="text-sm">{{ $receipt->nama_pelanggan }}</p>
                            <p class="font-mono text-sm text-muted">{{ $receipt->kode_lacak }}</p>
                        </div>
                        <button type="button" data-modal-open="direct-delete-modal-{{ $receipt->id_cucian }}"
                            class="btn-glass btn-danger-soft px-4 py-2.5 text-sm"
                            aria-label="Review archive of {{ $receipt->no_nota }}">
                            Review &amp; Archive
                        </button>
                    </li>
                @empty
                    <li class="py-6 text-sm">No active receipts match. Try a different name or receipt number.</li>
                @endforelse
            </ul>
            <div class="mt-4">{{ $activeReceipts->links() }}</div>
        </section>
    @else
        <section class="liquid-card glass-surface animate-glass-in delay-2 rounded-[24px] p-5" aria-label="Edit Verification List">
            @if ($rows->isEmpty())
                <div class="liquid-inset rounded-2xl px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-ink">
                        {{ $tab === 'pending' ? 'No pending edit appeals.' : 'No verification history in this tab.' }}
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table role="table" class="responsive-table w-full text-left text-sm">
                        <thead class="border-b border-ink/10 font-mono text-[10px] font-semibold tracking-wider text-muted uppercase">
                            <tr>
                                <th class="pb-3 pr-4">Receipt &amp; Customer</th>
                                <th class="pb-3 px-3">{{ $tab === 'approved' ? 'Applied Changes' : 'Proposed Changes' }}</th>
                                <th class="pb-3 px-3">Requested By</th>
                                <th class="pb-3 px-3">Reason</th>
                                <th class="pb-3 px-3">Timestamp</th>
                                <th class="pb-3 pl-3 text-right">{{ $tab === 'pending' ? 'Actions' : 'Decision' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink/8">
                            @foreach ($rows as $item)
                                @php
                                    $before = is_array($item->data_sebelumnya) ? $item->data_sebelumnya : [];
                                    $oldName = $before['nama_pelanggan'] ?? $item->cucian?->nama_pelanggan ?? '-';
                                    $oldTotal = isset($before['total_tagihan']) ? (float) $before['total_tagihan'] : (float) ($item->cucian?->totalTagihan() ?? 0);
                                    $newTotal = $item->proposedTotal();
                                    $adj = is_array($item->penyesuaian_bayar) ? $item->penyesuaian_bayar : null;
                                    $itemDiffs = $item->itemDiffs();
                                    $changedItemCount = collect($itemDiffs)->where('change', '!=', 'unchanged')->count();
                                @endphp
                                <tr
                                    style="--stagger-index: {{ min($loop->index, 11) }};"
                                    class="cascade-item transition hover:bg-white/40"
                                >
                                    <td data-label="Receipt & Customer" class="py-3 pr-4">
                                        @if ($item->cucian && $item->cucian->dihapus_pada === null)
                                            <a href="{{ route('laundries.show', $item->cucian) }}" class="font-mono font-bold text-ink underline underline-offset-4">
                                                {{ $item->cucian->no_nota }}
                                            </a>
                                        @else
                                            <p class="font-mono font-bold text-ink">
                                                {{ $item->cucian?->no_nota ?? "Receipt #{$item->id_cucian}" }}
                                            </p>
                                        @endif
                                        <p class="text-[11px] text-muted">
                                            {{ $item->cucian?->nama_pelanggan ?? '-' }}
                                            @if ($item->cucian?->kode_lacak)
                                                &middot; <span class="font-mono">{{ $item->cucian->kode_lacak }}</span>
                                            @endif
                                        </p>
                                    </td>
                                    <td data-label="Changes" class="px-3 py-3 text-xs">
                                        @if ($item->hasEditProposal())
                                            @if ($item->nama_pelanggan_baru)
                                                <p class="text-muted">
                                                    Name: <span class="line-through">{{ $oldName }}</span> &rarr; <strong class="text-ink">{{ $item->nama_pelanggan_baru }}</strong>
                                                </p>
                                            @endif
                                            @if ($newTotal !== null)
                                                <p class="mt-0.5 font-mono text-muted">
                                                    Total: Rp {{ number_format($oldTotal, 0, ',', '.') }} &rarr; <strong class="text-ink">Rp {{ number_format($newTotal, 0, ',', '.') }}</strong>
                                                </p>
                                            @endif
                                            @if ($changedItemCount > 0)
                                                <p class="mt-0.5 text-[11px] text-muted">
                                                    {{ $changedItemCount }} service line{{ $changedItemCount === 1 ? '' : 's' }} changed
                                                </p>
                                            @endif
                                            @if ($adj && ($adj['type'] ?? null) === 'refund_due')
                                                <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-warning-surface px-2 py-0.5 font-mono text-[10px] font-semibold text-warning-ink">
                                                    Refund Due: Rp {{ number_format((float) ($adj['refund_due'] ?? 0), 0, ',', '.') }}
                                                    @if (! empty($adj['refund_settled_at']))
                                                        &middot; Settled
                                                    @endif
                                                </span>
                                            @elseif ($adj && ($adj['type'] ?? null) === 'balance_due')
                                                <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-warning-surface px-2 py-0.5 font-mono text-[10px] font-semibold text-warning-ink">
                                                    Balance Due: Rp {{ number_format((float) ($adj['amount_due'] ?? 0), 0, ',', '.') }}
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-muted">General note appeal</span>
                                        @endif
                                    </td>
                                    <td data-label="Requested By" class="px-3 py-3 font-semibold text-ink">
                                        {{ $item->pengaju?->name ?? 'Cashier' }}
                                    </td>
                                    <td data-label="Reason" class="px-3 py-3 max-w-xs text-muted">
                                        {{ $item->alasan_pengajuan }}
                                    </td>
                                    <td data-label="Timestamp" class="px-3 py-3 whitespace-nowrap font-mono text-xs text-muted">
                                        {{ ($tab === 'pending' ? $item->diajukan_pada : $item->diputuskan_pada)?->format('d M Y H:i') ?? '-' }}
                                    </td>
                                    <td data-label="{{ $tab === 'pending' ? 'Actions' : 'Decision' }}" class="py-3 pl-3 text-right">
                                        @if ($tab === 'pending')
                                            <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                                <button
                                                    type="button"
                                                    data-modal-open="reject-edit-modal-{{ $item->id_permintaan }}"
                                                    class="btn-glass liquid-pill cursor-pointer whitespace-nowrap px-3 py-1.5 text-xs font-semibold"
                                                >
                                                    Reject
                                                </button>
                                                <button
                                                    type="button"
                                                    data-modal-open="approve-edit-modal-{{ $item->id_permintaan }}"
                                                    class="btn-obsidian cursor-pointer whitespace-nowrap px-3 py-1.5 text-xs font-semibold"
                                                >
                                                    Approve &amp; Apply
                                                </button>
                                            </div>
                                        @else
                                            <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                                <span class="status-pill liquid-pill">
                                                    <span class="status-dot {{ $tab === 'approved' ? 'dot-success' : 'dot-danger' }}"></span>
                                                    <span>
                                                        {{ $tab === 'approved' ? 'Approved' : 'Rejected' }}
                                                        @if ($item->pemutus)
                                                            &middot; {{ $item->pemutus->name }}
                                                        @endif
                                                    </span>
                                                </span>
                                                <button
                                                    type="button"
                                                    data-modal-open="edit-detail-modal-{{ $item->id_permintaan }}"
                                                    class="btn-glass liquid-pill cursor-pointer px-3 py-1.5 text-xs font-semibold"
                                                >
                                                    View Details
                                                </button>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <div class="mt-4">{{ $rows->links() }}</div>
        </section>
    @endif
@endsection

@push('modals')
    @if ($tab === 'pending')
        @foreach ($rows as $item)
            @php
                $before = is_array($item->data_sebelumnya) ? $item->data_sebelumnya : [];
                $oldName = $before['nama_pelanggan'] ?? $item->cucian?->nama_pelanggan ?? '-';
                $oldTotal = isset($before['total_tagihan']) ? (float) $before['total_tagihan'] : (float) ($item->cucian?->totalTagihan() ?? 0);
                $newTotal = $item->proposedTotal();
                $itemDiffs = $item->itemDiffs();
                $prevPaid = round((float) ($item->cucian?->jumlah_bayar ?? 0), 2);
                $isPaidOrPartial = $item->cucian?->status_bayar === 'lunas' || $prevPaid > 0;
                $previewDiff = ($isPaidOrPartial && $newTotal !== null) ? round($prevPaid - $newTotal, 2) : 0.0;
            @endphp
            <div
                id="approve-edit-modal-{{ $item->id_permintaan }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="approve-title-{{ $item->id_permintaan }}"
                aria-hidden="true"
                class="t-modal-backdrop"
            >
                <div class="t-modal-panel liquid-card glass-surface max-w-2xl rounded-[22px] p-6">
                    <div>
                        <h2 id="approve-title-{{ $item->id_permintaan }}" class="text-base font-bold text-ink">
                            Apply edit to {{ $item->cucian?->no_nota ?? "#{$item->id_cucian}" }}?
                        </h2>
                        <p class="mt-0.5 text-[11px] font-medium text-muted">
                            The receipt stays active in the warehouse queue and rack.
                        </p>
                    </div>

                    <div class="liquid-inset mt-4 space-y-3 rounded-2xl p-4 text-xs text-muted">
                        <p><strong class="text-ink">Reason:</strong> {{ $item->alasan_pengajuan }}</p>
                        @if ($item->nama_pelanggan_baru)
                            <p><strong class="text-ink">Customer:</strong> <span class="line-through">{{ $oldName }}</span> &rarr; <span class="font-semibold text-ink">{{ $item->nama_pelanggan_baru }}</span></p>
                        @endif
                        @if ($itemDiffs !== [])
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-[11px]">
                                    <thead class="border-b border-ink/10 font-mono text-[10px] uppercase">
                                        <tr>
                                            <th class="py-1.5 pr-2">Service</th>
                                            <th class="px-2 py-1.5 text-right">Before</th>
                                            <th class="px-2 py-1.5 text-right">After</th>
                                            <th class="py-1.5 pl-2 text-right">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-ink/8 font-mono">
                                        @foreach ($itemDiffs as $diff)
                                            <tr>
                                                <td class="py-1.5 pr-2 font-sans font-medium text-ink">{{ $diff['nama_layanan'] }}</td>
                                                <td class="px-2 py-1.5 text-right">
                                                    {{ $diff['old_qty'] !== null ? $diff['old_qty'].' '.$diff['satuan'] : '—' }}
                                                </td>
                                                <td class="px-2 py-1.5 text-right font-semibold text-ink">
                                                    {{ $diff['new_qty'] !== null ? $diff['new_qty'].' '.$diff['satuan'] : 'Removed' }}
                                                </td>
                                                <td class="py-1.5 pl-2 text-right font-sans uppercase text-[10px] font-semibold {{ $diff['change'] === 'unchanged' ? 'text-muted' : 'text-ink' }}">
                                                    {{ $diff['change'] }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <p class="font-mono">
                                Total: Rp {{ number_format($oldTotal, 2, ',', '.') }} &rarr; <strong class="text-ink">Rp {{ number_format((float) $newTotal, 2, ',', '.') }}</strong>
                            </p>
                        @endif
                        @if ($previewDiff > 0)
                            <p class="font-medium text-warning-ink">
                                Overpayment: Customer already paid Rp {{ number_format($prevPaid, 2, ',', '.') }}. Approving will flag a Refund Due of Rp {{ number_format($previewDiff, 2, ',', '.') }} to settle before pickup.
                            </p>
                        @elseif ($previewDiff < 0)
                            <p class="font-medium text-warning-ink">
                                Balance Due: Previous payment of Rp {{ number_format($prevPaid, 2, ',', '.') }} stays as credit. Cashier will collect the remaining Rp {{ number_format(abs($previewDiff), 2, ',', '.') }} before pickup.
                            </p>
                        @endif
                    </div>

                    <div class="mt-5 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            data-modal-close
                            data-modal-autofocus
                            class="btn-glass liquid-pill cursor-pointer px-4 py-2 text-xs font-semibold"
                        >
                            Cancel
                        </button>
                        <form action="{{ route('edit-approvals.approve', $item) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn-obsidian cursor-pointer px-4 py-2 text-xs font-semibold">
                                Approve &amp; Apply Edit
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    @if ($tab === 'approved' || $tab === 'rejected')
        @foreach ($rows as $item)
            @php
                $before = is_array($item->data_sebelumnya) ? $item->data_sebelumnya : [];
                $oldName = $before['nama_pelanggan'] ?? $item->cucian?->nama_pelanggan ?? '-';
                $oldTotal = isset($before['total_tagihan']) ? (float) $before['total_tagihan'] : (float) ($item->cucian?->totalTagihan() ?? 0);
                $newTotal = $item->proposedTotal();
                $itemDiffs = $item->itemDiffs();
                $adj = is_array($item->penyesuaian_bayar) ? $item->penyesuaian_bayar : null;
            @endphp
            <div
                id="edit-detail-modal-{{ $item->id_permintaan }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="detail-title-{{ $item->id_permintaan }}"
                aria-hidden="true"
                class="t-modal-backdrop"
            >
                <div class="t-modal-panel liquid-card glass-surface max-w-2xl rounded-[22px] p-6">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 id="detail-title-{{ $item->id_permintaan }}" class="text-base font-bold text-ink">
                                Edit Appeal Details · {{ $item->cucian?->no_nota ?? "#{$item->id_cucian}" }}
                            </h2>
                            <p class="mt-0.5 text-[11px] text-muted">
                                Submitted by {{ $item->pengaju?->name ?? 'Cashier' }}
                                @if ($item->diajukan_pada) on {{ $item->diajukan_pada->format('d M Y H:i') }} @endif
                            </p>
                        </div>
                        <span class="status-pill liquid-pill">
                            <span class="status-dot {{ $tab === 'approved' ? 'dot-success' : 'dot-danger' }}"></span>
                            <span>{{ $tab === 'approved' ? 'Approved' : 'Rejected' }}</span>
                        </span>
                    </div>

                    <div class="liquid-inset mt-4 space-y-3 rounded-2xl p-4 text-xs text-muted">
                        <div class="grid gap-2 sm:grid-cols-2">
                            <p><strong class="text-ink">Reviewed by:</strong> {{ $item->pemutus?->name ?? '-' }}</p>
                            <p><strong class="text-ink">Decision at:</strong> <span class="font-mono">{{ $item->diputuskan_pada?->format('d M Y H:i') ?? '-' }}</span></p>
                        </div>

                        <p><strong class="text-ink">Reason:</strong> {{ $item->alasan_pengajuan }}</p>

                        @if ($item->nama_pelanggan_baru)
                            <p>
                                <strong class="text-ink">Customer Name:</strong>
                                <span class="line-through">{{ $oldName }}</span> &rarr; <strong class="text-ink">{{ $item->nama_pelanggan_baru }}</strong>
                            </p>
                        @endif

                        @if ($itemDiffs !== [])
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-[11px]">
                                    <thead class="border-b border-ink/10 font-mono text-[10px] uppercase">
                                        <tr>
                                            <th class="py-1.5 pr-2">Service</th>
                                            <th class="px-2 py-1.5 text-right">Before Qty</th>
                                            <th class="px-2 py-1.5 text-right">After Qty</th>
                                            <th class="px-2 py-1.5 text-right">Before Subtotal</th>
                                            <th class="px-2 py-1.5 text-right">After Subtotal</th>
                                            <th class="py-1.5 pl-2 text-right">Change</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-ink/8 font-mono">
                                        @foreach ($itemDiffs as $diff)
                                            <tr>
                                                <td class="py-1.5 pr-2 font-sans font-medium text-ink">{{ $diff['nama_layanan'] }}</td>
                                                <td class="px-2 py-1.5 text-right">
                                                    {{ $diff['old_qty'] !== null ? $diff['old_qty'].' '.$diff['satuan'] : '—' }}
                                                </td>
                                                <td class="px-2 py-1.5 text-right font-semibold text-ink">
                                                    {{ $diff['new_qty'] !== null ? $diff['new_qty'].' '.$diff['satuan'] : 'Removed' }}
                                                </td>
                                                <td class="px-2 py-1.5 text-right">
                                                    {{ $diff['old_subtotal'] !== null ? 'Rp '.number_format($diff['old_subtotal'], 0, ',', '.') : '—' }}
                                                </td>
                                                <td class="px-2 py-1.5 text-right font-semibold text-ink">
                                                    {{ $diff['new_subtotal'] !== null ? 'Rp '.number_format($diff['new_subtotal'], 0, ',', '.') : '—' }}
                                                </td>
                                                <td class="py-1.5 pl-2 text-right font-sans uppercase text-[10px] font-semibold {{ $diff['change'] === 'unchanged' ? 'text-muted' : 'text-ink' }}">
                                                    {{ $diff['change'] }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if ($newTotal !== null)
                            <p class="border-t border-ink/10 pt-2 font-mono">
                                <strong class="font-sans text-ink">Total:</strong>
                                Rp {{ number_format($oldTotal, 2, ',', '.') }} &rarr;
                                <strong class="text-ink">Rp {{ number_format((float) $newTotal, 2, ',', '.') }}</strong>
                                @php $totalDiff = round((float) $newTotal - $oldTotal, 2); @endphp
                                <span class="ml-1">({{ $totalDiff >= 0 ? '+' : '' }}Rp {{ number_format($totalDiff, 2, ',', '.') }})</span>
                            </p>
                        @endif

                        @if ($adj)
                            <div class="rounded-xl border border-ink/10 bg-white/60 p-3 font-mono text-[11px] text-ink">
                                <p class="font-sans font-semibold">Payment Adjustment Impact</p>
                                <p class="mt-1 text-muted">
                                    Previously Paid: <strong class="text-ink">Rp {{ number_format((float) ($adj['previous_paid'] ?? 0), 2, ',', '.') }}</strong>
                                    &middot; Revised Total: <strong class="text-ink">Rp {{ number_format((float) ($adj['new_total'] ?? 0), 2, ',', '.') }}</strong>
                                </p>
                                @if (($adj['type'] ?? null) === 'refund_due')
                                    <p class="mt-1 font-sans font-medium text-warning-ink">
                                        Overpayment Refund Due: <strong class="font-mono">Rp {{ number_format((float) ($adj['refund_due'] ?? 0), 2, ',', '.') }}</strong>
                                        @if (! empty($adj['refund_settled_at']))
                                            (Confirmed {{ \Illuminate\Support\Carbon::parse($adj['refund_settled_at'])->format('d M Y H:i') }}{{ ! empty($adj['refund_settled_by']) ? ' by '.$adj['refund_settled_by'] : '' }})
                                        @else
                                            (Pending refund)
                                        @endif
                                    </p>
                                @elseif (($adj['type'] ?? null) === 'balance_due')
                                    <p class="mt-1 font-sans font-medium text-warning-ink">
                                        Balance Due (Short): <strong class="font-mono">Rp {{ number_format((float) ($adj['amount_due'] ?? 0), 2, ',', '.') }}</strong>
                                    </p>
                                @else
                                    <p class="mt-1 font-sans text-muted">No extra balance or refund required.</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="mt-5 flex items-center justify-end gap-2.5">
                        @if ($item->cucian && $item->cucian->dihapus_pada === null)
                            <a href="{{ route('laundries.show', $item->cucian) }}" class="btn-glass liquid-pill px-4 py-2 text-xs font-semibold">
                                Open Receipt &rarr;
                            </a>
                        @endif
                        <button
                            type="button"
                            data-modal-close
                            data-modal-autofocus
                            class="btn-obsidian cursor-pointer px-4 py-2 text-xs font-semibold"
                        >
                            Close
                        </button>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    @if ($tab === 'pending')
        @foreach ($rows as $item)
            <div
                id="reject-edit-modal-{{ $item->id_permintaan }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="reject-edit-title-{{ $item->id_permintaan }}"
                aria-hidden="true"
                class="t-modal-backdrop"
            >
                <div class="t-modal-panel liquid-card glass-surface rounded-[22px] p-6">
                    <h2 id="reject-edit-title-{{ $item->id_permintaan }}" class="text-lg font-bold text-ink">
                        Reject edit appeal for {{ $item->cucian?->no_nota ?? 'receipt' }}?
                    </h2>
                    <p class="mt-2 text-xs leading-relaxed text-muted">
                        Requested by <strong class="text-ink">{{ $item->pengaju?->name ?? 'Cashier' }}</strong>.
                        Rejecting leaves the original receipt items and totals unchanged.
                    </p>
                    <form action="{{ route('edit-approvals.reject', $item) }}" method="POST" data-prevent-repeat class="mt-5 flex flex-wrap justify-end gap-2.5">
                        @csrf
                        <button type="button" data-modal-close data-modal-autofocus class="btn-glass liquid-pill px-4 py-2 text-xs font-semibold">Cancel</button>
                        <button type="submit" class="btn-obsidian btn-danger-solid px-4 py-2 text-xs font-semibold">Confirm Reject</button>
                    </form>
                </div>
            </div>
        @endforeach
    @endif

    @if ($tab === 'direct')
        @foreach ($activeReceipts as $receipt)
            @php
                $isRcptPaid = $receipt->status_bayar === 'lunas';
                $rcptRack = $receipt->penempatanAktif->first();
            @endphp
            <div
                id="direct-delete-modal-{{ $receipt->id_cucian }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="direct-delete-title-{{ $receipt->id_cucian }}"
                aria-describedby="direct-delete-description-{{ $receipt->id_cucian }}"
                aria-hidden="true"
                class="t-modal-backdrop"
            >
                <div class="t-modal-panel liquid-card glass-surface rounded-[22px] p-6">
                    <h2 id="direct-delete-title-{{ $receipt->id_cucian }}" class="text-lg font-bold text-ink">
                        Archive receipt {{ $receipt->no_nota }}?
                    </h2>
                    <div class="liquid-inset mt-3 space-y-1.5 rounded-2xl p-3.5 text-xs">
                        <div class="flex justify-between gap-2"><span class="text-muted">Customer</span><span class="font-semibold text-ink">{{ $receipt->nama_pelanggan }}</span></div>
                        <div class="flex justify-between gap-2"><span class="text-muted">Tracking</span><span class="font-mono font-semibold text-ink">{{ $receipt->kode_lacak }}</span></div>
                        <div class="flex justify-between gap-2">
                            <span class="text-muted">Payment</span>
                            <span class="font-semibold {{ $isRcptPaid ? 'text-warning-ink' : 'text-ink' }}">
                                {{ $isRcptPaid ? 'Paid (Rp '.number_format((float) $receipt->jumlah_bayar, 0, ',', '.').')' : 'Unpaid' }}
                            </span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-muted">Rack Placement</span>
                            <span class="font-mono font-semibold text-ink">
                                {{ $rcptRack?->rak ? $rcptRack->rak->kode_rak.' ('.number_format((float) $rcptRack->berat_kg, 2).' kg)' : 'None' }}
                            </span>
                        </div>
                    </div>
                    <p id="direct-delete-description-{{ $receipt->id_cucian }}" class="mt-4 text-xs leading-relaxed text-muted">
                        This hides the receipt from the active queue and customer tracking and releases its rack space.
                        You cannot restore it from this screen.
                    </p>
                    <form action="{{ route('edit-approvals.direct', $receipt) }}" method="POST" data-prevent-repeat class="mt-5 flex flex-wrap justify-end gap-2.5">
                        @csrf
                        @method('DELETE')
                        <button type="button" data-modal-close data-modal-autofocus class="btn-glass liquid-pill px-4 py-2 text-xs font-semibold">Cancel</button>
                        <button type="submit" class="btn-obsidian btn-danger-solid px-4 py-2 text-xs font-semibold">Archive Receipt</button>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
@endpush
