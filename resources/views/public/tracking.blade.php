@extends('layouts.guest')

@section('title', 'Track Your Laundry — Rak Boim')
@section('container_width', 'max-w-[540px]')

@section('content')
    <div class="liquid-card glass-surface animate-glass-in space-y-6 rounded-[28px] p-7 sm:p-8">
        <div class="flex items-center justify-between gap-3">
            <x-brand-logo :size="40" />
        </div>

        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink">Track Your Laundry Status</h1>
            <p class="mt-1 text-xs leading-relaxed text-muted">
                Enter your tracking code (<span class="font-mono text-ink">TRK-*</span>) or receipt number
                (<span class="font-mono text-ink">RB-*</span>) to view rack location and progress.
            </p>
        </div>

        <form action="{{ route('public.tracking') }}" method="GET" class="flex flex-col gap-2.5 sm:flex-row">
            <label for="kode" class="sr-only">Tracking Code or Receipt Number</label>
            <input
                id="kode"
                type="text"
                name="kode"
                value="{{ $kode }}"
                required
                autofocus
                autocomplete="off"
                spellcheck="false"
                placeholder="TRK-DM0001 or RB-DEMO-0001"
                class="glass-input min-w-0 flex-1 rounded-2xl px-4 py-3 font-mono text-base font-medium uppercase placeholder:normal-case placeholder:text-muted"
            >
            <button type="submit" class="btn-obsidian shrink-0 px-5 py-3 text-xs">
                Check Status
            </button>
            @if ($kode !== '')
                <a href="{{ route('public.tracking') }}" class="btn-glass liquid-pill shrink-0 justify-center px-4 py-3 text-xs font-semibold">
                    Clear
                </a>
            @endif
        </form>

        @if ($kode !== '')
            @if ($result)
                <div class="liquid-inset space-y-4 rounded-2xl p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-ink/10 pb-3.5">
                        <div>
                            <p class="font-mono text-sm font-bold text-ink">
                                {{ $result['nota'] }} &middot; {{ $result['customer_name'] }}
                            </p>
                            <p class="mt-0.5 font-mono text-[11px] text-muted">
                                {{ $result['tracking_code'] }} &middot; {{ $result['services_summary'] }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="status-pill liquid-pill">
                                <span class="status-dot {{ $result['status_dot'] }}"></span>
                                <span>{{ $result['status_label'] }}</span>
                            </span>
                            <span class="status-pill liquid-pill">
                                <span class="status-dot {{ $result['is_paid'] ? 'dot-success' : 'dot-warning' }}"></span>
                                <span>{{ $result['payment_label'] }}</span>
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="liquid-pill rounded-xl px-3.5 py-2.5">
                            <p class="font-mono text-[9px] font-semibold tracking-wider text-muted uppercase">
                                Warehouse Rack Location
                            </p>
                            <p class="mt-1 font-mono text-xs font-bold text-ink">
                                {{ $result['rack_label'] }}
                            </p>
                        </div>

                        <div class="liquid-pill rounded-xl px-3.5 py-2.5">
                            <p class="font-mono text-[9px] font-semibold tracking-wider text-muted uppercase">
                                Total Bill
                            </p>
                            <p class="mt-1 font-mono text-xs font-bold text-ink">
                                Rp {{ number_format((float) $result['total_bill'], 2, ',', '.') }}
                            </p>
                        </div>
                    </div>

                    {{-- 3-Step Visual Progress Tracker --}}
                    <ol class="grid grid-cols-1 gap-2 pt-1 text-xs sm:grid-cols-3" aria-label="Laundry progress">
                        @php
                            $steps = [
                                1 => 'Processing',
                                2 => 'Ready for Pickup',
                                3 => 'Picked Up',
                            ];
                        @endphp
                        @foreach ($steps as $idx => $label)
                            @php
                                $reached = $result['step_index'] >= $idx;
                                $isCurrent = $result['step_index'] === $idx;
                            @endphp
                            <li
                                @if ($isCurrent) aria-current="step" @endif
                                class="{{ $reached ? 'obsidian-pill text-white' : 'liquid-pill text-muted' }} flex items-center justify-center gap-1.5 rounded-xl px-2.5 py-2 text-center font-semibold"
                            >
                                @if ($reached)
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 13l4 4L19 7" />
                                    </svg>
                                @endif
                                <span>{{ $label }}</span>
                                <span class="sr-only">{{ $isCurrent ? '(Current step)' : ($reached ? '(Completed)' : '(Upcoming)') }}</span>
                            </li>
                        @endforeach
                    </ol>

                    @if ($result['picked_up_at'])
                        <p class="font-mono text-[11px] text-muted">
                            Picked up at: {{ \Illuminate\Support\Carbon::parse($result['picked_up_at'])->format('d M Y H:i') }}
                        </p>
                    @endif
                </div>
            @else
                <div role="alert" data-error-shake class="t-toast flex items-start justify-center gap-2.5 rounded-2xl border border-danger/25 bg-danger-surface px-4 py-3.5 text-xs font-medium text-danger-ink">
                    <span class="status-dot dot-danger mt-1 shrink-0" aria-hidden="true"></span>
                    <span class="text-pretty">Tracking code not found. Double-check the code on your receipt or ask our front desk counter for help.</span>
                </div>
            @endif
        @endif
    </div>
@endsection
