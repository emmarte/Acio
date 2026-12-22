<?php
/** Sesión, protección de formularios y armazón del panel. */
declare(strict_types=1);

namespace Acio;

require_once __DIR__ . '/bootstrap.php';

function start_session(): void
{
    session_name('acio_admin');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
        'use_strict_mode' => true,
    ]);
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', input($_POST, 'csrf')) || ($_SESSION['csrf'] ?? '') === '') {
        http_response_code(400);
        exit('El formulario ha caducado o el archivo era demasiado grande. Vuelve atrás, recarga la página e inténtalo de nuevo.');
    }
}

/** La sesión deja de valer en cuanto cambia la contraseña. */
function logged_in(): bool
{
    return hash_equals(session_key(repo()->setting('admin_hash')), $_SESSION['key'] ?? '');
}

function session_key(string $hash): string
{
    return hash('sha256', "acio|$hash");
}

function flash(string $message, string $kind = 'ok'): void
{
    $_SESSION['flash'][] = [$kind, $message];
}

function redirect(string $to): never
{
    header("Location: $to", true, 303);
    exit;
}

function page_top(string $title, string $active = '', string $css = '../assets/'): void
{
    $links = ['fichas' => 'Fichas', 'categorias' => 'Categorías', 'plantilla' => 'Plantilla', 'ajustes' => 'Ajustes'];
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> · Panel</title>
<link rel="stylesheet" href="<?= $css ?>admin.css?v=<?= VERSION ?>">
</head>
<body class="admin">
<?php if ($active !== ''): ?>
<header class="bar">
  <nav aria-label="Panel">
    <?php foreach ($links as $page => $label): ?>
    <a href="?p=<?= $page ?>"<?= $page === $active ? ' aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach ?>
  </nav>
  <?php if (is_web_url(repo()->setting('public_url'))): ?><a href="<?= e(repo()->setting('public_url')) ?>">Ver la web</a><?php endif ?>
  <form method="post" action="?p=salir"><?= csrf_field() ?><button class="plain">Salir</button></form>
</header>
<?php endif ?>
<main>
<?php
    foreach ($_SESSION['flash'] ?? [] as [$kind, $message]) {
        echo '<p class="notice ' . e($kind) . '" role="status">' . e($message) . '</p>';
    }
    unset($_SESSION['flash']);
}

function page_bottom(): void
{
    echo "</main>\n</body>\n</html>\n";
}
