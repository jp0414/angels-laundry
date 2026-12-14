<?php
// Customers, for staff: find an account by contact number. It shows the customer's name and
// full number, their account number for a customer who forgot it, and their orders not yet claimed. With the
// customer at the counter holding their e-receipt or official receipt, staff can change the number, which
// changes the PIN too.
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'staff');
$now = now();

$query = trim(get_param('contact'));
$contact = $query === '' ? null : normalize_contact($query);
$searchError = $query !== '' && $contact === null ? 'Enter an 11-digit mobile number starting with 09.' : null;
$customer = $contact === null ? null : find_customer_by_contact($db, $contact);

// Change contact number: the form posts back here, to the same search, with the account it was opened for.
$errors = []; // box => message, when the change was refused
$sent = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($sent) {
    if (!use_form_token(post('token'))) {
        $errors['form'] = 'This change was already sent, or the form expired. Check the number below before changing it again.';
    } else {
        try {
            change_contact_number($db, (int) post('customer_id'), post('new_contact'), post('in_person') === '1');
            flash("Contact number changed. The customer's PIN is now the last 4 digits of the new number.");
            redirect('staff/customers.php?' . http_build_query(['contact' => normalize_contact(post('new_contact'))]));
        } catch (InvalidArgumentException $e) {
            $errors[str_starts_with($e->getMessage(), 'Tick the box') ? 'in_person' : 'new_contact'] = $e->getMessage();
        }
    }
}
$here = 'staff/customers.php?' . http_build_query(['contact' => $query]);

page_header('Customers', ['me' => $me, 'active' => 'customers']);
?>
<form class="search" role="search" method="get" action="<?= e(url('staff/customers.php')) ?>">
    <label class="visually-hidden" for="contact">Contact number</label>
    <input id="contact" name="contact" type="search" value="<?= e($query) ?>" placeholder="Contact number" inputmode="numeric" enterkeyhint="search" autocomplete="off" maxlength="20"<?= $searchError !== null ? ' aria-invalid="true" aria-describedby="contact-error"' : '' ?>>
    <button class="search-go" type="submit"><?= icon('search') ?><span class="visually-hidden">Search</span></button>
</form>
<?php if ($searchError !== null): ?>
<div class="alert alert-error search-error" id="contact-error" role="alert"><?= e($searchError) ?></div>
<?php endif; ?>

<?php if ($contact === null): ?>
<section class="empty">
    <h2>Find a customer</h2>
    <p>Type their contact number to see their account number and their orders not yet claimed, or to change their number.</p>
</section>
<?php elseif ($customer === null): ?>
<section class="empty">
    <h2>No account has that number yet.</h2>
    <p>An account is made with the first full-service order.</p>
</section>
<?php else: ?>
<?php $open = search_open_orders($db, $contact, $now); $ask = $errors !== []; ?>
<section class="card customer-found" aria-labelledby="customer-name">
    <h2 id="customer-name"><?= e($customer['customer_name']) ?></h2>
    <dl class="facts">
        <dt>Contact number</dt>
        <dd class="money"><?= e(format_contact($customer['contact_no'])) ?></dd>
        <dt>Account number</dt>
        <dd class="account-no"><?= e(format_account_no($customer['account_no'])) ?></dd>
    </dl>
    <p class="hint">The account number is for a customer who forgot theirs. Their PIN is the last 4 digits of the contact number.</p>
    <details class="change-contact"<?= $ask ? ' open' : '' ?>>
        <summary class="btn btn-quiet">Change contact number</summary>
        <form class="reveal" method="post" action="<?= e(url($here)) ?>" data-once>
            <input type="hidden" name="token" value="<?= e(form_token()) ?>">
            <input type="hidden" name="customer_id" value="<?= $customer['customer_id'] ?>">
<?php if (isset($errors['form'])): ?>
            <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>
            <div class="field">
                <label for="new_contact">New contact number</label>
                <input id="new_contact" name="new_contact" type="tel" inputmode="numeric" autocomplete="off" maxlength="20" value="<?= e($sent ? post('new_contact') : '') ?>"<?= field_attrs($errors, 'new_contact', 'new_contact', true) . (isset($errors['new_contact']) ? ' autofocus' : '') ?>>
                <?= field_message($errors, 'new_contact', 'new_contact') ?>
                <p class="hint" id="new_contact-hint">The customer's PIN becomes the last 4 digits of the new number.</p>
            </div>
            <div class="field">
                <label class="check check-long"><input type="checkbox" name="in_person" value="1"<?= $sent && post('in_person') === '1' ? ' checked' : '' ?><?= field_attrs($errors, 'in_person', 'in_person', false) . (isset($errors['in_person']) && !isset($errors['new_contact']) ? ' autofocus' : '') ?>> <span>The customer is here in person and showed their e-receipt or official receipt</span></label>
                <?= field_message($errors, 'in_person', 'in_person') ?>
            </div>
            <button class="btn btn-secondary" type="submit">Change number</button>
        </form>
    </details>
</section>

<section class="orders" aria-labelledby="open-title">
    <div class="list-head">
        <h2 id="open-title">Not yet claimed</h2>
<?php if ($open !== []): ?>
        <p class="list-note">Oldest drop-off first</p>
<?php endif; ?>
    </div>
<?php if ($open === []): ?>
    <p class="card details-none">No orders on the line for <?= e($customer['customer_name']) ?>.</p>
<?php else: ?>
    <ol class="order-list">
<?php foreach ($open as $order): ?>
        <?= order_card($order, $now) ?>
<?php endforeach; ?>
    </ol>
<?php endif; ?>
</section>
<?php endif; ?>
<?php page_footer();
