<?php
// Order details, for staff and the owner: an order or a self-service sale with everything that
// happened to it. At the top its code, customer, stage and line; then what staff can do next; then every status
// change, every revision with its items and reason, and every payment and refund, each with its time and who did
// it. The owner reads the same record with no actions. The status buttons and the ready-time form post to
// staff/status.php, which comes back here with a flash, or with the message when it refused the change.
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'staff', 'owner');
$now = now();
$isStaff = $me['role'] === 'staff';

$id = filter_var(get_param('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id !== false && get_param('from') === 'history') {
    remember_details_from_history($id);
}
// Opened from the order history, the back arrow returns to it as it was shown, with History lit (since
// 2026-12-10); otherwise staff go back to the Orders tab they last opened, and the owner to the dashboard.
$history = $id === false ? null : history_back($id);
$frame = $isStaff
    ? ['me' => $me, 'active' => $history === null ? 'orders' : 'history', 'back' => $history ?? staff_orders_path()]
    : ['me' => $me, 'active' => 'history', 'back' => $history ?? 'owner/', 'narrow' => true];
if ($history !== null) {
    $frame['back_text'] = 'Back to Order history';
}
$sale = $id === false ? null : load_sale($db, $id, $now);
if ($sale === null) {
    not_found_page('Order not found.', $frame);
}
$id = $sale['sale_id'];
$isOrder = $sale['type'] === 'full-service';
$customer = $sale['customer'];
['errors' => $errors, 'typed' => $typed] = take_sent_back("order-$id");
// The ready-time form shows while the order is in progress. A change refused because the order moved on since the
// page was opened comes back to no form, so its message shows with the status messages instead.
$readyForm = $isStaff && $sale['is_open'] && $sale['status'] === 'In Progress';
if (!$readyForm && isset($errors['ready_time'])) {
    $errors['status'] = $errors['ready_time'];
}
$pegFrom = take_peg($id);

// The badges by the code: how the order stands, how it is paid, and whether it was taken on paper.
$badges = match ($sale['state']) {
    'cancelled' => [badge('Cancelled')],
    'voided' => [badge('Voided'), badge('Refunded')],
    default => array_filter([
        $isOrder ? badge($sale['status']) : null,
        $sale['is_overdue'] ? badge('Overdue') : null,
        badge($sale['payment_status']),
    ]),
};
if ($sale['entered_late']) {
    $badges[] = badge('Entered late');
}

// Label => HTML, read like the paper slip.
$facts = [$isOrder ? 'Dropped off' : 'Date' => e(fmt_time($sale['received_at']))];
if (($late = late_entry_text($sale)) !== null) {
    $facts['Taken on paper'] = e($late);
}
if ($isOrder) {
    $facts['Ready by'] = $sale['promised_ready_at'] === null ? '<span class="muted">Not set</span>' : e(fmt_time($sale['promised_ready_at']));
    if ($sale['is_open'] && $sale['status'] === 'Ready for Pickup') {
        $days = $sale['ready_days'];
        $facts['Ready since'] = e(fmt_time($sale['status_at'])) . match (true) {
            $days > READY_FLAG_DAYS => ' <span class="badge badge-late">' . e(wait_text($days)) . '</span>',
            $days > 0 => ' · ' . e(wait_text($days)),
            default => '',
        };
    }
    if ($sale['is_open'] && $sale['status'] === 'Unclaimed') {
        $facts['Unclaimed since'] = e(fmt_time($sale['status_at']));
    }
    if ($sale['claimed_at'] !== null) {
        $facts['Claimed'] = e(fmt_time($sale['claimed_at']));
    }
}
$facts['Total'] = '<span class="money">' . e(peso($sale['total'])) . '</span>';

// What staff can do next. The main one (orange) is the next step in the order's life: Ready for Pickup while it is in
// progress, Release once it is ready. Then Back to In Progress, the pages that apply and exist so far, and Mark
// Unclaimed last, away from the main step, because it can't be undone.
$moves = $isStaff && $sale['is_open'] ? allowed_next_statuses($sale['status']) : [];
$pages = $isStaff ? array_filter(order_actions($sale), fn (array $page): bool => is_file(APP_ROOT . '/' . $page[0])) : [];
$main = match (true) {
    $sale['status'] === 'In Progress' && in_array('Ready for Pickup', $moves, true) => 'Ready for Pickup',
    isset($pages['release']) && in_array($sale['status'], ['Ready for Pickup', 'Unclaimed'], true) => 'release',
    default => null,
};
$moveLabel = fn (string $to): string => match ($to) {
    'Ready for Pickup' => 'Mark Ready for Pickup',
    'In Progress' => 'Back to In Progress',
    'Unclaimed' => 'Mark Unclaimed',
};
$pageUrl = fn (string $key): string => url($pages[$key][0] . '?id=' . $id);
// One status change, in a form of its own, so each button carries its own token. Mark Unclaimed asks first, in
// #unclaimed-dialog: it can't be undone, and a one-handed tap could land on it.
$moveForm = fn (string $to): string => '<form method="post" action="' . e(url('staff/status.php')) . '" data-once' . ($to === 'Unclaimed' ? ' data-confirm="unclaimed-dialog"' : '') . '>'
    . '<input type="hidden" name="token" value="' . e(form_token()) . '">'
    . '<input type="hidden" name="id" value="' . $id . '">'
    . '<input type="hidden" name="action" value="status">'
    . '<button class="btn ' . ($main === $to ? 'btn-primary' : 'btn-secondary') . '" type="submit" name="status" value="' . e($to) . '"'
    . ($to === 'Unclaimed' ? ' aria-describedby="unclaimed-hint"' : '') . '>' . e($moveLabel($to)) . '</button>'
    . '</form>';
$did = ['create' => 'Created', 'edit' => 'Edited', 'cancel' => 'Cancelled', 'correct' => 'Corrected', 'void' => 'Voided'];

// "Order details" wraps beside the widest clock ("Mon, May 28") on a 390px phone, so the top bar says "Details";
// the sheet under it names the order in large type, and the browser tab says "Order 09-02".
page_header(($isOrder ? 'Order ' : '') . sale_label($sale), $frame + ['heading' => 'Details']);
?>
<div class="details">
    <article class="card order-head" aria-labelledby="order-code">
        <div class="order-head-top">
<?php if ($isOrder): ?>
            <h2 class="order-head-code" id="order-code"><span>Order</span> <?= e($sale['order_code']) ?></h2>
<?php else: ?>
            <h2 class="order-head-code is-sale" id="order-code"><?= e(sale_label($sale)) ?></h2>
<?php endif; ?>
            <p class="cluster"><?= implode(' ', $badges) ?></p>
        </div>
<?php if ($isOrder): ?>
        <p class="order-head-customer"><?php if ($customer === null): ?><span class="muted">(deleted customer)</span><?php else: ?><b><?= e($customer['customer_name']) ?></b> <span class="money"><?= e(format_contact($customer['contact_no'])) ?></span><?php endif; ?></p>
<?php endif; ?>
        <dl class="facts">
<?php foreach ($facts as $label => $value): ?>
            <dt><?= e($label) ?></dt>
            <dd><?= $value ?></dd>
<?php endforeach; ?>
        </dl>
<?php if (($stageLine = stage_line($sale, $now, $pegFrom)) !== ''): ?>
        <?= $stageLine ?>
<?php endif; ?>
<?php if ($readyForm): // once ready, the promise measures nothing ?>
        <details class="ready-time"<?= isset($errors['ready_time']) ? ' open' : '' ?>>
            <summary class="btn btn-quiet"><?= $sale['promised_ready_at'] === null ? 'Set the ready time' : 'Change the ready time' ?></summary>
            <form class="reveal" method="post" action="<?= e(url('staff/status.php')) ?>" data-once>
                <input type="hidden" name="token" value="<?= e(form_token()) ?>">
                <input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="action" value="promised">
<?php if ($sale['promised_ready_at'] !== null): ?>
                <p class="ready-now">Current promise: <b><?= e(fmt_time($sale['promised_ready_at'])) ?></b></p>
<?php endif; ?>
                <?= ready_time_field(isset($errors['ready_time']) ? $typed : promise_as_typed($sale['promised_ready_at'], $now), $errors, $now, 'After drop-off.', true) ?>
                <div class="ready-actions">
                    <button class="btn btn-secondary" type="submit">Save ready time</button>
<?php if ($sale['promised_ready_at'] !== null): // after Save, so Enter in the form saves ?>
                    <button class="btn btn-quiet" type="submit" name="clear" value="1" formnovalidate>Clear<span class="visually-hidden"> the ready time</span></button>
<?php endif; ?>
                </div>
            </form>
        </details>
<?php endif; ?>
    </article>

<?php if ($moves !== [] || $pages !== [] || isset($errors['form'])): ?>
    <section class="order-next" aria-label="What to do next">
<?php if (isset($errors['form'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>
<?php if (isset($errors['status'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['status']) ?></div>
<?php endif; ?>
<?php if ($main === 'release'): ?>
        <a class="btn btn-primary" href="<?= e($pageUrl('release')) ?>"><?= e($pages['release'][1]) ?></a>
<?php endif; ?>
<?php foreach (array_diff($moves, ['Unclaimed']) as $to): ?>
        <?= $moveForm($to) ?>
<?php endforeach; ?>
<?php $links = array_diff_key($pages, $main === 'release' ? ['release' => 1] : []); ?>
<?php if ($links !== []): ?>
        <div class="next-pages">
<?php foreach ($links as $key => [, $label]): ?>
            <a class="btn btn-secondary" href="<?= e($pageUrl($key)) ?>"><?= e($label) ?></a>
<?php endforeach; ?>
        </div>
<?php endif; ?>
<?php if (in_array('Unclaimed', $moves, true)): ?>
        <?= $moveForm('Unclaimed') ?>
        <p class="hint" id="unclaimed-hint">Unclaimed can't be changed back. The order can still be released.</p>
        <?= confirm_dialog('unclaimed-dialog', 'Mark ' . $sale['order_code'] . ' Unclaimed?', "It can't be changed back. The order can still be released.", 'Mark Unclaimed') ?>
<?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($isOrder): ?>
    <section aria-labelledby="status-title">
        <h2 class="details-title" id="status-title">Status</h2>
        <ol class="card history">
<?php foreach ($sale['statuses'] as $row): ?>
            <li class="history-row">
                <?= badge($row['status']) ?>
                <span><?= e(fmt_time($row['changed_at'])) ?></span>
                <span class="history-who">by <?= e($row['staff']) ?><?php if ($row['entered_at'] !== $row['changed_at']): ?> · entered <?= e(fmt_time($row['entered_at'])) ?><?php endif; ?></span>
            </li>
<?php endforeach; ?>
        </ol>
    </section>
<?php endif; ?>

    <section aria-labelledby="changes-title">
        <h2 class="details-title" id="changes-title">Items and changes</h2>
        <ol class="card history">
<?php foreach ($sale['revisions'] as $rev): ?>
            <li class="revision">
                <p class="history-row"><b><?= e($did[$rev['action']]) ?></b> <span><?= e(fmt_time($rev['effective_at'])) ?></span> <span class="history-who">by <?= e($rev['staff']) ?></span></p>
<?php if ($rev['reason'] !== null): ?>
                <p class="revision-reason">Reason: <?= e($rev['reason']) ?></p>
<?php endif; ?>
<?php if ($rev['items'] !== []): ?>
                <?= lines_table($rev['items'], $rev['total'], $did[$rev['action']] . ': the items') ?>
<?php endif; ?>
            </li>
<?php endforeach; ?>
        </ol>
    </section>

    <section aria-labelledby="payments-title">
        <h2 class="details-title" id="payments-title">Payments</h2>
<?php if ($sale['payments'] === []): ?>
        <p class="card details-none"><?= $sale['state'] === 'active' ? 'No payment yet. Still owed: <b class="money">' . e(peso($sale['total'])) . '</b>' : 'No payment.' ?></p>
<?php else: ?>
        <ol class="card history">
<?php foreach ($sale['payments'] as $pay): ?>
            <li class="payment">
                <p class="history-row"><b><?= $pay['kind'] === 'refund' ? 'Refund' : 'Payment' ?></b> <b class="money"><?= e(peso($pay['amount'])) ?></b><?php if ($pay['or_number'] !== null && $pay['or_number'] !== ''): ?> <span>OR <?= e($pay['or_number']) ?></span><?php endif; ?><?= $pay['entered_late'] ? ' ' . badge('Entered late') : '' ?></p>
                <p class="payment-split"><?= implode(' · ', array_filter([
                    $pay['cash'] > 0 ? 'Cash <span class="money">' . e(peso($pay['cash'])) . '</span>' : null,
                    $pay['gcash'] > 0 ? 'GCash <span class="money">' . e(peso($pay['gcash'])) . '</span>, ref ' . e($pay['gcash_reference']) : null,
                ])) ?></p>
                <p class="history-who"><?= e(fmt_time($pay['paid_at'])) ?> by <?= e($pay['staff']) ?><?php if ($pay['entered_late']): ?> · entered <?= e(fmt_time($pay['entered_at'])) ?><?php endif; ?></p>
            </li>
<?php endforeach; ?>
        </ol>
<?php endif; ?>
    </section>
</div>
<?php page_footer();
