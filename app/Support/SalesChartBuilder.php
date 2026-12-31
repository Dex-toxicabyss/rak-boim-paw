<?php

namespace App\Support;

use App\Models\DetailCucian;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SalesChartBuilder
{
    /**
     * Build weekly (8 weeks) and monthly (6 months) sales overview datasets
     * aligned with ReportController revenue/credit accounting.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function build(): array
    {
        $now = now();
        $weekBuckets = [];
        for ($i = 7; $i >= 0; $i--) {
            $start = $now->copy()->startOfWeek()->subWeeks($i);
            $end = $start->copy()->endOfWeek();
            $key = $start->format('Y-m-d');
            $weekBuckets[$key] = [
                'key' => $key,
                'label' => $start->format('d M'),
                'short_label' => $start->format('d/m'),
                'range_label' => $start->format('d M').' – '.$end->format('d M Y'),
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
                'start' => $start,
                'end' => $end,
                'is_current' => $i === 0,
                'paid_revenue' => 0.0,
                'total_billed' => 0.0,
                'unpaid_amount' => 0.0,
                'transactions' => 0,
                'paid_count' => 0,
                'unpaid_count' => 0,
            ];
        }

        $monthBuckets = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = $now->copy()->startOfMonth()->subMonths($i);
            $end = $start->copy()->endOfMonth();
            $key = $start->format('Y-m');
            $monthBuckets[$key] = [
                'key' => $key,
                'label' => $start->format('M y'),
                'short_label' => $start->format('M'),
                'range_label' => $start->format('F Y'),
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
                'start' => $start,
                'end' => $end,
                'is_current' => $i === 0,
                'paid_revenue' => 0.0,
                'total_billed' => 0.0,
                'unpaid_amount' => 0.0,
                'transactions' => 0,
                'paid_count' => 0,
                'unpaid_count' => 0,
            ];
        }

        if (Schema::hasTable('cucian')) {
            $pkCol = Schema::hasColumn('cucian', 'id_cucian') ? 'id_cucian' : 'id';
            $dateCol = Schema::hasColumn('cucian', 'tanggal_masuk')
                ? 'tanggal_masuk'
                : (Schema::hasColumn('cucian', 'created_at') ? 'created_at' : null);
            $hasPaidAmount = Schema::hasColumn('cucian', 'jumlah_bayar');
            $hasPaymentStatus = Schema::hasColumn('cucian', 'status_bayar');

            if ($dateCol !== null) {
                $earliest = min(
                    reset($weekBuckets)['start'],
                    reset($monthBuckets)['start']
                );

                $rows = DB::table('cucian')
                    ->when(Schema::hasColumn('cucian', 'dihapus_pada'), fn ($q) => $q->whereNull('dihapus_pada'))
                    ->where($dateCol, '>=', $earliest)
                    ->where($dateCol, '<=', $now->copy()->endOfDay())
                    ->select(array_values(array_filter([
                        $pkCol.' as pk',
                        $dateCol.' as tx_date',
                        $hasPaymentStatus ? 'status_bayar' : null,
                        $hasPaidAmount ? 'jumlah_bayar' : null,
                    ])))
                    ->get();

                $billedByReceipt = [];
                if (
                    $rows->isNotEmpty()
                    && Schema::hasTable('detail_cucian')
                    && Schema::hasColumn('detail_cucian', 'tarif_saat_transaksi')
                ) {
                    $dcFk = Schema::hasColumn('detail_cucian', 'id_cucian') ? 'id_cucian' : 'cucian_id';
                    $qtyCol = Schema::hasColumn('detail_cucian', 'jumlah') ? 'jumlah' : 'jumlah_layanan';
                    $ids = $rows->pluck('pk')->all();
                    foreach (DB::table('detail_cucian')->whereIn($dcFk, $ids)->get() as $d) {
                        $rid = $d->{$dcFk};
                        $billedByReceipt[$rid] = ($billedByReceipt[$rid] ?? 0.0)
                            + DetailCucian::calculateSubtotal($d->{$qtyCol} ?? 0, $d->tarif_saat_transaksi ?? 0);
                    }
                }

                foreach ($rows as $row) {
                    if (empty($row->tx_date)) {
                        continue;
                    }
                    $txDate = Carbon::parse($row->tx_date);
                    $isPaid = $hasPaymentStatus && in_array(strtolower(trim((string) $row->status_bayar)), ['lunas', 'paid'], true);
                    $rawPaid = $hasPaidAmount ? (float) ($row->jumlah_bayar ?? 0) : 0.0;
                    $billed = round((float) ($billedByReceipt[$row->pk] ?? $rawPaid), 2);
                    // Match ReportController::computeSummary: count recorded partial credit payments too.
                    $paid = $hasPaidAmount
                        ? round($rawPaid > 0 ? $rawPaid : ($isPaid ? $billed : 0.0), 2)
                        : ($isPaid ? $billed : 0.0);
                    $unpaid = $isPaid ? 0.0 : max(0.0, round($billed - $paid, 2));

                    $wKey = $txDate->copy()->startOfWeek()->format('Y-m-d');
                    if (isset($weekBuckets[$wKey])) {
                        $weekBuckets[$wKey]['transactions']++;
                        $weekBuckets[$wKey]['total_billed'] += $billed;
                        $weekBuckets[$wKey]['paid_revenue'] += $paid;
                        $weekBuckets[$wKey]['unpaid_amount'] += $unpaid;
                        if ($isPaid) {
                            $weekBuckets[$wKey]['paid_count']++;
                        } else {
                            $weekBuckets[$wKey]['unpaid_count']++;
                        }
                    }

                    $mKey = $txDate->format('Y-m');
                    if (isset($monthBuckets[$mKey])) {
                        $monthBuckets[$mKey]['transactions']++;
                        $monthBuckets[$mKey]['total_billed'] += $billed;
                        $monthBuckets[$mKey]['paid_revenue'] += $paid;
                        $monthBuckets[$mKey]['unpaid_amount'] += $unpaid;
                        if ($isPaid) {
                            $monthBuckets[$mKey]['paid_count']++;
                        } else {
                            $monthBuckets[$mKey]['unpaid_count']++;
                        }
                    }
                }
            }
        }

        return [
            'week' => self::finalize($weekBuckets, 'week'),
            'month' => self::finalize($monthBuckets, 'month'),
        ];
    }

    /**
     * Format compact IDR currency for axis ticks and KPI badges.
     */
    public static function formatCompactIdr(float $value): string
    {
        $abs = abs($value);
        $prefix = $value < 0 ? '-' : '';

        if ($abs >= 1_000_000) {
            $num = $abs / 1_000_000;
            $formatted = fmod($num, 1.0) === 0.0 ? number_format($num, 0) : rtrim(rtrim(number_format($num, 1), '0'), '.');

            return $prefix.'Rp '.$formatted.'M';
        }
        if ($abs >= 1_000) {
            $num = $abs / 1_000;
            $formatted = fmod($num, 1.0) === 0.0 ? number_format($num, 0) : rtrim(rtrim(number_format($num, 1), '0'), '.');

            return $prefix.'Rp '.$formatted.'k';
        }

        return $prefix.'Rp '.number_format($abs, 0);
    }

    /**
     * Build smooth monotone SVG path (cubic Bezier) that never overshoots data extrema.
     *
     * @param  array<int, array{x: float, y: float}>  $coords
     */
    public static function buildMonotoneLinePath(array $coords): string
    {
        $n = count($coords);
        if ($n === 0) {
            return '';
        }
        if ($n === 1) {
            return sprintf('M %.2f %.2f', $coords[0]['x'], $coords[0]['y']);
        }

        $dx = [];
        $dy = [];
        $slopes = [];
        for ($i = 0; $i < $n - 1; $i++) {
            $dx[$i] = max(0.001, $coords[$i + 1]['x'] - $coords[$i]['x']);
            $dy[$i] = $coords[$i + 1]['y'] - $coords[$i]['y'];
            $slopes[$i] = $dy[$i] / $dx[$i];
        }

        $tangents = [$slopes[0]];
        for ($i = 1; $i < $n - 1; $i++) {
            if ($slopes[$i - 1] * $slopes[$i] <= 0) {
                $tangents[$i] = 0.0;
            } else {
                $tangents[$i] = ($slopes[$i - 1] + $slopes[$i]) / 2.0;
            }
        }
        $tangents[$n - 1] = $slopes[$n - 2];

        // Fritsch-Carlson monotonicity clamp so curves never dip below baseline.
        for ($i = 0; $i < $n - 1; $i++) {
            if (abs($slopes[$i]) < 1e-6) {
                $tangents[$i] = 0.0;
                $tangents[$i + 1] = 0.0;
            } else {
                $a = $tangents[$i] / $slopes[$i];
                $b = $tangents[$i + 1] / $slopes[$i];
                $hypot = hypot($a, $b);
                if ($hypot > 3.0) {
                    $scale = 3.0 / $hypot;
                    $tangents[$i] = $scale * $a * $slopes[$i];
                    $tangents[$i + 1] = $scale * $b * $slopes[$i];
                }
            }
        }

        $path = sprintf('M %.2f %.2f', $coords[0]['x'], $coords[0]['y']);
        for ($i = 0; $i < $n - 1; $i++) {
            $third = $dx[$i] / 3.0;
            $cp1x = $coords[$i]['x'] + $third;
            $cp1y = $coords[$i]['y'] + $tangents[$i] * $third;
            $cp2x = $coords[$i + 1]['x'] - $third;
            $cp2y = $coords[$i + 1]['y'] - $tangents[$i + 1] * $third;
            $path .= sprintf(
                ' C %.2f %.2f, %.2f %.2f, %.2f %.2f',
                $cp1x,
                $cp1y,
                $cp2x,
                $cp2y,
                $coords[$i + 1]['x'],
                $coords[$i + 1]['y']
            );
        }

        return $path;
    }

    /**
     * @param  array<string, array<string, mixed>>  $buckets
     * @return array<string, mixed>
     */
    private static function finalize(array $buckets, string $period): array
    {
        $bucketList = array_values($buckets);
        $count = count($bucketList);
        $maxRevenue = 0.0;
        $maxTransactions = 0;
        $totalPaid = 0.0;
        $totalBilled = 0.0;
        $totalUnpaid = 0.0;
        $totalTx = 0;
        $paidCount = 0;
        $unpaidCount = 0;

        $peakRevVal = -1.0;
        $peakRevKey = null;
        $peakRevLabel = '—';
        $peakTxVal = -1;
        $peakTxKey = null;
        $peakTxLabel = '—';

        foreach ($bucketList as $b) {
            $paid = round((float) $b['paid_revenue'], 2);
            $billed = round((float) $b['total_billed'], 2);
            $unpaid = round((float) $b['unpaid_amount'], 2);
            $tx = (int) $b['transactions'];

            $maxRevenue = max($maxRevenue, $paid, $billed);
            $maxTransactions = max($maxTransactions, $tx);
            $totalPaid += $paid;
            $totalBilled += $billed;
            $totalUnpaid += $unpaid;
            $totalTx += $tx;
            $paidCount += (int) $b['paid_count'];
            $unpaidCount += (int) $b['unpaid_count'];

            $revRank = max($paid, $billed);
            if ($revRank > 0 && $revRank >= $peakRevVal) {
                $peakRevVal = $revRank;
                $peakRevKey = $b['key'];
                $peakRevLabel = $b['label'];
            }
            if ($tx > 0 && $tx >= $peakTxVal) {
                $peakTxVal = $tx;
                $peakTxKey = $b['key'];
                $peakTxLabel = $b['label'];
            }
        }

        $niceMaxRevenue = self::niceCurrencyCeiling($maxRevenue);
        $yTicks = self::buildCurrencyTicks($niceMaxRevenue);

        $niceMaxTx = self::niceIntegerCeiling($maxTransactions);
        $txTicks = self::buildIntegerTicks($niceMaxTx);

        $points = [];
        foreach ($bucketList as $b) {
            $paid = round((float) $b['paid_revenue'], 2);
            $billed = round((float) $b['total_billed'], 2);
            $unpaid = round((float) $b['unpaid_amount'], 2);
            $tx = (int) $b['transactions'];
            $pCount = (int) $b['paid_count'];
            $uCount = (int) $b['unpaid_count'];
            $collectionRate = $billed > 0 ? (int) min(100, round(($paid / $billed) * 100)) : 0;

            $points[] = [
                'key' => $b['key'],
                'label' => $b['label'],
                'short_label' => $b['short_label'],
                'range_label' => $b['range_label'],
                'start_date' => $b['start_date'],
                'end_date' => $b['end_date'],
                'is_current' => (bool) $b['is_current'],
                'is_peak' => $peakRevKey !== null && $b['key'] === $peakRevKey,
                'is_tx_peak' => $peakTxKey !== null && $b['key'] === $peakTxKey,
                'paid_revenue' => $paid,
                'total_billed' => $billed,
                'unpaid_amount' => $unpaid,
                'collection_rate' => $collectionRate,
                'transactions' => $tx,
                'paid_count' => $pCount,
                'unpaid_count' => $uCount,
                'paid_pct' => $niceMaxRevenue > 0 && $paid > 0 ? max(4, (int) round(($paid / $niceMaxRevenue) * 100)) : 0,
                'billed_pct' => $niceMaxRevenue > 0 && $billed > 0 ? max(4, (int) round(($billed / $niceMaxRevenue) * 100)) : 0,
                'tx_pct' => $niceMaxTx > 0 && $tx > 0 ? max(4, (int) round(($tx / $niceMaxTx) * 100)) : 0,
                'paid_tx_pct' => $niceMaxTx > 0 && $pCount > 0 ? max(4, (int) round(($pCount / $niceMaxTx) * 100)) : 0,
            ];
        }

        $avgPaid = $count > 0 ? round($totalPaid / $count, 2) : 0.0;
        $avgBilled = $count > 0 ? round($totalBilled / $count, 2) : 0.0;
        $avgTx = $count > 0 ? round($totalTx / $count, 1) : 0.0;
        $collectionRate = $totalBilled > 0 ? (int) min(100, round(($totalPaid / $totalBilled) * 100)) : 0;
        $orderPaidRate = $totalTx > 0 ? (int) min(100, round(($paidCount / $totalTx) * 100)) : 0;

        $currRev = $count >= 1 ? (float) $points[$count - 1]['paid_revenue'] : 0.0;
        $prevRev = $count >= 2 ? (float) $points[$count - 2]['paid_revenue'] : 0.0;
        $growth = self::computeGrowth($currRev, $prevRev, $period === 'month' ? 'month' : 'week');

        $currTx = $count >= 1 ? (float) $points[$count - 1]['transactions'] : 0.0;
        $prevTx = $count >= 2 ? (float) $points[$count - 2]['transactions'] : 0.0;
        $txGrowth = self::computeGrowth($currTx, $prevTx, $period === 'month' ? 'month' : 'week');

        return [
            'points' => $points,
            'max_revenue' => round($maxRevenue, 2),
            'nice_max_revenue' => round($niceMaxRevenue, 2),
            'y_ticks' => $yTicks,
            'max_transactions' => $maxTransactions,
            'nice_max_tx' => $niceMaxTx,
            'tx_ticks' => $txTicks,
            'total_paid_revenue' => round($totalPaid, 2),
            'total_billed' => round($totalBilled, 2),
            'unpaid_amount' => round($totalUnpaid, 2),
            'collection_rate' => $collectionRate,
            'order_paid_rate' => $orderPaidRate,
            'avg_paid_revenue' => $avgPaid,
            'avg_billed_revenue' => $avgBilled,
            'avg_transactions' => $avgTx,
            'peak_label' => $peakRevLabel,
            'peak_revenue' => $peakRevVal > 0 ? round($peakRevVal, 2) : 0.0,
            'peak_tx_label' => $peakTxLabel,
            'peak_transactions' => $peakTxVal > 0 ? $peakTxVal : 0,
            'growth_pct' => $growth['pct'],
            'growth_direction' => $growth['direction'],
            'growth_label' => $growth['label'],
            'tx_growth_pct' => $txGrowth['pct'],
            'tx_growth_direction' => $txGrowth['direction'],
            'tx_growth_label' => $txGrowth['label'],
            'total_transactions' => $totalTx,
            'paid_count' => $paidCount,
            'unpaid_count' => $unpaidCount,
        ];
    }

    /**
     * @return array{pct: float|null, direction: string, label: string}
     */
    private static function computeGrowth(float $current, float $previous, string $unit): array
    {
        if ($previous <= 0.0) {
            if ($current > 0.0) {
                return [
                    'pct' => null,
                    'direction' => 'new',
                    'label' => "New this {$unit}",
                ];
            }

            return [
                'pct' => 0.0,
                'direction' => 'flat',
                'label' => "Flat vs last {$unit}",
            ];
        }

        $pct = round((($current - $previous) / $previous) * 100, 1);
        $formatted = fmod(abs($pct), 1.0) === 0.0 ? number_format(abs($pct), 0) : number_format(abs($pct), 1);

        if ($pct > 0) {
            return [
                'pct' => $pct,
                'direction' => 'up',
                'label' => "+{$formatted}% vs last {$unit}",
            ];
        }
        if ($pct < 0) {
            return [
                'pct' => $pct,
                'direction' => 'down',
                'label' => "-{$formatted}% vs last {$unit}",
            ];
        }

        return [
            'pct' => 0.0,
            'direction' => 'flat',
            'label' => "Flat vs last {$unit}",
        ];
    }

    private static function niceCurrencyCeiling(float $max): float
    {
        if ($max <= 0) {
            return 100_000.0;
        }
        $roughStep = $max / 4.0;
        $magnitude = 10 ** floor(log10($roughStep));
        $normalized = $roughStep / $magnitude;
        $factor = match (true) {
            $normalized <= 1.0 => 1.0,
            $normalized <= 2.0 => 2.0,
            $normalized <= 2.5 => 2.5,
            $normalized <= 5.0 => 5.0,
            default => 10.0,
        };

        return $factor * $magnitude * 4.0;
    }

    /**
     * @return array<int, array{value: float, label: string, ratio: float}>
     */
    private static function buildCurrencyTicks(float $ceiling): array
    {
        $ticks = [];
        for ($i = 0; $i <= 4; $i++) {
            $value = ($ceiling / 4.0) * $i;
            $ticks[] = [
                'value' => round($value, 2),
                'label' => $i === 0 ? 'Rp 0' : self::formatCompactIdr($value),
                'ratio' => $i / 4.0,
            ];
        }

        return $ticks;
    }

    private static function niceIntegerCeiling(int $max): int
    {
        if ($max <= 0) {
            return 4;
        }
        $step = (int) max(1, ceil($max / 4.0));

        return $step * 4;
    }

    /**
     * @return array<int, array{value: int, label: string, ratio: float}>
     */
    private static function buildIntegerTicks(int $ceiling): array
    {
        $ticks = [];
        for ($i = 0; $i <= 4; $i++) {
            $value = (int) (($ceiling / 4) * $i);
            $ticks[] = [
                'value' => $value,
                'label' => (string) $value,
                'ratio' => $i / 4.0,
            ];
        }

        return $ticks;
    }
}
