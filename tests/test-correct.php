<?php
// Correcting or voiding a paid sale (full-service or self-service). The difference is paid or refunded
// in the same step, linked to the new revision, so the sale stays Paid; a void refunds everything paid.
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 12:00:00');
$rfs = item_id($t, 'Regular Full Service');
$id = new_order($t, $s, at('2026-12-08 09:00:00'), ['items' => [$rfs => 2], 'payment' => cash_payment(40000, '0001')]);
check('a correction needs a reason', throws(fn () => correct_order($t, $s, $id, [$rfs => 3], ' ', cash_payment(20000, '0002'), $now), 'Enter the reason for the correction.'));
check('a bigger total needs the added payment', throws(fn () => correct_order($t, $s, $id, [$rfs => 3], 'Added a load', null, $now), 'Record the added payment of ₱200.00.'));
correct_order($t, $s, $id, [$rfs => 3], 'Added a load', cash_payment(20000, '0002'), $now);
$x = load_sale($t, $id, $now);
check('the original stays visible; the correction is revision 2', $x['revisions'][0]['total'] === 40000 && $x['revisions'][1]['action'] === 'correct' && $x['revisions'][1]['reason'] === 'Added a load');
check('the added payment is linked to the correction; still Paid', $x['total'] === 60000 && $x['net_paid'] === 60000 && $x['payment_status'] === 'Paid' && $x['payments'][1]['revision_id'] === $x['revisions'][1]['revision_id']);
check('the booked total stays the original', $x['booked_total'] === 40000);
correct_order($t, $s, $id, [$rfs => 1], 'Counted wrong', cash_payment(40000, ''), $now->modify('+1 hour'));
$x = load_sale($t, $id, $now->modify('+1 hour'));
check('a smaller total refunds the difference', $x['payments'][2]['kind'] === 'refund' && $x['payments'][2]['amount'] === 40000 && $x['net_paid'] === 20000 && $x['payment_status'] === 'Paid');
check('only paid orders are corrected', throws(fn () => correct_order($t, $s, new_order($t, $s, $now), [$rfs => 2], 'x', null, $now), 'Only a paid order can be corrected.'));
check('a void needs a reason', throws(fn () => void_order($t, $s, $id, '', cash_payment(20000, ''), $now), 'Enter the reason for voiding.'));
check('the refund must equal what was paid', throws(fn () => void_order($t, $s, $id, 'Wrong customer', cash_payment(10000, ''), $now), 'Cash plus GCash must equal ₱200.00.'));
void_order($t, $s, $id, 'Wrong customer', cash_payment(20000, ''), $now->modify('+2 hours'));
$x = load_sale($t, $id, $now->modify('+2 hours'));
check('a void records a full refund and shows Refunded', $x['state'] === 'voided' && $x['net_paid'] === 0 && $x['payment_status'] === 'Refunded' && !$x['is_open']);
check('a voided order is final', throws(fn () => void_order($t, $s, $id, 'again', cash_payment(0, ''), $now), 'This order was voided.'));
$ss = create_self_service_sale($t, $s, ['items' => [item_id($t, 'Regular Wash') => 1], 'payment' => cash_payment(6000, '0050'), 'late' => null], $now);
correct_order($t, $s, $ss, [item_id($t, 'Regular Wash') => 2], 'Second wash', cash_payment(6000, '0051'), $now);
check('self-service sales can be corrected too', load_sale($t, $ss, $now)['total'] === 12000);

$free = add_price_item($t, 'Plastic bag', 'extra', 'full-service', 0);       // a line that adds nothing
$b = new_order($t, $s, $now, ['items' => [$rfs => 1], 'payment' => cash_payment(20000, '0060')]);
check('a correction with the same items is refused', throws(fn () => correct_order($t, $s, $b, [$rfs => 1], 'x', null, $now), 'Nothing changed.'));
check('a correction must keep a service', throws(fn () => correct_order($t, $s, $b, [], 'x', null, $now), 'Pick at least one service.'));
check("a correction can't count own supplies past the loads", throws(fn () => correct_order($t, $s, $b, [$rfs => 1, item_id($t, 'Own detergent') => 2], 'x', null, $now), "Own detergent can't be more than the loads on this order (1)."));
check('…and its reason is kept to 500 characters', throws(fn () => correct_order($t, $s, $b, [$rfs => 1, $free => 1], str_repeat('x', 501), null, $now), 'Keep the reason to 500 characters or fewer.'));
correct_order($t, $s, $b, [$rfs => 1, $free => 1], 'The plastic bag was left off', cash_payment(5000, '0061'), $now);
$x = load_sale($t, $b, $now);
check('a correction that keeps the total ignores the settlement and writes no money row', $x['total'] === 20000 && count($x['payments']) === 1 && $x['payment_status'] === 'Paid');
$two = new_order($t, $s, $now, ['items' => [$rfs => 2], 'payment' => cash_payment(40000, '0062')]);
check('a missing refund is named', throws(fn () => correct_order($t, $s, $two, [$rfs => 1], 'Counted wrong', null, $now), 'Record the refund of ₱200.00.'));
check('only paid orders are voided', throws(fn () => void_order($t, $s, new_order($t, $s, $now), 'x', cash_payment(0, ''), $now), 'Only a paid order can be voided.'));
check('a self-service sale corrected to nothing is refused', throws(fn () => correct_order($t, $s, $ss, [], 'x', null, $now), 'Pick at least one item.'));
