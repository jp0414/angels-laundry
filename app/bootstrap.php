<?php
// Loaded first by every page and script: settings, the session, the database connection and small helpers.
// The business rules live in the other app/*.php files; pages only read input, call them and show the result.

date_default_timezone_set('Asia/Manila');
error_reporting(E_ALL);
ini_set('display_errors', '1'); // a local XAMPP app: problems show on the page, and the smoke test catches them

define('APP_ROOT', dirname(__DIR__));

require __DIR__ . '/format.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/prices.php';
require __DIR__ . '/customers.php';
require __DIR__ . '/payments.php';
require __DIR__ . '/orders.php';
require __DIR__ . '/status.php';
require __DIR__ . '/receipt.php';
require __DIR__ . '/order-card.php';
require __DIR__ . '/reports.php';
require __DIR__ . '/report-tables.php';
require __DIR__ . '/chart.php';
require __DIR__ . '/sale-form.php';
require __DIR__ . '/layout.php';

// Web requests get a session. Its cookie is scoped to this app's folder and hidden from JavaScript.
// Every PHP app on XAMPP cleans the shared C:\xampp\tmp of sessions idle for 24 minutes, which signed staff out of a
// half-typed order. That cleanup never reaches a folder inside it, so ours live in one, for 12 idle hours: a shop day.
if (PHP_SAPI !== 'cli') {
    $folder = rtrim(ini_get('session.save_path') ?: sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'angel-laundry';
    if (!is_dir($folder)) {
        mkdir($folder, 0700, true);
    }
    session_save_path($folder);
    ini_set('session.gc_maxlifetime', '43200');
    session_name('angel_laundry');
    session_set_cookie_params(['path' => base_path(), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// ---------------------------------------------------------------- Database

// The MySQL settings in config/database.php.
function db_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = APP_ROOT . '/config/database.php';
        if (!is_file($file)) {
            echo 'Copy config/database.example.php to config/database.php first.' . PHP_EOL;
            exit(1);
        }
        $cfg = require $file;
    }
    return $cfg;
}

// Opens a connection. With $withDb = false it connects to the server without choosing a database.
function connect(array $cfg, bool $withDb = true): PDO
{
    $dsn = "mysql:host={$cfg['host']};port={$cfg['port']};charset=utf8mb4";
    if ($withDb) {
        $dsn .= ";dbname={$cfg['name']}";
    }
    $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+08:00'");
    return $pdo;
}

// The one shared connection every page uses.
function db(): PDO
{
    static $pdo = null;
    return $pdo ??= connect(db_config());
}

// Runs every statement in a .sql file. Statements end with ";" at the end of a line; no other line may end that way.
function run_sql_file(PDO $db, string $path): void
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException("Cannot read $path.");
    }
    foreach (preg_split('/;\s*$/m', $sql) as $statement) {
        $code = trim(preg_replace('/^\s*--.*$/m', '', $statement));
        if ($code !== '') {
            $db->exec($statement);
        }
    }
}

// Drops the database $name, creates it again and loads the schema and the price list.
function rebuild_database(array $cfg, string $name): PDO
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        throw new InvalidArgumentException('A database name may only use letters, digits and underscores.');
    }
    $server = connect($cfg, false);
    $server->exec("DROP DATABASE IF EXISTS `$name`");
    $server->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
    $db = connect(['name' => $name] + $cfg);
    run_sql_file($db, APP_ROOT . '/database/schema.sql');
    run_sql_file($db, APP_ROOT . '/database/prices.sql');
    return $db;
}

// Runs $work inside one transaction: everything it writes is saved together, or nothing is.
// If a transaction is already open, $work joins it and the outer caller commits or rolls back.
// Saves take turns, each holding its database's lock: two phones saving the same order at the same moment would
// otherwise both pass its checks. The second waits (up to 10 s), then reads what the first saved.
function in_transaction(PDO $db, callable $work): mixed
{
    if ($db->inTransaction()) {
        return $work();
    }
    if ((int) $db->query('SELECT GET_LOCK(DATABASE(), 10)')->fetchColumn() !== 1) {
        throw new RuntimeException('Another save took more than 10 seconds. Try again.');
    }
    $db->beginTransaction();
    try {
        $result = $work();
        $db->commit();
        return $result;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    } finally {
        $db->query('SELECT RELEASE_LOCK(DATABASE())');
    }
}

// A time as the DATETIME text the database stores (Manila time).
function db_time(DateTimeImmutable $t): string
{
    return $t->setTimezone(new DateTimeZone('Asia/Manila'))->format('Y-m-d H:i:s');
}

// ---------------------------------------------------------------- Requests and output

function now(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
}

// The shop details from config/shop.php, with 'hours' built from its opening and closing times: "7:00 AM – 7:00 PM".
function shop(): array
{
    static $shop = null;
    if ($shop === null) {
        $shop = require APP_ROOT . '/config/shop.php';
        $clock = fn (string $at): string => DateTimeImmutable::createFromFormat('!H:i', $at)->format('g:i A');
        $shop['hours'] = $clock($shop['opens']) . ' – ' . $clock($shop['closes']);
    }
    return $shop;
}

// Escapes text before it goes into HTML.
function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

// A posted form field as text. Missing fields, and lists sent by a tampered form, become ''.
function post(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

// A posted list of text fields, such as qty[3] = "2". Anything else becomes [].
function post_list(string $name): array
{
    $value = $_POST[$name] ?? [];
    if (!is_array($value)) {
        return [];
    }
    foreach ($value as $item) {
        if (!is_string($item)) {
            return [];
        }
    }
    return $value;
}

// A query-string value as text, like post().
function get_param(string $name): string
{
    $value = $_GET[$name] ?? '';
    return is_string($value) ? $value : '';
}

// Reads the value of an <input type="datetime-local"> (2026-12-08T14:30) as Manila time, or null.
function parse_local_time(string $input): ?DateTimeImmutable
{
    $input = trim($input);
    foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s'] as $format) {
        $t = DateTimeImmutable::createFromFormat('!' . $format, $input, new DateTimeZone('Asia/Manila'));
        // Formatting it back catches dates that don't exist, such as Feb 31.
        if ($t !== false && $t->format($format) === $input) {
            return $t;
        }
    }
    return null;
}

// ---------------------------------------------------------------- Paths and navigation

// The URL folder of the app, worked out from where it sits under the web root:
// C:\xampp\htdocs\angel-laundry under C:/xampp/htdocs gives "/angel-laundry/". Outside a web server it is "/".
function detect_base_path(string $appRoot, string $docRoot): string
{
    if (trim($docRoot) === '') {
        return '/';
    }
    $app = rtrim(str_replace('\\', '/', $appRoot), '/');
    $doc = rtrim(str_replace('\\', '/', $docRoot), '/');
    if ($doc !== '' && stripos($app . '/', $doc . '/') !== 0) {
        return '/';
    }
    $folder = trim(substr($app, strlen($doc)), '/');
    return $folder === '' ? '/' : '/' . $folder . '/';
}

// The URL folder the app is served from, such as "/angel-laundry/", worked out once per request.
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $doc = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
        $base = detect_base_path(realpath(APP_ROOT) ?: APP_ROOT, $doc === '' ? '' : (realpath($doc) ?: $doc));
    }
    return $base;
}

// A link inside the app: url('staff/pay.php?id=3') gives "/angel-laundry/staff/pay.php?id=3".
function url(string $path = ''): string
{
    return base_path() . ltrim($path, '/');
}

// The full address of a page, as someone would type it: absolute_url() gives "http://localhost/angel-laundry/".
function absolute_url(string $path = ''): string
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}

// A link to a file in assets/, with ?v=<last modified time> so browsers can cache it for a year.
function asset(string $path): string
{
    $file = APP_ROOT . '/assets/' . $path;
    return url('assets/' . $path) . '?v=' . (is_file($file) ? filemtime($file) : 0);
}

// Sends the browser to a page inside the app, and stops this one.
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

// A one-time message shown on the next page, such as "Order 08-04 saved."
function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

// The one-time message for this page, or null. Reading it clears it.
function take_flash(): ?string
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_string($message) ? $message : null;
}

// A refused form's messages (box => message) and what was typed, kept for the page it goes back to. For forms
// that post to a handler of their own and then redirect, like staff/status.php. $key names that page ("order-3").
function send_back(string $key, array $errors, array $typed): void
{
    $_SESSION['sent_back'] = [$key => ['errors' => $errors, 'typed' => $typed]];
}

// The messages and typed values a refused form left for this page ($key), cleared once read.
function take_sent_back(string $key): array
{
    $back = $_SESSION['sent_back'][$key] ?? ['errors' => [], 'typed' => []];
    unset($_SESSION['sent_back'][$key]);
    return $back;
}
