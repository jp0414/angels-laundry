<?php
// Sales and full-service orders: reading a sale with everything that happened to it, and the values worked
// out from those rows. Nothing here is stored twice: a sale's total, payment status and current
// status are always computed from its revisions, payments and status rows.

// --------------------------------------------------------------------------------- Reading sales

// Loads the given sales, in the order given, as [sale_id => sale]. Unknown ids are left out.
// One query per table, whatever the number of sales, so a list of 50 orders still costs 5 queries.
function load_sales(PDO $db, array $saleIds, DateTimeImmutable $now): array
{
    $ids = array_values(array_unique(array_map('intval', $saleIds)));
    if ($ids === []) {
        return [];
    }
    $in = implode(',', array_fill(0, count($ids), '?'));

    // 1. The sale, its order (full-service only) and its customer.
    $q = $db->prepare("SELECT s.sale_id, s.received_at, s.entered_at, s.entered_late, s.paper_order_or,
            f.sale_id AS order_sale_id, f.customer_id, f.order_code, f.promised_ready_at,
            c.account_no, c.customer_name, c.contact_no
        FROM Sales s
        LEFT JOIN FullServiceOrders f ON f.sale_id = s.sale_id
        LEFT JOIN Customers c ON c.customer_id = f.customer_id
        WHERE s.sale_id IN ($in)");
    $q->execute($ids);
    $sales = [];
    foreach ($q->fetchAll() as $row) {
        $isOrder = $row['order_sale_id'] !== null;
        $sales[(int) $row['sale_id']] = [
            'sale_id' => (int) $row['sale_id'],
            'type' => $isOrder ? 'full-service' : 'self-service',
            'received_at' => $row['received_at'],
            'entered_at' => $row['entered_at'],
            'entered_late' => (bool) $row['entered_late'],
            'paper_order_or' => $row['paper_order_or'],
            'order_code' => $row['order_code'],
            'promised_ready_at' => $row['promised_ready_at'],
            'customer' => $row['customer_id'] === null ? null : customer_row($row),
            'customer_deleted' => $isOrder && $row['customer_id'] === null,
            'revisions' => [],
            'payments' => [],
            'statuses' => [],
        ];
    }

    // 2. Revisions, oldest first, each with the items it charged (filled in by step 3).
    $q = $db->prepare("SELECT r.revision_id, r.sale_id, r.revision_no, r.action, r.effective_at, r.reason, a.username
        FROM SaleRevisions r JOIN StaffAccounts a ON a.staff_id = r.staff_id
        WHERE r.sale_id IN ($in) ORDER BY r.sale_id, r.revision_no");
    $q->execute($ids);
    $revisionSale = []; // revision_id => sale_id
    foreach ($q->fetchAll() as $row) {
        $saleId = (int) $row['sale_id'];
        $revisionId = (int) $row['revision_id'];
        $revisionSale[$revisionId] = $saleId;
        $sales[$saleId]['revisions'][$revisionId] = [
            'revision_id' => $revisionId,
            'revision_no' => (int) $row['revision_no'],
            'action' => $row['action'],
            'effective_at' => $row['effective_at'],
            'reason' => $row['reason'],
            'staff' => $row['username'],
            'total' => 0,
            'items' => [],
        ];
    }

    // 3. The items of those revisions, in price-list order, at the price actually charged.
    $q = $db->prepare("SELECT i.revision_id, i.item_id, i.quantity, i.unit_price_charged, p.item_name, p.item_kind
        FROM SaleItems i JOIN SaleRevisions r ON r.revision_id = i.revision_id JOIN PriceList p ON p.item_id = i.item_id
        WHERE r.sale_id IN ($in) ORDER BY i.revision_id, p.item_kind = 'extra', p.item_id");
    $q->execute($ids);
    foreach ($q->fetchAll() as $row) {
        $revisionId = (int) $row['revision_id'];
        $quantity = (int) $row['quantity'];
        $price = to_centavos($row['unit_price_charged']);
        $revision = &$sales[$revisionSale[$revisionId]]['revisions'][$revisionId];
        $revision['items'][] = [
            'item_id' => (int) $row['item_id'],
            'item_name' => $row['item_name'],
            'item_kind' => $row['item_kind'],
            'quantity' => $quantity,
            'unit_price' => $price,
            'line_total' => $quantity * $price,
        ];
        $revision['total'] += $quantity * $price;
        unset($revision);
    }

    // 4. Payments and refunds, in the order they were taken.
    $q = $db->prepare("SELECT p.payment_id, p.revision_id, r.sale_id, p.payment_kind, p.or_number, p.cash_amount, p.gcash_amount,
            p.gcash_reference, p.paid_at, p.entered_at, p.entered_late, a.username
        FROM Payments p JOIN SaleRevisions r ON r.revision_id = p.revision_id JOIN StaffAccounts a ON a.staff_id = p.staff_id
        WHERE r.sale_id IN ($in) ORDER BY p.paid_at, p.payment_id");
    $q->execute($ids);
    foreach ($q->fetchAll() as $row) {
        $cash = to_centavos($row['cash_amount']);
        $gcash = to_centavos($row['gcash_amount']);
        $sales[(int) $row['sale_id']]['payments'][] = [
            'payment_id' => (int) $row['payment_id'],
            'revision_id' => (int) $row['revision_id'],
            'kind' => $row['payment_kind'],
            'or_number' => $row['or_number'],
            'cash' => $cash,
            'gcash' => $gcash,
            'amount' => $cash + $gcash,
            'gcash_reference' => $row['gcash_reference'],
            'paid_at' => $row['paid_at'],
            'entered_at' => $row['entered_at'],
            'entered_late' => (bool) $row['entered_late'],
            'staff' => $row['username'],
        ];
    }

    // 5. Status changes (full-service only), in the order they happened.
    $q = $db->prepare("SELECT h.sale_id, h.status, h.changed_at, h.entered_at, a.username
        FROM OrderStatusHistory h JOIN StaffAccounts a ON a.staff_id = h.staff_id
        WHERE h.sale_id IN ($in) ORDER BY h.changed_at, h.status_id");
    $q->execute($ids);
    foreach ($q->fetchAll() as $row) {
        $sales[(int) $row['sale_id']]['statuses'][] = [
            'status' => $row['status'],
            'changed_at' => $row['changed_at'],
            'entered_at' => $row['entered_at'],
            'staff' => $row['username'],
        ];
    }

    $result = [];
    foreach ($ids as $id) {
        if (isset($sales[$id])) {
            $sales[$id]['revisions'] = array_values($sales[$id]['revisions']);
            $result[$id] = derive_sale($sales[$id], $now);
        }
    }
    return $result;
}

// One sale with its revisions, lines, payments and status history (see load_sales()), or null if there is none.
function load_sale(PDO $db, int $saleId, DateTimeImmutable $now): ?array
{
    return load_sales($db, [$saleId], $now)[$saleId] ?? null;
}

// What makes a full-service order (alias f) "not yet claimed": no cancel or void, and no Claimed row.
const OPEN_ORDER = "NOT EXISTS (SELECT 1 FROM SaleRevisions r WHERE r.sale_id = f.sale_id AND r.action IN ('cancel', 'void'))
          AND NOT EXISTS (SELECT 1 FROM OrderStatusHistory h WHERE h.sale_id = f.sale_id AND h.status = 'Claimed')";

// Full-service orders not yet claimed, oldest drop-off first.
function open_order_ids(PDO $db): array
{
    return array_map('intval', $db->query("SELECT f.sale_id
        FROM FullServiceOrders f JOIN Sales s ON s.sale_id = f.sale_id
        WHERE " . OPEN_ORDER . "
        ORDER BY s.received_at, f.sale_id")->fetchAll(PDO::FETCH_COLUMN));
}

// The orders not yet claimed, worked out, oldest drop-off first: the staff home list.
function open_orders(PDO $db, DateTimeImmutable $now): array
{
    return array_values(load_sales($db, open_order_ids($db), $now));
}

// A search typed loosely, as ['contact' => '09171234567' or null, 'code' => '29-07' or null, 'name' => 'liza
// Manalo' or null], exactly one of them set. A query with a letter in it is a name, its spaces trimmed and each run
// of them made one, capitals kept. Any other is a contact number ("0917 123 4567"), or else an order code ("2907",
// "29-7").
function order_query(string $query): array
{
    if (preg_match('/\p{L}/u', $query) === 1) {
        return ['contact' => null, 'code' => null, 'name' => trim(preg_replace('/\s+/u', ' ', $query))];
    }
    $contact = normalize_contact($query);
    $code = $contact === null ? normalize_order_code($query) : null;
    if ($contact === null && $code === null) {
        throw new InvalidArgumentException('Type a name, contact number or order code.');
    }
    return ['contact' => $contact, 'code' => $code, 'name' => null];
}

// The SQL condition that every word of $name is in the customer's name, in any order: one LIKE per word, joined by
// AND. Each word goes onto $params as %word%, its !, % and _ escaped by !, so they match as typed. The column's
// collation (utf8mb4_general_ci) ignores capitals and accents, so "pena" finds Peña. Both searches use it, so the
// Orders tab and the order history find the same people.
function name_match_sql(string $name, array &$params): string
{
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    if ($words === false || $words === []) {
        throw new InvalidArgumentException('Type a name, contact number or order code.');
    }
    $likes = [];
    foreach ($words as $word) {
        $likes[] = "c.customer_name LIKE ? ESCAPE '!'";
        $params[] = '%' . strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }
    return '(' . implode(' AND ', $likes) . ')';
}

// What a search looked for, as staff read it: "0918 111 2222", "code 08-02" or 'name "liza MANALO"'. Call it after
// the search ran; it throws as order_query() does.
function describe_order_query(string $query): string
{
    ['contact' => $contact, 'code' => $code, 'name' => $name] = order_query($query);
    if ($name !== null) {
        return 'name "' . $name . '"';
    }
    return $contact !== null ? format_contact($contact) : 'code ' . $code;
}

// The open orders staff searched for: a name gives the orders of every customer it matches, a contact number that
// customer's orders, an order code the orders that hold it.
function search_open_orders(PDO $db, string $query, DateTimeImmutable $now): array
{
    ['contact' => $contact, 'code' => $code, 'name' => $name] = order_query($query);
    if ($name !== null) {
        $params = [];
        $q = $db->prepare('SELECT c.customer_id FROM Customers c WHERE ' . name_match_sql($name, $params));
        $q->execute($params);
        $matched = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
        return array_values(array_filter(open_orders($db, $now),
            fn (array $sale): bool => in_array($sale['customer']['customer_id'] ?? null, $matched, true)));
    }
    return array_values(array_filter(open_orders($db, $now), fn (array $sale): bool => $contact !== null
        ? ($sale['customer']['contact_no'] ?? null) === $contact
        : $sale['order_code'] === $code));
}

// --------------------------------------------------------------------------------- Order history

const HISTORY_PAGE_SIZE = 30;

// The order history: full-service orders that are claimed, cancelled or voided, and every self-service
// sale, the most recently closed first. A sale closes when it is claimed, cancelled or voided; a self-service sale
// when it is made. Filters, each optional:
//   q    a name, contact number or order code, read as order_query() reads it;
//   date a drop-off day, Y-m-d ('Pick a date.' otherwise);
//   kind 'orders' or 'self-service', one tab of the page (since 2026-12-10); anything else, both;
//   page 1-based, 30 to a page; a page past the end gives the last one.
// Returns ['rows' => the page's sales, worked out, 'total' => how many were found, 'page' => this page,
// 'pages' => how many pages]. Only the page's sales are loaded, so a year of sales costs the same as a day.
function order_history(PDO $db, array $filters, DateTimeImmutable $now): array
{
    $params = [];
    $from = history_from($filters, $params);

    $count = $db->prepare("SELECT COUNT(*) $from");
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / HISTORY_PAGE_SIZE));
    $page = min($pages, filter_var($filters['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1);

    // When each sale closed, the way derive_sale() works it out: the Claimed row wins over a later void.
    $closedAt = "CASE WHEN f.sale_id IS NULL THEN s.received_at ELSE COALESCE(
            (SELECT MIN(h.changed_at) FROM OrderStatusHistory h WHERE h.sale_id = s.sale_id AND h.status = 'Claimed'),
            (SELECT r.effective_at FROM SaleRevisions r WHERE r.sale_id = s.sale_id AND r.action IN ('cancel', 'void')
                ORDER BY r.revision_no DESC LIMIT 1)) END";
    $q = $db->prepare("SELECT s.sale_id $from ORDER BY $closedAt DESC, s.sale_id DESC
        LIMIT " . HISTORY_PAGE_SIZE . ' OFFSET ' . (($page - 1) * HISTORY_PAGE_SIZE));
    $q->execute($params);
    $rows = load_sales($db, $q->fetchAll(PDO::FETCH_COLUMN), $now);
    return ['rows' => array_values($rows), 'total' => $total, 'page' => $page, 'pages' => $pages];
}

// The FROM and WHERE of the order history, narrowed by the filters order_history() reads (its page aside), their
// values put on $params. A search is read before the day, so a bad one is the error shown.
function history_from(array $filters, array &$params): string
{
    $where = ['(f.sale_id IS NULL OR NOT (' . OPEN_ORDER . '))'];
    $typed = trim((string) ($filters['q'] ?? ''));
    if ($typed !== '') {
        ['contact' => $contact, 'code' => $code, 'name' => $name] = order_query($typed);
        if ($name !== null) {
            $where[] = name_match_sql($name, $params);
        } else {
            $where[] = $contact !== null ? 'c.contact_no = ?' : 'f.order_code = ?';
            $params[] = $contact ?? $code;
        }
    }
    $date = trim((string) ($filters['date'] ?? ''));
    if ($date !== '') {
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Manila'));
        if ($day === false || $day->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Pick a date.');
        }
        $where[] = 's.received_at >= ? AND s.received_at < ?';
        array_push($params, db_time($day), db_time($day->modify('+1 day')));
    }
    $kind = $filters['kind'] ?? '';
    if ($kind === 'orders' || $kind === 'self-service') {
        $where[] = $kind === 'orders' ? 'f.sale_id IS NOT NULL' : 'f.sale_id IS NULL';
    }
    return 'FROM Sales s LEFT JOIN FullServiceOrders f ON f.sale_id = s.sale_id LEFT JOIN Customers c ON c.customer_id = f.customer_id
        WHERE ' . implode(' AND ', $where);
}

// What each tab of the order history holds (since 2026-12-10), for a day (Y-m-d) or, with '', all
// days: ['orders' => the closed full-service orders, 'self-service' => the self-service sales]. A bad day throws as
// order_history() does.
function history_counts(PDO $db, string $date): array
{
    $params = [];
    $q = $db->prepare('SELECT COUNT(f.sale_id), COUNT(*) - COUNT(f.sale_id) ' . history_from(['date' => $date], $params));
    $q->execute($params);
    [$orders, $sales] = $q->fetch(PDO::FETCH_NUM);
    return ['orders' => (int) $orders, 'self-service' => (int) $sales];
}

// --------------------------------------------------------------------------------- A customer's orders

// What a signed-in customer sees: 'active', their orders not yet claimed, the newest drop-off first; and
// 'history', their claimed and voided orders, the most recently closed first. Cancelled orders never show, as the
// SRS says.
function customer_orders(PDO $db, int $customerId, DateTimeImmutable $now): array
{
    $q = $db->prepare('SELECT sale_id FROM FullServiceOrders WHERE customer_id = ?');
    $q->execute([$customerId]);
    $sales = load_sales($db, $q->fetchAll(PDO::FETCH_COLUMN), $now);
    $active = array_values(array_filter($sales, fn (array $sale): bool => $sale['is_open']));
    $history = array_values(array_filter($sales, fn (array $sale): bool => !$sale['is_open'] && $sale['state'] !== 'cancelled'));
    usort($active, fn (array $x, array $y): int => [$y['received_at'], $y['sale_id']] <=> [$x['received_at'], $x['sale_id']]);
    usort($history, fn (array $x, array $y): int => [$y['closed_at'], $y['sale_id']] <=> [$x['closed_at'], $x['sale_id']]);
    return ['active' => $active, 'history' => $history];
}

// One of this customer's full-service orders, for their e-receipt, or null. Someone else's order, a self-service
// sale, their own cancelled order and an id that doesn't exist all give null, so they look the same.
function customer_sale(PDO $db, int $customerId, int $saleId, DateTimeImmutable $now): ?array
{
    $sale = load_sale($db, $saleId, $now);
    if ($sale === null || $sale['type'] !== 'full-service' || $sale['state'] === 'cancelled'
        || ($sale['customer']['customer_id'] ?? null) !== $customerId) {
        return null;
    }
    return $sale;
}

// The numbers over the staff home list: open orders per status, the overdue ones, and what is still owed
// on the unpaid ones.
function open_orders_summary(array $orders): array
{
    $counts = ['In Progress' => 0, 'Ready for Pickup' => 0, 'Unclaimed' => 0];
    $overdue = 0;
    $stillOwed = 0;
    $unpaid = 0;
    foreach ($orders as $order) {
        if (isset($counts[$order['status']])) {
            $counts[$order['status']]++;
        }
        if ($order['is_overdue']) {
            $overdue++;
        }
        if ($order['payment_status'] === 'Unpaid') {
            $unpaid++;
            $stillOwed += max(0, $order['total'] - $order['net_paid']);
        }
    }
    return ['counts' => $counts, 'overdue' => $overdue, 'still_owed' => $stillOwed, 'unpaid_count' => $unpaid];
}

// The orders not yet claimed, grouped as the tabs of the staff home and the owner's Not yet claimed show them
// (since 2026-12-10), each group in the order its work comes up:
//   In Progress       every order in progress, overdue ones included: the soonest promised first, so the overdue
//                     ones lead, the longest overdue at the top; those with no promised time last;
//   Ready for Pickup  waiting the longest first;
//   Overdue           in progress past the promised ready time, a shortcut to them: the longest overdue first;
//   Unclaimed         unclaimed the longest first.
// Every group is there, empty or not, in that order. An overdue order is in both In Progress and Overdue, so the
// counts add up to more than the whole list; every other order is in one group. Ties keep drop-off order.
function group_open_orders(array $orders): array
{
    $groups = ['In Progress' => [], 'Ready for Pickup' => [], 'Overdue' => [], 'Unclaimed' => []];
    foreach ($orders as $order) {
        $groups[$order['status']][] = $order;
        if ($order['is_overdue']) {
            $groups['Overdue'][] = $order;
        }
    }
    $byPromise = fn (array $x, array $y): int => [$x['promised_ready_at'] === null, $x['promised_ready_at'], $x['received_at'], $x['sale_id']]
        <=> [$y['promised_ready_at'] === null, $y['promised_ready_at'], $y['received_at'], $y['sale_id']];
    $bySince = fn (array $x, array $y): int => [$x['status_at'], $x['received_at'], $x['sale_id']] <=> [$y['status_at'], $y['received_at'], $y['sale_id']];
    usort($groups['In Progress'], $byPromise);
    usort($groups['Ready for Pickup'], $bySince);
    usort($groups['Overdue'], $byPromise);
    usort($groups['Unclaimed'], $bySince);
    return $groups;
}

// How many of a customer's orders are not yet claimed, for the customer lookup on Order Entry.
function open_order_count(PDO $db, int $customerId): int
{
    $q = $db->prepare("SELECT COUNT(*) FROM FullServiceOrders f WHERE f.customer_id = ? AND " . OPEN_ORDER);
    $q->execute([$customerId]);
    return (int) $q->fetchColumn();
}

// Refuses work on a sale that was cancelled or voided.
function assert_active(array $sale): void
{
    if ($sale['state'] === 'cancelled') {
        throw new InvalidArgumentException('This order was cancelled.');
    }
    if ($sale['state'] === 'voided') {
        throw new InvalidArgumentException('This order was voided.');
    }
}

// Refuses work on a sale with no status left to change: cancelled or voided, self-service, or already claimed.
function assert_open(array $sale): void
{
    assert_active($sale);
    if ($sale['type'] !== 'full-service') {
        throw new InvalidArgumentException('Self-service sales have no status.');
    }
    if ($sale['status'] === 'Claimed') {
        throw new InvalidArgumentException('This order was already claimed.');
    }
}

// How a sale is named on screens: its order code, or "Self-service #12".
function sale_label(array $sale): string
{
    return $sale['order_code'] ?? 'Self-service #' . $sale['sale_id'];
}

// --------------------------------------------------------------------------------- Derived values

// Adds the values worked out from a sale's rows to the sale array:
// state, items, total, booked_total, net_paid, paid_cash, paid_gcash, payment_status, status, status_at,
// claimed_at, is_open, is_overdue, ready_days, closed_at and ended_at (when it was cancelled or voided, or null).
function derive_sale(array $sale, DateTimeImmutable $now): array
{
    // The latest revision with one of these actions, or null.
    $latest = function (array $actions) use ($sale): ?array {
        $found = null;
        foreach ($sale['revisions'] as $r) {
            if (in_array($r['action'], $actions, true) && ($found === null || $r['revision_no'] > $found['revision_no'])) {
                $found = $r;
            }
        }
        return $found;
    };

    // What the sale charges now: the latest create, edit or correct. A cancel or void keeps those items.
    $current = $latest(['create', 'edit', 'correct']);
    $booked = $latest(['create', 'edit']); // reports count the booked total; a paid correction counts on its own day
    $ended = $latest(['cancel', 'void']);
    $state = match ($ended['action'] ?? null) {
        'cancel' => 'cancelled',
        'void' => 'voided',
        default => 'active',
    };
    $total = $current['total'] ?? 0;

    // Money in minus money out, overall and for each method.
    $paidCash = 0;
    $paidGcash = 0;
    foreach ($sale['payments'] as $p) {
        $sign = $p['kind'] === 'refund' ? -1 : 1;
        $paidCash += $sign * $p['cash'];
        $paidGcash += $sign * $p['gcash'];
    }
    $netPaid = $paidCash + $paidGcash;
    $paymentStatus = $state === 'voided' ? 'Refunded' : ($netPaid > 0 && $netPaid === $total ? 'Paid' : 'Unpaid');

    // The current status: a Claimed row always wins (a release entered late can carry an earlier time);
    // otherwise the latest row, where rows with the same time keep the order they were written in.
    $isOrder = $sale['type'] === 'full-service';
    $claimed = null;
    $last = null;
    foreach ($sale['statuses'] as $row) {
        if ($row['status'] === 'Claimed') {
            $claimed ??= $row;
        }
        if ($last === null || $row['changed_at'] >= $last['changed_at']) {
            $last = $row;
        }
    }
    $statusRow = $isOrder ? ($claimed ?? $last) : null;
    $status = $statusRow['status'] ?? null;
    $statusAt = $statusRow['changed_at'] ?? null;
    $claimedAt = $isOrder ? ($claimed['changed_at'] ?? null) : null;

    $isOpen = $isOrder && $state === 'active' && $status !== 'Claimed';
    $isOverdue = $isOpen && $status === 'In Progress'
        && $sale['promised_ready_at'] !== null && $sale['promised_ready_at'] < db_time($now);
    $readyDays = $isOpen && $status === 'Ready for Pickup'
        ? (new DateTimeImmutable($statusAt, new DateTimeZone('Asia/Manila')))->diff($now)->days
        : null;

    if (!$isOrder) {
        $closedAt = $sale['received_at'];
    } elseif ($claimedAt !== null) {
        $closedAt = $claimedAt;
    } else {
        $closedAt = $ended['effective_at'] ?? null;
    }

    return array_merge($sale, [
        'state' => $state,
        'items' => $current['items'] ?? [],
        'total' => $total,
        'booked_total' => $booked['total'] ?? 0,
        'net_paid' => $netPaid,
        'paid_cash' => $paidCash,
        'paid_gcash' => $paidGcash,
        'payment_status' => $paymentStatus,
        'status' => $status,
        'status_at' => $statusAt,
        'claimed_at' => $claimedAt,
        'is_open' => $isOpen,
        'is_overdue' => $isOverdue,
        'ready_days' => $readyDays,
        'closed_at' => $closedAt,
        'ended_at' => $ended['effective_at'] ?? null,
    ]);
}

// --------------------------------------------------------------------------------- Order codes

// A typed order code in its stored form ("29-07"), or null when it can't be one. With a space or a dash,
// the day and the number are as typed ("29 7", "5-3"); without one, the first two digits are the day
// ("2907", "29107"). The day runs 1 to 31 and the number starts at 1.
function normalize_order_code(string $input): ?string
{
    $input = trim($input);
    if (!preg_match('/^([0-9]{1,2})[\s\p{Z}\p{Pd}]+([0-9]{1,3})$/u', $input, $m)
        && !preg_match('/^([0-9]{2})([0-9]{1,3})$/', $input, $m)) {
        return null;
    }
    $day = (int) $m[1];
    $number = (int) $m[2];
    if ($day < 1 || $day > 31 || $number < 1) {
        return null;
    }
    return sprintf('%02d-%02d', $day, $number);
}

// The code for the next order received on that day: the day of the month, then the number after
// the highest one already used by that day's orders (cancelled, voided and claimed ones too), skipping any
// code still held by an order not yet claimed, whatever month it came from.
function next_order_code(PDO $db, DateTimeImmutable $receivedAt): string
{
    $start = $receivedAt->setTimezone(new DateTimeZone('Asia/Manila'))->setTime(0, 0);
    $q = $db->prepare('SELECT f.order_code FROM FullServiceOrders f JOIN Sales s ON s.sale_id = f.sale_id
        WHERE s.received_at >= ? AND s.received_at < ?');
    $q->execute([db_time($start), db_time($start->modify('+1 day'))]);
    $highest = 0;
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $code) {
        $highest = max($highest, (int) substr($code, strpos($code, '-') + 1));
    }

    $held = array_flip(open_order_codes($db));
    $day = (int) $start->format('j');
    $number = $highest + 1;
    while (isset($held[sprintf('%02d-%02d', $day, $number)])) {
        $number++;
    }
    return sprintf('%02d-%02d', $day, $number);
}

// The codes of the orders not yet claimed: on a basket slip, each still points at one basket.
function open_order_codes(PDO $db): array
{
    return $db->query('SELECT f.order_code FROM FullServiceOrders f WHERE ' . OPEN_ORDER)->fetchAll(PDO::FETCH_COLUMN);
}

// --------------------------------------------------------------------------------- Items and prices

// The quantity boxes (qty[item_id] => "2") as [item_id => 2]. A blank box or 0 means "not on this order".
function quantities_from_form(array $raw): array
{
    $quantities = [];
    foreach ($raw as $itemId => $typed) {
        $typed = is_string($typed) ? trim($typed) : '';
        if ($typed === '') {
            continue;
        }
        if (!preg_match('/^[0-9]{1,3}$/', $typed)) {
            throw new InvalidArgumentException('Enter a quantity from 1 to 99.');
        }
        if ((int) $typed > 0) {
            $quantities[(int) $itemId] = (int) $typed;
        }
    }
    return $quantities;
}

// Prices the lines of a sale on the server, from PriceList. Whatever totals the browser showed are ignored.
// Returns the lines in price-list order (services, then extras), each with item_id, item_name, item_kind,
// quantity, unit_price and line_total, in centavos. An item already on the order keeps the price it was
// charged ($keepPrices, item_id => centavos), even if its price changed or it was retired since.
function priced_lines(PDO $db, string $saleType, array $quantities, array $keepPrices = []): array
{
    $all = array_column(list_price_items($db), null, 'item_id');
    $offered = array_column(items_for($db, $saleType), null, 'item_id');
    foreach (array_keys($quantities) as $itemId) {
        if (!isset($all[$itemId])) {
            throw new InvalidArgumentException('That item is not on the price list.');
        }
    }

    $lines = [];
    foreach ($all as $itemId => $item) {
        if (!isset($quantities[$itemId])) {
            continue;
        }
        $quantity = $quantities[$itemId];
        if (!is_int($quantity) || $quantity < 1 || $quantity > 99) {
            throw new InvalidArgumentException('Enter a quantity from 1 to 99.');
        }
        if (array_key_exists($itemId, $keepPrices)) {
            $price = $keepPrices[$itemId];
        } elseif (!isset($offered[$itemId])) {
            throw new InvalidArgumentException($item['item_name'] . ' is not offered for this kind of order.');
        } elseif ($offered[$itemId]['price'] === null) {
            throw new InvalidArgumentException($item['item_name'] . ' has no price yet.');
        } else {
            $price = $offered[$itemId]['price'];
        }
        $lines[] = [
            'item_id' => $itemId,
            'item_name' => $item['item_name'],
            'item_kind' => $item['item_kind'],
            'quantity' => $quantity,
            'unit_price' => $price,
            'line_total' => $quantity * $price,
        ];
    }

    // Own supplies: a line priced below 0 (Own detergent, Own fabcon) takes money off a load, so it can't count more
    // than the sale's loads, the sum of its service lines. An order with no service at all gets the callers' "Pick at
    // least one service." instead; a self-service sale needs no service, so its money off is held to its loads here.
    $loads = array_sum(array_map(fn (array $line): int => $line['item_kind'] === 'service' ? $line['quantity'] : 0, $lines));
    foreach ($lines as $line) {
        if (($loads > 0 || $saleType === 'self-service') && $line['unit_price'] < 0 && $line['quantity'] > $loads) {
            throw new InvalidArgumentException($line['item_name'] . " can't be more than the loads on this order ($loads).");
        }
    }
    return $lines;
}

// Writes one revision of a sale and its lines (a cancel or void has none), and returns its revision_id.
function insert_revision(PDO $db, int $saleId, int $staffId, int $revisionNo, string $action, DateTimeImmutable $effectiveAt, ?string $reason, array $lines): int
{
    $db->prepare('INSERT INTO SaleRevisions (sale_id, staff_id, revision_no, action, effective_at, reason) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$saleId, $staffId, $revisionNo, $action, db_time($effectiveAt), $reason]);
    $revisionId = (int) $db->lastInsertId();
    $item = $db->prepare('INSERT INTO SaleItems (revision_id, item_id, quantity, unit_price_charged) VALUES (?, ?, ?, ?)');
    foreach ($lines as $line) {
        $item->execute([$revisionId, $line['item_id'], $line['quantity'], to_decimal($line['unit_price'])]);
    }
    return $revisionId;
}

// --------------------------------------------------------------------------------- Recording an order

// Reads the Order Entry form into an order input:
//   ['contact_no' => '0917 123 4567', 'customer_name' => 'Ana Reyes', 'items' => [item_id => quantity],
//    'promised_ready_at' => null or a time (from ready_day and ready_time: promised_from_form()),
//    'late' => null, or ['received_at' => the real drop-off time, 'paper_or' => '0031'] for an outage order,
//    'payment' => null, or a payment array when "Paid now" is ticked]
// A value that isn't text (a forged list) counts as blank.
function order_input_from_form(array $form, DateTimeImmutable $now): array
{
    $text = fn (string $key): string => is_string($form[$key] ?? null) ? trim($form[$key]) : '';
    $items = quantities_from_form(is_array($form['qty'] ?? null) ? $form['qty'] : []);

    $promised = promised_from_form($text('ready_day'), $text('ready_time'), $now);

    $late = null;
    if ($text('late') === '1') {
        $receivedAt = parse_local_time($text('received_at'));
        if ($receivedAt === null) {
            throw new InvalidArgumentException('Enter the drop-off date and time from the paper receipt.');
        }
        $late = ['received_at' => $receivedAt, 'paper_or' => $text('paper_or')];
    }

    $payment = null;
    if ($text('pay_now') === '1') {
        // Only the money boxes: the form's outage box belongs to the order, and its time to the payment.
        $payment = payment_from_form(array_intersect_key($form, array_flip(['paid_by', 'or_number', 'cash', 'gcash', 'gcash_ref', 'due'])), $now);
    }

    return [
        'contact_no' => $text('contact_no'),
        'customer_name' => $text('customer_name'),
        'items' => $items,
        'promised_ready_at' => $promised,
        'late' => $late,
        'payment' => $payment,
    ];
}

// SECTION III SHOWCASE: records a full-service order and returns its sale_id.
// Everything below runs inside one transaction: if any step refuses the order (a bad number, an item no longer
// on the list, a payment that doesn't add up), nothing at all is saved, not even a new customer's account.
function create_full_service_order(PDO $db, int $staffId, array $input, DateTimeImmutable $now): int
{
    return in_transaction($db, function () use ($db, $staffId, $input, $now): int {
        // Step 1. Check the times. A normal order is received now. An order taken on paper during an
        // outage keeps its real drop-off time and the OR number of its paper receipt.
        $late = $input['late'];
        $receivedAt = $late['received_at'] ?? $now;
        if ($late !== null) {
            if ($receivedAt > $now) {
                throw new InvalidArgumentException("The drop-off time can't be in the future.");
            }
            if (trim($late['paper_or']) === '') {
                throw new InvalidArgumentException('Enter the OR number from the paper receipt.');
            }
        }
        $promised = $input['promised_ready_at'];
        if ($promised !== null && $promised <= $receivedAt) {
            throw new InvalidArgumentException('The promised ready time must be after drop-off.');
        }

        // Step 2. Find the customer by contact number, or create their account on their first order.
        $customer = find_or_create_customer($db, $input['contact_no'], $input['customer_name'])['customer'];

        // Step 3. Price every line from PriceList, right now. The totals the browser showed are never used: an order
        // saved after a price change gets the new price, and an item retired since the form opened is refused.
        $lines = priced_lines($db, 'full-service', $input['items']);
        if (!in_array('service', array_column($lines, 'item_kind'), true)) {
            throw new InvalidArgumentException('Pick at least one service.');
        }

        // Step 4. Add up the total, and check a payment made at drop-off against it.
        $total = array_sum(array_column($lines, 'line_total'));
        if ($total <= 0) {
            throw new InvalidArgumentException('The order total must be more than ₱0.');
        }
        $payment = $input['payment'];
        if ($payment !== null) {
            // A payment taken on paper with an outage order happened at drop-off.
            if ($late !== null && $payment['paid_at'] === null) {
                $payment['paid_at'] = $receivedAt;
            }
            $payment = check_payment($payment, $total, 'payment', $now);
        }

        // Step 5. Give the order its code for the drop-off day, such as 29-07, for the basket slip.
        $code = next_order_code($db, $receivedAt);

        // Step 6. Write the rows: the sale, the order, revision 1 with the price of each line,
        // the first status (In Progress) and, if the customer paid now, the payment.
        $db->prepare('INSERT INTO Sales (received_at, entered_at, entered_late, paper_order_or) VALUES (?, ?, ?, ?)')
            ->execute([db_time($receivedAt), db_time($now), (int) ($late !== null), $late === null ? null : trim($late['paper_or'])]);
        $saleId = (int) $db->lastInsertId();
        $db->prepare('INSERT INTO FullServiceOrders (sale_id, customer_id, order_code, promised_ready_at) VALUES (?, ?, ?, ?)')
            ->execute([$saleId, $customer['customer_id'], $code, $promised === null ? null : db_time($promised)]);
        $revisionId = insert_revision($db, $saleId, $staffId, 1, 'create', $receivedAt, null, $lines);
        $db->prepare('INSERT INTO OrderStatusHistory (sale_id, staff_id, status, changed_at, entered_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$saleId, $staffId, 'In Progress', db_time($receivedAt), db_time($now)]);
        if ($payment !== null) {
            insert_payment($db, $revisionId, $staffId, 'payment', $payment, $now);
        }
        return $saleId;
    });
}

// True for the customer's first order, whose e-receipt shows the account number and how to sign in.
// False for a self-service sale and for an order whose customer was deleted.
function is_first_order(PDO $db, int $saleId): bool
{
    $q = $db->prepare('SELECT f.customer_id,
            (SELECT MIN(f2.sale_id) FROM FullServiceOrders f2 WHERE f2.customer_id = f.customer_id) AS first_sale_id
        FROM FullServiceOrders f WHERE f.sale_id = ?');
    $q->execute([$saleId]);
    $row = $q->fetch();
    return $row !== false && $row['customer_id'] !== null && (int) $row['first_sale_id'] === $saleId;
}

// --------------------------------------------------------------------------------- Self-service sales

// Reads the self-service sale form into a sale input (see create_self_service_sale):
// the quantity boxes, the payment boxes (always there: a self-service sale is paid when it is recorded),
// and, for a sale taken on paper during an outage, its real date and time.
function self_service_input_from_form(array $form, DateTimeImmutable $now): array
{
    $text = fn (string $key): string => is_string($form[$key] ?? null) ? trim($form[$key]) : '';
    $items = quantities_from_form(is_array($form['qty'] ?? null) ? $form['qty'] : []);

    $late = null;
    if ($text('late') === '1') {
        $soldAt = parse_local_time($text('received_at'));
        if ($soldAt === null) {
            throw new InvalidArgumentException('Enter the date and time of the sale from the paper receipt.');
        }
        $late = ['received_at' => $soldAt];
    }

    // Only the money boxes: the outage time belongs to the sale, and the payment takes it from there.
    $payment = payment_from_form(array_intersect_key($form, array_flip(['paid_by', 'or_number', 'cash', 'gcash', 'gcash_ref', 'due'])), $now);
    return ['items' => $items, 'payment' => $payment, 'late' => $late];
}

// Records a self-service sale and returns its sale_id. It has no customer, no code and no status, and it is
// paid in full at the counter. One transaction writes the sale, revision 1 with the price of each line, and the
// payment. A sale taken on paper during an outage keeps its real time on the sale and the payment.
//   $input: ['items' => [item_id => quantity], 'payment' => a payment array, 'late' => null or ['received_at' => time]]
function create_self_service_sale(PDO $db, int $staffId, array $input, DateTimeImmutable $now): int
{
    return in_transaction($db, function () use ($db, $staffId, $input, $now): int {
        // Step 1. The time of the sale: now, or the real time of a sale taken on paper during an outage.
        $late = $input['late'];
        $soldAt = $late['received_at'] ?? $now;
        if ($soldAt > $now) {
            throw new InvalidArgumentException("The sale time can't be in the future.");
        }

        // Step 2. Price every line from the price list, as Order Entry does.
        $lines = priced_lines($db, 'self-service', $input['items']);
        if ($lines === []) {
            throw new InvalidArgumentException('Pick at least one item.');
        }
        $total = array_sum(array_column($lines, 'line_total'));
        if ($total <= 0) {
            throw new InvalidArgumentException('The sale total must be more than ₱0.');
        }

        // Step 3. The payment is part of the sale: OR number, and cash plus GCash equal to the total.
        $payment = $input['payment'];
        if ($payment === null) {
            throw new InvalidArgumentException('Record the payment for this sale.');
        }
        if ($late !== null && $payment['paid_at'] === null) {
            $payment['paid_at'] = $soldAt;
        }
        $payment = check_payment($payment, $total, 'payment', $now);

        // Step 4. Write the rows: the sale, revision 1 with its lines, and the payment.
        $db->prepare('INSERT INTO Sales (received_at, entered_at, entered_late, paper_order_or) VALUES (?, ?, ?, NULL)')
            ->execute([db_time($soldAt), db_time($now), (int) ($late !== null)]);
        $saleId = (int) $db->lastInsertId();
        $revisionId = insert_revision($db, $saleId, $staffId, 1, 'create', $soldAt, null, $lines);
        insert_payment($db, $revisionId, $staffId, 'payment', $payment, $now);
        return $saleId;
    });
}

// --------------------------------------------------------------------------------- Changing an unpaid order

// Refuses an edit or a cancel: the order must be open (not cancelled, voided or claimed) and unpaid. A paid order
// is changed with Correct or void instead, which also settles the money.
function assert_unpaid_order(array $sale): void
{
    assert_open($sale);
    if ($sale['payment_status'] === 'Paid') {
        throw new InvalidArgumentException('This order is paid. Use Correct or void instead.');
    }
}

// The reason typed for a change, trimmed; null when blank and not required. Kept to 500 characters, so the
// record stays readable on the order details.
function change_reason(string $reason, ?string $blankMessage): ?string
{
    $reason = trim($reason);
    if ($reason === '') {
        return $blankMessage === null ? null : throw new InvalidArgumentException($blankMessage);
    }
    if (mb_strlen($reason) > 500) {
        throw new InvalidArgumentException('Keep the reason to 500 characters or fewer.');
    }
    return $reason;
}

// The revision number the next change of a sale gets.
function next_revision_no(array $sale): int
{
    return max(array_column($sale['revisions'], 'revision_no')) + 1;
}

// Replaces the items of an unpaid order (an `edit` revision with the full new set of lines). An item the
// order already has keeps the price it was charged, even if its price changed or the full-service list no longer
// offers it; an item added now takes today's price. The reason is optional.
function edit_order(PDO $db, int $staffId, int $saleId, array $quantities, string $reason, DateTimeImmutable $now): void
{
    in_transaction($db, function () use ($db, $staffId, $saleId, $quantities, $reason, $now): void {
        $sale = load_sale($db, $saleId, $now) ?? throw new InvalidArgumentException('Order not found.');
        assert_unpaid_order($sale);
        $lines = priced_lines($db, 'full-service', $quantities, array_column($sale['items'], 'unit_price', 'item_id'));
        if (array_column($lines, 'quantity', 'item_id') == array_column($sale['items'], 'quantity', 'item_id')) {
            throw new InvalidArgumentException('Nothing changed.');
        }
        if (!in_array('service', array_column($lines, 'item_kind'), true)) {
            throw new InvalidArgumentException('Pick at least one service.');
        }
        if (array_sum(array_column($lines, 'line_total')) <= 0) {
            throw new InvalidArgumentException('The order total must be more than ₱0.');
        }
        insert_revision($db, $saleId, $staffId, next_revision_no($sale), 'edit', $now, change_reason($reason, null), $lines);
    });
}

// Cancels an unpaid order (a `cancel` revision with no lines), which takes it off the open list. The
// reason is required.
function cancel_order(PDO $db, int $staffId, int $saleId, string $reason, DateTimeImmutable $now): void
{
    in_transaction($db, function () use ($db, $staffId, $saleId, $reason, $now): void {
        $sale = load_sale($db, $saleId, $now) ?? throw new InvalidArgumentException('Order not found.');
        assert_unpaid_order($sale);
        insert_revision($db, $saleId, $staffId, next_revision_no($sale), 'cancel', $now, change_reason($reason, 'Enter the reason for cancelling.'), []);
    });
}
