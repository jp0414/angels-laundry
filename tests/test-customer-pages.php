<?php
// What a signed-in customer sees: their orders not yet claimed, their history (claimed and voided, never
// cancelled), and an e-receipt only for an order that is theirs.
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 20:00:00');
$a = new_order($t, $s, at('2026-12-08 08:00:00'));                                          // 08-01, open
$b = new_order($t, $s, at('2026-12-08 09:00:00'), ['payment' => cash_payment(20000)]);     // 08-02
release_order($t, $s, $b, ['code' => '08-02', 'proof' => 'e-receipt', 'payment' => null, 'released_at' => null], at('2026-12-08 15:00:00'));
$c = new_order($t, $s, at('2026-12-08 10:00:00'), ['payment' => cash_payment(20000)]);     // 08-03
void_order($t, $s, $c, 'Wrong customer', cash_payment(20000, ''), at('2026-12-08 16:00:00'));
$d = new_order($t, $s, at('2026-12-08 11:00:00'));                                          // 08-04
cancel_order($t, $s, $d, 'Duplicate', at('2026-12-08 11:05:00'));
$e = new_order($t, $s, at('2026-12-08 12:00:00'), ['contact_no' => '09181112222', 'customer_name' => 'Ben Cruz']);
$ss = create_self_service_sale($t, $s, ['items' => [item_id($t, 'Regular Wash') => 1], 'payment' => cash_payment(6000), 'late' => null], $now);
$ana = load_sale($t, $a, $now)['customer']['customer_id'];
$o = customer_orders($t, $ana, $now);
check('Active Orders are those not yet claimed', array_column($o['active'], 'sale_id') === [$a]);
check('history shows claimed and voided, newest first, never cancelled', array_column($o['history'], 'sale_id') === [$c, $b]);
check('their own order opens', customer_sale($t, $ana, $a, $now)['sale_id'] === $a);
check("another customer's order does not", customer_sale($t, $ana, $e, $now) === null);
check('…nor their own cancelled one', customer_sale($t, $ana, $d, $now) === null);
check('…nor a self-service sale', customer_sale($t, $ana, $ss, $now) === null);

// A ready order tells the customer when to come, what to pay and what to show (the claim proofs in app/status.php).
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 20:00:00');
$x = new_order($t, $s, at('2026-12-08 08:00:00'));
check('an order in progress has no pickup note', pickup_note(load_sale($t, $x, $now)) === null);
change_status($t, $s, $x, 'Ready for Pickup', at('2026-12-08 12:00:00'));
check('a ready one says the hours, what to pay at pickup and what to show', pickup_note(load_sale($t, $x, $now)) === 'Pick up 7:00 AM – 7:00 PM. ₱200.00 to pay at pickup. Show your e-receipt at the counter.');
$y = new_order($t, $s, at('2026-12-08 09:00:00'), ['payment' => cash_payment(20000)]);
change_status($t, $s, $y, 'Ready for Pickup', at('2026-12-08 12:00:00'));
check('…a paid one has nothing to pay', pickup_note(load_sale($t, $y, $now)) === 'Pick up 7:00 AM – 7:00 PM. Show your e-receipt at the counter.');

// 2026-12-13, SRS p.5: every active order shows its promised ready time, not only one in progress.
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-09 12:00:00');
$set = new_order($t, $s, at('2026-12-08 08:00:00'), ['promised_ready_at' => at('2026-12-09 17:00:00')]);
$late = new_order($t, $s, at('2026-12-08 09:00:00'), ['promised_ready_at' => at('2026-12-09 10:00:00')]);
$none = new_order($t, $s, at('2026-12-08 10:00:00'));
$ready = new_order($t, $s, at('2026-12-08 11:00:00'));
change_status($t, $s, $ready, 'Ready for Pickup', at('2026-12-09 09:00:00'));
$left = new_order($t, $s, at('2026-12-08 11:30:00'), ['promised_ready_at' => at('2026-12-08 18:00:00')]);
change_status($t, $s, $left, 'Unclaimed', at('2026-12-09 11:00:00'));
$by = fn (int $id): string => ready_by(load_sale($t, $id, $now));
check('an order in progress shows its ready time', $by($set) === 'Dec 9, 5:00 PM');
check('…with Running late once it has passed', $by($late) === 'Dec 9, 10:00 AM ' . badge('Running late'));
check('…or "Not set yet"', $by($none) === '<span class="muted">Not set yet</span>');
check('a ready order with no ready time says "Not set"', $by($ready) === '<span class="muted">Not set</span>');
check('an unclaimed order shows its ready time, never Running late', $by($left) === 'Dec 8, 6:00 PM');
