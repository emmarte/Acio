<?php
declare(strict_types=1);

namespace Acio;

require __DIR__ . '/../inc/admin.php';
start_session();

try {
    $repo = repo();
    if (!$repo->installed()) {
        redirect('../install.php');
    }
} catch (\Throwable $error) {
    error_log('acio: ' . $error->getMessage());
    http_response_code(503);
    exit('No se puede entrar en la base de datos. Mira el registro de errores de PHP.');
}

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post) {
    check_csrf();
}

$page = input($_GET, 'p', 'fichas');
if (!logged_in()) {
    require __DIR__ . '/../inc/pages/entrar.php';
    exit;
}
if ($page === 'salir' && $post) {
    $_SESSION = [];
    session_regenerate_id(true);
    redirect('./');
}
$pages = ['fichas', 'ficha', 'categorias', 'plantilla', 'ajustes'];
require __DIR__ . '/../inc/pages/' . (in_array($page, $pages, true) ? $page : 'fichas') . '.php';
