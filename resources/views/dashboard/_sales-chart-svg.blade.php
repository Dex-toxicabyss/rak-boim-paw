@php
    use App\Support\SalesChartBuilder;

    $points = $dataset['points'] ?? [];
    $count = max(1, count($points));
    $isOrders = $metric === 'orders';

    $svgW = 760;
    $svgH = 256;
    $padL = 68;
    $padR = 28;
    $padT = 26;
    $padB = 46;
    $plotW = $svgW - $padL - $padR;
    $plotH = $svgH - $padT - $padB;
    $baselineY = $padT + $plotH;

    $ticks = $isOrders ? ($dataset['tx_ticks'] ?? []) : ($dataset['y_ticks'] ?? []);
    $ceiling = $isOrders
        ? max(1.0, (float) ($dataset['nice_max_tx'] ?? 4))
        : max(1.0, (float) ($dataset['nice_max_revenue'] ?? 100000));
    $avgValue = $isOrders
        ? (float) ($dataset['avg_transactions'] ?? 0)
        : (float) ($dataset['avg_paid_revenue'] ?? 0);
    $avgY = $avgValue > 0 ? round($baselineY - min(1.0, $avgValue / $ceiling) * $plotH, 2) : null;

    $slotW = $plotW / $count;
    $barW = $count >= 8 ? 20.0 : 26.0;
    $barGap = 4.0;
    $gradPrefix = "sc-{$periodKey}-{$metric}";

    $yPos = static fn (float $val): float =>
        round($baselineY - (min($ceiling, max(0.0, $val)) / $ceiling) * $plotH, 2);

    $primaryCoords = [];
    $secondaryCoords = [];
    foreach ($points as $idx => $p) {
        $cx = round($padL + ($slotW * $idx) + ($slotW / 2.0), 2);
        $pVal = $isOrders ? (float) ($p['paid_count'] ?? 0) : (float) ($p['paid_revenue'] ?? 0);
        $sVal = $isOrders ? (float) ($p['transactions'] ?? 0) : (float) ($p['total_billed'] ?? 0);
        $primaryCoords[] = ['x' => $cx, 'y' => $yPos($pVal)];
        $secondaryCoords[] = ['x' => $cx, 'y' => $yPos($sVal)];
    }

    $primaryLinePath = SalesChartBuilder::buildMonotoneLinePath($primaryCoords);
    $secondaryLinePath = SalesChartBuilder::buildMonotoneLinePath($secondaryCoords);

    $primaryAreaPath = '';
    $secondaryAreaPath = '';
    if (count($primaryCoords) >= 2) {
        $firstX = $primaryCoords[0]['x'];
        $lastX = $primaryCoords[count($primaryCoords) - 1]['x'];
        $primaryAreaPath = $primaryLinePath.sprintf(' L %.2f %.2f L %.2f %.2f Z', $lastX, $baselineY, $firstX, $baselineY);
        $secondaryAreaPath = $secondaryLinePath.sprintf(' L %.2f %.2f L %.2f %.2f Z', $lastX, $baselineY, $firstX, $baselineY);
    }

    $ariaLabel = ($isOrders ? 'Orders' : 'Sales revenue').' chart for '.$periodCaption;
    $defaultStyle = ($activeChartStyle ?? 'bars') === 'trend' ? 'trend' : 'bars';
@endphp

<div class="overflow-x-auto pb-1">
    <svg
        viewBox="0 0 {{ $svgW }} {{ $svgH }}"
        class="block h-auto w-full min-w-[540px] select-none overflow-visible"
        role="img"
        aria-label="{{ $ariaLabel }}"
        data-sales-svg
        data-svg-period="{{ $periodKey }}"
        data-svg-metric="{{ $metric }}"
    >
        <defs>
            <linearGradient id="{{ $gradPrefix }}-paid" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#3A3A3E" />
                <stop offset="55%" stop-color="#1D1D1F" />
                <stop offset="100%" stop-color="#111113" />
            </linearGradient>
            <linearGradient id="{{ $gradPrefix }}-billed" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="rgba(29,29,31,0.26)" />
                <stop offset="100%" stop-color="rgba(29,29,31,0.10)" />
            </linearGradient>
            <linearGradient id="{{ $gradPrefix }}-area-paid" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="rgba(29,29,31,0.18)" />
                <stop offset="100%" stop-color="rgba(29,29,31,0.01)" />
            </linearGradient>
            <linearGradient id="{{ $gradPrefix }}-area-billed" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="rgba(29,29,31,0.07)" />
                <stop offset="100%" stop-color="rgba(29,29,31,0.00)" />
            </linearGradient>
        </defs>

        {{-- Horizontal dashed gridlines & Y-axis labels --}}
        <g aria-hidden="true">
            @foreach ($ticks as $tick)
                @php
                    $ty = round($baselineY - ((float) ($tick['ratio'] ?? 0) * $plotH), 2);
                    $isZero = (float) ($tick['ratio'] ?? 0) === 0.0;
                @endphp
                <line
                    x1="{{ $padL }}"
                    y1="{{ $ty }}"
                    x2="{{ $svgW - $padR }}"
                    y2="{{ $ty }}"
                    stroke="{{ $isZero ? 'rgba(29,29,31,0.20)' : 'rgba(29,29,31,0.085)' }}"
                    stroke-width="1"
                    @if (! $isZero) stroke-dasharray="3 4" @endif
                />
                <text
                    x="{{ $padL - 10 }}"
                    y="{{ $ty + 3.5 }}"
                    text-anchor="end"
                    fill="#52525B"
                    font-family="JetBrains Mono, ui-monospace, monospace"
                    font-size="10.5"
                    font-weight="500"
                >{{ $tick['label'] }}</text>
            @endforeach
        </g>

        {{-- Average reference line --}}
        @if ($avgY !== null)
            <g aria-hidden="true">
                <line
                    x1="{{ $padL }}"
                    y1="{{ $avgY }}"
                    x2="{{ $svgW - $padR }}"
                    y2="{{ $avgY }}"
                    stroke="rgba(29,29,31,0.38)"
                    stroke-width="1.25"
                    stroke-dasharray="5 4"
                />
                <rect
                    x="{{ $svgW - $padR - 28 }}"
                    y="{{ max(4, $avgY - 17) }}"
                    width="28"
                    height="14"
                    rx="4"
                    fill="rgba(255,255,255,0.92)"
                    stroke="rgba(29,29,31,0.16)"
                    stroke-width="0.75"
                />
                <text
                    x="{{ $svgW - $padR - 14 }}"
                    y="{{ max(14, $avgY - 7) }}"
                    text-anchor="middle"
                    fill="#1D1D1F"
                    font-family="JetBrains Mono, ui-monospace, monospace"
                    font-size="8.5"
                    font-weight="700"
                >AVG</text>
            </g>
        @endif

        {{-- Crosshair guideline (Trend mode hover) --}}
        <line
            data-sales-crosshair
            x1="0"
            y1="{{ $padT }}"
            x2="0"
            y2="{{ $baselineY }}"
            stroke="rgba(29,29,31,0.28)"
            stroke-width="1"
            stroke-dasharray="3 3"
            opacity="0"
            class="sales-crosshair"
            aria-hidden="true"
        />

        {{-- LAYER 1: Paired Rounded Bars --}}
        <g data-sales-style-layer="bars" class="{{ $defaultStyle === 'bars' ? '' : 'hidden' }}">
            @foreach ($points as $idx => $point)
                @php
                    $cx = $primaryCoords[$idx]['x'];
                    $pVal = $isOrders ? (float) ($point['paid_count'] ?? 0) : (float) ($point['paid_revenue'] ?? 0);
                    $sVal = $isOrders ? (float) ($point['transactions'] ?? 0) : (float) ($point['total_billed'] ?? 0);
                    $sH = $sVal > 0 ? max(5.0, round(($sVal / $ceiling) * $plotH, 2)) : 0.0;
                    $pH = $pVal > 0 ? max(5.0, round(($pVal / $ceiling) * $plotH, 2)) : 0.0;
                    $sY = round($baselineY - $sH, 2);
                    $pY = round($baselineY - $pH, 2);
                    $isPeak = $isOrders ? (bool) ($point['is_tx_peak'] ?? false) : (bool) ($point['is_peak'] ?? false);
                    $leftBarX = round($cx - $barW - ($barGap / 2), 2);
                    $rightBarX = round($cx + ($barGap / 2), 2);
                    $topMostY = min($sH > 0 ? $sY : $baselineY, $pH > 0 ? $pY : $baselineY);
                @endphp
                <g class="sales-bar-group" data-bar-slot="{{ $idx }}">
                    @if ($sH > 0)
                        <rect
                            x="{{ $leftBarX }}"
                            y="{{ $sY }}"
                            width="{{ $barW }}"
                            height="{{ $sH }}"
                            rx="5"
                            fill="url(#{{ $gradPrefix }}-billed)"
                            stroke="rgba(29,29,31,0.16)"
                            stroke-width="0.75"
                            class="sales-bar-grow"
                            style="--bar-index: {{ $idx }};"
                        />
                    @endif
                    @if ($pH > 0)
                        <rect
                            x="{{ $rightBarX }}"
                            y="{{ $pY }}"
                            width="{{ $barW }}"
                            height="{{ $pH }}"
                            rx="5"
                            fill="url(#{{ $gradPrefix }}-paid)"
                            class="sales-bar-grow"
                            style="--bar-index: {{ $idx + 0.5 }};"
                        />
                    @endif
                    @if ($sH == 0 && $pH == 0)
                        <rect
                            x="{{ round($cx - 10, 2) }}"
                            y="{{ $baselineY - 2 }}"
                            width="20"
                            height="2"
                            rx="1"
                            fill="rgba(29,29,31,0.12)"
                        />
                    @endif
                    @if ($isPeak && $topMostY < $baselineY)
                        <circle
                            cx="{{ $cx }}"
                            cy="{{ max(10, $topMostY - 9) }}"
                            r="2.75"
                            fill="#1D1D1F"
                        />
                    @endif
                </g>
            @endforeach
        </g>

        {{-- LAYER 2: Monotone Smooth Trend Line + Area Fill --}}
        <g data-sales-style-layer="trend" class="{{ $defaultStyle === 'trend' ? '' : 'hidden' }}">
            @if ($secondaryAreaPath !== '')
                <path
                    d="{{ $secondaryAreaPath }}"
                    fill="url(#{{ $gradPrefix }}-area-billed)"
                    class="sales-area-fade"
                />
                <path
                    d="{{ $secondaryLinePath }}"
                    fill="none"
                    stroke="rgba(29,29,31,0.34)"
                    stroke-width="1.75"
                    stroke-dasharray="4 4"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    pathLength="100"
                    class="sales-line-draw"
                />
            @endif
            @if ($primaryAreaPath !== '')
                <path
                    d="{{ $primaryAreaPath }}"
                    fill="url(#{{ $gradPrefix }}-area-paid)"
                    class="sales-area-fade"
                />
                <path
                    d="{{ $primaryLinePath }}"
                    fill="none"
                    stroke="#1D1D1F"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    pathLength="100"
                    class="sales-line-draw"
                />
            @endif

            @foreach ($points as $idx => $point)
                @php
                    $px = $primaryCoords[$idx]['x'];
                    $py = $primaryCoords[$idx]['y'];
                    $sy = $secondaryCoords[$idx]['y'];
                    $isPeak = $isOrders ? (bool) ($point['is_tx_peak'] ?? false) : (bool) ($point['is_peak'] ?? false);
                @endphp
                <g class="sales-node-group" data-node-slot="{{ $idx }}">
                    <circle
                        cx="{{ $px }}"
                        cy="{{ $sy }}"
                        r="3"
                        fill="rgba(255,255,255,0.9)"
                        stroke="rgba(29,29,31,0.36)"
                        stroke-width="1.4"
                    />
                    <circle
                        cx="{{ $px }}"
                        cy="{{ $py }}"
                        r="9"
                        fill="rgba(29,29,31,0.10)"
                        class="sales-node-halo"
                    />
                    <circle
                        cx="{{ $px }}"
                        cy="{{ $py }}"
                        r="{{ $isPeak ? '5' : '4' }}"
                        fill="#FFFFFF"
                        stroke="#1D1D1F"
                        stroke-width="2.2"
                        class="sales-node-dot"
                    />
                </g>
            @endforeach
        </g>

        {{-- X-axis labels & current period dot --}}
        <g aria-hidden="true">
            @foreach ($points as $idx => $point)
                @php
                    $cx = $primaryCoords[$idx]['x'];
                    $isCurrent = (bool) ($point['is_current'] ?? false);
                @endphp
                <text
                    x="{{ $cx }}"
                    y="{{ $baselineY + 20 }}"
                    text-anchor="middle"
                    fill="{{ $isCurrent ? '#1D1D1F' : '#52525B' }}"
                    font-family="JetBrains Mono, ui-monospace, monospace"
                    font-size="10.5"
                    font-weight="{{ $isCurrent ? '700' : '500' }}"
                >{{ $point['label'] }}</text>
                @if ($isCurrent)
                    <rect
                        x="{{ round($cx - 10, 2) }}"
                        y="{{ $baselineY + 27 }}"
                        width="20"
                        height="2.5"
                        rx="1.25"
                        fill="#1D1D1F"
                    />
                @endif
            @endforeach
        </g>

        {{-- Interactive Hover / Click / Keyboard Hit Targets --}}
        @foreach ($points as $idx => $point)
            @php
                $colX = round($padL + ($slotW * $idx), 2);
                $cx = $primaryCoords[$idx]['x'];
                $reportUrl = $isOwner
                    ? route('reports.index', ['start_date' => $point['start_date'], 'end_date' => $point['end_date']])
                    : null;
                $paidFmt = 'Rp '.number_format((float) ($point['paid_revenue'] ?? 0), 0, ',', '.');
                $billedFmt = 'Rp '.number_format((float) ($point['total_billed'] ?? 0), 0, ',', '.');
                $unpaidFmt = 'Rp '.number_format((float) ($point['unpaid_amount'] ?? 0), 0, ',', '.');
                $isPeak = $isOrders ? (bool) ($point['is_tx_peak'] ?? false) : (bool) ($point['is_peak'] ?? false);
                $isCurrent = (bool) ($point['is_current'] ?? false);
                $summaryText = sprintf(
                    '%s · %d tx · Paid %s · Billed %s',
                    $point['range_label'] ?? $point['label'],
                    (int) ($point['transactions'] ?? 0),
                    $paidFmt,
                    $billedFmt
                );
            @endphp
            @if ($isOwner && $reportUrl)
                <a
                    href="{{ $reportUrl }}"
                    class="sales-hit-col"
                    data-sales-hit
                    data-slot="{{ $idx }}"
                    data-cx="{{ $cx }}"
                    data-range="{{ $point['range_label'] ?? $point['label'] }}"
                    data-paid="{{ $paidFmt }}"
                    data-billed="{{ $billedFmt }}"
                    data-unpaid="{{ $unpaidFmt }}"
                    data-rate="{{ (int) ($point['collection_rate'] ?? 0) }}%"
                    data-tx="{{ (int) ($point['transactions'] ?? 0) }}"
                    data-paid-count="{{ (int) ($point['paid_count'] ?? 0) }}"
                    data-unpaid-count="{{ (int) ($point['unpaid_count'] ?? 0) }}"
                    data-current="{{ $isCurrent ? '1' : '0' }}"
                    data-peak="{{ $isPeak ? '1' : '0' }}"
                    data-owner="1"
                    data-summary="{{ $summaryText }}"
                    aria-label="{{ $summaryText }}. Open in Reports"
                >
                    <rect
                        x="{{ round($colX + 3, 2) }}"
                        y="{{ $padT - 8 }}"
                        width="{{ max(12, round($slotW - 6, 2)) }}"
                        height="{{ $plotH + 42 }}"
                        rx="10"
                        class="sales-hit-bg"
                    />
                </a>
            @else
                <g
                    role="button"
                    tabindex="0"
                    class="sales-hit-col"
                    data-sales-hit
                    data-slot="{{ $idx }}"
                    data-cx="{{ $cx }}"
                    data-range="{{ $point['range_label'] ?? $point['label'] }}"
                    data-paid="{{ $paidFmt }}"
                    data-billed="{{ $billedFmt }}"
                    data-unpaid="{{ $unpaidFmt }}"
                    data-rate="{{ (int) ($point['collection_rate'] ?? 0) }}%"
                    data-tx="{{ (int) ($point['transactions'] ?? 0) }}"
                    data-paid-count="{{ (int) ($point['paid_count'] ?? 0) }}"
                    data-unpaid-count="{{ (int) ($point['unpaid_count'] ?? 0) }}"
                    data-current="{{ $isCurrent ? '1' : '0' }}"
                    data-peak="{{ $isPeak ? '1' : '0' }}"
                    data-owner="0"
                    data-summary="{{ $summaryText }}"
                    aria-label="{{ $summaryText }}"
                >
                    <rect
                        x="{{ round($colX + 3, 2) }}"
                        y="{{ $padT - 8 }}"
                        width="{{ max(12, round($slotW - 6, 2)) }}"
                        height="{{ $plotH + 42 }}"
                        rx="10"
                        class="sales-hit-bg"
                    />
                </g>
            @endif
        @endforeach
    </svg>
</div>
