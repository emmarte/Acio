<?php
declare(strict_types=1);

namespace Acio;

use Pdo\Mysql;
use RuntimeException;

const VERSION = '1.1.0';
const ROOT = __DIR__ . '/..';
const UPLOADS = ROOT . '/uploads';

require_once __DIR__ . '/Status.php';
require_once __DIR__ . '/Repository.php';
require_once __DIR__ . '/Images.php';
require_once __DIR__ . '/View.php';

/** Configuración de config.php, leída una sola vez. */
function config(): array
{
    static $config = null;
    if ($config === null) {
        $file = ROOT . '/config.php';
        if (!is_file($file)) {
            throw new RuntimeException('Falta config.php: copia config.sample.php y rellena los datos.');
        }
        $config = require $file;
        if (!preg_match('/^\w*$/', $config['db']['prefix'] ?? '')) {
            throw new RuntimeException('El prefijo de tablas solo admite letras, números y guion bajo.');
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

/** Ruta web de la carpeta de la aplicación, sin barra final. */
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $base = config()['base_url'] ?? null;
        if ($base === null) {
            $root = str_replace('\\', '/', (string) realpath(ROOT));
            $docroot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
            $base = $docroot !== '' && str_starts_with($root . '/', rtrim($docroot, '/') . '/')
                ? substr($root, strlen(rtrim($docroot, '/')))
                : '';
        }
        $base = rtrim($base, '/');
    }
    return $base;
}

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Valor de texto de $_GET o $_POST; ignora los arrays que alguien mande a mano. */
function input(array $source, string $key, string $default = ''): string
{
    $value = $source[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function is_web_url(string $url): bool
{
    return (bool) preg_match('#^https?://[^\s"<>]+$#i', $url);
}
