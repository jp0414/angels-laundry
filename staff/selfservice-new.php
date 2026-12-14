<?php
// The self-service sale: the customer washes and dries on their own and pays at the counter. Staff only.
// Like Order Entry, the lines are counted with steppers and order-form.js keeps the total; the server prices
// every line again (create_self_service_sale() in app/orders.php). The payment is part of the sale, so its
// boxes are always there. A saved sale goes to its e-receipt.
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'staff');
$now = now();

$errors = []; // box => message, when the form comes back refused
$sent = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($sent) {
    if (!use_form_token(post('token'))) {
        // A second tap, or a form left open too long. The first tap may have saved the sale already.
        $errors['form'] = 'This sale was already sent, or the form expired. Check History before saving it again, so it isn\'t saved twice.';
    } else {
        try {
            $saleId = create_self_service_sale($db, (int) $me['staff_id'], self_service_input_from_form($_POST, $now), $now);
            flash('Self-service sale saved.');
            redirect('staff/receipt.php?id=' . $saleId);
        } catch (InvalidArgumentException $e) {
            $errors[sale_field_of($e->getMessage())] = $e->getMessage();
        }
    }
}

// What was typed, so a refused form comes back as it was sent.
$late = $sent && post('late') === '1';
$quantities = $sent ? post_list('qty') : [];
$groups = items_by_kind(items_for($db, 'self-service'));

page_header('Self-service sale', ['me' => $me, 'heading' => 'Self-service', 'active' => 'new', 'scripts' => ['order-form.js']]);
?>
<form class="order-form" method="post" action="<?= e(url('staff/selfservice-new.php')) ?>" data-once>
    <input type="hidden" name="token" value="<?= e(form_token()) ?>">
<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

    <section class="order-section" aria-labelledby="services-title">
        <div class="section-head">
            <h2 id="services-title">Services</h2>
            <a class="btn btn-quiet" href="<?= e(url('staff/order-new.php')) ?>">Full-service order instead</a>
        </div>
<?php if (isset($errors['items'])): ?>
        <div class="alert alert-error" id="items-error" tabindex="-1" autofocus><?= e($errors['items']) ?></div>
<?php endif; ?>
        <div class="card item-list">
<?php foreach ($groups['service'] as $item): ?>
            <?= order_item_row($item, $quantities[$item['item_id']] ?? '') ?>
<?php endforeach; ?>
        </div>
    </section>

<?php if ($groups['extra'] !== []): ?>
    <section class="order-section" aria-labelledby="extras-title">
        <h2 id="extras-title">Extras</h2>
        <div class="card item-list">
<?php foreach ($groups['extra'] as $item): ?>
            <?= order_item_row($item, $quantities[$item['item_id']] ?? '') ?>
<?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

    <p class="order-total"><span>Total</span> <output class="money" data-total>₱0.00</output></p>

    <section class="order-section" aria-labelledby="payment-title">
        <h2 id="payment-title">Payment</h2>
        <div class="card order-options">
            <?= payment_fieldset($errors, $sent ? $_POST : [], 'stack') ?>

            <div class="order-option">
                <label class="check"><input type="checkbox" name="late" value="1" data-toggle="#late-fields" aria-describedby="late-hint"<?= $late ? ' checked' : '' ?>> Taken on paper during an outage</label>
                <p class="hint check-hint" id="late-hint">Only for a sale written on a paper receipt while the app was down.</p>
                <div class="reveal" id="late-fields"<?= $late ? '' : ' hidden' ?>>
                    <div class="field">
                        <label for="received_at">Date and time of the sale</label>
                        <input id="received_at" name="received_at" type="datetime-local" value="<?= e($sent ? post('received_at') : '') ?>" max="<?= e($now->format('Y-m-d\TH:i')) ?>" required<?= field_attrs($errors, 'received_at', 'received_at', true) . (isset($errors['received_at']) ? ' autofocus' : '') ?>>
                        <?= field_message($errors, 'received_at', 'received_at') ?>
                        <p class="hint" id="received_at-hint">As written on the paper receipt.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <button type="submit" class="btn btn-primary btn-block"><span>Save sale<span data-total-copy></span></span></button>
</form>
<?= leave_dialog('sale') ?>
<?php page_footer();
