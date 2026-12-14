<?php
// The owner's weekly chart: net collected each day, Monday to Sunday, as columns on one baseline, drawn on the server
// as inline SVG with no chart library (the dataviz method). One series in one hue: the logo's sky blue, a mark and
// never text. Hairline gridlines at clean peso steps; the best day's amount stands on its bar, and any other day's
// shows while the pointer is over its column. A day that paid back more than it took in hangs below the baseline.
// The SVG is one image named by a summary of its figures; the page puts every number in a table under it.
// Positions across are percentages and heights are pixels, so the chart takes its column's width and its text keeps
// its true size on a phone and on a laptop alike.

const CHART_TOP = 26;   // px over the plot, for the amount over the tallest bar
const CHART_PLOT = 220; // px from the highest gridline to the lowest
const CHART_AXIS = 28;  // px under the plot, for the day names
const CHART_LEFT = 15;  // % of the width kept for the peso steps
const CHART_BAR = 24;   // px, a bar's width: thin, with air on both sides

// The week's net collected as columns. $days are weekly_report() rows (day as Y-m-d, net in centavos). $today
// (Y-m-d), when given, marks today's name and quiets the days still to come, which get no amount on hover.
function weekly_chart_svg(array $days, ?string $today = null): string
{
    $nets = array_map(fn (array $d): int => (int) $d['net'], $days);
    $high = max([0, ...$nets]);
    $low = min([0, ...$nets]);

    // Clean peso steps, about four, covering the week; a week of nothing draws only its baseline.
    $top = 0;
    $bottom = 0;
    $steps = [0];
    if ($high > 0 || $low < 0) {
        $step = chart_step(($high - $low) / 100 / 4);
        $top = (int) ceil($high / 100 / $step) * $step;
        $bottom = (int) floor($low / 100 / $step) * $step;
        $steps = range($bottom, $top, $step);
    }
    $span = $top - $bottom;
    $y = fn (float $pesos): float => $span === 0
        ? CHART_TOP + CHART_PLOT
        : CHART_TOP + ($top - $pesos) / $span * CHART_PLOT;
    $zero = $y(0);
    $compact = max($top, -$bottom) >= 10000;

    $grid = '';
    foreach ($steps as $pesos) {
        $at = round($y($pesos), 1);
        $grid .= '<line class="' . ($pesos === 0 ? 'axis' : 'grid') . '" x1="' . CHART_LEFT . '%" x2="100%" y1="' . $at . '" y2="' . $at . '"/>'
            . '<text class="step" x="' . CHART_LEFT . '%" y="' . $at . '" dy="0.32em" transform="translate(-8 0)" text-anchor="end">' . e(chart_pesos($pesos, $compact)) . '</text>';
    }

    $best = $high > 0 ? array_search($high, $nets, true) : null;
    $width = (100 - CHART_LEFT) / 7;
    $columns = '';
    foreach ($days as $i => $d) {
        $net = $nets[$i];
        $ahead = $today !== null && $d['day'] > $today;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $d['day']);
        $mid = round(CHART_LEFT + $width * ($i + 0.5), 3) . '%';
        $end = $y($net / 100);
        $barY = round(min($end, $zero), 1);
        $barH = round(abs($end - $zero), 1);
        $place = 'x="' . $mid . '" width="' . CHART_BAR . '" transform="translate(' . (-CHART_BAR / 2) . ' 0)"';
        // The data end is rounded; the end on the baseline is squared off by a short block over it.
        $base = $barH > 0
            ? '<rect class="bar-base" ' . $place . ' y="' . ($net > 0 ? round($zero - min(4, $barH), 1) : round($zero, 1)) . '" height="' . min(4, $barH) . '"/>'
            : '';
        $tipY = round($net < 0 ? $barY + $barH + 15 : $barY - 7, 1);
        $tip = $ahead ? '' : '<text class="tip' . ($i === $best ? ' is-shown' : '') . '" x="' . $mid . '" y="' . $tipY . '" text-anchor="middle">' . e(peso($net)) . '</text>';
        $state = $d['day'] === $today ? ' is-today' : ($ahead ? ' is-ahead' : '');
        $columns .= '<g class="chart-col">'
            . '<rect class="hit" x="' . round(CHART_LEFT + $width * $i, 3) . '%" width="' . round($width, 3) . '%" y="0" height="' . (CHART_TOP + CHART_PLOT + CHART_AXIS) . '"/>'
            . '<rect class="bar" ' . $place . ' y="' . $barY . '" height="' . $barH . '" rx="4"/>' . $base . $tip
            . '<text class="day' . $state . '" x="' . $mid . '" y="' . (CHART_TOP + CHART_PLOT + 20) . '" text-anchor="middle">' . e($date->format('D')) . '</text>'
            . "</g>\n";
    }

    $first = DateTimeImmutable::createFromFormat('!Y-m-d', $days[0]['day']);
    $last = DateTimeImmutable::createFromFormat('!Y-m-d', $days[count($days) - 1]['day']);
    $summary = 'Net collected each day, ' . $first->format('D, M j') . ' to ' . $last->format('D, M j') . ': ';
    if ($high === 0 && $low === 0) {
        $summary .= 'nothing yet.';
    } else {
        $summary .= peso(array_sum($nets)) . ' in all';
        if ($best !== null) {
            $bestDay = DateTimeImmutable::createFromFormat('!Y-m-d', $days[$best]['day']);
            $summary .= '; the most on ' . $bestDay->format('D, M j') . ', ' . peso($high);
        }
        $summary .= '.';
    }

    return '<svg class="chart" width="100%" height="' . (CHART_TOP + CHART_PLOT + CHART_AXIS) . '" role="img" aria-labelledby="week-chart-title">'
        . '<title id="week-chart-title">' . e($summary) . "</title>\n"
        . $grid . "\n" . $columns . '</svg>';
}

// A clean step for an axis whose raw step is $raw pesos: 1, 2, 2.5 or 5 times a power of ten, at least ₱1, and
// 2.5 only from ₱25 up, so every step is whole pesos.
function chart_step(float $raw): int
{
    $magnitude = 10 ** floor(log10(max($raw, 1)));
    foreach ([1, 2, 2.5, 5] as $nice) {
        if ($raw <= $nice * $magnitude && ($nice !== 2.5 || $magnitude >= 10)) {
            return (int) round($nice * $magnitude);
        }
    }
    return (int) round(10 * $magnitude);
}

// A peso step on the axis: "₱1,500", or "₱12.5K" on an axis that reaches ₱10,000; below zero with a minus sign.
function chart_pesos(int $pesos, bool $compact): string
{
    $sign = $pesos < 0 ? '−' : '';
    $pesos = abs($pesos);
    return $sign . '₱' . ($compact && $pesos > 0 ? rtrim(rtrim(number_format($pesos / 1000, 1), '0'), '.') . 'K' : number_format($pesos));
}
