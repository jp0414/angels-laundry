<?php
// What each service includes, from the shop's rate board, kept in config/shop.php by item id.
$t = fresh_db(); ['staff' => $s] = seed_staff($t); $now = at('2026-12-08 12:00:00');
$names = array_column(list_price_items($t), 'item_name', 'item_id');
check('each line is keyed to the service it describes', array_map(fn (int $id): ?string => $names[$id] ?? null, array_keys(shop()['inclusions']))
    === ['Regular Full Service', 'Premium Full Service', 'Regular Wash', 'Premium Wash', 'Add Spin', 'Regular Dry', 'Heavy Dry', 'Add Dry']);
check('Add Dry, like Add Spin, says its ten minutes', shop()['inclusions'][13] === '10 mins dry only');
check("the lines are the board's", shop()['inclusions'][1] === '38 mins wash · 40 mins dry · fold · max 8 kg' && shop()['inclusions'][8] === '50 mins dry · max 8 kg a load');
$row = fn (int $id, string $name): string => order_item_row(['item_id' => $id, 'item_name' => $name, 'price' => 20000], '');
$plain = fn (string $html): string => str_replace("\u{00A0}", ' ', $html);                 // what the eye reads
check("a service's counted line shows what it includes", str_contains($plain($row(1, 'Regular Full Service')), '38 mins wash · 40 mins dry · fold · max 8 kg'));
check('…and an extra has no such line', !str_contains($row(9, 'Fold'), 'max 8 kg'));
$sale = load_sale($t, new_order($t, $s, $now), $now);
check('the lines table shows them only when given them', str_contains($plain(lines_table($sale['items'], $sale['total'], 'x', shop()['inclusions'])), '38 mins wash')
    && !str_contains($plain(lines_table($sale['items'], $sale['total'], 'x')), '38 mins wash'));
ob_start(); render_receipt($sale, false, false); $receipt = ob_get_clean();
check('the e-receipt shows them', str_contains($plain($receipt), '38 mins wash · 40 mins dry · fold · max 8 kg'));
check('Ariel is offered on a full-service order again (since 2026-12-10)', priced_lines($t, 'full-service', [item_id($t, 'Ariel (detergent)') => 1])[0]['unit_price'] === 1500);
check('a dot list wraps only after a dot, keeping each part whole', dot_list('1 wash & 2 rinses · max 8 kg') === "1\u{00A0}wash\u{00A0}&amp;\u{00A0}2\u{00A0}rinses\u{00A0}· max\u{00A0}8\u{00A0}kg");
check('…on the counted line', str_contains($row(1, 'Regular Full Service'), dot_list(shop()['inclusions'][1])));
check('the e-receipt gives a service its own full-width row, under its name and price',
    preg_match('/<tr class="has-includes"><th scope="row">Regular Full Service<small>₱200\.00 each<\/small><\/th>.*?<\/tr><tr class="line-includes"><td colspan="3">38\x{00A0}mins/u', $receipt) === 1);
