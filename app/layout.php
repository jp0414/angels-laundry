<?php
// The frame around every page: <head>, the role's navigation, the page title, the flash message and the footer.
// A page calls page_header('Title', [...]), prints its own content, then page_footer().
// Signed-in pages don't print their own <h1>: page_header() prints the title (for staff, in the top bar).
//
// page_header() options:
//   layout   'public', 'customer', 'staff' or 'owner' (default: the role of 'me', else 'customer' or 'public')
//   me       the signed-in staff or owner row, from require_role()
//   customer the signed-in customer row
//   heading  the title shown on the page, when it differs from the browser tab's title
//   active   which navigation item is the current page (see staff_nav() and owner_nav())
//   back     a path inside the app for a Back link
//   back_text what the Back link says, when it names the page it opens (default: Back)
//   narrow   true for an owner page of lists and forms: it keeps a reading width on the laptop
//   scripts  extra files in assets/js/ to load on this page
//   body_class another class on <body>, for a page's own look (the sign-in page's photo: signin-photo)
// page_footer() takes the same options; by default it reuses the ones page_header() was given.

// The staff's bottom tab bar: key => [path, label, icon].
function staff_nav(): array
{
    return [
        'orders' => ['staff/index.php', 'Orders', 'list'],
        'new' => ['staff/order-new.php', 'New', 'plus'],
        'customers' => ['staff/customers.php', 'Customers', 'person'],
        'history' => ['orders/index.php', 'History', 'clock'],
        'reports' => ['reports/daily.php', 'Reports', 'chart'],
    ];
}

// The owner's sidebar (a menu on phones): key => [path, label, icon].
function owner_nav(): array
{
    return [
        'dashboard' => ['owner/index.php', 'Dashboard', 'home'],
        'daily' => ['reports/daily.php', 'Daily report', 'chart'],
        'weekly' => ['reports/weekly.php', 'Weekly report', 'calendar'],
        'history' => ['orders/index.php', 'Order history', 'clock'],
        'prices' => ['owner/prices.php', 'Price list', 'tag'],
        'staff' => ['owner/staff.php', 'Staff account', 'key'],
    ];
}

// A 24 px line icon drawn in the current text color. Decorative: the label next to it carries the meaning.
function icon(string $name): string
{
    $paths = [
        'list' => '<path d="M8 6h12M8 12h12M8 18h12"/><path d="M4 6h.01M4 12h.01M4 18h.01"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'person' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.6-4.2 14.4-4.2 16 0"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'chart' => '<path d="M4 20h16"/><path d="M7 16v-5M12 16V6M17 16v-8"/>',
        'home' => '<path d="M4 11l8-7 8 7"/><path d="M6 10v10h12V10"/>',
        'calendar' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
        'tag' => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M17 6l3 3M15 8l2 2"/>',
        'back' => '<path d="M15 5l-7 7 7 7"/>',
        'next' => '<path d="M9 5l7 7-7 7"/>',
        'signout' => '<path d="M10 4H5v16h5"/><path d="M15 8l4 4-4 4M19 12H9"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'search' => '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4.5-4.5"/>',
        'phone' => '<path d="M6.5 3.5h3l1.5 4.5-2 1.5a11 11 0 0 0 5.5 5.5l1.5-2 4.5 1.5v3a2 2 0 0 1-2 2A16 16 0 0 1 4.5 5.5a2 2 0 0 1 2-2z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 6.5l8.5 6.5 8.5-6.5"/>',
        // The Facebook "f", filled like the mark it is.
        'facebook' => '<path fill="currentColor" stroke="none" d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.6-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H8v3h2.5V21z"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
}

// The cleaned shop logo, $size CSS pixels wide; the browser picks the sharpest file it needs.
// Pass $alt = '' where the shop's name is already written next to it.
function logo(int $size, string $alt = "Angel's Laundry – Langkaan 1"): string
{
    $webp = e(asset('img/logo-160.webp')) . ' 160w, ' . e(asset('img/logo-512.webp')) . ' 512w';
    return '<picture class="logo">'
        . '<source type="image/webp" srcset="' . $webp . '" sizes="' . $size . 'px">'
        . '<img src="' . e(asset($size > 80 ? 'img/logo-512.png' : 'img/logo-160.png')) . '" width="' . $size . '" height="' . $size . '"'
        . ' alt="' . e($alt) . '">'
        . '</picture>';
}

// The shop's phone, Gmail and Facebook page as links that show only their icons (since
// 2026-12-10). Each says what it does to a screen reader, and as a tooltip on hover. The phone becomes a tel: link
// in international form, so a phone offers to call it; the Facebook page opens in a new tab.
function shop_contact_links(): string
{
    $shop = shop();
    $tel = '+63' . substr(preg_replace('/\D/', '', $shop['phone']), 1);
    $link = fn (string $attributes, string $icon, string $name): string => '<li><a ' . $attributes . ' title="' . e($name) . '">'
        . icon($icon) . '<span class="visually-hidden">' . e($name) . '</span></a></li>';
    return '<ul class="shop-contacts">'
        . $link('href="tel:' . e($tel) . '"', 'phone', 'Call ' . $shop['phone'])
        . $link('href="mailto:' . e($shop['email']) . '"', 'mail', 'Email ' . $shop['email'])
        . $link('href="' . e($shop['facebook_url']) . '" target="_blank" rel="noopener"', 'facebook',
            'Facebook: ' . $shop['facebook_name'] . ' (opens in a new tab)')
        . '</ul>';
}

// The shop at the foot of the customer sign-in page and the rules page: only its contact links (since 2026-12-10).
// The logo at the top of both pages names the shop, and a customer reads the address, the hours and the rules on their
// e-receipt. My laundry has no foot.
function shop_block(): string
{
    return '<div class="shop">' . shop_contact_links() . '</div>';
}

// The Sign out button. Signing out is a POST with a form token, so a link or a prefetch can't sign anyone out.
function signout_form(string $action, string $class = 'signout', string $button = 'btn btn-quiet'): string
{
    return '<form class="' . e($class) . '" method="post" action="' . e(url($action)) . '">'
        . '<input type="hidden" name="token" value="' . e(form_token()) . '">'
        . '<button type="submit" class="' . e($button) . '">' . icon('signout') . '<span>Sign out</span></button>'
        . '</form>';
}

// Today's date and the time in Manila. app.js keeps it current while the page stays open.
function clock(): string
{
    $now = now();
    return '<p class="clock" data-clock><span>' . $now->format('D, M j') . '</span> <span>' . $now->format('g:i A') . '</span></p>';
}

// Which frame a page gets, from its options.
function page_layout(array $opts): string
{
    return $opts['layout'] ?? ($opts['me']['role'] ?? (isset($opts['customer']) ? 'customer' : 'public'));
}

// The options page_header() was given, kept so page_footer() can reuse them.
function page_options(?array $set = null): array
{
    static $options = [];
    if ($set !== null) {
        $options = $set;
    }
    return $options;
}

// Prints the page up to its own content: the <head>, the role's navigation, the title and the flash message.
// The options are listed at the top of this file.
function page_header(string $title, array $opts = []): void
{
    $opts['layout'] = page_layout($opts);
    page_options($opts);
    $me = $opts['me'] ?? null;
    $customer = $opts['customer'] ?? null;
    $layout = $opts['layout'];
    $heading = $opts['heading'] ?? $title;
    $active = $opts['active'] ?? '';
    $back = $opts['back'] ?? '';
    $backText = $opts['back_text'] ?? 'Back';
    $private = $me !== null || $customer !== null;

    // Signed-in pages are never kept in the browser's cache, so Back after signing out can't show them.
    if ($private && !headers_sent()) {
        header('Cache-Control: no-store, private');
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#eef7fd">
<title><?= e($title) ?> · Angel's Laundry</title>
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('img/favicon-32.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/icon-180.png')) ?>">
<link rel="preload" href="<?= e(url('assets/fonts/fredoka-600-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php foreach ($opts['scripts'] ?? [] as $script): ?>
<script src="<?= e(asset('js/' . $script)) ?>" defer></script>
<?php endforeach; ?>
</head>
<body class="<?= e(trim('layout-' . $layout . ' ' . ($opts['body_class'] ?? ''))) ?>"<?= $private ? ' data-private' : '' ?>>
<a class="skip-link" href="#main">Skip to content</a>
<?php if ($layout === 'staff'): ?>
<header class="appbar">
<?php if ($back !== ''): ?>
    <a class="btn btn-quiet appbar-back" href="<?= e(url($back)) ?>"><?= icon('back') ?><span class="visually-hidden"><?= e($backText) ?></span></a>
<?php else: ?>
    <a class="appbar-home" href="<?= e(url('staff/')) ?>"><?= logo(40) ?></a>
<?php endif; ?>
    <h1 class="appbar-title"><?= e($heading) ?></h1>
    <?= clock() ?>
    <?= signout_form('logout.php') ?>
</header>
<?php elseif ($layout === 'owner'): ?>
<div class="shell">
<aside class="sidebar">
    <a class="sidebar-home" href="<?= e(url('owner/')) ?>"><?= logo(56, '') ?><span><b>Angel's Laundry</b><small>Langkaan 1 · Owner</small></span></a>
    <nav class="sidebar-nav" aria-label="Owner pages"><?= owner_links($active) ?></nav>
    <div class="sidebar-foot"><span class="sidebar-user"><?= icon('person') ?><?= e($me['username'] ?? '') ?></span><?= signout_form('logout.php') ?></div>
</aside>
<header class="appbar appbar-owner">
    <a class="appbar-home" href="<?= e(url('owner/')) ?>"><?= logo(40, '') ?><span class="appbar-name">Angel's Laundry</span></a>
    <details class="menu">
        <summary class="btn btn-quiet"><?= icon('menu') ?><span>Menu</span></summary>
        <div class="menu-panel"><nav aria-label="Owner pages"><?= owner_links($active) ?></nav><?= signout_form('logout.php') ?></div>
    </details>
</header>
<?php elseif ($layout === 'customer'): ?>
<header class="appbar">
    <a class="appbar-home" href="<?= e(url('customer/')) ?>"><?= logo(40, '') ?><span class="appbar-name">My laundry</span></a>
    <?= signout_form('customer/logout.php') ?>
</header>
<?php endif; ?>
<main id="main" class="main<?= !empty($opts['narrow']) ? ' main-narrow' : '' ?>">
<?php if ($back !== '' && $layout !== 'staff'): ?>
<a class="back-link" href="<?= e(url($back)) ?>"><?= icon('back') ?><?= e($backText) ?></a>
<?php endif; ?>
<?php if ($layout === 'owner' || $layout === 'customer'): ?>
<div class="page-head">
    <h1><?= e($heading) ?></h1>
<?php if ($layout === 'owner'): ?>
    <?= clock() ?>
<?php endif; ?>
</div>
<?php endif; ?>
<?php if (($flash = take_flash()) !== null): ?>
<div class="alert alert-success" role="status"><?= e($flash) ?></div>
<?php endif;
}

// A field's aria attributes: its hint, and its message when the form came back with one.
// $errors maps a field's name to its message, e.g. ['price' => 'Enter the price in pesos, like 150 or 150.50.'].
function field_attrs(array $errors, string $field, string $id, bool $hasHint): string
{
    $describedBy = array_filter([$hasHint ? "$id-hint" : '', isset($errors[$field]) ? "$id-error" : '']);
    return ($describedBy ? ' aria-describedby="' . implode(' ', $describedBy) . '"' : '')
        . (isset($errors[$field]) ? ' aria-invalid="true"' : '');
}

// The message under a field, when the form came back with one for it.
function field_message(array $errors, string $field, string $id): string
{
    return isset($errors[$field]) ? '<div class="alert alert-error" id="' . e($id) . '-error">' . e($errors[$field]) . '</div>' : '';
}

// The owner's navigation links, marking the current page.
function owner_links(string $active): string
{
    $html = '';
    foreach (owner_nav() as $key => [$path, $label, $icon]) {
        $current = $key === $active ? ' aria-current="page"' : '';
        $html .= '<a href="' . e(url($path)) . '"' . $current . '>' . icon($icon) . '<span>' . e($label) . '</span></a>';
    }
    return $html;
}

// Closes the page: the end of <main>, the staff's tab bar, and </html>.
function page_footer(): void
{
    $opts = page_options();
    $layout = page_layout($opts);
    $active = $opts['active'] ?? '';
    ?>
</main>
<?php if ($layout === 'owner'): ?>
</div>
<?php endif; ?>
<?php if ($layout === 'staff'): ?>
<nav class="tabbar" aria-label="Staff pages">
<?php foreach (staff_nav() as $key => [$path, $label, $icon]): ?>
    <a href="<?= e(url($path)) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= icon($icon) ?><span><?= e($label) ?></span></a>
<?php endforeach; ?>
</nav>
<?php endif; ?>
</body>
</html>
<?php
}

// The page a signed-in user sees when they open a page meant for another role.
function forbidden_page(array $me): never
{
    http_response_code(403);
    page_header('No access', ['me' => $me]);
    ?>
<section class="empty">
    <h2>This page isn't for your account</h2>
    <p>You're signed in as <?= e($me['username']) ?>, who can't open this page.</p>
    <a class="btn btn-primary" href="<?= e(url(home_for_role($me['role']))) ?>">Go to your homepage</a>
</section>
<?php
    page_footer();
    exit;
}

// A "not found" page, e.g. not_found_page('Order not found.', ['me' => $me]).
function not_found_page(string $message, array $opts = []): never
{
    http_response_code(404);
    page_header('Not found', $opts);
    $me = $opts['me'] ?? null;
    $home = $me !== null ? home_for_role($me['role']) : (isset($opts['customer']) ? 'customer/' : '');
    $tag = page_layout($opts) === 'public' ? 'h1' : 'h2';
    ?>
<section class="empty">
    <<?= $tag ?>><?= e($message) ?></<?= $tag ?>>
    <p>It may have been typed wrong, or it isn't yours to see.</p>
    <a class="btn btn-primary" href="<?= e(url($home)) ?>">Go back home</a>
</section>
<?php
    page_footer();
    exit;
}
