@extends('layouts.app')

@section('title', 'New Receipt — Rak Boim')
@section('topbar_context', 'Laundry Receipts · New Receipt')

@section('content')
    <div class="mx-auto max-w-3xl space-y-4">
        <a href="{{ route('laundries.index') }}" class="btn-glass liquid-pill px-4 py-2 text-xs font-semibold">
            &larr; Back to Receipts
        </a>

        <section class="liquid-card glass-surface animate-glass-in rounded-[28px] p-6 sm:p-7">
            <div class="mb-6">
                <span class="font-mono text-[11px] font-semibold tracking-wider text-muted uppercase">
                    New Receipt · Front Desk
                </span>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-ink">Create Laundry Receipt</h1>
                <p class="mt-1 text-xs text-muted">
                    Fill in the quantity only for the services the customer uses. Leave the others empty.
                </p>
            </div>

            {{-- Pesan error validasi --}}
            <x-validation-summary />

            <form action="{{ route('laundries.store') }}" method="POST" data-receipt-form data-prevent-repeat class="space-y-5">
                @csrf

                <div>
                    <label for="nama_pelanggan" class="mb-1.5 block text-xs font-semibold text-ink">
                        Customer Name
                    </label>
                    <input id="nama_pelanggan" name="nama_pelanggan" type="text" required maxlength="100"
                        value="{{ is_scalar(old('nama_pelanggan')) ? old('nama_pelanggan') : '' }}" placeholder="e.g., Daniel"
                        class="glass-input w-full rounded-2xl px-4 py-2.5 text-sm font-medium">
                </div>

                <div>
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold text-ink">Services &amp; Quantity</p>
                        <input
                            type="search"
                            data-service-filter
                            autocomplete="off"
                            spellcheck="false"
                            aria-label="Filter services by name or category"
                            placeholder="Filter services..."
                            class="glass-input w-full rounded-full px-3.5 py-1.5 text-xs font-medium placeholder:text-muted sm:w-56"
                        >
                    </div>
                    <div class="liquid-inset overflow-hidden rounded-2xl p-2">
                        <div class="max-h-[420px] overflow-x-auto overflow-y-auto px-1">
                            <table role="table" class="responsive-table w-full min-w-[540px] text-left text-sm">
                                <thead class="sticky top-0 z-10 bg-white/90 backdrop-blur-md">
                                    <tr class="text-[11px] font-semibold text-muted uppercase">
                                        <th class="px-2 py-2.5">Service</th>
                                        <th class="px-2 py-2.5">Category</th>
                                        <th class="px-2 py-2.5 text-right">Tariff</th>
                                        <th class="px-2 py-2.5 text-right">Minimum</th>
                                        <th class="px-2 py-2.5 text-right">Quantity</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {{-- Satu baris per layanan. Nama input: jumlah[id_layanan] --}}
                                    @forelse ($daftarLayanan as $layanan)
                                        @php $namaInput = 'jumlah.'.$layanan->id_layanan; @endphp
                                        <tr
                                            data-service-row="{{ strtolower($layanan->nama_layanan.' '.$layanan->kategori.' '.$layanan->satuan) }}"
                                            class="border-t border-ink/8"
                                        >
                                            <td data-label="Service" class="px-2 py-2 font-semibold text-ink">
                                                {{ $layanan->nama_layanan }}
                                            </td>
                                            <td data-label="Category" class="px-2 py-2 text-muted">{{ ucfirst($layanan->kategori) }}</td>
                                            <td data-label="Tariff" class="whitespace-nowrap px-2 py-2 text-right font-mono">
                                                Rp {{ number_format($layanan->tarif_aktif, 2, ',', '.') }}/{{ $layanan->satuan }}
                                            </td>
                                            <td data-label="Minimum" class="whitespace-nowrap px-2 py-2 text-right font-mono">
                                                {{ (float) $layanan->minimal_jumlah }} {{ $layanan->satuan }}
                                            </td>
                                            <td data-label="Quantity" class="px-2 py-2 text-right">
                                                <input type="number" step="0.01" min="0" max="9999" placeholder="0"
                                                    id="service-quantity-{{ $layanan->id_layanan }}"
                                                    data-service-quantity data-service-name="{{ $layanan->nama_layanan }}"
                                                    data-service-unit="{{ $layanan->satuan }}" data-service-price="{{ $layanan->tarif_aktif }}"
                                                    data-service-minimum="{{ $layanan->minimal_jumlah }}"
                                                    aria-label="Quantity for {{ $layanan->nama_layanan }} ({{ $layanan->satuan }})"
                                                    @if ($errors->has($namaInput)) aria-invalid="true" aria-describedby="quantity-error-{{ $layanan->id_layanan }}" @endif
                                                    name="jumlah[{{ $layanan->id_layanan }}]"
                                                    value="{{ is_scalar(old($namaInput)) ? old($namaInput) : '' }}"
                                                    class="glass-input {{ $errors->has($namaInput) ? 'is-invalid' : '' }}
                                                        w-24 rounded-xl px-3 py-1.5 text-right font-mono text-xs">
                                                @error($namaInput)
                                                    <p id="quantity-error-{{ $layanan->id_layanan }}" class="mt-1 text-sm text-danger-ink">{{ $message }}</p>
                                                @enderror
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-2 py-6 text-center text-muted">
                                                No active services yet. Ask the Owner to add services first.
                                            </td>
                                        </tr>
                                    @endforelse
                                    <tr data-service-empty class="hidden border-t border-ink/8">
                                        <td colspan="5" class="px-2 py-6 text-center text-muted">
                                            No services match your filter.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <section data-receipt-summary aria-labelledby="receipt-summary-title" class="liquid-inset space-y-3 rounded-2xl p-4 sm:p-5">
                    <h2 id="receipt-summary-title" class="text-base font-bold text-ink">Review selected services</h2>
                    <p class="text-sm text-muted">Filtering only changes the list above. All services shown here will be included in the receipt.</p>
                    <ul data-selected-services class="divide-y divide-ink/10"></ul>
                    <p data-selection-empty class="text-sm text-muted">Enter a quantity to add a service.</p>
                    <p data-selection-status role="status" aria-live="polite" aria-atomic="true" class="text-sm font-medium"></p>
                    <div class="flex flex-wrap items-baseline justify-between gap-2 border-t border-ink/10 pt-3">
                        <span class="font-semibold">Estimated total</span>
                        <output data-receipt-total class="font-mono text-xl font-bold">—</output>
                    </div>
                    <p class="text-sm text-muted">The final total is checked against current tariffs when you save.</p>
                    <noscript><p class="text-sm text-danger-ink">Enable JavaScript to see the selected services and estimated total before saving.</p></noscript>
                </section>

                <label class="flex items-center gap-2 text-xs font-semibold text-ink">
                    <input type="checkbox" name="bayar_sekarang" value="1" class="t-checkbox"
                        {{ old('bayar_sekarang') ? 'checked' : '' }}>
                    <span>Customer pays now (mark as Paid): <span data-payment-total class="font-mono">total calculated on save</span></span>
                </label>

                <div class="flex items-center justify-end gap-3 border-t border-ink/10 pt-5">
                    <a href="{{ route('laundries.index') }}" class="btn-glass liquid-pill px-5 py-2.5 text-xs font-semibold">
                        Cancel
                    </a>
                    <button type="submit" class="btn-obsidian px-6 py-2.5 text-xs">Save Receipt</button>
                </div>
            </form>
        </section>
    </div>
@endsection
