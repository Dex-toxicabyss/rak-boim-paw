@extends('layouts.app')

@section('title', 'Add Service — Rak Boim')
@section('topbar_context', 'Service Catalog · Add New Service')

@section('content')
    <div class="mx-auto max-w-2xl space-y-4">
        <div>
            <a href="{{ route('services.index') }}" class="btn-glass liquid-pill t-arrow-nudge px-4 py-2 text-xs font-semibold">
                <span class="t-arrow-icon" aria-hidden="true">&larr;</span>
                <span>Back to Services</span>
            </a>
        </div>

        <section class="liquid-card glass-surface animate-glass-in rounded-[28px] p-6 sm:p-7">
            <div class="mb-6">
                <h1 class="text-xl font-bold tracking-tight text-[#1D1D1F]">Add Service Package</h1>
                <p class="mt-1 text-xs text-[#52525B]">
                    Define pricing tier, billing unit, minimum order quantity, and turnaround hours.
                </p>
            </div>

            @if ($errors->any())
                <div role="alert" data-error-shake class="t-toast mb-5 flex items-start gap-2.5 rounded-2xl border border-[#D70015]/25 bg-red-50/85 px-4 py-3 text-xs font-medium text-[#991B1B]">
                    <span class="status-dot dot-danger mt-1"></span>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('services.store') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="nama_layanan" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                        Service Name
                    </label>
                    <input
                        id="nama_layanan"
                        name="nama_layanan"
                        type="text"
                        value="{{ old('nama_layanan') }}"
                        required
                        maxlength="100"
                        autocomplete="off"
                        placeholder="e.g., Express 2-Hour Wash"
                        class="glass-input {{ $errors->has('nama_layanan') ? 'is-invalid' : '' }} w-full rounded-2xl px-4 py-2.5 text-sm font-medium placeholder:text-[#52525B]"
                    >
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="kategori" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                            Category
                        </label>
                        <select
                            id="kategori"
                            name="kategori"
                            required
                            class="glass-input w-full cursor-pointer rounded-2xl px-4 py-2.5 text-sm font-medium"
                        >
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}" {{ old('kategori', 'kiloan') === $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="satuan" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                            Billing Unit
                        </label>
                        <select
                            id="satuan"
                            name="satuan"
                            required
                            class="glass-input w-full cursor-pointer rounded-2xl px-4 py-2.5 text-sm font-medium"
                        >
                            @foreach ($units as $value => $label)
                                <option value="{{ $value }}" {{ old('satuan', 'kg') === $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="tarif_aktif" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                            Active Rate (Rp)
                        </label>
                        <input
                            id="tarif_aktif"
                            name="tarif_aktif"
                            type="number"
                            step="100"
                            min="500"
                            value="{{ old('tarif_aktif') }}"
                            required
                            placeholder="12000"
                            class="glass-input {{ $errors->has('tarif_aktif') ? 'is-invalid' : '' }} w-full rounded-2xl px-4 py-2.5 font-mono text-sm font-medium placeholder:text-[#52525B]"
                        >
                    </div>

                    <div>
                        <label for="minimal_jumlah" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                            Minimum Qty
                        </label>
                        <input
                            id="minimal_jumlah"
                            name="minimal_jumlah"
                            type="number"
                            step="0.1"
                            min="0.1"
                            value="{{ old('minimal_jumlah', '2.00') }}"
                            required
                            class="glass-input {{ $errors->has('minimal_jumlah') ? 'is-invalid' : '' }} w-full rounded-2xl px-4 py-2.5 font-mono text-sm font-medium"
                        >
                    </div>

                    <div>
                        <label for="durasi_jam" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                            Duration (Hours)
                        </label>
                        <input
                            id="durasi_jam"
                            name="durasi_jam"
                            type="number"
                            min="1"
                            max="720"
                            value="{{ old('durasi_jam', 24) }}"
                            required
                            class="glass-input {{ $errors->has('durasi_jam') ? 'is-invalid' : '' }} w-full rounded-2xl px-4 py-2.5 font-mono text-sm font-medium"
                        >
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3 border-t border-[#1D1D1F]/10 pt-5">
                    <a href="{{ route('services.index') }}" class="btn-glass liquid-pill px-5 py-2.5 text-xs font-semibold">
                        Cancel
                    </a>
                    <button type="submit" class="btn-obsidian px-6 py-2.5 text-xs">
                        Save Service
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection