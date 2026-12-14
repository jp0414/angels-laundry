<?php
// Turning stored values into what people read, and typed text into stored values.
// Money is handled as whole centavos (int) in PHP, so sums never pick up floating-point errors.

// "1200.50" from the database → 120050 centavos. NULL (no price set) stays null.
function to_centavos(?string $decimal): ?int
{
    if ($decimal === null) {
        return null;
    }
    if (!preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/', trim($decimal), $m)) {
        throw new UnexpectedValueException("Not a money amount: $decimal");
    }
    $centavos = (int) $m[2] * 100 + (int) str_pad($m[3] ?? '', 2, '0');
    return $m[1] === '-' ? -$centavos : $centavos;
}

// 120050 centavos → "1200.50", the text a DECIMAL(10,2) column takes.
function to_decimal(int $centavos): string
{
    $sign = $centavos < 0 ? '-' : '';
    $abs = abs($centavos);
    return $sign . intdiv($abs, 100) . '.' . str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
}

// An amount typed by staff, such as "440", "1,200.50" or "0.5", in centavos. Spaces are ignored; a comma may only
// sit between groups of three digits ("12,345"), so a decimal comma ("200,50") is refused, not read as 20,050.
// Anything else gives null.
function parse_money(string $input): ?int
{
    $clean = preg_replace('/\s/u', '', $input);
    if (str_contains($clean, ',')) {
        if (!preg_match('/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/', $clean)) {
            return null;
        }
        $clean = str_replace(',', '', $clean);
    }
    if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $clean)) {
        return null;
    }
    return to_centavos($clean);
}

// 120050 → "₱1,200.50"
function peso(int $centavos): string
{
    $sign = $centavos < 0 ? '−' : ''; // a true minus (U+2212), as the reports print it: "−₱30.00"
    $abs = abs($centavos);
    return $sign . '₱' . number_format(intdiv($abs, 100)) . '.' . str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
}

// A stored time in Manila style. Styles: full "Dec 8, 2026, 2:30 PM", short "Dec 8, 2:30 PM",
// date "Tue, Dec 8, 2026", time "2:30 PM". No time gives "—".
function fmt_time(string|DateTimeImmutable|null $t, string $style = 'full'): string
{
    if ($t === null || $t === '') {
        return '—';
    }
    $zone = new DateTimeZone('Asia/Manila');
    $t = is_string($t) ? new DateTimeImmutable($t, $zone) : $t->setTimezone($zone);
    return $t->format(match ($style) {
        'full' => 'M j, Y, g:i A',
        'short' => 'M j, g:i A',
        'date' => 'D, M j, Y',
        'time' => 'g:i A',
    });
}

// A " · " list (what a service includes) as HTML that wraps only after a dot: each part stays whole, and no line
// starts with a dot.
function dot_list(string $text): string
{
    $parts = array_map(fn (string $part): string => str_replace(' ', "\u{00A0}", e($part)), explode(' · ', $text));
    return implode("\u{00A0}· ", $parts);
}

// What customers see: "0917 ••• ••••". The last four digits are the customer's password, so they are never shown.
function mask_contact(string $contact): string
{
    return substr($contact, 0, 4) . ' ••• ••••';
}

// What staff and the owner see: "0917 123 4567".
function format_contact(string $contact): string
{
    if (!preg_match('/^\d{11}$/', $contact)) {
        return $contact;
    }
    return substr($contact, 0, 4) . ' ' . substr($contact, 4, 3) . ' ' . substr($contact, 7);
}

// "ABCDEFGH" → "ABCD-EFGH"
function format_account_no(string $accountNo): string
{
    return strlen($accountNo) === 8 ? substr($accountNo, 0, 4) . '-' . substr($accountNo, 4) : $accountNo;
}

// A status or payment label as a colored badge that always carries its words, e.g. badge('Paid').
function badge(string $label): string
{
    $class = 'badge-' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($label)), '-');
    return '<span class="badge ' . $class . '">' . e($label) . '</span>';
}

// A stored time ("2026-12-08 16:00:00") as an <input type="datetime-local"> value ("2026-12-08T16:00"); none gives "".
function input_time(?string $t): string
{
    return $t === null ? '' : substr(str_replace(' ', 'T', $t), 0, 16);
}
