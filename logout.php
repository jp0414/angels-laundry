<?php
// Staff and owner sign-out. Only a POST from a Sign out button with a fresh token signs out.
require __DIR__ . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}
if (use_form_token(post('token'))) {
    sign_out();
    redirect('login.php?out=1');
}

// A stale Sign out button: say so and offer a fresh one, instead of leaving the account signed in without a word.
$me = current_staff(db());
if ($me === null) {
    redirect('login.php');
}
page_header('Sign out', ['me' => $me]);
?>
<section class="empty">
    <h2>You're still signed in</h2>
    <p>That Sign out button had expired. Tap Sign out again to finish.</p>
    <?= signout_form('logout.php', 'signout', 'btn btn-primary') ?>
</section>
<?php page_footer();
