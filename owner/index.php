<?php
// The owner's dashboard (screen 15), worked out by owner_dashboard() in app/reports.php: two groups of tiles, kept
// apart because they count different times. Today: Cash and GCash (each less its own refunds, as the daily report
// has them), Net collected and the orders received with their value. Not yet claimed, as of now: how many, how many
// are overdue and what is still owed on them, each opening the list of those orders (owner/open.php; Overdue opens
// its own tab). Then this week's net collected as columns with every number in a table beside them (under them on a
// phone), and the last five corrections, voids and cancellations with their reasons. Each part links to the page it
// comes from. While an active item has no price, a note at the top names it and links to the Price list.
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'owner');
$now = now();
$dash = owner_dashboard($db, $now);
$today = $dash['today'];
$open = $dash['open'];
$week = $dash['week'];
$unpriced = $dash['unpriced'];

$start = week_start($now);
$received = $today['full_service_count'] + $today['self_service_count'];
$notYetClaimed = array_sum($open['counts']);
$openUrl = url('owner/open.php');
// A tile that opens the list of orders not yet claimed when it has something to show there, plain when it is 0.
$openTile = fn (bool $any, string $href, string $class, string $inner): string => $any
    ? '<a class="' . $class . ' kpi-link" href="' . e($href) . '">' . $inner . '</a>'
    : '<div class="' . $class . '">' . $inner . '</div>';
$weekNet = array_sum(array_column($week, 'net'));

page_header('Dashboard', ['me' => $me, 'active' => 'dashboard']);
?>
<?php if ($unpriced !== []): ?>
<div class="alert alert-banner">
    <p>Items with no price yet: <?= e(implode(', ', $unpriced)) ?>. They can't be picked in Order Entry until you set a price.
        <a href="<?= e(url('owner/prices.php')) ?>">Set prices</a></p>
</div>
<?php endif; ?>
<div class="dash">
    <section class="dash-today" aria-labelledby="today-title">
        <div class="dash-head">
            <h2 class="details-title" id="today-title">Today</h2>
            <a class="btn btn-quiet dash-more" href="<?= e(url('reports/daily.php')) ?>">Daily report<?= icon('next') ?></a>
        </div>
        <div class="report-tiles">
            <?= report_money_tiles($today) ?>
            <div class="kpi"><b><?= $received ?></b><span>Orders received</span><span>worth <?= e(peso($today['orders_value'])) ?></span></div>
        </div>
    </section>

    <section class="dash-open" aria-labelledby="open-title">
        <div class="dash-head">
            <h2 class="details-title" id="open-title">Not yet claimed</h2>
<?php if ($notYetClaimed > 0): ?>
            <a class="btn btn-quiet dash-more" href="<?= e($openUrl) ?>">See the orders<?= icon('next') ?></a>
<?php endif; ?>
        </div>
        <div class="report-tiles">
            <?= $openTile($notYetClaimed > 0, $openUrl, 'kpi', '<b>' . $notYetClaimed . '</b><span>' . ($notYetClaimed === 1 ? 'Order' : 'Orders') . '</span>') ?>
            <?= $openTile($open['overdue'] > 0, $openUrl . '?show=overdue', 'kpi' . ($open['overdue'] > 0 ? ' kpi-late' : ''), '<b>' . $open['overdue'] . '</b><span>Overdue</span>') ?>
            <?= $openTile($open['still_owed'] > 0, $openUrl, 'kpi kpi-money', '<b class="money">' . e(peso($open['still_owed'])) . '</b><span>Still owed</span>'
                . ($open['unpaid_count'] > 0 ? '<span>on ' . $open['unpaid_count'] . ' ' . ($open['unpaid_count'] === 1 ? 'order' : 'orders') . '</span>' : '')) ?>
        </div>
    </section>

    <section class="dash-week" aria-labelledby="week-title">
        <div class="dash-head">
            <h2 class="details-title" id="week-title">This week</h2>
            <a class="btn btn-quiet dash-more" href="<?= e(url('reports/weekly.php')) ?>">Weekly report<?= icon('next') ?></a>
        </div>
        <div class="dash-week-body">
            <figure class="card chart-card">
                <figcaption>Net collected each day, <?= e(week_label($start)) ?></figcaption>
                <?= weekly_chart_svg($week, $today['day']) ?>
            </figure>
            <div class="table-wrap">
                <table class="table report-table report-days dash-numbers">
                    <caption class="visually-hidden">The chart's numbers: net collected each day, <?= e(week_label($start)) ?></caption>
                    <thead><tr><th scope="col">Day</th><th scope="col" class="num">Net collected</th></tr></thead>
                    <tbody>
<?php foreach ($week as $i => $row): $ahead = $row['day'] > $today['day']; ?>
                        <tr>
                            <th scope="row"><?= $ahead ? '<span class="muted">' . e($start->modify("+$i days")->format('D, M j')) . '</span>' : e($start->modify("+$i days")->format('D, M j')) ?></th>
                            <td class="money<?= !$ahead && $row['net'] === 0 ? ' muted' : '' ?>"><?= $ahead ? report_none() : e(peso($row['net'])) ?></td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                    <tfoot><tr><th scope="row">Week so far</th><td class="money"><?= e(peso($weekNet)) ?></td></tr></tfoot>
                </table>
            </div>
        </div>
    </section>

    <section class="dash-changes" aria-labelledby="changes-title">
        <div class="dash-head">
            <h2 class="details-title" id="changes-title">Corrections, voids and cancellations</h2>
        </div>
<?php if ($dash['recent_adjustments'] === []): ?>
        <p class="card details-none">No corrections, voids or cancellations yet.</p>
<?php else: ?>
        <?= report_changes_list($dash['recent_adjustments'], 'short', 'changes-title') ?>
        <p class="report-note">The last five, newest first. Each day's report lists all of that day's.</p>
<?php endif; ?>
    </section>
</div>
<?php page_footer();
