<?php
// The shop details printed on e-receipts, copied from the branch's paper order form; its rules and reminders, from
// the boards posted in the shop; and what each service includes, from the LAUNDRY RATES board.
return [
    'name' => "Angel's Laundry",
    'branch' => 'Langkaan 1',
    'address' => 'LRJ Apartment, Langkaan Rd., Langkaan 1, Dasmariñas City, Cavite',
    // The shop's phone, Gmail and Facebook page, links on the customer pages and in the e-receipt's header (since
    // 2026-12-09). The logo stays cleaned, without them.
    'phone' => '0956 192 2900',
    'email' => 'angelslaundry.dasma@gmail.com',
    'facebook_url' => 'https://www.facebook.com/angelslaundry.langkaan1',
    'facebook_name' => "Angel's Laundry - Langkaan 1",
    // Opening and closing, 24-hour. shop() builds 'hours' from them, "7:00 AM – 7:00 PM": the
    // e-receipt prints "Open …", a ready order on the customer's page "Pick up …". A promised ready time is picked
    // from the times between them (ready_time_slots() in app/sale-form.php).
    'opens' => '07:00',
    'closes' => '19:00',
    'receipt_note' => 'Not an official receipt.',
    // The shop's posted boards, copied from their photos (2026-12-09), for the rules page and the e-receipts.
    // The board's rule on disposing of unclaimed items is left out on purpose.
    // Each reminder's title keeps its full stop.
    'rules' => [
        "Angel's Laundry is not liable for any missing socks, undergarments or any small items unless you provide us a list of your laundry before wash.",
        "Angel's Laundry shall not be liable for any changes on clothes resulting from the normal washing process (e.g. loss of buttons or anything left in the pocket, shrinkage, discoloration, burn, ripping, etc.).",
        "Angel's Laundry reserves the right to confirm the accuracy and quality of service within 24 hours from pick-up time. Complaints will not be entertained beyond 24 hours.",
        'Liability for loss is limited to an amount not exceeding three times (3x) the laundry package.',
        'Once our services are availed, these terms are considered to be agreed upon by both customer and owner.',
    ],
    'reminders' => [
        ['title' => 'Read care labels.', 'text' => 'Determine how to best clean the fabrics.'],
        ['title' => 'Sort your laundry.', 'text' => 'Different loads for delicates, towels, sheets, heavy items, darks and whites.'],
        ['title' => 'Check pockets.', 'text' => 'Take out coins, wrappers, lighters and sharp items that could possibly damage your items.'],
        ['title' => 'Do not overload or underload.', 'text' => 'Machines have a minimum load of 5 kg and a maximum load of 8 kg. Overloading the machines will compromise the quality of the wash.'],
        ['title' => 'Right measurement.', 'text' => "It's recommended to use only 60 ml to 80 ml of liquid detergent. Use liquid detergent only."],
        ['title' => 'Prohibited items.', 'text' => 'Pillows, stuffed toys, rags, delicate items (gowns and barong), hospital linens, thick comforters and rubber shoes are not allowed.'],
    ],
    'privacy_notice' => "Angel's Laundry keeps your name, contact number and orders to run the service and keep its records. An account with no order for 12 months is deleted; its past orders stay in the sales records without your name and contact number.",
    // Each service's line from the rate board, keyed by its item id in database/prices.sql, so a renamed item keeps
    // its line. It shows under the service on New order, the self-service sale and the e-receipt. Heavy Dry's minutes
    // are taped over on the board; 50 follows the Premium pattern. Add Dry's ten minutes come from the shop's staff
    // (2026-12-09), as do the prices of the items the board doesn't show.
    'inclusions' => [
        1 => '38 mins wash · 40 mins dry · fold · max 8 kg',
        2 => '48 mins wash · 50 mins dry · fold · max 8 kg',
        4 => '38 mins wash · 1 wash & 2 rinses · max 8 kg a load',
        5 => '48 mins wash · 1 wash & 3 rinses · max 8 kg a load',
        6 => '10 mins spin only',
        7 => '40 mins dry · max 8 kg a load',
        8 => '50 mins dry · max 8 kg a load',
        13 => '10 mins dry only',
    ],
    // The board's note under the full services, shown once under New order's Services heading.
    'full_service_note' => 'Full service includes detergent, fabcon and plastic.',
];
