<?php
// Creates the one owner account. Run once from the project folder: php scripts/setup-owner.php
require __DIR__ . '/../app/bootstrap.php';

echo 'Owner username: ';
$username = trim((string) fgets(STDIN));
echo 'Owner password (at least 8 characters): ';
$password = rtrim((string) fgets(STDIN), "\r\n");

try {
    create_staff_account(db(), $username, $password, 'owner');
} catch (InvalidArgumentException $e) {
    echo $e->getMessage() . PHP_EOL;
    exit(1);
}
echo 'Owner account created.' . PHP_EOL;
