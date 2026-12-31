@extends('layouts.app')

@section('title', 'Dashboard — Rak Boim')

@section('content')
    @php
        $capPct = (int) ($warehouseCapacity['percentage'] ?? 0);
        $capBarColor = match (true) {
            $capPct >= 100 => 'bg-danger',
            $capPct > 80 => 'bg-warning',
            default => 'bg-ink',
        };
        $editApprovalUrl = match (true) {
            \Illuminate\Support\Facades\Route::has('edit-approvals.index') => route('edit-approvals.index'),
            \Illuminate\Support\Facades\Route::has('persetujuan-hapus.index') => route('persetujuan-hapus.index'),
            \Illuminate\Support\Facades\Route::has('deletions.index') => route('deletions.index'),
            \Illuminate\Support\Facades\Route::has('delete-requests.index') => route('delete-requests.index'),
            default => null,
        };
        $boardCols = $boardColumns ?? [];
        $boardItemsCount = collect($boardCols)->sum(fn (array $col): int => $col['items']->count());
        $activeChartPeriod = ($chartPeriod ?? 'week') === 'month' ? 'month' : 'week';
        $salesChartData = $salesChart ?? ['week' => ['points' => [], 'total_paid_revenue' => 0, 'total_billed' => 0, 'total_transactions' => 0, 'paid_count' => 0], 'month' => ['points' => [], 'total_paid_revenue' => 0, 'total_billed' => 0, 'total_transactions' => 0, 'paid_count' => 0]];
    @endphp

    {{-- Row 1: 4 Separate Liquid Glass KPI Cards --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Primary Operational KPIs">
        <article class="liquid-card glass-surface glass-kpi-primary glass-card-hover animate-glass-in flex flex-col justify-between rounded-[24px] p-5">
            <span class="flex items-center gap-2 whitespace-nowrap text-[11px] font-semibold tracking-wider text-muted uppercase">
                <span class="status-dot dot-obsidian"></span>
                Active Laundry
            </span>
            <p
                class="mt-3 font-mono text-3xl font-bold tracking-tight text-ink"
                data-countup="{{ $kpis['total_active'] }}"
            >
                {{ $kpis['total_active'] }}
            </p>
            <span class="mt-2 text-xs text-muted">Processing &amp; ready receipts</span>
        </article>

        <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-1 flex flex-col justify-between rounded-[24px] p-5">
            <span class="flex items-center gap-2 whitespace-nowrap text-[11px] font-semibold tracking-wider text-muted uppercase">
                <span class="status-dot dot-warning"></span>
                Ready for Pickup
            </span>
            <p
                class="mt-3 font-mono text-3xl font-bold tracking-tight text-ink"
                data-countup="{{ $kpis['ready_pickup'] ?? $kpis['unclaimed'] }}"
            >
                {{ $kpis['ready_pickup'] ?? $kpis['unclaimed'] }}
            </p>
            <span class="mt-2 text-xs text-muted">Placed on rack, awaiting pickup</span>
        </article>

        <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-2 flex flex-col justify-between rounded-[24px] p-5">
            <span class="flex items-center gap-2 whitespace-nowrap text-[11px] font-semibold tracking-wider text-muted uppercase">
                <span class="status-dot dot-success"></span>
                Picked Up
            </span>
            <p
                class="mt-3 font-mono text-3xl font-bold tracking-tight text-ink"
                data-countup="{{ $kpis['claimed'] }}"
            >
                {{ $kpis['claimed'] }}
            </p>
            <span class="mt-2 text-xs text-muted">Handed over to customer</span>
        </article>

        <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-3 flex flex-col justify-between rounded-[24px] p-5">
            <span class="flex items-center gap-2 whitespace-nowrap text-[11px] font-semibold tracking-wider text-muted uppercase">
                <span class="status-dot dot-danger"></span>
                Pending Edits
            </span>
            <p
                class="mt-3 font-mono text-3xl font-bold tracking-tight text-ink"
                data-countup="{{ $kpis['pending_edit'] ?? $kpis['pending_delete'] }}"
            >
                {{ $kpis['pending_edit'] ?? $kpis['pending_delete'] }}
            </p>
            @if ($editApprovalUrl && $user->hasRole('pemilik', 'manajemen_gudang'))
                <a href="{{ $editApprovalUrl }}" class="t-arrow-nudge mt-2 inline-flex items-center gap-1 text-xs font-semibold text-ink hover:underline">
                    <span>Cashier appeals</span>
                    <span class="t-arrow-icon" aria-hidden="true">&rarr;</span>
                </a>
            @else
                <span class="mt-2 text-xs text-muted">Cashier edit appeals</span>
            @endif
        </article>
    </section>

    {{-- Row 2: Warehouse Overview + Rack Load Monitor Horizontal (scaleX) --}}
    <section class="grid grid-cols-1 gap-4 xl:grid-cols-12" aria-label="Warehouse Overview and Rack Loads">
        <div class="liquid-card glass-surface glass-card-hover animate-glass-in delay-1 flex flex-col justify-between rounded-[24px] p-5 xl:col-span-6">
            <div>
                <span class="text-[11px] font-semibold tracking-wide text-muted">
                    {{ $roleHeadline['eyebrow'] }}
                </span>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-ink">
                    {{ $roleHeadline['title'] }}
                </h1>
                <p class="mt-1.5 text-xs leading-relaxed text-muted">
                    {{ $roleHeadline['description'] }}
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    @foreach ($quickActions as $action)
                        @if ($action['enabled'])
                            <a
                                href="{{ $action['url'] }}"
                                class="{{ $action['variant'] === 'primary' ? 'btn-obsidian' : 'btn-glass liquid-pill' }} px-4 py-2 text-xs"
                            >
                                {{ $action['label'] }}
                            </a>
                        @else
                            <span
                                aria-disabled="true"
                                title="Awaiting module integration from team"
                                class="{{ $action['variant'] === 'primary' ? 'btn-obsidian' : 'btn-glass liquid-pill' }} cursor-not-allowed select-none px-4 py-2 text-xs opacity-55"
                            >
                                {{ $action['label'] }}
                            </span>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="mt-5 border-t border-ink/10 pt-4">
                <div class="mb-2 flex items-center justify-between text-xs">
                    <span class="font-medium text-muted">Warehouse Capacity</span>
                    <span class="font-mono font-semibold text-ink">
                        {{ number_format((float) $warehouseCapacity['current_load_kg'], 1) }}
                        /
                        {{ number_format((float) $warehouseCapacity['max_capacity_kg'], 0) }} Kg
                        &middot; {{ $capPct }}%
                    </span>
                </div>

                <div
                    class="h-2.5 w-full overflow-hidden rounded-full bg-ink/8"
                    role="progressbar"
                    aria-valuenow="{{ $capPct }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-label="Warehouse capacity percentage"
                >
                    @if ($capPct > 0)
                        <div
                            class="animate-bar-x {{ $capBarColor }} h-full rounded-full"
                            style="--bar-index: 0; width: {{ $capPct }}%"
                        ></div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Rack Load Monitor Horizontal scaleX Staggered (0% empty without residual dot, compact top spacing) --}}
        <div class="liquid-card glass-surface glass-card-hover animate-glass-in delay-2 flex flex-col justify-start gap-5 rounded-[24px] p-5 xl:col-span-6">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-ink">Rack Load Monitor</h2>
                    <p class="mt-0.5 text-[11px] text-muted">
                        {{ $hasRacksTable ? 'Live horizontal load across '.$racks->count().' active rack '.($racks->count() === 1 ? 'slot' : 'slots') : 'Standby mode (rack table pending migration)' }}
                    </p>
                </div>
                <span class="liquid-pill glass-pill inline-flex h-7 items-center rounded-full px-3 font-mono text-[11px] font-semibold text-ink">
                    {{ $hasRacksTable ? $racks->count() . ' Active Slots' : '6 Standby Slots' }}
                </span>
            </div>

            <div class="space-y-3">
                @foreach ($racks as $rack)
                    @php
                        $pct = (int) ($rack['percentage'] ?? 0);
                        $pctClass = match (true) {
                            $pct >= 100 => 'text-danger',
                            $pct > 80 => 'text-warning-ink',
                            $pct === 0 => 'text-muted',
                            default => 'text-ink',
                        };
                        $fillClass = match (true) {
                            $pct >= 100 => 'bg-danger',
                            $pct > 80 => 'bg-warning',
                            default => 'bg-ink',
                        };
                    @endphp
                    <div
                        class="grid grid-cols-[54px_1fr_40px] items-center gap-3"
                        title="{{ $rack['rack_code'] }}: {{ $rack['current_load_kg'] }} / {{ $rack['max_capacity_kg'] }} Kg"
                    >
                        <span class="font-mono text-[11px] font-bold text-muted">
                            {{ $rack['rack_code'] }}
                        </span>

                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-ink/8">
                            @if ($pct > 0)
                                <div
                                    class="animate-bar-x {{ $fillClass }} h-full rounded-full"
                                    style="--bar-index: {{ $loop->index + 1 }}; width: {{ $pct }}%"
                                ></div>
                            @endif
                        </div>

                        <span class="{{ $pctClass }} text-right font-mono text-[11px] font-semibold">
                            {{ $pct }}%
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Row 2b: Sales Overview Chart (Weekly / Monthly) --}}
    <section
        class="liquid-card glass-surface animate-glass-in delay-2 rounded-[24px] p-5"
        aria-label="Sales Overview"
        data-sales-chart
        data-initial-period="{{ $activeChartPeriod }}"
    >
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-bold tracking-tight text-ink">Sales Overview</h2>
                <p class="mt-0.5 text-xs text-muted">
                    Paid revenue &amp; total billed sales transactions sorted by week or month.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @foreach (['week', 'month'] as $periodKey)
                    @php $summary = $salesChartData[$periodKey] ?? []; @endphp
                    <div
                        data-sales-summary="{{ $periodKey }}"
                        class="{{ $activeChartPeriod === $periodKey ? 'flex' : 'hidden' }} flex-wrap items-center gap-2"
                    >
                        <span class="liquid-pill glass-pill inline-flex h-8 items-center rounded-full px-3 font-mono text-[11px] font-semibold text-ink">
                            Paid: Rp {{ number_format((float) ($summary['total_paid_revenue'] ?? 0), 0, ',', '.') }}
                        </span>
                        <span class="liquid-pill glass-pill inline-flex h-8 items-center rounded-full px-3 font-mono text-[11px] font-semibold text-muted">
                            {{ (int) ($summary['total_transactions'] ?? 0) }} tx
                        </span>
                    </div>
                @endforeach

                <div
                    class="segmented-track"
                    data-sales-switcher
                    role="group"
                    aria-label="Sort sales chart by week or month"
                >
                    <span class="segmented-indicator" aria-hidden="true"></span>
                    <button
                        type="button"
                        data-period-target="week"
                        aria-pressed="{{ $activeChartPeriod === 'week' ? 'true' : 'false' }}"
                        class="segmented-btn cursor-pointer"
                    >
                        <span>Weekly</span>
                    </button>
                    <button
                        type="button"
                        data-period-target="month"
                        aria-pressed="{{ $activeChartPeriod === 'month' ? 'true' : 'false' }}"
                        class="segmented-btn cursor-pointer"
                    >
                        <span>Monthly</span>
                    </button>
                </div>
            </div>
        </div>

        @foreach (['week' => 'Last 8 weeks', 'month' => 'Last 6 months'] as $periodKey => $periodCaption)
            @php
                $dataset = $salesChartData[$periodKey] ?? ['points' => [], 'total_transactions' => 0, 'total_billed' => 0, 'total_paid_revenue' => 0];
                $points = $dataset['points'] ?? [];
            @endphp
            <div data-sales-panel="{{ $periodKey }}" class="{{ $activeChartPeriod === $periodKey ? '' : 'hidden' }}">
                @if (($dataset['total_transactions'] ?? 0) === 0)
                    <div class="liquid-inset rounded-2xl px-6 py-10 text-center">
                        <p class="text-sm font-semibold text-ink">No sales transactions recorded in the {{ strtolower($periodCaption) }}.</p>
                        <p class="mt-1 text-xs text-muted">Create a laundry receipt to see revenue bars appear here.</p>
                    </div>
                @else
                    <div class="liquid-inset rounded-2xl p-4">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-[11px] text-muted">
                            <span class="font-mono font-semibold uppercase tracking-wider">{{ $periodCaption }}</span>
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-2.5 w-2.5 rounded-sm bg-ink"></span>
                                    <span>Paid Revenue</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-2.5 w-2.5 rounded-sm bg-ink/25"></span>
                                    <span>Total Billed</span>
                                </span>
                            </div>
                        </div>

                        <div
                            class="grid items-end gap-2 sm:gap-3"
                            style="grid-template-columns: repeat({{ max(1, count($points)) }}, minmax(0, 1fr));"
                        >
                            @foreach ($points as $point)
                                @php
                                    $paidPct = (int) ($point['paid_pct'] ?? 0);
                                    $billedPct = (int) ($point['billed_pct'] ?? 0);
                                    $tooltipText = sprintf(
                                        '%s · %d tx · Paid Rp %s · Billed Rp %s',
                                        $point['range_label'] ?? $point['label'],
                                        (int) ($point['transactions'] ?? 0),
                                        number_format((float) ($point['paid_revenue'] ?? 0), 0, ',', '.'),
                                        number_format((float) ($point['total_billed'] ?? 0), 0, ',', '.')
                                    );
                                @endphp
                                <div
                                    class="group flex flex-col items-center gap-1.5"
                                    title="{{ $tooltipText }}"
                                    data-sales-bar-range="{{ $point['range_label'] ?? $point['label'] }}"
                                    data-sales-bar-detail="{{ $tooltipText }}"
                                >
                                    <span class="hidden font-mono text-[10px] font-semibold text-ink sm:inline">
                                        {{ (int) ($point['transactions'] ?? 0) > 0 ? (int) $point['transactions'].' tx' : '' }}
                                    </span>
                                    <div class="flex h-36 w-full max-w-[54px] items-end justify-center gap-1 rounded-xl bg-ink/[0.04] px-1 pt-2">
                                        @if ($billedPct > 0)
                                            <div
                                                class="w-1/2 rounded-t-md bg-ink/25 transition-all duration-300 group-hover:bg-ink/40"
                                                style="height: {{ $billedPct }}%"
                                            ></div>
                                        @endif
                                        @if ($paidPct > 0)
                                            <div
                                                class="w-1/2 rounded-t-md bg-ink transition-all duration-300 group-hover:opacity-85"
                                                style="height: {{ $paidPct }}%"
                                            ></div>
                                        @endif
                                    </div>
                                    <span class="truncate font-mono text-[10px] font-medium text-muted">
                                        {{ $point['label'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-ink/8 pt-2.5 text-[11px] text-muted">
                            <span data-sales-readout class="font-mono">Hover or tap any bar for exact figures.</span>
                            <span class="font-mono font-semibold text-ink">
                                Total Billed: Rp {{ number_format((float) ($dataset['total_billed'] ?? 0), 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </section>

    {{-- Row 3: Fluid Workspace — Segmented View Switcher (List | Board) + Cascade + Dark Hover Tooltip --}}
    <section class="liquid-card glass-surface animate-glass-in delay-3 rounded-[24px] p-5" aria-label="Laundry Workspace">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold tracking-tight text-ink">
                    Laundry Workspace
                </h2>
                <p class="mt-0.5 text-xs text-muted">
                    @if ($search !== '')
                        Search results for "<span class="font-mono font-semibold text-ink">{{ $search }}</span>"
                    @else
                        Active receipts and recent pickups with tracking codes and rack positions.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($search !== '')
                    <a href="{{ route('dashboard') }}" class="btn-glass liquid-pill h-9 px-3.5 text-xs">
                        Reset Filter
                    </a>
                @endif

                <span class="liquid-pill glass-pill inline-flex h-9 items-center rounded-full px-3.5 font-mono text-[11px] font-medium text-muted">
                    <span data-view-count="list">{{ $activeItems->count() }} items shown</span>
                    <span data-view-count="board" class="hidden">{{ $boardItemsCount }} items shown</span>
                </span>

                {{-- Segmented View Switcher (List | Board — NO Timeline) --}}
                <div
                    class="segmented-track"
                    data-segmented-switcher
                    data-storage-key="rakboim_workspace_view"
                    role="group"
                    aria-label="Switch between List and Board view"
                >
                    <span class="segmented-indicator" aria-hidden="true"></span>
                    <button type="button" data-view-target="list" aria-pressed="true" class="segmented-btn cursor-pointer">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round">
                            <line x1="8" y1="6" x2="21" y2="6" />
                            <line x1="8" y1="12" x2="21" y2="12" />
                            <line x1="8" y1="18" x2="21" y2="18" />
                            <line x1="3" y1="6" x2="3.01" y2="6" />
                            <line x1="3" y1="12" x2="3.01" y2="12" />
                            <line x1="3" y1="18" x2="3.01" y2="18" />
                        </svg>
                        <span>List</span>
                    </button>
                    <button type="button" data-view-target="board" aria-pressed="false" class="segmented-btn cursor-pointer">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="18" rx="1.5" />
                            <rect x="14" y="3" width="7" height="12" rx="1.5" />
                        </svg>
                        <span>Board</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Mode List --}}
        <div data-view-panel="list">
            @if ($activeItems->isEmpty())
                <div class="liquid-inset rounded-2xl px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-ink">
                        {{ $hasLaundryTable ? 'No active laundry matches your filter.' : 'Laundry transactions are not yet available.' }}
                    </p>
                    <p class="mt-1 text-xs text-muted">
                        {{ $hasLaundryTable ? 'Add a new receipt or adjust your search query.' : 'Dashboard is operating in defensive standby mode awaiting warehouse table migration.' }}
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table role="table" class="responsive-table w-full min-w-[720px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-ink/10 text-[11px] font-semibold tracking-wider text-muted uppercase">
                                <th class="whitespace-nowrap px-3 py-3">Receipt No.</th>
                                <th class="whitespace-nowrap px-3 py-3">Customer &amp; Tracking Code</th>
                                <th class="whitespace-nowrap px-3 py-3">Services</th>
                                <th class="whitespace-nowrap px-3 py-3">Weight / Qty</th>
                                <th class="whitespace-nowrap px-3 py-3">Rack Code</th>
                                <th class="whitespace-nowrap px-3 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink/8">
                            @foreach ($activeItems as $item)
                                <tr
                                    data-hover-tooltip
                                    data-tip-tracking="{{ $item['tracking_code'] }}"
                                    data-tip-rack="{{ $item['rack_code'] }}"
                                    data-tip-payment="{{ $item['payment_label'] ?? '' }}"
                                    data-tip-status="{{ $item['status_label'] }}"
                                    data-tip-nota="{{ $item['nota_code'] }}"
                                    @if (! empty($item['detail_url'])) data-tip-url="{{ $item['detail_url'] }}" @endif
                                    style="--stagger-index: {{ $loop->index }}"
                                    class="cascade-item cursor-pointer transition hover:bg-white/65 focus:bg-white/65 focus:outline-none"
                                >
                                    <td data-label="Receipt" class="whitespace-nowrap px-3 py-3.5 font-mono font-bold text-ink">
                                        @if (! empty($item['detail_url']))
                                            <a href="{{ $item['detail_url'] }}" class="receipt-link underline underline-offset-4">{{ $item['nota_code'] }}</a>
                                        @else
                                            {{ $item['nota_code'] }}
                                        @endif
                                    </td>
                                    <td data-label="Customer & Tracking" class="px-3 py-3.5">
                                        <div class="font-semibold text-ink">{{ $item['customer_name'] }}</div>
                                        <div class="mt-0.5 font-mono text-[11px] text-muted">
                                            {{ $item['tracking_code'] }}
                                        </div>
                                    </td>
                                    <td data-label="Services" class="px-3 py-3.5 text-[#4B4B50]">
                                        {{ $item['service_name'] }}
                                    </td>
                                    <td data-label="Weight / Qty" class="whitespace-nowrap px-3 py-3.5 font-mono font-medium text-ink">
                                        {{ $item['weight_label'] }}
                                    </td>
                                    <td data-label="Rack" class="px-3 py-3.5">
                                        <span class="liquid-pill glass-pill inline-flex rounded-lg px-2.5 py-1 font-mono text-[11px] font-bold text-ink">
                                            {{ $item['rack_code'] }}
                                        </span>
                                    </td>
                                    <td data-label="Status" class="px-3 py-3.5">
                                        <span class="status-pill liquid-pill">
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
        </div>

        {{-- Mode Board: 3 Operational Status Columns (Processing, Ready for Pickup, Picked Up) --}}
        <div data-view-panel="board" class="hidden">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                @foreach ($boardCols as $col)
                    <div class="liquid-card glass-surface flex flex-col rounded-2xl p-3.5">
                        <div class="mb-3 flex items-center justify-between gap-2 px-1">
                            <span class="inline-flex items-center gap-2 text-xs font-bold text-ink">
                                <span class="status-dot {{ $col['dot'] }}"></span>
                                <span>{{ $col['label'] }}</span>
                            </span>
                            <span class="liquid-pill glass-pill rounded-full px-2.5 py-0.5 font-mono text-[10px] font-bold text-ink">
                                {{ $col['items']->count() }}
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col gap-2.5">
                            @forelse ($col['items'] as $card)
                                <article
                                    data-hover-tooltip
                                    data-tip-tracking="{{ $card['tracking_code'] }}"
                                    data-tip-rack="{{ $card['rack_code'] }}"
                                    data-tip-payment="{{ $card['payment_label'] ?? '' }}"
                                    data-tip-status="{{ $card['status_label'] }}"
                                    data-tip-nota="{{ $card['nota_code'] }}"
                                    @if (! empty($card['detail_url'])) data-tip-url="{{ $card['detail_url'] }}" @endif
                                    style="--stagger-index: {{ $loop->index }}"
                                    class="liquid-card glass-surface glass-card-hover cascade-item cursor-pointer rounded-2xl p-3.5 focus:outline-none"
                                >
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-mono text-[11px] font-bold text-ink">
                                            @if (! empty($card['detail_url']))
                                                <a href="{{ $card['detail_url'] }}" class="receipt-link underline underline-offset-4">{{ $card['nota_code'] }}</a>
                                            @else
                                                {{ $card['nota_code'] }}
                                            @endif
                                        </span>
                                        <span class="rounded-md bg-ink/[0.06] px-2 py-0.5 font-mono text-[10px] font-bold text-ink">
                                            {{ $card['rack_code'] }}
                                        </span>
                                    </div>

                                    <p class="mt-1.5 text-xs font-semibold text-ink">
                                        {{ $card['customer_name'] }}
                                    </p>
                                    <p class="mt-0.5 truncate font-mono text-[10px] text-muted">
                                        {{ $card['tracking_code'] }} &middot; {{ $card['service_name'] }}
                                    </p>

                                    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-ink/6 pt-1.5">
                                        <span class="font-mono text-[10px] font-bold text-ink">
                                            {{ $card['weight_label'] }}
                                        </span>
                                        <span class="status-pill liquid-pill py-0.5 text-[10px]">
                                            <span class="status-dot {{ $card['status_tone'] === 'success' ? 'dot-success' : 'dot-warning' }}"></span>
                                            <span>{{ $card['status_label'] }}</span>
                                        </span>
                                    </div>
                                </article>
                            @empty
                                <div class="flex flex-1 min-h-[84px] items-center justify-center rounded-xl border border-dashed border-ink/14 bg-white/35 px-3 py-5 text-center text-[11px] text-muted">
                                    No receipts in {{ $col['label'] }}.
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
