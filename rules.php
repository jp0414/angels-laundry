<?php
// The shop's rules and reminders, open to anyone without signing in, laid out like the sign-in
// page. The text is the shop's boards (config/shop.php), the same lines the e-receipts list; the board's disposal rule
// is left out. Linked from My laundry and every e-receipt; #reminders opens at the reminders. Its link at the top goes
// back into the app (since 2026-12-10): My laundry for a signed-in customer; the sign-in page, "Check my
// laundry", for anyone else, such as someone a customer sent the link to.
require __DIR__ . '/app/bootstrap.php';

$shop = shop();
$signedIn = customer_from_token(db(), customer_cookie_token(), now()) !== null;

page_header('Laundry rules & reminders', ['layout' => 'public', 'back' => $signedIn ? 'customer/' : 'index.php', 'back_text' => $signedIn ? 'My laundry' : 'Check my laundry']);
?>
<header class="entry">
    <div class="entry-logo"><?= logo(168) ?></div>
    <h1>Laundry rules &amp; reminders</h1>
    <p class="muted">Read these before you drop&nbsp;off laundry or use our machines.</p>
</header>
<section class="board" id="rules" aria-labelledby="rules-title">
    <h2 id="rules-title">Laundry rules</h2>
    <ol>
<?php foreach ($shop['rules'] as $rule): ?>
        <li><?= e($rule) ?></li>
<?php endforeach; ?>
    </ol>
</section>
<section class="board" id="reminders" aria-labelledby="reminders-title">
    <h2 id="reminders-title">Laundry reminders</h2>
    <ol>
<?php foreach ($shop['reminders'] as $reminder): ?>
        <li><b><?= e($reminder['title']) ?></b> <?= e($reminder['text']) ?></li>
<?php endforeach; ?>
    </ol>
</section>
<?= shop_block() ?>
<?php page_footer();
