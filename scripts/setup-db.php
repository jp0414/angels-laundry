<?php
// Creates the main database from database/schema.sql and database/prices.sql.
// Usage:  php scripts/setup-db.php            builds it only if it has no tables yet
//         php scripts/setup-db.php --reset    drops it and builds it again (every order is lost)

if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}

require __DIR__ . '/../app/bootstrap.php';

$cfg = db_config();
$name = $cfg['name'];

$tables = connect($cfg, false)->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?');
$tables->execute([$name]);

if ((int) $tables->fetchColumn() > 0 && !in_array('--reset', $argv, true)) {
    echo "Database $name already has tables, so nothing was changed. Use --reset to rebuild it (this deletes its data)." . PHP_EOL;
} else {
    rebuild_database($cfg, $name);
}
echo "Database $name is ready." . PHP_EOL;
