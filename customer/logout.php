<?php
// Customer sign-out. Only a POST from the Sign out button with a fresh token signs out: the session's row is
// deleted, so the token signs no one in again, and the cookie is cleared.
require __DIR__ . '/../app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('');
}
$db = db();
if (use_form_token(post('token'))) {
    end_customer_session($db, customer_cookie_token());
    clear_customer_cookie();
    redirect('?out=1');
}

// A stale Sign out button (the page sat open past the form's life): say so and offer a fresh one, instead of
// leaving the customer signed in without a word.
$customer = customer_from_token($db, customer_cookie_token(), now());
if ($customer === null) {
    redirect('');
}
page_header('Sign out', ['customer' => $customer]);
?>
<section class="empty">
    <h2>You're still signed in</h2>
    <p>That Sign out button had expired. Tap Sign out again to finish.</p>
    <?= signout_form('customer/logout.php', 'signout', 'btn btn-primary') ?>
</section>
<?php page_footer();
