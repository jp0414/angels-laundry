<?php
// The price list. What Order Entry offers, prices in centavos, and the owner's changes
// (set a price, add, rename, deactivate) with the messages the owner sees when one is refused.
$t = fresh_db();
check('full service: its services, then own supplies, then the add-ons', array_column(items_for($t, 'full-service'), 'item_name') === ['Regular Full Service', 'Premium Full Service', 'Comforter (Regular)', 'Comforter (Premium)', 'Own detergent', 'Own fabcon', 'Add Spin', 'Ariel (detergent)', 'Downy (fabric conditioner)', 'Add Dry', 'Bleach']);
check('self-service: washes and dries, then Fold, then the add-ons', array_column(items_for($t, 'self-service'), 'item_name') === ['Regular Wash', 'Premium Wash', 'Regular Dry', 'Heavy Dry', 'Fold', 'Add Spin', 'Ariel (detergent)', 'Downy (fabric conditioner)', 'Add Dry', 'Bleach']);
check("the owner's list keeps each kind of sale together, so the two comforters sit side by side", array_column(list_price_items($t), 'item_name') === ['Regular Full Service', 'Premium Full Service', 'Comforter (Regular)', 'Comforter (Premium)', 'Regular Wash', 'Premium Wash', 'Regular Dry', 'Heavy Dry', 'Own detergent', 'Own fabcon', 'Fold', 'Add Spin', 'Ariel (detergent)', 'Downy (fabric conditioner)', 'Add Dry', 'Bleach']);
set_item_price($t, item_id($t, 'Comforter (Regular)'), null);
check('prices come back in centavos; unset is null', items_for($t, 'full-service')[0]['price'] === 20000 && items_for($t, 'full-service')[2]['price'] === null);
check('the owner sees which items have no price', items_without_price($t) === ['Comforter (Regular)']);
set_item_price($t, item_id($t, 'Comforter (Regular)'), 20000);
check('setting a price takes it off that list', items_without_price($t) === []);
check("a service's price can't be negative", throws(fn () => set_item_price($t, item_id($t, 'Comforter (Regular)'), -100), "A service's price can't be negative."));
set_item_price($t, item_id($t, 'Own fabcon'), -1200);
check('an extra can take money off', array_column(items_for($t, 'full-service'), 'price', 'item_name')['Own fabcon'] === -1200);
check('the owner types a deduction with a minus', price_from_field('-15') === -1500 && price_from_field('−15') === -1500 && price_from_field('') === null);
set_item_active($t, item_id($t, 'Premium Wash'), false);
check('an inactive item leaves Order Entry', !in_array('Premium Wash', array_column(items_for($t, 'self-service'), 'item_name'), true));
check("…but stays on the owner's list", in_array('Premium Wash', array_column(list_price_items($t), 'item_name'), true));
check('the owner can add an item', add_price_item($t, 'Starch', 'extra', 'both', 1500) > 0 && in_array('Starch', array_column(items_for($t, 'full-service'), 'item_name'), true));
check('a duplicate name is refused, ignoring capitals', throws(fn () => add_price_item($t, 'starch', 'extra', 'both', 1500), 'An item with that name already exists.'));
check('a blank name is refused', throws(fn () => add_price_item($t, '  ', 'extra', 'both', null), 'Enter the item name.'));
check('a name over 80 characters is refused', throws(fn () => add_price_item($t, str_repeat('ñ', 81), 'extra', 'both', null), 'Keep the item name to 80 characters or fewer.'));
check('80 characters fit, counting ñ as one', add_price_item($t, str_repeat('ñ', 80), 'extra', 'both', null) > 0);
check('an unknown kind is refused', throws(fn () => add_price_item($t, 'Soap', 'gift', 'both', null), 'Choose service or extra.'));
check('an unknown sale type is refused', throws(fn () => add_price_item($t, 'Soap', 'extra', 'delivery', null), 'Choose what the item is for.'));
rename_price_item($t, item_id($t, 'Starch'), '  Starch (sachet)  ');
check('a rename shows in Order Entry, trimmed', in_array('Starch (sachet)', array_column(items_for($t, 'full-service'), 'item_name'), true));
check("a rename to another item's name is refused, ignoring capitals", throws(fn () => rename_price_item($t, item_id($t, 'Starch (sachet)'), 'regular wash'), 'An item with that name already exists.'));
check('a rename to a blank name is refused', throws(fn () => rename_price_item($t, item_id($t, 'Starch (sachet)'), ' '), 'Enter the item name.'));
rename_price_item($t, item_id($t, 'Starch (sachet)'), 'STARCH (SACHET)');
check("changing only the capitals of an item's own name works", in_array('STARCH (SACHET)', array_column(list_price_items($t), 'item_name'), true));

// The 2026-12-10 update, run on a database built before it: Add Spin and Add Dry were self-service
// services, and Ariel, Downy and Bleach were self-service only.
$t = fresh_db(); ['staff' => $s] = seed_staff($t);
$priceList = fn (): array => $t->query('SELECT * FROM PriceList ORDER BY item_id')->fetchAll();
$seed = $priceList();
$t->exec("UPDATE PriceList SET item_kind = 'service', applies_to = 'self-service' WHERE item_id IN (6, 13)");
$t->exec("UPDATE PriceList SET applies_to = 'self-service' WHERE item_id IN (10, 11, 14)");
$old = create_self_service_sale($t, $s, ['items' => [6 => 1, 13 => 1, 10 => 1], 'payment' => cash_payment(5500, '0500'), 'late' => null], at('2026-12-08 13:00:00'));
$lines = fn (): array => array_column(load_sale($t, $old, at('2026-12-08 14:00:00'))['items'], 'line_total', 'item_name');
$before = $lines();
run_sql_file($t, __DIR__ . '/../database/update-2026-12-10-add-ons.sql');
check('the update gives an existing database the new price list', $priceList() === $seed);
run_sql_file($t, __DIR__ . '/../database/update-2026-12-10-add-ons.sql');
check('…and a second run changes nothing', $priceList() === $seed);
check('…and a sale made before it keeps its lines and total', $lines() == $before && array_sum($lines()) === 5500); // ==: the lines may list in a new order
preg_match_all('/InvalidArgumentException\(([\'"])(.*?)\1\)/', (string) file_get_contents(__DIR__ . '/../app/prices.php'), $thrown);
check('every refusal from the price form shows under its box', count($thrown[2]) === 7 && !in_array('form', array_map('price_field_of', $thrown[2]), true));
check("…a service's negative price under the price", price_field_of("A service's price can't be negative.") === 'price');
check('a decimal comma is refused on the price form', throws(fn () => price_from_field('200,50'), 'Enter the price in pesos, like 150 or 150.50.'));
