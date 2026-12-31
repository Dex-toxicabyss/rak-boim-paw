@extends('layouts.app')

@section('title', 'Edit Receipt — Rak Boim')
@section('topbar_context', 'Laundry Receipts · Edit Receipt')

@section('content')
    <div class="mx-auto max-w-2xl space-y-4">
        <a href="{{ route('laundries.show', $cucian) }}" class="btn-glass liquid-pill px-4 py-2 text-xs font-semibold">
            &larr; Back to Receipt
        </a>

        <section class="liquid-card glass-surface animate-glass-in rounded-[28px] p-6 sm:p-7">
            <div class="mb-6">
                <span class="font-mono text-[11px] font-semibold tracking-wider text-muted uppercase">
                    Edit Customer Name · {{ $cucian->no_nota }}
                </span>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-ink">Edit Customer Name</h1>
                <p class="mt-1 text-xs text-muted">
                    Laundry status is controlled strictly by Warehouse rack placement.
                    @if (auth()->user()->hasRole('kasir'))
                        If services or quantities are wrong, <a href="{{ route('laundries.show', $cucian) }}#request-edit" class="underline underline-offset-4">request an edit appeal from the receipt</a>.
                    @else
                        To review cashier correction appeals or archive an erroneous receipt, visit <a href="{{ route('edit-approvals.index') }}" class="underline underline-offset-4">Edit Approvals</a>.
                    @endif
                </p>
            </div>

            <x-validation-summary />

            <form action="{{ route('laundries.update', $cucian) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="nama_pelanggan" class="mb-1.5 block text-xs font-semibold text-ink">
                        Customer Name
                    </label>
                    <input id="nama_pelanggan" name="nama_pelanggan" type="text" required maxlength="100"
                        value="{{ is_scalar(old('nama_pelanggan', $cucian->nama_pelanggan)) ? old('nama_pelanggan', $cucian->nama_pelanggan) : '' }}"
                        class="glass-input w-full rounded-2xl px-4 py-2.5 text-sm font-medium">
                </div>

                <div>
                    <span class="mb-1.5 block text-xs font-semibold text-ink">
                        Laundry Status (Read-only)
                    </span>
                    <div class="liquid-inset flex flex-wrap items-center justify-between gap-2 rounded-2xl px-4 py-2.5 text-xs">
                        <span class="inline-flex items-center gap-2 font-semibold text-ink">
                            <span class="status-dot {{ $cucian->status_cucian === 'diproses' ? 'dot-warning' : 'dot-success' }}"></span>
                            <span>{{ $daftarStatus[$cucian->status_cucian] ?? $cucian->status_cucian }}</span>
                        </span>
                        <span class="text-[11px] text-muted">Set to Ready for Pickup when Warehouse places it in a rack</span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-ink/10 pt-5">
                    <a href="{{ route('laundries.show', $cucian) }}"
                        class="btn-glass liquid-pill px-5 py-2.5 text-xs font-semibold">
                        Cancel
                    </a>
                    <button type="submit" class="btn-obsidian px-6 py-2.5 text-xs">Save Changes</button>
                </div>
            </form>
        </section>
    </div>
@endsection
