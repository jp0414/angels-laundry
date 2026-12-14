<?php
// An order as staff see it: its clothesline and peg, its card on the staff home and in the order history, and the
// pages the order details offer for it. The peg hangs at the order's stage, and inside a stage its place is time:
//   In Progress       from the start (0.05) toward the middle (0.45) with the time used against the promised
//                     ready time; it stops short of the middle once overdue, and stays at the start with no
//                     promised time.
//   Ready for Pickup  from the middle (0.5) on with the days it has waited ready, up to 0.85 at 30 days.
//   Unclaimed         0.9.   Claimed   0.96, at the end post.
// Cancelled and voided orders and self-service sales hang on no line.

// Ready past this many days, an order is flagged: the shop's rules board allows disposal after 30 days, and the flag
// helps staff decide when to mark it Unclaimed. Marking it stays manual. The app doesn't tell customers
// about disposal: that rule is left off the rules page and the e-receipts.
const READY_FLAG_DAYS = 30;

// A Ready for Pickup peg walks from the middle post (50%) to its last place (85%) over this many days, 5% of the line
// a day, then waits there (since 2026-12-10): over 30 days a day moved it about 1%, too little to tell 4 days
// from 5. The words under the line keep counting, and READY_FLAG_DAYS still flags the long waits.
const READY_PEG_DAYS = 7;

// Where the order's peg hangs along its line, from 0 (the In Progress post) to 1 (the Claimed post), or null.
function peg_at(array $sale, DateTimeImmutable $now): ?float
{
    if ($sale['type'] !== 'full-service' || $sale['state'] !== 'active') {
        return null;
    }
    $at = match ($sale['status']) {
        'In Progress' => 0.05 + 0.4 * time_used($sale, $now),
        'Ready for Pickup' => 0.5 + 0.35 * min($sale['ready_days'] ?? 0, READY_PEG_DAYS) / READY_PEG_DAYS,
        'Unclaimed' => 0.9,
        'Claimed' => 0.96,
        default => null,
    };
    return $at === null ? null : round($at, 3);
}

// How much of the time from drop-off to the promised ready time has gone by, from 0 to 1 (0 with no promised time).
function time_used(array $sale, DateTimeImmutable $now): float
{
    if ($sale['promised_ready_at'] === null) {
        return 0.0;
    }
    $zone = new DateTimeZone('Asia/Manila');
    $start = (new DateTimeImmutable($sale['received_at'], $zone))->getTimestamp();
    $end = (new DateTimeImmutable($sale['promised_ready_at'], $zone))->getTimestamp();
    if ($end <= $start) {
        return 1.0;
    }
    return max(0.0, min(1.0, ($now->getTimestamp() - $start) / ($end - $start)));
}

// The rope's height at that place along it, in its 300 × 24 drawing: 3 at the posts, sagging to 12 in the middle
// (the curve M0 3 Q150 21 300 3).
function rope_y(float $at): float
{
    return round(3 + 36 * $at * (1 - $at), 2);
}

// Days waited, in words: "today", "1 day", "36 days".
function wait_text(int $days): string
{
    return match ($days) {
        0 => 'today',
        1 => '1 day',
        default => "$days days",
    };
}

// Time past the promised ready time, in words: "25 min late", "4 h late", "1 day late", "2 days late".
function late_text(int $minutes): string
{
    return match (true) {
        $minutes < 60 => "$minutes min late",
        $minutes < 1440 => intdiv($minutes, 60) . ' h late',
        $minutes < 2880 => '1 day late',
        default => intdiv($minutes, 1440) . ' days late',
    };
}

// The clothesline: the rope between its posts, a middle post where Ready for Pickup starts, the order's peg when it
// has one, and stop names under it when given, $current marked among them. $from is where the peg hung before a change, so it snaps across to its new place (app.css).
// It only measures: the badges beside it say the same in words, so screen readers skip it.
function order_line(?float $at, array $stops = [], ?float $from = null, ?string $current = null): string
{
    $html = '<div class="line" aria-hidden="true">'
        . '<svg class="line-rope" viewBox="0 0 300 24" preserveAspectRatio="none" focusable="false"><path d="M0 3 Q150 21 300 3"/></svg>'
        . '<span class="line-mid"></span>'; // the middle post, where Ready for Pickup starts; the peg hangs over it
    if ($at !== null) {
        $style = "--at: $at; --y: " . rope_y($at);
        $moved = $from !== null && $from !== $at;
        if ($moved) {
            $style .= "; --from: $from; --from-y: " . rope_y($from);
        }
        $html .= '<span class="line-peg' . ($moved ? ' is-moved' : '') . '" style="' . $style . '"></span>';
    }
    if ($stops !== []) {
        $html .= '<div class="line-stops' . (count($stops) === 3 ? ' line-stops-staged' : '') . '">'
            . implode('', array_map(fn (string $stop): string => '<span' . ($stop === $current ? ' class="is-current"' : '') . '>' . e($stop) . '</span>', $stops))
            . '</div>';
    }
    return $html . '</div>';
}

// An order's own line, on its details page and the customer's card: its peg over the three stops, the stage it is at
// marked, since the peg can hang over another stop's name (an overdue order stops at 45%, under Ready for Pickup).
// An unclaimed order's last stop reads Unclaimed, where its peg hangs (90%). Empty for an order with no peg.
function stage_line(array $sale, DateTimeImmutable $now, ?float $from = null): string
{
    $at = peg_at($sale, $now);
    if ($at === null) {
        return '';
    }
    $end = $sale['status'] === 'Unclaimed' ? 'Unclaimed' : 'Claimed';
    return order_line($at, ['In Progress', 'Ready for Pickup', $end], $from, $sale['status']);
}

// What an order holds, as one line: "Regular Full Service ×2 · Fold ×1".
function items_text(array $items): string
{
    return implode(' · ', array_map(fn (array $i): string => $i['item_name'] . ' ×' . $i['quantity'], $items));
}

// One order on the staff home: its code (the link to its details), customer and items at the left; status, payment
// and total at the right; then its line, with the drop-off time under the start and, under the end, when it
// should be ready (and how late it is, once overdue), how long it has waited ready, or since when it is unclaimed.
function order_card(array $sale, DateTimeImmutable $now): string
{
    $customer = $sale['customer'];
    $days = $sale['ready_days'] ?? 0;
    $late = $sale['is_overdue']
        ? ' <span class="badge badge-late">' . e(late_text(intdiv($now->getTimestamp() - (new DateTimeImmutable($sale['promised_ready_at'], new DateTimeZone('Asia/Manila')))->getTimestamp(), 60))) . '</span>'
        : '';
    [$endLabel, $endValue] = match ($sale['status']) {
        'Ready for Pickup' => ['Ready', $days > READY_FLAG_DAYS
            ? '<span class="badge badge-late">' . e(wait_text($days)) . '</span>'
            : e(wait_text($days))],
        'Unclaimed' => ['Unclaimed since', e(fmt_time($sale['status_at'], 'short'))],
        default => ['Ready by', $sale['promised_ready_at'] === null
            ? '<span class="muted">Not set</span>'
            : e(fmt_time($sale['promised_ready_at'], 'short')) . $late],
    };
    return '<li class="card order-card">'
        . '<h3 class="order-card-code"><a href="' . e(url('orders/view.php?id=' . $sale['sale_id'])) . '">' . e($sale['order_code']) . '</a></h3>'
        . '<p class="order-card-status">' . badge($sale['status']) . ($sale['is_overdue'] ? ' ' . badge('Overdue') : '') . '</p>'
        . '<p class="order-card-name">' . ($customer === null ? '<span class="muted">(deleted customer)</span>' : e($customer['customer_name'])) . '</p>'
        . '<p class="order-card-pay">' . badge($sale['payment_status']) . '</p>'
        . '<p class="order-card-items">' . e(items_text($sale['items'])) . '</p>'
        . '<p class="order-card-total money">' . peso($sale['total']) . '</p>'
        . order_line(peg_at($sale, $now))
        . '<dl class="order-card-times">'
        . '<div><dt>Dropped off</dt><dd>' . e(fmt_time($sale['received_at'], 'short')) . '</dd></div>'
        . '<div><dt>' . $endLabel . '</dt><dd>' . $endValue . '</dd></div>'
        . '</dl>'
        . '</li>';
}

// The groups of group_open_orders() as tabs, on the staff home and the owner's Not yet claimed (since
// 2026-12-10). Each group's id, for ?show= and its list: "in-progress", "ready-for-pickup", "overdue", "unclaimed".
function open_group_id(string $name): string
{
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
}

// The tab ?show= asks for, by its group's id. Anything else, a stray value or a capitalised one, opens In Progress,
// the tab the page opens on.
function open_tab(string $show): string
{
    return in_array($show, array_map('open_group_id', array_keys(group_open_orders([]))), true) ? $show : 'in-progress';
}

// A tab's address inside the app: In Progress is the page itself; the others add ?show= and their id.
function open_tab_url(string $page, string $tab): string
{
    return $tab === 'in-progress' ? $page : $page . '?show=' . $tab;
}

// The tabs over the list: a link per group with its count, in the groups' order, the open one marked for the eye
// (app.css) and for screen readers; a search opens none ($current null). Overdue's count turns late above 0. Every
// tab is a link, even with nothing in it: its list then says what goes there. Overdue counts orders In Progress
// counts too, so the tabs add up to more than the list.
function open_tabs(array $groups, ?string $current, string $page): string
{
    $tabs = '';
    foreach ($groups as $name => $orders) {
        $id = open_group_id($name);
        $count = count($orders);
        $tabs .= '<li><a class="kpi kpi-link' . ($name === 'Overdue' && $count > 0 ? ' kpi-late' : '') . '" href="' . e(url(open_tab_url($page, $id))) . '"'
            . ($id === $current ? ' aria-current="page"' : '') . '><b>' . $count . '</b><span>' . e($name) . '</span></a></li>';
    }
    return '<nav class="tabs" aria-label="Order groups"><ul class="counts">' . $tabs . "</ul></nav>\n";
}

// What is still owed on the orders not yet claimed, under their counts, from open_orders_summary().
function open_owed(array $summary): string
{
    $owed = $summary['unpaid_count'];
    return '<p class="owed">' . ($owed === 0 ? 'Nothing still owed.'
        : 'Still owed <b class="money">' . e(peso($summary['still_owed'])) . '</b> on ' . $owed . ' ' . ($owed === 1 ? 'order' : 'orders')) . '</p>';
}

// The open tab's list: its own orders, under the group's name for screen readers only (the open tab shows it, with
// its count) and a line on the order they run in; or, with nothing in it, what goes there.
function open_list(array $groups, string $tab, DateTimeImmutable $now): string
{
    $notes = [
        'In Progress' => $groups['Overdue'] === [] ? 'Soonest promised first' : 'Overdue first, then soonest promised',
        'Ready for Pickup' => 'Waiting longest first',
        'Overdue' => 'Longest overdue first',
        'Unclaimed' => 'Unclaimed longest first',
    ];
    $empty = [
        'In Progress' => ['Nothing in progress', "New orders hang here until they're ready for pickup."],
        'Ready for Pickup' => ['Nothing ready for pickup', "Orders marked ready wait here until they're claimed."],
        'Overdue' => ['Nothing overdue', 'An order still in progress after its ready time shows here.'],
        'Unclaimed' => ['Nothing unclaimed', "Orders marked Unclaimed wait here until they're released."],
    ];
    $name = 'In Progress';
    foreach (array_keys($groups) as $group) {
        if (open_group_id($group) === $tab) {
            $name = $group;
        }
    }
    $id = open_group_id($name);
    $html = '<section class="order-group" id="' . $id . '" aria-labelledby="' . $id . '-title">'
        . '<h2 class="visually-hidden" id="' . $id . '-title">' . e($name) . '</h2>';
    if ($groups[$name] === []) {
        [$title, $text] = $empty[$name];
        $html .= '<div class="empty"><h3>' . e($title) . '</h3><p>' . e($text) . '</p></div>';
    } else {
        $html .= '<p class="list-note">' . e($notes[$name]) . '</p>'
            . '<ol class="order-list">' . implode('', array_map(fn (array $order): string => order_card($order, $now), $groups[$name])) . '</ol>';
    }
    return $html . "</section>\n";
}

// The order history's two tabs (since 2026-12-10): 'orders', the closed full-service orders, the
// tab the page opens on, and 'self-service', the self-service sales. ?show=self-service opens the second; anything
// else, a capitalised one too, opens Orders.
function history_tab(string $show): string
{
    return $show === 'self-service' ? 'self-service' : 'orders';
}

// A tab's address inside the app, keeping the day shown: Orders is the page itself, the sales add ?show=, and a day
// adds date=.
function history_tab_url(string $tab, string $date = ''): string
{
    $params = array_filter(['show' => $tab === 'self-service' ? $tab : '', 'date' => $date], fn (string $value): bool => $value !== '');
    return 'orders/' . ($params === [] ? '' : '?' . http_build_query($params));
}

// The tabs over the history: Orders and Self-service sales, two across, each with its count from history_counts()
// and a link to its tab that keeps the day; the open one marked for the eye (app.css) and for screen readers. A search
// by name, number or code finds orders only and opens none ($current null), as a search on the Orders page does.
function history_tabs(array $counts, ?string $current, string $date): string
{
    $tabs = '';
    foreach (['orders' => 'Orders', 'self-service' => 'Self-service sales'] as $tab => $name) {
        $tabs .= '<li><a class="kpi kpi-link" href="' . e(url(history_tab_url($tab, $date))) . '"' . ($tab === $current ? ' aria-current="page"' : '')
            . '><b>' . $counts[$tab] . '</b><span>' . e($name) . '</span></a></li>';
    }
    return '<nav class="tabs" aria-label="History groups"><ul class="counts counts-2">' . $tabs . "</ul></nav>\n";
}

// One closed order or self-service sale in the order history: its code (the link to its details), customer and
// items at the left; how it ended, its payment and its total at the right; then when it was dropped off (or sold)
// and, as they happened, claimed and cancelled or voided. No line: nothing on it moves any more.
function history_card(array $sale): string
{
    $isOrder = $sale['type'] === 'full-service';
    $customer = $sale['customer'];
    $badges = match ($sale['state']) {
        'cancelled' => [badge('Cancelled')],
        'voided' => [badge('Voided'), badge('Refunded')],
        default => array_filter([$isOrder ? badge($sale['status']) : null, badge($sale['payment_status'])]),
    };
    $actions = array_column($sale['revisions'], 'action');
    if (in_array('correct', $actions, true)) {
        $badges[] = badge('Corrected');
    }
    $times = [$isOrder ? 'Dropped off' : 'Sold' => $sale['received_at']];
    if ($sale['claimed_at'] !== null) {
        $times['Claimed'] = $sale['claimed_at'];
    }
    if ($sale['ended_at'] !== null) {
        $times[$sale['state'] === 'cancelled' ? 'Cancelled' : 'Voided'] = $sale['ended_at'];
    }
    $name = match (true) {
        !$isOrder => '<span class="muted">—</span>',
        $customer === null => '<span class="muted">(deleted customer)</span>',
        default => e($customer['customer_name']),
    };
    return '<li class="card order-card history-card">'
        . '<h3 class="order-card-code' . ($isOrder ? '' : ' is-sale') . '"><a href="' . e(url('orders/view.php?id=' . $sale['sale_id'] . '&from=history')) . '">' . e(sale_label($sale)) . '</a></h3>'
        . '<p class="order-card-status">' . implode(' ', $badges) . '</p>'
        . '<p class="order-card-name">' . $name . '</p>'
        . '<p class="order-card-total money">' . peso($sale['total']) . '</p>'
        . '<p class="order-card-items">' . e(items_text($sale['items'])) . '</p>'
        . '<dl class="order-card-times">'
        . implode('', array_map(fn (string $label, string $at): string => '<div><dt>' . $label . '</dt><dd>' . e(fmt_time($at, 'short')) . '</dd></div>', array_keys($times), $times))
        . '</dl>'
        . '</li>';
}

// For a sale taken on paper during an outage: its paper OR (orders only) and when it was entered. Null otherwise.
function late_entry_text(array $sale): ?string
{
    if (!$sale['entered_late']) {
        return null;
    }
    $entered = fmt_time($sale['entered_at']);
    $paperOr = $sale['paper_order_or'] ?? '';
    return $paperOr === '' ? "Entered $entered" : "OR $paperOr, entered $entered";
}

// The pages the order details offer staff for this order, in the order shown: key => [page, label].
// Record payment while unpaid; Release while not yet claimed; Edit or cancel while unpaid and not yet claimed;
// Correct or void once paid, claimed or not; the e-receipt always.
function order_actions(array $sale): array
{
    $active = $sale['state'] === 'active';
    $paid = $sale['payment_status'] === 'Paid';
    $actions = [];
    if ($active && !$paid) {
        $actions['pay'] = ['staff/pay.php', 'Record payment'];
    }
    if ($sale['is_open']) {
        $actions['release'] = ['staff/release.php', 'Release'];
    }
    if ($sale['is_open'] && !$paid) {
        $actions['edit'] = ['staff/order-edit.php', 'Edit or cancel'];
    }
    if ($active && $paid) {
        $actions['correct'] = ['staff/correct.php', 'Correct or void'];
    }
    $actions['receipt'] = ['staff/receipt.php', 'E-receipt'];
    return $actions;
}

// The tab staff last opened on the Orders page, kept for the session, so the order details' back arrow returns to it
// (since 2026-12-10). The Orders tab and the logo still open In Progress, the tab the page opens on.
function remember_open_tab(string $tab): void
{
    $_SESSION['open_tab'] = $tab;
}

// Where the order details' back arrow takes staff: the Orders page at the tab they last opened; In Progress in a new
// session, or for anything else kept there.
function staff_orders_path(): string
{
    $tab = $_SESSION['open_tab'] ?? '';
    return open_tab_url('staff/', open_tab(is_string($tab) ? $tab : ''));
}

// The order history's address as it was last shown, with its tab, day, search and page (orders/index.php), for the
// back arrow of the details opened from it (since 2026-12-10).
function remember_history_path(string $path): void
{
    $_SESSION['history_path'] = $path;
}

// A sale's details opened from the order history (?from=history): their back arrow returns to the history as it was
// last shown, and goes on doing so while staff work on that sale (its e-receipt, a correction) and come back to it.
// One slot: opening another sale from the history takes it.
function remember_details_from_history(int $saleId): void
{
    $path = $_SESSION['history_path'] ?? '';
    $_SESSION['details_from_history'] = ['sale_id' => $saleId, 'path' => is_string($path) && $path !== '' ? $path : 'orders/'];
}

// Where this sale's details go back to in the order history, or null when they weren't opened from it. Only an
// address of the history itself counts.
function history_back(int $saleId): ?string
{
    $from = $_SESSION['details_from_history'] ?? null;
    if (!is_array($from) || ($from['sale_id'] ?? null) !== $saleId) {
        return null;
    }
    $path = $from['path'] ?? null;
    return is_string($path) && preg_match('~^orders/(\?[^#]*)?$~', $path) === 1 ? $path : null;
}

// Where the peg hung before staff/status.php changed the order, so its details page can snap it across.
// One slot: opening any order's details empties it.
function remember_peg(int $saleId, ?float $at): void
{
    $_SESSION['peg_moved'] = ['sale_id' => $saleId, 'from' => $at];
}

// Where this order's peg hung before its status just changed, or null. Reading it empties the slot.
function take_peg(int $saleId): ?float
{
    $moved = $_SESSION['peg_moved'] ?? null;
    unset($_SESSION['peg_moved']);
    return is_array($moved) && $moved['sale_id'] === $saleId ? $moved['from'] : null;
}
