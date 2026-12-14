<?php
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-29 16:00:00');
$in = fn (string $code, string $proof = 'e-receipt', ?array $pay = null, ?DateTimeImmutable $at = null) => ['code' => $code, 'proof' => $proof, 'payment' => $pay, 'released_at' => $at];
$paid = new_order($t, $s, at('2026-12-29 09:00:00'), ['payment' => cash_payment(20000)]);    // 29-01
change_status($t, $s, $paid, 'Ready for Pickup', at('2026-12-29 15:00:00'));
check('a basket code from another order is refused', throws(fn () => release_order($t, $s, $paid, $in('29-02'), $now), 'You typed 29-02, but this order is 29-01. Check the code on the basket slip.'));
check('the claimant check is required', throws(fn () => release_order($t, $s, $paid, $in('2901', ''), $now), 'Choose how the claimant showed the order is theirs.'));
check('a blank or unreadable code asks for the code', throws(fn () => release_order($t, $s, $paid, $in(''), $now), 'Type the code on the basket slip, like 2907 or 29-07.')
    && throws(fn () => release_order($t, $s, $paid, $in('29-0'), $now), 'Type the code on the basket slip, like 2907 or 29-07.'));
release_order($t, $s, $paid, $in('29 1', 'official-receipt'), $now);
$x = load_sale($t, $paid, $now);
check('release marks it Claimed at that time', $x['status'] === 'Claimed' && $x['claimed_at'] === '2026-12-29 16:00:00' && !$x['is_open']);
check('a claimed order is not released again', throws(fn () => release_order($t, $s, $paid, $in('29-01'), $now), 'This order was already claimed.'));
$unpaid = new_order($t, $s, at('2026-12-29 10:00:00'));                                     // 29-02
check('an unpaid order needs its payment', throws(fn () => release_order($t, $s, $unpaid, $in('29-02'), $now), 'This order is unpaid. Record the payment first.'));
check('a short payment releases nothing', throws(fn () => release_order($t, $s, $unpaid, $in('29-02', 'details', cash_payment(10000)), $now), 'Cash plus GCash must equal ₱200.00.') && load_sale($t, $unpaid, $now)['payments'] === [] && load_sale($t, $unpaid, $now)['status'] === 'In Progress');
release_order($t, $s, $unpaid, $in('29-02', 'details', cash_payment(20000, '0200')), $now);
$x = load_sale($t, $unpaid, $now);
check('pay and release in one step', $x['payment_status'] === 'Paid' && $x['status'] === 'Claimed');
$un = new_order($t, $s, at('2026-12-29 11:00:00'), ['payment' => cash_payment(20000)]);   // 29-03
change_status($t, $s, $un, 'Unclaimed', at('2026-12-29 12:00:00'));
release_order($t, $s, $un, $in('29-03', 'photo'), $now);
check('an Unclaimed order can still be released', load_sale($t, $un, $now)['status'] === 'Claimed');
$late = new_order($t, $s, at('2026-12-29 11:30:00'), ['payment' => cash_payment(20000)]); // 29-04
$next = at('2026-12-30 09:00:00');
check('an outage release time in the future is refused', throws(fn () => release_order($t, $s, $late, $in('29-04', 'e-receipt', null, at('2026-12-30 09:01:00')), $next), "The release time can't be in the future."));
check('…or before the last status change', throws(fn () => release_order($t, $s, $late, $in('29-04', 'e-receipt', null, at('2026-12-29 11:00:00')), $next), "The release time can't be before the last status change (Dec 29, 2026, 11:30 AM)."));
release_order($t, $s, $late, $in('29-04', 'e-receipt', null, at('2026-12-29 18:45:00')), $next);
$sts = load_sale($t, $late, $next)['statuses']; $last = end($sts);
check('an outage release keeps the real time and the entry time', $last['changed_at'] === '2026-12-29 18:45:00' && $last['entered_at'] === '2026-12-30 09:00:00');

// An unpaid order released on paper: its payment takes the release's time, and a release time in the future is
// reported as the release's, not the payment's.
$both = new_order($t, $s, at('2026-12-29 12:30:00'));                                      // 29-05
check('a late release with a payment reports the release time', throws(fn () => release_order($t, $s, $both, $in('29-05', 'e-receipt', cash_payment(20000), at('2026-12-30 09:30:00')), $next), "The release time can't be in the future."));
release_order($t, $s, $both, $in('29-05', 'e-receipt', cash_payment(20000, '0205'), at('2026-12-29 18:50:00')), $next);
$p = load_sale($t, $both, $next)['payments'][0];
check('…and its payment is paid at the release time, entered late', $p['paid_at'] === '2026-12-29 18:50:00' && $p['entered_at'] === '2026-12-30 09:00:00' && $p['entered_late']);

// Reading the release form. The outage time is the release's; the payment boxes are read only when they were sent.
$form = ['proof' => ' photo ', 'code' => ' 29 7 ', 'late' => '1', 'released_at' => '2026-12-29T18:45', 'or_number' => '0207', 'paid_by' => 'cash', 'cash' => '', 'gcash' => '', 'gcash_ref' => '', 'due' => '20000', 'paid_at' => '2026-12-29T09:00'];
$r = release_input_from_form($form, $now);
check('the release form reads the proof, the code and the outage time', $r['proof'] === 'photo' && $r['code'] === '29 7' && $r['released_at'] == at('2026-12-29 18:45:00'));
check('…and the payment, which keeps no time of its own', $r['payment'] === ['paid_by' => 'cash', 'or_number' => '0207', 'cash' => null, 'gcash' => null, 'gcash_ref' => '', 'paid_at' => null, 'due' => 20000]);
check('a form without the payment boxes sends no payment', release_input_from_form(['proof' => 'photo', 'code' => '2907'], $now) === ['code' => '2907', 'proof' => 'photo', 'payment' => null, 'released_at' => null]);
check('an outage release needs its time', throws(fn () => release_input_from_form(['late' => '1', 'released_at' => ''] + $form, $now), 'Enter the date and time the order was released.'));
check('a forged list reads as blank', release_input_from_form(['proof' => ['x'], 'code' => ['y']], $now)['proof'] === '' && release_input_from_form(['code' => ['y']], $now)['code'] === '');

// Each refusal shows under its box.
check('release messages show under their boxes', sale_field_of('Choose how the claimant showed the order is theirs.') === 'proof'
    && sale_field_of('You typed 29-02, but this order is 29-01. Check the code on the basket slip.') === 'code'
    && sale_field_of('Type the code on the basket slip, like 2907 or 29-07.') === 'code'
    && sale_field_of('Enter the date and time the order was released.') === 'released_at'
    && sale_field_of("The release time can't be in the future.") === 'released_at'
    && sale_field_of("The release time can't be before the last status change (Dec 29, 2026, 11:30 AM).") === 'released_at'
    && sale_field_of('This order is unpaid. Record the payment first.') === 'form');
check('the proof choices are the four the spec names', array_keys(CLAIM_PROOFS) === ['e-receipt', 'official-receipt', 'photo', 'details']);

// 2026-12-13, SRS p.8 ("An unpaid order must be paid in full before release"): a release dated on paper can't be
// earlier than the order's last payment. A refund doesn't count: the order was paid in full before it.
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $then = at('2026-12-30 09:00:00');
$code = fn (int $id): string => load_sale($t, $id, $then)['order_code'];
$rfs = item_id($t, 'Regular Full Service');
$added = new_order($t, $s, at('2026-12-29 09:00:00'), ['payment' => cash_payment(20000, '0301')]);
correct_order($t, $s, $added, [$rfs => 2], 'Customer added a load', cash_payment(20000, '0302'), at('2026-12-29 14:00:00'));
$refunded = new_order($t, $s, at('2026-12-29 10:00:00'), ['items' => [$rfs => 2], 'payment' => cash_payment(40000, '0303')]);
correct_order($t, $s, $refunded, [$rfs => 1], 'One load too many', cash_payment(20000, ''), at('2026-12-29 14:30:00'));
$payLater = new_order($t, $s, at('2026-12-29 13:00:00'));
record_payment($t, $s, $payLater, cash_payment(20000, '0304'), at('2026-12-30 08:00:00')); // the next morning, not marked late
check('a release dated on paper before the payment is refused', throws(fn () => release_order($t, $s, $payLater, $in($code($payLater), 'e-receipt', null, at('2026-12-29 18:00:00')), $then), "The release time can't be before the payment (Dec 30, 2026, 8:00 AM)."));
check('…and the message shows under the release time', sale_field_of("The release time can't be before the payment (Dec 30, 2026, 8:00 AM).") === 'released_at');
check('the last payment counts, such as one a correction added', throws(fn () => release_order($t, $s, $added, $in($code($added), 'e-receipt', null, at('2026-12-29 12:00:00')), $then), "The release time can't be before the payment (Dec 29, 2026, 2:00 PM)."));
release_order($t, $s, $payLater, $in($code($payLater), 'e-receipt', null, at('2026-12-30 08:00:00')), $then);
release_order($t, $s, $refunded, $in($code($refunded), 'e-receipt', null, at('2026-12-29 12:00:00')), $then);
check('a release at the payment time itself, or before a refund, is recorded', load_sale($t, $payLater, $then)['status'] === 'Claimed' && load_sale($t, $refunded, $then)['status'] === 'Claimed');

// A payment taken in the app keeps its seconds, but staff type the release in whole minutes, so a
// release typed at the payment's own minute (the one the refusal names) is not before it.
$sec = new_order($t, $s, at('2026-12-29 13:30:00'));
record_payment($t, $s, $sec, cash_payment(20000, '0305'), at('2026-12-30 08:30:37')); // taken live, so it keeps its seconds
try {
    release_order($t, $s, $sec, $in($code($sec), 'e-receipt', null, at('2026-12-30 08:30:00')), $then);
} catch (InvalidArgumentException $e) {
    echo '     got the message: ' . $e->getMessage() . PHP_EOL;
}
check("a release typed at the payment's own minute is recorded", load_sale($t, $sec, $then)['status'] === 'Claimed');
$sts = load_sale($t, $sec, $then)['statuses'];
check('…and goes on record at the payment, not before it', end($sts)['changed_at'] === '2026-12-30 08:30:37');

// A status change made in the app keeps its seconds too: a release typed at its minute is recorded, after the change,
// so the order's history keeps its order.
$ready = new_order($t, $s, at('2026-12-29 14:00:00'), ['payment' => cash_payment(20000, '0306')]);
change_status($t, $s, $ready, 'Ready for Pickup', at('2026-12-30 08:10:37'));
try {
    release_order($t, $s, $ready, $in($code($ready), 'e-receipt', null, at('2026-12-30 08:10:00')), $then);
} catch (InvalidArgumentException $e) {
    echo '     got the message: ' . $e->getMessage() . PHP_EOL;
}
check("a release typed at the last status change's own minute is recorded, after the change", array_column(load_sale($t, $ready, $then)['statuses'], 'status') === ['In Progress', 'Ready for Pickup', 'Claimed']);

// The release form starts from the later of the two, and its hint names which.
$floorPay = new_order($t, $s, at('2026-12-29 15:00:00'));
record_payment($t, $s, $floorPay, cash_payment(20000, '0307'), at('2026-12-30 07:45:12'));
$floorStatus = new_order($t, $s, at('2026-12-29 16:00:00'), ['payment' => cash_payment(20000, '0308')]);
change_status($t, $s, $floorStatus, 'Ready for Pickup', at('2026-12-30 07:50:05'));
check('the release form starts from the payment when it came after the last status change', release_floor(load_sale($t, $floorPay, $then)) === ['2026-12-30 07:45:12', 'the payment']);
check('…else from the last status change', release_floor(load_sale($t, $floorStatus, $then)) === ['2026-12-30 07:50:05', 'the last status change']);
