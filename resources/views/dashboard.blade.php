@extends('layouts.app')

@section('title', 'Dashboard — Rak Boim')

@section('content')
    @php
        $capPct = (int) ($warehouseCapacity['percentage'] ?? 0);
        $capBarColor = match (true) {
            $capPct >= 100 => 'bg-[#D70015]',
            $capPct > 80 => 'bg-[#D97706]',
            default => 'bg-[#1D1D1F]',
        };
    @endphp

    {{-- Bento Grid Top Row --}}
    <section class="grid grid-cols-1 gap-4 xl:grid-cols-12" aria-label="Ringkasan Operasional Gudang">
        {{-- Card 1: Ringkasan Gudang + Aksi Cepat + Kapasitas Gudang --}}
        <div class="glass-surface glass-card-hover animate-glass-in flex flex-col justify-between rounded-[24px] p-5 xl:col-span-4">
            <div>
                <span class="text-[11px] font-semibold tracking-wide text-[#6E6E73]">
                    {{ $roleHeadline['eyebrow'] }}
                </span>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-[#1D1D1F]">
                    {{ $roleHeadline['title'] }}
                </h1>
                <p class="mt-1.5 text-xs leading-relaxed text-[#6E6E73]">
                    {{ $roleHeadline['description'] }}
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    @foreach ($quickActions as $action)
                        <a
                            href="{{ $action['url'] }}"
                            class="{{ $action['variant'] === 'primary' ? 'btn-obsidian' : 'btn-glass' }} {{ $action['enabled'] ? '' : 'opacity-60' }} px-4 py-2 text-xs"
                            @if (! $action['enabled']) title="Menunggu integrasi modul tim terkait" @endif
                        >
                            {{ $action['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 pt-4 border-t border-[#1D1D1F]/10">
                <div class="mb-2 flex items-center justify-between text-xs">
                    <span class="font-medium text-[#6E6E73]">Kapasitas Gudang</span>
                    <span class="font-mono font-semibold text-[#1D1D1F]">
                        {{ number_format((float) $warehouseCapacity['current_load_kg'], 1) }}
                        /
                        {{ number_format((float) $warehouseCapacity['max_capacity_kg'], 0) }} Kg
                        &middot; {{ $capPct }}%
                    </span>
                </div>

                <div
                    class="h-2.5 w-full overflow-hidden rounded-full bg-[#1D1D1F]/10"
                    role="progressbar"
                    aria-valuenow="{{ $capPct }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-label="Persentase kapasitas gudang"
                >
                    @if ($capPct > 0)
                        <div
                            class="animate-bar-x {{ $capBarColor }} h-full rounded-full"
                            style="width: {{ $capPct }}%"
                        ></div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Card 2: 2x2 KPI Grid (1 Smoked Obsidian + 3 Glass Cards) --}}
        <div class="grid grid-cols-2 gap-4 xl:col-span-4">
            {{-- KPI Dark Obsidian Solid --}}
            <article class="glass-kpi-obsidian glass-card-hover animate-glass-in delay-1 flex flex-col justify-between rounded-[22px] p-5">
                <span class="text-[11px] font-semibold tracking-wider text-white/70 uppercase">
                    Total Cucian Aktif
                </span>
                <p
                    class="mt-3 text-3xl font-bold tracking-tight text-white"
                    data-countup="{{ $kpis['total_active'] }}"
                >
                    {{ $kpis['total_active'] }}
                </p>
                <span class="mt-2 text-xs text-white/65">Berada di rak gudang</span>
            </article>

            {{-- KPI Belum Diambil --}}
            <article class="glass-surface glass-card-hover animate-glass-in delay-2 flex flex-col justify-between rounded-[22px] p-5">
                <span class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-[#6E6E73] uppercase">
                    <span class="status-dot dot-warning"></span>
                    Belum Diambil
                </span>
                <p
                    class="mt-3 text-3xl font-bold tracking-tight text-[#1D1D1F]"
                    data-countup="{{ $kpis['unclaimed'] }}"
                >
                    {{ $kpis['unclaimed'] }}
                </p>
                <span class="mt-2 text-xs text-[#6E6E73]">Menunggu diambil</span>
            </article>

            {{-- KPI Sudah Diambil --}}
            <article class="glass-surface glass-card-hover animate-glass-in delay-3 flex flex-col justify-between rounded-[22px] p-5">
                <span class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-[#6E6E73] uppercase">
                    <span class="status-dot dot-success"></span>
                    Sudah Diambil
                </span>
                <p
                    class="mt-3 text-3xl font-bold tracking-tight text-[#1D1D1F]"
                    data-countup="{{ $kpis['claimed'] }}"
                >
                    {{ $kpis['claimed'] }}
                </p>
                <span class="mt-2 text-xs text-[#6E6E73]">Telah diserahkan</span>
            </article>

            {{-- KPI Pending Hapus --}}
            @php
                $deleteReqUrl = \Illuminate\Support\Facades\Route::has('delete-requests.index')
                    ? route('delete-requests.index')
                    : null;
            @endphp
            <article class="glass-surface glass-card-hover animate-glass-in delay-4 flex flex-col justify-between rounded-[22px] p-5">
                <span class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-[#6E6E73] uppercase">
                    <span class="status-dot dot-danger"></span>
                    Pending Hapus
                </span>
                <p
                    class="mt-3 text-3xl font-bold tracking-tight text-[#1D1D1F]"
                    data-countup="{{ $kpis['pending_delete'] }}"
                >
                    {{ $kpis['pending_delete'] }}
                </p>
                @if ($deleteReqUrl && $user->hasRole('pemilik', 'manajemen_gudang'))
                    <a href="{{ $deleteReqUrl }}" class="mt-2 text-xs font-semibold text-[#1D1D1F] hover:underline">
                        Ajuan dari Kasir &rarr;
                    </a>
                @else
                    <span class="mt-2 text-xs text-[#6E6E73]">Ajuan dari Kasir</span>
                @endif
            </article>
        </div>

        {{-- Card 3: Monitor Beban Rak (Pure CSS Vertical Bars — Tanpa Chart.js) --}}
        <div class="glass-surface glass-card-hover animate-glass-in delay-2 flex flex-col justify-between rounded-[24px] p-5 xl:col-span-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[#1D1D1F]">Monitor Beban Rak</h2>
                    <p class="mt-0.5 text-[11px] text-[#6E6E73]">
                        {{ $hasRacksTable ? 'Utilisasi beban rak aktual' : 'Mode siaga (tabel rak belum tersedia)' }}
                    </p>
                </div>
                <span class="glass-pill rounded-full px-3 py-1 font-mono text-[11px] font-semibold text-[#1D1D1F]">
                    {{ $hasRacksTable ? $racks->count() . ' Slot Aktif' : '6 Slot Siaga' }}
                </span>
            </div>

            <div class="mt-5 grid grid-cols-6 items-end gap-2">
                @foreach ($racks as $rack)
                    @php
                        $pct = (int) ($rack['percentage'] ?? 0);
                        $pctClass = match (true) {
                            $pct >= 100 => 'text-[#D70015]',
                            $pct > 80 => 'text-[#D97706]',
                            $pct === 0 => 'text-[#6E6E73]',
                            default => 'text-[#1D1D1F]',
                        };
                        $fillClass = match (true) {
                            $pct >= 100 => 'bg-[#D70015]',
                            $pct <= 55 => 'bg-[#3A3A3C]',
                            default => 'bg-[#1D1D1F]',
                        };
                    @endphp
                    <div class="flex flex-col items-center gap-2" title="{{ $rack['rack_code'] }}: {{ $rack['current_load_kg'] }} / {{ $rack['max_capacity_kg'] }} Kg">
                        <span class="{{ $pctClass }} font-mono text-[11px] font-semibold">
                            {{ $pct }}%
                        </span>

                        <div class="flex h-28 w-7 items-end overflow-hidden rounded-full bg-[#1D1D1F]/8">
                            @if ($pct > 0)
                                <div
                                    class="animate-bar-y {{ $fillClass }} w-full rounded-full"
                                    style="height: {{ $pct }}%"
                                ></div>
                            @endif
                        </div>

                        <span class="font-mono text-[10px] font-semibold text-[#6E6E73]">
                            {{ $rack['rack_code'] }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Bento Grid Bottom Row: Tabel Ringkas Daftar Cucian Aktif di Gudang --}}
    <section class="glass-surface animate-glass-in delay-3 rounded-[24px] p-5" aria-label="Daftar Cucian Aktif di Gudang">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold tracking-tight text-[#1D1D1F]">
                    Daftar Cucian Aktif di Gudang
                </h2>
                <p class="mt-0.5 text-xs text-[#6E6E73]">
                    @if ($search !== '')
                        Hasil pencarian untuk kata kunci "<span class="font-mono font-semibold text-[#1D1D1F]">{{ $search }}</span>"
                    @else
                        Menampilkan cucian aktif beserta kode lacak dan posisi rak gudang.
                    @endif
                </p>
            </div>

            <div class="flex items-center gap-2">
                @if ($search !== '')
                    <a href="{{ route('dashboard') }}" class="btn-glass px-3.5 py-1.5 text-xs">
                        Reset Filter
                    </a>
                @endif
                <span class="glass-pill rounded-full px-3 py-1 font-mono text-[11px] font-medium text-[#6E6E73]">
                    {{ $activeItems->count() }} data ditampilkan
                </span>
            </div>
        </div>

        @if ($activeItems->isEmpty())
            <div class="rounded-2xl border border-white/60 bg-white/40 px-6 py-10 text-center">
                <p class="text-sm font-semibold text-[#1D1D1F]">
                    {{ $hasLaundryTable ? 'Belum ada data cucian aktif yang cocok.' : 'Data transaksi cucian belum tersedia.' }}
                </p>
                <p class="mt-1 text-xs text-[#6E6E73]">
                    {{ $hasLaundryTable ? 'Tambahkan transaksi baru atau sesuaikan kata kunci pencarian Anda.' : 'Dashboard beroperasi dalam mode defensif menunggu migrasi tabel transaksi gudang.' }}
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#1D1D1F]/10 text-[11px] font-semibold tracking-wider text-[#6E6E73] uppercase">
                            <th class="px-3 py-3">No. Nota</th>
                            <th class="px-3 py-3">Pelanggan &amp; Kode Lacak</th>
                            <th class="px-3 py-3">Layanan</th>
                            <th class="px-3 py-3">Berat / Qty</th>
                            <th class="px-3 py-3">Kode Rak</th>
                            <th class="px-3 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1D1D1F]/8">
                        @foreach ($activeItems as $item)
                            <tr class="transition hover:bg-white/45">
                                <td class="px-3 py-3.5 font-mono font-bold text-[#1D1D1F]">
                                    {{ $item['nota_code'] }}
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="font-semibold text-[#1D1D1F]">{{ $item['customer_name'] }}</div>
                                    <div class="mt-0.5 font-mono text-[11px] text-[#6E6E73]">
                                        {{ $item['tracking_code'] }}
                                    </div>
                                </td>
                                <td class="px-3 py-3.5 text-[#4B4B50]">
                                    {{ $item['service_name'] }}
                                </td>
                                <td class="px-3 py-3.5 font-mono font-medium text-[#1D1D1F]">
                                    {{ $item['weight_label'] }}
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="glass-pill inline-flex rounded-lg px-2.5 py-1 font-mono text-[11px] font-bold text-[#1D1D1F]">
                                        {{ $item['rack_code'] }}
                                    </span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="status-pill">
                                        <span class="status-dot {{ $item['status_tone'] === 'success' ? 'dot-success' : 'dot-warning' }}"></span>
                                        <span>{{ $item['status_label'] }}</span>
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
