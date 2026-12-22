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
    // false closes the admin panel in this folder, once you have it somewhere else.
    'admin_here' => true,
    // Where the images are stored and their web address. null means Acio's own uploads
    // folder. Set both to keep Acio's folder name out of your public pages, for example
    // __DIR__ . '/../images' and '/images'. The folder has to exist.
    'uploads_path' => null,
    'uploads_url' => null,
];
