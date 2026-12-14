<?php
// Sets a new owner password, for example after a forgotten password. Run: php scripts/reset-owner-password.php
require __DIR__ . '/../app/bootstrap.php';

$ownerId = db()->query("SELECT staff_id FROM StaffAccounts WHERE role = 'owner'")->fetchColumn();
if ($ownerId === false) {
    echo 'There is no owner account yet. Run php scripts/setup-owner.php first.' . PHP_EOL;
    exit(1);
}

echo 'New owner password: ';
$password = rtrim((string) fgets(STDIN), "\r\n");

try {
    reset_staff_password(db(), (int) $ownerId, $password);
} catch (InvalidArgumentException $e) {
    echo $e->getMessage() . PHP_EOL;
    exit(1);
}
echo 'Owner password reset.' . PHP_EOL;
