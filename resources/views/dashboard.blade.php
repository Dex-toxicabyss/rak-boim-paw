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
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Primary Operational KPIs">
        <article class="liquid-card glass-surface glass-kpi-primary glass-card-hover animate-glass-in flex flex-col justify-between rounded-[24px] p-4 xl:p-5">
            <span class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-muted uppercase">
                <span class="status-dot dot-obsidian shrink-0" aria-hidden="true"></span>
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

        <article class="liquid-card glass-surface glass-card-hover animate-glass-in delay-1 flex flex-col justify-between rounded-[24px] p-4 xl:p-5">
            <span class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-muted uppercase">
                <span class="status-dot dot-warning shrink-0" aria-hidden="true"></span>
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
                <span class="liquid-pill glass-pill inline-flex h-7 shrink-0 items-center whitespace-nowrap rounded-full px-3 font-mono text-[11px] font-semibold text-ink">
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

    {{-- Row 2b: Sales Overview Chart (Weekly / Monthly · Revenue / Orders · Bars / Trend) --}}
    @php
        $isOwnerView = isset($user) && $user->isPemilik();
        $salesFallback = [
            'points' => [],
            'total_paid_revenue' => 0,
            'total_billed' => 0,
            'unpaid_amount' => 0,
            'collection_rate' => 0,
            'order_paid_rate' => 0,
            'avg_paid_revenue' => 0,
            'avg_transactions' => 0,
            'peak_label' => '—',
            'peak_revenue' => 0,
            'peak_tx_label' => '—',
            'peak_transactions' => 0,
            'growth_direction' => 'flat',
            'growth_label' => 'Flat',
            'tx_growth_direction' => 'flat',
            'tx_growth_label' => 'Flat',
            'total_transactions' => 0,
            'paid_count' => 0,
            'unpaid_count' => 0,
            'y_ticks' => [],
            'tx_ticks' => [],
            'nice_max_revenue' => 100000,
            'nice_max_tx' => 4,
        ];
        $initialSales = $salesChartData[$activeChartPeriod] ?? $salesFallback;
        $initialGrowthDir = $initialSales['growth_direction'] ?? 'flat';
        $deltaTone = static fn (string $dir): string => match ($dir) {
            'up', 'new' => 'text-success bg-success/10 border-success/20',
            'down' => 'text-danger bg-danger/10 border-danger/20',
            default => 'text-muted bg-ink/5 border-ink/10',
        };
    @endphp
    <section
        class="liquid-card glass-surface animate-glass-in delay-2 rounded-[24px] p-5"
        aria-label="Sales Overview"
        data-sales-chart
        data-initial-period="{{ $activeChartPeriod }}"
        data-chart-payload="{{ json_encode([
            'week' => [
                'revenue' => [
                    'primary_label' => 'Collected',
                    'primary_value' => 'Rp '.number_format((float) (($salesChartData['week'] ?? $salesFallback)['total_paid_revenue'] ?? 0), 0, ',', '.'),
                    'delta_label' => ($salesChartData['week'] ?? $salesFallback)['growth_label'] ?? 'Flat',
                    'delta_dir' => ($salesChartData['week'] ?? $salesFallback)['growth_direction'] ?? 'flat',
                    'secondary_label' => 'Outstanding',
                    'secondary_value' => 'Rp '.number_format((float) (($salesChartData['week'] ?? $salesFallback)['unpaid_amount'] ?? 0), 0, ',', '.'),
                    'rate' => (int) (($salesChartData['week'] ?? $salesFallback)['collection_rate'] ?? 0),
                    'rate_label' => (int) (($salesChartData['week'] ?? $salesFallback)['collection_rate'] ?? 0).'% collected',
                    'avg_label' => 'Avg / Week',
                    'avg_value' => 'Rp '.number_format((float) (($salesChartData['week'] ?? $salesFallback)['avg_paid_revenue'] ?? 0), 0, ',', '.'),
                    'avg_sub' => (int) (($salesChartData['week'] ?? $salesFallback)['total_transactions'] ?? 0).' total tx',
                    'peak_label' => 'Peak Week',
                    'peak_value' => ($salesChartData['week'] ?? $salesFallback)['peak_label'] ?? '—',
                    'peak_sub' => 'Rp '.number_format((float) (($salesChartData['week'] ?? $salesFallback)['peak_revenue'] ?? 0), 0, ',', '.'),
                    'legend_primary' => 'Paid Revenue',
                    'legend_secondary' => 'Total Billed',
                    'footer_totals' => 'Paid: Rp '.number_format((float) (($salesChartData['week'] ?? $salesFallback)['total_paid_revenue'] ?? 0), 0, ',', '.').' · Billed: Rp '.number_format((float) (($salesChartData['week'] ?? $salesFallback)['total_billed'] ?? 0), 0, ',', '.').' · '.(int) (($salesChartData['week'] ?? $salesFallback)['collection_rate'] ?? 0).'% collected',
                ],
                'orders' => [
                    'primary_label' => 'Paid Orders',
                    'primary_value' => (int) (($salesChartData['week'] ?? $salesFallback)['paid_count'] ?? 0).' paid',
                    'delta_label' => ($salesChartData['week'] ?? $salesFallback)['tx_growth_label'] ?? 'Flat',
                    'delta_dir' => ($salesChartData['week'] ?? $salesFallback)['tx_growth_direction'] ?? 'flat',
                    'secondary_label' => 'Unpaid Orders',
                    'secondary_value' => (int) (($salesChartData['week'] ?? $salesFallback)['unpaid_count'] ?? 0).' pending',
                    'rate' => (int) (($salesChartData['week'] ?? $salesFallback)['order_paid_rate'] ?? 0),
                    'rate_label' => (int) (($salesChartData['week'] ?? $salesFallback)['order_paid_rate'] ?? 0).'% settled',
                    'avg_label' => 'Avg / Week',
                    'avg_value' => number_format((float) (($salesChartData['week'] ?? $salesFallback)['avg_transactions'] ?? 0), 1).' tx',
                    'avg_sub' => (int) (($salesChartData['week'] ?? $salesFallback)['total_transactions'] ?? 0).' total orders',
                    'peak_label' => 'Peak Week',
                    'peak_value' => ($salesChartData['week'] ?? $salesFallback)['peak_tx_label'] ?? '—',
                    'peak_sub' => (int) (($salesChartData['week'] ?? $salesFallback)['peak_transactions'] ?? 0).' orders',
                    'legend_primary' => 'Paid Orders',
                    'legend_secondary' => 'Total Orders',
                    'footer_totals' => 'Paid: '.(int) (($salesChartData['week'] ?? $salesFallback)['paid_count'] ?? 0).' · Unpaid: '.(int) (($salesChartData['week'] ?? $salesFallback)['unpaid_count'] ?? 0).' · '.(int) (($salesChartData['week'] ?? $salesFallback)['order_paid_rate'] ?? 0).'% settled',
                ],
            ],
            'month' => [
                'revenue' => [
                    'primary_label' => 'Collected',
                    'primary_value' => 'Rp '.number_format((float) (($salesChartData['month'] ?? $salesFallback)['total_paid_revenue'] ?? 0), 0, ',', '.'),
                    'delta_label' => ($salesChartData['month'] ?? $salesFallback)['growth_label'] ?? 'Flat',
                    'delta_dir' => ($salesChartData['month'] ?? $salesFallback)['growth_direction'] ?? 'flat',
                    'secondary_label' => 'Outstanding',
                    'secondary_value' => 'Rp '.number_format((float) (($salesChartData['month'] ?? $salesFallback)['unpaid_amount'] ?? 0), 0, ',', '.'),
                    'rate' => (int) (($salesChartData['month'] ?? $salesFallback)['collection_rate'] ?? 0),
                    'rate_label' => (int) (($salesChartData['month'] ?? $salesFallback)['collection_rate'] ?? 0).'% collected',
                    'avg_label' => 'Avg / Month',
                    'avg_value' => 'Rp '.number_format((float) (($salesChartData['month'] ?? $salesFallback)['avg_paid_revenue'] ?? 0), 0, ',', '.'),
                    'avg_sub' => (int) (($salesChartData['month'] ?? $salesFallback)['total_transactions'] ?? 0).' total tx',
                    'peak_label' => 'Peak Month',
                    'peak_value' => ($salesChartData['month'] ?? $salesFallback)['peak_label'] ?? '—',
                    'peak_sub' => 'Rp '.number_format((float) (($salesChartData['month'] ?? $salesFallback)['peak_revenue'] ?? 0), 0, ',', '.'),
                    'legend_primary' => 'Paid Revenue',
                    'legend_secondary' => 'Total Billed',
                    'footer_totals' => 'Paid: Rp '.number_format((float) (($salesChartData['month'] ?? $salesFallback)['total_paid_revenue'] ?? 0), 0, ',', '.').' · Billed: Rp '.number_format((float) (($salesChartData['month'] ?? $salesFallback)['total_billed'] ?? 0), 0, ',', '.').' · '.(int) (($salesChartData['month'] ?? $salesFallback)['collection_rate'] ?? 0).'% collected',
                ],
                'orders' => [
                    'primary_label' => 'Paid Orders',
                    'primary_value' => (int) (($salesChartData['month'] ?? $salesFallback)['paid_count'] ?? 0).' paid',
                    'delta_label' => ($salesChartData['month'] ?? $salesFallback)['tx_growth_label'] ?? 'Flat',
                    'delta_dir' => ($salesChartData['month'] ?? $salesFallback)['tx_growth_direction'] ?? 'flat',
                    'secondary_label' => 'Unpaid Orders',
                    'secondary_value' => (int) (($salesChartData['month'] ?? $salesFallback)['unpaid_count'] ?? 0).' pending',
                    'rate' => (int) (($salesChartData['month'] ?? $salesFallback)['order_paid_rate'] ?? 0),
                    'rate_label' => (int) (($salesChartData['month'] ?? $salesFallback)['order_paid_rate'] ?? 0).'% settled',
                    'avg_label' => 'Avg / Month',
                    'avg_value' => number_format((float) (($salesChartData['month'] ?? $salesFallback)['avg_transactions'] ?? 0), 1).' tx',
                    'avg_sub' => (int) (($salesChartData['month'] ?? $salesFallback)['total_transactions'] ?? 0).' total orders',
                    'peak_label' => 'Peak Month',
                    'peak_value' => ($salesChartData['month'] ?? $salesFallback)['peak_tx_label'] ?? '—',
                    'peak_sub' => (int) (($salesChartData['month'] ?? $salesFallback)['peak_transactions'] ?? 0).' orders',
                    'legend_primary' => 'Paid Orders',
                    'legend_secondary' => 'Total Orders',
                    'footer_totals' => 'Paid: '.(int) (($salesChartData['month'] ?? $salesFallback)['paid_count'] ?? 0).' · Unpaid: '.(int) (($salesChartData['month'] ?? $salesFallback)['unpaid_count'] ?? 0).' · '.(int) (($salesChartData['month'] ?? $salesFallback)['order_paid_rate'] ?? 0).'% settled',
                ],
            ],
        ]) }}"
    >
        {{-- Header & Controls --}}
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-bold tracking-tight text-ink">Sales Overview</h2>
                <p class="mt-0.5 text-xs text-muted">
                    Collected revenue, billed totals &amp; order velocity sorted by week or month.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Metric Switcher: Revenue | Orders --}}
                <div
                    class="segmented-track"
                    data-sales-metric-switcher
                    role="group"
                    aria-label="Switch chart metric between Revenue and Orders"
                >
                    <span class="segmented-indicator" aria-hidden="true"></span>
                    <button
                        type="button"
                        data-metric-target="revenue"
                        aria-pressed="true"
                        class="segmented-btn cursor-pointer"
                    >
                        <span>Revenue</span>
                    </button>
                    <button
                        type="button"
                        data-metric-target="orders"
                        aria-pressed="false"
                        class="segmented-btn cursor-pointer"
                    >
                        <span>Orders</span>
                    </button>
                </div>

                {{-- Chart Style Switcher: Bars | Trend --}}
                <div
                    class="segmented-track"
                    data-sales-style-switcher
                    role="group"
                    aria-label="Switch chart style between Bars and Trend"
                >
                    <span class="segmented-indicator" aria-hidden="true"></span>
                    <button
                        type="button"
                        data-style-target="bars"
                        aria-pressed="true"
                        class="segmented-btn cursor-pointer"
                        title="Bars view"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <line x1="6" y1="20" x2="6" y2="12" />
                            <line x1="12" y1="20" x2="12" y2="6" />
                            <line x1="18" y1="20" x2="18" y2="10" />
                        </svg>
                        <span>Bars</span>
                    </button>
                    <button
                        type="button"
                        data-style-target="trend"
                        aria-pressed="false"
                        class="segmented-btn cursor-pointer"
                        title="Trend view"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 17 9 11 13 15 21 7" />
                        </svg>
                        <span>Trend</span>
                    </button>
                </div>

                {{-- Period Switcher: Weekly | Monthly --}}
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

        {{-- 4-Stat Summary Strip (animated with transitions.dev softSwap) --}}
        <div class="mb-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-4">
            <div class="liquid-inset flex min-w-0 flex-col justify-between rounded-2xl px-3.5 py-3">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-muted" data-kpi="primary_label">Collected</span>
                <p class="mt-1.5 font-mono text-lg font-bold tracking-tight text-ink">
                    <span class="t-text-soft" data-kpi="primary_value">Rp {{ number_format((float) ($initialSales['total_paid_revenue'] ?? 0), 0, ',', '.') }}</span>
                </p>
                <div class="mt-2">
                    <span
                        data-kpi="delta_badge"
                        class="inline-flex max-w-full items-center whitespace-nowrap rounded-full border px-2.5 py-0.5 text-xs font-semibold leading-tight {{ $deltaTone($initialGrowthDir) }}"
                        style="font-size: 0.72rem;"
                    >
                        <span class="truncate" data-kpi="delta_label">{{ $initialSales['growth_label'] ?? 'Flat' }}</span>
                    </span>
                </div>
            </div>

            <div class="liquid-inset flex min-w-0 flex-col justify-between rounded-2xl px-3.5 py-3">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-muted" data-kpi="secondary_label">Outstanding</span>
                <p class="mt-1.5 font-mono text-lg font-bold tracking-tight text-ink">
                    <span class="t-text-soft" data-kpi="secondary_value">Rp {{ number_format((float) ($initialSales['unpaid_amount'] ?? 0), 0, ',', '.') }}</span>
                </p>
                <div class="mt-2">
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-ink/8" aria-hidden="true">
                        <div
                            data-kpi-bar="rate"
                            class="h-full rounded-full bg-ink transition-[width] duration-400 ease-[cubic-bezier(0.22,1,0.36,1)]"
                            style="width: {{ (int) ($initialSales['collection_rate'] ?? 0) }}%"
                        ></div>
                    </div>
                    <span class="mt-1 block font-mono text-[10px] font-semibold text-muted" style="font-size: 0.72rem;" data-kpi="rate_label">{{ (int) ($initialSales['collection_rate'] ?? 0) }}% collected</span>
                </div>
            </div>

            <div class="liquid-inset flex min-w-0 flex-col justify-between rounded-2xl px-3.5 py-3">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-muted" data-kpi="avg_label">
                    {{ $activeChartPeriod === 'month' ? 'Avg / Month' : 'Avg / Week' }}
                </span>
                <p class="mt-1.5 font-mono text-lg font-bold tracking-tight text-ink">
                    <span class="t-text-soft" data-kpi="avg_value">Rp {{ number_format((float) ($initialSales['avg_paid_revenue'] ?? 0), 0, ',', '.') }}</span>
                </p>
                <span class="mt-2 block font-mono text-[11px] text-muted" data-kpi="avg_sub">
                    {{ (int) ($initialSales['total_transactions'] ?? 0) }} total tx
                </span>
            </div>

            <div class="liquid-inset flex min-w-0 flex-col justify-between rounded-2xl px-3.5 py-3">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-muted" data-kpi="peak_label">
                    {{ $activeChartPeriod === 'month' ? 'Peak Month' : 'Peak Week' }}
                </span>
                <p class="mt-1.5 font-mono text-lg font-bold tracking-tight text-ink">
                    <span class="t-text-soft" data-kpi="peak_value">{{ $initialSales['peak_label'] ?? '—' }}</span>
                </p>
                <span class="mt-2 block font-mono text-[11px] text-muted" data-kpi="peak_sub">
                    Rp {{ number_format((float) ($initialSales['peak_revenue'] ?? 0), 0, ',', '.') }}
                </span>
            </div>
        </div>

        {{-- Chart Stage --}}
        @foreach (['week' => 'Last 8 weeks', 'month' => 'Last 6 months'] as $periodKey => $periodCaption)
            @php
                $dataset = $salesChartData[$periodKey] ?? $salesFallback;
            @endphp
            <div data-sales-panel="{{ $periodKey }}" class="{{ $activeChartPeriod === $periodKey ? '' : 'hidden' }}">
                @if (($dataset['total_transactions'] ?? 0) === 0)
                    <div class="liquid-inset rounded-2xl px-6 py-12 text-center">
                        <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-2xl bg-ink/6 text-muted" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                                <line x1="6" y1="20" x2="6" y2="14" />
                                <line x1="12" y1="20" x2="12" y2="8" />
                                <line x1="18" y1="20" x2="18" y2="11" />
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-ink">No sales transactions recorded in the {{ strtolower($periodCaption) }}.</p>
                        <p class="mt-1 text-xs text-muted">Create a laundry receipt to see revenue bars and trends appear here.</p>
                    </div>
                @else
                    <div class="liquid-inset rounded-2xl p-4 sm:p-5">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-[11px] text-muted">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-semibold uppercase tracking-wider text-ink">{{ $periodCaption }}</span>
                                @if ($isOwnerView)
                                    <span class="hidden text-muted sm:inline">· Click any period to open Reports</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-3.5">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-2.5 w-2.5 rounded-sm bg-ink"></span>
                                    <span data-sales-legend="primary">Paid Revenue</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-2.5 w-2.5 rounded-sm border border-ink/20 bg-ink/18"></span>
                                    <span data-sales-legend="secondary">Total Billed</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="inline-block h-0 w-3.5 border-t border-dashed border-ink/50"></span>
                                    <span>Average</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-1.5 w-1.5 rounded-full bg-ink"></span>
                                    <span>Peak</span>
                                </span>
                            </div>
                        </div>

                        <div data-sales-metric-layer="revenue">
                            @include('dashboard._sales-chart-svg', [
                                'periodKey' => $periodKey,
                                'periodCaption' => $periodCaption,
                                'dataset' => $dataset,
                                'metric' => 'revenue',
                                'isOwner' => $isOwnerView,
                                'activeChartStyle' => 'bars',
                            ])
                        </div>
                        <div data-sales-metric-layer="orders" class="hidden">
                            @include('dashboard._sales-chart-svg', [
                                'periodKey' => $periodKey,
                                'periodCaption' => $periodCaption,
                                'dataset' => $dataset,
                                'metric' => 'orders',
                                'isOwner' => $isOwnerView,
                                'activeChartStyle' => 'bars',
                            ])
                        </div>

                        <div class="mt-3 flex flex-wrap items-center justify-between gap-x-6 gap-y-2 border-t border-ink/8 pt-3 text-[11px] text-muted">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                                <span data-sales-readout class="font-mono">Hover or tap any period for exact breakdown.</span>
                                @if ($isOwnerView && \Illuminate\Support\Facades\Route::has('reports.index'))
                                    <a
                                        href="{{ route('reports.index') }}"
                                        class="t-arrow-nudge inline-flex shrink-0 items-center gap-1 whitespace-nowrap font-semibold text-ink hover:underline"
                                    >
                                        <span>Open Sales Report</span>
                                        <span class="t-arrow-icon" aria-hidden="true">→</span>
                                    </a>
                                @endif
                            </div>
                            <span class="font-mono font-semibold text-ink" data-sales-footer-totals>
                                Paid: Rp {{ number_format((float) ($dataset['total_paid_revenue'] ?? 0), 0, ',', '.') }} · Billed: Rp {{ number_format((float) ($dataset['total_billed'] ?? 0), 0, ',', '.') }} · {{ (int) ($dataset['collection_rate'] ?? 0) }}% collected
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
                    <table role="table" class="responsive-table w-full min-w-[780px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-ink/10 text-[11px] font-semibold tracking-wider text-muted uppercase">
                                <th class="whitespace-nowrap px-3 py-3">Receipt No.</th>
                                <th class="whitespace-nowrap px-3 py-3">Customer &amp; Tracking Code</th>
                                <th class="whitespace-nowrap px-3 py-3">Services</th>
                                <th class="whitespace-nowrap px-3 py-3">Weight / Qty</th>
                                <th class="whitespace-nowrap px-3 py-3">Rack Code</th>
                                <th class="whitespace-nowrap px-3 py-3">Payment</th>
                                <th class="whitespace-nowrap px-3 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink/8">
                            @foreach ($activeItems as $item)
                                @php
                                    $itemStatusLabel = (string) ($item['status_label'] ?? '');
                                    $itemStatusDot = match ($itemStatusLabel) {
                                        'Picked Up' => 'dot-success',
                                        'Ready for Pickup' => 'dot-warning',
                                        default => 'dot-obsidian',
                                    };
                                    $itemPaymentLabel = (string) ($item['payment_label'] ?? 'Unpaid');
                                    $itemIsPaid = strcasecmp($itemPaymentLabel, 'Paid') === 0 || str_starts_with(strtolower($itemPaymentLabel), 'paid');
                                @endphp
                                <tr
                                    data-hover-tooltip
                                    data-tip-tracking="{{ $item['tracking_code'] }}"
                                    data-tip-rack="{{ $item['rack_code'] }}"
                                    data-tip-payment="{{ $itemPaymentLabel }}"
                                    data-tip-status="{{ $itemStatusLabel }}"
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
                                    <td data-label="Services" class="px-3 py-3.5 text-muted">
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
                                    <td data-label="Payment" class="whitespace-nowrap px-3 py-3.5">
                                        <span class="status-pill liquid-pill">
                                            <span class="status-dot {{ $itemIsPaid ? 'dot-success' : 'dot-warning' }}" aria-hidden="true"></span>
                                            <span>{{ $itemPaymentLabel }}</span>
                                        </span>
                                    </td>
                                    <td data-label="Status" class="px-3 py-3.5">
                                        <span class="status-pill liquid-pill">
                                            <span class="status-dot {{ $itemStatusDot }}" aria-hidden="true"></span>
                                            <span>{{ $itemStatusLabel }}</span>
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
                                    <p class="mt-0.5 line-clamp-2 font-mono text-[10px] text-muted">
                                        {{ $card['tracking_code'] }} &middot; {{ $card['service_name'] }}
                                    </p>

                                    @php
                                        $cardPayLabel = (string) ($card['payment_label'] ?? 'Unpaid');
                                        $cardIsPaid = str_starts_with(strtolower($cardPayLabel), 'paid');
                                        $cardStatusLabel = (string) ($card['status_label'] ?? '');
                                        $cardStatusDot = match ($cardStatusLabel) {
                                            'Picked Up' => 'dot-success',
                                            'Ready for Pickup' => 'dot-warning',
                                            default => 'dot-obsidian',
                                        };
                                    @endphp
                                    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-ink/6 pt-1.5">
                                        <span class="inline-flex items-center gap-1.5 font-mono text-[10px] font-bold text-ink">
                                            <span>{{ $card['weight_label'] }}</span>
                                            <span class="text-muted">&middot;</span>
                                            <span class="inline-flex items-center gap-1 font-sans text-[11px] font-medium text-muted">
                                                <span class="status-dot {{ $cardIsPaid ? 'dot-success' : 'dot-warning' }}" aria-hidden="true"></span>
                                                <span>{{ $cardPayLabel }}</span>
                                            </span>
                                        </span>
                                        <span class="status-pill liquid-pill py-0.5 text-[10px]">
                                            <span class="status-dot {{ $cardStatusDot }}" aria-hidden="true"></span>
                                            <span>{{ $cardStatusLabel }}</span>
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
