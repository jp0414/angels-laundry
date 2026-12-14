<?php
// The order history: closed orders and self-service sales, newest first, found by name, contact number,
// order code or drop-off day, 30 to a page.
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 20:00:00');
$a = new_order($t, $s, at('2026-12-08 08:00:00'), ['payment' => cash_payment(20000)]);                                      // 08-01
release_order($t, $s, $a, ['code' => '08-01', 'proof' => 'e-receipt', 'payment' => null, 'released_at' => null], at('2026-12-08 15:00:00'));
$b = new_order($t, $s, at('2026-12-08 09:00:00'), ['contact_no' => '09181112222', 'customer_name' => 'Ben Cruz']);          // 08-02
cancel_order($t, $s, $b, 'Customer changed mind', at('2026-12-08 14:00:00'));
$c = new_order($t, $s, at('2026-12-08 10:00:00'), ['payment' => cash_payment(20000)]);                                      // 08-03
void_order($t, $s, $c, 'Wrong customer', cash_payment(20000, ''), at('2026-12-08 16:00:00'));
$d = new_order($t, $s, at('2026-12-08 11:00:00'));                                                                           // 08-04, open
$e = create_self_service_sale($t, $s, ['items' => [item_id($t, 'Regular Wash') => 1], 'payment' => cash_payment(6000, '0300'), 'late' => null], at('2026-12-08 13:00:00'));
$ids = fn (array $f) => array_column(order_history($t, $f, $now)['rows'], 'sale_id');
check('claimed, cancelled and voided orders plus self-service, newest first', $ids([]) === [$c, $a, $b, $e]);
check('open orders stay out', !in_array($d, $ids([]), true));
check('search by contact number, typed loosely', $ids(['q' => '0918 111 2222']) === [$b]);
check('search by order code, typed loosely', $ids(['q' => '8-3']) === [$c]);
check('search by drop-off date', count($ids(['date' => '2026-12-08'])) === 4 && $ids(['date' => '2026-12-07']) === []);
check('reasons stay visible', order_history($t, ['q' => '0918 111 2222'], $now)['rows'][0]['revisions'][1]['reason'] === 'Customer changed mind');
check('search by name: claimed, cancelled and voided orders', $ids(['q' => 'ben']) === [$b] && $ids(['q' => 'CRUZ ben']) === [$b] && $ids(['q' => 'reyes']) === [$c, $a]);
check('a name never finds a self-service sale', $ids(['q' => 'a']) === [$c, $a]);
check('a name that matches no one finds nothing', $ids(['q' => 'Liza']) === []);
check('a name and a date together', $ids(['q' => 'ana', 'date' => '2026-12-08']) === [$c, $a] && $ids(['q' => 'ana', 'date' => '2026-12-07']) === []);
check("the two pages agree: each of Ana's orders is on one or the other", array_column(search_open_orders($t, 'ana reyes', $now), 'sale_id') === [$d] && $ids(['q' => 'ana reyes']) === [$c, $a]);
check('the refusal names all three', throws(fn () => order_history($t, ['q' => '!!!'], $now), 'Type a name, contact number or order code.'));
check('a bad date is refused', throws(fn () => order_history($t, ['date' => '12/08/2026'], $now), 'Pick a date.'));
// The two tabs (since 2026-12-10): closed orders apart from self-service sales.
check('the Orders tab: claimed, cancelled and voided orders only, newest first', $ids(['kind' => 'orders']) === [$c, $a, $b]);
check('the Self-service sales tab: the sales only, for a day too', $ids(['kind' => 'self-service']) === [$e]
    && $ids(['kind' => 'self-service', 'date' => '2026-12-08']) === [$e] && $ids(['kind' => 'self-service', 'date' => '2026-12-07']) === []);
check('…any other kind shows both', $ids(['kind' => 'nope']) === [$c, $a, $b, $e]);
check('each tab counts its own, for a day or all days', history_counts($t, '') === ['orders' => 3, 'self-service' => 1]
    && history_counts($t, '2026-12-08') === ['orders' => 3, 'self-service' => 1] && history_counts($t, '2026-12-07') === ['orders' => 0, 'self-service' => 0]);
check('…a bad day is refused', throws(fn () => history_counts($t, '12/08/2026'), 'Pick a date.'));
check('?show=self-service opens the sales; anything else Orders', history_tab('self-service') === 'self-service'
    && history_tab('orders') === 'orders' && history_tab('') === 'orders' && history_tab('Self-service') === 'orders' && history_tab('x') === 'orders');
check("a tab's address keeps the day", history_tab_url('orders') === 'orders/' && history_tab_url('self-service') === 'orders/?show=self-service'
    && history_tab_url('orders', '2026-12-08') === 'orders/?date=2026-12-08' && history_tab_url('self-service', '2026-12-08') === 'orders/?show=self-service&date=2026-12-08');
$tile = fn (string $href, int $count, string $name, bool $open = false): string => '<li><a class="kpi kpi-link" href="' . e(url($href)) . '"'
    . ($open ? ' aria-current="page"' : '') . '><b>' . $count . '</b><span>' . $name . '</span></a></li>';
check('the tabs: Orders and Self-service sales with their counts, two across, the open one marked',
    history_tabs(['orders' => 3, 'self-service' => 1], 'orders', '') === '<nav class="tabs" aria-label="History groups"><ul class="counts counts-2">'
    . $tile('orders/', 3, 'Orders', true) . $tile('orders/?show=self-service', 1, 'Self-service sales') . "</ul></nav>\n");
check('…the sales open, the day kept in both links', history_tabs(['orders' => 0, 'self-service' => 1], 'self-service', '2026-12-08')
    === '<nav class="tabs" aria-label="History groups"><ul class="counts counts-2">' . $tile('orders/?date=2026-12-08', 0, 'Orders')
    . $tile('orders/?show=self-service&date=2026-12-08', 1, 'Self-service sales', true) . "</ul></nav>\n");
check('…none open during a search by name, number or code', !str_contains(history_tabs(['orders' => 3, 'self-service' => 1], null, ''), 'aria-current'));
check('items read as name ×count, dot-separated', items_text([['item_name' => 'Regular Wash', 'quantity' => 2], ['item_name' => 'Fold', 'quantity' => 1]]) === 'Regular Wash ×2 · Fold ×1');
$card = fn (int $id): string => history_card(load_sale($t, $id, $now));
check('a claimed order: its code opens the details from the history, Claimed and Paid, and both times', str_contains($card($a), 'href="' . e(url('orders/view.php?id=' . $a . '&from=history')) . '">08-01</a>')
    && str_contains($card($a), 'badge-claimed') && str_contains($card($a), 'badge-paid') && str_contains($card($a), '<dt>Dropped off</dt>') && str_contains($card($a), '<dt>Claimed</dt><dd>Dec 8, 3:00 PM</dd>'));
check('a cancelled order shows only Cancelled', str_contains($card($b), 'badge-cancelled') && !str_contains($card($b), 'badge-unpaid') && str_contains($card($b), '<dt>Cancelled</dt>'));
check('a voided order shows Voided and Refunded', str_contains($card($c), 'badge-voided') && str_contains($card($c), 'badge-refunded') && str_contains($card($c), '<dt>Voided</dt>'));
check('a self-service sale: its label, no customer, and one time', str_contains($card($e), '>Self-service #' . $e . '</a>') && str_contains($card($e), '<p class="order-card-name"><span class="muted">—</span></p>')
    && str_contains($card($e), '<dt>Sold</dt>') && substr_count($card($e), '<dt>') === 1);
correct_order($t, $s, $e, [item_id($t, 'Regular Wash') => 2], 'Second wash', cash_payment(6000, '0301'), $now);
check('a corrected sale says so', str_contains($card($e), 'badge-corrected') && !str_contains($card($a), 'badge-corrected'));
for ($i = 0; $i < 30; $i++) {
    create_self_service_sale($t, $s, ['items' => [item_id($t, 'Regular Wash') => 1], 'payment' => cash_payment(6000, '0400'), 'late' => null], at('2026-12-07 08:00:00')->modify("+$i minutes"));
}
$page2 = order_history($t, ['page' => 2], $now);
check('30 to a page; the last page holds the rest', count(order_history($t, [], $now)['rows']) === 30 && $page2['total'] === 34 && $page2['pages'] === 2 && count($page2['rows']) === 4);
check('a page past the end shows the last one', order_history($t, ['page' => 9], $now)['page'] === 2);
check('a search with no match has one empty page', order_history($t, ['q' => '09990000000'], $now) === ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1]);

// A sale's details opened from the order history go back to it as it was shown (since 2026-12-10).
$_SESSION = [];
check("a sale's details opened from elsewhere go back as before", history_back($a) === null);
remember_details_from_history($a);
check('…opened from the history before it was shown this session, back to its first page', history_back($a) === 'orders/');
remember_history_path('orders/?show=self-service&page=2');
remember_details_from_history($e);
check('…opened from the history, back to it with its tab and page', history_back($e) === 'orders/?show=self-service&page=2');
check('…only for the sale last opened from it', history_back($a) === null);
$_SESSION['details_from_history'] = ['sale_id' => $e, 'path' => 'https://example.com/'];
check('…and never anywhere but the history', history_back($e) === null);
$_SESSION = [];
