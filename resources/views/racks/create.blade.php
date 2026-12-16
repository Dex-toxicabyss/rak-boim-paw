@extends('layouts.app')

@section('title', 'Add Storage Rack — Rak Boim')
@section('topbar_context', 'Rack Inventory · Add New Rack')

@section('content')
    <div class="mx-auto max-w-2xl space-y-4">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('racks.index') }}" class="btn-glass liquid-pill t-arrow-nudge px-4 py-2 text-xs font-semibold">
                <span class="t-arrow-icon" aria-hidden="true">&larr;</span>
                <span>Back to Racks</span>
            </a>
        </div>

        <section class="liquid-card glass-surface animate-glass-in rounded-[28px] p-6 sm:p-7">
            <div class="mb-6">
                <h1 class="text-xl font-bold tracking-tight text-[#1D1D1F]">Add Storage Rack</h1>
                <p class="mt-1 text-xs text-[#52525B]">
                    Assign a unique rack code, descriptive label, and maximum load capacity in kilograms.
                </p>
            </div>

            @if ($errors->any())
                <div role="alert" data-error-shake class="t-toast mb-5 flex items-start gap-2.5 rounded-2xl border border-[#D70015]/25 bg-red-50/85 px-4 py-3 text-xs font-medium text-[#991B1B]">
                    <span class="status-dot dot-danger mt-1"></span>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('racks.store') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="kode_rak" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                        Rack Code (Unique)
                    </label>
                    <input
                        id="kode_rak"
                        name="kode_rak"
                        type="text"
                        value="{{ old('kode_rak') }}"
                        required
                        maxlength="30"
                        autocomplete="off"
                        spellcheck="false"
                        placeholder="e.g., RAK-07"
                        class="glass-input {{ $errors->has('kode_rak') ? 'is-invalid' : '' }} w-full rounded-2xl px-4 py-2.5 font-mono text-sm font-medium uppercase placeholder:normal-case placeholder:text-[#52525B]"
                    >
                </div>

                <div>
                    <label for="nama_rak" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                        Rack Label
                    </label>
                    <input
                        id="nama_rak"
                        name="nama_rak"
                        type="text"
                        value="{{ old('nama_rak') }}"
                        required
                        maxlength="100"
                        placeholder="e.g., Reserve Shelf G"
                        class="glass-input {{ $errors->has('nama_rak') ? 'is-invalid' : '' }} w-full rounded-2xl px-4 py-2.5 text-sm font-medium placeholder:text-[#52525B]"
                    >
                </div>

                <div>
                    <label for="kapasitas_kg" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                        Maximum Capacity (Kg)
                    </label>
                    <input
                        id="kapasitas_kg"
                        name="kapasitas_kg"
                        type="number"
                        step="0.01"
                        min="1"
                        max="500"
                        value="{{ old('kapasitas_kg') }}"
                        required
                        placeholder="20.00"
                        class="glass-input {{ $errors->has('kapasitas_kg') ? 'is-invalid' : '' }} w-full rounded-2xl px-4 py-2.5 font-mono text-sm font-medium placeholder:text-[#52525B]"
                    >
                </div>

                <div class="mt-6 flex items-center justify-end gap-3 border-t border-[#1D1D1F]/10 pt-5">
                    <a href="{{ route('racks.index') }}" class="btn-glass liquid-pill px-5 py-2.5 text-xs font-semibold">
                        Cancel
                    </a>
                    <button type="submit" class="btn-obsidian px-6 py-2.5 text-xs">
                        Save Rack
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
