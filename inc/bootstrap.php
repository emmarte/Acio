<?php
declare(strict_types=1);

namespace Acio;

use Pdo\Mysql;
use RuntimeException;

const VERSION = '2.6.2';
const ROOT = __DIR__ . '/..';

require_once __DIR__ . '/Status.php';
require_once __DIR__ . '/Repository.php';
require_once __DIR__ . '/Images.php';
require_once __DIR__ . '/View.php';

/** Settings from config.php, read once. */
function config(): array
{
    static $config = null;
    if ($config === null) {
        $file = ROOT . '/config.php';
        if (!is_file($file)) {
            throw new RuntimeException('config.php is missing: copy config.sample.php and fill in your details.');
        }
        $config = require $file;
        if (!preg_match('/^\w*$/', $config['db']['prefix'] ?? '')) {
            throw new RuntimeException('The table prefix can only have letters, numbers and underscores.');
        }
    }
    return $config;
}

function connect(string $host, int $port, string $name, string $user, string $password): Mysql
{
    return new Mysql(
        "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
        $user,
        $password,
        [
            Mysql::ATTR_ERRMODE => Mysql::ERRMODE_EXCEPTION,
            Mysql::ATTR_DEFAULT_FETCH_MODE => Mysql::FETCH_ASSOC,
            Mysql::ATTR_EMULATE_PREPARES => false,
            Mysql::ATTR_TIMEOUT => 5,
        ],
    );
}

function repo(): Repository
{
    static $repo = null;
    if ($repo === null) {
        $db = config()['db'];
        $pdo = connect($db['host'], (int) ($db['port'] ?? 3306), $db['name'], $db['user'], $db['password']);
        $repo = new Repository($pdo, $db['prefix'] ?? '');
    }
    return $repo;
}

/** Web path of Acio's folder without a trailing slash, or null if it cannot be worked out. */
function web_root(): ?string
{
    static $path = false;
    if ($path === false) {
        $path = is_file(ROOT . '/config.php') ? config()['base_url'] ?? null : null;
        if ($path === null) {
            $root = str_replace('\\', '/', (string) realpath(ROOT));
            $docroot = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
            if ($docroot !== '' && str_starts_with("$root/", "$docroot/")) {
                $path = substr($root, strlen($docroot));
            }
        }
        $path = $path === null ? null : rtrim($path, '/');
    }
    return $path;
}

/** Folder where the images are stored, without a trailing slash. */
function uploads_path(): string
{
    $path = config()['uploads_path'] ?? null;
    if ($path !== null && !isset(config()['uploads_url'])) {
        throw new RuntimeException('uploads_path needs uploads_url too: set both in config.php.');
    }
    return rtrim($path ?? ROOT . '/uploads', '/');
}

/** Web address of that same folder, without a trailing slash. */
function uploads_url(): string
{
    return rtrim(config()['uploads_url'] ?? (web_root() ?? '..') . '/uploads', '/');
}

/** Text printed by the shortcodes; with a value, changes the language first. */
function language(?string $code = null): array
{
    static $strings = null;
    if ($code !== null || $strings === null) {
        $code ??= config()['language'] ?? 'en';
        $file = __DIR__ . "/lang/$code.php";
        if (!preg_match('/^[a-z]{2}(-[a-z]{2})?$/i', $code) || !is_file($file)) {
            if ($strings !== null) {
                throw new RuntimeException("Unknown language: $code");
            }
            error_log("acio: Unknown language: $code");
            $file = __DIR__ . '/lang/en.php';
        }
        $strings = require $file;
    }
    return $strings;
}

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Text value from $_GET or $_POST; ignores arrays someone may send by hand. */
function input(array $source, string $key, string $default = ''): string
{
    $value = $source[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** A web address as people write it: no protocol, no www, no trailing slash. */
function short_address(string $url): string
{
    return rtrim(preg_replace('#^https?://(www\.)?#i', '', $url), '/');
}

function is_web_url(string $url): bool
{
    return (bool) preg_match('#^https?://[^\s"<>]+$#i', $url);
}
