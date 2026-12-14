<?php
// The owner's Price list: every item with its price. Edit opens one item in place to change its name and
// price; the owner can also add an item, and deactivate or reactivate one. Nothing is ever deleted, and
// orders already recorded keep the price they were charged.
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'owner');

// What each "For" value reads as.
$forLabels = ['full-service' => 'Full service', 'self-service' => 'Self-service', 'both' => 'Both'];

$items = array_column(list_price_items($db), null, 'item_id'); // item_id => item, in PRICE_LIST_ORDER
$openId = get_param('edit');   // the item whose Edit panel is open; an id that isn't on the list opens nothing
$errors = [];                  // field => message, for the form that came back
$cameBack = '';                // 'edit' or 'add': that form came back with a message and keeps what was typed

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $form = $action === 'add' ? 'add' : 'edit';
    if ($form === 'edit') {
        $item = $items[post('item_id')] ?? null;
        if ($item === null) {
            not_found_page("That item doesn't exist.", ['me' => $me, 'active' => 'prices']);
        }
        $openId = (string) $item['item_id'];
    }

    if (!use_form_token(post('token'))) {
        $errors['form'] = 'This form was already sent or has expired. Please try again.';
        $cameBack = $form;
    } else {
        try {
            if ($action === 'save') {
                // The name and the price are saved together, or neither is.
                in_transaction($db, function () use ($db, $item): void {
                    rename_price_item($db, $item['item_id'], post('name'));
                    set_item_price($db, $item['item_id'], price_from_field(post('price')));
                });
                flash(trim(post('name')) . ' saved.');
            } elseif ($action === 'deactivate') {
                set_item_active($db, $item['item_id'], false);
                flash($item['item_name'] . ' deactivated. It no longer shows in Order Entry.');
            } elseif ($action === 'reactivate') {
                set_item_active($db, $item['item_id'], true);
                flash($item['item_name'] . ' reactivated.');
            } elseif ($action === 'add') {
                add_price_item($db, post('name'), post('kind'), post('applies_to'), price_from_field(post('price')));
                flash(trim(post('name')) . ' added.');
            }
            // Back to the top, where the message shows. "#top" also stops the browser from carrying
            // the form's "#item-…" over to this page.
            redirect('owner/prices.php#top');
        } catch (InvalidArgumentException $e) {
            $errors[price_field_of($e->getMessage())] = $e->getMessage();
            $cameBack = $form;
        }
    }
}

$open = $items[$openId] ?? null;
$groups = [
    'services' => ['Services', array_filter($items, fn ($i) => $i['item_kind'] === 'service')],
    'extras' => ['Extras', array_filter($items, fn ($i) => $i['item_kind'] === 'extra')],
];
$editErrors = $cameBack === 'edit' ? $errors : [];
$addErrors = $cameBack === 'add' ? $errors : [];
// What a field shows: what was typed when its form came back, else $default.
$typed = fn (string $form, string $name, string $default = '') => $cameBack === $form ? post($name) : $default;

page_header('Price list', ['me' => $me, 'active' => 'prices', 'narrow' => true]);
?>
<p class="page-note">A price change applies only to orders recorded after it.</p>

<?php foreach ($groups as $key => [$title, $rows]): ?>
<section class="price-group" aria-labelledby="<?= $key ?>-title">
    <h2 id="<?= $key ?>-title"><?= e($title) ?></h2>
    <table class="table price-table">
        <thead>
            <tr>
                <th scope="col">Item</th>
                <th scope="col" class="price-for">For</th>
                <th scope="col" class="price-amount">Price</th>
                <th scope="col" class="price-action"><span class="visually-hidden">Change</span></th>
            </tr>
        </thead>
        <tbody>
<?php foreach ($rows as $id => $item):
    $isOpen = $open !== null && $id === $open['item_id']; ?>
            <tr id="item-<?= $id ?>" class="price-row<?= $isOpen ? ' is-open' : '' ?><?= $item['is_active'] ? '' : ' is-off' ?>">
                <th scope="row" class="price-name"><?= e($item['item_name']) ?><?= $item['is_active'] ? '' : ' ' . badge('Deactivated') ?></th>
                <td class="price-for"><?= e($forLabels[$item['applies_to']]) ?></td>
                <td class="price-amount"><?php if ($item['price'] === null): ?><?= badge('Not set') ?><?php elseif ($item['price'] === 0): ?>Included<?php else: ?><?= e(peso($item['price'])) ?><?php endif; ?></td>
                <td class="price-action">
<?php if ($isOpen): ?>
                    <a class="btn btn-quiet" href="<?= e(url('owner/prices.php')) ?>#item-<?= $id ?>">Close<span class="visually-hidden"> <?= e($item['item_name']) ?></span></a>
<?php else: ?>
                    <a class="btn btn-quiet" href="<?= e(url('owner/prices.php?edit=' . $id)) ?>#item-<?= $id ?>"><?= $item['price'] === null ? 'Set price' : 'Edit' ?><span class="visually-hidden"> <?= e($item['item_name']) ?></span></a>
<?php endif; ?>
                </td>
            </tr>
<?php if ($isOpen): ?>
            <tr class="price-panel">
                <td colspan="4">
                    <form method="post" action="<?= e(url('owner/prices.php')) ?>#item-<?= $id ?>" data-once>
                        <input type="hidden" name="token" value="<?= e(form_token()) ?>">
                        <input type="hidden" name="item_id" value="<?= $id ?>">
<?php if (isset($editErrors['form'])): ?>
                        <div class="alert alert-error" role="alert"><?= e($editErrors['form']) ?></div>
<?php endif; ?>
                        <div class="form-grid">
                            <div class="field">
                                <label for="edit-name">Name</label>
                                <input id="edit-name" name="name" value="<?= e($typed('edit', 'name', $item['item_name'])) ?>" maxlength="80" required autocomplete="off"<?= field_attrs($editErrors, 'name', 'edit-name', true) ?>>
                                <?= field_message($editErrors, 'name', 'edit-name') ?>
                                <p class="hint" id="edit-name-hint">The new name also shows on old e-receipts. For a different product, add a new item instead.</p>
                            </div>
                            <div class="field">
                                <label for="edit-price">Price in pesos</label>
                                <input id="edit-price" name="price" value="<?= e($typed('edit', 'price', $item['price'] === null ? '' : to_decimal($item['price']))) ?>" inputmode="<?= ($item['price'] ?? 0) < 0 ? 'text' : 'decimal' ?>" autocomplete="off"<?= field_attrs($editErrors, 'price', 'edit-price', true) ?>>
                                <?= field_message($editErrors, 'price', 'edit-price') ?>
                                <p class="hint" id="edit-price-hint">Blank if it isn't set yet; 0 = included.<?= $item['item_kind'] === 'extra' ? ' A minus takes money off, as for Own detergent.' : '' ?></p>
                            </div>
                        </div>
                        <div class="panel-actions">
                            <button type="submit" name="action" value="save" class="btn btn-primary">Save changes</button>
<?php if ($item['is_active']): ?>
                            <button type="submit" name="action" value="deactivate" class="btn btn-danger" formnovalidate>Deactivate</button>
<?php else: ?>
                            <button type="submit" name="action" value="reactivate" class="btn btn-secondary" formnovalidate>Reactivate</button>
<?php endif; ?>
                        </div>
                    </form>
                </td>
            </tr>
<?php endif; ?>
<?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endforeach; ?>

<section class="price-add" id="add" aria-labelledby="add-title">
    <h2 id="add-title">Add an item</h2>
    <form class="card form-grid" method="post" action="<?= e(url('owner/prices.php')) ?>#add" data-once>
        <input type="hidden" name="token" value="<?= e(form_token()) ?>">
        <input type="hidden" name="action" value="add">
<?php if (isset($addErrors['form'])): ?>
        <div class="alert alert-error form-wide" role="alert"><?= e($addErrors['form']) ?></div>
<?php endif; ?>
        <div class="field">
            <label for="add-name">Name</label>
            <input id="add-name" name="name" value="<?= e($typed('add', 'name')) ?>" maxlength="80" required autocomplete="off"<?= field_attrs($addErrors, 'name', 'add-name', false) ?>>
            <?= field_message($addErrors, 'name', 'add-name') ?>
        </div>
        <fieldset class="field">
            <legend>Kind</legend>
            <div class="cluster">
<?php foreach (['service' => 'Service', 'extra' => 'Extra'] as $value => $label): ?>
                <label class="check"><input type="radio" name="kind" value="<?= $value ?>" required<?= $typed('add', 'kind') === $value ? ' checked' : '' ?><?= field_attrs($addErrors, 'kind', 'add-kind', false) ?>> <?= $label ?></label>
<?php endforeach; ?>
            </div>
            <?= field_message($addErrors, 'kind', 'add-kind') ?>
        </fieldset>
        <div class="field">
            <label for="add-for">For</label>
            <select id="add-for" name="applies_to" required<?= field_attrs($addErrors, 'applies_to', 'add-for', false) ?>>
                <option value="">Choose…</option>
<?php foreach ($forLabels as $value => $label): ?>
                <option value="<?= $value ?>"<?= $typed('add', 'applies_to') === $value ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
            </select>
            <?= field_message($addErrors, 'applies_to', 'add-for') ?>
        </div>
        <div class="field">
            <label for="add-price">Price in pesos</label>
            <input id="add-price" name="price" value="<?= e($typed('add', 'price')) ?>" inputmode="decimal" autocomplete="off"<?= field_attrs($addErrors, 'price', 'add-price', true) ?>>
            <?= field_message($addErrors, 'price', 'add-price') ?>
            <p class="hint" id="add-price-hint">Blank if it isn't set yet; 0 = included. For an extra, a minus takes money off, as for Own detergent.</p>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-secondary">Add item</button>
        </div>
    </form>
</section>
<?php page_footer();
