<?php
/** Front controller of the admin panel. It is loaded by Acio's index.php, or by one in any other folder. */
declare(strict_types=1);

namespace Acio;

require __DIR__ . '/admin.php';
start_session();

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$problem = '';
try {
    $repo = repo();
    $installed = $repo->installed();
} catch (\Throwable $error) {
    error_log('acio: ' . $error->getMessage());
    http_response_code(503);
    $installed = false;
    $problem = $error instanceof \PDOException
        ? 'Cannot connect to the database. Check the details in config.php; the PHP error log has the full message.'
        : $error->getMessage();
}

if ($post && $problem === '') {
    check_csrf();
}
if (!$installed) {
    require __DIR__ . '/pages/install.php';
    return;
}
$page = input($_GET, 'p', 'projects');
$twoFactor = new TwoFactor($repo);
if (!logged_in()) {
    require __DIR__ . '/pages/login.php';
    return;
}
if ($page === 'logout' && $post) {
    $_SESSION = [];
    session_regenerate_id(true);
    redirect('./');
}
$pages = ['projects', 'project', 'order', 'categories', 'template', 'settings', 'two-factor'];
require __DIR__ . '/pages/' . (in_array($page, $pages, true) ? $page : 'projects') . '.php';
