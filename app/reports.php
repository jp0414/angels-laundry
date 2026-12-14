<?php
// The closing reports: which day each number counts on. A day runs from 00:00:00 to the next day's
// 00:00:00, Manila time.
//   Orders received   sales with received_at on the day, cancelled ones left out, at the booked total (a paid
//                     correction counts as an adjustment on its own day).
//   Collections       payments with paid_at on the day; refunds are taken off, cash and GCash kept apart.
//   Adjustments       corrections, voids and cancellations with effective_at on the day, with the money each took
//                     in (positive) or paid back (negative).
//   Still unpaid, and still owed on all orders not yet claimed: as of the moment the report is viewed.
//   Late entries      sales and payments entered late whose real time or entry time falls on the day, both times shown.

// The day a report is for, from the address (?date=Y-m-d), at midnight Manila time; today when none is given.
// Refused when it isn't a real day ('Pick a date.') or comes after today ('Pick a day up to today.').
function report_day(string $typed, DateTimeImmutable $now): DateTimeImmutable
{
    $zone = new DateTimeZone('Asia/Manila');
    $today = $now->setTimezone($zone)->setTime(0, 0);
    $typed = trim($typed);
    if ($typed === '') {
        return $today;
    }
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $typed, $zone);
    if ($day === false || $day->format('Y-m-d') !== $typed) {
        throw new InvalidArgumentException('Pick a date.');
    }
    if ($day > $today) {
        throw new InvalidArgumentException('Pick a day up to today.');
    }
    return $day;
}

// The daily closing report for the day $day falls on, as of $now. Keys: day, orders (every sale received that day,
// worked out, cancelled ones included with their state), full_service_count, self_service_count, orders_value,
// payments, cash_in, gcash_in, cash_out, gcash_out, cash_net and gcash_net (what the cash drawer and the GCash app
// should hold: each way of paying less its own refunds), net, adjustments, unpaid_today and late.
function daily_report(PDO $db, DateTimeImmutable $day, DateTimeImmutable $now): array
{
    $start = $day->setTimezone(new DateTimeZone('Asia/Manila'))->setTime(0, 0);
    $from = db_time($start);
    $to = db_time($start->modify('+1 day'));
    $onDay = fn (?string $time): bool => $time !== null && $time >= $from && $time < $to;

    // Every sale with something on the day, loaded once.
    $q = $db->prepare("SELECT s.sale_id FROM Sales s
            WHERE (s.received_at >= ? AND s.received_at < ?) OR (s.entered_late = 1 AND s.entered_at >= ? AND s.entered_at < ?)
        UNION SELECT r.sale_id FROM SaleRevisions r
            WHERE r.action IN ('correct', 'void', 'cancel') AND r.effective_at >= ? AND r.effective_at < ?
        UNION SELECT r.sale_id FROM Payments p JOIN SaleRevisions r ON r.revision_id = p.revision_id
            WHERE (p.paid_at >= ? AND p.paid_at < ?) OR (p.entered_late = 1 AND p.entered_at >= ? AND p.entered_at < ?)");
    $q->execute(array_merge(...array_fill(0, 5, [$from, $to])));
    $sales = load_sales($db, $q->fetchAll(PDO::FETCH_COLUMN), $now);

    $orders = array_values(array_filter($sales, fn (array $sale): bool => $onDay($sale['received_at'])));
    usort($orders, fn (array $x, array $y): int => [$x['received_at'], $x['sale_id']] <=> [$y['received_at'], $y['sale_id']]);
    $counted = array_filter($orders, fn (array $sale): bool => $sale['state'] !== 'cancelled');
    $fullService = count(array_filter($counted, fn (array $sale): bool => $sale['type'] === 'full-service'));

    // Rows are gathered with a sort key, then put in time order.
    $payments = [];
    $adjustments = [];
    $late = [];
    $money = ['payment' => ['cash' => 0, 'gcash' => 0], 'refund' => ['cash' => 0, 'gcash' => 0]];
    foreach ($sales as $sale) {
        $label = sale_label($sale);
        foreach ($sale['payments'] as $p) {
            if ($onDay($p['paid_at'])) {
                $payments[] = [[$p['paid_at'], $p['payment_id']], [
                    'sale_id' => $sale['sale_id'], 'label' => $label, 'kind' => $p['kind'], 'or_number' => $p['or_number'],
                    'cash' => $p['cash'], 'gcash' => $p['gcash'], 'gcash_reference' => $p['gcash_reference'],
                    'paid_at' => $p['paid_at'], 'entered_late' => $p['entered_late'],
                ]];
                $money[$p['kind']]['cash'] += $p['cash'];
                $money[$p['kind']]['gcash'] += $p['gcash'];
            }
            if ($p['entered_late'] && ($onDay($p['paid_at']) || $onDay($p['entered_at']))) {
                $late[] = [[$p['paid_at'], $p['entered_at'], 1, $p['payment_id']], [
                    'kind' => 'payment', 'sale_id' => $sale['sale_id'], 'label' => $label, 'real_at' => $p['paid_at'], 'entered_at' => $p['entered_at'],
                ]];
            }
        }
        foreach ($sale['revisions'] as $r) {
            if (in_array($r['action'], ['correct', 'void', 'cancel'], true) && $onDay($r['effective_at'])) {
                $adjustments[] = [[$r['effective_at'], $r['revision_id']], adjustment_row($sale, $r)];
            }
        }
        if ($sale['entered_late'] && ($onDay($sale['received_at']) || $onDay($sale['entered_at']))) {
            $late[] = [[$sale['received_at'], $sale['entered_at'], 0, $sale['sale_id']], [
                'kind' => 'order', 'sale_id' => $sale['sale_id'], 'label' => $label, 'real_at' => $sale['received_at'], 'entered_at' => $sale['entered_at'],
            ]];
        }
    }
    $inOrder = function (array $keyed): array {
        usort($keyed, fn (array $x, array $y): int => $x[0] <=> $y[0]);
        return array_column($keyed, 1);
    };

    $cashIn = $money['payment']['cash'];
    $gcashIn = $money['payment']['gcash'];
    $cashOut = $money['refund']['cash'];
    $gcashOut = $money['refund']['gcash'];
    return [
        'day' => $start->format('Y-m-d'),
        'orders' => $orders,
        'full_service_count' => $fullService,
        'self_service_count' => count($counted) - $fullService,
        'orders_value' => array_sum(array_column($counted, 'booked_total')),
        'payments' => $inOrder($payments),
        'cash_in' => $cashIn,
        'gcash_in' => $gcashIn,
        'cash_out' => $cashOut,
        'gcash_out' => $gcashOut,
        'cash_net' => $cashIn - $cashOut,
        'gcash_net' => $gcashIn - $gcashOut,
        'net' => $cashIn + $gcashIn - $cashOut - $gcashOut,
        'adjustments' => $inOrder($adjustments),
        'unpaid_today' => array_values(array_filter($orders, fn (array $sale): bool => $sale['type'] === 'full-service'
            && $sale['state'] === 'active' && $sale['payment_status'] === 'Unpaid')),
        'late' => $inOrder($late),
    ];
}

// A correction, void or cancellation as the reports list it: its sale, the change, when it took effect, why, who
// made it, and the money that came in (positive) or went back (negative) with it, 0 for none.
function adjustment_row(array $sale, array $revision): array
{
    $amount = 0;
    foreach ($sale['payments'] as $p) {
        if ($p['revision_id'] === $revision['revision_id']) {
            $amount += $p['kind'] === 'refund' ? -$p['amount'] : $p['amount'];
        }
    }
    return [
        'sale_id' => $sale['sale_id'], 'label' => sale_label($sale), 'action' => $revision['action'],
        'effective_at' => $revision['effective_at'], 'reason' => $revision['reason'], 'staff' => $revision['staff'], 'amount' => $amount,
    ];
}

// The last five corrections, voids and cancellations, newest first, as the reports list them.
function recent_adjustments(PDO $db, DateTimeImmutable $now): array
{
    $picked = $db->query("SELECT revision_id, sale_id FROM SaleRevisions WHERE action IN ('correct', 'void', 'cancel')
        ORDER BY effective_at DESC, revision_id DESC LIMIT 5")->fetchAll(PDO::FETCH_KEY_PAIR);
    $sales = load_sales($db, array_values($picked), $now);
    $rows = [];
    foreach ($picked as $revisionId => $saleId) {
        $sale = $sales[(int) $saleId];
        foreach ($sale['revisions'] as $r) { // a list, in revision order
            if ($r['revision_id'] === (int) $revisionId) {
                $rows[] = adjustment_row($sale, $r);
            }
        }
    }
    return $rows;
}

// The owner's dashboard as of $now: today's daily report, the summary of the orders not yet claimed, this week's
// days, the last five corrections, voids and cancellations, and the active items with no price yet.
function owner_dashboard(PDO $db, DateTimeImmutable $now): array
{
    return [
        'today' => daily_report($db, $now, $now),
        'open' => open_orders_summary(open_orders($db, $now)),
        'week' => weekly_report($db, $now, $now)['days'],
        'recent_adjustments' => recent_adjustments($db, $now),
        'unpriced' => items_without_price($db),
    ];
}

// The Monday at 00:00, Manila time, of the week $day falls in. A week runs Monday to Sunday.
function week_start(DateTimeImmutable $day): DateTimeImmutable
{
    $midnight = $day->setTimezone(new DateTimeZone('Asia/Manila'))->setTime(0, 0);
    return $midnight->modify('-' . ((int) $midnight->format('N') - 1) . ' days');
}

// A week's dates as a heading, from its Monday: "Dec 7 – 13, 2026", "Nov 30 – Dec 6, 2026" or
// "Dec 28, 2026 – Jan 3, 2027". A no-break space keeps the dash with the date before it, so a heading that wraps
// breaks after the dash, never before it.
function week_label(DateTimeImmutable $start): string
{
    $end = $start->modify('+6 days');
    $to = "\u{00A0}– ";
    return match (true) {
        $start->format('Y') !== $end->format('Y') => $start->format('M j, Y') . $to . $end->format('M j, Y'),
        $start->format('n') !== $end->format('n') => $start->format('M j') . $to . $end->format('M j, Y'),
        default => $start->format('M j') . $to . $end->format('j, Y'),
    };
}

// The weekly sales report for the Monday-to-Sunday week $anyDay falls in, as of $now: seven daily
// reports side by side. Keys: start and end (Y-m-d); days, a row a day with day, full_service_count,
// self_service_count, orders_value, cash_in, gcash_in, cash_out, gcash_out, cash_net, gcash_net and net; totals, the
// same figures for the week; payments and adjustments, the week's in time order; late_count, each late entry once,
// though one can show on both the day it happened and the day it was entered; and late_days, the days (Y-m-d) whose
// daily reports list a late entry; cancelled_count, the orders received in the week that are now cancelled.
function weekly_report(PDO $db, DateTimeImmutable $anyDay, DateTimeImmutable $now): array
{
    $start = week_start($anyDay);
    $figures = ['full_service_count', 'self_service_count', 'orders_value', 'cash_in', 'gcash_in', 'cash_out', 'gcash_out', 'cash_net', 'gcash_net', 'net'];
    $days = [];
    $totals = array_fill_keys($figures, 0);
    $payments = [];
    $adjustments = [];
    $late = []; // keyed by the entry, so one seen on two days counts once
    $lateDays = [];
    $cancelledCount = 0;
    for ($i = 0; $i < 7; $i++) {
        $daily = daily_report($db, $start->modify("+$i days"), $now);
        $row = ['day' => $daily['day']];
        foreach ($figures as $key) {
            $row[$key] = $daily[$key];
            $totals[$key] += $daily[$key];
        }
        $days[] = $row;
        array_push($payments, ...$daily['payments']);
        array_push($adjustments, ...$daily['adjustments']);
        $cancelledCount += count(array_filter($daily['orders'], fn (array $sale): bool => $sale['state'] === 'cancelled'));
        foreach ($daily['late'] as $entry) {
            $late[implode('|', [$entry['kind'], $entry['sale_id'], $entry['real_at'], $entry['entered_at']])] = true;
        }
        if ($daily['late'] !== []) {
            $lateDays[] = $daily['day'];
        }
    }
    return [
        'start' => $start->format('Y-m-d'),
        'end' => $start->modify('+6 days')->format('Y-m-d'),
        'days' => $days,
        'totals' => $totals,
        'payments' => $payments,
        'adjustments' => $adjustments,
        'late_count' => count($late),
        'late_days' => $lateDays,
        'cancelled_count' => $cancelledCount,
    ];
}
