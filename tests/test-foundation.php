<?php
// The database, the price list, paths, money, contact numbers, times and badges.
$t = fresh_db();
check('schema has the ten ERD tables', count($t->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)) === 10);
$p = $t->query('SELECT item_name, current_price FROM PriceList ORDER BY item_id')->fetchAll(PDO::FETCH_KEY_PAIR);
check("the price list has 16 items: the posted rates and the staff's prices (2026-12-09)", count($p) === 16);
check('full service: regular 200, premium 220', $p['Regular Full Service'] === '200.00' && $p['Premium Full Service'] === '220.00');
check('self-service: 60, 70, 20, 85, 95', [$p['Regular Wash'], $p['Premium Wash'], $p['Add Spin'], $p['Regular Dry'], $p['Heavy Dry']] === ['60.00', '70.00', '20.00', '85.00', '95.00']);
check('a comforter costs its service: 200 and 220', $p['Comforter (Regular)'] === '200.00' && $p['Comforter (Premium)'] === '220.00');
check('self-service add-ons: Fold 30, Ariel 15, Downy 10, Bleach 10, Add Dry 20',
    [$p['Fold'], $p['Ariel (detergent)'], $p['Downy (fabric conditioner)'], $p['Bleach'], $p['Add Dry']] === ['30.00', '15.00', '10.00', '10.00', '20.00']);
check('own supplies take 15 and 10 off a load', $p['Own detergent'] === '-15.00' && $p['Own fabcon'] === '-10.00');
check('every item has a price', !in_array(null, $p, true));
check('the five add-ons are for both kinds of sale; Fold is self-service; own supplies are full service', $t->query("SELECT item_name, applies_to FROM PriceList WHERE item_kind = 'extra' ORDER BY item_id")->fetchAll(PDO::FETCH_KEY_PAIR)
    === ['Add Spin' => 'both', 'Fold' => 'self-service', 'Ariel (detergent)' => 'both', 'Downy (fabric conditioner)' => 'both', 'Add Dry' => 'both', 'Bleach' => 'both', 'Own detergent' => 'full-service', 'Own fabcon' => 'full-service']);
check('a negative amount prints with a minus', peso(-3000) === '−₱30.00');
check('base path under htdocs', detect_base_path('C:\\xampp\\htdocs\\angel-laundry', 'C:/xampp/htdocs') === '/angel-laundry/');
check('base path ignores capitals and a trailing slash', detect_base_path('c:\\xampp\\htdocs\\angel-laundry-main', 'C:/XAMPP/htdocs/') === '/angel-laundry-main/');
check('base path is / outside a web server', detect_base_path('C:\\xampp\\htdocs\\angel-laundry', '') === '/');
check('url() joins the base and a path', url('staff/pay.php?id=3') === base_path() . 'staff/pay.php?id=3' && url('/login.php') === base_path() . 'login.php');
check('decimals to centavos and back', to_centavos('200.00') === 20000 && to_centavos(null) === null && to_decimal(120050) === '1200.50' && to_decimal(5) === '0.05');
check('typed amounts are understood', parse_money('440') === 44000 && parse_money(' 1,200.50 ') === 120050 && parse_money('0.5') === 50
    && parse_money('12,345') === 1234500 && parse_money('1,234,567') === 123456700);
check('bad amounts are refused', parse_money('') === null && parse_money('abc') === null && parse_money('-5') === null && parse_money('1.234') === null);
check('a comma only between groups of three digits', parse_money('200,50') === null && parse_money('1,2') === null && parse_money('1,2345') === null
    && parse_money(',200') === null && parse_money('12,345,678') === null);
check('peso() shows the sign, commas and 2 decimals', peso(120050) === '₱1,200.50' && peso(0) === '₱0.00');
check('customers see only the first four digits', mask_contact('09171234567') === '0917 ••• ••••');
check('staff see the full number, spaced', format_contact('09171234567') === '0917 123 4567');
check('account numbers show as ABCD-EFGH', format_account_no('ABCDEFGH') === 'ABCD-EFGH');
check('times show in Manila style', fmt_time('2026-12-08 14:30:00') === 'Dec 8, 2026, 2:30 PM' && fmt_time('2026-12-08 14:30:00', 'short') === 'Dec 8, 2:30 PM' && fmt_time(null) === '—');
check('a datetime-local value parses; junk does not', parse_local_time('2026-12-08T14:30')?->format('Y-m-d H:i:s') === '2026-12-08 14:30:00' && parse_local_time('yesterday') === null);
check('badges carry their words', badge('Ready for Pickup') === '<span class="badge badge-ready-for-pickup">Ready for Pickup</span>');
check('in_transaction rolls back on an error', !passes(fn () => in_transaction($t, function () use ($t) {
    $t->exec("INSERT INTO PriceList (item_name, item_kind, applies_to) VALUES ('Tmp', 'extra', 'both')");
    throw new RuntimeException('boom');
})) && (int) $t->query("SELECT COUNT(*) FROM PriceList WHERE item_name = 'Tmp'")->fetchColumn() === 0);

// Two phones saving at the same moment take turns: a second connection stands in for the second phone.
$phone2 = connect(['name' => 'angel_laundry_test'] + db_config());
$lockFree = fn (): int => (int) $phone2->query('SELECT IS_FREE_LOCK(DATABASE())')->fetchColumn();
$during = null;
in_transaction($t, function () use (&$during, $lockFree): void {
    $during = $lockFree();
});
check('a save holds the save lock while it runs, so a second phone waits its turn', $during === 0);
check('…and lets it go when it ends, saved or not', $lockFree() === 1
    && !passes(fn () => in_transaction($t, fn () => throw new RuntimeException('boom'))) && $lockFree() === 1);
