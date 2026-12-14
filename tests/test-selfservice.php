<?php
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 12:00:00');
$sale = fn (array $over = []) => $over + ['items' => [item_id($t, 'Regular Wash') => 1, item_id($t, 'Regular Dry') => 1, item_id($t, 'Fold') => 1], 'payment' => cash_payment(17500, '0040'), 'late' => null];
$x = load_sale($t, create_self_service_sale($t, $s, $sale(), $now), $now);
check('a self-service sale is paid in full when recorded', $x['type'] === 'self-service' && $x['total'] === 17500 && $x['payment_status'] === 'Paid' && $x['payments'][0]['or_number'] === '0040');
check('Fold costs ₱30.00 on a self-service sale', array_column($x['items'], 'unit_price', 'item_name')['Fold'] === 3000);
check('a self-service sale can be just an add-on', load_sale($t, create_self_service_sale($t, $s, $sale(['items' => [item_id($t, 'Add Dry') => 1], 'payment' => cash_payment(2000, '0777')]), $now), $now)['total'] === 2000);
check('own supplies are for full service only', throws(fn () => create_self_service_sale($t, $s, $sale(['items' => [item_id($t, 'Regular Wash') => 1, item_id($t, 'Own detergent') => 1]]), $now), 'Own detergent is not offered for this kind of order.'));
check('it has no code, status or customer', $x['order_code'] === null && $x['status'] === null && $x['customer'] === null && !$x['is_open']);
check('it needs its payment', throws(fn () => create_self_service_sale($t, $s, $sale(['payment' => null]), $now), 'Record the payment for this sale.'));
check('it needs an OR number', throws(fn () => create_self_service_sale($t, $s, $sale(['payment' => cash_payment(17500, '')]), $now), 'Enter the OR number.'));
check('full-service items are refused', throws(fn () => create_self_service_sale($t, $s, $sale(['items' => [item_id($t, 'Regular Full Service') => 1]]), $now), 'Regular Full Service is not offered for this kind of order.'));
$x = load_sale($t, create_self_service_sale($t, $s, $sale(['late' => ['received_at' => at('2026-12-07 18:00:00')]]), $now), $now);
check('an outage sale keeps its real time on the sale and the payment', $x['received_at'] === '2026-12-07 18:00:00' && $x['entered_late'] && $x['payments'][0]['paid_at'] === '2026-12-07 18:00:00' && $x['payments'][0]['entered_late']);

$in = self_service_input_from_form(['qty' => ['4' => '2', '9' => ''], 'or_number' => '0041', 'paid_by' => 'cash', 'gcash_ref' => '', 'due' => '3000', 'late' => '1', 'received_at' => '2026-12-07T18:00'], $now);
check('the self-service form becomes a sale input', $in['items'] === [4 => 2] && $in['payment']['paid_by'] === 'cash' && $in['payment']['or_number'] === '0041' && $in['payment']['due'] === 3000 && $in['payment']['paid_at'] === null && $in['late']['received_at'] == at('2026-12-07 18:00:00'));
check('an outage sale needs its real time', throws(fn () => self_service_input_from_form(['late' => '1', 'received_at' => ''], $now), 'Enter the date and time of the sale from the paper receipt.'));
check('a sale time in the future is refused', throws(fn () => create_self_service_sale($t, $s, $sale(['late' => ['received_at' => $now->modify('+1 minute')]]), $now), "The sale time can't be in the future."));
check('a sale needs an item', throws(fn () => create_self_service_sale($t, $s, $sale(['items' => []]), $now), 'Pick at least one item.'));

// ---- Playwright test pass, 2026-12-11: money off a load needs a load, on a sale with no service too
$ownBleach = add_price_item($t, 'Own bleach', 'extra', 'self-service', -500);
check("a sale with no service can't take money off a load",
    throws(fn () => create_self_service_sale($t, $s, $sale(['items' => [item_id($t, 'Ariel (detergent)') => 1, $ownBleach => 2], 'payment' => cash_payment(500, '0042')]), $now), "Own bleach can't be more than the loads on this order (0)."));
check('…but a sale with a load can, once a load',
    passes(fn () => create_self_service_sale($t, $s, $sale(['items' => [item_id($t, 'Regular Wash') => 1, $ownBleach => 1], 'payment' => cash_payment(5500, '0043')]), $now)));
