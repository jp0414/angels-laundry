<?php
// Payments and refunds: reading the payment boxes, the rules every payment follows, and writing the row.
//
// The payment array, used everywhere a payment is passed around (amounts in centavos):
//   ['paid_by' => 'both', 'or_number' => '0033', 'cash' => 20000, 'gcash' => 24000, 'gcash_ref' => '5551234', 'paid_at' => null, 'due' => 44000]
// paid_by is how staff said it was paid: 'cash' or 'gcash', the whole amount due in that method,
// with the amounts null until check_payment() fills them in; or 'both', the two amounts as typed. A payment made in
// code may leave paid_by out and give the amounts. A null paid_at means "now". A set one is the real time of a
// payment taken on paper during an outage. due is the amount due the page showed, which a Cash or GCash pick must match.
const PAID_BY = ['cash', 'gcash', 'both'];

// Reads a payment from the form: paid_by, or_number, the cash and gcash boxes (only for Cash + GCash), gcash_ref,
// due (the amount due the page showed) and the outage pair late / paid_at. A blank amount is 0, text is trimmed, and
// a value that isn't text (a forged list) counts as blank. Pages that ask for the outage time elsewhere pass only the
// money boxes, so paid_at stays null.
function payment_from_form(array $form, DateTimeImmutable $now): array
{
    $text = fn (string $key): string => is_string($form[$key] ?? null) ? trim($form[$key]) : '';
    $amount = function (string $key, string $label) use ($text): int {
        if ($text($key) === '') {
            return 0;
        }
        $centavos = parse_money($text($key));
        if ($centavos === null) {
            throw new InvalidArgumentException("Enter the $label amount in pesos, like 150 or 150.50.");
        }
        return $centavos;
    };

    $paidBy = $text('paid_by');
    if (!in_array($paidBy, PAID_BY, true)) {
        throw new InvalidArgumentException('Choose Cash, GCash or Cash + GCash.');
    }
    // The boxes are read top to bottom, so the first problem on the form is the one reported. Paid all by cash or
    // all by GCash, the amount boxes are hidden and not read: whatever is left in them means nothing.
    $orNumber = $text('or_number');
    $cash = $paidBy === 'both' ? $amount('cash', 'cash') : null;
    $gcash = $paidBy === 'both' ? $amount('gcash', 'GCash') : null;
    $gcashRef = $text('gcash_ref');
    $paidAt = null;
    if ($text('late') === '1') {
        $paidAt = parse_local_time($text('paid_at'));
        if ($paidAt === null) {
            throw new InvalidArgumentException('Enter the date and time the payment was taken.');
        }
    }
    return ['paid_by' => $paidBy, 'or_number' => $orNumber, 'cash' => $cash, 'gcash' => $gcash, 'gcash_ref' => $gcashRef, 'paid_at' => $paidAt, 'due' => (int) $text('due')];
}

// The rules for money changing hands ($kind is 'payment' or 'refund'), and the payment as it is saved: paid all by
// cash or all by GCash, that amount is the whole of $due. Then: a payment carries the OR number from the paper form;
// paid all one way, the page showed $due (nothing typed says how much, and another phone may have changed the order
// since the page opened: staff collected what they saw); cash plus GCash is exactly the amount due (there is no
// partial payment); a GCash part has its reference number; and an outage time can't be in the future. Callers save
// the payment this returns.
function check_payment(array $p, int $due, string $kind, DateTimeImmutable $now): array
{
    [$p['cash'], $p['gcash']] = match ($p['paid_by'] ?? 'both') {
        'cash' => [$due, 0],
        'gcash' => [0, $due],
        default => [$p['cash'], $p['gcash']],
    };
    if ($kind === 'payment' && $p['or_number'] === '') {
        throw new InvalidArgumentException('Enter the OR number.');
    }
    if (($p['paid_by'] ?? 'both') !== 'both' && ($p['due'] ?? null) !== $due) {
        throw new InvalidArgumentException('The amount changed to ' . peso($due) . ' since this page opened. Check it with the customer.');
    }
    if ($p['cash'] + $p['gcash'] !== $due) {
        throw new InvalidArgumentException('Cash plus GCash must equal ' . peso($due) . '.');
    }
    if ($p['gcash'] > 0 && $p['gcash_ref'] === '') {
        throw new InvalidArgumentException('Enter the GCash reference number.');
    }
    if ($p['paid_at'] !== null && $p['paid_at'] > $now) {
        throw new InvalidArgumentException("The payment time can't be in the future.");
    }
    return $p;
}

// Writes one payment or refund, linked to the revision it pays for, and returns its payment_id.
// paid_at is the real time; entered_at is when staff typed it in. They differ only for an outage payment,
// which is flagged entered_late. A blank OR number is stored as NULL, and so is a GCash reference
// when there's no GCash part (a reference left in the box after the GCash amount was cleared means nothing).
function insert_payment(PDO $db, int $revisionId, int $staffId, string $kind, array $p, DateTimeImmutable $now): int
{
    $db->prepare('INSERT INTO Payments (revision_id, staff_id, payment_kind, or_number, cash_amount, gcash_amount,
            gcash_reference, paid_at, entered_at, entered_late) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([
            $revisionId,
            $staffId,
            $kind,
            $p['or_number'] === '' ? null : $p['or_number'],
            to_decimal($p['cash']),
            to_decimal($p['gcash']),
            $p['gcash'] > 0 && $p['gcash_ref'] !== '' ? $p['gcash_ref'] : null,
            db_time($p['paid_at'] ?? $now),
            db_time($now),
            (int) ($p['paid_at'] !== null),
        ]);
    return (int) $db->lastInsertId();
}

// Records the payment for an unpaid order and returns its payment_id. It pays the current total in
// full (there is no partial payment), linked to the current revision, the one with the highest revision_no.
// A payment taken on paper during an outage keeps its real time, which can't be before drop-off; the drop-off's own
// minute counts, and a time in it goes on record at drop-off.
function record_payment(PDO $db, int $staffId, int $saleId, array $p, DateTimeImmutable $now): int
{
    return in_transaction($db, function () use ($db, $staffId, $saleId, $p, $now): int {
        $sale = load_sale($db, $saleId, $now) ?? throw new InvalidArgumentException('Order not found.');
        assert_unpaid($sale);
        $p = check_payment($p, $sale['total'], 'payment', $now);
        // Compared to the minute: staff type whole minutes, and a drop-off taken in the app keeps its seconds.
        if ($p['paid_at'] !== null) {
            if (substr(db_time($p['paid_at']), 0, 16) < substr($sale['received_at'], 0, 16)) {
                throw new InvalidArgumentException("The payment time can't be before drop-off (" . fmt_time($sale['received_at']) . ').');
            }
            $p['paid_at'] = max($p['paid_at'], new DateTimeImmutable($sale['received_at'], new DateTimeZone('Asia/Manila')));
        }
        $current = $sale['revisions'][array_key_last($sale['revisions'])];
        return insert_payment($db, $current['revision_id'], $staffId, 'payment', $p, $now);
    });
}

// Refuses a payment for a sale that was cancelled or voided, or that is already paid. staff/pay.php asks it too, so
// the page says why there is nothing to pay instead of showing the boxes.
function assert_unpaid(array $sale): void
{
    assert_active($sale);
    if ($sale['payment_status'] !== 'Unpaid') {
        throw new InvalidArgumentException('This order is already paid.');
    }
}

// --------------------------------------------------------------------------------- Changing a paid sale

// Refuses a correction or a void of a sale that was cancelled, voided or isn't paid ($what: 'corrected' or 'voided').
// An unpaid order is edited or cancelled instead.
function assert_paid_sale(array $sale, string $what): void
{
    assert_active($sale);
    if ($sale['payment_status'] !== 'Paid') {
        throw new InvalidArgumentException("Only a paid order can be $what.");
    }
}

// Corrects a paid sale, full-service or self-service: a `correct` revision with the full new set of
// lines, and, when the total changed, the money for the difference in the same step, linked to that revision: a
// payment with its OR number when the customer owes more, a refund when they paid too much. So the sale stays
// Paid. A line the sale already has keeps the price it was charged; an item added now takes today's price.
// $settlement is a payment array, or null when nothing was entered; it is ignored when the total is the same.
function correct_order(PDO $db, int $staffId, int $saleId, array $quantities, string $reason, ?array $settlement, DateTimeImmutable $now): void
{
    in_transaction($db, function () use ($db, $staffId, $saleId, $quantities, $reason, $settlement, $now): void {
        $sale = load_sale($db, $saleId, $now) ?? throw new InvalidArgumentException('Order not found.');
        assert_paid_sale($sale, 'corrected');
        $reason = change_reason($reason, 'Enter the reason for the correction.');
        $isOrder = $sale['type'] === 'full-service';
        $lines = priced_lines($db, $sale['type'], $quantities, array_column($sale['items'], 'unit_price', 'item_id'));
        if (array_column($lines, 'quantity', 'item_id') == array_column($sale['items'], 'quantity', 'item_id')) {
            throw new InvalidArgumentException('Nothing changed.');
        }
        // The same rules as recording the sale: an order needs a service, a sale an item, and either a total.
        if ($isOrder && !in_array('service', array_column($lines, 'item_kind'), true)) {
            throw new InvalidArgumentException('Pick at least one service.');
        }
        if (!$isOrder && $lines === []) {
            throw new InvalidArgumentException('Pick at least one item.');
        }
        if (array_sum(array_column($lines, 'line_total')) <= 0) {
            throw new InvalidArgumentException($isOrder ? 'The order total must be more than ₱0.' : 'The sale total must be more than ₱0.');
        }

        // The difference between the new total and what the customer has paid so far.
        $difference = array_sum(array_column($lines, 'line_total')) - $sale['net_paid'];
        $kind = $difference > 0 ? 'payment' : 'refund';
        if ($difference !== 0) {
            if ($settlement === null) {
                throw new InvalidArgumentException($kind === 'payment'
                    ? 'Record the added payment of ' . peso($difference) . '.'
                    : 'Record the refund of ' . peso(-$difference) . '.');
            }
            $settlement = check_payment($settlement, abs($difference), $kind, $now);
        }
        $revisionId = insert_revision($db, $saleId, $staffId, next_revision_no($sale), 'correct', $now, $reason, $lines);
        if ($difference !== 0) {
            insert_payment($db, $revisionId, $staffId, $kind, $settlement, $now);
        }
    });
}

// Voids a paid sale: a `void` revision with no lines, and a refund of everything paid, split between
// cash and GCash as staff hand it back (the page starts from how it was paid). The sale then reads Refunded.
function void_order(PDO $db, int $staffId, int $saleId, string $reason, array $refund, DateTimeImmutable $now): void
{
    in_transaction($db, function () use ($db, $staffId, $saleId, $reason, $refund, $now): void {
        $sale = load_sale($db, $saleId, $now) ?? throw new InvalidArgumentException('Order not found.');
        assert_paid_sale($sale, 'voided');
        $reason = change_reason($reason, 'Enter the reason for voiding.');
        $refund = check_payment($refund, $sale['net_paid'], 'refund', $now);
        $revisionId = insert_revision($db, $saleId, $staffId, next_revision_no($sale), 'void', $now, $reason, []);
        insert_payment($db, $revisionId, $staffId, 'refund', $refund, $now);
    });
}
