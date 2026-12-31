@extends('layouts.app')

@section('title', 'Receipt '.$cucian->no_nota.' — Rak Boim')
@section('topbar_context', 'Laundry Receipts · Receipt Detail')

@section('content')
    @php
        $total = $cucian->totalTagihan();
        $lunas = $cucian->status_bayar === 'lunas';
        $previouslyPaid = round((float) ($cucian->jumlah_bayar ?? 0), 2);
        $amountDue = $cucian->amountDue();
        $refundDue = $cucian->refundDue();
        $hasPendingRefund = $cucian->hasPendingRefund();
        $readyForPickup = $cucian->status_cucian === 'siap_diambil';
        $pickedUp = $cucian->status_cucian === 'sudah_diambil';
        $bolehKelola = auth()->user()->hasRole('pemilik', 'kasir');
        $bolehGudang = auth()->user()->hasRole('pemilik', 'manajemen_gudang');
        $permintaanMenunggu = $cucian->permintaanHapus->firstWhere('status_verifikasi', 'menunggu');
        $hasPendingAppeal = $permintaanMenunggu !== null;
        $activePlacement = $cucian->penempatanAktif->first();
        $currentQtyMap = $cucian->details->mapWithKeys(fn ($d): array => [(int) $d->id_layanan => (float) $d->jumlah])->all();
        $oldAmount = old('uang_diterima');
        $initialPayEnabled = is_numeric($oldAmount) && (float) $oldAmount >= $amountDue;
        $canMoveRack = ($activeRacks ?? collect())->count() > 1;
        $canVerifyPickup = $readyForPickup && $lunas && ! $hasPendingRefund && ! $hasPendingAppeal;

        $paymentBadgeLabel = match (true) {
            $hasPendingRefund => 'Paid · Refund Due',
            $lunas => 'Paid',
            $previouslyPaid > 0 => 'Balance Due',
            default => 'Unpaid',
        };
        $paymentBadgeDot = match (true) {
            $hasPendingRefund => 'dot-danger',
            $lunas => 'dot-success',
            default => 'dot-warning',
        };
        $receiptStatusDot = match ($cucian->status_cucian) {
            'siap_diambil' => 'dot-warning',
            'sudah_diambil' => 'dot-success',
            default => 'dot-obsidian',
        };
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
                        <span class="status-dot {{ $receiptStatusDot }}" aria-hidden="true"></span>
                        <span>{{ $daftarStatus[$cucian->status_cucian] ?? $cucian->status_cucian }}</span>
                    </span>
                    <span class="status-pill liquid-pill">
                        <span class="status-dot {{ $paymentBadgeDot }}"></span>
                        <span>{{ $paymentBadgeLabel }}</span>
                    </span>
                    @if ($bolehKelola && ! $pickedUp)
                        <a href="{{ route('laundries.edit', $cucian) }}"
                            class="btn-glass liquid-pill px-3 py-1.5 text-xs font-semibold">
                            Edit Name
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

        {{-- 2. Warehouse Rack Location & Correlation --}}
        <section class="liquid-card glass-surface animate-glass-in delay-1 rounded-[24px] p-5" aria-label="Warehouse Rack Location">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-ink">Warehouse Rack</h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Warehouse placement transitions this receipt to Ready for Pickup.
                    </p>
                </div>
                @if ($bolehGudang)
                    <a href="{{ route('racks.index', $activePlacement?->rak ? ['q' => $activePlacement->rak->kode_rak] : []) }}"
                        class="btn-glass liquid-pill px-3 py-1.5 text-xs font-semibold">
                        Rack Inventory &rarr;
                    </a>
                @endif
            </div>

            @if ($activePlacement?->rak)
                <div class="liquid-inset mt-3 grid gap-3 rounded-2xl p-4 text-xs sm:grid-cols-3">
                    <div>
                        <span class="text-muted">Rack Slot:</span>
                        <span class="ml-1 font-mono font-bold text-ink">{{ $activePlacement->rak->kode_rak }} · {{ $activePlacement->rak->nama_rak }}</span>
                    </div>
                    <div>
                        <span class="text-muted">Verified Weight:</span>
                        <span class="ml-1 font-mono font-semibold text-ink">{{ number_format((float) $activePlacement->berat_kg, 2) }} kg</span>
                    </div>
                    <div>
                        <span class="text-muted">Placed At:</span>
                        <span class="ml-1 font-mono text-ink">{{ $activePlacement->masuk_rak_pada?->format('d M Y H:i') ?? '-' }}</span>
                    </div>
                </div>

                @if ($bolehGudang && ! $pickedUp && $canMoveRack)
                    <form action="{{ route('storages.move', $activePlacement) }}" method="POST" class="mt-3 flex flex-wrap items-end gap-2">
                        @csrf
                        <input type="hidden" name="redirect_to" value="receipt">
                        <div class="min-w-[200px] flex-1">
                            <label for="move_id_rak_tujuan" class="mb-1 block text-xs font-semibold text-ink">Move to Another Rack</label>
                            <select id="move_id_rak_tujuan" name="id_rak_tujuan" required class="glass-input w-full rounded-xl px-3 py-2 text-xs">
                                <option value="">Select destination rack...</option>
                                @foreach (($activeRacks ?? collect()) as $rack)
                                    @if ((int) $rack->id_rak !== (int) $activePlacement->id_rak)
                                        <option value="{{ $rack->id_rak }}">
                                            {{ $rack->kode_rak }} — {{ $rack->nama_rak }} (avail {{ number_format((float) $rack->getAttribute('sisa_kapasitas_kg'), 1) }} kg)
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn-glass liquid-pill px-4 py-2 text-xs font-semibold">
                            Move Rack
                        </button>
                    </form>
                @endif
            @elseif ($pickedUp)
                <p class="mt-3 text-xs text-muted">Released from warehouse rack upon customer pickup.</p>
            @else
                <div class="liquid-inset mt-3 rounded-2xl p-4 text-xs text-muted">
                    <p class="flex items-center gap-2 font-medium text-warning-ink">
                        <span class="status-dot dot-warning"></span>
                        <span>Not placed on a rack yet. Warehouse must assign a rack before Cashier can verify pickup.</span>
                    </p>

                    @if ($bolehGudang && ($activeRacks ?? collect())->isNotEmpty())
                        <form action="{{ route('storages.store') }}" method="POST" class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-3 sm:items-end">
                            @csrf
                            <input type="hidden" name="id_cucian" value="{{ $cucian->id_cucian }}">
                            <input type="hidden" name="redirect_to" value="receipt">
                            <div>
                                <label for="inline_id_rak" class="mb-1 block font-semibold text-ink">Select Rack</label>
                                <select id="inline_id_rak" name="id_rak" required class="glass-input w-full rounded-xl px-3 py-2 text-xs text-ink">
                                    <option value="">Choose rack...</option>
                                    @foreach ($activeRacks as $rack)
                                        <option value="{{ $rack->id_rak }}">
                                            {{ $rack->kode_rak }} — {{ $rack->nama_rak }} (avail {{ number_format((float) $rack->getAttribute('sisa_kapasitas_kg'), 1) }} kg)
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="inline_berat_kg" class="mb-1 block font-semibold text-ink">Weight (kg)</label>
                                <input id="inline_berat_kg" name="berat_kg" type="number" step="0.01" min="0.01" required placeholder="e.g., 4.50"
                                    class="glass-input w-full rounded-xl px-3 py-2 font-mono text-xs text-ink">
                            </div>
                            <button type="submit" class="btn-obsidian px-4 py-2 text-xs font-semibold">
                                Place &amp; Mark Ready
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </section>

        {{-- 3. Rincian layanan + Payment & Change Summary --}}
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
                    <tfoot class="border-t border-ink/10">
                        <tr>
                            <td colspan="3" class="px-2 pt-3 pb-1.5 text-right font-semibold text-ink">Total</td>
                            <td class="whitespace-nowrap px-2 pt-3 pb-1.5 text-right font-mono font-bold text-ink">
                                Rp {{ number_format($total, 2, ',', '.') }}
                            </td>
                        </tr>

                        @if ($cucian->uang_diterima !== null)
                            <tr>
                                <td colspan="3" class="px-2 py-1 text-right text-muted">Payment (Cash Received)</td>
                                <td class="whitespace-nowrap px-2 py-1 text-right font-mono font-semibold text-ink">
                                    Rp {{ number_format((float) $cucian->uang_diterima, 2, ',', '.') }}
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3" class="px-2 py-1 text-right text-muted">Change</td>
                                <td class="whitespace-nowrap px-2 py-1 text-right font-mono font-semibold text-ink">
                                    Rp {{ number_format((float) ($cucian->kembalian ?? 0), 2, ',', '.') }}
                                </td>
                            </tr>
                        @elseif ($lunas || $previouslyPaid > 0)
                            <tr>
                                <td colspan="3" class="px-2 py-1 text-right text-muted">Payment</td>
                                <td class="whitespace-nowrap px-2 py-1 text-right font-mono font-semibold text-ink">
                                    Rp {{ number_format($previouslyPaid, 2, ',', '.') }}
                                </td>
                            </tr>
                        @endif

                        @if ($hasPendingRefund)
                            <tr class="border-t border-warning/25 bg-amber-50/60">
                                <td colspan="3" class="px-2 py-1.5 text-right font-medium text-warning-ink">Previously Paid (Net)</td>
                                <td class="whitespace-nowrap px-2 py-1.5 text-right font-mono font-semibold text-warning-ink">
                                    Rp {{ number_format($previouslyPaid, 2, ',', '.') }}
                                </td>
                            </tr>
                            <tr class="bg-amber-50/60">
                                <td colspan="3" class="px-2 py-1.5 text-right font-bold text-warning-ink">Refund Due (Overpaid)</td>
                                <td class="whitespace-nowrap px-2 py-1.5 text-right font-mono font-bold text-warning-ink">
                                    Rp {{ number_format($refundDue, 2, ',', '.') }}
                                </td>
                            </tr>
                        @elseif (! $lunas && $previouslyPaid > 0)
                            <tr class="border-t border-warning/25 bg-amber-50/60">
                                <td colspan="3" class="px-2 py-1.5 text-right font-medium text-warning-ink">Previously Paid (Credit)</td>
                                <td class="whitespace-nowrap px-2 py-1.5 text-right font-mono font-semibold text-warning-ink">
                                    Rp {{ number_format($previouslyPaid, 2, ',', '.') }}
                                </td>
                            </tr>
                            <tr class="bg-amber-50/60">
                                <td colspan="3" class="px-2 py-1.5 text-right font-bold text-warning-ink">Balance Due</td>
                                <td class="whitespace-nowrap px-2 py-1.5 text-right font-mono font-bold text-warning-ink">
                                    Rp {{ number_format($amountDue, 2, ',', '.') }}
                                </td>
                            </tr>
                        @endif

                        @if ($cucian->refund_diselesaikan_pada !== null)
                            <tr>
                                <td colspan="3" class="px-2 pt-1 pb-2 text-right text-[11px] text-muted">Refund Settled</td>
                                <td class="whitespace-nowrap px-2 pt-1 pb-2 text-right font-mono text-[11px] text-ink">
                                    {{ $cucian->refund_diselesaikan_pada->format('d M Y H:i') }}
                                </td>
                            </tr>
                        @endif
                    </tfoot>
                </table>
            </div>
        </section>

        {{-- 4. Record Payment / Refund & Verify Pickup (Pemilik, Kasir) --}}
        @if ($bolehKelola)
            <section class="liquid-card glass-surface animate-glass-in delay-2 grid gap-4 rounded-[24px] p-5 sm:grid-cols-2">
                <div class="liquid-inset rounded-2xl p-4">
                    <h2 class="text-sm font-bold text-ink">Record Payment</h2>
                    @if ($hasPendingRefund)
                        <div class="mt-2 space-y-3">
                            <p class="flex items-start gap-2 text-xs font-medium text-warning-ink">
                                <span class="status-dot dot-warning mt-1.5 shrink-0"></span>
                                <span>
                                    Receipt total dropped after edit approval. Customer previously paid
                                    <strong class="font-mono">Rp {{ number_format($previouslyPaid, 2, ',', '.') }}</strong>
                                    (new total <strong class="font-mono">Rp {{ number_format($total, 2, ',', '.') }}</strong>).
                                    Refund <strong class="font-mono">Rp {{ number_format($refundDue, 2, ',', '.') }}</strong> before pickup.
                                </span>
                            </p>
                            <button
                                type="button"
                                data-modal-open="confirm-refund-modal"
                                class="btn-obsidian cursor-pointer px-4 py-2 text-xs"
                            >
                                Confirm Refund (Rp {{ number_format($refundDue, 0, ',', '.') }})
                            </button>
                        </div>
                    @elseif ($lunas)
                        <div class="mt-2 space-y-1 text-xs text-ink">
                            <p class="flex items-center gap-2">
                                <span class="status-dot dot-success"></span>
                                <span>
                                    Settled Rp {{ number_format($previouslyPaid, 2, ',', '.') }}
                                    @if ($cucian->dibayar_pada)
                                        on {{ $cucian->dibayar_pada->format('d M Y H:i') }}.
                                    @endif
                                </span>
                            </p>
                            @if ($cucian->uang_diterima !== null)
                                <p class="pl-4 font-mono text-[11px] text-muted">
                                    Cash received: Rp {{ number_format((float) $cucian->uang_diterima, 2, ',', '.') }}
                                    &middot; Change: Rp {{ number_format((float) ($cucian->kembalian ?? 0), 2, ',', '.') }}
                                </p>
                            @endif
                            @if ($cucian->refund_diselesaikan_pada !== null)
                                <p class="pl-4 font-mono text-[11px] text-muted">
                                    Overpayment refund confirmed on {{ $cucian->refund_diselesaikan_pada->format('d M Y H:i') }}.
                                </p>
                            @endif
                        </div>
                    @else
                        @if ($previouslyPaid > 0)
                            <p class="mt-2 flex items-start gap-2 text-xs font-medium text-warning-ink">
                                <span class="status-dot dot-warning mt-1.5 shrink-0"></span>
                                <span>
                                    Previously paid <strong class="font-mono">Rp {{ number_format($previouslyPaid, 2, ',', '.') }}</strong> is kept as credit.
                                    Collect remaining balance <strong class="font-mono">Rp {{ number_format($amountDue, 2, ',', '.') }}</strong>.
                                </span>
                            </p>
                        @endif
                        <form
                            action="{{ route('laundries.pay', $cucian) }}"
                            method="POST"
                            data-payment-form
                            data-payment-required="{{ number_format($amountDue, 2, '.', '') }}"
                            data-prevent-repeat
                            class="mt-3 space-y-2.5"
                        >
                            @csrf
                            @method('PATCH')
                            <label for="uang_diterima" class="block text-xs font-semibold text-ink">
                                {{ $previouslyPaid > 0 ? 'Additional cash received' : 'Amount received' }} (min. Rp {{ number_format($amountDue, 2, ',', '.') }})
                            </label>
                            <div class="flex flex-wrap items-center gap-2">
                                <input
                                    id="uang_diterima"
                                    type="number"
                                    name="uang_diterima"
                                    min="0"
                                    step="0.01"
                                    required
                                    data-payment-input
                                    aria-label="Amount received in Rupiah"
                                    placeholder="{{ number_format($amountDue, 2, '.', '') }}"
                                    value="{{ is_scalar($oldAmount) ? $oldAmount : '' }}"
                                    class="glass-input min-w-[140px] flex-1 rounded-xl px-3 py-1.5 font-mono text-xs"
                                >
                                <button
                                    type="submit"
                                    data-payment-submit
                                    @disabled(! $initialPayEnabled)
                                    aria-disabled="{{ $initialPayEnabled ? 'false' : 'true' }}"
                                    class="btn-obsidian shrink-0 px-4 py-2 text-xs"
                                >
                                    Record Payment
                                </button>
                            </div>
                            <p data-payment-hint class="text-[11px] text-muted">
                                Enter an amount equal to or greater than Rp {{ number_format($amountDue, 2, ',', '.') }} to enable Record Payment.
                            </p>
                            @php
                                $exactAmt = number_format($amountDue, 2, '.', '');
                                $next50k = (int) (ceil($amountDue / 50000) * 50000);
                                $next100k = (int) (ceil($amountDue / 100000) * 100000);
                                $quickChips = array_unique(array_filter([
                                    $next50k > $amountDue ? $next50k : null,
                                    $next100k > $amountDue ? $next100k : null,
                                ]));
                            @endphp
                            <div class="flex flex-wrap items-center gap-1.5 pt-1" role="group" aria-label="Quick tender amounts">
                                <button type="button" data-payment-fill="{{ $exactAmt }}" class="btn-glass liquid-pill cursor-pointer px-2.5 py-1 font-mono text-[11px] font-semibold">
                                    Exact
                                </button>
                                @foreach ($quickChips as $chipAmt)
                                    <button type="button" data-payment-fill="{{ $chipAmt }}" class="btn-glass liquid-pill cursor-pointer px-2.5 py-1 font-mono text-[11px] font-semibold">
                                        Rp {{ number_format($chipAmt, 0, ',', '.') }}
                                    </button>
                                @endforeach
                            </div>
                        </form>
                    @endif
                </div>

                <div class="liquid-inset rounded-2xl p-4">
                    <h2 class="text-sm font-bold text-ink">Verify Pickup</h2>

                    @if ($pickedUp)
                        <p class="mt-2 flex items-center gap-2 text-xs text-muted">
                            <span class="status-dot dot-success"></span>
                            <span>Already picked up by the customer.</span>
                        </p>
                    @else
                        <ul class="mt-2 space-y-1 text-[11px] text-muted">
                            <li class="flex items-center gap-2">
                                <span class="status-dot {{ $readyForPickup ? 'dot-success' : 'dot-warning' }}"></span>
                                <span>Warehouse Ready for Pickup (placed on rack): <strong class="text-ink">{{ $readyForPickup ? 'Yes' : 'Pending' }}</strong></span>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="status-dot {{ $lunas ? 'dot-success' : 'dot-warning' }}"></span>
                                <span>Payment Settled (Paid): <strong class="text-ink">{{ $lunas ? 'Yes' : ($previouslyPaid > 0 ? 'Balance Due' : 'Unpaid') }}</strong></span>
                            </li>
                            @if ($hasPendingRefund)
                                <li class="flex items-center gap-2">
                                    <span class="status-dot dot-warning"></span>
                                    <span>Overpayment Refund Confirmed: <strong class="text-warning-ink">Pending (Rp {{ number_format($refundDue, 0, ',', '.') }})</strong></span>
                                </li>
                            @endif
                            @if ($hasPendingAppeal)
                                <li class="flex items-center gap-2">
                                    <span class="status-dot dot-warning"></span>
                                    <span>Edit Appeal Resolved: <strong class="text-warning-ink">Pending Approval</strong></span>
                                </li>
                            @endif
                        </ul>

                        @if ($canVerifyPickup)
                            <form id="pickup-form" action="{{ route('laundries.pickup', $cucian) }}" method="POST" data-confirm-pickup data-prevent-repeat class="mt-3">
                                @csrf
                                @method('PATCH')
                                <noscript>
                                    <label class="mb-3 flex items-start gap-2 text-sm">
                                        <input type="checkbox" required class="t-checkbox">
                                        I confirm {{ $cucian->no_nota }} for {{ $cucian->nama_pelanggan }} has been collected from {{ $activePlacement?->rak ? $activePlacement->rak->kode_rak.' ('.$activePlacement->rak->nama_rak.')' : 'rack (not assigned)' }}. This closes the receipt and releases its rack.
                                    </label>
                                </noscript>
                                <button type="submit" class="btn-obsidian px-4 py-2 text-xs">Verify Pickup</button>
                            </form>
                        @else
                            <div class="mt-3 space-y-2">
                                <button type="button" disabled aria-disabled="true" class="btn-obsidian px-4 py-2 text-xs">
                                    Verify Pickup
                                </button>
                                <p class="text-[11px] font-medium text-warning-ink">
                                    @if ($hasPendingAppeal)
                                        Wait for the pending edit appeal to be approved or rejected before verifying pickup.
                                    @elseif ($hasPendingRefund)
                                        Confirm the overpayment refund before verifying pickup.
                                    @elseif (! $readyForPickup && ! $lunas)
                                        Complete payment and wait for Warehouse to mark Ready for Pickup.
                                    @elseif (! $lunas)
                                        {{ $previouslyPaid > 0 ? 'Settle the remaining balance first before verifying pickup.' : 'Settle payment first before verifying pickup.' }}
                                    @else
                                        Waiting for Warehouse to place laundry on a rack (Ready for Pickup).
                                    @endif
                                </p>
                            </div>
                        @endif
                    @endif
                </div>
            </section>
        @endif

        {{-- 5. Request Receipt Edit / Aju Banding (hanya Kasir & belum diambil) --}}
        @if (auth()->user()->hasRole('kasir') && ! $pickedUp)
            <section id="request-edit" class="liquid-card glass-surface animate-glass-in delay-3 rounded-[24px] p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-ink">Request Receipt Edit (Appeal)</h2>
                        <p class="mt-0.5 text-xs text-muted">
                            Spotted a mistake on this receipt? Propose corrections below for Owner or Warehouse Manager approval.
                        </p>
                    </div>
                </div>

                @if ($permintaanMenunggu)
                    <div class="liquid-inset mt-3 space-y-2 rounded-2xl p-4 text-xs text-muted">
                        <div class="flex items-center gap-2">
                            <span class="status-pill liquid-pill">
                                <span class="status-dot dot-warning"></span>
                                <span>Pending Approval</span>
                            </span>
                            <span class="text-ink">Submitted {{ $permintaanMenunggu->diajukan_pada?->format('d M Y H:i') }}</span>
                        </div>
                        <p><strong class="text-ink">Reason:</strong> {{ $permintaanMenunggu->alasan_pengajuan }}</p>
                        @if ($permintaanMenunggu->nama_pelanggan_baru)
                            <p><strong class="text-ink">Proposed Customer Name:</strong> {{ $cucian->nama_pelanggan }} &rarr; <span class="font-semibold text-ink">{{ $permintaanMenunggu->nama_pelanggan_baru }}</span></p>
                        @endif
                        @if (is_array($permintaanMenunggu->perubahan_layanan) && $permintaanMenunggu->perubahan_layanan !== [])
                            <p>
                                <strong class="text-ink">Proposed Total:</strong>
                                Rp {{ number_format($total, 2, ',', '.') }} &rarr;
                                <span class="font-mono font-bold text-ink">Rp {{ number_format((float) $permintaanMenunggu->proposedTotal(), 2, ',', '.') }}</span>
                            </p>
                        @endif
                    </div>
                @else
                    <form action="{{ route('laundries.request-edit', $cucian) }}" method="POST" class="mt-4 space-y-4">
                        @csrf

                        <div>
                            <label for="nama_pelanggan_baru" class="mb-1 block text-xs font-semibold text-ink">
                                Corrected Customer Name
                            </label>
                            <input
                                id="nama_pelanggan_baru"
                                name="nama_pelanggan_baru"
                                type="text"
                                maxlength="100"
                                value="{{ is_scalar(old('nama_pelanggan_baru', $cucian->nama_pelanggan)) ? old('nama_pelanggan_baru', $cucian->nama_pelanggan) : $cucian->nama_pelanggan }}"
                                class="glass-input w-full rounded-xl px-3.5 py-2 text-xs font-medium"
                            >
                        </div>

                        <div>
                            <p class="mb-1.5 text-xs font-semibold text-ink">Corrected Service Quantities</p>
                            <div class="liquid-inset overflow-hidden rounded-2xl p-2">
                                <div class="max-h-[280px] overflow-x-auto overflow-y-auto px-1">
                                    <table class="w-full min-w-[460px] text-left text-xs">
                                        <thead class="sticky top-0 bg-white/90 backdrop-blur-md">
                                            <tr class="text-[10px] font-semibold text-muted uppercase">
                                                <th class="px-2 py-2">Service</th>
                                                <th class="px-2 py-2 text-right">Rate</th>
                                                <th class="px-2 py-2 text-right">Min</th>
                                                <th class="px-2 py-2 text-right">Qty</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-ink/8">
                                            @foreach (($daftarLayananEdit ?? collect()) as $layanan)
                                                @php
                                                    $defaultQty = $currentQtyMap[(int) $layanan->id_layanan] ?? '';
                                                    $oldQty = old('jumlah.'.$layanan->id_layanan, $defaultQty);
                                                    $existingRate = $cucian->details->firstWhere('id_layanan', $layanan->id_layanan)?->tarif_saat_transaksi;
                                                    $displayRate = $existingRate ?? $layanan->tarif_aktif;
                                                @endphp
                                                <tr>
                                                    <td class="px-2 py-2 font-medium text-ink">
                                                        {{ $layanan->nama_layanan }}
                                                        @if (! $layanan->aktif)
                                                            <span class="ml-1 text-[10px] text-muted">(Archived)</span>
                                                        @endif
                                                    </td>
                                                    <td class="whitespace-nowrap px-2 py-2 text-right font-mono text-muted">
                                                        Rp {{ number_format((float) $displayRate, 2, ',', '.') }}/{{ $layanan->satuan }}
                                                    </td>
                                                    <td class="whitespace-nowrap px-2 py-2 text-right font-mono text-muted">
                                                        {{ (float) $layanan->minimal_jumlah }}
                                                    </td>
                                                    <td class="px-2 py-2 text-right">
                                                        <input
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            max="9999"
                                                            name="jumlah[{{ $layanan->id_layanan }}]"
                                                            aria-label="Proposed quantity for {{ $layanan->nama_layanan }}"
                                                            value="{{ is_scalar($oldQty) ? $oldQty : '' }}"
                                                            placeholder="0"
                                                            class="glass-input w-20 rounded-lg px-2 py-1 text-right font-mono text-xs"
                                                        >
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="alasan_pengajuan" class="mb-1 block text-xs font-semibold text-ink">
                                Reason for Edit Appeal (10–500 characters)
                            </label>
                            <textarea id="alasan_pengajuan" name="alasan_pengajuan" rows="3" required minlength="10" maxlength="500"
                                placeholder="Explain what was entered incorrectly and why this receipt should be revised (min. 10 characters)"
                                class="glass-input w-full rounded-2xl px-4 py-2.5 text-sm"
                            >{{ is_scalar(old('alasan_pengajuan')) ? old('alasan_pengajuan') : '' }}</textarea>
                        </div>

                        <button type="submit" class="btn-obsidian px-4 py-2 text-xs font-semibold">
                            Submit Edit Appeal
                        </button>
                    </form>
                @endif
            </section>
        @endif
    </div>
@endsection

@push('modals')
    @if ($bolehKelola && $hasPendingRefund)
        <div id="confirm-refund-modal" role="dialog" aria-modal="true" aria-labelledby="refund-title"
            aria-describedby="refund-description" aria-hidden="true" class="t-modal-backdrop">
            <div class="t-modal-panel liquid-card glass-surface rounded-[22px] p-6">
                <h2 id="refund-title" class="text-lg font-bold text-ink">Confirm overpayment refund?</h2>
                <p class="mt-3 break-words font-mono text-sm font-semibold text-ink">{{ $cucian->no_nota }} &middot; {{ $cucian->nama_pelanggan }}</p>
                <div class="liquid-inset mt-3 space-y-1.5 rounded-2xl p-3.5 text-xs">
                    <div class="flex justify-between gap-2"><span class="text-muted">Previously Paid</span><span class="font-mono font-semibold text-ink">Rp {{ number_format($previouslyPaid, 2, ',', '.') }}</span></div>
                    <div class="flex justify-between gap-2"><span class="text-muted">Revised Total</span><span class="font-mono font-semibold text-ink">Rp {{ number_format($total, 2, ',', '.') }}</span></div>
                    <div class="flex justify-between gap-2 border-t border-ink/10 pt-1.5"><span class="font-bold text-warning-ink">Refund to Customer</span><span class="font-mono font-bold text-warning-ink">Rp {{ number_format($refundDue, 2, ',', '.') }}</span></div>
                </div>
                <p id="refund-description" class="mt-4 text-xs leading-relaxed text-muted">
                    Confirm only after returning the overpayment cash to the customer. This updates net settled revenue and unlocks pickup verification.
                </p>
                <form action="{{ route('laundries.refund', $cucian) }}" method="POST" data-prevent-repeat class="mt-5 flex flex-wrap justify-end gap-2.5">
                    @csrf
                    @method('PATCH')
                    <button type="button" data-modal-close data-modal-autofocus class="btn-glass liquid-pill px-4 py-2 text-xs font-semibold">Cancel</button>
                    <button type="submit" class="btn-obsidian px-4 py-2 text-xs font-semibold">Confirm Refund</button>
                </form>
            </div>
        </div>
    @endif

    @if ($bolehKelola && $canVerifyPickup)
        <div id="confirm-pickup-modal" role="dialog" aria-modal="true" aria-labelledby="pickup-title"
            aria-describedby="pickup-description" aria-hidden="true" class="t-modal-backdrop">
            <div class="t-modal-panel liquid-card glass-surface rounded-[22px] p-6">
                <h2 id="pickup-title" class="text-lg font-bold">Confirm pickup?</h2>
                <p class="mt-3 break-words font-mono font-semibold">{{ $cucian->no_nota }}</p>
                <p class="mt-1 break-words text-base font-semibold">{{ $cucian->nama_pelanggan }}</p>
                <p class="mt-2 text-sm">
                    Rack:
                    @if ($activePlacement?->rak)
                        <strong class="font-mono">{{ $activePlacement->rak->kode_rak }} &middot; {{ $activePlacement->rak->nama_rak }} ({{ number_format((float) $activePlacement->berat_kg, 2) }} kg)</strong>
                    @else
                        <strong>Not assigned</strong>
                    @endif
                </p>
                <p class="mt-1 text-sm">Payment: <strong>Paid</strong></p>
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
