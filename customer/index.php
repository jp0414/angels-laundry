<?php
// The customer's home: their orders not yet claimed, each on its clothesline with its status
// since when, when it should be ready, what it holds, what it costs (Paid or Unpaid) and its e-receipt,
// and once it is ready, how to pick it up (pickup_note() in app/receipt.php); then their order history, claimed and
// voided orders, the most recently closed first. Cancelled orders never show. No foot (since
// 2026-12-10): the customer reads the shop's contacts, rules and reminders on their e-receipt.
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$customer = require_customer($db);
$now = now();
['active' => $active, 'history' => $history] = customer_orders($db, $customer['customer_id'], $now);
$receipt = fn (array $sale): string => url('customer/receipt.php?id=' . $sale['sale_id']);

page_header('My laundry', ['customer' => $customer, 'heading' => 'Hi, ' . $customer['customer_name']]);
?>
<p class="customer-account">Account <b><?= e(format_account_no($customer['account_no'])) ?></b> · <?= e(mask_contact($customer['contact_no'])) ?></p>

<div class="customer-home">
<section aria-labelledby="active-title">
    <h2 id="active-title">Active orders</h2>
<?php if ($active === []): ?>
    <div class="empty">
        <?= order_line(null, ['In Progress', 'Claimed']) ?>
        <h3>Nothing on the line</h3>
        <p>Laundry you drop off hangs here until you pick it up.</p>
    </div>
<?php else: ?>
    <ol class="my-orders">
<?php foreach ($active as $sale): ?>
        <li class="card my-order">
            <h3 class="my-order-code"><span>Order</span> <?= e($sale['order_code']) ?></h3>
            <p class="my-order-status"><?= badge($sale['status']) ?> <span>since <?= e(fmt_time($sale['status_at'], 'short')) ?></span></p>
            <?= stage_line($sale, $now) ?>
            <p class="my-order-items"><?= e(items_text($sale['items'])) ?></p>
            <dl class="facts">
                <dt>Ready by</dt>
                <dd><?= ready_by($sale) ?></dd>
                <dt>Total</dt>
                <dd><b class="money"><?= e(peso($sale['total'])) ?></b> <?= badge($sale['payment_status']) ?></dd>
            </dl>
<?php if (($note = pickup_note($sale)) !== null): ?>
            <p class="my-order-pickup"><?= e($note) ?></p>
<?php endif; ?>
            <a class="btn btn-secondary my-order-receipt" href="<?= e($receipt($sale)) ?>">View e-receipt</a>
        </li>
<?php endforeach; ?>
    </ol>
<?php endif; ?>
</section>

<section aria-labelledby="past-title">
    <h2 id="past-title">Order history</h2>
<?php if ($history === []): ?>
    <p class="card details-none">Orders you've picked up show here.</p>
<?php else: ?>
    <ol class="card history">
<?php foreach ($history as $sale): ?>
<?php $voided = $sale['state'] === 'voided'; ?>
        <li class="my-past">
            <p class="my-past-head"><b><?= e($sale['order_code']) ?></b> <?= $voided ? badge('Voided') . ' ' . badge('Refunded') : badge('Claimed') ?></p>
            <p class="my-past-total money"><?= e(peso($sale['total'])) ?></p>
            <p class="my-past-when"><?= $voided ? 'Voided ' . e(fmt_time($sale['ended_at'], 'short')) : 'Claimed ' . e(fmt_time($sale['claimed_at'], 'short')) ?></p>
            <a class="my-past-receipt" href="<?= e($receipt($sale)) ?>">View e-receipt</a>
        </li>
<?php endforeach; ?>
    </ol>
<?php endif; ?>
</section>
</div>
<?php page_footer();
