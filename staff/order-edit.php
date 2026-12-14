<?php
// Edit or cancel: an unpaid order's items changed, or the order cancelled with a reason. Staff only.
// edit_order() and cancel_order() in app/orders.php check everything again: a line the order already has keeps the
// price it was charged, and a paid order goes to Correct or void instead. Either one goes back to the order's
// details ("Order updated." or "Order cancelled."); a refused form comes back here with everything still typed and
// the message under its box. The two forms are separate, so a cancel never sends the changed counts.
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
$here = 'staff/order-edit.php?id=' . $id;

$errors = ['edit' => [], 'cancel' => []]; // form => [box => message], when a form comes back refused
$sent = $_SERVER['REQUEST_METHOD'] === 'POST';
$action = post('action') === 'cancel' ? 'cancel' : 'edit';
if ($sent) {
    if (!use_form_token(post('token'))) {
        // A second tap, or a form left open too long. The first tap may have done it already.
        $errors[$action]['form'] = $action === 'cancel'
            ? 'This cancel was already sent, or the form expired. Check the order before cancelling it again.'
            : 'These changes were already sent, or the form expired. Check the order before saving them again.';
    } else {
        try {
            if ($action === 'cancel') {
                cancel_order($db, (int) $me['staff_id'], $id, post('reason'), $now);
                flash('Order cancelled.');
            } else {
                edit_order($db, (int) $me['staff_id'], $id, quantities_from_form(post_list('qty')), post('reason'), $now);
                flash('Order updated.');
            }
            redirect($details);
        } catch (InvalidArgumentException $e) {
            $errors[$action][sale_field_of($e->getMessage())] = $e->getMessage();
        }
    }
}

// Only an open, unpaid order can be edited or cancelled: otherwise the page says why instead of showing the forms.
$closed = null;
try {
    assert_unpaid_order($sale);
} catch (InvalidArgumentException $e) {
    $closed = $e->getMessage();
}
// Where to go instead, when the order can still be changed: a paid one, claimed or not, is corrected or voided.
$instead = $closed === null ? null : (order_actions($sale)['correct'] ?? null);

// The lines to count: the full-service list, plus any item the order has that the list no longer offers (a
// retired item). A line already on the order shows the price it was charged. They run in the price list's own
// order, as on New order.
$rows = array_column(items_for($db, 'full-service'), null, 'item_id');
foreach ($sale['items'] as $line) {
    $rows[$line['item_id']] = ['item_id' => $line['item_id'], 'item_name' => $line['item_name'], 'item_kind' => $line['item_kind'], 'price' => $line['unit_price']];
}
$place = array_flip(array_column(list_price_items($db), 'item_id'));
usort($rows, fn (array $a, array $b): int => $place[$a['item_id']] <=> $place[$b['item_id']]);
$groups = items_by_kind($rows);
$was = array_column($sale['items'], 'quantity', 'item_id');
// What each box shows: what was typed when the edit came back refused, otherwise the count the order has.
$count = fn (int $itemId): string => $sent && $action === 'edit' ? (post_list('qty')[$itemId] ?? '') : (string) ($was[$itemId] ?? 0);
$typed = fn (string $form, string $name): string => $sent && $action === $form ? post($name) : '';
$focus = fn (string $form, string $box): string => isset($errors[$form][$box]) ? ' autofocus' : '';
$customer = $sale['customer'];
$code = sale_label($sale); // the order code, such as 08-01

page_header('Edit ' . ($sale['type'] === 'full-service' ? 'order ' : '') . $code, ['me' => $me, 'heading' => 'Edit', 'active' => 'orders', 'back' => $details, 'scripts' => $closed === null ? ['order-form.js'] : []]);
?>
<?php if ($closed !== null): ?>
<section class="empty">
    <h2><?= e($closed) ?></h2>
    <p>Only an unpaid order that isn't claimed yet can be edited or cancelled.</p>
    <div class="empty-actions">
<?php if ($instead !== null): ?>
        <a class="btn btn-primary" href="<?= e(url($instead[0] . '?id=' . $id)) ?>"><?= e($instead[1]) ?></a>
<?php endif; ?>
        <a class="btn btn-secondary" href="<?= e(url($details)) ?>">Back to the order</a>
    </div>
</section>
<?php else: ?>
<form class="order-form" method="post" action="<?= e(url($here)) ?>" data-once>
    <input type="hidden" name="token" value="<?= e(form_token()) ?>">
    <input type="hidden" name="action" value="edit">
<?php if (isset($errors['edit']['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['edit']['form']) ?></div>
<?php endif; ?>

    <section class="order-section" aria-labelledby="order-title">
        <h2 id="order-title">Order <?= e($code) ?></h2>
        <div class="card stack">
            <p class="cluster"><?= badge($sale['status']) ?><?= $sale['is_overdue'] ? badge('Overdue') : '' ?><?= badge($sale['payment_status']) ?></p>
            <p><?php if ($customer === null): ?><span class="muted">(deleted customer)</span><?php else: ?><b><?= e($customer['customer_name']) ?></b> <span class="money pay-contact"><?= e(format_contact($customer['contact_no'])) ?></span><?php endif; ?></p>
        </div>
    </section>

    <section class="order-section" aria-labelledby="services-title">
        <h2 id="services-title">Services</h2>
        <p class="hint section-note">A line already on the order keeps the price it was charged.</p>
<?php if (isset($errors['edit']['items'])): ?>
        <div class="alert alert-error" id="items-error" tabindex="-1" autofocus><?= e($errors['edit']['items']) ?></div>
<?php endif; ?>
        <div class="card item-list">
<?php foreach ($groups['service'] as $item): ?>
            <?= order_item_row($item, $count($item['item_id']), $was[$item['item_id']] ?? 0) ?>
<?php endforeach; ?>
        </div>
    </section>

<?php if ($groups['extra'] !== []): ?>
    <section class="order-section" aria-labelledby="extras-title">
        <h2 id="extras-title">Extras</h2>
        <div class="card item-list">
<?php foreach ($groups['extra'] as $item): ?>
            <?= order_item_row($item, $count($item['item_id']), $was[$item['item_id']] ?? 0) ?>
<?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

    <p class="order-total"><span>Total</span> <output class="money" data-total><?= e(peso($sale['total'])) ?></output></p>

    <div class="card stack">
        <div class="field">
            <label for="edit_reason">Reason for the change</label>
            <textarea id="edit_reason" name="reason" maxlength="500"<?= field_attrs($errors['edit'], 'reason', 'edit_reason', true) . $focus('edit', 'reason') ?>><?= e($typed('edit', 'reason')) ?></textarea>
            <?= field_message($errors['edit'], 'reason', 'edit_reason') ?>
            <p class="hint" id="edit_reason-hint">Optional. It shows on the order details.</p>
        </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Save changes</button>
</form>

<form class="ending-form" method="post" action="<?= e(url($here)) ?>" data-once data-discards>
    <input type="hidden" name="token" value="<?= e(form_token()) ?>">
    <input type="hidden" name="action" value="cancel">
    <section class="order-section" aria-labelledby="cancel-title">
        <h2 id="cancel-title">Cancel this order</h2>
<?php if (isset($errors['cancel']['form'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['cancel']['form']) ?></div>
<?php endif; ?>
        <div class="card stack">
            <div class="field">
                <label for="cancel_reason">Reason for cancelling</label>
                <textarea id="cancel_reason" name="reason" maxlength="500" required<?= field_attrs($errors['cancel'], 'reason', 'cancel_reason', true) . $focus('cancel', 'reason') ?>><?= e($typed('cancel', 'reason')) ?></textarea>
                <?= field_message($errors['cancel'], 'reason', 'cancel_reason') ?>
                <p class="hint" id="cancel_reason-hint">It shows on the order details. A cancelled order leaves the list and can't be brought back.</p>
            </div>
            <button type="submit" class="btn btn-danger btn-block">Cancel order <?= e($code) ?></button>
        </div>
    </section>
</form>
<?= leave_dialog('order', "Your changes aren't saved yet. If you leave, they're lost.") ?>
<?php endif; ?>
<?php page_footer();
