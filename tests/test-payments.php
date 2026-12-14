<?php
$now = at('2026-12-08 12:00:00');
$p = payment_from_form(['paid_by' => 'both', 'or_number' => ' 0033 ', 'cash' => '200', 'gcash' => '240.00', 'gcash_ref' => ' 5551234 '], $now);
check('a Cash + GCash form becomes a payment in centavos', $p === ['paid_by' => 'both', 'or_number' => '0033', 'cash' => 20000, 'gcash' => 24000, 'gcash_ref' => '5551234', 'paid_at' => null, 'due' => 0]);
check('a blank amount means zero; commas are fine', payment_from_form(['paid_by' => 'both', 'or_number' => '1', 'cash' => '1,440', 'gcash' => ''], $now)['gcash'] === 0);
check('a typo in an amount is refused', throws(fn () => payment_from_form(['paid_by' => 'both', 'cash' => '44O'], $now), 'Enter the cash amount in pesos, like 150 or 150.50.'));
check('…in GCash too', throws(fn () => payment_from_form(['paid_by' => 'both', 'gcash' => 'x'], $now), 'Enter the GCash amount in pesos, like 150 or 150.50.'));
check('an outage payment needs its real time', throws(fn () => payment_from_form(['paid_by' => 'cash', 'late' => '1', 'paid_at' => ''], $now), 'Enter the date and time the payment was taken.'));
check('an outage payment keeps its real time', payment_from_form(['paid_by' => 'cash', 'late' => '1', 'paid_at' => '2026-12-07T18:30'], $now)['paid_at'] == at('2026-12-07 18:30:00'));
// Staff pick how the customer paid; paid by Cash or GCash, the amount is the amount due (the payment design, 2026-12-10).
$byCash = ['paid_by' => 'cash', 'or_number' => '0034', 'cash' => '44O', 'gcash' => 'x', 'gcash_ref' => '', 'due' => '44000'];
check('paid by Cash or GCash, the amount boxes are not read, so a typo left in them is no matter',
    payment_from_form($byCash, $now) === ['paid_by' => 'cash', 'or_number' => '0034', 'cash' => null, 'gcash' => null, 'gcash_ref' => '', 'paid_at' => null, 'due' => 44000]
    && payment_from_form(['paid_by' => 'gcash'] + $byCash, $now)['gcash'] === null);
check('a payment with no method picked is refused', throws(fn () => payment_from_form(['or_number' => '1', 'cash' => '440'], $now), 'Choose Cash, GCash or Cash + GCash.')
    && throws(fn () => payment_from_form(['paid_by' => 'card'], $now), 'Choose Cash, GCash or Cash + GCash.')
    && throws(fn () => payment_from_form(['paid_by' => ['cash']], $now), 'Choose Cash, GCash or Cash + GCash.'));
$settled = check_payment(payment_from_form($byCash, $now), 44000, 'payment', $now);
check('paid by Cash: all of the amount due in cash', $settled['cash'] === 44000 && $settled['gcash'] === 0 && $settled['or_number'] === '0034');
check('paid by GCash: all of it by GCash, which needs its reference',
    throws(fn () => check_payment(payment_from_form(['paid_by' => 'gcash'] + $byCash, $now), 44000, 'payment', $now), 'Enter the GCash reference number.')
    && check_payment(payment_from_form(['paid_by' => 'gcash', 'gcash_ref' => '5559876'] + $byCash, $now), 44000, 'payment', $now)['gcash'] === 44000);
check('…a refund by Cash needs no OR number', check_payment(['or_number' => '', 'due' => 20000] + payment_from_form($byCash, $now), 20000, 'refund', $now)['cash'] === 20000);
// Paid by Cash or GCash nothing typed says how much, so the page sends the amount it showed (due): one that changed
// since the page opened (another phone added to the order) is refused, not saved as collected (since 2026-12-11).
$changed = 'The amount changed to ₱440.00 since this page opened. Check it with the customer.';
check('…if the amount changed since the page opened, Cash or GCash is refused', throws(fn () => check_payment(payment_from_form(['due' => '42000'] + $byCash, $now), 44000, 'payment', $now), $changed)
    && throws(fn () => check_payment(payment_from_form(['paid_by' => 'gcash', 'gcash_ref' => '5559876', 'due' => ''] + $byCash, $now), 44000, 'refund', $now), $changed));
check('…and Cash + GCash still has to add up', throws(fn () => check_payment(payment_from_form(['paid_by' => 'both', 'or_number' => '1', 'cash' => '200',
    'gcash' => '100', 'gcash_ref' => '5'], $now), 44000, 'payment', $now), 'Cash plus GCash must equal ₱440.00.'));
$ok = ['or_number' => '0033', 'cash' => 20000, 'gcash' => 24000, 'gcash_ref' => '5551234', 'paid_at' => null];
check('a split that adds up passes', passes(fn () => check_payment($ok, 44000, 'payment', $now)));
check('cash plus GCash must equal the amount exactly', throws(fn () => check_payment(['gcash' => 23999] + $ok, 44000, 'payment', $now), 'Cash plus GCash must equal ₱440.00.'));
check('a payment needs an OR number', throws(fn () => check_payment(['or_number' => ''] + $ok, 44000, 'payment', $now), 'Enter the OR number.'));
check('a refund does not', passes(fn () => check_payment(['or_number' => ''] + $ok, 44000, 'refund', $now)));
check('a GCash part needs its reference', throws(fn () => check_payment(['gcash_ref' => ''] + $ok, 44000, 'payment', $now), 'Enter the GCash reference number.'));
check('all cash needs no reference', passes(fn () => check_payment(cash_payment(44000), 44000, 'payment', $now)));
check('a payment time in the future is refused', throws(fn () => check_payment(['paid_at' => at('2026-12-08 12:01:00')] + $ok, 44000, 'payment', $now), "The payment time can't be in the future."));
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 12:00:00');
$id = new_order($t, $s, at('2026-12-08 09:00:00'), ['items' => [item_id($t, 'Regular Full Service') => 2]]);
record_payment($t, $s, $id, ['or_number' => '0033', 'cash' => 15000, 'gcash' => 25000, 'gcash_ref' => '9012345', 'paid_at' => null], $now);
$x = load_sale($t, $id, $now);
check('a split payment makes the order Paid', $x['payment_status'] === 'Paid' && $x['paid_cash'] === 15000 && $x['paid_gcash'] === 25000);
check('the payment is linked to the current revision', $x['payments'][0]['revision_id'] === $x['revisions'][0]['revision_id']);
check('an order is paid only once', throws(fn () => record_payment($t, $s, $id, cash_payment(40000), $now), 'This order is already paid.'));
$late = new_order($t, $s, at('2026-12-08 10:00:00'));
check('an outage payment before drop-off is refused', throws(fn () => record_payment($t, $s, $late, ['paid_at' => at('2026-12-08 09:59:00')] + cash_payment(20000), $now), "The payment time can't be before drop-off (Dec 8, 2026, 10:00 AM)."));
record_payment($t, $s, $late, ['paid_at' => at('2026-12-08 11:00:00')] + cash_payment(20000), $now);
$p = load_sale($t, $late, $now)['payments'][0];
check('an outage payment keeps its real time and is marked entered late', $p['paid_at'] === '2026-12-08 11:00:00' && $p['entered_at'] === '2026-12-08 12:00:00' && $p['entered_late']);
$c = new_order($t, $s, at('2026-12-08 10:30:00'));
force_revision($t, $c, $s, 'cancel', '2026-12-08 10:40:00', 'Duplicate');
check('a cancelled order takes no payment', throws(fn () => record_payment($t, $s, $c, cash_payment(20000), $now), 'This order was cancelled.'));
$g = new_order($t, $s, at('2026-12-08 10:50:00'));
record_payment($t, $s, $g, ['paid_by' => 'gcash', 'or_number' => '0040', 'cash' => null, 'gcash' => null, 'gcash_ref' => '5550001', 'paid_at' => null, 'due' => 20000], $now);
$gx = load_sale($t, $g, $now);
check('an order paid by GCash is Paid, its total saved as GCash', $gx['payment_status'] === 'Paid' && $gx['paid_gcash'] === 20000 && $gx['paid_cash'] === 0);
$open = new_order($t, $s, at('2026-12-08 11:10:00'));
$shown = payment_from_form(['due' => '20000'] + $byCash, $now); // the Pay page showed ₱200.00…
edit_order($t, $s, $open, [item_id($t, 'Regular Full Service') => 1, item_id($t, 'Ariel (detergent)') => 2], '', $now); // …then another phone added Ariel × 2
check('a Pay page left open while another phone adds to the order records nothing',
    throws(fn () => record_payment($t, $s, $open, $shown, $now), 'The amount changed to ₱230.00 since this page opened. Check it with the customer.')
    && load_sale($t, $open, $now)['payment_status'] === 'Unpaid');

// 2026-12-13: a paper payment typed at the drop-off's own minute. A drop-off taken in the app keeps its seconds, but
// staff type whole minutes, so that minute counts, and the payment goes on record at the drop-off time.
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 12:00:00');
$sec = new_order($t, $s, at('2026-12-08 10:00:37'));
try {
    record_payment($t, $s, $sec, ['paid_at' => at('2026-12-08 10:00:00')] + cash_payment(20000, '0401'), $now);
} catch (InvalidArgumentException $e) {
    echo '     got the message: ' . $e->getMessage() . PHP_EOL;
}
$x = load_sale($t, $sec, $now);
check("a paper payment typed at the drop-off's own minute is recorded", $x['payment_status'] === 'Paid');
check('…at the drop-off time, not before it', ($x['payments'][0]['paid_at'] ?? null) === '2026-12-08 10:00:37');
$early = new_order($t, $s, at('2026-12-08 10:30:37'));
check('…but one typed in an earlier minute is still refused', throws(fn () => record_payment($t, $s, $early, ['paid_at' => at('2026-12-08 10:29:00')] + cash_payment(20000, '0402'), $now), "The payment time can't be before drop-off (Dec 8, 2026, 10:30 AM)."));
$unpaid = new_order($t, $s, at('2026-12-08 11:15:42'));
release_order($t, $s, $unpaid, ['code' => load_sale($t, $unpaid, $now)['order_code'], 'proof' => 'e-receipt', 'payment' => cash_payment(20000, '0403'), 'released_at' => at('2026-12-08 11:15:00')], $now);
$x = load_sale($t, $unpaid, $now);
check('an unpaid order released on paper in its drop-off minute is paid and claimed', $x['payment_status'] === 'Paid' && $x['status'] === 'Claimed');
