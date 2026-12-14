<?php
// The daily closing report, for staff and the owner: one day's money in and out, its orders,
// the changes made and what was entered late, worked out by daily_report() in app/reports.php. The Cash and GCash
// tiles are what the cash drawer and the GCash app should hold at closing, each less its own refunds; the payments
// that back them come first under the tiles. ?date=Y-m-d picks the day, today by default; a date that can't be read,
// or a day after today, shows today with the reason under the day picker. Under the day, a link opens its week's
// report. What is still unpaid or owed is as of now, and says so.
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'staff', 'owner');
$now = now();
$isStaff = $me['role'] === 'staff';

$errors = []; // 'date' => why the typed day was refused; today shows instead
try {
    $day = report_day(get_param('date'), $now);
} catch (InvalidArgumentException $e) {
    $errors['date'] = $e->getMessage();
    $day = report_day('', $now);
}
$today = report_day('', $now);
$report = daily_report($db, $day, $now);
$stillOwed = open_orders_summary(open_orders($db, $now))['still_owed'];

$dayUrl = fn (DateTimeImmutable $d): string => url('reports/daily.php?date=' . $d->format('Y-m-d'));
$previous = $day->modify('-1 day');
$next = $day < $today ? $day->modify('+1 day') : null;
$asOf = fmt_time($now, 'short');
$received = $report['full_service_count'] + $report['self_service_count'];
$cancelled = array_filter($report['orders'], fn (array $sale): bool => $sale['state'] === 'cancelled') !== [];

page_header('Daily report', ['me' => $me, 'active' => $isStaff ? 'reports' : 'daily']);
?>
<div class="report">
    <div class="report-head">
        <div class="report-when">
            <nav class="report-nav" aria-label="Day">
                <a class="btn btn-quiet report-step" href="<?= e($dayUrl($previous)) ?>"><?= icon('back') ?><span class="visually-hidden">Previous day, <?= e(fmt_time($previous, 'date')) ?></span></a>
                <h2><?= e(fmt_time($day, 'date')) ?></h2>
<?php if ($next !== null): ?>
                <a class="btn btn-quiet report-step" href="<?= e($dayUrl($next)) ?>"><?= icon('next') ?><span class="visually-hidden">Next day, <?= e(fmt_time($next, 'date')) ?></span></a>
<?php else: ?>
                <span class="report-step" aria-hidden="true"></span>
<?php endif; ?>
            </nav>
            <a class="btn btn-quiet report-up" href="<?= e(url('reports/weekly.php?date=' . $day->format('Y-m-d'))) ?>"><?= icon('calendar') ?>Week of <?= e(week_label(week_start($day))) ?></a>
        </div>
        <form class="field report-pick" method="get" action="<?= e(url('reports/daily.php')) ?>">
            <label for="date">Show another day</label>
            <input id="date" name="date" type="date" value="<?= e($day->format('Y-m-d')) ?>" max="<?= e($today->format('Y-m-d')) ?>"<?= field_attrs($errors, 'date', 'date', false) ?>>
            <button class="btn btn-secondary" type="submit">Show</button>
<?php if (isset($errors['date'])): ?>
            <div class="alert alert-error" id="date-error" role="alert"><?= e($errors['date']) ?></div>
<?php endif; ?>
        </form>
    </div>

    <section class="report-figures" aria-label="The day in figures">
        <div class="report-tiles">
            <?= report_money_tiles($report) ?>
            <div class="kpi"><b><?= $received ?></b><span>Orders received</span><span><?= $report['full_service_count'] ?> full service</span><span><?= $report['self_service_count'] ?> self-service</span></div>
            <div class="kpi kpi-money"><b class="money"><?= e(peso($report['orders_value'])) ?></b><span>Value of orders received</span></div>
        </div>
        <p class="owed">Still owed on all orders not yet claimed, as of <?= e($asOf) ?>: <b class="money"><?= e(peso($stillOwed)) ?></b></p>
    </section>

    <section aria-labelledby="payments-title">
        <h2 class="details-title" id="payments-title">Payments and refunds</h2>
<?php if ($report['payments'] === []): ?>
        <p class="card details-none">No payments or refunds this day.</p>
<?php else: ?>
        <?= report_payments_table($report['payments'], 'time', 'payments-title') ?>
<?php endif; ?>
    </section>

    <section aria-labelledby="orders-title">
        <h2 class="details-title" id="orders-title">Orders received</h2>
<?php if ($report['orders'] === []): ?>
        <p class="card details-none">No orders or self-service sales were received this day.</p>
<?php else: ?>
        <div class="table-wrap">
            <table class="table report-table" aria-labelledby="orders-title">
                <thead><tr><th scope="col">Order or sale</th><th scope="col">Payment</th><th scope="col" class="num">Total</th></tr></thead>
                <tbody>
<?php foreach ($report['orders'] as $sale): ?>
                    <tr>
                        <td><?= report_order_link($sale['sale_id'], sale_label($sale)) . ($sale['entered_late'] ? ' ' . badge('Entered late') : '') ?></td>
                        <td><?= match ($sale['state']) {
                            'cancelled' => badge('Cancelled'),
                            'voided' => badge('Voided') . ' ' . badge('Refunded'),
                            default => badge($sale['payment_status']),
                        } ?></td>
                        <td class="money<?= $sale['state'] === 'cancelled' ? ' muted' : '' ?>"><?= e(peso($sale['booked_total'])) ?></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
<?php if ($cancelled): ?>
        <p class="report-note">Cancelled orders are listed but not counted.</p>
<?php endif; ?>
<?php endif; ?>
    </section>

    <section aria-labelledby="changes-title">
        <h2 class="details-title" id="changes-title">Corrections, voids and cancellations</h2>
<?php if ($report['adjustments'] === []): ?>
        <p class="card details-none">No corrections, voids or cancellations this day.</p>
<?php else: ?>
        <?= report_changes_list($report['adjustments'], 'time', 'changes-title') ?>
<?php endif; ?>
    </section>

    <section aria-labelledby="unpaid-title">
        <h2 class="details-title" id="unpaid-title">Still unpaid from this day</h2>
<?php if ($report['unpaid_today'] === []): ?>
        <p class="card details-none">Every order from this day is paid, as of <?= e($asOf) ?>.</p>
<?php else: ?>
        <div class="table-wrap">
            <table class="table report-table" aria-labelledby="unpaid-title">
                <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col" class="num">Still owed</th></tr></thead>
                <tbody>
<?php foreach ($report['unpaid_today'] as $sale): ?>
                    <tr>
                        <td><?= report_order_link($sale['sale_id'], sale_label($sale)) ?></td>
                        <td><?= $sale['customer'] === null ? '<span class="muted">(deleted customer)</span>' : e($sale['customer']['customer_name']) ?></td>
                        <td class="money"><?= e(peso(max(0, $sale['total'] - $sale['net_paid']))) ?></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="report-note">As of <?= e($asOf) ?>.</p>
<?php endif; ?>
    </section>

    <section aria-labelledby="late-title">
        <h2 class="details-title" id="late-title">Entered late</h2>
<?php if ($report['late'] === []): ?>
        <p class="card details-none">Nothing was entered late this day.</p>
<?php else: ?>
        <div class="table-wrap">
            <table class="table report-table" aria-labelledby="late-title">
                <thead><tr><th scope="col">Order or sale</th><th scope="col">Happened</th></tr></thead>
                <tbody>
<?php foreach ($report['late'] as $entry): // sale_label() names a sale "Self-service #4" and an order by its code ?>
                    <tr>
                        <td><?= report_order_link($entry['sale_id'], $entry['label'], $entry['kind'] === 'payment' ? 'Payment' : (str_starts_with($entry['label'], 'Self-service') ? 'Sale' : 'Order')) ?></td>
                        <td><span class="nowrap"><?= e(fmt_time($entry['real_at'], 'short')) ?></span><span class="report-under">Entered <?= e(fmt_time($entry['entered_at'], 'short')) ?></span></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
<?php endif; ?>
    </section>
</div>
<?php page_footer();
