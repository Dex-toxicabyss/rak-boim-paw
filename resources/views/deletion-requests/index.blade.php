@extends('layouts.app')

@section('title', 'Delete Approvals — Rak Boim')
@section('topbar_context', 'Deletion Approvals · Supervisor Verification')

@section('content')
    {{-- Row 1: Header & Queue Summary --}}
    <section class="liquid-card glass-surface animate-glass-in rounded-[24px] p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-[#1D1D1F]">
                    Deletion Approval Queue
                </h1>
                <p class="mt-1 text-xs text-[#52525B]">
                    Review cashier requests. Deleted receipts leave the active queue and customer tracking; their rack space is released.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                    <span class="status-dot {{ $summary['pending'] > 0 ? 'dot-danger t-badge-pulse' : 'dot-success' }}"></span>
                    <span>Pending: {{ $summary['pending'] }}</span>
                </span>
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                    <span class="status-dot dot-success"></span>
                    <span>Approved: {{ $summary['approved'] }}</span>
                </span>
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-3 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                    <span class="status-dot dot-warning"></span>
                    <span>Rejected: {{ $summary['rejected'] }}</span>
                </span>
            </div>
        </div>
    </section>

    @if ($errors->any())
        <div role="alert" data-error-shake class="liquid-card glass-surface t-toast flex items-center gap-2.5 rounded-2xl border border-[#D70015]/25 px-4 py-3 text-xs font-medium text-[#991B1B]">
            <span class="status-dot dot-danger"></span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- Row 2: Status Tabs & Direct Soft-Delete Trigger --}}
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
                        href="{{ route('deletions.index', ['tab' => $key]) }}"
                        @if ($tab === $key) aria-current="page" @endif
                        class="{{ $tab === $key ? 'btn-obsidian' : 'btn-glass liquid-pill' }} px-3.5 py-1.5 text-xs"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <a href="{{ route('deletions.index', ['tab' => 'direct']) }}"
                @if ($tab === 'direct') aria-current="page" @endif
                class="{{ $tab === 'direct' ? 'btn-obsidian' : 'btn-glass liquid-pill' }} px-3.5 py-1.5 text-sm font-semibold">
                Find Receipt to Delete
            </a>
        </div>
    </section>

    {{-- Row 3: Queue / History Table --}}
    @if ($tab === 'direct')
        <section class="liquid-card glass-surface rounded-[24px] p-5" aria-labelledby="receipt-search-title">
            <h2 id="receipt-search-title" class="text-base font-bold">Find a receipt</h2>
            <p class="mt-1 text-sm text-[#52525B]">Search all active receipts by number, tracking code, or customer. Review the selected receipt before deleting.</p>
            <form action="{{ route('deletions.index') }}" method="GET" class="mt-4 flex flex-wrap items-end gap-3">
                <input type="hidden" name="tab" value="direct">
                <div class="min-w-0 flex-1">
                    <label for="receipt-search" class="mb-1 block text-sm font-semibold">Receipt or customer</label>
                    <input id="receipt-search" type="search" name="search" value="{{ $search }}" maxlength="100"
                        class="glass-input w-full rounded-xl px-4 py-2.5 text-base" placeholder="Receipt number, tracking code, or name">
                </div>
                <button type="submit" class="btn-obsidian px-5 py-2.5 text-sm">Search</button>
                @if ($search !== '')
                    <a href="{{ route('deletions.index', ['tab' => 'direct']) }}" class="btn-glass px-4 py-2.5 text-sm">Clear</a>
                @endif
            </form>
            <p role="status" class="mt-4 text-sm text-[#52525B]">{{ $activeReceipts->total() }} active receipts{{ $search !== '' ? ' matching your search' : '' }}.</p>
            <ul class="mt-3 divide-y divide-[#1D1D1F]/10">
                @forelse ($activeReceipts as $receipt)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                        <div class="min-w-0 break-words">
                            <p class="font-mono text-sm font-bold">{{ $receipt->no_nota }}</p>
                            <p class="text-sm">{{ $receipt->nama_pelanggan }}</p>
                            <p class="font-mono text-sm text-[#52525B]">{{ $receipt->kode_lacak }}</p>
                        </div>
                        <button type="button" data-modal-open="direct-delete-modal-{{ $receipt->id_cucian }}"
                            class="btn-glass btn-danger-soft px-4 py-2.5 text-sm"
                            aria-label="Review deletion of {{ $receipt->no_nota }}">
                            Review &amp; Delete
                        </button>
                    </li>
                @empty
                    <li class="py-6 text-sm">No active receipts match. Try a different name or receipt number.</li>
                @endforelse
            </ul>
            <div class="mt-4">{{ $activeReceipts->links() }}</div>
        </section>
    @else
    <section class="liquid-card glass-surface animate-glass-in delay-2 rounded-[24px] p-5" aria-label="Deletion Verification List">
        @if ($rows->isEmpty())
            <div class="liquid-inset rounded-2xl px-6 py-10 text-center">
                <p class="text-sm font-semibold text-[#1D1D1F]">
                    {{ $tab === 'pending' ? 'No pending deletion requests.' : 'No verification history in this tab.' }}
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table role="table" class="responsive-table w-full text-left text-sm">
                    <thead class="border-b border-[#1D1D1F]/10 font-mono text-[10px] font-semibold tracking-wider text-[#52525B] uppercase">
                        <tr>
                            <th class="pb-3 pr-4">Receipt &amp; Customer</th>
                            <th class="pb-3 px-3">Requested By</th>
                            <th class="pb-3 px-3">Reason</th>
                            <th class="pb-3 px-3">Timestamp</th>
                            <th class="pb-3 pl-3 text-right">{{ $tab === 'pending' ? 'Actions' : 'Decision' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1D1D1F]/8">
                        @foreach ($rows as $item)
                            <tr
                                style="--stagger-index: {{ min($loop->index, 11) }};"
                                class="cascade-item transition hover:bg-white/40"
                            >
                                <td data-label="Receipt & Customer" class="py-3 pr-4">
                                    <p class="font-mono font-bold text-[#1D1D1F]">
                                        {{ $item->cucian?->no_nota ?? "Receipt #{$item->id_cucian}" }}
                                    </p>
                                    <p class="text-[11px] text-[#52525B]">
                                        {{ $item->cucian?->nama_pelanggan ?? '-' }}
                                        @if ($item->cucian?->kode_lacak)
                                            &middot; <span class="font-mono">{{ $item->cucian->kode_lacak }}</span>
                                        @endif
                                    </p>
                                </td>
                                <td data-label="Requested By" class="px-3 py-3 font-semibold text-[#1D1D1F]">
                                    {{ $item->pengaju?->name ?? 'Cashier' }}
                                </td>
                                <td data-label="Reason" class="px-3 py-3 max-w-xs text-[#52525B]">
                                    {{ $item->alasan_pengajuan }}
                                </td>
                                <td data-label="Timestamp" class="px-3 py-3 whitespace-nowrap font-mono text-sm text-[#52525B]">
                                    {{ ($tab === 'pending' ? $item->diajukan_pada : $item->diputuskan_pada)?->format('d M Y H:i') ?? '-' }}
                                </td>
                                <td data-label="{{ $tab === 'pending' ? 'Actions' : 'Decision' }}" class="py-3 pl-3 text-right">
                                    @if ($tab === 'pending')
                                        <div class="inline-flex items-center gap-2">
                                            <form action="{{ route('deletions.reject', $item) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn-glass liquid-pill cursor-pointer px-3 py-1.5 text-xs font-semibold">
                                                    Reject
                                                </button>
                                            </form>
                                            <button
                                                type="button"
                                                data-modal-open="approve-delete-modal-{{ $item->id_permintaan }}"
                                                class="btn-obsidian btn-danger-solid cursor-pointer px-3 py-1.5 text-xs font-semibold"
                                            >
                                                Approve &amp; Delete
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
            <div
                id="approve-delete-modal-{{ $item->id_permintaan }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="approve-title-{{ $item->id_permintaan }}"
                aria-hidden="true"
                class="t-modal-backdrop"
            >
                <div class="t-modal-panel liquid-card glass-surface rounded-[22px] p-6">
                    <div class="flex items-start gap-3">
                        <span class="liquid-pill flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-[#D70015]/30 font-mono text-sm font-bold text-[#D70015]" aria-hidden="true">
                            !
                        </span>
                        <div>
                            <h2 id="approve-title-{{ $item->id_permintaan }}" class="text-base font-bold text-[#1D1D1F]">
                                Delete receipt {{ $item->cucian?->no_nota ?? "#{$item->id_cucian}" }}?
                            </h2>
                            <p class="mt-0.5 text-[11px] font-medium text-[#52525B]">
                                This receipt will leave the active queue.
                            </p>
                        </div>
                    </div>

                    <div class="liquid-inset mt-4 rounded-2xl p-3.5 text-xs text-[#52525B]">
                        <p class="font-semibold text-[#1D1D1F]">Reason: {{ $item->alasan_pengajuan }}</p>
                        <p class="mt-1">Approving hides the receipt from customer tracking and releases its rack space. You cannot restore it from this screen.</p>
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
                        <form action="{{ route('deletions.approve', $item) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn-obsidian btn-danger-solid cursor-pointer px-4 py-2 text-xs font-semibold">
                                Approve &amp; Delete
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
                <h2 id="direct-delete-title-{{ $receipt->id_cucian }}" class="text-lg font-bold text-[#1D1D1F]">
                    Delete receipt {{ $receipt->no_nota }}?
                </h2>
                <p class="mt-3 break-words text-base font-semibold">{{ $receipt->nama_pelanggan }}</p>
                <p class="mt-1 break-words font-mono text-sm">{{ $receipt->kode_lacak }}</p>
                <p id="direct-delete-description-{{ $receipt->id_cucian }}" class="mt-4 text-sm text-[#52525B]">
                    This hides the receipt from the active queue and customer tracking and releases its rack space.
                    You cannot restore it from this screen.
                </p>
                <form action="{{ route('deletions.direct', $receipt) }}" method="POST" class="mt-6 flex flex-wrap justify-end gap-3">
                    @csrf
                    @method('DELETE')
                    <button type="button" data-modal-close data-modal-autofocus class="btn-glass px-4 py-2.5 text-sm">Cancel</button>
                    <button type="submit" class="btn-obsidian btn-danger-solid px-4 py-2.5 text-sm">Delete Receipt</button>
                </form>
            </div>
        </div>
        @endforeach
    @endif
@endpush
