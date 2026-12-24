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
                <span class="font-mono text-[11px] font-semibold tracking-wider text-[#52525B] uppercase">
                    New Receipt · Front Desk
                </span>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-[#1D1D1F]">Create Laundry Receipt</h1>
                <p class="mt-1 text-xs text-[#52525B]">
                    Fill in the quantity only for the services the customer uses. Leave the others empty.
                </p>
            </div>

            {{-- Pesan error validasi --}}
            @if ($errors->any())
                <div role="alert" data-error-shake
                    class="t-toast mb-5 flex items-start gap-2.5 rounded-2xl border border-[#D70015]/25
                        bg-red-50/85 px-4 py-3 text-xs font-medium text-[#991B1B]">
                    <span class="status-dot dot-danger mt-1"></span>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('laundries.store') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="nama_pelanggan" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                        Customer Name
                    </label>
                    <input id="nama_pelanggan" name="nama_pelanggan" type="text" required maxlength="100"
                        value="{{ old('nama_pelanggan') }}" placeholder="e.g., Daniel"
                        class="glass-input w-full rounded-2xl px-4 py-2.5 text-sm font-medium">
                </div>

                <div>
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold text-[#1D1D1F]">Services &amp; Quantity</p>
                        <input
                            type="search"
                            data-service-filter
                            autocomplete="off"
                            spellcheck="false"
                            aria-label="Filter services by name or category"
                            placeholder="Filter services..."
                            class="glass-input w-full rounded-full px-3.5 py-1.5 text-xs font-medium placeholder:text-[#52525B] sm:w-56"
                        >
                    </div>
                    <div class="liquid-inset overflow-hidden rounded-2xl p-2">
                        <div class="max-h-[420px] overflow-x-auto overflow-y-auto px-1">
                            <table role="table" class="responsive-table w-full min-w-[540px] text-left text-sm">
                                <thead class="sticky top-0 z-10 bg-white/90 backdrop-blur-md">
                                    <tr class="text-[11px] font-semibold text-[#52525B] uppercase">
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
                                            class="border-t border-[#1D1D1F]/8"
                                        >
                                            <td data-label="Service" class="px-2 py-2 font-semibold text-[#1D1D1F]">
                                                {{ $layanan->nama_layanan }}
                                            </td>
                                            <td data-label="Category" class="px-2 py-2 text-[#52525B]">{{ ucfirst($layanan->kategori) }}</td>
                                            <td data-label="Tariff" class="whitespace-nowrap px-2 py-2 text-right font-mono">
                                                Rp {{ number_format($layanan->tarif_aktif, 0, ',', '.') }}/{{ $layanan->satuan }}
                                            </td>
                                            <td data-label="Minimum" class="whitespace-nowrap px-2 py-2 text-right font-mono">
                                                {{ (float) $layanan->minimal_jumlah }} {{ $layanan->satuan }}
                                            </td>
                                            <td data-label="Quantity" class="px-2 py-2 text-right">
                                                <input type="number" step="0.01" min="0" max="9999" placeholder="0"
                                                    aria-label="Quantity for {{ $layanan->nama_layanan }} ({{ $layanan->satuan }})"
                                                    @if ($errors->has($namaInput)) aria-invalid="true" aria-describedby="quantity-error-{{ $layanan->id_layanan }}" @endif
                                                    name="jumlah[{{ $layanan->id_layanan }}]"
                                                    value="{{ old($namaInput) }}"
                                                    class="glass-input {{ $errors->has($namaInput) ? 'is-invalid' : '' }}
                                                        w-24 rounded-xl px-3 py-1.5 text-right font-mono text-xs">
                                                @error($namaInput)
                                                    <p id="quantity-error-{{ $layanan->id_layanan }}" class="mt-1 text-sm text-[#991B1B]">{{ $message }}</p>
                                                @enderror
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-2 py-6 text-center text-[#52525B]">
                                                No active services yet. Ask the Owner to add services first.
                                            </td>
                                        </tr>
                                    @endforelse
                                    <tr data-service-empty class="hidden border-t border-[#1D1D1F]/8">
                                        <td colspan="5" class="px-2 py-6 text-center text-[#52525B]">
                                            No services match your filter.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-xs font-semibold text-[#1D1D1F]">
                    <input type="checkbox" name="bayar_sekarang" value="1" class="t-checkbox"
                        {{ old('bayar_sekarang') ? 'checked' : '' }}>
                    Customer pays now (mark as Paid)
                </label>

                <div class="flex items-center justify-end gap-3 border-t border-[#1D1D1F]/10 pt-5">
                    <a href="{{ route('laundries.index') }}" class="btn-glass liquid-pill px-5 py-2.5 text-xs font-semibold">
                        Cancel
                    </a>
                    <button type="submit" class="btn-obsidian px-6 py-2.5 text-xs">Save Receipt</button>
                </div>
            </form>
        </section>
    </div>
@endsection
