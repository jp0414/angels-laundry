<?php
// The e-receipt at the counter: shown right after an order is saved, for the customer to read or photograph. It lists
// the conditions but leaves out the shop's contact icons and the links (render_receipt() in app/receipt.php).
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'staff');

$id = filter_var(get_param('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$sale = $id === false ? null : load_sale($db, $id, now());
if ($sale === null) {
    not_found_page('Order not found.', ['me' => $me, 'active' => 'orders']);
}

// The back arrow opens the order's details, the page an e-receipt is opened from (and the next stop after saving).
page_header('E-receipt', ['me' => $me, 'active' => history_back($sale['sale_id']) === null ? 'orders' : 'history', 'back' => 'orders/view.php?id=' . $sale['sale_id']]);
render_receipt($sale, is_first_order($db, $sale['sale_id']), true);
// The next sale is most likely the same kind as this one.
[$nextPath, $nextLabel] = $sale['type'] === 'self-service' ? ['staff/selfservice-new.php', 'New sale'] : ['staff/order-new.php', 'New order'];
?>
<div class="receipt-actions">
    <a class="btn btn-secondary" href="<?= e(url('staff/')) ?>">Back to orders</a>
    <a class="btn btn-secondary" href="<?= e(url($nextPath)) ?>"><?= e($nextLabel) ?></a>
    <a class="btn btn-quiet receipt-details" href="<?= e(url('orders/view.php?id=' . $sale['sale_id'])) ?>"><?= $sale['type'] === 'self-service' ? 'Sale details' : 'Order details' ?></a>
</div>
<?php page_footer();
