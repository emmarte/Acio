# Acio

Catálogo de proyectos propios para tu web: categorías con subcategorías, estados, búsqueda, plantilla editable y un panel sencillo. Se muestra en cualquier web mediante shortcodes PHP, con el diseño que tú quieras. PHP y MariaDB, sin dependencias ni paso de compilación.

*Acio* es «racimo» en gallego: muchas piezas que cuelgan de un mismo sitio.

## Requisitos

- PHP 8.4 o superior con `pdo_mysql` y `mbstring`. Con versiones anteriores no arranca.
- MariaDB 10.6 o superior, o MySQL 8 o superior.
- Apache o LiteSpeed con `.htaccess`. En nginx, bloquea tú `/inc/` y la ejecución de PHP en `/uploads/`.

## Instalación

1. Crea una base de datos y un usuario (también vale una que ya tengas: las tablas llevan prefijo).
2. Copia `config.sample.php` como `config.php` y pon tus datos.
3. Sube la carpeta con el nombre que quieras, por ejemplo `/acio`.
4. Abre `/acio/install.php`, elige la contraseña del panel y, al terminar, borra `install.php`.

El panel queda en `/acio/admin/`.

## Mostrar los proyectos en tu web

Acio no tiene página pública propia: pone los datos y tu web pone el diseño. Los shortcodes son funciones PHP que devuelven HTML limpio, sin estilos ni JavaScript.

```php
<?php require_once '/ruta/completa/acio/acio.php'; ?>

<?= acio_filtros() ?>
<?= acio_lista() ?>
```

| Shortcode | Qué devuelve |
| --- | --- |
| `acio_lista()` | El listado, según la plantilla del panel |
| `acio_filtros()` | Estados, categorías y buscador juntos |
| `acio_estados()`, `acio_categorias()`, `acio_buscador()` | Cada filtro por separado |
| `acio_proyecto(7)` | Un proyecto concreto |
| `acio_nuevos(3)` | Los tres últimos |
| `acio_azar()` | Uno al azar |
| `acio_total('activo')` | Un número |
| `acio_datos()` | Un array, para montar el HTML a mano |

Se pueden acotar y combinar:

```php
<?= acio_lista(estado: 'cerrado', orden: 'recientes') ?>
<?= acio_lista(categoria: 3, limite: 5, filtrable: false) ?>
<?= acio_nuevos(3, plantilla: '<p>{enlace}, {fechas}</p>') ?>
```

- `estado`: `activo`, `proximo` o `cerrado`. Los pendientes nunca salen.
- `orden`: `nombre`, `recientes` o `antiguos`.
- `filtrable: false` hace que esa lista ignore los filtros de la página.

Los filtros viajan en la dirección con el prefijo `a_`, así que no chocan con los parámetros de tu CMS. En Textpattern, por ejemplo:

```html
<txp:php>require_once '/ruta/completa/acio/acio.php'; echo acio_lista();</txp:php>
```

En la carpeta `ejemplo/` hay una página completa hecha solo con shortcodes. Puedes copiarla, cambiarla o borrarla.

## Plantilla

En **Plantilla**, dentro del panel, se edita el HTML de cada proyecto con marcadores como `{tema}`, `{imagen}` o `{fechas}`. Con `{?url}…{/url}` un trozo solo sale si hay contenido.

## Copia de seguridad

La base de datos (tablas `acio_…`), `config.php` y la carpeta `uploads/`.

## He olvidado la contraseña del panel

Borra la fila `admin_hash` de la tabla `acio_settings` y vuelve a abrir `install.php` (súbelo otra vez si lo borraste). Los proyectos se conservan; solo se vuelve a pedir la contraseña.

## Licencia

[GPL v3](LICENSE). Acio está inspirado en [Enthusiast](https://github.com/angelasabas/enthusiast), de Angela Sabas, pero su código es nuevo.

Las tipografías del panel (Inter Tight y Geist Mono) y del ejemplo (Pixelify Sans y Figtree) llevan su propia licencia, la SIL Open Font License, junto a los archivos.
