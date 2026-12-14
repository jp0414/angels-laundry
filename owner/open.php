<?php
// The orders not yet claimed, for the owner, opened from the dashboard's Not yet claimed tiles: what is still owed,
// then the staff home's tabs and the open tab's list (group_open_orders() in app/orders.php; since
// 2026-12-10), In Progress first and Overdue opened by the dashboard's Overdue tile (?show=overdue), with nothing to
// search or start. Read-only: each card opens the order's details, where the owner sees everything and changes
// nothing; staff take the actions. It has no place in the menu, so Dashboard stays the current page.
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'owner');
$now = now();

$orders = open_orders($db, $now);
$groups = group_open_orders($orders);
$tab = open_tab(get_param('show'));

page_header('Not yet claimed', ['me' => $me, 'active' => 'dashboard', 'back' => 'owner/', 'narrow' => true]);
?>
<?php if ($orders === []): ?>
<section class="empty">
    <?= order_line(null, ['In Progress', 'Claimed']) ?>
    <h2>Nothing on the line</h2>
    <p>Every order has been claimed. New orders show here until they are.</p>
</section>
<?php else: ?>
<?= open_owed(open_orders_summary($orders)) ?>
<?= open_tabs($groups, $tab, 'owner/open.php') ?>
<div class="orders">
<?= open_list($groups, $tab, $now) ?>
</div>
<?php endif; ?>
<?php page_footer();
