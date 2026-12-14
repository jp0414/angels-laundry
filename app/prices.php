<?php
// The price list: what Order Entry offers, and the owner's changes on the Price list page.
// Prices are whole centavos here. null means "not set": the item stays on the list but can't be picked yet.

const ITEM_NAME_MAX = 80; // PriceList.item_name is VARCHAR(80)

// The columns every function below reads, and the list order: services first, then extras; within each, the
// full-service items, then the self-service ones, then those for both, each by item_id. Keeping each kind of sale
// together matters on the owner's list, where items added later (Comforter (Premium), Add Dry) would otherwise
// land far from their pair.
const PRICE_ITEM_COLUMNS = 'item_id, item_name, item_kind, applies_to, current_price, is_active';
const PRICE_LIST_ORDER = "item_kind = 'extra', FIELD(applies_to, 'full-service', 'self-service', 'both'), item_id";

// One PriceList row in the shape pages use: the price in centavos (or null) and is_active as a bool.
function price_item(array $row): array
{
    return [
        'item_id' => (int) $row['item_id'],
        'item_name' => $row['item_name'],
        'item_kind' => $row['item_kind'],
        'applies_to' => $row['applies_to'],
        'price' => to_centavos($row['current_price']),
        'is_active' => (bool) $row['is_active'],
    ];
}

// Every item, deactivated ones included, for the owner's Price list.
function list_price_items(PDO $db): array
{
    return array_map('price_item', $db->query('SELECT ' . PRICE_ITEM_COLUMNS . ' FROM PriceList ORDER BY ' . PRICE_LIST_ORDER)->fetchAll());
}

// What Order Entry offers for a 'full-service' or 'self-service' sale: the active items for that kind of
// sale or for both. Items with no price are included (price null), so the page can show them as not ready.
function items_for(PDO $db, string $saleType): array
{
    $q = $db->prepare('SELECT ' . PRICE_ITEM_COLUMNS . " FROM PriceList WHERE is_active = 1 AND applies_to IN (?, 'both') ORDER BY " . PRICE_LIST_ORDER);
    $q->execute([$saleType]);
    return array_map('price_item', $q->fetchAll());
}

// The names of the active items that have no price yet, for the owner's dashboard.
function items_without_price(PDO $db): array
{
    return $db->query('SELECT item_name FROM PriceList WHERE is_active = 1 AND current_price IS NULL ORDER BY ' . PRICE_LIST_ORDER)
        ->fetchAll(PDO::FETCH_COLUMN);
}

// A price in centavos, or null for "not set". Orders already recorded keep the price they were charged.
// An extra's price may be negative (see check_item_price()), so the item's kind is read first.
function set_item_price(PDO $db, int $itemId, ?int $price): void
{
    $kind = $db->prepare('SELECT item_kind FROM PriceList WHERE item_id = ?');
    $kind->execute([$itemId]);
    check_item_price($price, (string) $kind->fetchColumn());
    $db->prepare('UPDATE PriceList SET current_price = ? WHERE item_id = ?')
        ->execute([$price === null ? null : to_decimal($price), $itemId]);
}

// Returns the new item's id. $kind is 'service' or 'extra'; $appliesTo is 'full-service', 'self-service' or 'both'.
function add_price_item(PDO $db, string $name, string $kind, string $appliesTo, ?int $price): int
{
    $name = clean_item_name($name);
    if (!in_array($kind, ['service', 'extra'], true)) {
        throw new InvalidArgumentException('Choose service or extra.');
    }
    if (!in_array($appliesTo, ['full-service', 'self-service', 'both'], true)) {
        throw new InvalidArgumentException('Choose what the item is for.');
    }
    check_item_price($price, $kind);
    write_item_name($db, 'INSERT INTO PriceList (item_name, item_kind, applies_to, current_price) VALUES (?, ?, ?, ?)',
        [$name, $kind, $appliesTo, $price === null ? null : to_decimal($price)]);
    return (int) $db->lastInsertId();
}

// A new name shows everywhere the item appears, old e-receipts included (orders store the item, not its name).
function rename_price_item(PDO $db, int $itemId, string $name): void
{
    write_item_name($db, 'UPDATE PriceList SET item_name = ? WHERE item_id = ?', [clean_item_name($name), $itemId]);
}

// A deactivated item leaves Order Entry but stays on the owner's list and on old orders.
function set_item_active(PDO $db, int $itemId, bool $active): void
{
    $db->prepare('UPDATE PriceList SET is_active = ? WHERE item_id = ?')->execute([(int) $active, $itemId]);
}

// The name the owner typed, without surrounding spaces.
function clean_item_name(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        throw new InvalidArgumentException('Enter the item name.');
    }
    if (mb_strlen($name) > ITEM_NAME_MAX) {
        throw new InvalidArgumentException('Keep the item name to 80 characters or fewer.');
    }
    return $name;
}

// A service's price can't be negative. An extra's can: it takes money off the order, as Own detergent takes ₱15.00
// off each load when the customer brings their own (the shop's staff, 2026-12-09). priced_lines() keeps such a line
// to the order's loads.
function check_item_price(?int $price, string $kind): void
{
    if ($price !== null && $price < 0 && $kind !== 'extra') {
        throw new InvalidArgumentException("A service's price can't be negative.");
    }
}

// Which box on the owner's price form a refusal is about, so its message shows under it: 'name', 'kind', 'applies_to'
// or 'price'; anything else shows at the top of the form ('form'). Every refusal this file throws has its box
// (tests/test-prices.php reads them all from this file), so a reworded message can't drift to the top unnoticed.
function price_field_of(string $message): string
{
    return match ($message) {
        'Enter the item name.', 'Keep the item name to 80 characters or fewer.', 'An item with that name already exists.' => 'name',
        'Choose service or extra.' => 'kind',
        'Choose what the item is for.' => 'applies_to',
        'Enter the price in pesos, like 150 or 150.50.', "A service's price can't be negative." => 'price',
        default => 'form',
    };
}

// The owner's price box: blank means "not set"; a leading minus ("-15" or "−15") takes money off, for an extra;
// anything else parse_money() can't read is refused. parse_money() itself never takes a minus: payments can't.
function price_from_field(string $text): ?int
{
    $text = trim($text);
    if ($text === '') {
        return null;
    }
    $negative = preg_match('/^[-−]/u', $text) === 1;
    $price = parse_money($negative ? preg_replace('/^[-−]\s*/u', '', $text) : $text);
    if ($price === null) {
        throw new InvalidArgumentException('Enter the price in pesos, like 150 or 150.50.');
    }
    return $negative ? -$price : $price;
}

// Runs a statement that writes an item name. The name column ignores capitals, so "bleach" collides with
// "Bleach". MySQL reports that as error 1062 (duplicate key), which becomes the owner's message.
// An item keeping its own name, with only the capitals changed, collides with nothing.
function write_item_name(PDO $db, string $sql, array $params): void
{
    try {
        $db->prepare($sql)->execute($params);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) === 1062) {
            throw new InvalidArgumentException('An item with that name already exists.');
        }
        throw $e;
    }
}
