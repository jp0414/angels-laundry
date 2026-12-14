<?php
// Editing and cancelling an unpaid order. An edit keeps the prices already charged; a paid order
// goes through Correct or Void instead.
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 12:00:00');
$rfs = item_id($t, 'Regular Full Service'); $pfs = item_id($t, 'Premium Full Service');
$id = new_order($t, $s, at('2026-12-08 09:00:00'));                 // Regular Full Service × 1 at 200.00
set_item_price($t, $rfs, 21000);
edit_order($t, $s, $id, [$rfs => 2, $pfs => 1], '', $now);
$x = load_sale($t, $id, $now);
check('an edit adds revision 2 with the full new item set', $x['revisions'][1]['action'] === 'edit' && $x['revisions'][1]['revision_no'] === 2 && count($x['items']) === 2);
check("items already on the order keep their price; new ones take today's", $x['total'] === 2 * 20000 + 22000);
check('an edit reason is optional', $x['revisions'][1]['reason'] === null);
check('an edit that changes nothing is refused', throws(fn () => edit_order($t, $s, $id, [$rfs => 2, $pfs => 1], '', $now), 'Nothing changed.'));
check('a payment for the old total is refused after an edit', throws(fn () => record_payment($t, $s, $id, cash_payment(20000), $now), 'Cash plus GCash must equal ₱620.00.'));
check('cancelling needs a reason', throws(fn () => cancel_order($t, $s, $id, '  ', $now), 'Enter the reason for cancelling.'));
cancel_order($t, $s, $id, 'Customer changed mind', $now);
check('a cancelled order leaves the open list', load_sale($t, $id, $now)['state'] === 'cancelled' && !in_array($id, open_order_ids($t), true));
$paid = new_order($t, $s, $now, ['payment' => cash_payment(21000)]);
// The message names the page by its button, "Correct or void", which the refusal page now offers under it.
check('a paid order is not edited', throws(fn () => edit_order($t, $s, $paid, [$rfs => 2], '', $now), 'This order is paid. Use Correct or void instead.'));
check('…or cancelled', throws(fn () => cancel_order($t, $s, $paid, 'x', $now), 'This order is paid. Use Correct or void instead.'));
$ariel = item_id($t, 'Ariel (detergent)'); $downy = item_id($t, 'Downy (fabric conditioner)');
$old = new_order($t, $s, $now, ['items' => [$rfs => 1, $ariel => 1]]);
$t->exec("UPDATE PriceList SET applies_to = 'self-service' WHERE item_id IN ($ariel, $downy)"); // taken off full service after the order
edit_order($t, $s, $old, [$rfs => 2, $ariel => 1], '', $now);
check('a line the order already has stays on edit, at its price, though no longer offered', load_sale($t, $old, $now)['total'] === 2 * 21000 + 1500);
check('…but an item not on the order is still refused', throws(fn () => edit_order($t, $s, $old, [$rfs => 2, $ariel => 1, $downy => 1], '', $now), 'Downy (fabric conditioner) is not offered for this kind of order.'));
check('an edit must keep a service, as a new order must', throws(fn () => edit_order($t, $s, $old, [item_id($t, 'Own detergent') => 1], '', $now), 'Pick at least one service.'));
check("an edit can't count own supplies past the loads", throws(fn () => edit_order($t, $s, $old, [$rfs => 1, item_id($t, 'Own detergent') => 2, $ariel => 1], '', $now), "Own detergent can't be more than the loads on this order (1)."));
check('a reason over 500 characters is refused', throws(fn () => cancel_order($t, $s, $old, str_repeat('ñ', 501), $now), 'Keep the reason to 500 characters or fewer.'));
edit_order($t, $s, $old, [$rfs => 3, $ariel => 1], '  Customer added a load  ', $now);
check('an edit reason is kept, trimmed', array_slice(load_sale($t, $old, $now)['revisions'], -1)[0]['reason'] === 'Customer added a load');
check('an unknown order is not found', throws(fn () => cancel_order($t, $s, 9999, 'x', $now), 'Order not found.'));

// 2026-12-13, SRS p.8: an edit can't bring the total to ₱0, as a new order and a correction can't. A ₱0 order never
// reads Paid, so it could be released and still say Unpaid.
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 12:00:00');
$own = item_id($t, 'Own detergent');
$zero = new_order($t, $s, at('2026-12-08 09:00:00'));                // Regular Full Service × 1 at 200.00
set_item_price($t, $own, -20000);
check('an edit to a total of ₱0 is refused, as a new order is', throws(fn () => edit_order($t, $s, $zero, [item_id($t, 'Regular Full Service') => 1, $own => 1], '', $now), 'The order total must be more than ₱0.'));
