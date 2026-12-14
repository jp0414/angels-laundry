<?php
// The e-receipt: what the customer sees on the counter phone after drop-off (staff/receipt.php), and later on
// their own phone. It is never an official receipt, and it never shows the last four digits of the contact
// number, because those are the customer's PIN.

// Prints a sale's e-receipt as one white sheet. $firstOrder adds the customer's account number, where to check
// their laundry, and the privacy notice: the customer gets these once, on their first order's receipt. $atCounter is
// the copy on the counter phone (staff/receipt.php). It keeps the shop's address and hours but leaves out its contact
// icons and the links under the conditions, which an order's customer finds on their own e-receipt (since
// 2026-12-10); it still lists the conditions, which the SRS puts on every e-receipt (p.6). A self-service sale's too,
// though its customer has no account: no page shows a sale's own copy now.
function render_receipt(array $sale, bool $firstOrder, bool $atCounter): void
{
    $shop = shop();
    $isOrder = $sale['type'] === 'full-service';
    $customer = $sale['customer'];
    $orNumbers = array_unique(array_filter(array_map(
        fn (array $p): ?string => $p['kind'] === 'payment' ? $p['or_number'] : null,
        $sale['payments']
    )));
    $state = match ($sale['state']) {
        'cancelled' => badge('Cancelled'),
        'voided' => badge('Voided'),
        default => $isOrder ? badge($sale['status']) : '',
    };
    ?>
<article class="card receipt" aria-labelledby="receipt-title">
    <header class="receipt-shop">
        <?= logo(56, '') ?>
        <p class="receipt-shop-name"><?= e($shop['name']) ?></p>
        <p class="receipt-branch"><?= e($shop['branch']) ?></p>
        <p><?= e($shop['address']) ?></p>
<?php if (!$atCounter): ?>
        <?= shop_contact_links() ?>
<?php endif; ?>
        <p>Open <?= e($shop['hours']) ?></p>
    </header>
    <p class="receipt-note">E-receipt · <?= e($shop['receipt_note']) ?></p>

    <div class="receipt-head">
<?php if ($isOrder): ?>
        <h2 class="receipt-code" id="receipt-title"><span>Order</span> <?= e($sale['order_code']) ?></h2>
<?php if ($customer !== null): ?>
        <p><b><?= e($customer['customer_name']) ?></b> · <span class="money"><?= e(mask_contact($customer['contact_no'])) ?></span></p>
<?php if ($firstOrder): // the one thing they need to sign in, where a photo of the top of the screen catches it ?>
        <p class="receipt-head-account">Your account <b><?= e(format_account_no($customer['account_no'])) ?></b> · PIN: the last 4 digits of your number</p>
<?php endif; ?>
<?php else: ?>
        <p class="muted">(deleted customer)</p>
<?php endif; ?>
<?php else: ?>
        <h2 class="receipt-code receipt-code-sale" id="receipt-title">Self-service sale</h2>
<?php endif; ?>
    </div>

    <dl class="receipt-meta">
        <dt><?= $isOrder ? 'Dropped off' : 'Date' ?></dt>
        <dd><?= e(fmt_time($sale['received_at'])) ?></dd>
<?php if ($isOrder && $sale['promised_ready_at'] !== null): ?>
        <dt>Ready by</dt>
        <dd><?= e(fmt_time($sale['promised_ready_at'])) ?></dd>
<?php endif; ?>
<?php if ($state !== ''): ?>
        <dt>Status</dt>
        <dd><?= $state ?></dd>
<?php endif; ?>
        <dt>Payment</dt>
        <dd><?= badge($sale['payment_status']) ?><?php if ($sale['payment_status'] === 'Paid' && $orNumbers !== []): ?> <span class="receipt-or">OR <?= e(implode(', ', $orNumbers)) ?></span><?php endif; ?><?= receipt_payment_lines($sale['payments']) ?></dd>
    </dl>

    <?= lines_table($sale['items'], $sale['total'], 'What was ordered', $shop['inclusions']) ?>

<?php if ($firstOrder && $customer !== null): ?>
    <section class="receipt-account" aria-labelledby="receipt-account-title">
        <h3 id="receipt-account-title">Your account</h3>
        <dl>
            <dt>Account number</dt>
            <dd class="receipt-account-no"><?= e(format_account_no($customer['account_no'])) ?></dd>
            <dt>PIN</dt>
            <dd>The last 4 digits of your contact number</dd>
        </dl>
        <p>Check your laundry at <span class="address"><?= e(absolute_url()) ?></span></p>
        <p class="receipt-privacy"><?= e($shop['privacy_notice']) ?></p>
    </section>
<?php endif; ?>

    <section class="receipt-conditions" aria-labelledby="receipt-conditions-title">
        <h3 id="receipt-conditions-title">Conditions</h3>
        <ol>
<?php foreach (receipt_conditions($sale['type']) as $condition): ?>
            <li><?= e($condition) ?></li>
<?php endforeach; ?>
        </ol>
<?php if (!$atCounter): ?>
        <ul class="receipt-links">
            <li><a href="<?= e(url('rules.php')) ?>">All laundry rules and reminders</a></li>
<?php if ($sale['type'] === 'self-service'): ?>
            <li><a href="<?= e($shop['facebook_url']) ?>" target="_blank" rel="noopener">Self-service guidelines on our Facebook page<span class="visually-hidden"> (opens in a new tab)</span></a></li>
<?php endif; ?>
        </ul>
<?php endif; ?>
    </section>
</article>
<?php
}

// The conditions an e-receipt lists, from the shop's boards: on a full-service order, its
// five rules; on a self-service sale, rule 2, then reminders 4 to 6, which matter to someone about to load a machine.
function receipt_conditions(string $type): array
{
    $shop = shop();
    if ($type === 'full-service') {
        return $shop['rules'];
    }
    $reminders = array_map(fn (array $r): string => $r['title'] . ' ' . $r['text'], array_slice($shop['reminders'], 3, 3));
    return array_merge([$shop['rules'][1]], $reminders);
}

// How each payment was made, and each refund handed back, one line each on the e-receipt: "Cash ₱200.00 · GCash
// ₱250.00 · ref 6418038490359", "Refund: Cash ₱220.00". A part of ₱0 is left out.
function receipt_payment_lines(array $payments): string
{
    $lines = '';
    foreach ($payments as $p) {
        $parts = [];
        if ($p['cash'] > 0) {
            $parts[] = 'Cash ' . peso($p['cash']);
        }
        if ($p['gcash'] > 0) {
            $parts[] = 'GCash ' . peso($p['gcash']);
            if (($p['gcash_reference'] ?? '') !== '') {
                $parts[] = 'ref ' . $p['gcash_reference'];
            }
        }
        $lines .= '<span class="receipt-paid">' . ($p['kind'] === 'refund' ? 'Refund: ' : '') . e(implode(' · ', $parts)) . '</span>';
    }
    return $lines;
}

// What a customer needs to pick up an order that is ready (or unclaimed, which can still be picked up): the hours,
// what is left to pay, and what to show at the counter (the first claim proof in app/status.php). Null otherwise.
function pickup_note(array $sale): ?string
{
    if ($sale['state'] !== 'active' || !in_array($sale['status'], ['Ready for Pickup', 'Unclaimed'], true)) {
        return null;
    }
    $owed = max(0, $sale['total'] - $sale['net_paid']);
    return 'Pick up ' . shop()['hours'] . '.'
        . ($sale['payment_status'] === 'Unpaid' && $owed > 0 ? ' ' . peso($owed) . ' to pay at pickup.' : '')
        . ' Show your e-receipt at the counter.';
}

// The Ready by value on a customer's active order, whatever its status (SRS p.5: every active order shows its promised
// ready time). With none set: "Not set yet" while it can still be set, "Not set" once the order is ready or unclaimed.
function ready_by(array $sale): string
{
    if ($sale['promised_ready_at'] === null) {
        return '<span class="muted">' . ($sale['status'] === 'In Progress' ? 'Not set yet' : 'Not set') . '</span>';
    }
    return e(fmt_time($sale['promised_ready_at'], 'short')) . ($sale['is_overdue'] ? ' ' . badge('Running late') : '');
}

// The items as a quiet table: each item over its unit price, then the quantity and the amount, and the total under
// a rule. The e-receipt shows the current items, each service with what it includes ($inclusions, by item id) on a
// row of its own under it, across the table so it fits on one line; the order details show one table per revision,
// without them.
function lines_table(array $items, int $total, string $caption, array $inclusions = []): string
{
    $rows = '';
    foreach ($items as $line) {
        $each = match (true) {
            $line['unit_price'] === 0 => 'Included',
            $line['unit_price'] < 0 => 'less ' . e(peso(-$line['unit_price'])) . ' each', // own supplies: money off
            default => e(peso($line['unit_price'])) . ' each',
        };
        $includes = $inclusions[$line['item_id']] ?? null;
        $rows .= '<tr' . ($includes === null ? '' : ' class="has-includes"') . '>'
            . '<th scope="row">' . e($line['item_name']) . '<small>' . $each . '</small></th>'
            . '<td class="num">' . $line['quantity'] . '</td>'
            . '<td class="money">' . e(peso($line['line_total'])) . '</td></tr>'
            . ($includes === null ? '' : '<tr class="line-includes"><td colspan="3">' . dot_list($includes) . '</td></tr>');
    }
    return '<table class="receipt-lines">'
        . '<caption class="visually-hidden">' . e($caption) . '</caption>'
        . '<thead><tr><th scope="col">Item</th><th scope="col" class="num">Qty</th><th scope="col" class="num">Amount</th></tr></thead>'
        . '<tbody>' . $rows . '</tbody>'
        . '<tfoot><tr><th scope="row" colspan="2">Total</th><td class="money">' . e(peso($total)) . '</td></tr></tfoot>'
        . '</table>';
}
