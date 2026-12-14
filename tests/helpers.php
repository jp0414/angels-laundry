<?php
// Small helpers for the checks in tests/test-*.php. Loaded by scripts/self-check.php.

$GLOBALS['failures'] = 0;

// Prints one PASS or FAIL line and counts the failures.
function check(string $name, bool $ok): void
{
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$ok) {
        $GLOBALS['failures']++;
    }
}

// True only when $f throws an InvalidArgumentException with exactly this message (the text a user would see).
// Any other kind of error is a bug and is not caught, so the file crashes and the failure shows.
function throws(callable $f, string $message): bool
{
    try {
        $f();
    } catch (InvalidArgumentException $e) {
        if ($e->getMessage() !== $message) {
            echo '     got the message: ' . $e->getMessage() . PHP_EOL;
        }
        return $e->getMessage() === $message;
    }
    echo '     nothing was thrown' . PHP_EOL;
    return false;
}

// True when $f runs without throwing an exception. Programming errors (Error) are not caught.
function passes(callable $f): bool
{
    try {
        $f();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// An empty test database holding only the price list. The first call of a run rebuilds it from the
// schema; later calls empty every table (so ids start again at 1) and reload the prices.
function fresh_db(): PDO
{
    static $db = null;
    if ($db === null) {
        $db = rebuild_database(db_config(), 'angel_laundry_test');
    } else {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $db->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
            $db->exec("TRUNCATE TABLE `$table`");
        }
        $db->exec('SET FOREIGN_KEY_CHECKS = 1');
        run_sql_file($db, __DIR__ . '/../database/prices.sql');
    }
    $_SESSION = [];
    return $db;
}

// The two accounts most checks need: the owner "owner" and the staff member "staff".
function seed_staff(PDO $t): array
{
    return [
        'owner' => create_staff_account($t, 'owner', 'owner-pass-1', 'owner'),
        'staff' => create_staff_account($t, 'staff', 'staff-pass-1', 'staff'),
    ];
}

// A fixed moment in Manila time, e.g. at('2026-12-08 09:00').
function at(string $time): DateTimeImmutable
{
    return new DateTimeImmutable($time, new DateTimeZone('Asia/Manila'));
}

// The id of a price list item, found by its exact name.
function item_id(PDO $t, string $name): int
{
    $q = $t->prepare('SELECT item_id FROM PriceList WHERE item_name = ?');
    $q->execute([$name]);
    $id = $q->fetchColumn();
    if ($id === false) {
        throw new RuntimeException("The price list has no item named \"$name\".");
    }
    return (int) $id;
}

// An all-cash payment of this many centavos, shaped like payment_from_form() makes one.
function cash_payment(int $centavos, string $or = '0001'): array
{
    return ['or_number' => $or, 'cash' => $centavos, 'gcash' => 0, 'gcash_ref' => '', 'paid_at' => null];
}

// Records a full-service order through the real create_full_service_order(), so every rule applies.
// Defaults: 0917 123 4567 (Ana Reyes), Regular Full Service × 1, no promised time, not late, unpaid.
function new_order(PDO $t, int $staffId, DateTimeImmutable $now, array $over = []): int
{
    return create_full_service_order($t, $staffId, $over + [
        'contact_no' => '09171234567',
        'customer_name' => 'Ana Reyes',
        'items' => [item_id($t, 'Regular Full Service') => 1],
        'promised_ready_at' => null,
        'late' => null,
        'payment' => null,
    ], $now);
}

// Writes a status row with no rules at all, for a history release_order() and change_status() wouldn't allow.
function force_status(PDO $t, int $saleId, int $staffId, string $status, string $time): void
{
    $t->prepare('INSERT INTO OrderStatusHistory (sale_id, staff_id, status, changed_at, entered_at) VALUES (?, ?, ?, ?, ?)')
        ->execute([$saleId, $staffId, $status, $time, $time]);
}

// Writes the next revision (no items) with no rules at all. Stands in for cancel and void until they exist.
function force_revision(PDO $t, int $saleId, int $staffId, string $action, string $time, ?string $reason = null): void
{
    $q = $t->prepare('SELECT COALESCE(MAX(revision_no), 0) + 1 FROM SaleRevisions WHERE sale_id = ?');
    $q->execute([$saleId]);
    $t->prepare('INSERT INTO SaleRevisions (sale_id, staff_id, revision_no, action, effective_at, reason) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$saleId, $staffId, (int) $q->fetchColumn(), $action, $time, $reason]);
}
