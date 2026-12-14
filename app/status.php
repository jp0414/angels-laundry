<?php
// An order's status and its promised ready time. Staff move an order by hand:
//   In Progress → Ready for Pickup, Ready for Pickup → In Progress (fixing a mistake),
//   In Progress or Ready for Pickup → Unclaimed.
// Claimed comes only from release (release_order() below), and Unclaimed doesn't go back. Every change is a new
// OrderStatusHistory row with the staff member and the time, so the order's history keeps them all.

const STATUSES = ['In Progress', 'Ready for Pickup', 'Unclaimed', 'Claimed'];

// The statuses staff can move an order to from $current, in the order the buttons show them.
function allowed_next_statuses(string $current): array
{
    return match ($current) {
        'In Progress' => ['Ready for Pickup', 'Unclaimed'],
        'Ready for Pickup' => ['In Progress', 'Unclaimed'],
        default => [],
    };
}

// Moves an order not yet claimed to a status allowed_next_statuses() offers, as a new OrderStatusHistory row
// with the staff member and the time. Claimed is refused here: only release_order() sets it.
function change_status(PDO $db, int $staffId, int $saleId, string $newStatus, DateTimeImmutable $now): void
{
    in_transaction($db, function () use ($db, $staffId, $saleId, $newStatus, $now): void {
        $sale = load_sale($db, $saleId, $now) ?? throw new InvalidArgumentException('Order not found.');
        assert_open($sale);
        if ($newStatus === 'Claimed') {
            throw new InvalidArgumentException('Use Release to mark an order Claimed.');
        }
        if (!in_array($newStatus, STATUSES, true)) {
            throw new InvalidArgumentException('Pick a status from the list.');
        }
        if (!in_array($newStatus, allowed_next_statuses($sale['status']), true)) {
            throw new InvalidArgumentException("Can't change an order from {$sale['status']} to $newStatus.");
        }
        $db->prepare('INSERT INTO OrderStatusHistory (sale_id, staff_id, status, changed_at, entered_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$saleId, $staffId, $newStatus, db_time($now), db_time($now)]);
    });
}

// Sets the time the customer was told the order would be ready, or clears it ($at null). Like Order Entry,
// it must be after drop-off.
function set_promised_ready(PDO $db, int $saleId, ?DateTimeImmutable $at, DateTimeImmutable $now): void
{
    $sale = load_sale($db, $saleId, $now) ?? throw new InvalidArgumentException('Order not found.');
    assert_open($sale);
    if ($at !== null && $at <= new DateTimeImmutable($sale['received_at'], new DateTimeZone('Asia/Manila'))) {
        throw new InvalidArgumentException('The promised ready time must be after drop-off.');
    }
    $db->prepare('UPDATE FullServiceOrders SET promised_ready_at = ? WHERE sale_id = ?')
        ->execute([$at === null ? null : db_time($at), $saleId]);
}

// --------------------------------------------------------------------------------- Release

// How the claimant showed the order is theirs. The choice is required but not stored: the ERD
// has no column for it.
const CLAIM_PROOFS = [
    'e-receipt' => 'E-receipt (in the account or a screenshot)',
    'official-receipt' => 'Official receipt',
    'photo' => 'Photo of the e-receipt or official receipt',
    'details' => 'No receipt: gave the contact number, drop-off date and services',
];

// The earliest time a release done on paper can have, and what that time is: the last status change, or the payment
// that paid the order when it came later (a refund doesn't count: the order was paid in full before it). For
// release_order() and the release form's hint.
function release_floor(array $sale): array
{
    $paidAt = array_column(array_filter($sale['payments'], fn (array $p): bool => $p['kind'] === 'payment'), 'paid_at');
    return $paidAt !== [] && max($paidAt) > $sale['status_at'] ? [max($paidAt), 'the payment'] : [$sale['status_at'], 'the last status change'];
}

// Releases an order to its claimant: a Claimed row, after the payment when the order is unpaid.
// $input: ['code' => what staff typed from the basket slip, 'proof' => a CLAIM_PROOFS key,
//          'payment' => a payment array or null, 'released_at' => the real time of a release done on paper, or null].
// The checks run in the form's order: the proof, the code, the payment, then the outage time. An unpaid order's
// payment is written in the same transaction, so a refused release records nothing. A release done on paper
// keeps its real time in changed_at with now in entered_at, and its payment was taken then too. Its time can't be
// before release_floor(): the last status change, or the payment that paid the order (SRS p.8: paid in full before
// release).
function release_order(PDO $db, int $staffId, int $saleId, array $input, DateTimeImmutable $now): void
{
    in_transaction($db, function () use ($db, $staffId, $saleId, $input, $now): void {
        $sale = load_sale($db, $saleId, $now) ?? throw new InvalidArgumentException('Order not found.');
        assert_open($sale);
        if (!is_string($input['proof'] ?? null) || !isset(CLAIM_PROOFS[$input['proof']])) {
            throw new InvalidArgumentException('Choose how the claimant showed the order is theirs.');
        }
        // The code is a typo guard: staff reads it off the basket slip. A different code is a typo or another order's
        // basket, so the message names both codes and claims neither.
        $code = normalize_order_code((string) ($input['code'] ?? ''));
        if ($code === null) {
            throw new InvalidArgumentException('Type the code on the basket slip, like 2907 or 29-07.');
        }
        if ($code !== $sale['order_code']) {
            throw new InvalidArgumentException("You typed $code, but this order is {$sale['order_code']}. Check the code on the basket slip.");
        }

        // Only the money here: the payment's time is the release's, which is checked next as the release's own.
        $payment = null;
        if ($sale['payment_status'] === 'Unpaid') {
            $payment = $input['payment'] ?? throw new InvalidArgumentException('This order is unpaid. Record the payment first.');
            check_payment(['paid_at' => null] + $payment, $sale['total'], 'payment', $now);
        }

        $releasedAt = $input['released_at'] ?? null;
        if ($releasedAt !== null) {
            if ($releasedAt > $now) {
                throw new InvalidArgumentException("The release time can't be in the future.");
            }
            // Staff type whole minutes, and times taken in the app keep their seconds: compared to the minute, then put
            // on record no earlier than what it follows, so the order's history keeps its order.
            [$floor, $what] = release_floor($sale);
            if (substr(db_time($releasedAt), 0, 16) < substr($floor, 0, 16)) {
                throw new InvalidArgumentException("The release time can't be before $what (" . fmt_time($floor) . ').');
            }
            $releasedAt = max($releasedAt, new DateTimeImmutable($floor, new DateTimeZone('Asia/Manila')));
        }

        if ($payment !== null) {
            record_payment($db, $staffId, $saleId, ['paid_at' => $payment['paid_at'] ?? $releasedAt] + $payment, $now);
        }
        $db->prepare('INSERT INTO OrderStatusHistory (sale_id, staff_id, status, changed_at, entered_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$saleId, $staffId, 'Claimed', db_time($releasedAt ?? $now), db_time($now)]);
    });
}

// Reads the release form (staff/release.php): proof, code, the outage pair late / released_at, and the payment
// boxes when the form had them (it shows them only for an unpaid order). The outage time is the release's, so the
// payment gets no time of its own: only its money boxes are read.
function release_input_from_form(array $form, DateTimeImmutable $now): array
{
    $text = fn (string $key): string => is_string($form[$key] ?? null) ? trim($form[$key]) : ''; // a forged list is blank
    $payment = array_key_exists('or_number', $form)
        ? payment_from_form(array_intersect_key($form, array_flip(['paid_by', 'or_number', 'cash', 'gcash', 'gcash_ref', 'due'])), $now)
        : null;
    $releasedAt = null;
    if ($text('late') === '1') {
        $releasedAt = parse_local_time($text('released_at'))
            ?? throw new InvalidArgumentException('Enter the date and time the order was released.');
    }
    return ['code' => $text('code'), 'proof' => $text('proof'), 'payment' => $payment, 'released_at' => $releasedAt];
}
