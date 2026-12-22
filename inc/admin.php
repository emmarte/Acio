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

const LOGO = '<svg viewBox="0 0 34 36" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="6" cy="13" r="5"/><circle cx="17" cy="13" r="5"/><circle cx="28" cy="13" r="5"/><circle cx="11.5" cy="22.5" r="5"/><circle cx="22.5" cy="22.5" r="5" fill="#e64926" stroke="#e64926"/><circle cx="17" cy="31" r="4.2"/><path d="M17 8C17 5 16 3 14 1"/></svg>';

function page_top(string $title, string $active = '', string $css = '../assets/'): void
{
    $links = ['fichas' => 'Proyectos', 'categorias' => 'Categorías', 'plantilla' => 'Plantilla', 'ajustes' => 'Ajustes'];
    $public = $active === '' ? '' : repo()->setting('public_url');
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> · Acio</title>
<link rel="stylesheet" href="<?= $css ?>admin.css?v=<?= VERSION ?>">
</head>
<body>
<div class="frame">
<header class="bar">
  <a class="logo" href="./"><?= LOGO ?>ACIO</a>
  <?php if ($active !== ''): ?>
  <nav aria-label="Panel">
    <?php foreach ($links as $page => $label): ?>
    <a class="tab mono px" href="?p=<?= $page ?>"<?= $page === $active ? ' aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach ?>
    <?php if (is_web_url($public)): ?><a class="tab mono px" href="<?= e($public) ?>">Ver la web</a><?php endif ?>
    <form method="post" action="?p=salir"><?= csrf_field() ?><button class="tab mono px">Salir</button></form>
    <a class="tab mono px go" href="?p=ficha"<?= $active === 'ficha' ? ' aria-current="page"' : '' ?>>Añadir proyecto</a>
  </nav>
  <?php endif ?>
</header>
<main>
<?php
    foreach ($_SESSION['flash'] ?? [] as [$kind, $message]) {
        notice($message, $kind);
    }
    unset($_SESSION['flash']);
}

function notice(string $message, string $kind = 'error'): void
{
    echo '<p class="notice ' . e($kind) . '" role="' . ($kind === 'error' ? 'alert' : 'status') . '">' . e($message) . "</p>\n";
}

/** Título de la página, en su celda. */
function heading(string $title, string $lead = ''): void
{
    echo '<div class="cells top"><div class="cell pad"><h1>' . e($title) . '</h1>' . ($lead === '' ? '' : "<p>$lead</p>") . "</div></div>\n";
}

/** Lámina con el racimo. */
function plate(): void
{
    echo '<div class="plate">' . file_get_contents(__DIR__ . '/racimo.svg') . "</div>\n";
}

/** Botón principal, con su flecha. */
function button(string $label): string
{
    return '<button class="btn px">' . e($label) . '<i></i></button>';
}

function page_bottom(): void
{
    echo "</main>\n</div>\n</body>\n</html>\n";
}
