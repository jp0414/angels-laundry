<?php
// Correct or void: a paid sale, full-service or self-service, with its items corrected or the whole sale
// voided. Staff only. correct_order() and void_order() in app/payments.php check everything again: a correction
// settles the difference from what was paid in the same step (an added payment with its OR number, or a refund),
// and a void refunds everything paid. Either one goes back to the details ("Correction saved." or "Order voided.");
// a refused form comes back here with everything still typed and the message under its box. The two forms are
// separate, so a void never sends the corrected counts.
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
$here = 'staff/correct.php?id=' . $id;
$isOrder = $sale['type'] === 'full-service';
$noun = $isOrder ? 'order' : 'sale';

$errors = ['correct' => [], 'void' => []]; // form => [box => message], when a form comes back refused
$sent = $_SERVER['REQUEST_METHOD'] === 'POST';
$action = post('action') === 'void' ? 'void' : 'correct';
if ($sent) {
    if (!use_form_token(post('token'))) {
        // A second tap, or a form left open too long. The first tap may have done it already.
        $errors[$action]['form'] = $action === 'void'
            ? 'This void was already sent, or the form expired. Check the ' . $noun . ' before voiding it again.'
            : 'This correction was already sent, or the form expired. Check the ' . $noun . ' before saving it again.';
    } else {
        try {
            if ($action === 'void') {
                void_order($db, (int) $me['staff_id'], $id, post('reason'), payment_from_form($_POST, $now), $now);
                flash(ucfirst($noun) . ' voided.');
            } else {
                // No pick and the difference's boxes all blank: nothing was entered, and the refusal names the amount.
                $entered = array_filter(['paid_by', 'or_number', 'cash', 'gcash', 'gcash_ref'], fn (string $box): bool => trim(post($box)) !== '');
                $settlement = $entered === [] ? null : payment_from_form($_POST, $now);
                correct_order($db, (int) $me['staff_id'], $id, quantities_from_form(post_list('qty')), post('reason'), $settlement, $now);
                flash('Correction saved.');
            }
            redirect($details);
        } catch (InvalidArgumentException $e) {
            $errors[$action][sale_field_of($e->getMessage())] = $e->getMessage();
        }
    }
}

// Only a paid sale that wasn't cancelled or voided can be corrected or voided: otherwise the page says why.
$closed = null;
try {
    assert_paid_sale($sale, 'corrected');
} catch (InvalidArgumentException $e) {
    $closed = $e->getMessage();
}
// Where to go instead, when the order can still be changed: an unpaid one, not yet claimed, is edited or cancelled.
$instead = $closed === null ? null : (order_actions($sale)['edit'] ?? null);

// The lines to count: the price list for this kind of sale, plus any item the sale has that the list no longer
// offers. A line already on the sale shows the price it was charged. They run in the price list's own order, as
// on New order and the self-service sale.
$rows = array_column(items_for($db, $sale['type']), null, 'item_id');
foreach ($sale['items'] as $line) {
    $rows[$line['item_id']] = ['item_id' => $line['item_id'], 'item_name' => $line['item_name'], 'item_kind' => $line['item_kind'], 'price' => $line['unit_price']];
}
$place = array_flip(array_column(list_price_items($db), 'item_id'));
usort($rows, fn (array $a, array $b): int => $place[$a['item_id']] <=> $place[$b['item_id']]);
$groups = items_by_kind($rows);
$was = array_column($sale['items'], 'quantity', 'item_id');
// What each box shows: what was typed when a form came back refused, otherwise what the sale has.
$count = fn (int $itemId): string => $sent && $action === 'correct' ? (post_list('qty')[$itemId] ?? '') : (string) ($was[$itemId] ?? 0);
$typed = fn (string $form, string $name): string => $sent && $action === $form ? post($name) : '';
$focus = fn (string $form, string $box): string => isset($errors[$form][$box]) ? ' autofocus' : '';
// The void's refund starts from how the customer paid: Cash, GCash, or Cash + GCash with the two amounts filled in.
// The amounts are net of refunds, so a way that has nothing left on it (0, or below after a correction's refund)
// isn't offered.
$asPesos = fn (int $centavos): string => $centavos > 0 ? to_decimal($centavos) : '';
$refundTyped = $sent && $action === 'void' ? $_POST : [
    'paid_by' => $sale['paid_gcash'] <= 0 ? 'cash' : ($sale['paid_cash'] <= 0 ? 'gcash' : 'both'),
    'cash' => $asPesos($sale['paid_cash']),
    'gcash' => $asPesos($sale['paid_gcash']),
];
// A refusal about the difference's boxes brings them back open, so the box with the message can take the focus
// (order-form.js shows or hides them as the counts change).
$moneyRefused = array_intersect_key($errors['correct'], array_flip(['paid_by', 'or_number', 'cash', 'gcash', 'gcash_ref'])) !== [];
$customer = $sale['customer'];
$label = sale_label($sale);
$paidParts = array_filter(['Cash' => $sale['paid_cash'], 'GCash' => $sale['paid_gcash']]);

page_header('Correct ' . ($isOrder ? 'order ' : '') . $label, ['me' => $me, 'heading' => 'Correct', 'active' => history_back($id) === null ? 'orders' : 'history', 'back' => $details, 'scripts' => $closed === null ? ['order-form.js'] : []]);
?>
<?php if ($closed !== null): ?>
<section class="empty">
    <h2><?= e($closed) ?></h2>
    <p><?= $sale['state'] === 'active' ? 'An unpaid order is edited or cancelled instead.' : 'There is nothing left to correct or void.' ?></p>
    <div class="empty-actions">
<?php if ($instead !== null): ?>
        <a class="btn btn-primary" href="<?= e(url($instead[0] . '?id=' . $id)) ?>"><?= e($instead[1]) ?></a>
<?php endif; ?>
        <a class="btn btn-secondary" href="<?= e(url($details)) ?>">Back to the <?= $noun ?></a>
    </div>
</section>
<?php else: ?>
<form class="order-form" method="post" action="<?= e(url($here)) ?>" data-once data-net-paid="<?= $sale['net_paid'] ?>">
    <input type="hidden" name="token" value="<?= e(form_token()) ?>">
    <input type="hidden" name="action" value="correct">
<?php if (isset($errors['correct']['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['correct']['form']) ?></div>
<?php endif; ?>

    <section class="order-section" aria-labelledby="order-title">
        <h2 id="order-title"><?= $isOrder ? 'Order ' : '' ?><?= e($label) ?></h2>
        <div class="card stack">
            <p class="cluster"><?= $isOrder ? badge($sale['status']) : '' ?><?= badge($sale['payment_status']) ?></p>
<?php if ($isOrder): ?>
            <p><?php if ($customer === null): ?><span class="muted">(deleted customer)</span><?php else: ?><b><?= e($customer['customer_name']) ?></b> <span class="money pay-contact"><?= e(format_contact($customer['contact_no'])) ?></span><?php endif; ?></p>
<?php endif; ?>
            <p class="paid-so-far">Paid <b class="money"><?= e(peso($sale['net_paid'])) ?></b><?php foreach ($paidParts as $method => $amount): ?> · <?= $method ?> <span class="money"><?= e(peso($amount)) ?></span><?php endforeach; ?></p>
        </div>
    </section>

    <section class="order-section" aria-labelledby="services-title">
        <h2 id="services-title">Services</h2>
        <p class="hint section-note">A line already on the <?= $noun ?> keeps the price it was charged.</p>
<?php if (isset($errors['correct']['items'])): ?>
        <div class="alert alert-error" id="items-error" tabindex="-1" autofocus><?= e($errors['correct']['items']) ?></div>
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

    <p class="order-total"><span>New total</span> <output class="money" data-total><?= e(peso($sale['total'])) ?></output></p>

    <section class="order-section" aria-labelledby="difference-title">
        <h2 id="difference-title">The difference</h2>
        <div class="card order-options">
            <p class="pay-difference" data-difference aria-live="polite">No money changes hands.</p>
            <?= payment_fieldset($errors['correct'], $sent && $action === 'correct' ? $_POST : [], 'stack', 0, !$moneyRefused, '', 'either') ?>
            <div class="field">
                <label for="correct_reason">Reason for the correction</label>
                <textarea id="correct_reason" name="reason" maxlength="500" required<?= field_attrs($errors['correct'], 'reason', 'correct_reason', true) . $focus('correct', 'reason') ?>><?= e($typed('correct', 'reason')) ?></textarea>
                <?= field_message($errors['correct'], 'reason', 'correct_reason') ?>
                <p class="hint" id="correct_reason-hint">It shows on the <?= $noun ?>'s details and in the owner's records.</p>
            </div>
        </div>
    </section>

    <button type="submit" class="btn btn-primary btn-block">Save correction</button>
</form>

<form class="ending-form" method="post" action="<?= e(url($here)) ?>" data-once data-discards>
    <input type="hidden" name="token" value="<?= e(form_token()) ?>">
    <input type="hidden" name="action" value="void">
    <section class="order-section" aria-labelledby="void-title">
        <h2 id="void-title">Void the <?= $noun ?></h2>
        <p class="hint section-note">The customer gets back everything they paid, <?= e(peso($sale['net_paid'])) ?>.</p>
<?php if (isset($errors['void']['form'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['void']['form']) ?></div>
<?php endif; ?>
        <div class="card stack">
            <?= payment_fieldset($errors['void'], $refundTyped, 'stack', $sale['net_paid'], false, 'void_', 'refund') ?>
            <div class="field">
                <label for="void_reason">Reason for voiding</label>
                <textarea id="void_reason" name="reason" maxlength="500" required<?= field_attrs($errors['void'], 'reason', 'void_reason', true) . $focus('void', 'reason') ?>><?= e($typed('void', 'reason')) ?></textarea>
                <?= field_message($errors['void'], 'reason', 'void_reason') ?>
                <p class="hint" id="void_reason-hint">It shows on the <?= $noun ?>'s details and in the owner's records. A voided <?= $noun ?> can't be brought back.</p>
            </div>
            <button type="submit" class="btn btn-danger btn-block">Void <?= $isOrder ? 'order ' . e($label) : 'this sale' ?></button>
        </div>
    </section>
</form>
<?= leave_dialog($noun, "Your changes aren't saved yet. If you leave, they're lost.") ?>
<?php endif; ?>
<?php page_footer();
