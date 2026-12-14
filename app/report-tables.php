<?php
// What the daily and weekly reports share, each row opening its order: the table of every payment and refund, and the
// list of every correction, void and cancellation (the dashboard shows its last five the same way). $when is the
// fmt_time() style of the times: 'time' on the daily report, 'short' (with the day) on the weekly one and the
// dashboard. $titleId is the id of the heading the table or list is labelled by.

// A sale's code (or "Self-service #4"), opening its details; $under is a small second line inside the same link,
// such as the time of a payment, so the whole cell is one tap.
function report_order_link(int $saleId, string $label, string $under = ''): string
{
    return '<a href="' . e(url('orders/view.php?id=' . $saleId)) . '">' . e($label)
        . ($under === '' ? '' : '<span class="report-under">' . e($under) . '</span>') . '</a>';
}

// A muted dash, for a cell with nothing in it.
function report_none(): string
{
    return '<span class="muted">—</span>';
}

// Every payment and refund: its order with the time under it (flagged when it was entered late), its cash and GCash
// parts, the GCash reference and the OR number. The order and its time are one narrow column, which stays in view
// on a phone while the money scrolls past it; the money comes right after, so the staff closing up see it before the
// table scrolls. A refund reads "Refund" for its OR and has its parts after a minus; an empty part is a dash.
function report_payments_table(array $payments, string $when, string $titleId): string
{
    $rows = '';
    foreach ($payments as $pay) {
        $refund = $pay['kind'] === 'refund';
        $part = fn (int $centavos): string => $centavos === 0 ? report_none() : ($refund ? '−' : '') . e(peso($centavos));
        $rows .= '<tr>'
            . '<td>' . report_order_link($pay['sale_id'], $pay['label'], fmt_time($pay['paid_at'], $when))
            . ($pay['entered_late'] ? ' ' . badge('Entered late') : '') . '</td>'
            . '<td class="money">' . $part($pay['cash']) . '</td>'
            . '<td class="money">' . $part($pay['gcash']) . '</td>'
            . '<td>' . ($pay['gcash_reference'] === null || $pay['gcash_reference'] === '' ? report_none() : e($pay['gcash_reference'])) . '</td>'
            . '<td>' . ($refund ? '<span class="muted">Refund</span>' : e($pay['or_number'])) . '</td>'
            . "</tr>\n";
    }
    return '<div class="table-wrap"><table class="table report-table" aria-labelledby="' . e($titleId) . '">'
        . '<thead><tr><th scope="col">Order or sale</th><th scope="col" class="num">Cash</th>'
        . '<th scope="col" class="num">GCash</th><th scope="col">GCash ref</th><th scope="col">OR</th></tr></thead>'
        . "\n<tbody>\n" . $rows . "</tbody></table></div>\n";
}

// The money tiles the daily and weekly reports and the dashboard share, from a report's cash_in, cash_out, gcash_in
// and gcash_out: Cash and GCash, each what is left of it after its own refunds (what the cash drawer, and the GCash
// app, should hold at closing), with what came in and what went back on lines of their own under it when anything
// went back; then Net collected, the two together.
function report_money_tiles(array $money): string
{
    $tile = function (string $label, int $in, int $out): string {
        return '<div class="kpi kpi-money"><b class="money">' . e(peso($in - $out)) . '</b><span>' . $label . '</span>'
            . ($out === 0 ? '' : '<span>' . e(peso($in)) . ' in</span><span>' . e(peso($out)) . ' refunded</span>') . '</div>';
    };
    $net = $money['cash_in'] - $money['cash_out'] + $money['gcash_in'] - $money['gcash_out'];
    return $tile('Cash', $money['cash_in'], $money['cash_out'])
        . $tile('GCash', $money['gcash_in'], $money['gcash_out'])
        . '<div class="kpi kpi-money kpi-net"><b class="money">' . e(peso($net)) . '</b><span>Net collected</span></div>';
}

// A correction, void or cancellation in words, as a badge.
function report_change_badge(string $action): string
{
    return badge(['correct' => 'Corrected', 'void' => 'Voided', 'cancel' => 'Cancelled'][$action]);
}

// The money a change took in or paid back: "+₱200.00" or "−₱400.00"; none gives "".
function report_moved(int $centavos): string
{
    return $centavos === 0 ? '' : ($centavos > 0 ? '+' : '−') . peso(abs($centavos));
}

// Every correction, void and cancellation, as a list rather than a table, so its reason shows in full on a phone: the
// order and the change in words, with the money it took in (+) or paid back (−) beside them, a dash when it moved
// none; the reason ("No reason given" when there is none); then when and by whom. On the owner's laptop each is one
// line.
function report_changes_list(array $adjustments, string $when, string $titleId): string
{
    $items = '';
    foreach ($adjustments as $adj) {
        $reason = $adj['reason'] === null || $adj['reason'] === '' ? '<span class="muted">No reason given</span>' : e($adj['reason']);
        $items .= '<li class="adjust">'
            . '<p class="adjust-top">' . report_order_link($adj['sale_id'], $adj['label']) . ' ' . report_change_badge($adj['action']) . '</p>'
            . ($adj['amount'] === 0 ? '<span class="adjust-money">' . report_none() . '</span>' : '<b class="money adjust-money">' . e(report_moved($adj['amount'])) . '</b>')
            . '<p class="adjust-reason">' . $reason . '</p>'
            . '<p class="adjust-meta">' . e(fmt_time($adj['effective_at'], $when)) . ' · ' . e($adj['staff']) . '</p>'
            . "</li>\n";
    }
    return '<ul class="adjust-list" aria-labelledby="' . e($titleId) . "\">\n" . $items . "</ul>\n";
}
