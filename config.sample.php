<?php
// Copy this file to config.php and fill in your details.
return [
    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'database_name',
        'user'     => 'username',
        'password' => 'password',
        'prefix'   => 'acio_',   // letters, numbers and underscores
    ],
    // Language of the text printed by the shortcodes: en, es or gl (see inc/lang/).
    'language' => 'en',
    // Web path of this folder, without a trailing slash, for example '/acio'.
    // null works it out; set it if your server uses aliases or symbolic links.
    'base_url' => null,
];
