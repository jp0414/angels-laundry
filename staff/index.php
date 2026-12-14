<?php
// The staff homepage: the orders not yet claimed, each on its own short clothesline, in tabs by
// what staff do next (group_open_orders() in app/orders.php; since 2026-12-10): In Progress, the tab the
// page opens on, by promised time with the overdue orders at its top; Ready for Pickup, waiting the longest first;
// Overdue, the late ones alone; and Unclaimed. Each tab shows its count and is its own link (?show=). Above them: the
// search by name, contact number or order code, the two ways to start a sale, and what is still owed. A search shows
// only the orders it finds, in the same cards, oldest drop-off first, with no tab open; one that finds nothing offers
// the order history and, for a contact number, a new order for it. The tab shown is kept for the session, so an
// order's back arrow returns to it.
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'staff');
$now = now();

$orders = open_orders($db, $now);
$groups = group_open_orders($orders);
$tab = open_tab(get_param('show'));

$query = trim(get_param('q'));
$found = null; // the orders a search found; null when there was no search, or it was refused
$searchError = null;
if ($query !== '') {
    try {
        $found = search_open_orders($db, $query, $now);
    } catch (InvalidArgumentException $e) {
        $searchError = $e->getMessage();
    }
}
// What the search looked for: as staff read it (a name, a contact number or an order code), and as the order history
// takes it. A contact number with no open orders also offers a new order for it.
$sought = '';
$contact = null;
$historyQuery = '';
if ($found !== null) {
    $sought = describe_order_query($query);
    ['contact' => $contact, 'code' => $code, 'name' => $name] = order_query($query);
    $historyQuery = $contact ?? $code ?? $name;
} else {
    remember_open_tab($tab); // the tab shown, for the order details' back arrow
}

page_header('Orders', ['me' => $me, 'active' => 'orders']);
?>
<form class="search" role="search" method="get" action="<?= e(url('staff/')) ?>">
    <label class="visually-hidden" for="q">Name, contact number or order code</label>
    <input id="q" name="q" type="search" value="<?= e($query) ?>" placeholder="Name, number or code" enterkeyhint="search" autocomplete="off" maxlength="120"<?= $searchError !== null ? ' aria-invalid="true" aria-describedby="q-error"' : '' ?>>
    <button class="search-go" type="submit"><?= icon('search') ?><span class="visually-hidden">Search</span></button>
</form>
<?php if ($searchError !== null): ?>
<div class="alert alert-error search-error" id="q-error" role="alert"><?= e($searchError) ?></div>
<?php endif; ?>

<div class="home-actions">
    <a class="btn btn-primary" href="<?= e(url('staff/order-new.php')) ?>"><?= icon('plus') ?>New order</a>
    <a class="btn btn-secondary" href="<?= e(url('staff/selfservice-new.php')) ?>">Self-service sale</a>
</div>
<?= open_owed(open_orders_summary($orders)) ?>
<?= open_tabs($groups, $found === null ? $tab : null, 'staff/') ?>

<?php if ($found !== null): ?>
<section class="orders" aria-labelledby="orders-title">
    <div class="list-head">
        <h2 id="orders-title">Search results</h2>
        <a class="btn btn-quiet" href="<?= e(url('staff/')) ?>">Show all</a>
    </div>
<?php if ($found === []): ?>
    <div class="empty">
        <?= order_line(null, ['In Progress', 'Claimed']) ?>
        <h3>Nothing on the line for <?= e($sought) ?></h3>
        <p>Only orders not yet claimed show here.</p>
        <div class="empty-actions">
            <a class="btn btn-secondary" href="<?= e(url('orders/index.php?q=' . rawurlencode($historyQuery))) ?>"><?= icon('clock') ?>Search order history</a>
<?php if ($contact !== null): ?>
            <a class="btn btn-secondary" href="<?= e(url('staff/order-new.php?contact=' . $contact)) ?>"><?= icon('plus') ?>New order for <?= e(format_contact($contact)) ?></a>
<?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <p class="list-note"><?= count($found) ?> <?= count($found) === 1 ? 'order' : 'orders' ?> for <?= e($sought) ?>, oldest drop-off first</p>
    <ol class="order-list">
<?php foreach ($found as $order): ?>
        <?= order_card($order, $now) ?>
<?php endforeach; ?>
    </ol>
<?php endif; ?>
</section>
<?php elseif ($orders === []): ?>
<section class="empty">
    <?= order_line(null, ['In Progress', 'Claimed']) ?>
    <h2>Nothing on the line</h2>
    <p>New orders hang here until they're claimed and paid.</p>
</section>
<?php else: ?>
<div class="orders">
<?= open_list($groups, $tab, $now) ?>
</div>
<?php endif; ?>
<?php page_footer();
