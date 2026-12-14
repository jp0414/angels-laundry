<?php
// The weekly sales report, for staff and the owner: the Monday-to-Sunday week in figures,
// a row a day with the week's totals at the foot (Net first, then the Cash and GCash that make it up), every
// correction, void and cancellation with its reason, how many entries were made late and on which days, then every
// payment and refund with its OR number and GCash reference, folded away until asked for, worked out by
// weekly_report() in app/reports.php. ?date=Y-m-d picks any day of the week, today by default; a date that can't be
// read, or a day after today, shows this week with the reason under the picker. Each day opens its daily report.
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'staff', 'owner');
$now = now();
$isStaff = $me['role'] === 'staff';

$errors = []; // 'date' => why the typed day was refused; this week shows instead
try {
    $day = report_day(get_param('date'), $now);
} catch (InvalidArgumentException $e) {
    $errors['date'] = $e->getMessage();
    $day = report_day('', $now);
}
$today = report_day('', $now);
$report = weekly_report($db, $day, $now);
$start = week_start($day);

$weekUrl = fn (DateTimeImmutable $d): string => url('reports/weekly.php?date=' . $d->format('Y-m-d'));
$previous = $start->modify('-7 days');
$next = $start->modify('+7 days');
$next = $next <= $today ? $next : null;
$totals = $report['totals'];
$received = $totals['full_service_count'] + $totals['self_service_count'];
$cancelled = $report['cancelled_count'] > 0; // orders received this week and since cancelled: the counts leave them out
$late = $report['late_count'];
// The days whose daily reports list the late entries, each a link to that report: "Mon, Nov 30 and Tue, Dec 1".
$lateDays = array_map(fn (string $d): string => '<a href="' . e(url('reports/daily.php?date=' . $d)) . '">' . e((new DateTimeImmutable($d))->format('D, M j')) . '</a>', $report['late_days']);
$lateDays = count($lateDays) > 1 ? implode(', ', array_slice($lateDays, 0, -1)) . ' and ' . end($lateDays) : implode('', $lateDays);
// What the folded payments hold: "40 payments and 2 refunds", "1 payment".
$refundCount = count(array_filter($report['payments'], fn (array $p): bool => $p['kind'] === 'refund'));
$paymentCount = count($report['payments']) - $refundCount;
$counted = fn (int $n, string $one): string => $n . ' ' . $one . ($n === 1 ? '' : 's');
$folded = implode(' and ', array_filter([$paymentCount > 0 ? $counted($paymentCount, 'payment') : '', $refundCount > 0 ? $counted($refundCount, 'refund') : '']));

// A day's figure in the table: money or a count, a zero quieter than the rest, and a dash for a day still to come.
$cell = function (int $value, bool $money, bool $ahead): string {
    $class = $money ? 'money' : 'num';
    if ($ahead) {
        return '<td class="' . $class . '">' . report_none() . '</td>';
    }
    return '<td class="' . $class . ($value === 0 ? ' muted' : '') . '">' . ($money ? e(peso($value)) : $value) . '</td>';
};
// The figures of a row, in the order of the table's columns: Net first, so a phone shows it without scrolling, then
// the Cash and GCash that make it up (each less its own refunds, like the tiles).
$figures = ['net' => true, 'cash_net' => true, 'gcash_net' => true, 'full_service_count' => false, 'self_service_count' => false, 'orders_value' => true];

// On the staff's phone the top bar says "Weekly": "Weekly report" would take two lines beside the clock.
page_header('Weekly report', ['me' => $me, 'heading' => $isStaff ? 'Weekly' : 'Weekly report', 'active' => $isStaff ? 'reports' : 'weekly']);
?>
<div class="report">
    <div class="report-head">
        <nav class="report-nav" aria-label="Week">
            <a class="btn btn-quiet report-step" href="<?= e($weekUrl($previous)) ?>"><?= icon('back') ?><span class="visually-hidden">Previous week, <?= e(week_label($previous)) ?></span></a>
            <h2><?= e(week_label($start)) ?></h2>
<?php if ($next !== null): ?>
            <a class="btn btn-quiet report-step" href="<?= e($weekUrl($next)) ?>"><?= icon('next') ?><span class="visually-hidden">Next week, <?= e(week_label($next)) ?></span></a>
<?php else: ?>
            <span class="report-step" aria-hidden="true"></span>
<?php endif; ?>
        </nav>
        <form class="field report-pick" method="get" action="<?= e(url('reports/weekly.php')) ?>">
            <label for="date">Show the week of</label>
            <input id="date" name="date" type="date" value="<?= e($day->format('Y-m-d')) ?>" max="<?= e($today->format('Y-m-d')) ?>"<?= field_attrs($errors, 'date', 'date', false) ?>>
            <button class="btn btn-secondary" type="submit">Show</button>
<?php if (isset($errors['date'])): ?>
            <div class="alert alert-error" id="date-error" role="alert"><?= e($errors['date']) ?></div>
<?php endif; ?>
        </form>
    </div>

    <section class="report-figures" aria-label="The week in figures">
        <div class="report-tiles">
            <?= report_money_tiles($totals) ?>
            <div class="kpi"><b><?= $received ?></b><span>Orders received</span><span><?= $totals['full_service_count'] ?> full service</span><span><?= $totals['self_service_count'] ?> self-service</span></div>
            <div class="kpi kpi-money"><b class="money"><?= e(peso($totals['orders_value'])) ?></b><span>Value of orders received</span></div>
        </div>
    </section>

    <section aria-labelledby="days-title">
        <h2 class="details-title" id="days-title">Day by day</h2>
        <div class="table-wrap">
            <table class="table report-table report-days" aria-labelledby="days-title">
                <thead><tr><th scope="col">Day</th><th scope="col" class="num">Net</th><th scope="col" class="num">Cash</th><th scope="col" class="num">GCash</th><th scope="col" class="num">Full service</th><th scope="col" class="num">Self-service</th><th scope="col" class="num">Order value</th></tr></thead>
                <tbody>
<?php foreach ($report['days'] as $i => $row): $date = $start->modify("+$i days"); $ahead = $date > $today; ?>
                    <tr>
                        <th scope="row"><?= $ahead ? '<span class="muted">' . e($date->format('D, M j')) . '</span>' : '<a href="' . e(url('reports/daily.php?date=' . $row['day'])) . '">' . e($date->format('D, M j')) . '</a>' ?></th>
<?php foreach ($figures as $key => $money): ?>
                        <?= $cell($row[$key], $money, $ahead) ?>

<?php endforeach; ?>
                    </tr>
<?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row"><?= $start->modify('+6 days') < $today ? 'Week' : 'Week so far' ?></th>
<?php foreach ($figures as $key => $money): ?>
                        <?= $cell($totals[$key], $money, false) ?>

<?php endforeach; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
<?php if ($cancelled): ?>
        <p class="report-note">Cancelled orders are not counted.</p>
<?php endif; ?>
    </section>

    <section aria-labelledby="changes-title">
        <h2 class="details-title" id="changes-title">Corrections, voids and cancellations</h2>
<?php if ($report['adjustments'] === []): ?>
        <p class="card details-none">No corrections, voids or cancellations this week.</p>
<?php else: ?>
        <?= report_changes_list($report['adjustments'], 'short', 'changes-title') ?>
<?php endif; ?>
    </section>

    <section aria-labelledby="late-title">
        <h2 class="details-title" id="late-title">Entered late</h2>
<?php if ($late === 0): ?>
        <p class="card details-none">Nothing was entered late this week.</p>
<?php else: ?>
<?php $oneDay = count($report['late_days']) === 1; // "The daily report for Mon, Nov 30 lists them" ?>
        <p class="card details-none"><?= ($late === 1 ? '<b>1</b> entry was' : '<b>' . $late . '</b> entries were') . ' made late this week. The daily '
            . ($oneDay ? 'report' : 'reports') . ' for ' . $lateDays . ' ' . ($oneDay ? 'lists' : 'list') . ($late === 1 ? ' it, with when it happened' : ' them, with when each happened')
            . ' and when it was entered.' ?></p>
<?php endif; ?>
    </section>

    <section aria-labelledby="payments-title">
        <h2 class="details-title" id="payments-title">Payments and refunds</h2>
<?php if ($report['payments'] === []): ?>
        <p class="card details-none">No payments or refunds this week.</p>
<?php else: // folded: a week runs to about 90 rows, and the tiles and days above already sum them ?>
        <details class="report-fold">
            <summary class="btn btn-secondary"><span><span class="fold-show">Show</span><span class="fold-hide">Hide</span> <?= e($folded) ?></span></summary>
            <?= report_payments_table($report['payments'], 'short', 'payments-title') ?>
        </details>
<?php endif; ?>
    </section>
</div>
<?php page_footer();
