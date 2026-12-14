<?php
// The parts the staff's sale forms share: Order Entry (staff/order-new.php), the self-service sale
// (staff/selfservice-new.php), Edit or cancel (staff/order-edit.php) and Correct or void (staff/correct.php); Record
// payment and Release use the payment boxes and sale_field_of() too.
// assets/js/order-form.js counts the lines; assets/js/app.js checks the payment.

// Which box a refusal is about, so its message shows under that box. Anything else shows at the top of the form.
function sale_field_of(string $message): string
{
    return match (true) {
        $message === 'Enter an 11-digit mobile number starting with 09.' => 'contact_no',
        $message === "Enter the customer's name.", $message === 'Keep the name under 120 characters.' => 'customer_name',
        $message === 'Enter a quantity from 1 to 99.', $message === 'That item is not on the price list.',
        $message === 'Pick at least one service.', $message === 'Pick at least one item.',
        $message === 'The order total must be more than ₱0.', $message === 'The sale total must be more than ₱0.',
        str_ends_with($message, ' is not offered for this kind of order.'), str_ends_with($message, ' has no price yet.'),
        $message === 'Nothing changed.' => 'items',
        $message === 'Enter the reason for cancelling.', $message === 'Enter the reason for the correction.', $message === 'Enter the reason for voiding.',
        $message === 'Keep the reason to 500 characters or fewer.' => 'reason',
        $message === 'Pick the ready time from the list.', $message === 'The promised ready time must be after drop-off.' => 'ready_time',
        $message === 'Enter the drop-off date and time from the paper receipt.', $message === "The drop-off time can't be in the future.",
        $message === 'Enter the date and time of the sale from the paper receipt.', $message === "The sale time can't be in the future." => 'received_at',
        $message === 'Enter the OR number from the paper receipt.' => 'paper_or',
        $message === 'Enter the OR number.' => 'or_number',
        $message === 'Choose Cash, GCash or Cash + GCash.',
        str_starts_with($message, 'Record the added payment of '), str_starts_with($message, 'Record the refund of '),
        str_starts_with($message, 'The amount changed to ') => 'paid_by',
        $message === 'Enter the cash amount in pesos, like 150 or 150.50.', str_starts_with($message, 'Cash plus GCash must equal') => 'cash',
        $message === 'Enter the GCash amount in pesos, like 150 or 150.50.' => 'gcash',
        $message === 'Enter the GCash reference number.' => 'gcash_ref',
        $message === 'Enter the date and time the payment was taken.', $message === "The payment time can't be in the future.",
        str_starts_with($message, "The payment time can't be before drop-off") => 'paid_at',
        $message === 'Choose how the claimant showed the order is theirs.' => 'proof',
        $message === 'Type the code on the basket slip, like 2907 or 29-07.',
        str_starts_with($message, 'You typed ') && str_ends_with($message, 'Check the code on the basket slip.') => 'code',
        $message === 'Enter the date and time the order was released.', $message === "The release time can't be in the future.",
        str_starts_with($message, "The release time can't be before") => 'released_at',
        default => 'form',
    };
}

// The price list items of a kind of sale as ['service' => [...], 'extra' => [...]], in price-list order.
function items_by_kind(array $items): array
{
    $groups = ['service' => [], 'extra' => []];
    foreach ($items as $item) {
        $groups[$item['item_kind']][] = $item;
    }
    return $groups;
}

// One counted line: the item's name over its price (and, from order-form.js, the line's amount), beside a
// − / count / + stepper. A service then says what it includes, from the rate board in config/shop.php. An item with
// no price yet can't be counted; an item priced ₱0 is "Included"; an item priced below 0 (Own detergent) reads as
// money off each load, and order-form.js keeps its count to the order's loads: the services' counts (data-load).
// $typed is what was in the box when a refused form came back. $was is the count the order already has (Edit or
// cancel), so order-form.js asks before leaving only when a count was changed.
function order_item_row(array $item, string $typed, int $was = 0): string
{
    $id = $item['item_id'];
    $name = e($item['item_name']);
    $price = $item['price'];
    $off = $price === null ? ' disabled' : '';
    $count = preg_match('/^[0-9]{1,3}$/', $typed) ? $typed : '0';
    $priceText = match (true) {
        $price === null => 'Price not set',
        $price === 0 => 'Included',
        $price < 0 => 'less ' . e(peso(-$price)) . ' a load',
        default => e(peso($price)) . ' each',
    };
    $includes = shop()['inclusions'][$id] ?? null;
    return '<div class="item-row' . ($price === null ? ' is-off' : '') . '">'
        . '<label class="item-name" for="qty-' . $id . '">' . $name . '</label>'
        . '<p class="item-price" id="qty-' . $id . '-price">' . $priceText . '<span class="item-amount money" data-amount></span></p>'
        . ($includes === null ? '' : '<p class="item-includes" id="qty-' . $id . '-includes">' . dot_list($includes) . '</p>')
        . '<div class="stepper">'
        . '<button type="button" tabindex="-1" data-step="-1" aria-controls="qty-' . $id . '" aria-label="One less ' . $name . '"' . $off . '>' . icon('minus') . '</button>'
        . '<input id="qty-' . $id . '" name="qty[' . $id . ']" type="number" inputmode="numeric" min="0" max="99" step="1" value="' . e($count) . '"'
        . ' aria-describedby="qty-' . $id . '-price' . ($includes === null ? '' : ' qty-' . $id . '-includes') . '"' . ($price === null ? ' disabled' : ' data-price="' . $price . '"') . ($price !== null && $price < 0 ? ' data-loads-cap' : '') . (($item['item_kind'] ?? '') === 'service' ? ' data-load' : '')
        . ($was > 0 ? ' data-was="' . $was . '"' : '') . '>'
        . '<button type="button" tabindex="-1" data-step="1" aria-controls="qty-' . $id . '" aria-label="One more ' . $name . '"' . $off . '>' . icon('plus') . '</button>'
        . '</div>'
        . '</div>';
}

// The payment boxes: the OR number, then "Paid by", three pills: Cash, GCash, or Cash + GCash.
// Paid all one way, the amount is the amount due and nothing is typed; Cash + GCash opens the two amount boxes and
// the line that checks them against the amount due ([data-pay-both]). The GCash reference ([data-pay-ref]) shows
// for GCash and for Cash + GCash. app.js shows each part as the pick changes; the page starts on the pick typed.
// $typed holds what was typed in them; $class styles the fieldset for its page. $due is in centavos, and a page
// script may change it as the sale changes (order-form.js does). It goes back with the form as due (app.js keeps it
// in step), so a Cash or GCash pick is saved only for the amount staff saw. A box with a message gets the focus, so
// the page opens on it; with no pick, the first pill does.
// $prefix keeps the box ids apart when a page has two sets (Correct or void). $kind is 'payment'; 'refund', money
// handed back, with no OR number, "Refunded by"; or 'either', a correction's difference, whose OR number box and
// "Paid by" order-form.js turn into a refund's when the customer gets money back. Hidden, an 'either' set is also
// disabled, so its boxes aren't checked or sent.
function payment_fieldset(array $errors, array $typed, string $class, int $due = 0, bool $hidden = false, string $prefix = '', string $kind = 'payment'): string
{
    $value = fn (string $name): string => e(is_string($typed[$name] ?? null) ? $typed[$name] : ''); // a forged list is blank
    $attrs = fn (string $name, bool $hint): string => field_attrs($errors, $name, $prefix . $name, $hint) . (isset($errors[$name]) ? ' autofocus' : '');
    $legend = ['payment' => 'Payment', 'refund' => 'Refund', 'either' => 'Payment or refund'][$kind];
    $by = in_array($typed['paid_by'] ?? null, PAID_BY, true) ? $typed['paid_by'] : '';
    $pills = '';
    foreach (['cash' => 'Cash', 'gcash' => 'GCash', 'both' => 'Cash + GCash'] as $method => $label) {
        $pills .= '<label class="chip"><input type="radio" name="paid_by" value="' . $method . '" required' . ($by === $method ? ' checked' : '')
            . ($method === 'cash' ? $attrs('paid_by', false) : field_attrs($errors, 'paid_by', $prefix . 'paid_by', false)) . '> ' . $label . '</label>';
    }
    ob_start();
    ?>
<fieldset class="<?= e($class) ?>" id="<?= e($prefix) ?>payment" data-payment data-due="<?= $due ?>"<?= $hidden ? ' hidden' : '' ?><?= $hidden && $kind === 'either' ? ' disabled' : '' ?>>
    <legend class="visually-hidden"><?= $legend ?></legend>
    <input type="hidden" name="due" value="<?= $due ?>">
<?php if ($kind !== 'refund'): ?>
    <div class="field"<?= $kind === 'either' ? ' data-or' : '' ?>>
        <label for="<?= e($prefix) ?>or_number">OR number</label>
        <input id="<?= e($prefix) ?>or_number" name="or_number" value="<?= $value('or_number') ?>" inputmode="numeric" autocomplete="off" maxlength="40" required<?= $attrs('or_number', true) ?>>
        <?= field_message($errors, 'or_number', $prefix . 'or_number') ?>
        <p class="hint" id="<?= e($prefix) ?>or_number-hint">From the paper order form, like 0033.</p>
    </div>
<?php endif; ?>
    <fieldset class="field">
        <legend data-pay-by><?= $kind === 'refund' ? 'Refunded by' : 'Paid by' ?></legend>
        <div class="pay-methods"><?= $pills ?></div>
        <?= field_message($errors, 'paid_by', $prefix . 'paid_by') ?>
    </fieldset>
    <div class="pay-both" data-pay-both<?= $by === 'both' ? '' : ' hidden' ?>>
        <div class="pay-split">
            <div class="field">
                <label for="<?= e($prefix) ?>cash">Cash</label>
                <input id="<?= e($prefix) ?>cash" name="cash" value="<?= $value('cash') ?>" inputmode="decimal" autocomplete="off" placeholder="0.00"<?= $attrs('cash', false) ?>>
            </div>
            <div class="field">
                <label for="<?= e($prefix) ?>gcash">GCash</label>
                <input id="<?= e($prefix) ?>gcash" name="gcash" value="<?= $value('gcash') ?>" inputmode="decimal" autocomplete="off" placeholder="0.00"<?= $attrs('gcash', false) ?>>
            </div>
        </div>
        <?= field_message($errors, 'cash', $prefix . 'cash') ?>
        <?= field_message($errors, 'gcash', $prefix . 'gcash') ?>
        <p class="pay-check" data-pay-check aria-live="polite">Cash + GCash must equal the total.</p>
    </div>
    <div class="field" data-pay-ref<?= $by === 'gcash' || $by === 'both' ? '' : ' hidden' ?>>
        <label for="<?= e($prefix) ?>gcash_ref">GCash reference</label>
        <input id="<?= e($prefix) ?>gcash_ref" name="gcash_ref" value="<?= $value('gcash_ref') ?>" autocomplete="off" maxlength="60"<?= $attrs('gcash_ref', true) ?>>
        <?= field_message($errors, 'gcash_ref', $prefix . 'gcash_ref') ?>
        <p class="hint" id="<?= e($prefix) ?>gcash_ref-hint">The Ref No. on the GCash receipt.</p>
    </div>
</fieldset>
<?php
    return (string) ob_get_clean();
}

// The times staff can pick for a promised ready time, as 'H:i': every 30 minutes from
// opening while at least half an hour before closing, then 10 minutes before closing. With the shop's hours, '07:00',
// '07:30' … '18:30', then '18:50': 25 in all.
function ready_time_slots(): array
{
    $minutes = fn (string $at): int => (int) substr($at, 0, 2) * 60 + (int) substr($at, 3, 2);
    $clock = fn (int $at): string => sprintf('%02d:%02d', intdiv($at, 60), $at % 60);
    $closes = $minutes(shop()['closes']);
    $slots = [];
    for ($at = $minutes(shop()['opens']); $at <= $closes - 30; $at += 30) {
        $slots[] = $clock($at);
    }
    $slots[] = $clock($closes - 10);
    return $slots;
}

// The promised ready time from the form's two fields: ready_day, 'today' or 'tomorrow' in Manila, counted from $now
// (when the form is sent, also for an order entered late from paper), and ready_time, a time from ready_time_slots().
// No time means no promise (null); anything else is refused. That it comes after drop-off is checked where it is saved.
function promised_from_form(string $day, string $time, DateTimeImmutable $now): ?DateTimeImmutable
{
    if (trim($time) === '') {
        return null;
    }
    if (!in_array($day, ['today', 'tomorrow'], true) || !in_array($time, ready_time_slots(), true)) {
        throw new InvalidArgumentException('Pick the ready time from the list.');
    }
    $date = $now->setTimezone(new DateTimeZone('Asia/Manila'));
    if ($day === 'tomorrow') {
        $date = $date->modify('+1 day');
    }
    return $date->setTime((int) substr($time, 0, 2), (int) substr($time, 3, 2));
}

// The promised ready time on New order and on the order's details: the day as two radio
// chips, Today and Tomorrow, then the times in shop hours. It starts on Today, or on Tomorrow from the last time on
// the list (6:50 PM) on, with no time chosen; $typed keeps a sent-back ready_day and ready_time. A refusal shows under
// the list (field ready_time), then $hint. On New order "No time" is a choice: no promise. On the details ($required)
// the list starts on "Pick a time" and can't be sent without one: the promise has its own Clear button there.
// Plain form controls: nothing here needs JavaScript.
function ready_time_field(array $typed, array $errors, DateTimeImmutable $now, string $hint, bool $required = false): string
{
    $slots = ready_time_slots();
    $now = $now->setTimezone(new DateTimeZone('Asia/Manila'));
    $day = in_array($typed['ready_day'] ?? null, ['today', 'tomorrow'], true) ? $typed['ready_day']
        : ($now->format('H:i') >= end($slots) ? 'tomorrow' : 'today');
    $time = is_string($typed['ready_time'] ?? null) && in_array($typed['ready_time'], $slots, true) ? $typed['ready_time'] : '';
    $html = '<fieldset class="field ready-when"><legend>Promised ready time</legend><div class="ready-days">';
    foreach (['today' => 'Today', 'tomorrow' => 'Tomorrow'] as $value => $label) {
        $html .= '<label class="chip"><input type="radio" name="ready_day" value="' . $value . '"'
            . ($day === $value ? ' checked' : '') . '> ' . $label . '</label>';
    }
    $html .= '</div><label class="visually-hidden" for="ready_time">Time</label>'
        . '<select id="ready_time" name="ready_time"' . ($required ? ' required' : '') . field_attrs($errors, 'ready_time', 'ready_time', true)
        . (isset($errors['ready_time']) ? ' autofocus' : '') . '>'
        . '<option value=""' . ($time === '' ? ' selected' : '') . '>' . ($required ? 'Pick a time' : 'No time') . '</option>';
    foreach ($slots as $slot) {
        $html .= '<option value="' . $slot . '"' . ($time === $slot ? ' selected' : '') . '>'
            . DateTimeImmutable::createFromFormat('!H:i', $slot)->format('g:i A') . '</option>';
    }
    return $html . '</select>' . field_message($errors, 'ready_time', 'ready_time')
        . '<p class="hint" id="ready_time-hint">' . e($hint) . '</p></fieldset>';
}

// The promise the order's details send (orders/view.php, to staff/status.php): its Clear button (clear=1) removes it,
// giving null; Save needs Today or Tomorrow and a time on the list. A Save with no time is refused, so it can't clear
// a promise the list couldn't show, such as one overdue since an earlier day (fixed 2026-12-10).
function promise_from_details(array $form, DateTimeImmutable $now): ?DateTimeImmutable
{
    $text = fn (string $name): string => is_string($form[$name] ?? null) ? $form[$name] : ''; // a forged list is blank
    if ($text('clear') === '1') {
        return null;
    }
    if (trim($text('ready_time')) === '') {
        throw new InvalidArgumentException('Pick the ready time from the list.');
    }
    return promised_from_form($text('ready_day'), $text('ready_time'), $now);
}

// An order's saved promise as ready_time_field()'s $typed, so "Change the ready time" starts on it: ['ready_day' =>
// 'tomorrow', 'ready_time' => '09:00']. A promise the field can't show (another day, or a time off the list, saved
// before 2026-12-10) gives [], and the field starts as on New order; the page shows the promise above it.
function promise_as_typed(?string $promised, DateTimeImmutable $now): array
{
    if ($promised === null) {
        return [];
    }
    $zone = new DateTimeZone('Asia/Manila');
    $at = new DateTimeImmutable($promised, $zone);
    $today = $now->setTimezone($zone);
    $day = array_search($at->format('Y-m-d'), ['today' => $today->format('Y-m-d'), 'tomorrow' => $today->modify('+1 day')->format('Y-m-d')], true);
    return $day !== false && in_array($at->format('H:i'), ready_time_slots(), true) ? ['ready_day' => $day, 'ready_time' => $at->format('H:i')] : [];
}

// A question asked before an action that can't be undone (Mark Unclaimed on the order details): app.js opens it when
// the form with data-confirm="$id" is sent, and sends it only on $yes. Leaving things as they are is the first answer,
// so it gets the focus when the dialog opens, and Escape does the same. Without JavaScript the form sends at once.
function confirm_dialog(string $id, string $title, string $text, string $yes): string
{
    return '<dialog class="dialog" id="' . e($id) . '" aria-labelledby="' . e($id) . '-title" aria-describedby="' . e($id) . '-text">'
        . '<form method="dialog">'
        . '<h2 id="' . e($id) . '-title">' . e($title) . '</h2>'
        . '<p id="' . e($id) . '-text">' . e($text) . '</p>'
        . '<div class="dialog-actions">'
        . '<button class="btn btn-secondary" value="stay">Not now</button>'
        . '<button class="btn btn-danger" value="go">' . e($yes) . '</button>'
        . '</div>'
        . '</form>'
        . '</dialog>';
}

// The question asked before an unsaved order or sale is lost: order-form.js opens it when staff tap a link or
// Sign out with something entered. $what is 'order' or 'sale'; $text says what is lost (Edit or cancel: the changes).
// Keeping it is the first answer, so it gets the focus when the dialog opens, and Escape keeps it too.
function leave_dialog(string $what, string $text = "It isn't saved yet. If you leave, what you entered is lost."): string
{
    return '<dialog class="dialog" id="leave-dialog" aria-labelledby="leave-title" aria-describedby="leave-text">'
        . '<form method="dialog">'
        . '<h2 id="leave-title">Leave this ' . e($what) . '?</h2>'
        . '<p id="leave-text">' . e($text) . '</p>'
        . '<div class="dialog-actions">'
        . '<button class="btn btn-secondary" value="stay">Keep editing</button>'
        . '<button class="btn btn-danger" value="leave">Leave without saving</button>'
        . '</div>'
        . '</form>'
        . '</dialog>';
}
