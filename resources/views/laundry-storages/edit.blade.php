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
                    Edit Receipt · {{ $cucian->no_nota }}
                </span>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-ink">Edit Laundry Receipt</h1>
                <p class="mt-1 text-xs text-muted">
                    Services cannot be changed after the receipt is created.
                    @if (auth()->user()->hasRole('kasir'))
                        If the services are wrong, <a href="{{ route('laundries.show', $cucian) }}#request-deletion" class="underline underline-offset-4">request deletion from the receipt</a>.
                    @else
                        If the services are wrong, <a href="{{ route('deletions.index', ['tab' => 'direct', 'search' => $cucian->no_nota]) }}" class="underline underline-offset-4">review this receipt in Deletions</a> before creating a replacement.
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
                    <label for="status_cucian" class="mb-1.5 block text-xs font-semibold text-ink">
                        Laundry Status
                    </label>
                    <select id="status_cucian" name="status_cucian"
                        class="glass-input w-full cursor-pointer rounded-2xl px-4 py-2.5 text-sm font-medium">
                        @foreach ($pilihanStatus as $nilai => $label)
                            <option value="{{ $nilai }}"
                                {{ old('status_cucian', $cucian->status_cucian) === $nilai ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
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
