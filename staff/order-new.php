<?php
// SECTION III SHOWCASE: Order Entry → Record Full-Service Order. Staff only.
// GET shows the form. POST checks the form token, reads the form with order_input_from_form(), and hands it to
// create_full_service_order() in app/orders.php, which checks everything again and prices every line from the
// price list. A saved order goes to its e-receipt; a refused one comes back with everything still typed and the
// message under the box it's about. assets/js/order-form.js is the browser half (the lookup and the totals);
// the counted lines and the payment boxes come from app/sale-form.php.
require __DIR__ . '/../app/bootstrap.php';

// Step 1. Only the signed-in staff member opens this page: require_role() sends someone signed out to the sign-in
// page, and gives the owner a "no access" page.
$db = db();
$me = require_role($db, 'staff');
$now = now();

// Step 2. A sent form (POST). Its one-time token stops a double tap from saving the order twice. Then
// create_full_service_order() checks and saves it: saved, the browser goes on to the e-receipt; refused, the page
// carries on to step 3 with the message.
$errors = []; // box => message, when the form comes back refused
$sent = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($sent) {
    if (!use_form_token(post('token'))) {
        // A second tap, or a form left open too long. The first tap may have saved the order already.
        $errors['form'] = 'This order was already sent, or the form expired. Check Orders before saving it again, so it isn\'t saved twice.';
    } else {
        try {
            $saleId = create_full_service_order($db, (int) $me['staff_id'], order_input_from_form($_POST, $now), $now);
            flash('Order ' . load_sale($db, $saleId, $now)['order_code'] . ' saved. Write the code on the basket slip.');
            redirect('staff/receipt.php?id=' . $saleId);
        } catch (InvalidArgumentException $e) {
            $errors[sale_field_of($e->getMessage())] = $e->getMessage();
        }
    }
}

// Step 3. Get the form ready. What was typed, so a refused form comes back as it was sent. A contact number
// can come from a staff home search that found nothing (?contact=), so the order starts with it.
$typed = fn (string $name): string => $sent ? post($name) : ($name === 'contact_no' ? (normalize_contact(get_param('contact')) ?? '') : '');
$ticked = fn (string $name): bool => $sent && post($name) === '1';
$quantities = $sent ? post_list('qty') : [];
// The box with the message gets the focus, so the page opens on it even when it is far down.
$focus = fn (string $field): string => isset($errors[$field]) ? ' autofocus' : '';

// The services and extras full service offers, with today's prices, from the price list.
$groups = items_by_kind(items_for($db, 'full-service'));

// Step 4. Print the form: the customer, the counted lines, the total, then the ready time and payment.

page_header('New order', ['me' => $me, 'active' => 'new', 'scripts' => ['order-form.js']]);
?>
<form class="order-form" method="post" action="<?= e(url('staff/order-new.php')) ?>" data-once data-lookup-url="<?= e(url('api/customer-lookup.php')) ?>">
    <input type="hidden" name="token" value="<?= e(form_token()) ?>">
<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

    <section class="order-section" aria-labelledby="customer-title">
        <div class="section-head">
            <h2 id="customer-title">Customer</h2>
<?php if (is_file(APP_ROOT . '/staff/selfservice-new.php')): // shown once the page exists, like the tab bar's pages ?>
            <a class="btn btn-quiet" href="<?= e(url('staff/selfservice-new.php')) ?>">Self-service sale instead</a>
<?php endif; ?>
        </div>
        <div class="card stack">
            <div class="field">
                <label for="contact_no">Contact number</label>
                <input id="contact_no" name="contact_no" value="<?= e($typed('contact_no')) ?>" inputmode="numeric" autocomplete="off" maxlength="20" required<?= field_attrs($errors, 'contact_no', 'contact_no', true) . $focus('contact_no') ?>>
                <?= field_message($errors, 'contact_no', 'contact_no') ?>
                <p class="lookup" id="contact_no-hint" aria-live="polite">11 digits, starting with 09.</p>
            </div>
            <div class="field" id="name-field">
                <label for="customer_name">Customer name</label>
                <input id="customer_name" name="customer_name" value="<?= e($typed('customer_name')) ?>" maxlength="120" autocomplete="off" autocapitalize="words"<?= field_attrs($errors, 'customer_name', 'customer_name', true) . $focus('customer_name') ?>>
                <?= field_message($errors, 'customer_name', 'customer_name') ?>
                <p class="hint" id="customer_name-hint">For a new customer. It goes on their account and e-receipts.</p>
            </div>
        </div>
    </section>

    <section class="order-section" aria-labelledby="services-title">
        <h2 id="services-title">Services</h2>
        <p class="hint section-note"><?= e(shop()['full_service_note']) ?></p>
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

    <section class="order-section" aria-labelledby="more-title">
        <h2 id="more-title">Ready time and payment</h2>
        <div class="card order-options">
            <?= ready_time_field($sent ? ['ready_day' => post('ready_day'), 'ready_time' => post('ready_time')] : [], $errors, $now, 'Optional. When the customer can pick it up.') ?>

            <div class="order-option">
                <label class="check"><input type="checkbox" name="pay_now" value="1" data-toggle="#payment"<?= $ticked('pay_now') ? ' checked' : '' ?>> Paid now</label>
                <?= payment_fieldset($errors, $sent ? $_POST : [], 'reveal', 0, !$ticked('pay_now')) ?>
            </div>

            <div class="order-option">
                <label class="check"><input type="checkbox" name="late" value="1" data-toggle="#late-fields" aria-describedby="late-hint"<?= $ticked('late') ? ' checked' : '' ?>> Taken on paper during an outage</label>
                <p class="hint check-hint" id="late-hint">Only for an order written on a paper receipt while the app was down.</p>
                <div class="reveal" id="late-fields"<?= $ticked('late') ? '' : ' hidden' ?>>
                    <div class="field">
                        <label for="received_at">Drop-off date and time</label>
                        <input id="received_at" name="received_at" type="datetime-local" value="<?= e($typed('received_at')) ?>" max="<?= e($now->format('Y-m-d\TH:i')) ?>" required<?= field_attrs($errors, 'received_at', 'received_at', true) . $focus('received_at') ?>>
                        <?= field_message($errors, 'received_at', 'received_at') ?>
                        <p class="hint" id="received_at-hint">As written on the paper receipt.</p>
                    </div>
                    <div class="field">
                        <label for="paper_or">OR number on the paper receipt</label>
                        <input id="paper_or" name="paper_or" value="<?= e($typed('paper_or')) ?>" inputmode="numeric" autocomplete="off" maxlength="40" required<?= field_attrs($errors, 'paper_or', 'paper_or', false) . $focus('paper_or') ?>>
                        <?= field_message($errors, 'paper_or', 'paper_or') ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <button type="submit" class="btn btn-primary btn-block"><span>Save order<span data-total-copy></span></span></button>
</form>
<?= leave_dialog('order') ?>
<?php page_footer();
