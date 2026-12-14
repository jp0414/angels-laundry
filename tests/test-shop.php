<?php
// The shop's contact details, in one block on the customer pages and in the
// e-receipt's header.
$shop = shop();
$links = shop_contact_links();
check('the phone link calls the shop', str_contains($links, '<a href="tel:+639561922900"') && str_contains($links, '0956 192 2900'));
check('the Gmail link starts an email', str_contains($links, '<a href="mailto:angelslaundry.dasma@gmail.com"'));
check('the Facebook link opens the page in a new tab', str_contains($links, '<a href="https://www.facebook.com/angelslaundry.langkaan1" target="_blank" rel="noopener"')
    && str_contains($links, e($shop['facebook_name'])));
check('each link has its icon', str_contains($links, icon('phone')) && str_contains($links, icon('mail')) && str_contains($links, icon('facebook')));
check('the phone and mail icons are lines; the Facebook mark is filled', !str_contains(icon('phone'), 'fill') && !str_contains(icon('mail'), 'fill') && str_contains(icon('facebook'), 'fill="currentColor"'));
// Since 2026-12-10: the links show only their icons. Each still says what it does, to a screen reader and as a
// tooltip on hover.
$shown = preg_replace(['#<svg\b.*?</svg>#s', '#<span class="visually-hidden">[^<]*</span>#'], '', $links);
check('the contact links show only their icons', trim(strip_tags($shown)) === '');
foreach (['Call ' . $shop['phone'], 'Email ' . $shop['email'], 'Facebook: ' . $shop['facebook_name'] . ' (opens in a new tab)'] as $name) {
    check("the icon \"$name\" says so to a screen reader and on hover", str_contains($links, ' title="' . e($name) . '">')
        && str_contains($links, '<span class="visually-hidden">' . e($name) . '</span></a>'));
}
// Since 2026-12-10: the block is only the contact icons. The logo above it names the shop, and a signed-in customer
// reads the hours on a ready order and the address and hours on their e-receipt.
check('the shop block is only the contact icons: no name, address or hours', shop_block() === '<div class="shop">' . $links . '</div>');

// The shop's rules and reminders, the boards' own text, with the board's disposal rule
// left out on purpose.
$rules = $shop['rules']; $reminders = $shop['reminders'];
check("the rules are the board's, less its disposal rule", count($rules) === 5 && str_starts_with($rules[0], "Angel's Laundry is not liable for any missing socks")
    && str_starts_with($rules[4], 'Once our services are availed'));
check("the reminders are the board's six, each with its title", count($reminders) === 6 && $reminders[3]['title'] === 'Do not overload or underload.' && $reminders[5]['title'] === 'Prohibited items.');
check('nothing a customer reads mentions disposal, or sends them to Facebook for the rules', !preg_match('/dispos|FB page|posted on our shop/i', json_encode($shop, JSON_UNESCAPED_UNICODE)));
// Since 2026-12-10: the sign-in page and the rules page show no rules link, and My laundry has no foot at all: its
// customer reads the rules on their e-receipt.
check('the shop block (sign-in page, rules page) has no rules link', !str_contains(shop_block(), 'rules.php'));
