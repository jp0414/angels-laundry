<?php
// Runs the app's checks against a throwaway database (angel_laundry_test); the main database is never touched.
// Usage:  php scripts/self-check.php            every tests/test-*.php file, in name order
//         php scripts/self-check.php orders     only the files whose name contains "orders"
// Ends with "ALL PASS" (exit code 0) or "<n> FAILED" (exit code 1).

if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../tests/helpers.php';

// Any warning or notice inside a check is a bug, so it stops that file and counts as a failure.
// A call written with @ (a warning the check expects) is left alone.
set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$filter = $argv[1] ?? '';
$files = glob(__DIR__ . '/../tests/test-*.php') ?: [];
sort($files, SORT_STRING);
$files = array_values(array_filter($files, fn ($f) => $filter === '' || str_contains(basename($f), $filter)));

if ($files === []) {
    echo "No test file matches \"$filter\"." . PHP_EOL . '1 FAILED' . PHP_EOL;
    exit(1);
}

foreach ($files as $file) {
    $name = basename($file);
    echo "== $name" . PHP_EOL;
    try {
        // Each file runs in its own scope, so its variables can't leak into the next file.
        (static function (string $file): void {
            require $file;
        })($file);
    } catch (Throwable $e) {
        $GLOBALS['failures']++;
        echo "FAIL $name crashed: " . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')' . PHP_EOL;
    }
}

if ($GLOBALS['failures'] === 0) {
    echo 'ALL PASS' . PHP_EOL;
    exit(0);
}
echo $GLOBALS['failures'] . ' FAILED' . PHP_EOL;
exit(1);
