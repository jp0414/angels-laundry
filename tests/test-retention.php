<?php
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 12:00:00');
$claimed = function (string $contact, string $name, string $at) use ($t, $s) {
    $id = new_order($t, $s, at($at), ['contact_no' => $contact, 'customer_name' => $name, 'payment' => cash_payment(20000)]);
    release_order($t, $s, $id, ['code' => load_sale($t, $id, at($at))['order_code'], 'proof' => 'e-receipt', 'payment' => null, 'released_at' => null], at($at)->modify('+1 day'));
    return $id;
};
$ana = $claimed('09170000001', 'Ana', '2025-12-01 10:00:00');    // idle for over 12 months
$claimed('09170000002', 'Ben', '2026-01-10 10:00:00');           // recent
$cora = new_order($t, $s, at('2025-11-01 10:00:00'), ['contact_no' => '09170000003', 'customer_name' => 'Cora']);
change_status($t, $s, $cora, 'Unclaimed', at('2025-12-15 10:00:00'));   // old, but still to be claimed
$claimed('09170000004', 'Dan', '2025-12-08 12:00:00');           // exactly 12 months ago
$ben = find_customer_by_contact($t, '09170000002')['customer_id'];
start_customer_session($t, $ben, $now->modify('-31 days'));
start_customer_session($t, $ben, $now->modify('-29 days'));
check('only the idle customer with nothing to claim is deleted', purge_expired_customers($t, $now) === 1);
check('Ben, Cora and Dan stay', $t->query('SELECT customer_name FROM Customers ORDER BY customer_id')->fetchAll(PDO::FETCH_COLUMN) === ['Ben', 'Cora', 'Dan']);
$x = load_sale($t, $ana, $now);
check("Ana's order stays in the records without her", $x['customer'] === null && $x['customer_deleted'] && $x['total'] === 20000);
check('…and still shows in Order History', in_array($ana, array_column(order_history($t, [], $now)['rows'], 'sale_id'), true));
check('sessions unused for 30 days are deleted', (int) $t->query('SELECT COUNT(*) FROM CustomerSessions')->fetchColumn() === 1);
