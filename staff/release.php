<?php
// Release: how the claimant showed the order is theirs, the code typed from the basket slip as a
// typo guard, the payment first when the order is unpaid, and the outage option for a release done on paper while
// the app was down. Staff only. release_order() in app/status.php checks everything again. A released order goes
// back to the staff home with "Order 29-07 released." (it no longer shows there); a refused one comes back here with
// everything still typed and the message under its box. app.js checks the code as it is typed.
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
        // A second tap, or a form left open too long. The first tap may have released the order already.
        $errors['form'] = 'This release was already sent, or the form expired. Check the order before releasing it again.';
    } else {
        try {
            release_order($db, (int) $me['staff_id'], $id, release_input_from_form($_POST, $now), $now);
            flash('Order ' . $sale['order_code'] . ' released.');
            redirect('staff/index.php');
        } catch (InvalidArgumentException $e) {
            $errors[sale_field_of($e->getMessage())] = $e->getMessage();
        }
    }
}

// An order that was claimed, cancelled or voided (or a self-service sale) has nothing to release: the page says so
// instead of showing the boxes.
$closed = null;
try {
    assert_open($sale);
} catch (InvalidArgumentException $e) {
    $closed = $e->getMessage();
}
$unpaid = $sale['payment_status'] === 'Unpaid';
$late = $sent && post('late') === '1';
$customer = $sale['customer'];
$focus = fn (string $box): string => isset($errors[$box]) ? ' autofocus' : '';

page_header('Release ' . sale_label($sale), ['me' => $me, 'heading' => 'Release', 'active' => 'orders', 'back' => $details]);
?>
<?php if ($closed !== null): ?>
<section class="empty">
    <h2><?= e($closed) ?></h2>
    <p>There is nothing to release on <?= e(($sale['type'] === 'full-service' ? 'order ' : '') . sale_label($sale)) ?>.</p>
    <a class="btn btn-secondary" href="<?= e(url($details)) ?>">Back to the order</a>
</section>
<?php else: ?>
<form class="order-form" method="post" action="<?= e(url('staff/release.php?id=' . $id)) ?>" data-once>
    <input type="hidden" name="token" value="<?= e(form_token()) ?>">
<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

    <section class="order-section" aria-labelledby="order-title">
        <h2 id="order-title">Order <?= e($sale['order_code']) ?></h2>
        <div class="card stack">
            <p class="cluster"><?= badge($sale['status']) ?><?= $sale['is_overdue'] ? badge('Overdue') : '' ?><?= badge($sale['payment_status']) ?></p>
            <p><?php if ($customer === null): ?><span class="muted">(deleted customer)</span><?php else: ?><b><?= e($customer['customer_name']) ?></b> <span class="money pay-contact"><?= e(format_contact($customer['contact_no'])) ?></span><?php endif; ?></p>
            <?= lines_table($sale['items'], $sale['total'], 'What goes out') ?>
        </div>
    </section>

    <section class="order-section" aria-labelledby="claimant-title">
        <h2 id="claimant-title">Claimant</h2>
        <div class="card">
            <fieldset class="field">
                <legend>How did the claimant show it's theirs?</legend>
                <div class="proofs">
<?php foreach (CLAIM_PROOFS as $value => $label): ?>
                    <label class="check"><input type="radio" name="proof" value="<?= e($value) ?>" required<?= $sent && post('proof') === $value ? ' checked' : '' ?><?= field_attrs($errors, 'proof', 'proof', false) ?>> <span><?= preg_replace('/\w+(?:-\w+)+/u', '<span class="nowrap">$0</span>', e($label)) /* "drop-off" stays whole */ ?></span></label>
<?php endforeach; ?>
                </div>
                <?= field_message($errors, 'proof', 'proof') ?>
            </fieldset>
        </div>
    </section>

    <section class="order-section" aria-labelledby="basket-title">
        <h2 id="basket-title">Basket</h2>
        <div class="card">
            <div class="field">
                <label for="code">Type the code on the basket slip</label>
                <input id="code" name="code" value="<?= e($sent ? post('code') : '') ?>" inputmode="numeric" autocomplete="off" maxlength="8" required data-order-code="<?= e($sale['order_code']) ?>"<?= field_attrs($errors, 'code', 'code', true) . $focus('code') ?>>
                <?= field_message($errors, 'code', 'code') ?>
                <p class="lookup" id="code-hint" aria-live="polite">Like 2907 or 29-07.</p>
            </div>
        </div>
    </section>

<?php if ($unpaid): ?>
    <section class="order-section" aria-labelledby="payment-title">
        <h2 id="payment-title">Payment</h2>
        <div class="card">
            <?= payment_fieldset($errors, $sent ? $_POST : [], 'stack', $sale['total']) ?>
        </div>
    </section>

<?php endif; ?>
    <div class="card">
        <label class="check"><input type="checkbox" name="late" value="1" data-toggle="#late-fields" aria-describedby="late-hint"<?= $late ? ' checked' : '' ?>> Released on paper during an outage</label>
        <p class="hint check-hint" id="late-hint">Only for an order that went out while the app was down.</p>
        <div class="reveal" id="late-fields"<?= $late ? '' : ' hidden' ?>>
<?php [$floor, $floorWhat] = release_floor($sale); ?>
            <div class="field">
                <label for="released_at">Date and time it went out</label>
                <input id="released_at" name="released_at" type="datetime-local" value="<?= e($sent ? post('released_at') : '') ?>" min="<?= e(input_time($floor)) ?>" max="<?= e($now->format('Y-m-d\TH:i')) ?>" required<?= field_attrs($errors, 'released_at', 'released_at', true) . $focus('released_at') ?>>
                <?= field_message($errors, 'released_at', 'released_at') ?>
                <p class="hint" id="released_at-hint">After <?= e($floorWhat) ?> <span class="nowrap">(<?= e(fmt_time($floor)) ?>)</span>, as written on paper.</p>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Release order</button>
</form>
<?php endif; ?>
<?php page_footer();
