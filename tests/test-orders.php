<?php
check('typed codes are understood', array_map('normalize_order_code', ['29-07', '2907', '29 7', '29-7', ' 29 - 07 ']) === array_fill(0, 5, '29-07'));
check('one-digit days and three-digit numbers', normalize_order_code('5-3') === '05-03' && normalize_order_code('29-107') === '29-107' && normalize_order_code('29107') === '29-107');
check('impossible codes are refused', normalize_order_code('32-01') === null && normalize_order_code('29') === null && normalize_order_code('29-0') === null && normalize_order_code('ab') === null && normalize_order_code('') === null);
check('quantities from the form', quantities_from_form(['1' => '2', '4' => '', '5' => '0']) === [1 => 2]);
check('junk quantities are refused', throws(fn () => quantities_from_form(['1' => 'two']), 'Enter a quantity from 1 to 99.'));
$now = at('2026-12-29 12:00:00');
$in = order_input_from_form(['contact_no' => '0917 123 4567', 'customer_name' => 'Ana', 'qty' => ['1' => '2'], 'ready_day' => 'today', 'ready_time' => '17:00', 'pay_now' => '1', 'or_number' => '0033', 'paid_by' => 'cash', 'due' => '40000'], $now);
check('the order form becomes an order input', $in['items'] === [1 => 2] && $in['promised_ready_at'] == at('2026-12-29 17:00:00') && $in['late'] === null
    && $in['payment']['paid_by'] === 'cash' && $in['payment']['or_number'] === '0033' && $in['payment']['due'] === 40000);
check('an outage order needs its drop-off time', throws(fn () => order_input_from_form(['late' => '1', 'received_at' => ''], $now), 'Enter the drop-off date and time from the paper receipt.'));
check('a promised time off the list is refused', throws(fn () => order_input_from_form(['ready_day' => 'today', 'ready_time' => 'soon'], $now), 'Pick the ready time from the list.'));

$t = fresh_db(); ['staff' => $s] = seed_staff($t);
$rfs = item_id($t, 'Regular Full Service'); $pfs = item_id($t, 'Premium Full Service');
$id = create_full_service_order($t, $s, ['contact_no' => '0917 123 4567', 'customer_name' => 'Ana Reyes', 'items' => [$pfs => 2, item_id($t, 'Own detergent') => 1], 'promised_ready_at' => at('2026-12-29 17:00:00'), 'late' => null, 'payment' => null], at('2026-12-29 09:15:00'));
$x = load_sale($t, $id, $now);
check('the first order of the day is 29-01', $x['order_code'] === '29-01');
check('the system records the drop-off time', $x['received_at'] === '2026-12-29 09:15:00' && !$x['entered_late']);
check('lines are priced from the price list; own supplies take money off', $x['total'] === 42500 && array_column($x['items'], 'unit_price', 'item_name') === ['Premium Full Service' => 22000, 'Own detergent' => -1500]);
check('a new order starts In Progress, unpaid and open', $x['status'] === 'In Progress' && $x['statuses'][0]['changed_at'] === '2026-12-29 09:15:00' && $x['payment_status'] === 'Unpaid' && $x['is_open']);
check('a first order creates the account', $x['customer']['customer_name'] === 'Ana Reyes' && is_first_order($t, $id));
$id2 = new_order($t, $s, at('2026-12-29 09:20:00'));
check("the next one is 29-02 and not the customer's first", load_sale($t, $id2, $now)['order_code'] === '29-02' && !is_first_order($t, $id2));
set_item_price($t, $pfs, 25000);
check('an order keeps its prices after a price change', load_sale($t, $id, $now)['total'] === 42500);
set_item_price($t, $rfs, 21000);
check('the server prices at save time, not from the form', load_sale($t, new_order($t, $s, $now), $now)['total'] === 21000);
set_item_active($t, $rfs, false);
check('an item retired after the form loaded is refused', throws(fn () => new_order($t, $s, $now), 'Regular Full Service is not offered for this kind of order.'));
set_item_active($t, $rfs, true);
check('an order needs a service', throws(fn () => new_order($t, $s, $now, ['items' => [item_id($t, 'Own detergent') => 1]]), 'Pick at least one service.'));
set_item_price($t, item_id($t, 'Comforter (Regular)'), null);
check('an item with no price is refused', throws(fn () => new_order($t, $s, $now, ['items' => [item_id($t, 'Comforter (Regular)') => 1]]), 'Comforter (Regular) has no price yet.'));
set_item_price($t, item_id($t, 'Comforter (Regular)'), 20000);
$det = item_id($t, 'Own detergent'); $fab = item_id($t, 'Own fabcon');
check('own supplies take money off each load', load_sale($t, new_order($t, $s, $now, ['items' => [$rfs => 2, $det => 2, $fab => 1]]), $now)['total'] === 2 * 21000 - 2 * 1500 - 1000);
check("own supplies can't outnumber the loads", throws(fn () => new_order($t, $s, $now, ['items' => [$rfs => 1, $det => 2]]), "Own detergent can't be more than the loads on this order (1)."));
check('a comforter is a load', load_sale($t, new_order($t, $s, $now, ['items' => [item_id($t, 'Comforter (Premium)') => 1, $det => 1]]), $now)['total'] === 20500);
check('Fold is a self-service add-on now', throws(fn () => new_order($t, $s, $now, ['items' => [$rfs => 1, item_id($t, 'Fold') => 1]]), 'Fold is not offered for this kind of order.'));
check('a self-service item is refused', throws(fn () => new_order($t, $s, $now, ['items' => [item_id($t, 'Regular Wash') => 1]]), 'Regular Wash is not offered for this kind of order.'));
$addOn = fn (string $name): int => item_id($t, $name);
check('full service takes the five add-ons', load_sale($t, new_order($t, $s, $now, ['items' => [$rfs => 1, $addOn('Add Spin') => 1, $addOn('Ariel (detergent)') => 1,
    $addOn('Downy (fabric conditioner)') => 1, $addOn('Add Dry') => 1, $addOn('Bleach') => 1]]), $now)['total'] === 21000 + 2000 + 1500 + 1000 + 2000 + 1000);
check("an add-on isn't a load, so own supplies still stop at the services", throws(fn () => new_order($t, $s, $now, ['items' => [$rfs => 1, $addOn('Add Dry') => 1, $det => 2]]), "Own detergent can't be more than the loads on this order (1)."));
check('an add-on alone is not a full-service order', throws(fn () => new_order($t, $s, $now, ['items' => [$addOn('Add Spin') => 1]]), 'Pick at least one service.'));
check('loads run 1 to 99', throws(fn () => new_order($t, $s, $now, ['items' => [$rfs => 100]]), 'Enter a quantity from 1 to 99.'));
check('a promised time before drop-off is refused', throws(fn () => new_order($t, $s, $now, ['promised_ready_at' => $now->modify('-1 hour')]), 'The promised ready time must be after drop-off.'));
$before = (int) $t->query('SELECT COUNT(*) FROM Sales')->fetchColumn();
check('a short pay-now payment saves nothing', throws(fn () => new_order($t, $s, $now, ['payment' => cash_payment(10000)]), 'Cash plus GCash must equal ₱210.00.') && (int) $t->query('SELECT COUNT(*) FROM Sales')->fetchColumn() === $before);
$paid = load_sale($t, new_order($t, $s, $now, ['payment' => cash_payment(21000, '0033')]), $now);
check('paying at drop-off records it on revision 1', $paid['payment_status'] === 'Paid' && $paid['payments'][0]['or_number'] === '0033' && $paid['payments'][0]['revision_id'] === $paid['revisions'][0]['revision_id']);
$late = load_sale($t, new_order($t, $s, $now, ['late' => ['received_at' => at('2026-12-28 16:40:00'), 'paper_or' => '0031']]), $now);
check('an outage order keeps its real drop-off time and paper OR', $late['received_at'] === '2026-12-28 16:40:00' && $late['entered_late'] && $late['paper_order_or'] === '0031' && $late['entered_at'] === '2026-12-29 12:00:00');
check('…gets a code for its own day', $late['order_code'] === '28-01');
check('…and starts In Progress at the real time', $late['statuses'][0]['changed_at'] === '2026-12-28 16:40:00');
check('an outage drop-off in the future is refused', throws(fn () => new_order($t, $s, $now, ['late' => ['received_at' => $now->modify('+1 minute'), 'paper_or' => '1']]), "The drop-off time can't be in the future."));
check('an outage order needs the paper OR', throws(fn () => new_order($t, $s, $now, ['late' => ['received_at' => $now->modify('-1 hour'), 'paper_or' => ' ']]), 'Enter the OR number from the paper receipt.'));

$t = fresh_db(); ['staff' => $s] = seed_staff($t);
new_order($t, $s, at('2026-11-29 09:00:00'));                          // 29-01, stays open
$b = new_order($t, $s, at('2026-11-29 10:00:00'));                    // 29-02
force_status($t, $b, $s, 'Claimed', '2026-11-30 10:00:00');           // claimed, so 29-02 is free again
new_order($t, $s, at('2026-11-29 11:00:00'));                          // 29-03, stays open
$d1 = new_order($t, $s, at('2026-12-29 09:00:00'));
$d2 = new_order($t, $s, at('2026-12-29 09:05:00'));
check("an open order's code from another month is skipped; a claimed one is free", [load_sale($t, $d1, $now)['order_code'], load_sale($t, $d2, $now)['order_code']] === ['29-02', '29-04']);
force_revision($t, $d2, $s, 'cancel', '2026-12-29 09:10:00', 'Duplicate');
check('numbers keep counting up within a day, even past a cancel', load_sale($t, new_order($t, $s, at('2026-12-29 09:20:00')), $now)['order_code'] === '29-05');

$ana = find_customer_by_contact($t, '09171234567');
check("the lookup counts a customer's orders not yet claimed", open_order_count($t, $ana['customer_id']) === 4 && open_order_count($t, $ana['customer_id'] + 1) === 0);
