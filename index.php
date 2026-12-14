<?php
// The customer landing page: the shop's logo and the "Check my laundry" sign-in: the account number
// on the e-receipt and a PIN, the last 4 digits of the contact number. A customer still signed in goes straight
// to their orders. It doesn't link to the staff and owner sign-in: they open login.php from a bookmark. At the foot,
// only the shop's contact links (shop_block()). On a phone, or a tablet held upright, the shop's front fades into the
// sky behind the logo (signin-photo in app.css); a laptop gets the plain page (since 2026-12-10).
require __DIR__ . '/app/bootstrap.php';

$db = db();
if (customer_from_token($db, customer_cookie_token(), now()) !== null) {
    redirect('customer/');
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!use_form_token(post('token'))) {
        $error = 'This form was already sent or has expired. Please try again.';
    } else {
        $now = now();
        $result = attempt_customer_login($db, post('account_no'), post('pin'), $now);
        if ($result['ok']) {
            set_customer_cookie(start_customer_session($db, $result['customer_id'], $now), $now);
            redirect('customer/');
        }
        $error = $result['error'];
    }
}
$signedOut = $error === null && get_param('out') === '1';

page_header('Check my laundry', ['layout' => 'public', 'body_class' => 'signin-photo']);
?>
<section class="entry entry-customer">
    <div class="entry-logo"><?= logo(168) ?></div>
    <h1>Check my laundry</h1>
<?php if ($error !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php elseif ($signedOut): ?>
    <div class="alert alert-success" role="status">You're signed out.</div>
<?php endif; ?>
    <form class="stack" method="post" action="<?= e(url()) ?>" data-once>
        <input type="hidden" name="token" value="<?= e(form_token()) ?>">
        <div class="field">
            <label for="account_no">Account number</label>
            <input id="account_no" name="account_no" value="<?= e(post('account_no')) ?>" autocomplete="username" autocapitalize="characters" spellcheck="false" maxlength="12" required aria-describedby="account_no-hint">
            <p class="hint" id="account_no-hint">8 letters and numbers, printed on your first e-receipt.</p>
        </div>
        <div class="field">
            <label for="pin">PIN</label>
            <input id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="current-password" required aria-describedby="pin-hint">
            <p class="hint" id="pin-hint">The last 4 digits of your contact number.</p>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Check my laundry</button>
    </form>
</section>
<?= shop_block() ?>
<?php page_footer();
