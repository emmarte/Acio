<?php
// Copia este archivo como config.php y rellena tus datos.
return [
    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'nombre_bd',
        'user'     => 'usuario',
        'password' => 'contraseña',
        'prefix'   => 'acio_',   // letras, números y guion bajo
    ],
    // Ruta web de esta carpeta, sin barra final (p. ej. '/proyectos').
    // Con null se calcula sola; indícala si el servidor usa alias o enlaces simbólicos.
    'base_url' => null,
];
