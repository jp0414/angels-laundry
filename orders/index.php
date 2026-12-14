<?php
// The order history, for staff and the owner: full-service orders that are claimed, cancelled
// or voided, and every self-service sale, in two tabs (since 2026-12-10): Orders, the tab the page
// opens on, and Self-service sales (?show=self-service), each showing its count, the most recently closed first, 30
// to a page. A drop-off day (a sale's day on its tab) keeps the open tab, and the tiles count that day. A search by
// name, contact number or order code finds orders only, so it shows one list with no tab open. Each card opens the
// sale's details (orders/view.php).
require __DIR__ . '/../app/bootstrap.php';

$db = db();
$me = require_role($db, 'staff', 'owner');
$now = now();
$isStaff = $me['role'] === 'staff';

$query = trim(get_param('q'));
$date = trim(get_param('date'));
$tab = history_tab(get_param('show'));
$errors = []; // 'q' or 'date' => why the search was refused; the open tab's whole list shows instead
try {
    $history = order_history($db, ['q' => $query, 'date' => $date, 'kind' => $query === '' ? $tab : '', 'page' => get_param('page')], $now);
    $counts = history_counts($db, $date);
    $filtered = $query !== '' || $date !== '';
} catch (InvalidArgumentException $e) {
    $errors[$e->getMessage() === 'Pick a date.' ? 'date' : 'q'] = $e->getMessage();
    $history = order_history($db, ['kind' => $tab, 'page' => get_param('page')], $now);
    $counts = history_counts($db, '');
    $filtered = false;
}
$searching = $filtered && $query !== ''; // by name, number or code: orders only, with no tab open
$open = $searching ? null : $tab;
$day = $filtered ? $date : '';           // the day the tiles count and keep

// What the search looked for, as staff read it, as HTML: 'name "liza manalo"', "0918 111 2222", "code 08-01",
// "dropped off Dec 8, 2026" ("sold Dec 8, 2026" on the sales tab). A contact number, a code or a date stays whole,
// never broken across lines; a name may wrap between its words, so a long one still fits a narrow phone.
$whole = fn (string $text): string => str_replace(' ', "\u{00A0}", e($text));
$sought = [];
if ($searching) {
    $sought[] = order_query($query)['name'] !== null ? e(describe_order_query($query)) : $whole(describe_order_query($query));
}
if ($filtered && $date !== '') {
    $sought[] = $whole(($open === 'self-service' ? 'sold ' : 'dropped off ') . (new DateTimeImmutable($date))->format('M j, Y'));
}
// This list's address inside the app at another of its pages, keeping the tab and the search.
$listPath = function (int $page) use ($filtered, $query, $date, $tab): string {
    $params = array_filter([
        'show' => $tab === 'self-service' ? $tab : '',
        'q' => $filtered ? $query : '',
        'date' => $filtered ? $date : '',
        'page' => $page > 1 ? (string) $page : '',
    ], fn (string $value): bool => $value !== '');
    return 'orders/' . ($params === [] ? '' : '?' . http_build_query($params));
};
['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages] = $history;
remember_history_path($listPath($page)); // where the details opened from here go back to

page_header('Order history', $isStaff ? ['me' => $me, 'active' => 'history'] : ['me' => $me, 'active' => 'history', 'narrow' => true]);
?>
<div class="history-search" role="search">
    <form class="search" id="history-search" method="get" action="<?= e(url('orders/')) ?>">
<?php if ($tab === 'self-service'): /* a search from the sales tab, and Show all after it, return to it */ ?>
        <input type="hidden" name="show" value="self-service">
<?php endif; ?>
        <label class="visually-hidden" for="q">Name, contact number or order code</label>
        <input id="q" name="q" type="search" value="<?= e($query) ?>" placeholder="Name, number or code" enterkeyhint="search" autocomplete="off" maxlength="120"<?= field_attrs($errors, 'q', 'q', false) ?>>
        <button class="search-go" type="submit"><?= icon('search') ?><span class="visually-hidden">Search</span></button>
    </form>
<?php if (isset($errors['q'])): ?>
    <div class="alert alert-error search-error" id="q-error" role="alert"><?= e($errors['q']) ?></div>
<?php endif; ?>
    <?php /* The day belongs to the same form (form="history-search"), so either button sends both. */ ?>
    <div class="field history-date">
        <label for="date"><?= $open === 'self-service' ? 'Sold on' : 'Dropped off on' ?></label>
        <input id="date" name="date" type="date" form="history-search" value="<?= e($date) ?>" max="<?= e($now->format('Y-m-d')) ?>"<?= field_attrs($errors, 'date', 'date', false) ?>>
        <button class="btn btn-secondary" type="submit" form="history-search">Show</button>
    </div>
<?php if (isset($errors['date'])): ?>
    <div class="alert alert-error search-error" id="date-error" role="alert"><?= e($errors['date']) ?></div>
<?php endif; ?>
</div>

<?php if ($counts['orders'] + $counts['self-service'] === 0 && !$filtered): ?>
<section class="empty">
    <h2>No history yet</h2>
    <p>Orders show here once they're claimed, cancelled or voided. Self-service sales show as soon as they're made.</p>
</section>
<?php else: ?>
<?= history_tabs($counts, $open, $day) ?>
<section class="orders" aria-labelledby="history-title">
<?php if ($filtered): ?>
    <div class="list-head">
        <h2 id="history-title">Search results</h2>
        <a class="btn btn-quiet" href="<?= e(url(history_tab_url($tab))) ?>">Show all</a>
    </div>
<?php else: /* the open tab shows its name, with its count */ ?>
    <h2 class="visually-hidden" id="history-title"><?= $tab === 'self-service' ? 'Self-service sales' : 'Orders' ?></h2>
<?php endif; ?>
<?php if ($total === 0): ?>
    <div class="empty">
<?php if ($filtered): ?>
        <h3>Nothing found for <?= implode(', ', $sought) ?></h3>
<?php else: ?>
        <h3><?= $tab === 'self-service' ? 'No self-service sales yet' : 'No closed orders yet' ?></h3>
<?php endif; ?>
<?php if ($open === 'self-service'): ?>
        <p>Self-service sales show here as soon as they're made.</p>
<?php elseif ($isStaff && $searching): ?>
        <p>Orders show here once they're claimed, cancelled or voided.</p>
        <a class="btn btn-secondary" href="<?= e(url('staff/?' . http_build_query(['q' => $query]))) ?>">Search orders not yet claimed</a>
<?php elseif ($isStaff): ?>
        <p>Orders show here once they're claimed, cancelled or voided. The ones not yet claimed are on the Orders page.</p>
<?php else: ?>
        <p>Orders show here once they're claimed, cancelled or voided.</p>
<?php endif; ?>
    </div>
<?php else: ?>
    <?php /* As dot_list() joins: it wraps only after a dot, and no line starts with one. */ ?>
    <p class="list-note"><?= implode("\u{00A0}· ", array_merge(
        [$whole($filtered ? ($total === 1 ? '1 result' : "$total results") : "$total in all")],
        $sought,
        [$whole('newest first')],
    )) ?></p>
    <ol class="order-list">
<?php foreach ($rows as $sale): ?>
        <?= history_card($sale) ?>
<?php endforeach; ?>
    </ol>
<?php if ($pages > 1): ?>
    <nav class="pager" aria-label="History pages">
<?php if ($page > 1): ?>
        <a class="btn btn-secondary" href="<?= e(url($listPath($page - 1))) ?>" rel="prev">Newer</a>
<?php else: ?>
        <span></span>
<?php endif; ?>
        <p class="pager-at">Page <?= $page ?> of <?= $pages ?></p>
<?php if ($page < $pages): ?>
        <a class="btn btn-secondary" href="<?= e(url($listPath($page + 1))) ?>" rel="next">Older</a>
<?php endif; ?>
    </nav>
<?php endif; ?>
<?php endif; ?>
</section>
<?php endif; ?>
<?php page_footer();
