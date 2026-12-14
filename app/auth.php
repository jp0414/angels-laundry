<?php
// Staff and owner accounts: create, sign in with lockout, reset password, deactivate.
// Also one-time form tokens, which stop forged and double-tapped form posts.

const MAX_FAILED_LOGINS = 5;
const LOCK_MINUTES = 15;

// Refuses a password shorter than 8 characters or made only of spaces: the one rule for staff and owner passwords.
function check_password_rule(string $password): void
{
    // Passwords are never trimmed: a space is a real character.
    if (mb_strlen($password) < 8) {
        throw new InvalidArgumentException('Password must be at least 8 characters.');
    }
    if (trim($password) === '') {
        throw new InvalidArgumentException("Password can't be only spaces.");
    }
}

// Creates a staff or owner login and returns its staff_id. The password is kept only as a password_hash().
// A bad or taken username (capitals ignored) or a second owner is refused with a message the owner can act on.
function create_staff_account(PDO $db, string $username, string $password, string $role): int
{
    $username = trim($username);
    if (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username)) {
        throw new InvalidArgumentException('Username must be 3 to 60 letters, numbers, dots, dashes or underscores.');
    }
    check_password_rule($password);
    if ($role === 'owner' && $db->query("SELECT COUNT(*) FROM StaffAccounts WHERE role = 'owner'")->fetchColumn() > 0) {
        throw new InvalidArgumentException('An owner account already exists.');
    }
    try {
        $db->prepare('INSERT INTO StaffAccounts (username, password_hash, role) VALUES (?, ?, ?)')
            ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role]);
    } catch (PDOException $e) {
        // 1062 = duplicate key. The username column ignores capitals, so "Staff1" collides with "staff1".
        if (($e->errorInfo[1] ?? null) === 1062) {
            throw new InvalidArgumentException('That username is already taken.');
        }
        throw $e;
    }
    return (int) $db->lastInsertId();
}

// Returns ['ok' => true, 'staff' => [...]] or ['ok' => false, 'error' => message].
function attempt_staff_login(PDO $db, string $username, string $password, DateTimeImmutable $now): array
{
    $wrong = ['ok' => false, 'error' => 'Wrong username or password.'];
    $find = $db->prepare('SELECT staff_id, username, password_hash, role, is_active, locked_until FROM StaffAccounts WHERE username = ?');
    $find->execute([trim($username)]);
    $staff = $find->fetch();
    if (!$staff) {
        return $wrong;
    }

    if ($staff['locked_until'] !== null) {
        $lockedUntil = new DateTimeImmutable($staff['locked_until']);
        if ($lockedUntil > $now) {
            return ['ok' => false, 'error' => 'Too many wrong tries. Try again after ' . $lockedUntil->format('g:i A') . '.'];
        }
    }

    if (!password_verify($password, $staff['password_hash'])) {
        // Two single statements, so two sign-ins at the same moment can't lose a count.
        $db->prepare('UPDATE StaffAccounts SET failed_attempts = failed_attempts + 1 WHERE staff_id = ?')
            ->execute([$staff['staff_id']]);
        $db->prepare('UPDATE StaffAccounts SET failed_attempts = 0, locked_until = ? WHERE staff_id = ? AND failed_attempts >= ?')
            ->execute([$now->modify('+' . LOCK_MINUTES . ' minutes')->format('Y-m-d H:i:s'), $staff['staff_id'], MAX_FAILED_LOGINS]);
        return $wrong;
    }

    if (!$staff['is_active']) {
        return ['ok' => false, 'error' => 'This account is deactivated.'];
    }

    $db->prepare('UPDATE StaffAccounts SET failed_attempts = 0, locked_until = NULL WHERE staff_id = ?')
        ->execute([$staff['staff_id']]);
    return ['ok' => true, 'staff' => [
        'staff_id' => (int) $staff['staff_id'],
        'username' => $staff['username'],
        'role' => $staff['role'],
        // Changes whenever the password is reset, so a reset signs out sessions opened with the old password.
        'password_key' => hash('sha256', $staff['password_hash']),
    ]];
}

// Sets a new password and clears any lockout. A session opened with the old password ends on its next page
// (current_staff() compares a hash of the stored password).
function reset_staff_password(PDO $db, int $staffId, string $password): void
{
    check_password_rule($password);
    $db->prepare('UPDATE StaffAccounts SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE staff_id = ?')
        ->execute([password_hash($password, PASSWORD_DEFAULT), $staffId]);
}

// Only staff rows change, so the owner can never be deactivated.
function set_staff_active(PDO $db, int $staffId, bool $active): void
{
    $db->prepare("UPDATE StaffAccounts SET is_active = ? WHERE staff_id = ? AND role = 'staff'")
        ->execute([(int) $active, $staffId]);
}

// Every staff account (never the owner), for the owner's Staff account page.
function list_staff_accounts(PDO $db): array
{
    return $db->query("SELECT staff_id, username, is_active, locked_until FROM StaffAccounts WHERE role = 'staff' ORDER BY username")
        ->fetchAll();
}

// Starts the staff or owner session for an account attempt_staff_login() accepted.
function sign_in(array $staff): void
{
    session_regenerate_id(true); // a new session ID at sign-in stops session fixation
    $_SESSION['staff_id'] = $staff['staff_id'];
    $_SESSION['password_key'] = $staff['password_key'];
}

// Ends the staff or owner session.
function sign_out(): void
{
    $_SESSION = [];
    session_destroy();
}

// The signed-in staff member or owner, or null.
// A deactivated account, or one whose password was reset after this sign-in, is signed out on its next page.
function current_staff(PDO $db): ?array
{
    if (!isset($_SESSION['staff_id'])) {
        return null;
    }
    $find = $db->prepare('SELECT staff_id, username, role, password_hash FROM StaffAccounts WHERE staff_id = ? AND is_active = 1');
    $find->execute([$_SESSION['staff_id']]);
    $staff = $find->fetch();
    if (!$staff || !hash_equals(hash('sha256', $staff['password_hash']), $_SESSION['password_key'] ?? '')) {
        unset($_SESSION['staff_id'], $_SESSION['password_key']);
        return null;
    }
    unset($staff['password_hash']);
    return $staff;
}

// The homepage of a role, as a path inside the app: pass it to redirect() or url().
function home_for_role(string $role): string
{
    return $role === 'owner' ? 'owner/' : 'staff/';
}

// Call at the top of every staff or owner page, e.g. require_role(db(), 'staff', 'owner').
// Returns the signed-in row; someone signed out goes to the sign-in page, a wrong role gets a "no access" page.
function require_role(PDO $db, string ...$roles): array
{
    $me = current_staff($db);
    if ($me === null) {
        redirect('login.php');
    }
    if (!in_array($me['role'], $roles, true)) {
        forbidden_page($me);
    }
    return $me;
}

// Put the returned token in a hidden "token" field of every POST form.
function form_token(): string
{
    $token = bin2hex(random_bytes(16));
    $_SESSION['form_tokens'][] = $token;
    $_SESSION['form_tokens'] = array_slice($_SESSION['form_tokens'], -50);
    return $token;
}

// True once for a token this session issued; a second tap with the same form gets false.
function use_form_token(?string $token): bool
{
    $i = array_search($token, $_SESSION['form_tokens'] ?? [], true);
    if ($i === false) {
        return false;
    }
    unset($_SESSION['form_tokens'][$i]);
    return true;
}
