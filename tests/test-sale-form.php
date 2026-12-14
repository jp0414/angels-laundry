<?php
check('a refusal shows under its box', sale_field_of('Enter the OR number.') === 'or_number' && sale_field_of("The sale time can't be in the future.") === 'received_at'
    && sale_field_of('Comforter has no price yet.') === 'items' && sale_field_of('Pick at least one item.') === 'items'
    && sale_field_of('Cash plus GCash must equal ₱145.00.') === 'cash' && sale_field_of('Record the payment for this sale.') === 'form');
check('items are grouped services first, then extras', array_keys(items_by_kind([['item_kind' => 'extra', 'item_id' => 9], ['item_kind' => 'service', 'item_id' => 4]])) === ['service', 'extra']);

$box = payment_fieldset(['gcash_ref' => 'Enter the GCash reference number.'], ['paid_by' => 'both', 'cash' => '300', 'gcash' => '115'], 'reveal', 41500, true);
check('the payment boxes keep what was typed', str_contains($box, 'name="cash" value="300"') && str_contains($box, 'name="gcash" value="115"'));
check('…carry the amount due for the check', str_contains($box, 'data-payment data-due="41500" hidden'));
check('…and send back the amount they showed, never what was posted', str_contains(payment_fieldset([], ['due' => '1'], 'stack', 41500), '<input type="hidden" name="due" value="41500">')
    && sale_field_of('The amount changed to ₱230.00 since this page opened. Check it with the customer.') === 'paid_by');
check('…and open on the box with the message', str_contains($box, 'id="gcash_ref-error"') && preg_match('/name="gcash_ref"[^>]*aria-invalid="true" autofocus/', $box) === 1);

$row = fn (?int $price, string $typed) => order_item_row(['item_id' => 3, 'item_name' => 'Comforter', 'price' => $price], $typed);
check('an item with no price is shown but cannot be counted', str_contains($row(null, ''), 'Price not set') && str_contains($row(null, ''), 'disabled') && !str_contains($row(null, ''), 'data-price'));
check('an item priced ₱0 is included', str_contains($row(0, ''), 'Included') && str_contains($row(0, ''), 'data-price="0"'));
$less = order_item_row(['item_id' => 15, 'item_name' => 'Own detergent', 'price' => -1500], '0');
check("a service's box counts toward the loads; an extra's doesn't", str_contains(order_item_row(['item_id' => 1, 'item_name' => 'Regular Full Service', 'item_kind' => 'service', 'price' => 20000], '0'), ' data-load')
    && !str_contains($less, ' data-load '));
check('a deduction reads as money off each load, kept to the loads', str_contains($less, 'less ₱15.00 a load') && str_contains($less, 'data-loads-cap') && !str_contains($less, ' each'));
check('a counted line keeps its count; junk becomes 0', str_contains($row(20000, '2'), 'value="2"') && str_contains($row(20000, 'x'), 'value="0"'));
check('a forged list in a payment box is shown as blank', str_contains(payment_fieldset([], ['cash' => ['300']], 'stack'), 'name="cash" value=""'));

$leave = leave_dialog('order');
check('leaving an unsaved order asks first', str_contains($leave, '<dialog class="dialog" id="leave-dialog"') && str_contains($leave, 'Leave this order?')
    && str_contains($leave, "It isn&#039;t saved yet. If you leave, what you entered is lost."));
check('…with keeping it as the first answer', preg_match('/<form method="dialog">.*?<button[^>]*value="stay"[^>]*>Keep editing<\/button><button[^>]*value="leave"[^>]*>Leave without saving<\/button>/s', $leave) === 1);
check('…and a self-service sale is called a sale', str_contains(leave_dialog('sale'), 'Leave this sale?'));
check('a refused payment time shows under its box', sale_field_of('Enter the date and time the payment was taken.') === 'paid_at'
    && sale_field_of("The payment time can't be in the future.") === 'paid_at' && sale_field_of("The payment time can't be before drop-off (Dec 8, 2026, 10:00 AM).") === 'paid_at');
$plain = payment_fieldset([], [], 'stack', 22000);
check('staff pick how it was paid: Cash, GCash or Cash + GCash, none picked at first',
    preg_match_all('~<label class="chip"><input type="radio" name="paid_by" value="(\w+)" required> ([^<]+)</label>~', $plain, $pills) === 3
    && $pills[1] === ['cash', 'gcash', 'both'] && $pills[2] === ['Cash', 'GCash', 'Cash + GCash'] && str_contains($plain, '<legend data-pay-by>Paid by</legend>'));
check('…the amount boxes and the GCash reference hidden until a method needs them, and no All cash',
    str_contains($plain, '<div class="pay-both" data-pay-both hidden>') && str_contains($plain, '<div class="field" data-pay-ref hidden>') && !str_contains($plain, 'data-fill'));
$byGcash = payment_fieldset([], ['paid_by' => 'gcash'], 'stack', 22000);
check('…GCash shows its reference, not the amount boxes', str_contains($byGcash, 'value="gcash" required checked>')
    && str_contains($byGcash, '<div class="field" data-pay-ref>') && str_contains($byGcash, 'data-pay-both hidden>'));
check('…Cash + GCash shows both', str_contains($box, 'value="both" required checked>') && str_contains($box, '<div class="pay-both" data-pay-both>')
    && str_contains($box, '<div class="field" data-pay-ref>'));
$forged = payment_fieldset([], ['paid_by' => ['cash']], 'stack') . payment_fieldset([], ['paid_by' => 'card'], 'stack');
check('…a forged method picks nothing', substr_count($forged, 'name="paid_by"') === 6 && !str_contains($forged, 'checked'));
$unpicked = payment_fieldset(['paid_by' => 'Choose Cash, GCash or Cash + GCash.'], [], 'stack', 22000, false, 'void_', 'refund');
check('a refund reads "Refunded by"; with no pick the form opens on the first pill, the message under the pills',
    str_contains($unpicked, '<legend data-pay-by>Refunded by</legend>') && str_contains($unpicked, 'id="void_paid_by-error"')
    && str_contains($unpicked, 'value="cash" required aria-describedby="void_paid_by-error" aria-invalid="true" autofocus>')
    && substr_count($unpicked, 'autofocus') === 1 && sale_field_of('Choose Cash, GCash or Cash + GCash.') === 'paid_by');
check('a line on the edit page remembers the count it started with', str_contains(order_item_row(['item_id' => 1, 'item_name' => 'Regular Full Service', 'price' => 20000], '2', 2), 'data-was="2"')
    && !str_contains($row(20000, '0'), 'data-was'));
check('a refused edit or cancel shows under its box', sale_field_of('Nothing changed.') === 'items' && sale_field_of('Enter the reason for cancelling.') === 'reason'
    && sale_field_of('Keep the reason to 500 characters or fewer.') === 'reason');
check('leaving an edit says the changes are lost', str_contains(leave_dialog('order', "Your changes aren't saved yet. If you leave, they're lost."), "Your changes aren&#039;t saved yet. If you leave, they&#039;re lost.")
    && str_contains(leave_dialog('order'), "It isn&#039;t saved yet."));
$refund = payment_fieldset([], ['cash' => '150.00'], 'stack', 20000, false, 'void_', 'refund');
check('a refund has no OR number, its own box ids and the amount to give back', !str_contains($refund, 'or_number') && str_contains($refund, 'id="void_cash" name="cash" value="150.00"')
    && str_contains($refund, 'id="void_payment" data-payment data-due="20000"') && str_contains($refund, '<legend class="visually-hidden">Refund</legend>'));
$either = payment_fieldset([], [], 'stack', 0, true, '', 'either');
check('a correction can pay or refund: its OR number box can be hidden', str_contains($either, '<div class="field" data-or>') && str_contains($either, '<legend data-pay-by>Paid by</legend>'));
check('a refused correction or void shows under its box', sale_field_of('Enter the reason for the correction.') === 'reason' && sale_field_of('Enter the reason for voiding.') === 'reason'
    && sale_field_of('Record the added payment of ₱200.00.') === 'paid_by' && sale_field_of('Record the refund of ₱200.00.') === 'paid_by');

// The promised ready time is Today or Tomorrow and a time in shop hours.
$slots = ready_time_slots();
check('ready times run every half hour from opening, then 6:50 PM, 10 minutes before closing', count($slots) === 25 && $slots[0] === '07:00' && $slots[1] === '07:30'
    && array_slice($slots, -3) === ['18:00', '18:30', '18:50']);
check('the hours customers read come from the same setting', shop()['hours'] === '7:00 AM – 7:00 PM');
$night = at('2026-12-10 00:31:00');
check('Today or Tomorrow at a time on the list', promised_from_form('today', '10:00', $night) == at('2026-12-10 10:00:00') && promised_from_form('tomorrow', '18:50', $night) == at('2026-12-11 18:50:00'));
check('no time, no promise', promised_from_form('today', '', $night) === null);
check('a time when the shop is closed, or off the list, is refused', throws(fn () => promised_from_form('today', '04:00', $night), 'Pick the ready time from the list.')
    && throws(fn () => promised_from_form('today', '18:45', $night), 'Pick the ready time from the list.') && throws(fn () => promised_from_form('monday', '09:00', $night), 'Pick the ready time from the list.'));
$field = fn (string $now): string => ready_time_field([], [], at($now), 'Optional. When the customer can pick it up.');
check('the field starts on Today with no time, and lists only shop hours', str_contains($field('2026-12-10 00:31:00'), 'value="today" checked')
    && str_contains($field('2026-12-10 00:31:00'), '<option value="" selected>No time</option>') && substr_count($field('2026-12-10 00:31:00'), '<option value="') === 26);
check('…and on Tomorrow from 6:50 PM on', str_contains($field('2026-12-10 18:49:00'), 'value="today" checked') && str_contains($field('2026-12-10 18:50:00'), 'value="tomorrow" checked'));
check('the details page starts on the current promise when the list can show it', promise_as_typed('2026-12-11 09:00:00', $night) === ['ready_day' => 'tomorrow', 'ready_time' => '09:00']
    && promise_as_typed('2026-12-10 18:50:00', $night) === ['ready_day' => 'today', 'ready_time' => '18:50']
    && promise_as_typed('2026-12-12 09:00:00', $night) === [] && promise_as_typed('2026-12-10 10:15:00', $night) === [] && promise_as_typed(null, $night) === []);
check('a refused ready time shows under its box', sale_field_of('Pick the ready time from the list.') === 'ready_time' && sale_field_of('The promised ready time must be after drop-off.') === 'ready_time');
// Since 2026-12-10: on the order's details, Save needs a time and its own Clear button removes the
// promise, so a Save with only the day picked can't clear an overdue promise unseen.
$noon = at('2026-12-10 12:00:00');
check("the details form's Clear removes the promise, whatever the list shows", promise_from_details(['clear' => '1', 'ready_day' => 'today', 'ready_time' => '17:00'], $noon) === null);
check('…its Save takes Today or Tomorrow at a time on the list', promise_from_details(['ready_day' => 'tomorrow', 'ready_time' => '09:00'], $noon) == at('2026-12-11 09:00:00'));
check('…and needs a time: no time, or nothing, is refused', throws(fn () => promise_from_details(['ready_day' => 'today', 'ready_time' => ''], $noon), 'Pick the ready time from the list.')
    && throws(fn () => promise_from_details([], $noon), 'Pick the ready time from the list.'));
check('…as is a forged list', throws(fn () => promise_from_details(['clear' => ['1'], 'ready_day' => ['today'], 'ready_time' => ['09:00']], $noon), 'Pick the ready time from the list.'));
$onDetails = ready_time_field([], [], $noon, 'After drop-off.', true);
check("on the details the list starts on \"Pick a time\" and can't be sent without one", str_contains($onDetails, '<option value="" selected>Pick a time</option>')
    && str_contains($onDetails, '<select id="ready_time" name="ready_time" required'));
check('…while on New order No time stays a choice', !str_contains($field('2026-12-10 00:31:00'), 'required') && !str_contains($field('2026-12-10 00:31:00'), 'Pick a time'));

// An action that can't be undone asks first (Mark Unclaimed on the order details).
$ask = confirm_dialog('unclaimed-dialog', 'Mark 30-01 Unclaimed?', "It can't be changed back. The order can still be released.", 'Mark Unclaimed');
check('an action that cannot be undone asks first', str_contains($ask, '<dialog class="dialog" id="unclaimed-dialog" aria-labelledby="unclaimed-dialog-title" aria-describedby="unclaimed-dialog-text">')
    && str_contains($ask, '<h2 id="unclaimed-dialog-title">Mark 30-01 Unclaimed?</h2>') && str_contains($ask, "It can&#039;t be changed back."));
check('…with leaving things as they are as the first answer', preg_match('/<form method="dialog">.*?<button class="btn btn-secondary" value="stay">Not now<\/button><button class="btn btn-danger" value="go">Mark Unclaimed<\/button>/s', $ask) === 1);
