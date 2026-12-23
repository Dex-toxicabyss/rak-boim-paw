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
                    Verify Cashier deletion requests before soft-deleting receipts and releasing active warehouse rack weights.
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
                        class="{{ $tab === $key ? 'btn-obsidian' : 'btn-glass liquid-pill' }} px-3.5 py-1.5 text-xs"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            @if ($activeReceipts->isNotEmpty())
                <button
                    type="button"
                    data-modal-open="direct-delete-modal"
                    class="btn-glass liquid-pill btn-danger-soft cursor-pointer px-3.5 py-1.5 text-xs font-semibold"
                >
                    Direct Soft-Delete
                </button>
            @endif
        </div>
    </section>

    {{-- Row 3: Queue / History Table --}}
    @php
        $rows = match ($tab) {
            'approved' => $approved,
            'rejected' => $rejected,
            default => $pending,
        };
    @endphp

    <section class="liquid-card glass-surface animate-glass-in delay-2 rounded-[24px] p-5" aria-label="Deletion Verification List">
        @if ($rows->isEmpty())
            <div class="liquid-inset rounded-2xl px-6 py-10 text-center">
                <p class="text-sm font-semibold text-[#1D1D1F]">
                    {{ $tab === 'pending' ? 'No pending deletion requests.' : 'No verification history in this tab.' }}
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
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
                                <td class="py-3 pr-4">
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
                                <td class="px-3 py-3 font-semibold text-[#1D1D1F]">
                                    {{ $item->pengaju?->name ?? 'Cashier' }}
                                </td>
                                <td class="px-3 py-3 max-w-xs text-[#52525B]">
                                    {{ $item->alasan_pengajuan }}
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap font-mono text-[11px] text-[#52525B]">
                                    {{ ($tab === 'pending' ? $item->diajukan_pada : $item->diputuskan_pada)?->format('d M Y H:i') ?? '-' }}
                                </td>
                                <td class="py-3 pl-3 text-right">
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
    </section>
@endsection

@push('modals')
    @if ($tab === 'pending')
        @foreach ($pending as $item)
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
                                Approve Soft-Delete for {{ $item->cucian?->no_nota ?? "#{$item->id_cucian}" }}?
                            </h2>
                            <p class="mt-0.5 text-[11px] font-medium text-[#52525B]">
                                Deletion Verification &middot; Irreversible in Active Queue
                            </p>
                        </div>
                    </div>

                    <div class="liquid-inset mt-4 rounded-2xl p-3.5 text-xs text-[#52525B]">
                        <p class="font-semibold text-[#1D1D1F]">Reason: {{ $item->alasan_pengajuan }}</p>
                        <p class="mt-1">Approving sets the soft-delete timestamp, hides it from customer tracking, and releases active rack load.</p>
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

    @if ($activeReceipts->isNotEmpty())
        <div
            id="direct-delete-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="direct-delete-title"
            aria-hidden="true"
            class="t-modal-backdrop"
        >
            <div class="t-modal-panel liquid-card glass-surface rounded-[22px] p-6">
                <h2 id="direct-delete-title" class="text-base font-bold text-[#1D1D1F]">
                    Direct Soft-Delete (Internal Error)
                </h2>
                <p class="mt-1 text-xs text-[#52525B]">
                    Select an active receipt to soft-delete immediately and release any active rack placement.
                    Each row needs two presses: <span class="font-semibold text-[#1D1D1F]">Soft-Delete</span>, then
                    <span class="font-semibold text-[#991B1B]">Confirm Delete</span>.
                </p>

                <div class="mt-4 max-h-60 space-y-2 overflow-y-auto pr-1">
                    @foreach ($activeReceipts as $receipt)
                        <form action="{{ route('deletions.direct', $receipt) }}" method="POST" class="liquid-inset flex items-center justify-between gap-3 rounded-xl px-3.5 py-2.5 text-xs">
                            @csrf
                            @method('DELETE')
                            <div class="min-w-0">
                                <p class="truncate font-mono font-bold text-[#1D1D1F]">{{ $receipt->no_nota }}</p>
                                <p class="truncate text-[11px] text-[#52525B]">{{ $receipt->nama_pelanggan }}</p>
                            </div>
                            <button
                                type="submit"
                                data-arm-submit
                                data-arm-idle-label="Soft-Delete"
                                data-arm-label="Confirm Delete"
                                class="btn-obsidian btn-danger-solid shrink-0 cursor-pointer px-3 py-1.5 text-[11px] font-semibold"
                            >
                                Soft-Delete
                            </button>
                        </form>
                    @endforeach
                </div>

                <div class="mt-5 flex justify-end">
                    <button
                        type="button"
                        data-modal-close
                        data-modal-autofocus
                        class="btn-glass liquid-pill cursor-pointer px-4 py-2 text-xs font-semibold"
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>
    @endif
@endpush
