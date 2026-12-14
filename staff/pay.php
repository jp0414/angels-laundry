<?php
// Record payment: an unpaid order paid in full by cash, GCash or both, with the OR number from
// the paper form, and the outage option for a payment taken on paper while the app was down. Staff only.
// record_payment() in app/payments.php checks everything again. A recorded payment goes back to the order's details
// with "Payment recorded."; a refused one comes back here with everything still typed and the message under its box.
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'staff');
$now = now();

$id = filter_var(get_param('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$sale = $id === false ? null : load_sale($db, $id, $now);
if ($sale === null) {
    not_found_page('Order not found.', ['me' => $me, 'active' => 'orders']);
}
$id = $sale['sale_id'];
$details = 'orders/view.php?id=' . $id;

$errors = []; // box => message, when the form comes back refused
$sent = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($sent) {
    if (!use_form_token(post('token'))) {
        // A second tap, or a form left open too long. The first tap may have recorded the payment already.
        $errors['form'] = 'This payment was already sent, or the form expired. Check the order before recording it again, so it isn\'t recorded twice.';
    } else {
        try {
            record_payment($db, (int) $me['staff_id'], $id, payment_from_form($_POST, $now), $now);
            flash('Payment recorded.');
            redirect($details);
        } catch (InvalidArgumentException $e) {
            $errors[sale_field_of($e->getMessage())] = $e->getMessage();
        }
    }
}

// An order that is paid, cancelled or voided has nothing to pay: the page says so instead of showing the boxes.
$closed = null;
try {
    assert_unpaid($sale);
} catch (InvalidArgumentException $e) {
    $closed = $e->getMessage();
}
$late = $sent && post('late') === '1';
$customer = $sale['customer'];

page_header('Payment for ' . sale_label($sale), ['me' => $me, 'heading' => 'Payment', 'active' => 'orders', 'back' => $details]);
?>
<?php if ($closed !== null): ?>
<section class="empty">
    <h2><?= e($closed) ?></h2>
    <p>There is nothing to pay on <?= e(($sale['type'] === 'full-service' ? 'order ' : '') . sale_label($sale)) ?>.</p>
    <a class="btn btn-secondary" href="<?= e(url($details)) ?>">Back to the order</a>
</section>
<?php else: ?>
<form class="order-form" method="post" action="<?= e(url('staff/pay.php?id=' . $id)) ?>" data-once>
    <input type="hidden" name="token" value="<?= e(form_token()) ?>">
<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

    <section class="order-section" aria-labelledby="order-title">
        <h2 id="order-title"><?= $sale['type'] === 'full-service' ? 'Order ' : '' ?><?= e(sale_label($sale)) ?></h2>
        <div class="card stack">
<?php if ($sale['type'] === 'full-service'): ?>
            <p><?php if ($customer === null): ?><span class="muted">(deleted customer)</span><?php else: ?><b><?= e($customer['customer_name']) ?></b> <span class="money pay-contact"><?= e(format_contact($customer['contact_no'])) ?></span><?php endif; ?></p>
<?php endif; ?>
            <?= lines_table($sale['items'], $sale['total'], 'What is being paid for') ?>
        </div>
    </section>

    <section class="order-section" aria-labelledby="payment-title">
        <h2 id="payment-title">Payment</h2>
        <div class="card order-options">
            <?= payment_fieldset($errors, $sent ? $_POST : [], 'stack', $sale['total']) ?>

            <div class="order-option">
                <label class="check"><input type="checkbox" name="late" value="1" data-toggle="#late-fields" aria-describedby="late-hint"<?= $late ? ' checked' : '' ?>> Taken on paper during an outage</label>
                <p class="hint check-hint" id="late-hint">Only for a payment written on a paper receipt while the app was down.</p>
                <div class="reveal" id="late-fields"<?= $late ? '' : ' hidden' ?>>
                    <div class="field">
                        <label for="paid_at">Date and time it was paid</label>
                        <input id="paid_at" name="paid_at" type="datetime-local" value="<?= e($sent ? post('paid_at') : '') ?>" min="<?= e(input_time($sale['received_at'])) ?>" max="<?= e($now->format('Y-m-d\TH:i')) ?>" required<?= field_attrs($errors, 'paid_at', 'paid_at', true) . (isset($errors['paid_at']) ? ' autofocus' : '') ?>>
                        <?= field_message($errors, 'paid_at', 'paid_at') ?>
                        <p class="hint" id="paid_at-hint">After drop-off <span class="nowrap">(<?= e(fmt_time($sale['received_at'])) ?>)</span>, as written on the paper receipt.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <button type="submit" class="btn btn-primary btn-block">Record payment</button>
</form>
<?php endif; ?>
<?php page_footer();
