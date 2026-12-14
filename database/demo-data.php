<?php
// Demo data: wipes the main database and fills it with four weeks of made-up orders ending today, for
// trying the app and for the screenshots. Every order, payment and status row goes through the app's own functions,
// each called at its own simulated time, so the data keeps the same rules as real use.
// mt_srand(20261213) makes a run repeatable for a given day and time. Account numbers are drawn with random_int, so
// they differ from run to run, except the two fixed ones the README lists.
//
// Usage:  php database/demo-data.php --yes              wipes angel_laundry and fills it
//         php database/demo-data.php --yes --db=<name>  fills the database <name> instead, to try it out first

if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}

require __DIR__ . '/../app/bootstrap.php';

$cfg = db_config();
$name = $cfg['name'];
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--db=')) {
        $name = substr($arg, strlen('--db='));
    }
}
if (!in_array('--yes', $argv, true)) {
    echo "This wipes the database $name: every order, payment, customer and account in it is lost." . PHP_EOL
        . 'Then it fills it with four weeks of made-up orders ending today. To go ahead, run:' . PHP_EOL
        . '  php database/demo-data.php --yes' . ($name === $cfg['name'] ? '' : " --db=$name") . PHP_EOL;
    exit(1);
}

mt_srand(20261213);
$db = rebuild_database($cfg, $name);

// ---------------------------------------------------------------- Accounts and prices

const DEMO_LOGINS = [
    'owner' => ['owner', 'angel-owner-2026'],
    'staff' => ['staff', 'angel-staff-2026'],
];
create_staff_account($db, DEMO_LOGINS['owner'][0], DEMO_LOGINS['owner'][1], 'owner');
$staffId = create_staff_account($db, DEMO_LOGINS['staff'][0], DEMO_LOGINS['staff'][1], 'staff');

$item = array_column(list_price_items($db), 'item_id', 'item_name');

// ---------------------------------------------------------------- People

// The two customers the README lists, each with orders still open and a history. Their account numbers are set
// after their first order creates the account (the app draws its own).
const FIXED_CUSTOMERS = [
    '09175550123' => ['name' => 'Liza Manalo', 'account_no' => 'WASH2345'],
    '09185550456' => ['name' => 'Ramon Bautista', 'account_no' => 'DRYS6789'],
];
$liza = ['contact' => '09175550123', 'name' => 'Liza Manalo'];
$ramon = ['contact' => '09185550456', 'name' => 'Ramon Bautista'];

// Fictional names. Regulars come often, others now and then: the first 10 weigh 6, the next 20 weigh 3, the rest 1.
const DEMO_NAMES = [
    'Maricel Dizon', 'Jun Villanueva', 'Rowena Pascual', 'Arnel Castillo', 'Grace Navarro', 'Dennis Mercado',
    'Jocelyn Ramirez', 'Ronaldo Santiago', 'Kristine Salazar', 'Mark Anthony Gonzales', 'Lourdes Fernandez',
    'Rey Mendoza', 'Analyn Torres', 'Edgardo Flores', 'Shiela Reyes', 'Bong Valdez', 'Cherry Mae Domingo',
    'Romeo Garcia', 'Princess Lopez', 'Teodoro Cruz', 'Jenny Rose Aguilar', 'Nestor Soriano', 'Rhea Manuel',
    'Alvin Ocampo', 'Marissa Javier', 'Noel Tolentino', 'Lovely Cabrera', 'Raffy Samonte', 'Joy Panganiban',
    'Erwin Lacson', 'Divina Morales', 'Jomar Ilagan', 'Liezl Sison', 'Randy Dimaculangan', 'Mylene Espiritu',
    'Christian Robles', 'Nenita Gatchalian', 'Paolo Enriquez', 'Haydee Concepcion', 'Gilbert Umali',
    'Rosalie Belmonte', 'Joel Pineda', 'Arlene Vergara', 'Ramil Saldana', 'Irene Macaraeg', 'Carlo Bernardo',
    'Weng Alcantara', 'Oscar Del Rosario', 'Myrna Evangelista', 'Jayson Quiambao', 'Celia Dumlao', 'Benjie Tan',
    'Marivic Sarmiento', 'Allan De Guzman', 'Josephine Abad', 'Ricky Lim', 'Evelyn Cortez', 'Dexter Yap',
    'Glenda Arceo', 'Tess Magbanua',
];
$people = [];
$weights = [];
$usedNumbers = array_flip(array_keys(FIXED_CUSTOMERS));
foreach (DEMO_NAMES as $i => $personName) {
    do { // made-up numbers: 09xx 555 xxxx
        $contact = '09' . ['17', '18', '19', '20', '21', '27', '28', '39', '45', '56', '66', '77', '95', '98'][mt_rand(0, 13)]
            . '555' . sprintf('%04d', mt_rand(0, 9999));
    } while (isset($usedNumbers[$contact]));
    $usedNumbers[$contact] = true;
    $people[$i] = ['contact' => $contact, 'name' => $personName];
    $weights[$i] = $i < 10 ? 6 : ($i < 30 ? 3 : 1);
}

// ---------------------------------------------------------------- Time and chance

$clock = now();
$runAt = $clock->setTime((int) $clock->format('G'), (int) $clock->format('i'));
$today = $runAt->setTime(0, 0);
$latest = $runAt->modify('-5 minutes'); // nothing is planned after this

// The moment $minutes after midnight, $days from today (0 today, -1 yesterday).
$at = fn (int $days, int $minutes): DateTimeImmutable => $today->modify("$days days")->modify("+$minutes minutes");
$minuteOfDay = fn (DateTimeImmutable $t): int => (int) $t->format('G') * 60 + (int) $t->format('i');
$plus = fn (DateTimeImmutable $t, int $minutes): DateTimeImmutable => $t->modify("+$minutes minutes");
$minutesBetween = fn (DateTimeImmutable $a, DateTimeImmutable $b): int => intdiv($b->getTimestamp() - $a->getTimestamp(), 60);
// Up to the next half hour, the way a promised time is said ("by 3:30").
$halfHour = fn (DateTimeImmutable $t): DateTimeImmutable
    => $t->setTime((int) $t->format('G'), 0)->modify('+' . intdiv((int) $t->format('i') + 29, 30) * 30 . ' minutes');
// Down to the half hour, for a promise that has to stay past.
$halfHourDown = fn (DateTimeImmutable $t): DateTimeImmutable => $t->setTime((int) $t->format('G'), intdiv((int) $t->format('i'), 30) * 30);

$chance = fn (float $p): bool => mt_rand(0, 9999) < $p * 10000;
// A key of $weights, drawn in proportion to its weight.
$pick = function (array $weights): int|string {
    $n = mt_rand(1, array_sum($weights));
    foreach ($weights as $key => $weight) {
        if (($n -= $weight) <= 0) {
            return $key;
        }
    }
    return array_key_last($weights);
};
$method = fn (): string => $pick(['cash' => 55, 'gcash' => 30, 'split' => 15]);
$proof = fn (): string => $pick(['e-receipt' => 50, 'official-receipt' => 30, 'photo' => 12, 'details' => 8]);

// The shop is open 7:00 AM to 7:00 PM. An event planned after 6:45 PM moves to the next morning.
const OPENS = 7 * 60;
const LAST_ORDER = 18 * 60 + 30;
const CLOSES = 18 * 60 + 45;
$nextMorning = fn (DateTimeImmutable $t): DateTimeImmutable => $minuteOfDay($t) <= CLOSES ? $t
    : $t->setTime(0, 0)->modify('+1 day')->modify('+' . mt_rand(8 * 60, 9 * 60 + 30) . ' minutes');
// Every promise is one staff could pick, a time from ready_time_slots(). One that would fall
// outside the list, after 6:50 PM or before opening (past midnight), moves to the next morning at 9:00, 10:00 or 12:00.
$onList = fn (DateTimeImmutable $promised): DateTimeImmutable => in_array($promised->format('H:i'), ready_time_slots(), true) ? $promised
    : ($minuteOfDay($promised) < OPENS ? $promised : $promised->modify('+1 day'))->setTime($pick([9 => 1, 10 => 2, 12 => 1]), 0);

// The power outage, 9 days ago from 2:00 to 5:30 PM: nothing is entered then, and the shop works on paper. The
// one order and the one payment taken then are entered at 5:35 and 5:40. Anything else planned from
// 2:00 to 5:45 waits until after, so no OR number is given out before theirs.
$outage = [$at(-9, 14 * 60), $at(-9, 17 * 60 + 45)];
$afterOutage = fn (DateTimeImmutable $t): DateTimeImmutable
    => $t >= $outage[0] && $t <= $outage[1] ? $plus($outage[1], mt_rand(5, 40)) : $t;

// $n sorted random times on day $days between minute $from and minute $to, none in the outage.
$timesOn = function (int $days, int $n, int $from, int $to) use ($at, $outage): array {
    $times = [];
    while (count($times) < $n) {
        $t = $at($days, mt_rand($from, max($from, $to)));
        if ($t < $outage[0] || $t > $outage[1]) {
            $times[] = $t;
        }
    }
    usort($times, fn ($a, $b) => $a <=> $b);
    return $times;
};

// ---------------------------------------------------------------- What is bought

// A comforter costs what its service costs, so it takes the order's service: Comforter (Regular) or (Premium).
// About one order in eight brings its own detergent or fabcon (or both), for every load.
$fullServiceItems = function () use ($item, $chance, $pick): array {
    $regular = $chance(0.65);
    $comforter = $item[$regular ? 'Comforter (Regular)' : 'Comforter (Premium)'];
    if ($chance(0.03)) {
        return [$comforter => 1];
    }
    $loads = $pick([1 => 50, 2 => 35, 3 => 15]);
    $items = [$item[$regular ? 'Regular Full Service' : 'Premium Full Service'] => $loads];
    if ($chance(0.12)) {
        $items[$comforter] = 1;
        $loads++;
    }
    if ($chance(0.125)) {
        $own = $pick(['Own detergent' => 60, 'Own fabcon' => 25, 'both' => 15]);
        foreach ($own === 'both' ? ['Own detergent', 'Own fabcon'] : [$own] as $supply) {
            $items[$item[$supply]] = $loads;
        }
    }
    return $items;
};
$selfServiceItems = function () use ($item, $chance, $pick): array {
    $loads = $pick([1 => 70, 2 => 25, 3 => 5]);
    $items = [$item[$chance(0.75) ? 'Regular Wash' : 'Premium Wash'] => $loads];
    if ($chance(0.9)) {
        $items[$item[$chance(0.7) ? 'Regular Dry' : 'Heavy Dry']] = $loads;
    }
    if ($chance(0.15)) {
        $items[$item['Add Spin']] = 1;
    }
    if ($chance(0.08)) {
        $items[$item['Add Dry']] = 1;
    }
    if ($chance(0.55)) {
        $items[$item['Ariel (detergent)']] = $loads;
    }
    if ($chance(0.45)) {
        $items[$item['Downy (fabric conditioner)']] = $loads;
    }
    if ($chance(0.1)) {
        $items[$item['Bleach']] = $loads;
    }
    if ($chance(0.2)) {
        $items[$item['Fold']] = $loads;
    }
    return $items;
};

// ---------------------------------------------------------------- Money

// OR numbers count up from 0001 like the paper forms, in the order the money changed hands.
$orNumber = 0;
// A payment (or a refund) of $amount centavos: all cash, all GCash, or split about half and half.
$money = function (int $amount, string $how, bool $refund = false) use (&$orNumber): array {
    if ($how === 'split' && $amount < 10000) {
        $how = 'cash';
    }
    $half = intdiv($amount, 2);
    $cash = match ($how) {
        'cash' => $amount,
        'gcash' => 0,
        default => $half - $half % 5000 ?: $half - $half % 100,
    };
    $gcash = $amount - $cash;
    return [
        'or_number' => $refund ? '' : sprintf('%04d', ++$orNumber),
        'cash' => $cash,
        'gcash' => $gcash,
        'gcash_ref' => $gcash > 0 ? mt_rand(1, 9) . sprintf('%06d%06d', mt_rand(0, 999999), mt_rand(0, 999999)) : '',
        'paid_at' => null,
    ];
};
$total = fn (array $items, string $type): int => array_sum(array_column(priced_lines($db, $type, $items), 'line_total'));

// ---------------------------------------------------------------- The plan

// Everything is planned first, as [when, sequence, what], then run in time order inside one transaction, so order
// codes and OR numbers count up the way they would at the counter.
$events = [];
$on = function (DateTimeImmutable $when, callable $do) use (&$events): void {
    $events[] = [$when, count($events), $do];
};

// A full-service order as planned: who, when, what, and what happens to it later (null: not by now).
//   paid: how it was paid at drop-off, or null; payAhead: [when, how] for a payment before pickup;
//   ready / release: when it was marked Ready for Pickup and released; releaseHow: how an unpaid order pays then;
//   late: [paid on paper when, entered when] for an order taken during the outage; then: [[when, callable], …].
$order = function (array $who, DateTimeImmutable $received, array $items, ?string $paid = null,
    ?DateTimeImmutable $promised = null, ?DateTimeImmutable $ready = null, ?DateTimeImmutable $release = null,
    ?array $payAhead = null, ?DateTimeImmutable $unclaimed = null, ?DateTimeImmutable $entered = null, array $then = []
) use ($method, $proof): stdClass {
    return (object) [
        'who' => $who, 'received' => $received, 'items' => $items, 'paid' => $paid, 'promised' => $promised,
        'ready' => $ready, 'release' => $release, 'releaseHow' => $method(), 'proof' => $proof(),
        'payAhead' => $payAhead, 'unclaimed' => $unclaimed, 'entered' => $entered, 'then' => $then,
        'id' => null, 'code' => null,
    ];
};

// Queues an order's rows: the order itself, then each later step at its own time. $perDay counts the orders
// received on each day, so the planned ones count toward the day's 8 to 12.
$perDay = [];
$schedule = function (stdClass $o) use ($on, $db, $staffId, $money, $total, &$perDay): void {
    $day = $o->received->format('Y-m-d');
    $perDay[$day] = ($perDay[$day] ?? 0) + 1;
    $on($o->entered ?? $o->received, function (DateTimeImmutable $now) use ($o, $db, $staffId, $money, $total): void {
        $pay = $o->paid === null ? null : $money($total($o->items, 'full-service'), $o->paid);
        $o->id = create_full_service_order($db, $staffId, [
            'contact_no' => $o->who['contact'],
            'customer_name' => $o->who['name'],
            'items' => $o->items,
            'promised_ready_at' => $o->promised,
            // An order taken on paper keeps its paper form's number, the same OR its payment took.
            'late' => $o->entered === null ? null : ['received_at' => $o->received, 'paper_or' => $pay['or_number']],
            'payment' => $pay,
        ], $now);
        $o->code = load_sale($db, $o->id, $now)['order_code'];
        if (isset(FIXED_CUSTOMERS[$o->who['contact']])) {
            $db->prepare('UPDATE Customers SET account_no = ? WHERE contact_no = ?')
                ->execute([FIXED_CUSTOMERS[$o->who['contact']]['account_no'], $o->who['contact']]);
        }
    });
    if ($o->payAhead !== null) {
        // [when it was paid, how, and when it was entered if that was later: a payment taken during the outage]
        [$paidAt, $how] = $o->payAhead;
        $on($o->payAhead[2] ?? $paidAt, function (DateTimeImmutable $now) use ($o, $db, $staffId, $money, $paidAt, $how): void {
            $p = $money(load_sale($db, $o->id, $now)['total'], $how);
            $p['paid_at'] = $paidAt == $now ? null : $paidAt;
            record_payment($db, $staffId, $o->id, $p, $now);
        });
    }
    foreach ($o->then as [$when, $do]) {
        $on($when, fn (DateTimeImmutable $now) => $do($o, $now));
    }
    if ($o->ready !== null) {
        $on($o->ready, fn (DateTimeImmutable $now) => change_status($db, $staffId, $o->id, 'Ready for Pickup', $now));
    }
    if ($o->unclaimed !== null) {
        $on($o->unclaimed, fn (DateTimeImmutable $now) => change_status($db, $staffId, $o->id, 'Unclaimed', $now));
    }
    if ($o->release !== null) {
        $on($o->release, function (DateTimeImmutable $now) use ($o, $db, $staffId, $money): void {
            $sale = load_sale($db, $o->id, $now);
            $pay = $sale['payment_status'] === 'Unpaid' ? $money($sale['total'], $o->releaseHow) : null;
            release_order($db, $staffId, $o->id, ['code' => $o->code, 'proof' => $o->proof, 'payment' => $pay, 'released_at' => null], $now);
        });
    }
};

// A self-service sale, paid at the counter. $then: [[when, callable($saleId, $now)], …].
$sale = function (DateTimeImmutable $when, array $items, ?string $how = null, array $then = [])
    use ($on, $db, $staffId, $money, $total, $method): void {
    $how ??= $method();
    $id = null;
    $on($when, function (DateTimeImmutable $now) use (&$id, $items, $how, $db, $staffId, $money, $total): void {
        $id = create_self_service_sale($db, $staffId, ['items' => $items, 'payment' => $money($total($items, 'self-service'), $how), 'late' => null], $now);
    });
    foreach ($then as [$later, $do]) {
        $on($later, function (DateTimeImmutable $now) use (&$id, $do): void {
            $do($id, $now);
        });
    }
};

// A random regular or occasional customer, not one already in $busy (today's customers so far).
$someone = function (array &$busy) use ($pick, $weights, $people): array {
    for ($try = 0; $try < 6; $try++) {
        $i = $pick($weights);
        if (!isset($busy[$i])) {
            break;
        }
    }
    $busy[$i] = true;
    return $people[$i];
};

// The usual life of an order received at $r on an earlier day: ready a few hours later (the next morning when that
// runs past closing), released within a few days, paid at drop-off (about 40%), before pickup or at pickup.
$usualOrder = function (array $who, DateTimeImmutable $r) use ($order, $fullServiceItems, $chance, $pick, $method, $plus,
    $nextMorning, $afterOutage, $halfHour, $onList, $at, $latest, $runAt): stdClass {
    $ready = $afterOutage($nextMorning($plus($r, mt_rand(150, 330))));
    $promised = null;
    if ($chance(0.7)) {
        $promised = $onList($halfHour($plus($r, mt_rand(240, 360))));
    }
    $release = $ready->setTime(0, 0)->modify('+' . $pick([0 => 35, 1 => 30, 2 => 15, 3 => 10, 4 => 4, 5 => 3, 6 => 3]) . ' days')
        ->modify('+' . mt_rand(8 * 60, CLOSES) . ' minutes');
    if ($release < $plus($ready, 20)) {
        $release = $nextMorning($plus($ready, mt_rand(20, 90)));
    }
    $release = $afterOutage($release);
    $paid = $chance(0.4) ? $method() : null;
    $payAhead = null;
    if ($paid === null && $chance(0.12)) {
        $t = $afterOutage($nextMorning($plus($r, mt_rand(60, 240))));
        if ($t < $release && $t <= $latest) {
            $payAhead = [$t, $chance(0.7) ? 'gcash' : 'cash'];
        }
    }
    if ($ready > $latest) {
        // Still being washed as the demo ends: no promise already past, so it isn't overdue by accident.
        [$ready, $release] = [null, null];
        if ($promised !== null && $promised <= $runAt->modify('+30 minutes')) {
            $promised = null;
        }
    } elseif ($release > $latest) {
        $release = null;
    }
    return $order($who, $r, $fullServiceItems(), paid: $paid, promised: $promised, ready: $ready, release: $release, payAhead: $payAhead);
};

// ---- Liza (WASH-2345) and Ramon (DRYS-6789): a history of released orders and orders still open.
$schedule($order($liza, $at(-24, 9 * 60 + 15), [$item['Regular Full Service'] => 2], paid: 'cash',
    ready: $at(-24, 13 * 60 + 40), release: $at(-23, 17 * 60 + 20)));
$schedule($order($liza, $at(-17, 10 * 60 + 5), [$item['Premium Full Service'] => 1, $item['Comforter (Premium)'] => 1],
    promised: $at(-17, 16 * 60), ready: $at(-17, 15 * 60 + 30), release: $at(-16, 9 * 60 + 45)));
$schedule($order($liza, $at(-10, 8 * 60 + 40), [$item['Regular Full Service'] => 3], paid: 'split',
    ready: $at(-10, 13 * 60 + 10), release: $at(-10, 18 * 60 + 5)));
$schedule($order($liza, $at(-3, 9 * 60 + 30), [$item['Regular Full Service'] => 2, $item['Own detergent'] => 2],
    promised: $at(-3, 14 * 60 + 30), ready: $at(-3, 14 * 60), release: $at(-2, 11 * 60 + 15)));
$lizaReady = $at(0, 8 * 60 + 30);
$schedule($order($liza, $at(-1, 16 * 60 + 10), [$item['Premium Full Service'] => 2, $item['Own fabcon'] => 1],
    ready: $lizaReady <= $latest ? $lizaReady : null));
$schedule($order($ramon, $at(-21, 13 * 60 + 20), [$item['Regular Full Service'] => 1], paid: 'cash',
    ready: $at(-21, 17 * 60 + 30), release: $at(-20, 10 * 60 + 10)));
$schedule($order($ramon, $at(-14, 11 * 60), [$item['Premium Full Service'] => 2],
    promised: $at(-14, 17 * 60), ready: $at(-14, 15 * 60 + 45), release: $at(-14, 18 * 60 + 30)));
$schedule($order($ramon, $at(-7, 8 * 60 + 15), [$item['Regular Full Service'] => 2, $item['Comforter (Regular)'] => 1], paid: 'gcash',
    ready: $at(-7, 12 * 60 + 50), release: $at(-5, 16 * 60 + 40)));
$schedule($order($ramon, $at(-2, 10 * 60 + 30), [$item['Regular Full Service'] => 3], ready: $at(-2, 15 * 60 + 20)));

// ---- Older orders still open: one Ready for Pickup for 40 days (the 30-day flag), one marked Unclaimed.
$busy = [];
$schedule($order($someone($busy), $at(-40, 10 * 60 + 15), [$item['Regular Full Service'] => 2],
    promised: $at(-40, 15 * 60 + 30), ready: $at(-40, 15 * 60 + 30)));
$schedule($order($someone($busy), $at(-25, 9 * 60 + 40), [$item['Premium Full Service'] => 1, $item['Comforter (Premium)'] => 1], paid: 'cash',
    ready: $at(-25, 14 * 60 + 10), unclaimed: $at(-4, 17 * 60 + 5)));

// ---- Corrections, the void and the cancellation (today's correction is with today's orders, below).
// 16 days ago: counted 2 loads at drop-off, it was 3; corrected at pickup the next day, the customer paying the
// difference by GCash.
$schedule($order($someone($busy), $at(-16, 16 * 60 + 30), [$item['Regular Full Service'] => 2], paid: 'cash',
    ready: $at(-15, 9 * 60), release: $at(-15, 10 * 60 + 22), then: [[$at(-15, 10 * 60 + 20),
        function (stdClass $o, DateTimeImmutable $now) use ($db, $staffId, $item, $money): void {
            correct_order($db, $staffId, $o->id, [$item['Regular Full Service'] => 3], 'Counted 2 loads at drop-off; it was 3. The customer paid the difference.', $money(20000, 'gcash'), $now);
        }]]));
// 6 days ago: a self-service customer paid for a dry, found the dryers full and took the clothes home wet.
$sale($at(-6, 13 * 60 + 10), [$item['Regular Wash'] => 1, $item['Regular Dry'] => 1, $item['Ariel (detergent)'] => 1], 'cash', [[$at(-6, 13 * 60 + 55),
    function (int $saleId, DateTimeImmutable $now) use ($db, $staffId, $item, $money): void {
        correct_order($db, $staffId, $saleId, [$item['Regular Wash'] => 1, $item['Ariel (detergent)'] => 1], 'The dryers were full, so the customer took the clothes home to dry.', $money(8500, 'cash', true), $now);
    }]]);
// 3 days ago: paid by GCash, then taken back before washing; everything refunded the way it was paid.
$schedule($order($someone($busy), $at(-3, 11 * 60 + 20), [$item['Regular Full Service'] => 2], paid: 'gcash',
    then: [[$at(-3, 11 * 60 + 50), function (stdClass $o, DateTimeImmutable $now) use ($db, $staffId, $money): void {
        $paid = load_sale($db, $o->id, $now);
        $refund = $money($paid['paid_cash'] + $paid['paid_gcash'], 'gcash', true);
        void_order($db, $staffId, $o->id, 'The customer took the clothes back before washing.', $refund, $now);
    }]]));
// Yesterday: an unpaid order the customer took home before it was started.
$schedule($order($someone($busy), $at(-1, 15 * 60 + 40), [$item['Regular Full Service'] => 1],
    then: [[$at(-1, 16 * 60 + 5), function (stdClass $o, DateTimeImmutable $now) use ($db, $staffId): void {
        cancel_order($db, $staffId, $o->id, 'The customer took the bag home before we started.', $now);
    }]]));

// ---- The outage, 9 days ago: one order taken on paper, paid in cash then, and one payment taken on paper for an
// order from that morning. Both are entered when the power is back, with their real times.
$schedule($order($someone($busy), $at(-9, 15 * 60 + 10), [$item['Regular Full Service'] => 2], paid: 'cash',
    entered: $at(-9, 17 * 60 + 35), ready: $at(-8, 9 * 60 + 10), release: $at(-8, 16 * 60 + 45)));
$schedule($order($someone($busy), $at(-9, 11 * 60 + 30), [$item['Premium Full Service'] => 1],
    payAhead: [$at(-9, 16 * 60 + 20), 'cash', $at(-9, 17 * 60 + 40)], ready: $at(-9, 17 * 60 + 50), release: $at(-7, 10 * 60)));

// ---- The 27 days before today. Two Saturdays were busy: the two most recent before today.
$busySaturdays = [];
for ($d = -1; $d >= -27 && count($busySaturdays) < 2; $d--) {
    if ($at($d, 0)->format('N') === '6') {
        $busySaturdays[] = $d;
    }
}
for ($d = -27; $d <= -1; $d++) {
    $busyDay = in_array($d, $busySaturdays, true);
    $fullService = $busyDay ? mt_rand(30, 34) : mt_rand(8, 12);
    $busy = [];
    foreach ($timesOn($d, max(0, $fullService - ($perDay[$at($d, 0)->format('Y-m-d')] ?? 0)), OPENS, LAST_ORDER) as $r) {
        $schedule($usualOrder($someone($busy), $r));
    }
    foreach ($timesOn($d, max(1, (int) round($fullService / 3) + mt_rand(-1, 1)), OPENS, LAST_ORDER) as $t) {
        $sale($t, $selfServiceItems());
    }
}

// ---- Today, up to the run. Orders in each status: two released already, two overdue, the rest Ready for Pickup
// or still In Progress, with Liza's and Ramon's among them. Before 9 AM the day starts 2 hours before the run.
$open = $at(0, OPENS);
$todayFrom = $runAt->modify('-2 hours') < $open ? max($today, $runAt->modify('-2 hours')) : $open;
$todayTo = $runAt->modify('-10 minutes');
$lastOrder = min($at(0, LAST_ORDER), $runAt->modify('-30 minutes'));
$dayShare = min(1, max(0, $minutesBetween($open, $runAt) / (12 * 60)));
$todayCount = max(7, (int) round(mt_rand(8, 12) * $dayShare));
$span = max(1, $minutesBetween($todayFrom, $lastOrder));
$times = [];
for ($i = 0; $i < $todayCount; $i++) {
    $times[] = $plus($todayFrom, intdiv($span * $i, $todayCount) + mt_rand(0, max(0, intdiv($span, $todayCount) - 1)));
}
$busy = [];
foreach ($times as $i => $r) {
    $readyAt = $plus($r, mt_rand(120, 170));
    $role = [0 => 'claimed', 1 => 'overdue-ramon', 2 => 'corrected', 3 => 'overdue', 4 => 'liza', 5 => 'claimed'][$i] ?? 'usual';
    // Already past, down to the half hour so it stays past, and after drop-off. Before opening (a demo built at night)
    // no time on the list is both, and the promise moves to the morning like any other.
    $overduePromise = function () use ($r, $plus, $todayTo, $minutesBetween, $halfHour, $halfHourDown, $onList): DateTimeImmutable {
        $promised = $plus($r, mt_rand(90, 150));
        $promised = $promised <= $plus($todayTo, -5) ? $promised : $plus($r, max(1, intdiv($minutesBetween($r, $todayTo), 2)));
        return $onList($halfHourDown($promised) > $r ? $halfHourDown($promised) : $halfHour($promised));
    };
    $o = match ($role) {
        'overdue-ramon' => $order($ramon, $r, [$item['Regular Full Service'] => 2], promised: $overduePromise()),
        'overdue' => $order($someone($busy), $r, $fullServiceItems(), paid: $chance(0.5) ? $method() : null, promised: $overduePromise()),
        'liza' => $order($liza, $r, [$item['Regular Full Service'] => 1, $item['Comforter (Regular)'] => 1], paid: 'gcash',
            promised: $onList($halfHour(max($plus($r, 300), $runAt->modify('+1 hour'))))),
        'corrected' => $order($someone($busy), $r, [$item['Premium Full Service'] => 2], paid: 'cash'),
        default => $order($someone($busy), $r, $fullServiceItems(), paid: $chance(0.4) ? $method() : null),
    };
    if ($role === 'corrected') {
        // Entered as 2 loads when it was 1: corrected an hour or two later, and the difference refunded in cash.
        $fixAt = min($plus($r, mt_rand(60, 120)), $todayTo);
        $o->then[] = [$fixAt, function (stdClass $o, DateTimeImmutable $now) use ($db, $staffId, $item, $money): void {
            correct_order($db, $staffId, $o->id, [$item['Premium Full Service'] => 1], 'Entered as 2 loads; it was 1 load.', $money(22000, 'cash', true), $now);
        }];
        $readyAt = max($readyAt, $plus($fixAt, 30));
    }
    if (in_array($role, ['claimed', 'corrected', 'usual'], true) && $readyAt <= $todayTo) {
        $o->ready = $readyAt;
        $releaseAt = $plus($readyAt, mt_rand(15, 60));
        if ($role === 'claimed' && $releaseAt <= $todayTo) {
            $o->release = $releaseAt;
        }
    } elseif ($role === 'usual' && $chance(0.5)) {
        $o->promised = $onList($halfHour(max($plus($r, 300), $runAt->modify('+30 minutes'))));
    }
    $schedule($o);
}
foreach ($timesOn(0, max(1, (int) round($todayCount / 3)), $minuteOfDay($todayFrom), $minuteOfDay($lastOrder)) as $t) {
    $sale($t, $selfServiceItems());
}

// ---------------------------------------------------------------- Run it

usort($events, fn (array $a, array $b): int => [$a[0]->getTimestamp(), $a[1]] <=> [$b[0]->getTimestamp(), $b[1]]);
in_transaction($db, function () use ($events, $latest): void {
    foreach ($events as [$when, , $do]) {
        if ($when > $latest) {
            throw new LogicException('An event was planned after the run: ' . $when->format('Y-m-d H:i'));
        }
        $do($when);
    }
});

$count = fn (string $sql): int => (int) $db->query($sql)->fetchColumn();
echo "Demo data is in $name, for the 28 days to " . $today->format('D, M j') . ':' . PHP_EOL
    . '  ' . $count('SELECT COUNT(*) FROM FullServiceOrders') . ' full-service orders, '
    . $count('SELECT COUNT(*) FROM Sales s WHERE NOT EXISTS (SELECT 1 FROM FullServiceOrders f WHERE f.sale_id = s.sale_id)') . ' self-service sales, '
    . $count('SELECT COUNT(*) FROM Customers') . ' customers; OR numbers 0001 to ' . sprintf('%04d', $orNumber) . '.' . PHP_EOL
    . '  Prices: the shop\'s own, from database/prices.sql.' . PHP_EOL . PHP_EOL
    . 'Demo sign-ins (change these before real use):' . PHP_EOL
    . '  Staff and owner, at login.php:  ' . DEMO_LOGINS['owner'][0] . ' / ' . DEMO_LOGINS['owner'][1] . ',  '
    . DEMO_LOGINS['staff'][0] . ' / ' . DEMO_LOGINS['staff'][1] . PHP_EOL;
foreach (FIXED_CUSTOMERS as $contact => $c) {
    echo '  Customer ' . $c['name'] . ', on the home page:  account ' . substr($c['account_no'], 0, 4) . '-' . substr($c['account_no'], 4)
        . ', PIN ' . substr($contact, -4) . PHP_EOL;
}
