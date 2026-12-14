<?php
// Staff changing an order's status or its promised ready time, from the buttons and the form on the order's details
// page (orders/view.php). POST only:
//   action=status    status = the new status: Ready for Pickup, In Progress or Unclaimed (Claimed comes from Release)
//   action=promised  ready_day = today or tomorrow and ready_time = a time on the list, or clear=1 (the Clear
//                    button) to remove the promise (promise_from_details())
// It always goes back to the order's details: with a flash when the change is saved, or with the message and what
// was typed when it is refused (send_back()), as if the form had come back to its own page.
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'staff');
$now = now();

$id = filter_var(post('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id === false) {
    redirect('staff/');
}
$details = 'orders/view.php?id=' . $id;
$action = post('action');
$field = $action === 'promised' ? 'ready_time' : 'status';

if (!use_form_token(post('token'))) {
    // A second tap, or a page left open too long. The first tap may have saved the change already.
    send_back("order-$id", ['form' => 'This change was already sent, or the page expired. Check the order below before trying again.'], []);
    redirect($details);
}

try {
    $before = load_sale($db, $id, $now) ?? throw new InvalidArgumentException('Order not found.');
    if ($action === 'status') {
        change_status($db, (int) $me['staff_id'], $id, post('status'), $now);
        flash('Order ' . $before['order_code'] . ' is now ' . post('status') . '.');
    } elseif ($action === 'promised') {
        $at = promise_from_details($_POST, $now);
        set_promised_ready($db, $id, $at, $now);
        flash($at === null ? 'Promised ready time cleared.' : 'Promised ready time set to ' . fmt_time($at) . '.');
    } else {
        redirect($details);
    }
    remember_peg($id, peg_at($before, $now)); // the details page snaps the peg from here to its new place
} catch (InvalidArgumentException $e) {
    send_back("order-$id", [$field => $e->getMessage()], ['ready_day' => post('ready_day'), 'ready_time' => post('ready_time')]);
}
redirect($details);
