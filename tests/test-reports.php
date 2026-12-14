<?php
// The daily closing report: which day each number counts on. Every expected figure here was worked out by hand.
$t = fresh_db(); ['staff' => $s] = seed_staff($t);
$rfs = item_id($t, 'Regular Full Service'); $pfs = item_id($t, 'Premium Full Service');
$v = at('2026-12-09 10:00:00');                                                   // when the report is viewed
$c = new_order($t, $s, at('2026-12-07 17:00:00'));                                // 07-01
$h = new_order($t, $s, at('2026-12-07 17:30:00'));                                // 07-02
$a = new_order($t, $s, at('2026-12-08 09:00:00'), ['items' => [$rfs => 2], 'payment' => cash_payment(40000, '0101')]);   // 08-01
$b = new_order($t, $s, at('2026-12-08 10:00:00'), ['items' => [$pfs => 1]]);                                             // 08-02
record_payment($t, $s, $c, ['or_number' => '0102', 'cash' => 10000, 'gcash' => 10000, 'gcash_ref' => 'G1', 'paid_at' => null], at('2026-12-08 08:30:00'));
$d = create_self_service_sale($t, $s, ['items' => [item_id($t, 'Regular Wash') => 1, item_id($t, 'Regular Dry') => 1], 'payment' => ['or_number' => '0103', 'cash' => 0, 'gcash' => 14500, 'gcash_ref' => 'G2', 'paid_at' => null], 'late' => null], at('2026-12-08 11:00:00'));
$e = new_order($t, $s, at('2026-12-08 12:00:00'));                                // 08-03
cancel_order($t, $s, $e, 'Duplicate entry', at('2026-12-08 12:30:00'));
correct_order($t, $s, $a, [$rfs => 3], 'Added a load', cash_payment(20000, '0104'), at('2026-12-08 15:00:00'));
record_payment($t, $s, $b, cash_payment(22000, '0105'), at('2026-12-08 23:59:59'));
record_payment($t, $s, $h, cash_payment(20000, '0106'), at('2026-12-09 00:00:00'));
$i = new_order($t, $s, at('2026-12-09 08:00:00'), ['late' => ['received_at' => at('2026-12-08 13:00:00'), 'paper_or' => '0099']]);  // 08-04
$r = daily_report($t, at('2026-12-08 00:00:00'), $v);
$ors = array_column($r['payments'], 'or_number');
check('orders received, cancelled left out', $r['full_service_count'] === 3 && $r['self_service_count'] === 1);
check('order value = booked totals on the drop-off day', $r['orders_value'] === 40000 + 22000 + 14500 + 20000);
check('cash and GCash collected, split parts apart', $r['cash_in'] === 40000 + 10000 + 20000 + 22000 && $r['gcash_in'] === 10000 + 14500);
check('net collected', $r['net'] === 116500);
check('collections include payments for earlier orders', in_array('0102', $ors, true));
check('a payment at 11:59:59 PM counts; one at midnight does not', in_array('0105', $ors, true) && !in_array('0106', $ors, true));
check('every order of the day is listed, cancelled ones flagged', array_column($r['orders'], 'sale_id') === [$a, $b, $d, $e, $i]);
check('adjustments with their reasons and amounts', array_column($r['adjustments'], 'reason') === ['Duplicate entry', 'Added a load'] && $r['adjustments'][1]['amount'] === 20000);
check("the day's orders still unpaid, as of viewing", array_column($r['unpaid_today'], 'sale_id') === [$i]);
check('still owed on all open orders, as of viewing (the daily page works it out)', open_orders_summary(open_orders($t, $v))['still_owed'] === 20000);
check('the late order counts on its real day and is listed as late', $r['late'] === [['kind' => 'order', 'sale_id' => $i, 'label' => '08-04', 'real_at' => '2026-12-08 13:00:00', 'entered_at' => '2026-12-09 08:00:00']]);

// The day a report is for, read from the address (?date=), the same way on the daily and the weekly report.
check('a report day is read from the address, from midnight', report_day('2026-12-08', $v)->format('Y-m-d H:i:s') === '2026-12-08 00:00:00');
check('…today when none is given', report_day('', $v)->format('Y-m-d H:i:s') === '2026-12-09 00:00:00');
check('…and refused when it is not a real day, or comes after today', throws(fn () => report_day('2026-02-30', $v), 'Pick a date.')
    && throws(fn () => report_day('Dec 8', $v), 'Pick a date.') && throws(fn () => report_day('2026-12-10', $v), 'Pick a day up to today.'));

// The weekly sales report: seven daily reports, Monday to Sunday, on the same fixture.
check('a week runs Monday to Sunday', week_start(at('2026-12-08 15:00:00'))->format('Y-m-d H:i:s') === '2026-12-07 00:00:00' && week_start(at('2026-12-13 23:59:59'))->format('Y-m-d') === '2026-12-07' && week_start(at('2026-12-14 00:00:00'))->format('Y-m-d') === '2026-12-14');
$w = weekly_report($t, at('2026-12-10 00:00:00'), $v);
check('seven days, Monday first', array_column($w['days'], 'day') === ['2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11', '2026-12-12', '2026-12-13']);
check("Tuesday's row matches the daily report", $w['days'][1]['cash_in'] === 92000 && $w['days'][1]['orders_value'] === 96500 && $w['days'][1]['full_service_count'] === 3);
check('Monday holds the two orders from the 7th', $w['days'][0]['full_service_count'] === 2);
check('the midnight payment lands on Wednesday', $w['days'][2]['cash_in'] === 20000);
check('totals add up the days', $w['totals']['net'] === array_sum(array_column($w['days'], 'net')));
check('a late entry is counted once in the week', $w['late_count'] === 1);
check('…and the days whose daily reports list it are named, in order', $w['late_days'] === ['2026-12-08', '2026-12-09']);
// The dash keeps to the date before it, so a heading that wraps does so after the dash, never before it.
check('a week is named by its dates, across a month and a year', week_label(week_start(at('2026-12-08 12:00:00'))) === "Dec 7\u{00A0}– 13, 2026"
    && week_label(at('2026-11-30 00:00:00')) === "Nov 30\u{00A0}– Dec 6, 2026" && week_label(at('2026-12-28 00:00:00')) === "Dec 28, 2026\u{00A0}– Jan 3, 2027");

// The tables both reports share: the weekly one gives each time its day.
$refund = ['sale_id' => 9, 'label' => '08-09', 'kind' => 'refund', 'or_number' => null, 'cash' => 40000, 'gcash' => 0, 'gcash_reference' => null, 'paid_at' => '2026-12-08 17:16:00', 'entered_late' => false];
$table = report_payments_table(array_merge($w['payments'], [$refund]), 'short', 'payments-title');
check('the payments table: each time with its day on the week, OR and GCash reference, a refund after a minus', str_contains($table, 'Dec 8, 11:59 PM') && str_contains($table, '>0105<') && str_contains($table, '>G2<')
    && str_contains($table, '<span class="muted">Refund</span>') && str_contains($table, '−₱400.00') && str_contains($table, 'aria-labelledby="payments-title"'));
// On a phone the staff closing up check the money first; the OR number comes last. Each row is named by its order,
// with the time under it in the same link: one narrow column, which stays in view while the rest scrolls.
// The time has its own class: report-when is the date heading at the top of a report.
check('the payments table puts the money first: the order with its time, Cash, GCash and its reference, then the OR', str_contains($table,
    '<th scope="col">Order or sale</th><th scope="col" class="num">Cash</th><th scope="col" class="num">GCash</th><th scope="col">GCash ref</th><th scope="col">OR</th>')
    && str_contains($table, '<span class="muted">Refund</span></td></tr>') && str_contains($table, '>08-02<span class="report-under">Dec 8, 11:59 PM</span></a></td>'));
// Every correction, void and cancellation as a list, so its reason shows in full on a phone, without scrolling sideways.
$list = report_changes_list($w['adjustments'], 'time', 'changes-title');
check('the changes list: each change in words with its reason in full, who and when, and the money it moved', str_contains($list, '<ul class="adjust-list" aria-labelledby="changes-title">')
    && str_contains($list, '>Cancelled<') && str_contains($list, '<p class="adjust-reason">Duplicate entry</p>') && str_contains($list, '>Corrected<')
    && str_contains($list, '+₱200.00') && str_contains($list, '3:00 PM · ') && !str_contains($list, 'Dec 8, 3:00 PM'));
check('…a change that moved no money shows a dash for it, as the tables do', substr_count($list, 'adjust-money') === 2
    && str_contains($list, '<span class="adjust-money"><span class="muted">—</span></span>'));
$silent = ['sale_id' => 9, 'label' => '08-09', 'action' => 'void', 'effective_at' => '2026-12-08 17:16:00', 'reason' => '', 'staff' => 'staff', 'amount' => -40000];
$list = report_changes_list([$silent], 'short', 'changes-title');
check('…a change with no reason says so, and the week gives each time its day', str_contains($list, '<span class="muted">No reason given</span>')
    && str_contains($list, '−₱400.00') && str_contains($list, 'Dec 8, 5:16 PM · staff'));

// The money tiles the reports and the dashboard share: Cash and GCash are what the cash drawer and the GCash app
// should hold, each less its own refunds, with what came in and what went back under it when anything went back;
// Net collected is the two together.
$tiles = report_money_tiles(['cash_in' => 163500, 'cash_out' => 22000, 'gcash_in' => 45000, 'gcash_out' => 0]);
check('the Cash tile is the drawer: the cash in less the cash refunded, with both under it', str_contains($tiles,
    '<div class="kpi kpi-money"><b class="money">₱1,415.00</b><span>Cash</span><span>₱1,635.00 in</span><span>₱220.00 refunded</span></div>'));
check('…GCash with nothing refunded shows only its amount', str_contains($tiles, '<div class="kpi kpi-money"><b class="money">₱450.00</b><span>GCash</span></div>'));
check('…and Net collected is the two together', str_contains($tiles, '<div class="kpi kpi-money kpi-net"><b class="money">₱1,865.00</b><span>Net collected</span></div>'));

// The owner's dashboard and its weekly chart.
$dash = owner_dashboard($t, $v);
check("today's figures come from the daily report", $dash['today']['cash_in'] === 20000);
check('the open-order summary', $dash['open']['still_owed'] === 20000);
check('recent adjustments, newest first', array_column($dash['recent_adjustments'], 'reason') === ['Added a load', 'Duplicate entry']);
check('every item has a price, so no banner', $dash['unpriced'] === []);
set_item_price($t, item_id($t, 'Bleach'), null);
check('…and an item whose price is cleared shows there', owner_dashboard($t, $v)['unpriced'] === ['Bleach']);
set_item_price($t, item_id($t, 'Bleach'), 1000);
$svg = weekly_chart_svg($w['days']);
check('the chart draws seven labelled bars', substr_count($svg, 'class="bar"') === 7 && str_contains($svg, 'Mon') && str_contains($svg, 'Sun'));
check('an empty week still draws', substr_count(weekly_chart_svg(array_map(fn ($d) => ['net' => 0] + $d, $w['days'])), 'class="bar"') === 7);
check('the chart is one image, named by a summary of its figures', str_contains($svg, 'role="img"') && preg_match('#<title id="[^"]+">Net collected[^<]*₱1,365\.00 in all[^<]*</title>#u', $svg) === 1);
$down = $w['days'];
$down[3]['net'] = -40000;
$svgDown = weekly_chart_svg($down);
check('a day that paid back more than it took in hangs below the line', substr_count($svgDown, 'class="bar"') === 7 && !str_contains($svgDown, 'height="-') && str_contains($svgDown, '−₱'));
$svgToday = weekly_chart_svg($w['days'], '2026-12-09');
check('today is marked on the chart, and the days to come are quiet', preg_match('#class="day is-today"[^>]*>Wed<#', $svgToday) === 1 && preg_match('#class="day is-ahead"[^>]*>Thu<#', $svgToday) === 1);

// What the drawer and the GCash app hold on a day with refunds: each way of paying, less its own refunds.
$t = fresh_db(); ['staff' => $s] = seed_staff($t);
$rfs = item_id($t, 'Regular Full Service');
$gcash = fn (string $or, string $ref): array => ['or_number' => $or, 'cash' => 0, 'gcash' => 20000, 'gcash_ref' => $ref, 'paid_at' => null];
$p = new_order($t, $s, at('2026-12-14 09:00:00'), ['items' => [$rfs => 2], 'payment' => cash_payment(40000, '0201')]);   // 14-01: ₱400 in cash
$g = new_order($t, $s, at('2026-12-14 10:00:00'), ['payment' => $gcash('0202', 'G9')]);                                 // 14-02: ₱200 by GCash
correct_order($t, $s, $p, [$rfs => 1], 'Entered as 2 loads; it was 1 load.', cash_payment(20000, ''), at('2026-12-14 11:00:00'));  // ₱200 back in cash
void_order($t, $s, $g, 'Wrong customer', $gcash('', 'G9R'), at('2026-12-14 12:00:00'));                                 // ₱200 back by GCash
$r = daily_report($t, at('2026-12-14 00:00:00'), at('2026-12-14 18:00:00'));
check('the cash drawer holds the cash in less the cash refunded, and the GCash app the same', $r['cash_net'] === 20000 && $r['gcash_net'] === 0 && $r['net'] === 20000);
$w = weekly_report($t, at('2026-12-14 00:00:00'), at('2026-12-14 18:00:00'));
check("…and the week's totals keep each part", [$w['totals']['cash_in'], $w['totals']['cash_out'], $w['totals']['cash_net'], $w['totals']['gcash_in'], $w['totals']['gcash_out'], $w['totals']['gcash_net']]
    === [40000, 20000, 20000, 20000, 20000, 0] && $w['days'][0]['cash_net'] === 20000);

// The weekly note on cancelled orders follows the week the order was received.
$t = fresh_db(); ['staff' => $s] = seed_staff($t);
$x = new_order($t, $s, at('2026-11-30 09:00:00'));                              // received Monday, Nov 30
cancel_order($t, $s, $x, 'Customer changed mind', at('2026-12-08 10:00:00'));  // cancelled the Tuesday after
$cancelled = fn (string $monday): int => weekly_report($t, at("$monday 00:00:00"), at('2026-12-08 18:00:00'))['cancelled_count'];
check('a cancelled order is noted in the week it was received, not the week it was cancelled', $cancelled('2026-11-30') === 1 && $cancelled('2026-12-07') === 0);
