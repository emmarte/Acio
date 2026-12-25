<?php
/** Session, form protection and page layout for the admin panel. */
declare(strict_types=1);

namespace Acio;

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/TwoFactor.php';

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
        exit('The form has expired or the file was too large. Go back, reload the page and try again.');
    }
}

/** The session stops being valid as soon as the password or the two-factor secret change. */
function logged_in(): bool
{
    return hash_equals(session_key(), $_SESSION['key'] ?? '');
}

function session_key(): string
{
    return hash('sha256', 'acio|' . repo()->setting('admin_hash') . '|' . repo()->setting('totp_secret'));
}

/** Marks this session as logged in, under a new id. */
function log_in(): void
{
    session_regenerate_id(true);
    unset($_SESSION['pending'], $_SESSION['pending_until']);
    $_SESSION['key'] = session_key();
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

/** URL of a file inside Acio's folder, wherever the admin panel lives. */
function asset(string $path): string
{
    return (web_root() ?? '..') . '/' . $path;
}

function page_top(string $title, string $active = ''): void
{
    $links = ['projects' => 'Projects', 'categories' => 'Categories', 'template' => 'Template', 'settings' => 'Settings'];
    $public = $active === '' ? '' : repo()->setting('public_url');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> · Acio</title>
<link rel="icon" href="<?= e(asset('assets/icon.svg')) ?>" type="image/svg+xml">
<link rel="icon" href="<?= e(asset('assets/icon.png')) ?>" type="image/png" sizes="180x180">
<link rel="apple-touch-icon" href="<?= e(asset('assets/icon.png')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/admin.css')) ?>?v=<?= filemtime(dirname(__DIR__) . '/assets/admin.css') ?>">
</head>
<body>
<div class="frame">
<header class="bar">
  <a class="logo" href="./"><?= LOGO ?>Acio</a>
  <?php if ($active !== ''): ?>
  <nav aria-label="Admin">
    <?php foreach ($links as $page => $label): ?>
    <a class="tab mono" href="?p=<?= $page ?>"<?= $page === $active ? ' aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach ?>
    <?php if (is_web_url($public)): ?><a class="tab mono" href="<?= e($public) ?>">View site</a><?php endif ?>
    <form method="post" action="?p=logout"><?= csrf_field() ?><button class="tab mono">Log out</button></form>
    <a class="tab mono go" href="?p=project"<?= $active === 'project' ? ' aria-current="page"' : '' ?>>Add project</a>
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

/** Page title, in its own cell. */
function heading(string $title, string $lead = ''): void
{
    echo '<div class="cells top"><div class="cell pad"><h1>' . e($title) . '</h1>' . ($lead === '' ? '' : "<p>$lead</p>") . "</div></div>\n";
}

/** Date as shown in the panel, which is always in English. */
function short_date(?string $date): string
{
    return $date === null ? '' : new \DateTimeImmutable($date)->format('j M Y');
}

/** Main button. */
function button(string $label): string
{
    return '<button class="btn">' . e($label) . '</button>';
}

function page_bottom(): void
{
    echo "</main>\n";
    // Only inside the panel: the log in page does not tell anyone the version.
    if (isset($_SESSION['key'])) {
        echo '<footer class="foot mono"><a href="https://github.com/emmarte/acio/releases">Acio ' . VERSION . "</a></footer>\n";
    }
    echo "</div>\n</body>\n</html>\n";
}
