<?php
// A customer signs in with their account number and PIN (the last 4 digits of their contact number),
// and stays signed in for 30 days from their last visit.
$t = fresh_db(); $t0 = at('2026-12-08 09:00:00');
$c = find_or_create_customer($t, '09171234567', 'Ana Reyes')['customer'];
$wrong = ['ok' => false, 'error' => 'Wrong account number or PIN.'];
check('sign in with the account number, typed loosely, and the last 4 digits', attempt_customer_login($t, strtolower(format_account_no($c['account_no'])), '4567', $t0) === ['ok' => true, 'customer_id' => $c['customer_id']]);
check('a wrong PIN gets the generic message', attempt_customer_login($t, $c['account_no'], '0000', $t0) === $wrong);
check('an unknown account number gets the same message', attempt_customer_login($t, 'ZZZZZZZZ', '4567', $t0) === $wrong);
attempt_customer_login($t, $c['account_no'], '4567', $t0);
for ($i = 0; $i < 5; $i++) attempt_customer_login($t, $c['account_no'], '0000', $t0);
check('five wrong tries lock it for 15 minutes', attempt_customer_login($t, $c['account_no'], '4567', $t0->modify('+14 minutes 59 seconds')) === ['ok' => false, 'error' => 'Too many wrong tries. Try again after 9:15 AM.']);
check('the lock ends at 15 minutes', attempt_customer_login($t, $c['account_no'], '4567', $t0->modify('+15 minutes'))['ok']);
$token = start_customer_session($t, $c['customer_id'], $t0);
check('only the SHA-256 of the token is stored', (int) $t->query("SELECT COUNT(*) FROM CustomerSessions WHERE token_hash = '" . hash('sha256', $token) . "'")->fetchColumn() === 1);
check('a session finds its customer', customer_from_token($t, $token, $t0->modify('+29 days'))['customer_id'] === $c['customer_id']);
check('each visit restarts the 30 days', customer_from_token($t, $token, $t0->modify('+58 days')) !== null);
check('31 days without use ends it', customer_from_token($t, $token, $t0->modify('+89 days')) === null);
$token2 = start_customer_session($t, $c['customer_id'], $t0);
end_customer_session($t, $token2);
check('signing out ends the session', customer_from_token($t, $token2, $t0) === null);
check('a junk or missing token finds nothing', customer_from_token($t, 'nope', $t0) === null && customer_from_token($t, null, $t0) === null);
