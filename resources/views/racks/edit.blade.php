@extends('layouts.app')

@section('title', 'Edit Rack — Rak Boim')
@section('topbar_context', 'Rack Inventory · Update Rack')

@section('content')
    <div class="mx-auto max-w-2xl space-y-4">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('racks.index') }}" class="btn-glass liquid-pill t-arrow-nudge px-4 py-2 text-xs font-semibold">
                <span class="t-arrow-icon" aria-hidden="true">&larr;</span>
                <span>Back to Racks</span>
            </a>
        </div>

        <section class="liquid-card glass-surface animate-glass-in rounded-[28px] p-6 sm:p-7">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-xl font-bold tracking-tight text-[#1D1D1F]">
                    Edit {{ $rack->nama_rak }}
                </h1>

                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center rounded-full border border-[#1D1D1F]/8 bg-[#1D1D1F]/[0.045] px-2.5 py-1 font-mono text-[11px] font-bold text-[#1D1D1F]">
                        {{ $rack->kode_rak }}
                    </span>
                    <span class="status-pill liquid-pill">
                        <span class="status-dot {{ $rack->aktif ? 'dot-success' : 'dot-danger' }}"></span>
                        <span>{{ $rack->aktif ? 'Active' : 'Inactive' }}</span>
                    </span>
                </div>
            </div>

            @if ($errors->any())
                <div role="alert" data-error-shake class="t-toast mb-5 flex items-start gap-2.5 rounded-2xl border border-[#D70015]/25 bg-red-50/85 px-4 py-3 text-xs font-medium text-[#991B1B]">
                    <span class="status-dot dot-danger mt-1"></span>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('racks.update', $rack) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="kode_rak" class="mb-1.5 block text-xs font-semibold text-[#1D1D1F]">
                        Rack Code
                    </label>
                    <input
                        id="kode_rak"
                        name="kode_rak"
                        type="text"
                        value="{{ old('kode_rak', $rack->kode_rak) }}"
                        required
                        maxlength="30"
                        autocomplete="off"
                        spellcheck="false"
                        placeholder="e.g., RAK-01"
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
                        value="{{ old('nama_rak', $rack->nama_rak) }}"
                        required
                        maxlength="100"
                        class="glass-input {{ $errors->has('nama_rak') ? 'is-invalid' : '' }} w-full rounded-2xl px-4 py-2.5 text-sm font-medium"
                    >
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label for="kapasitas_kg" class="block text-xs font-semibold text-[#1D1D1F]">
                            Maximum Capacity (Kg)
                        </label>
                        <span class="font-mono text-[11px] text-[#52525B]">
                            Current Load: {{ number_format($activeLoad, 2) }} Kg
                        </span>
                    </div>
                    <input
                        id="kapasitas_kg"
                        name="kapasitas_kg"
                        type="number"
                        step="0.01"
                        min="{{ max(1, $activeLoad) }}"
                        max="500"
                        value="{{ old('kapasitas_kg', $rack->kapasitas_kg) }}"
                        required
                        class="glass-input {{ $errors->has('kapasitas_kg') ? 'is-invalid' : '' }} w-full rounded-2xl px-4 py-2.5 font-mono text-sm font-medium"
                    >
                </div>

                <div class="mt-6 flex items-center justify-end gap-3 border-t border-[#1D1D1F]/10 pt-5">
                    <a href="{{ route('racks.index') }}" class="btn-glass liquid-pill px-5 py-2.5 text-xs font-semibold">
                        Cancel
                    </a>
                    <button type="submit" class="btn-obsidian px-6 py-2.5 text-xs">
                        Save Changes
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
