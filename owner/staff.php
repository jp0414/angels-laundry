<?php
// The owner's Staff account page: create a staff account, reset its password, deactivate or reactivate it.
// The owner's own password stays with scripts/reset-owner-password.php; the owner never appears here.
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'owner');

// Which field a refusal is about, so its message shows under that field. Anything else shows at the top of the form.
function staff_field_of(string $message): string
{
    return match ($message) {
        'Username must be 3 to 60 letters, numbers, dots, dashes or underscores.', 'That username is already taken.' => 'username',
        'Password must be at least 8 characters.', "Password can't be only spaces." => 'password',
        default => 'form',
    };
}

$accounts = array_column(list_staff_accounts($db), null, 'staff_id'); // staff_id => account, by username
$sent = '';     // the form that came back with a message: 'create', or the staff_id of the account it was for
$errors = [];   // field => message, for that form

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $account = null;
    if ($action !== 'create') {
        $account = $accounts[post('staff_id')] ?? null;
        if ($account === null) {
            not_found_page("That staff account doesn't exist.", ['me' => $me, 'active' => 'staff']);
        }
    }
    $sent = $account === null ? 'create' : (string) $account['staff_id'];

    if (!use_form_token(post('token'))) {
        $errors['form'] = 'This form was already sent or has expired. Please try again.';
    } else {
        try {
            if ($action === 'create') {
                create_staff_account($db, post('username'), post('password'), 'staff');
                flash(trim(post('username')) . ' created.');
            } elseif ($action === 'reset') {
                reset_staff_password($db, $account['staff_id'], post('password'));
                flash('Password reset. ' . $account['username'] . ' will have to sign in again.');
            } elseif ($action === 'deactivate') {
                set_staff_active($db, $account['staff_id'], false);
                flash($account['username'] . " deactivated. They're signed out on their next page.");
            } elseif ($action === 'reactivate') {
                set_staff_active($db, $account['staff_id'], true);
                flash($account['username'] . ' reactivated.');
            }
            redirect('owner/staff.php#top');
        } catch (InvalidArgumentException $e) {
            $errors[staff_field_of($e->getMessage())] = $e->getMessage();
        }
    }
}

// The staff sign-in page's full address, to tell the staff. The customer page doesn't link to it.
$signInAddress = absolute_url('login.php');
$now = now();

page_header('Staff account', ['me' => $me, 'active' => 'staff', 'narrow' => true]);
?>
<p class="page-note">Staff sign in at <span class="address"><?= e($signInAddress) ?></span></p>

<?php if ($accounts === []): ?>
<p class="muted account-none">No staff accounts yet. Create one below.</p>
<?php endif; ?>
<?php foreach ($accounts as $id => $account):
    $mine = $sent === (string) $id ? $errors : []; // the messages for this account's forms
    $lockedUntil = $account['locked_until'] === null ? null : new DateTimeImmutable($account['locked_until'], new DateTimeZone('Asia/Manila'));
    $name = $account['username']; ?>
<section class="card account" id="staff-<?= $id ?>" aria-labelledby="staff-<?= $id ?>-name">
    <div class="account-head">
        <h2 id="staff-<?= $id ?>-name"><?= e($name) ?></h2>
<?php if (!$account['is_active']): ?>
        <?= badge('Deactivated') ?>
<?php elseif ($lockedUntil !== null && $lockedUntil > $now): ?>
        <span class="badge badge-locked">Locked until <?= e(fmt_time($lockedUntil, 'time')) ?></span>
<?php else: ?>
        <?= badge('Active') ?>
<?php endif; ?>
    </div>
<?php if (isset($mine['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($mine['form']) ?></div>
<?php endif; ?>
    <form method="post" action="<?= e(url('owner/staff.php')) ?>#staff-<?= $id ?>" data-once>
        <input type="hidden" name="token" value="<?= e(form_token()) ?>">
        <input type="hidden" name="action" value="reset">
        <input type="hidden" name="staff_id" value="<?= $id ?>">
        <div class="field field-with-button">
            <label for="password-<?= $id ?>">New password</label>
            <input id="password-<?= $id ?>" name="password" type="password" minlength="8" autocomplete="new-password" required<?= field_attrs($mine, 'password', "password-$id", true) ?>>
            <?= field_message($mine, 'password', "password-$id") ?>
            <p class="hint" id="password-<?= $id ?>-hint">At least 8 characters. <?= e($name) ?> will have to sign in again.</p>
            <button type="submit" class="btn btn-secondary">Reset password</button>
        </div>
    </form>
    <form class="account-foot" method="post" action="<?= e(url('owner/staff.php')) ?>#staff-<?= $id ?>" data-once>
        <input type="hidden" name="token" value="<?= e(form_token()) ?>">
        <input type="hidden" name="staff_id" value="<?= $id ?>">
<?php if ($account['is_active']): ?>
        <button type="submit" name="action" value="deactivate" class="btn btn-danger">Deactivate<span class="visually-hidden"> <?= e($name) ?></span></button>
<?php else: ?>
        <button type="submit" name="action" value="reactivate" class="btn btn-secondary">Reactivate<span class="visually-hidden"> <?= e($name) ?></span></button>
<?php endif; ?>
    </form>
</section>
<?php endforeach; ?>

<?php $mine = $sent === 'create' ? $errors : []; ?>
<section class="staff-create" id="create" aria-labelledby="create-title">
    <h2 id="create-title">Create a staff account</h2>
    <form class="card form-grid" method="post" action="<?= e(url('owner/staff.php')) ?>#create" data-once>
        <input type="hidden" name="token" value="<?= e(form_token()) ?>">
        <input type="hidden" name="action" value="create">
<?php if (isset($mine['form'])): ?>
        <div class="alert alert-error form-wide" role="alert"><?= e($mine['form']) ?></div>
<?php endif; ?>
        <div class="field">
            <label for="new-username">Username</label>
            <input id="new-username" name="username" value="<?= e($sent === 'create' ? post('username') : '') ?>" maxlength="60" autocomplete="off" autocapitalize="none" spellcheck="false" required<?= field_attrs($mine, 'username', 'new-username', true) ?>>
            <?= field_message($mine, 'username', 'new-username') ?>
            <p class="hint" id="new-username-hint">3 to 60 letters, numbers, dots, dashes or underscores.</p>
        </div>
        <div class="field">
            <label for="new-password">Password</label>
            <input id="new-password" name="password" type="password" minlength="8" autocomplete="new-password" required<?= field_attrs($mine, 'password', 'new-password', true) ?>>
            <?= field_message($mine, 'password', 'new-password') ?>
            <p class="hint" id="new-password-hint">At least 8 characters.</p>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Create account</button>
        </div>
    </form>
</section>
<?php page_footer();
