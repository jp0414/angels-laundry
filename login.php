<?php
// Staff and owner sign-in. Someone already signed in goes straight to their homepage.
require __DIR__ . '/app/bootstrap.php';

$me = current_staff(db());
if ($me !== null) {
    redirect(home_for_role($me['role']));
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!use_form_token(post('token'))) {
        $error = 'This form was already sent or has expired. Please try again.';
    } else {
        $result = attempt_staff_login(db(), post('username'), post('password'), now());
        if ($result['ok']) {
            sign_in($result['staff']);
            purge_expired_customers(db(), now()); // idle customers go at each staff or owner sign-in
            redirect(home_for_role($result['staff']['role']));
        }
        $error = $result['error'];
    }
}
$signedOut = $error === null && get_param('out') === '1';

page_header('Sign in', ['layout' => 'public']);
?>
<section class="entry">
    <div class="entry-logo"><?= logo(112) ?></div>
    <h1>Sign in</h1>
    <p class="muted">For Angel's Laundry staff and the owner.</p>
<?php if ($error !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php elseif ($signedOut): ?>
    <div class="alert alert-success" role="status">You're signed out.</div>
<?php endif; ?>
    <form class="stack" method="post" action="<?= e(url('login.php')) ?>" data-once>
        <input type="hidden" name="token" value="<?= e(form_token()) ?>">
        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" value="<?= e(post('username')) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Sign in</button>
    </form>
</section>
<?php page_footer();
