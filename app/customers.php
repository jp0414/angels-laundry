<?php
// Customer accounts. Staff create one the first time a contact number orders; the customer later signs in
// with the account number on their e-receipt and a PIN (the last 4 digits of their contact number).
// Contact numbers are stored as their 11 digits ("09171234567"), account numbers as 8 characters ("ABCD2345").

// Account numbers leave out 0, O, 1, I and L, which are easy to misread on a phone or a receipt.
const ACCOUNT_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
const ACCOUNT_NO_LENGTH = 8;
const CUSTOMER_NAME_MAX = 120; // Customers.customer_name is VARCHAR(120)
const CUSTOMER_COLUMNS = 'customer_id, account_no, customer_name, contact_no';

// Spaces (any kind) and dashes (any kind), which people type inside numbers.
const NUMBER_SEPARATORS = '/[\s\p{Z}\p{Pd}]+/u';

// A mobile number as typed ("0917 123 4567", "0917-123-4567") as its 11 digits, or null when it isn't one.
function normalize_contact(string $input): ?string
{
    $digits = preg_replace(NUMBER_SEPARATORS, '', $input) ?? '';
    return preg_match('/^09[0-9]{9}$/', $digits) ? $digits : null;
}

// An account number as typed (" abcd-efgh ") in the stored form ("ABCDEFGH").
function normalize_account_no(string $input): string
{
    return strtoupper(preg_replace(NUMBER_SEPARATORS, '', $input) ?? '');
}

// A new account number: 8 random characters from ACCOUNT_ALPHABET, drawn again in the rare case it's taken.
function new_account_no(PDO $db): string
{
    $taken = $db->prepare('SELECT 1 FROM Customers WHERE account_no = ?');
    do {
        $no = '';
        for ($i = 0; $i < ACCOUNT_NO_LENGTH; $i++) {
            $no .= ACCOUNT_ALPHABET[random_int(0, strlen(ACCOUNT_ALPHABET) - 1)];
        }
        $taken->execute([$no]);
        $used = $taken->fetchColumn() !== false;
        $taken->closeCursor();
    } while ($used);
    return $no;
}

// The customer with this contact number (already normalized), or null.
function find_customer_by_contact(PDO $db, string $contact): ?array
{
    $q = $db->prepare('SELECT ' . CUSTOMER_COLUMNS . ' FROM Customers WHERE contact_no = ?');
    $q->execute([$contact]);
    $row = $q->fetch();
    return $row ? customer_row($row) : null;
}

// One Customers row in the shape pages use.
function customer_row(array $row): array
{
    return [
        'customer_id' => (int) $row['customer_id'],
        'account_no' => $row['account_no'],
        'customer_name' => $row['customer_name'],
        'contact_no' => $row['contact_no'],
    ];
}

// Finds the customer by contact number, or creates their account; the name is needed only then.
// Returns ['customer' => the row, 'created' => true when the account is new].
function find_or_create_customer(PDO $db, string $contactInput, string $nameInput): array
{
    $contact = normalize_contact($contactInput);
    if ($contact === null) {
        throw new InvalidArgumentException('Enter an 11-digit mobile number starting with 09.');
    }
    $found = find_customer_by_contact($db, $contact);
    if ($found !== null) {
        return ['customer' => $found, 'created' => false];
    }
    $name = clean_customer_name($nameInput);
    $accountNo = new_account_no($db);
    $db->prepare('INSERT INTO Customers (account_no, customer_name, contact_no) VALUES (?, ?, ?)')
        ->execute([$accountNo, $name, $contact]);
    $customer = ['customer_id' => (int) $db->lastInsertId(), 'account_no' => $accountNo, 'customer_name' => $name, 'contact_no' => $contact];
    return ['customer' => $customer, 'created' => true];
}

// The name staff typed, without surrounding spaces.
function clean_customer_name(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        throw new InvalidArgumentException("Enter the customer's name.");
    }
    if (mb_strlen($name) > CUSTOMER_NAME_MAX) {
        throw new InvalidArgumentException('Keep the name under 120 characters.');
    }
    return $name;
}

// Staff change a customer's number only with the customer at the counter, holding their e-receipt or
// official receipt. The PIN is the number's last 4 digits, so it changes too: the sign-in lock is cleared
// and every session the customer had is ended.
function change_contact_number(PDO $db, int $customerId, string $newContactInput, bool $inPerson): void
{
    $contact = normalize_contact($newContactInput);
    if ($contact === null) {
        throw new InvalidArgumentException('Enter an 11-digit mobile number starting with 09.');
    }
    if (!$inPerson) {
        throw new InvalidArgumentException('Tick the box to confirm the customer is here in person with their e-receipt or official receipt.');
    }
    in_transaction($db, function () use ($db, $customerId, $contact): void {
        $current = $db->prepare('SELECT contact_no FROM Customers WHERE customer_id = ? FOR UPDATE');
        $current->execute([$customerId]);
        $was = $current->fetchColumn();
        if ($was === false) {
            throw new InvalidArgumentException('Customer not found.');
        }
        if ($was === $contact) {
            // Nothing to change: their sessions stay, and a lock stays too.
            throw new InvalidArgumentException("That's already their number.");
        }
        try {
            $db->prepare('UPDATE Customers SET contact_no = ?, failed_attempts = 0, locked_until = NULL WHERE customer_id = ?')
                ->execute([$contact, $customerId]);
        } catch (PDOException $e) {
            // 1062 = duplicate key: the contact number column is unique, so another account has this number.
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new InvalidArgumentException('That number already belongs to another account.');
            }
            throw $e;
        }
        $db->prepare('DELETE FROM CustomerSessions WHERE customer_id = ?')->execute([$customerId]);
    });
}

// ---------------------------------------------------------------- Deleting idle accounts

// An account is kept while its customer had a full-service order received in the last 12 months, or
// still has one to claim. A cancelled or voided order still counts as an order in those 12 months.
const CUSTOMER_KEEP_MONTHS = 12;

// Runs at each staff or owner sign-in. Deletes the customers with no full-service order received in the last 12
// months and none still to be claimed; their orders stay in the records without them (customer_id is cleared, and
// pages show "(deleted customer)"), and their sessions go with them. Also deletes every session unused for 30 days.
// Returns how many customers were deleted.
function purge_expired_customers(PDO $db, DateTimeImmutable $now): int
{
    // One statement, so an order taken while it runs can't lose its customer.
    $customers = $db->prepare('DELETE FROM Customers WHERE NOT EXISTS (
        SELECT 1 FROM FullServiceOrders f JOIN Sales s ON s.sale_id = f.sale_id
        WHERE f.customer_id = Customers.customer_id AND (s.received_at >= ? OR (' . OPEN_ORDER . ')))');
    $customers->execute([db_time($now->modify('-' . CUSTOMER_KEEP_MONTHS . ' months'))]);
    // The same 30 days customer_from_token() allows: a session used exactly 30 days ago still works.
    $db->prepare('DELETE FROM CustomerSessions WHERE last_used_at < ?')
        ->execute([db_time($now->modify('-' . CUSTOMER_SESSION_DAYS . ' days'))]);
    return $customers->rowCount();
}

// ---------------------------------------------------------------- Signing in

// Staying signed in: a random token in a cookie, good for 30 days from the customer's last visit.
const CUSTOMER_COOKIE = 'angel_customer';
const CUSTOMER_SESSION_DAYS = 30;

// The account number, typed loosely ("abcd-efgh"), and the PIN, the last 4 digits of the contact number. Five
// wrong PINs for one account number lock it for 15 minutes, as for staff; an unknown account number gets the
// same message and isn't counted. Returns ['ok' => true, 'customer_id' => …] or ['ok' => false, 'error' => …].
function attempt_customer_login(PDO $db, string $accountInput, string $pin, DateTimeImmutable $now): array
{
    $wrong = ['ok' => false, 'error' => 'Wrong account number or PIN.'];
    $find = $db->prepare('SELECT customer_id, contact_no, locked_until FROM Customers WHERE account_no = ?');
    $find->execute([normalize_account_no($accountInput)]);
    $customer = $find->fetch();
    if (!$customer) {
        return $wrong;
    }

    if ($customer['locked_until'] !== null) {
        $lockedUntil = new DateTimeImmutable($customer['locked_until']);
        if ($lockedUntil > $now) {
            return ['ok' => false, 'error' => 'Too many wrong tries. Try again after ' . $lockedUntil->format('g:i A') . '.'];
        }
    }

    if (!hash_equals(substr($customer['contact_no'], -4), trim($pin))) {
        // Two single statements, so two sign-ins at the same moment can't lose a count.
        $db->prepare('UPDATE Customers SET failed_attempts = failed_attempts + 1 WHERE customer_id = ?')
            ->execute([$customer['customer_id']]);
        $db->prepare('UPDATE Customers SET failed_attempts = 0, locked_until = ? WHERE customer_id = ? AND failed_attempts >= ?')
            ->execute([db_time($now->modify('+' . LOCK_MINUTES . ' minutes')), $customer['customer_id'], MAX_FAILED_LOGINS]);
        return $wrong;
    }

    $db->prepare('UPDATE Customers SET failed_attempts = 0, locked_until = NULL WHERE customer_id = ?')
        ->execute([$customer['customer_id']]);
    return ['ok' => true, 'customer_id' => (int) $customer['customer_id']];
}

// Starts a stay-signed-in session and returns its token, for the cookie. Only the token's SHA-256 is stored, so a
// copy of the database can't sign anyone in.
function start_customer_session(PDO $db, int $customerId, DateTimeImmutable $now): string
{
    $token = bin2hex(random_bytes(32));
    $db->prepare('INSERT INTO CustomerSessions (token_hash, customer_id, last_used_at) VALUES (?, ?, ?)')
        ->execute([hash('sha256', $token), $customerId, db_time($now)]);
    return $token;
}

// The customer this token signs in, or null. Each use restarts the 30 days; a session past them is deleted.
function customer_from_token(PDO $db, ?string $token, DateTimeImmutable $now): ?array
{
    if ($token === null || $token === '') {
        return null;
    }
    $hash = hash('sha256', $token);
    $q = $db->prepare('SELECT s.last_used_at, c.customer_id, c.account_no, c.customer_name, c.contact_no
        FROM CustomerSessions s JOIN Customers c ON c.customer_id = s.customer_id WHERE s.token_hash = ?');
    $q->execute([$hash]);
    $row = $q->fetch();
    if (!$row) {
        return null;
    }
    if ($now > (new DateTimeImmutable($row['last_used_at']))->modify('+' . CUSTOMER_SESSION_DAYS . ' days')) {
        $db->prepare('DELETE FROM CustomerSessions WHERE token_hash = ?')->execute([$hash]);
        return null;
    }
    $db->prepare('UPDATE CustomerSessions SET last_used_at = ? WHERE token_hash = ?')->execute([db_time($now), $hash]);
    return customer_row($row);
}

// Signing out deletes the session, so its token signs no one in again, wherever a copy of the cookie is.
function end_customer_session(PDO $db, ?string $token): void
{
    if ($token !== null && $token !== '') {
        $db->prepare('DELETE FROM CustomerSessions WHERE token_hash = ?')->execute([hash('sha256', $token)]);
    }
}

// The cookie, scoped to the app's folder and hidden from JavaScript; it lasts as long as the session does.
function set_customer_cookie(string $token, DateTimeImmutable $now): void
{
    $expires = $now->modify('+' . CUSTOMER_SESSION_DAYS . ' days')->getTimestamp();
    setcookie(CUSTOMER_COOKIE, $token, ['expires' => $expires, 'path' => base_path(), 'httponly' => true, 'samesite' => 'Lax']);
}

// Removes the customer's stay-signed-in cookie, from the browser and from this request.
function clear_customer_cookie(): void
{
    setcookie(CUSTOMER_COOKIE, '', ['expires' => 1, 'path' => base_path(), 'httponly' => true, 'samesite' => 'Lax']);
    unset($_COOKIE[CUSTOMER_COOKIE]);
}

// The token in this request's cookie, or null.
function customer_cookie_token(): ?string
{
    $token = $_COOKIE[CUSTOMER_COOKIE] ?? null;
    return is_string($token) && $token !== '' ? $token : null;
}

// Call at the top of every customer page. Returns the signed-in customer; someone signed out goes to the sign-in
// on the landing page. Each visit sets the cookie again, so the 30 days run from the last visit.
function require_customer(PDO $db): array
{
    $now = now();
    $token = customer_cookie_token();
    $customer = customer_from_token($db, $token, $now);
    if ($customer === null) {
        if ($token !== null) {
            clear_customer_cookie();
        }
        redirect('');
    }
    set_customer_cookie($token, $now);
    return $customer;
}
