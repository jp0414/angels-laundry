<?php
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 12:00:00');
$a = new_order($t, $s, at('2026-12-08 08:00:00'), ['payment' => cash_payment(20000)]);                     // 08-01
$b = new_order($t, $s, at('2026-12-08 09:00:00'));                                                         // 08-02
change_status($t, $s, $b, 'Ready for Pickup', at('2026-12-08 11:00:00'));
$c = new_order($t, $s, at('2026-12-08 10:00:00'), ['promised_ready_at' => at('2026-12-08 11:00:00')]);     // 08-03, overdue at noon
$d = new_order($t, $s, at('2026-12-08 10:30:00'), ['contact_no' => '09181112222', 'customer_name' => 'Ben Cruz']);
force_status($t, $d, $s, 'Claimed', '2026-12-08 11:30:00');
$e = new_order($t, $s, at('2026-12-08 10:45:00'));
force_revision($t, $e, $s, 'cancel', '2026-12-08 10:50:00', 'Duplicate');
check('the list holds orders not yet claimed, oldest drop-off first', array_column(open_orders($t, $now), 'sale_id') === [$a, $b, $c]);
check('counts per status, overdue and still owed', open_orders_summary(open_orders($t, $now)) === ['counts' => ['In Progress' => 2, 'Ready for Pickup' => 1, 'Unclaimed' => 0], 'overdue' => 1, 'still_owed' => 40000, 'unpaid_count' => 2]);
check('search by contact number, typed loosely', array_column(search_open_orders($t, '0917-123 4567', $now), 'sale_id') === [$a, $b, $c]);
check('search by order code, typed loosely', array_column(search_open_orders($t, '8 2', $now), 'sale_id') === [$b]);
$ids = fn (string $q): array => array_column(search_open_orders($t, $q, $now), 'sale_id');
check('search by name: any part, any capitals, any order', $ids('ana') === [$a, $b, $c] && $ids('REYES') === [$a, $b, $c] && $ids('  reyes   ana ') === [$a, $b, $c]);
check('every word typed must be in the name', $ids('ana cruz') === []);
check('a name with no open order finds nothing', $ids('ben') === []);
check('%, _ and ! are matched as typed', $ids('a%') === [] && $ids('a_a') === [] && $ids('!a') === []);
$p = new_order($t, $s, at('2026-12-08 11:00:00'), ['contact_no' => '09190001111', 'customer_name' => 'Ramon Peña']);
check('ñ is found with or without its tilde', $ids('PEÑA') === [$p] && $ids('pena') === [$p]);
check('a query with no letter, number or code is refused', throws(fn () => search_open_orders($t, '!!!', $now), 'Type a name, contact number or order code.'));
check('what was searched, as staff read it', describe_order_query('0918-111-2222') === '0918 111 2222' && describe_order_query('8 2') === 'code 08-02'
    && describe_order_query('  liza   MANALO ') === 'name "liza MANALO"');

// The staff home (and the owner's list of orders not yet claimed) groups the orders by what staff do next, each group
// in the order its work comes up.
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 15:00:00');
$late1 = new_order($t, $s, at('2026-12-08 08:00:00'), ['promised_ready_at' => at('2026-12-08 12:00:00')]);  // 3 h late
$late2 = new_order($t, $s, at('2026-12-08 09:00:00'), ['promised_ready_at' => at('2026-12-08 11:00:00')]);  // 4 h late
$none = new_order($t, $s, at('2026-12-08 07:30:00'));                                                       // no promised time
$soon = new_order($t, $s, at('2026-12-08 10:00:00'), ['promised_ready_at' => at('2026-12-08 17:00:00')]);
$sooner = new_order($t, $s, at('2026-12-08 11:00:00'), ['promised_ready_at' => at('2026-12-08 15:30:00')]);
$r1 = new_order($t, $s, at('2026-12-07 08:00:00'));
change_status($t, $s, $r1, 'Ready for Pickup', at('2026-12-08 10:00:00'));
$r2 = new_order($t, $s, at('2026-12-07 09:00:00'));
change_status($t, $s, $r2, 'Ready for Pickup', at('2026-12-07 17:00:00'));                                 // ready longer
$u = new_order($t, $s, at('2026-11-01 09:00:00'));
force_status($t, $u, $s, 'Ready for Pickup', '2026-11-02 09:00:00');
force_status($t, $u, $s, 'Unclaimed', '2026-12-05 09:00:00');
$groups = group_open_orders(open_orders($t, $now));
check('the tabs run In Progress, Ready for Pickup, Overdue, Unclaimed', array_keys($groups) === ['In Progress', 'Ready for Pickup', 'Overdue', 'Unclaimed']);
check('…In Progress holds the late orders too, first: the longest overdue, then the soonest promised, no promised time last',
    array_column($groups['In Progress'], 'sale_id') === [$late2, $late1, $sooner, $soon, $none]);
check('…Ready for Pickup, waiting the longest first', array_column($groups['Ready for Pickup'], 'sale_id') === [$r2, $r1]);
check('…Overdue, only the late ones, the longest overdue first', array_column($groups['Overdue'], 'sale_id') === [$late2, $late1]);
check('…Unclaimed; every order in progress, ready or unclaimed, once', array_column($groups['Unclaimed'], 'sale_id') === [$u]
    && count($groups['In Progress']) + count($groups['Ready for Pickup']) + count($groups['Unclaimed']) === 8);

// Each group is a tab, opened by ?show= and its id; In Progress is the page itself.
check('?show= opens a tab by its id; anything else opens In Progress', open_tab('ready-for-pickup') === 'ready-for-pickup'
    && open_tab('overdue') === 'overdue' && open_tab('unclaimed') === 'unclaimed' && open_tab('in-progress') === 'in-progress'
    && open_tab('') === 'in-progress' && open_tab('Overdue') === 'in-progress' && open_tab('claimed') === 'in-progress');
check("a tab's address: In Progress is the page itself", open_tab_url('staff/', 'in-progress') === 'staff/'
    && open_tab_url('staff/', 'unclaimed') === 'staff/?show=unclaimed' && open_tab_url('owner/open.php', 'overdue') === 'owner/open.php?show=overdue');
$tab = fn (string $show, int $count, string $name, string $extra = '', bool $open = false): string => '<li><a class="kpi kpi-link' . $extra
    . '" href="' . e(url(open_tab_url('staff/', $show))) . '"' . ($open ? ' aria-current="page"' : '') . '><b>' . $count . '</b><span>' . $name . '</span></a></li>';
check('the tabs: a link per group with its count, In Progress first and open', open_tabs($groups, 'in-progress', 'staff/')
    === '<nav class="tabs" aria-label="Order groups"><ul class="counts">' . $tab('in-progress', 5, 'In Progress', '', true)
    . $tab('ready-for-pickup', 2, 'Ready for Pickup') . $tab('overdue', 2, 'Overdue', ' kpi-late') . $tab('unclaimed', 1, 'Unclaimed') . "</ul></nav>\n");
check("…another tab open, on the owner's page", str_contains(open_tabs($groups, 'overdue', 'owner/open.php'), 'href="' . e(url('owner/open.php?show=overdue')) . '" aria-current="page"'));
check('…none open during a search', !str_contains(open_tabs($groups, null, 'staff/'), 'aria-current'));
check('…a tab with no orders is still a link, and Overdue is late-marked only when there are some',
    str_contains(open_tabs(array_replace($groups, ['Overdue' => []]), 'in-progress', 'staff/'), $tab('overdue', 0, 'Overdue')));

// The open tab's list: its own orders, named for screen readers, under the order they run in.
$list = open_list($groups, 'in-progress', $now);
$place = fn (int $id): int => strpos($list, 'orders/view.php?id=' . $id . '"');
check('the open tab lists its own orders under its name and the order they run in', str_starts_with($list,
    '<section class="order-group" id="in-progress" aria-labelledby="in-progress-title"><h2 class="visually-hidden" id="in-progress-title">In Progress</h2>'
    . '<p class="list-note">Overdue first, then soonest promised</p><ol class="order-list"><li class="card order-card">')
    && substr_count($list, '<li class="card order-card">') === 5 && $place($late2) < $place($late1) && $place($late1) < $place($sooner) && $place($soon) < $place($none));
check('…In Progress with no late order runs soonest promised first', str_contains(open_list(array_replace($groups,
    ['In Progress' => array_slice($groups['In Progress'], 2), 'Overdue' => []]), 'in-progress', $now), '<p class="list-note">Soonest promised first</p>'));
check('…the other tabs say how they run, each with its own orders only',
    str_contains(open_list($groups, 'ready-for-pickup', $now), '<p class="list-note">Waiting longest first</p>')
    && str_contains(open_list($groups, 'overdue', $now), '<p class="list-note">Longest overdue first</p>')
    && str_contains(open_list($groups, 'unclaimed', $now), '<p class="list-note">Unclaimed longest first</p>')
    && substr_count(open_list($groups, 'overdue', $now), '<li class="card order-card">') === 2);
$emptied = fn (string $tab, string $name): string => open_list(array_replace($groups, [$name => []]), $tab, $now);
check('a tab with nothing in it says what goes there', str_contains($emptied('unclaimed', 'Unclaimed'),
    'id="unclaimed-title">Unclaimed</h2><div class="empty"><h3>Nothing unclaimed</h3><p>Orders marked Unclaimed wait here until they&#039;re released.</p></div></section>')
    && str_contains($emptied('in-progress', 'In Progress'), '<h3>Nothing in progress</h3><p>New orders hang here until they&#039;re ready for pickup.</p>')
    && str_contains($emptied('ready-for-pickup', 'Ready for Pickup'), '<h3>Nothing ready for pickup</h3><p>Orders marked ready wait here until they&#039;re claimed.</p>')
    && str_contains($emptied('overdue', 'Overdue'), '<h3>Nothing overdue</h3><p>An order still in progress after its ready time shows here.</p>'));

// The order details' back arrow opens the tab staff last opened.
$_SESSION = [];
check("the details' back arrow opens In Progress in a new session", staff_orders_path() === 'staff/');
remember_open_tab('ready-for-pickup');
check('…then the tab staff last opened', staff_orders_path() === 'staff/?show=ready-for-pickup');
remember_open_tab('in-progress');
check('…In Progress as the page itself', staff_orders_path() === 'staff/');
$_SESSION['open_tab'] = ['overdue'];
check('…and In Progress for a stray value in the session', staff_orders_path() === 'staff/');

check('the owed line under the counts', open_owed(['still_owed' => 574000, 'unpaid_count' => 15]) === '<p class="owed">Still owed <b class="money">₱5,740.00</b> on 15 orders</p>'
    && open_owed(['still_owed' => 20000, 'unpaid_count' => 1]) === '<p class="owed">Still owed <b class="money">₱200.00</b> on 1 order</p>'
    && open_owed(['still_owed' => 0, 'unpaid_count' => 0]) === '<p class="owed">Nothing still owed.</p>');
