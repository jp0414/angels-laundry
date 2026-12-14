<?php
// A customer's e-receipt for one of their orders, with what each service includes. An order
// that isn't theirs, a self-service sale and their own cancelled order all get "Order not found."
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$customer = require_customer($db);
$frame = ['customer' => $customer, 'back' => 'customer/'];

$id = filter_var(get_param('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$sale = $id === false ? null : customer_sale($db, $customer['customer_id'], $id, now());
if ($sale === null) {
    not_found_page('Order not found.', $frame);
}

page_header('E-receipt', $frame);
render_receipt($sale, false, false);
?>
<div class="receipt-actions">
    <a class="btn btn-secondary receipt-details" href="<?= e(url('customer/')) ?>">Back to my laundry</a>
</div>
<?php page_footer();
