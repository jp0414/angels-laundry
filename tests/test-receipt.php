<?php
// The e-receipt (app/receipt.php): what the customer needs from it at a glance, on the counter phone or their own.
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 12:00:00');
// $atCounter: the copy on the counter phone (staff/receipt.php); false for the customer's own (customer/receipt.php).
$receipt = function (int $id, bool $first, bool $atCounter) use ($t, $now): string {
    ob_start();
    render_receipt(load_sale($t, $id, $now), $first, $atCounter);
    return (string) ob_get_clean();
};
$a = new_order($t, $s, at('2026-12-08 09:00:00'));
$account = format_account_no(load_sale($t, $a, $now)['customer']['account_no']);
check('the first e-receipt puts the account number under the name, where a photo of its top catches it',
    preg_match('#<div class="receipt-head">.*?<p class="receipt-head-account">Your account <b>' . preg_quote($account, '#') . '</b> · PIN: the last 4 digits of your number</p>#s', $receipt($a, true, true)) === 1);
check('…and later ones do not', !str_contains($receipt($a, false, true), 'receipt-head-account'));
$address = preg_quote(e(shop()['address']), '#');
check("the customer's own e-receipt gives the shop's contacts under its address", preg_match('#<header class="receipt-shop">.*?' . $address . '.*?href="tel:\+639561922900".*?</header>#s', $receipt($a, false, false)) === 1);
// The counter's copy of an order keeps the shop's address and hours, without the contact icons or the rules link (the
// user, 2026-12-10), and lists the conditions, which the SRS puts on every e-receipt (p.6, 2026-12-13).
$counter = $receipt($a, false, true);
check("the counter's e-receipt of an order keeps the shop's address and hours…", preg_match('#<header class="receipt-shop">.*?' . $address
    . '.*?<p>Open ' . preg_quote(e(shop()['hours']), '#') . '</p>.*?</header>#s', $counter) === 1);
check('…without the contact icons', !str_contains($counter, 'shop-contacts') && !str_contains($counter, 'href="tel:'));
check('…or the rules link', !str_contains($counter, 'rules.php'));
check('…but lists the conditions, as the SRS asks (p.6)', str_contains($counter, '<section class="receipt-conditions"') && str_contains($counter, e(shop()['rules'][0])));
check('an order still to be paid says Unpaid on both copies, as the SRS says (p.8)', str_contains($counter, badge('Unpaid'))
    && str_contains($receipt($a, false, false), badge('Unpaid')) && !str_contains($counter . $receipt($a, false, false), 'Pay at pickup'));
$g = new_order($t, $s, at('2026-12-08 10:00:00'), ['payment' => ['or_number' => '0419', 'cash' => 0, 'gcash' => 20000, 'gcash_ref' => '6418038490359', 'paid_at' => null]]);
check('a paid e-receipt says how it was paid, with the GCash reference', str_contains($receipt($g, false, true), '<span class="receipt-paid">GCash ₱200.00 · ref 6418038490359</span>'));
check('the payment lines name each part, and a refund as one', receipt_payment_lines([
    ['kind' => 'payment', 'cash' => 20000, 'gcash' => 25000, 'gcash_reference' => 'G1'],
    ['kind' => 'refund', 'cash' => 22000, 'gcash' => 0, 'gcash_reference' => null],
]) === '<span class="receipt-paid">Cash ₱200.00 · GCash ₱250.00 · ref G1</span><span class="receipt-paid">Refund: Cash ₱220.00</span>');
$less = lines_table([['item_id' => 15, 'item_name' => 'Own detergent', 'quantity' => 2, 'unit_price' => -1500, 'line_total' => -3000]], 37000, 'x');
check('a deduction on the e-receipt reads as money off, after a minus', str_contains($less, 'less ₱15.00 each') && str_contains($less, '−₱30.00'));

// The conditions come from the boards, chosen by kind of sale.
$rules = shop()['rules'];
check('a full-service e-receipt lists the five rules', receipt_conditions('full-service') === $rules);
check('a self-service e-receipt lists rule 2, then reminders 4 to 6', receipt_conditions('self-service') === [$rules[1],
    'Do not overload or underload. Machines have a minimum load of 5 kg and a maximum load of 8 kg. Overloading the machines will compromise the quality of the wash.',
    "Right measurement. It's recommended to use only 60 ml to 80 ml of liquid detergent. Use liquid detergent only.",
    'Prohibited items. Pillows, stuffed toys, rags, delicate items (gowns and barong), hospital linens, thick comforters and rubber shoes are not allowed.']);
$self = create_self_service_sale($t, $s, ['items' => [item_id($t, 'Regular Wash') => 1], 'payment' => cash_payment(6000, '0901'), 'late' => null], at('2026-12-08 11:00:00'));
$rulesLink = '<a href="' . e(url('rules.php')) . '">All laundry rules and reminders</a>';
$own = $receipt($a, false, false);
check("the customer's own e-receipt lists the conditions and links the rules page", str_contains($own, '<section class="receipt-conditions"') && str_contains($own, $rulesLink));
// A self-service sale's counter e-receipt leaves out the contact icons and the links too (since 2026-12-10, chosen
// on a mockup of both), and lists its own conditions (SRS p.6).
$selfCounter = $receipt($self, false, true);
check("a self-service sale's counter e-receipt lists its own conditions, without the contact icons or the links", str_contains($selfCounter, '<section class="receipt-conditions"')
    && str_contains($selfCounter, e(receipt_conditions('self-service')[1])) && !str_contains($selfCounter, 'shop-contacts')
    && !str_contains($selfCounter, 'rules.php') && !str_contains($selfCounter, 'Self-service guidelines'));
// No page shows a self-service sale's own copy now; render_receipt() still gives it the sale's lines and the guidelines.
$selfOwn = $receipt($self, false, false);
check('only a self-service e-receipt links the guidelines on Facebook', !str_contains($own, 'Self-service guidelines')
    && str_contains($selfOwn, '<a href="https://www.facebook.com/angelslaundry.langkaan1" target="_blank" rel="noopener">Self-service guidelines on our Facebook page'));
check('no e-receipt mentions disposal', !preg_match('/dispos/i', $own . $selfOwn));
