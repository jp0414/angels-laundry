<?php
// Staff and owner accounts, sign-in with lockout, sessions, roles and one-time form tokens.
// Carried over from the first try's self-check.
$t = fresh_db();

// ---- Accounts, sign-in, lockout, tokens
$t0 = new DateTimeImmutable('2026-12-07 09:00:00');
$ownerId = create_staff_account($t, 'owner', 'owner-pass-1', 'owner');
$staffId = create_staff_account($t, 'staff1', 'staff-pass-1', 'staff');
check('owner and staff accounts are created', $ownerId > 0 && $staffId > 0);
check('a second owner is refused',
    throws(fn () => create_staff_account($t, 'owner2', 'owner-pass-2', 'owner'), 'An owner account already exists.'));
check('a duplicate username is refused, ignoring capitals',
    throws(fn () => create_staff_account($t, 'Staff1', 'another-pass', 'staff'), 'That username is already taken.'));
check('a short password is refused',
    throws(fn () => create_staff_account($t, 'staff2', 'short', 'staff'), 'Password must be at least 8 characters.'));
check('a username with a space is refused',
    throws(fn () => create_staff_account($t, 'a b', 'staff-pass-2', 'staff'), 'Username must be 3 to 60 letters, numbers, dots, dashes or underscores.'));
check('the owner page lists staff accounts only', array_column(list_staff_accounts($t), 'username') === ['staff1']);

$r = attempt_staff_login($t, ' STAFF1 ', 'staff-pass-1', $t0);
check('sign-in ignores capitals and spaces around the username', $r['ok'] && $r['staff']['role'] === 'staff');
check('a wrong password gives the generic message',
    attempt_staff_login($t, 'staff1', 'nope', $t0) === ['ok' => false, 'error' => 'Wrong username or password.']);
check('an unknown username gives the same message',
    attempt_staff_login($t, 'ghost', 'nope', $t0) === ['ok' => false, 'error' => 'Wrong username or password.']);

attempt_staff_login($t, 'staff1', 'staff-pass-1', $t0);               // clears the earlier wrong try
for ($i = 0; $i < 4; $i++) attempt_staff_login($t, 'staff1', 'nope', $t0);
check('a correct password after 4 wrong ones signs in', attempt_staff_login($t, 'staff1', 'staff-pass-1', $t0)['ok']);
$tries = $t->prepare('SELECT failed_attempts FROM StaffAccounts WHERE staff_id = ?');
$tries->execute([$staffId]);
check('...and resets the counter', (int) $tries->fetchColumn() === 0);

for ($i = 0; $i < 5; $i++) attempt_staff_login($t, 'staff1', 'nope', $t0);
check('five wrong passwords lock the account, even for the right password',
    attempt_staff_login($t, 'staff1', 'staff-pass-1', $t0->modify('+14 minutes 59 seconds'))
    === ['ok' => false, 'error' => 'Too many wrong tries. Try again after 9:15 AM.']);
check('the lock ends exactly 15 minutes later',
    attempt_staff_login($t, 'staff1', 'staff-pass-1', $t0->modify('+15 minutes'))['ok']);

$t1 = $t0->modify('+1 hour');
set_staff_active($t, $staffId, false);
check('a deactivated staff login is refused',
    attempt_staff_login($t, 'staff1', 'staff-pass-1', $t1) === ['ok' => false, 'error' => 'This account is deactivated.']);
set_staff_active($t, $staffId, true);
check('a reactivated staff login works', attempt_staff_login($t, 'staff1', 'staff-pass-1', $t1)['ok']);
set_staff_active($t, $ownerId, false);
check('the owner account cannot be deactivated', attempt_staff_login($t, 'owner', 'owner-pass-1', $t1)['ok']);

$t2 = $t0->modify('+2 hours');
for ($i = 0; $i < 5; $i++) attempt_staff_login($t, 'staff1', 'nope', $t2);
reset_staff_password($t, $staffId, 'new-staff-pass');
check('a password reset clears the lock', attempt_staff_login($t, 'staff1', 'new-staff-pass', $t2)['ok']);
check('the old password stops working', !attempt_staff_login($t, 'staff1', 'staff-pass-1', $t2)['ok']);

$_SESSION = [];
$token = form_token();
check('a form token works once', use_form_token($token) && !use_form_token($token));
check('an unknown or missing token is refused', !use_form_token('nope') && !use_form_token(null));

// ---- Sessions and roles
$_SESSION = [];
@sign_in(attempt_staff_login($t, 'staff1', 'new-staff-pass', $t2)['staff']); // @: the command line has no session ID to regenerate
check('current_staff returns the signed-in staff member', current_staff($t)['username'] === 'staff1');
set_staff_active($t, $staffId, false);
check('a staff member deactivated mid-session is signed out on the next page',
    current_staff($t) === null && !isset($_SESSION['staff_id']));
set_staff_active($t, $staffId, true);
check('each role has its homepage', home_for_role('owner') === 'owner/' && home_for_role('staff') === 'staff/');
$_POST = ['name' => 'Ana', 'list' => ['x']];
check('post() gives a text field, and empty text for a missing or list field',
    post('name') === 'Ana' && post('list') === '' && post('missing') === '');

// ---- A password reset ends the sessions opened before it
$_SESSION = [];
@sign_in(attempt_staff_login($t, 'staff1', 'new-staff-pass', $t2)['staff']);
reset_staff_password($t, $staffId, 'newer-staff-pass');
check('a password reset signs out a session opened with the old password',
    current_staff($t) === null && !isset($_SESSION['staff_id']));

// ---- Playwright test pass, 2026-12-11: a password of only spaces
check('a new password of only spaces is refused',
    throws(fn () => create_staff_account($t, 'staff2', '        ', 'staff'), "Password can't be only spaces."));
check('a reset to only spaces is refused',
    throws(fn () => reset_staff_password($t, $staffId, '          '), "Password can't be only spaces."));
reset_staff_password($t, $staffId, 'ab    cd');
check('spaces inside a password still count toward the 8', attempt_staff_login($t, 'staff1', 'ab    cd', $t2)['ok']);
