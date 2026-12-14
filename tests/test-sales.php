<?php
$now = at('2026-12-08 12:00:00');
$line = fn (int $id, int $qty, int $price) => ['item_id' => $id, 'item_name' => "Item $id", 'item_kind' => 'service', 'quantity' => $qty, 'unit_price' => $price, 'line_total' => $qty * $price];
$rev = fn (int $no, string $action, string $at, array $items = []) => ['revision_id' => $no * 10, 'revision_no' => $no, 'action' => $action, 'effective_at' => $at, 'reason' => null, 'staff' => 'staff', 'items' => $items, 'total' => array_sum(array_column($items, 'line_total'))];
$pay = fn (int $revNo, string $kind, int $cash, int $gcash, string $at = '2026-12-08 09:30:00') => ['payment_id' => 1, 'revision_id' => $revNo * 10, 'kind' => $kind, 'or_number' => null, 'cash' => $cash, 'gcash' => $gcash, 'amount' => $cash + $gcash, 'gcash_reference' => null, 'paid_at' => $at, 'entered_at' => $at, 'entered_late' => false, 'staff' => 'staff'];
$st = fn (string $status, string $at) => ['status' => $status, 'changed_at' => $at, 'entered_at' => $at, 'staff' => 'staff'];
$sale = fn (array $over = []) => $over + [
    'sale_id' => 1, 'type' => 'full-service', 'received_at' => '2026-12-08 09:00:00', 'entered_at' => '2026-12-08 09:00:00',
    'entered_late' => false, 'paper_order_or' => null, 'order_code' => '08-01', 'promised_ready_at' => '2026-12-08 17:00:00',
    'customer' => null, 'customer_deleted' => false,
    'revisions' => [$rev(1, 'create', '2026-12-08 09:00:00', [$line(1, 2, 20000)])],
    'payments' => [], 'statuses' => [$st('In Progress', '2026-12-08 09:00:00')],
];
$x = derive_sale($sale(), $now);
check('a new order is active, unpaid, In Progress and open', $x['state'] === 'active' && $x['total'] === 40000 && $x['booked_total'] === 40000 && $x['net_paid'] === 0 && $x['payment_status'] === 'Unpaid' && $x['status'] === 'In Progress' && $x['is_open'] && !$x['is_overdue']);
check('In Progress past its promised time is overdue', derive_sale($sale(['promised_ready_at' => '2026-12-08 11:00:00']), $now)['is_overdue']);
check('Ready for Pickup is never overdue', !derive_sale($sale(['promised_ready_at' => '2026-12-08 11:00:00', 'statuses' => [$st('In Progress', '2026-12-08 09:00:00'), $st('Ready for Pickup', '2026-12-08 10:00:00')]]), $now)['is_overdue']);
$x = derive_sale($sale(['revisions' => [$rev(1, 'create', '2026-12-08 09:00:00', [$line(1, 2, 20000)]), $rev(2, 'edit', '2026-12-08 10:00:00', [$line(1, 1, 20000)])]]), $now);
check('an edit replaces the items and the booked total', $x['total'] === 20000 && $x['booked_total'] === 20000);
check('a full payment makes it Paid', derive_sale($sale(['payments' => [$pay(1, 'payment', 40000, 0)]]), $now)['payment_status'] === 'Paid');
$x = derive_sale($sale(['revisions' => [$rev(1, 'create', '2026-12-08 09:00:00', [$line(1, 2, 20000)]), $rev(2, 'correct', '2026-12-08 11:00:00', [$line(1, 3, 20000)])], 'payments' => [$pay(1, 'payment', 40000, 0), $pay(2, 'payment', 20000, 0, '2026-12-08 11:00:00')]]), $now);
check('a correction changes the total, not the booked total', $x['total'] === 60000 && $x['booked_total'] === 40000 && $x['net_paid'] === 60000 && $x['payment_status'] === 'Paid');
$x = derive_sale($sale(['revisions' => [$rev(1, 'create', '2026-12-08 09:00:00', [$line(1, 2, 20000)]), $rev(2, 'cancel', '2026-12-08 10:00:00')]]), $now);
check('a cancel ends the order and keeps its last items', $x['state'] === 'cancelled' && $x['total'] === 40000 && !$x['is_open'] && $x['closed_at'] === '2026-12-08 10:00:00');
$x = derive_sale($sale(['revisions' => [$rev(1, 'create', '2026-12-08 09:00:00', [$line(1, 2, 20000)]), $rev(2, 'void', '2026-12-08 11:00:00')], 'payments' => [$pay(1, 'payment', 40000, 0), $pay(2, 'refund', 40000, 0, '2026-12-08 11:00:00')]]), $now);
check('a void with its refund shows Refunded', $x['state'] === 'voided' && $x['net_paid'] === 0 && $x['payment_status'] === 'Refunded' && !$x['is_open']);
check('a void keeps when it happened, apart from when the order closed', $x['ended_at'] === '2026-12-08 11:00:00' && derive_sale($sale(), $now)['ended_at'] === null);
$x = derive_sale($sale(['statuses' => [$st('In Progress', '2026-12-08 09:00:00'), $st('Ready for Pickup', '2026-12-08 11:30:00'), $st('Claimed', '2026-12-08 11:00:00')]]), $now);
check('a Claimed row means claimed, whatever its time', $x['status'] === 'Claimed' && $x['claimed_at'] === '2026-12-08 11:00:00' && !$x['is_open'] && $x['closed_at'] === '2026-12-08 11:00:00');
check('days waiting while Ready for Pickup', derive_sale($sale(['received_at' => '2026-11-01 08:00:00', 'statuses' => [$st('In Progress', '2026-11-01 08:00:00'), $st('Ready for Pickup', '2026-11-01 10:00:00')]]), $now)['ready_days'] === 37);
$x = derive_sale($sale(['type' => 'self-service', 'order_code' => null, 'promised_ready_at' => null, 'statuses' => [], 'payments' => [$pay(1, 'payment', 40000, 0)]]), $now);
check('self-service: no status, never open, closed when made', $x['status'] === null && !$x['is_open'] && $x['closed_at'] === '2026-12-08 09:00:00' && $x['payment_status'] === 'Paid');
$x = derive_sale($sale(['payments' => [$pay(1, 'payment', 10000, 30000), $pay(1, 'refund', 5000, 0)]]), $now);
check('cash and GCash paid are tracked apart', $x['paid_cash'] === 5000 && $x['paid_gcash'] === 30000);
