<?php
// The admin panel lives here. To have it somewhere else, see "Moving the admin panel" in the README.
$config = is_file(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];
if (($config['admin_here'] ?? true) === false) {
    http_response_code(404);
    exit('Not found.');
}
require __DIR__ . '/inc/panel.php';
