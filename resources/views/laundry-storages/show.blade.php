@extends('layouts.app')

@section('title', 'Receipt '.$cucian->no_nota.' — Rak Boim')
@section('topbar_context', 'Laundry Receipts · Receipt Detail')

@section('content')
    @php
        $total = $cucian->totalTagihan();
        $lunas = $cucian->status_bayar === 'lunas';
        $bolehKelola = auth()->user()->hasRole('pemilik', 'kasir');
        $permintaanMenunggu = $cucian->permintaanHapus->firstWhere('status_verifikasi', 'menunggu');
    @endphp

    <div class="mx-auto max-w-4xl space-y-4">
        <a href="{{ route('laundries.index') }}" class="btn-glass liquid-pill px-4 py-2 text-xs font-semibold">
            &larr; Back to Receipts
        </a>

        <x-validation-summary />

        {{-- 1. Ringkasan nota --}}
        <section class="liquid-card glass-surface animate-glass-in rounded-[24px] p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <span class="text-[11px] font-semibold tracking-wide text-muted">Laundry Receipt</span>
                    <h1 class="mt-0.5 font-mono text-xl font-bold text-ink">{{ $cucian->no_nota }}</h1>
                    <p class="mt-1 text-xs text-muted">
                        Tracking code:
                        <span class="font-mono font-semibold text-ink">{{ $cucian->kode_lacak }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="status-pill liquid-pill">
                        <span class="status-dot {{ $cucian->status_cucian === 'diproses' ? 'dot-warning' : 'dot-success' }}">
                        </span>
                        <span>{{ $daftarStatus[$cucian->status_cucian] ?? $cucian->status_cucian }}</span>
                    </span>
                    <span class="status-pill liquid-pill">
                        <span class="status-dot {{ $lunas ? 'dot-success' : 'dot-warning' }}"></span>
                        <span>{{ $lunas ? 'Paid' : 'Unpaid' }}</span>
                    </span>
                    @if ($bolehKelola && $cucian->status_cucian !== 'sudah_diambil')
                        <a href="{{ route('laundries.edit', $cucian) }}"
                            class="btn-glass liquid-pill px-3 py-1.5 text-xs font-semibold">
                            Edit
                        </a>
                    @endif
                </div>
            </div>

            <div class="liquid-inset mt-4 grid gap-3 rounded-2xl p-4 text-xs sm:grid-cols-2">
                <div>
                    <span class="text-muted">Customer:</span>
                    <span class="font-semibold text-ink">{{ $cucian->nama_pelanggan }}</span>
                </div>
                <div>
                    <span class="text-muted">Received by:</span>
                    <span class="font-semibold text-ink">{{ $cucian->diterimaOleh?->name }}</span>
                </div>
                <div>
                    <span class="text-muted">Received at:</span>
                    <span class="font-mono">{{ $cucian->tanggal_masuk?->format('d M Y H:i') }}</span>
                </div>
                <div>
                    <span class="text-muted">Picked up at:</span>
                    <span class="font-mono">{{ $cucian->waktu_diambil?->format('d M Y H:i') ?? '-' }}</span>
                </div>
            </div>
        </section>

        {{-- 2. Rincian layanan --}}
        <section class="liquid-card glass-surface animate-glass-in delay-1 rounded-[24px] p-5">
            <h2 class="mb-3 text-sm font-bold text-ink">Services</h2>
            <div class="overflow-x-auto">
                <table role="table" class="responsive-table w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-ink/10 text-[11px] font-semibold text-muted uppercase">
                            <th class="px-2 py-2">Service</th>
                            <th class="px-2 py-2 text-right">Quantity</th>
                            <th class="px-2 py-2 text-right">Tariff</th>
                            <th class="px-2 py-2 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cucian->details as $detail)
                            @php $layanan = $detail->layanan; @endphp
                            <tr class="border-b border-ink/8">
                                <td data-label="Service" class="px-2 py-2 font-semibold text-ink">
                                    {{ $layanan->nama_layanan ?? 'Service #'.$detail->id_layanan }}
                                </td>
                                <td data-label="Quantity" class="whitespace-nowrap px-2 py-2 text-right font-mono">
                                    {{ (float) $detail->jumlah }} {{ $layanan->satuan ?? '' }}
                                </td>
                                <td data-label="Tariff" class="whitespace-nowrap px-2 py-2 text-right font-mono">
                                    Rp {{ number_format($detail->tarif_saat_transaksi, 2, ',', '.') }}
                                </td>
                                <td data-label="Subtotal" class="whitespace-nowrap px-2 py-2 text-right font-mono">
                                    Rp {{ number_format($detail->subtotal(), $detail->subtotal() == round($detail->subtotal(), 2) ? 2 : 4, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="px-2 py-3 text-right font-semibold text-ink">Total</td>
                            <td class="whitespace-nowrap px-2 py-3 text-right font-mono font-bold text-ink">
                                Rp {{ number_format($total, 2, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        {{-- 3. Record Payment & Verify Pickup (Pemilik, Kasir) --}}
        @if ($bolehKelola)
            <section class="liquid-card glass-surface animate-glass-in delay-2 grid gap-4 rounded-[24px] p-5
                sm:grid-cols-2">
                <div class="liquid-inset rounded-2xl p-4">
                    <h2 class="text-sm font-bold text-ink">Record Payment</h2>
                    @if ($lunas)
                        <p class="mt-2 text-xs text-muted">
                            Paid Rp {{ number_format($cucian->jumlah_bayar, 2, ',', '.') }}
                            on {{ $cucian->dibayar_pada?->format('d M Y H:i') }}.
                        </p>
                    @else
                        <form action="{{ route('laundries.pay', $cucian) }}" method="POST" data-prevent-repeat
                            class="mt-3 flex flex-wrap items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <label for="uang_diterima" class="w-full text-sm font-semibold">Amount received (Rp)</label>
                            <input id="uang_diterima" type="number" name="uang_diterima" min="0" step="0.01" required
                                aria-label="Amount received in Rupiah"
                                value="{{ is_scalar(old('uang_diterima', $total)) ? old('uang_diterima', $total) : '' }}"
                                class="glass-input min-w-[140px] flex-1 rounded-xl px-3 py-1.5 font-mono text-xs">
                            <button type="submit" class="btn-obsidian shrink-0 px-4 py-2 text-xs">Record Payment</button>
                        </form>
                    @endif
                </div>

                <div class="liquid-inset rounded-2xl p-4">
                    <h2 class="text-sm font-bold text-ink">Verify Pickup</h2>
                    @if ($cucian->status_cucian === 'siap_diambil')
                        @if (! $lunas)
                            <p class="mt-2 flex items-start gap-2 text-xs font-medium text-warning-ink">
                                <span class="status-dot dot-warning mt-1.5 shrink-0"></span>
                                <span>Unpaid receipt — pay now or settle after handover.</span>
                            </p>
                        @endif
                        <form id="pickup-form" action="{{ route('laundries.pickup', $cucian) }}" method="POST" data-confirm-pickup data-prevent-repeat class="mt-3">
                            @csrf
                            @method('PATCH')
                            <noscript>
                                <label class="mb-3 flex items-start gap-2 text-sm">
                                    <input type="checkbox" required class="t-checkbox">
                                    I confirm {{ $cucian->no_nota }} for {{ $cucian->nama_pelanggan }} has been collected. This closes the receipt and releases its rack. Payment: {{ $lunas ? 'Paid' : 'Unpaid' }}.
                                </label>
                            </noscript>
                            <button type="submit" class="btn-obsidian px-4 py-2 text-xs">Verify Pickup</button>
                        </form>
                    @elseif ($cucian->status_cucian === 'sudah_diambil')
                        <p class="mt-2 text-xs text-muted">Already picked up by the customer.</p>
                    @else
                        <p class="mt-2 text-xs text-muted">Change the status to Ready for Pickup first.</p>
                    @endif
                </div>
            </section>
        @endif

        {{-- 4. Request Deletion (hanya Kasir & belum diambil) --}}
        @if (auth()->user()->hasRole('kasir') && $cucian->status_cucian !== 'sudah_diambil')
            <section id="request-deletion" class="liquid-card glass-surface animate-glass-in delay-3 rounded-[24px] p-5">
                <h2 class="text-sm font-bold text-ink">Request Deletion</h2>
                @if ($permintaanMenunggu)
                    <p class="mt-2 text-xs text-muted">
                        <span class="status-pill liquid-pill">
                            <span class="status-dot dot-warning"></span>
                            <span>Pending Verification</span>
                        </span>
                        Reason: {{ $permintaanMenunggu->alasan_pengajuan }}
                    </p>
                @else
                    <form action="{{ route('laundries.request-delete', $cucian) }}" method="POST"
                        class="mt-3 space-y-3">
                        @csrf
                        <label for="alasan_pengajuan" class="block text-sm font-semibold">Reason for deletion (10–500 characters)</label>
                        <textarea id="alasan_pengajuan" name="alasan_pengajuan" rows="3" required minlength="10" maxlength="500"
                            placeholder="Explain why this receipt should be deleted (min. 10 characters)"
                            class="glass-input w-full rounded-2xl px-4 py-2.5 text-sm"
                        >{{ is_scalar(old('alasan_pengajuan')) ? old('alasan_pengajuan') : '' }}</textarea>
                        <button type="submit" class="btn-glass liquid-pill btn-danger-soft px-4 py-2 text-xs font-semibold">
                            Request Deletion
                        </button>
                    </form>
                @endif
            </section>
        @endif
    </div>
@endsection

@push('modals')
    @if ($bolehKelola && $cucian->status_cucian === 'siap_diambil')
        <div id="confirm-pickup-modal" role="dialog" aria-modal="true" aria-labelledby="pickup-title"
            aria-describedby="pickup-description" aria-hidden="true" class="t-modal-backdrop">
            <div class="t-modal-panel liquid-card glass-surface rounded-[22px] p-6">
                <h2 id="pickup-title" class="text-lg font-bold">Confirm pickup?</h2>
                <p class="mt-3 break-words font-mono font-semibold">{{ $cucian->no_nota }}</p>
                <p class="mt-1 break-words text-base font-semibold">{{ $cucian->nama_pelanggan }}</p>
                <p class="mt-2 text-sm">Payment: <strong>{{ $lunas ? 'Paid' : 'Unpaid — payment is still due' }}</strong></p>
                <p id="pickup-description" class="mt-4 text-sm text-muted">
                    Confirm only after handing the laundry to this customer. This closes the receipt and releases its rack space.
                    You cannot undo pickup from this screen.
                </p>
                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <button type="button" data-modal-close data-modal-autofocus class="btn-glass liquid-pill px-4 py-2.5 text-sm font-semibold">Cancel</button>
                    <button type="button" data-confirm-pickup-submit class="btn-obsidian px-4 py-2.5 text-sm">Confirm Pickup</button>
                </div>
            </div>
        </div>
    @endif
@endpush
