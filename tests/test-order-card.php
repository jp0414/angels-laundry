<?php
// The order card and the details page: where the peg hangs, which actions apply, and what goes back to the
// details page after staff/status.php.
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 12:00:00');
$peg = fn (int $id, DateTimeImmutable $when): ?float => peg_at(load_sale($t, $id, $when), $when);

$a = new_order($t, $s, at('2026-12-08 08:00:00'), ['promised_ready_at' => at('2026-12-08 16:00:00')]);
check('the peg starts at the In Progress post at drop-off', $peg($a, at('2026-12-08 08:00:00')) === 0.05);
check('…moves toward Ready with the time used against the promised time', $peg($a, $now) === 0.25);
check('…and stops short of Ready once overdue', $peg($a, at('2026-12-09 08:00:00')) === 0.45);
$b = new_order($t, $s, at('2026-12-08 09:00:00'));
check('with no promised time it stays at the start', $peg($b, $now) === 0.05);
change_status($t, $s, $b, 'Ready for Pickup', at('2026-12-08 11:00:00'));
check('Ready for Pickup hangs at the middle of the line', $peg($b, $now) === 0.5);
// Since 2026-12-10: 5% of the line for each day of its first week, so one day's difference shows (over 30 days a
// day moved it about 1%). Then it waits at its last place; the badge past 30 days still flags it.
check('…and moves on 5% of the line for each full day it waits', $peg($b, at('2026-12-09 10:59:00')) === 0.5
    && $peg($b, at('2026-12-09 11:00:00')) === 0.55 && $peg($b, at('2026-12-12 11:00:00')) === 0.7 && $peg($b, at('2026-12-13 11:00:00')) === 0.75);
check('…to its last place after 7 days, where it stays', $peg($b, at('2026-12-15 11:00:00')) === 0.85 && $peg($b, at('2027-01-17 11:00:00')) === 0.85);
change_status($t, $s, $b, 'Unclaimed', at('2026-12-08 11:30:00'));
check('Unclaimed hangs near the end', $peg($b, $now) === 0.9);
force_status($t, $a, $s, 'Claimed', '2026-12-08 11:45:00');
check('Claimed hangs at the end post', $peg($a, $now) === 0.96);
$c = new_order($t, $s, at('2026-12-08 10:00:00'));
force_revision($t, $c, $s, 'cancel', '2026-12-08 10:10:00', 'Duplicate');
check('a cancelled order has no peg', $peg($c, $now) === null);
check('…nor does a self-service sale', peg_at(['type' => 'self-service', 'state' => 'active', 'status' => null], $now) === null);

check('days waiting read as words', wait_text(0) === 'today' && wait_text(1) === '1 day' && wait_text(31) === '31 days');
$late = new_order($t, $s, at('2026-12-08 07:00:00'), ['promised_ready_at' => at('2026-12-08 11:00:00')]);
$card = order_card(load_sale($t, $late, $now), $now);
check('a card opens the order details', str_contains($card, 'href="' . e(url('orders/view.php?id=' . $late)) . '"'));
check('…and an overdue order says so beside its status', str_contains($card, badge('In Progress') . ' ' . badge('Overdue')));
check('…and how late it is, beside the promised time', str_contains($card, '<dd>Dec 8, 11:00 AM <span class="badge badge-late">1 h late</span></dd>'));
check('time late reads as words', late_text(25) === '25 min late' && late_text(60) === '1 h late' && late_text(299) === '4 h late'
    && late_text(1439) === '23 h late' && late_text(1440) === '1 day late' && late_text(4000) === '2 days late');
$wait = new_order($t, $s, at('2026-11-01 09:00:00'));
change_status($t, $s, $wait, 'Ready for Pickup', at('2026-11-02 09:00:00'));
check('an order ready past 30 days is flagged', str_contains(order_card(load_sale($t, $wait, $now), $now), '<span class="badge badge-late">36 days</span>'));
check('…but not before', !str_contains(order_card(load_sale($t, $wait, at('2026-12-02 09:00:00')), at('2026-12-02 09:00:00')), 'badge-late'));

$t = fresh_db(); ['staff' => $s] = seed_staff($t);
$actions = fn (int $id): array => array_keys(order_actions(load_sale($t, $id, $now)));
$open = new_order($t, $s, at('2026-12-08 09:00:00'));
check('an unpaid open order can be paid, released, edited or cancelled', $actions($open) === ['pay', 'release', 'edit', 'receipt']);
check('…each on its own page', order_actions(load_sale($t, $open, $now))['pay'] === ['staff/pay.php', 'Record payment']
    && order_actions(load_sale($t, $open, $now))['edit'] === ['staff/order-edit.php', 'Edit or cancel']);
$paid = new_order($t, $s, at('2026-12-08 09:30:00'), ['payment' => cash_payment(20000)]);
check('a paid open order can be released, corrected or voided', $actions($paid) === ['release', 'correct', 'receipt']);
force_status($t, $paid, $s, 'Claimed', '2026-12-08 11:00:00');
check('a claimed order can still be corrected or voided', $actions($paid) === ['correct', 'receipt']);
$gone = new_order($t, $s, at('2026-12-08 10:00:00'));
force_revision($t, $gone, $s, 'cancel', '2026-12-08 10:10:00', 'Duplicate');
check('a cancelled order keeps only its e-receipt', $actions($gone) === ['receipt']);
force_revision($t, $paid, $s, 'void', '2026-12-08 11:30:00', 'Wrong customer');
check('…and so does a voided one', $actions($paid) === ['receipt']);

$_SESSION = [];
send_back('order-3', ['promised_ready_at' => 'The promised ready time must be after drop-off.'], ['promised_ready_at' => '2026-12-08T07:00']);
check('a refused form goes back to its page with what was typed', take_sent_back('order-4') === ['errors' => [], 'typed' => []]
    && take_sent_back('order-3') === ['errors' => ['promised_ready_at' => 'The promised ready time must be after drop-off.'], 'typed' => ['promised_ready_at' => '2026-12-08T07:00']]);
check('…once', take_sent_back('order-3') === ['errors' => [], 'typed' => []]);
remember_peg(3, 0.05);
check('the peg keeps where it hung before a change, for that order only', take_peg(4) === null && take_peg(3) === null);
remember_peg(3, 0.05);
check('…once', take_peg(3) === 0.05 && take_peg(3) === null);

$late = ['entered_late' => true, 'paper_order_or' => '0033', 'entered_at' => '2026-12-08 23:43:00'];
check('an order taken on paper shows its paper OR and when it was entered', late_entry_text($late) === 'OR 0033, entered Dec 8, 2026, 11:43 PM');
check('…a self-service sale has no paper OR, only the time', late_entry_text(['paper_order_or' => null] + $late) === 'Entered Dec 8, 2026, 11:43 PM'
    && late_entry_text(['paper_order_or' => ''] + $late) === 'Entered Dec 8, 2026, 11:43 PM');
check('…and a sale entered on time has none', late_entry_text(['entered_late' => false] + $late) === null);

// The middle post marks where Ready for Pickup starts, so a peg short of it (an overdue order, 45%) reads as not ready.
check('every line has a middle post, with or without a peg', substr_count(order_line(0.45), '<span class="line-mid"></span>') === 1
    && substr_count(order_line(null, ['In Progress', 'Claimed']), '<span class="line-mid"></span>') === 1);
$mid = strpos(order_line(0.5), 'line-mid');
check('…drawn before the peg, so the peg hangs over it', $mid !== false && $mid < strpos(order_line(0.5), 'line-peg'));

// The stage the order is at is marked among the stop names: its peg can hang over another stop's name (an overdue
// order stops at 45%, under the middle's Ready for Pickup; an unclaimed one hangs at 90%, by the end), and a customer
// reads the name under the peg.
check('a line marks the stop it is given as the current one', str_contains(order_line(0.3, ['In Progress', 'Ready for Pickup', 'Claimed'], null, 'In Progress'),
    '<span class="is-current">In Progress</span><span>Ready for Pickup</span><span>Claimed</span>'));
$staged = new_order($t, $s, at('2026-12-08 07:00:00'), ['promised_ready_at' => at('2026-12-08 11:00:00')]);
$line = fn (?float $from = null): string => stage_line(load_sale($t, $staged, $now), $now, $from);
check('the line of an overdue order marks In Progress, not the Ready for Pickup its peg hangs over',
    str_contains($line(), '<span class="is-current">In Progress</span><span>Ready for Pickup</span><span>Claimed</span>') && str_contains($line(), '--at: 0.45;'));
change_status($t, $s, $staged, 'Ready for Pickup', at('2026-12-08 11:30:00'));
check('…of a ready one, Ready for Pickup', str_contains($line(), '<span>In Progress</span><span class="is-current">Ready for Pickup</span><span>Claimed</span>'));
change_status($t, $s, $staged, 'Unclaimed', at('2026-12-08 11:40:00'));
check('…of an unclaimed one, Unclaimed, which takes the last stop by its peg instead of Claimed',
    str_contains($line(), '<span>In Progress</span><span>Ready for Pickup</span><span class="is-current">Unclaimed</span>') && !str_contains($line(), '>Claimed<'));
force_status($t, $staged, $s, 'Claimed', '2026-12-08 11:50:00');
check('…and of a claimed one, Claimed', str_contains($line(), '<span>In Progress</span><span>Ready for Pickup</span><span class="is-current">Claimed</span>'));
check('the peg on it still snaps across from where it hung before a change', str_contains($line(0.9), 'class="line-peg is-moved"'));
check('a cancelled order, a voided one and a self-service sale have no line', stage_line(load_sale($t, $gone, $now), $now) === ''
    && stage_line(load_sale($t, $paid, $now), $now) === '' && stage_line(['type' => 'self-service', 'state' => 'active', 'status' => null], $now) === '');
