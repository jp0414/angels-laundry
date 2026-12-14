<?php
// SECTION III SHOWCASE, server side of the live customer lookup on Order Entry.
// GET api/customer-lookup.php?contact=0917 123 4567 answers in JSON whether the number has an account:
//   200 {"found":true,"name":"Ana Reyes","account_no":"ABCD-EFGH","open_orders":1}
//   200 {"found":false}
//   400 {"error":"Enter an 11-digit mobile number starting with 09."}
//   401 {"error":"Sign in first."}
// assets/js/order-form.js calls it when the contact number box reaches 11 digits.
require __DIR__ . '/../app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

// Sends one JSON answer and stops.
function answer(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

// Step 1. Only the signed-in staff member may ask: a customer's name and account number are private.
$db = db();
$me = current_staff($db);
if ($me === null || $me['role'] !== 'staff') {
    answer(401, ['error' => 'Sign in first.']);
}

// Step 2. Check the number the way the form does: spaces and dashes are dropped, then 09 and 9 more digits.
$contact = normalize_contact(get_param('contact'));
if ($contact === null) {
    answer(400, ['error' => 'Enter an 11-digit mobile number starting with 09.']);
}

// Step 3. Look the number up with a prepared query (find_customer_by_contact in app/customers.php).
$customer = find_customer_by_contact($db, $contact);
if ($customer === null) {
    answer(200, ['found' => false]);
}

// Step 4. A returning customer: their name, their account number, and how many orders are still on the line.
answer(200, [
    'found' => true,
    'name' => $customer['customer_name'],
    'account_no' => format_account_no($customer['account_no']),
    'open_orders' => open_order_count($db, $customer['customer_id']),
]);
