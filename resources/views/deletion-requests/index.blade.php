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
                    Review cashier receipt correction appeals (before vs proposed changes). Approving updates the receipt without deleting it.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-ink/8 bg-ink/[0.045] px-3 font-mono text-[11px] font-semibold text-ink">
                    <span class="status-dot {{ $summary['pending'] > 0 ? 'dot-danger t-badge-pulse' : 'dot-success' }}"></span>
                    <span>Pending: {{ $summary['pending'] }}</span>
                </span>
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-ink/8 bg-ink/[0.045] px-3 font-mono text-[11px] font-semibold text-ink">
                    <span class="status-dot dot-success"></span>
                    <span>Approved: {{ $summary['approved'] }}</span>
                </span>
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-ink/8 bg-ink/[0.045] px-3 font-mono text-[11px] font-semibold text-ink">
                    <span class="status-dot dot-warning"></span>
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
                                <th class="pb-3 px-3">Proposed Changes</th>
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
                                    <td data-label="Proposed Changes" class="px-3 py-3 text-xs">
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
                                            <div class="inline-flex items-center gap-2">
                                                <form action="{{ route('edit-approvals.reject', $item) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="btn-glass liquid-pill cursor-pointer px-3 py-1.5 text-xs font-semibold">
                                                        Reject
                                                    </button>
                                                </form>
                                                <button
                                                    type="button"
                                                    data-modal-open="approve-edit-modal-{{ $item->id_permintaan }}"
                                                    class="btn-obsidian cursor-pointer px-3 py-1.5 text-xs font-semibold"
                                                >
                                                    Approve &amp; Apply
                                                </button>
                                            </div>
                                        @else
                                            <span class="status-pill liquid-pill">
                                                <span class="status-dot {{ $tab === 'approved' ? 'dot-success' : 'dot-danger' }}"></span>
                                                <span>
                                                    {{ $tab === 'approved' ? 'Approved' : 'Rejected' }}
                                                    @if ($item->pemutus)
                                                        &middot; {{ $item->pemutus->name }}
                                                    @endif
                                                </span>
                                            </span>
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
                $willResetPaid = $item->cucian?->status_bayar === 'lunas' && $newTotal !== null && $newTotal > (float) $item->cucian->jumlah_bayar;
            @endphp
            <div
                id="approve-edit-modal-{{ $item->id_permintaan }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="approve-title-{{ $item->id_permintaan }}"
                aria-hidden="true"
                class="t-modal-backdrop"
            >
                <div class="t-modal-panel liquid-card glass-surface rounded-[22px] p-6">
                    <div>
                        <h2 id="approve-title-{{ $item->id_permintaan }}" class="text-base font-bold text-ink">
                            Apply edit to {{ $item->cucian?->no_nota ?? "#{$item->id_cucian}" }}?
                        </h2>
                        <p class="mt-0.5 text-[11px] font-medium text-muted">
                            The receipt stays active in the warehouse queue and rack.
                        </p>
                    </div>

                    <div class="liquid-inset mt-4 space-y-2 rounded-2xl p-3.5 text-xs text-muted">
                        <p><strong class="text-ink">Reason:</strong> {{ $item->alasan_pengajuan }}</p>
                        @if ($item->nama_pelanggan_baru)
                            <p><strong class="text-ink">Customer:</strong> {{ $oldName }} &rarr; <span class="font-semibold text-ink">{{ $item->nama_pelanggan_baru }}</span></p>
                        @endif
                        @if (is_array($item->perubahan_layanan) && $item->perubahan_layanan !== [])
                            <div>
                                <p class="font-semibold text-ink">Proposed Services:</p>
                                <ul class="mt-1 list-disc space-y-0.5 pl-4 font-mono text-[11px]">
                                    @foreach ($item->perubahan_layanan as $line)
                                        <li>{{ $line['nama_layanan'] ?? "Service #{$line['id_layanan']}" }}: {{ (float) $line['jumlah'] }} {{ $line['satuan'] ?? '' }}</li>
                                    @endforeach
                                </ul>
                                <p class="mt-1.5 font-mono">
                                    Total: Rp {{ number_format($oldTotal, 2, ',', '.') }} &rarr; <strong class="text-ink">Rp {{ number_format((float) $newTotal, 2, ',', '.') }}</strong>
                                </p>
                            </div>
                        @endif
                        @if ($willResetPaid)
                            <p class="font-medium text-warning-ink">
                                Warning: This receipt is Paid and the new total is higher. Approving will reset payment status to Unpaid so the cashier settles the updated amount before pickup.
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

    @if ($tab === 'direct')
        @foreach ($activeReceipts as $receipt)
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
                    <p class="mt-3 break-words text-base font-semibold">{{ $receipt->nama_pelanggan }}</p>
                    <p class="mt-1 break-words font-mono text-sm">{{ $receipt->kode_lacak }}</p>
                    <p id="direct-delete-description-{{ $receipt->id_cucian }}" class="mt-4 text-sm text-muted">
                        This hides the receipt from the active queue and customer tracking and releases its rack space.
                        You cannot restore it from this screen.
                    </p>
                    <form action="{{ route('edit-approvals.direct', $receipt) }}" method="POST" class="mt-6 flex flex-wrap justify-end gap-3">
                        @csrf
                        @method('DELETE')
                        <button type="button" data-modal-close data-modal-autofocus class="btn-glass px-4 py-2.5 text-sm">Cancel</button>
                        <button type="submit" class="btn-obsidian btn-danger-solid px-4 py-2.5 text-sm">Archive Receipt</button>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
@endpush
