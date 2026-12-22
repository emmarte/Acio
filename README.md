# Acio

Catálogo de proyectos propios para tu web: categorías con subcategorías, estados, búsqueda, plantilla editable y un panel sencillo. PHP y MariaDB, sin dependencias ni paso de compilación.

*Acio* es «racimo» en gallego: muchas piezas que cuelgan de un mismo sitio.

## Requisitos

- PHP 8.4 o superior con `pdo_mysql` y `mbstring`. Con versiones anteriores no arranca.
- MariaDB 10.6 o superior, o MySQL 8 o superior.
- Apache o LiteSpeed con `.htaccess`. En nginx, bloquea tú `/inc/` y la ejecución de PHP en `/uploads/`.

## Instalación

1. Crea una base de datos y un usuario (también vale una que ya tengas: las tablas llevan prefijo).
2. Copia `config.sample.php` como `config.php` y pon tus datos.
3. Sube la carpeta con el nombre que quieras, por ejemplo `/proyectos`.
4. Abre `/proyectos/install.php`, elige la contraseña del panel y, al terminar, borra `install.php`.

El panel queda en `/proyectos/admin/`.

## Dentro de otra página

```php
<link rel="stylesheet" href="/proyectos/assets/acio.css">
<?php require_once '/ruta/completa/proyectos/embed.php'; ?>
<?= acio_list() ?>                              <!-- todo, con filtros -->
<?= acio_list(estado: 'closed') ?>              <!-- solo los cerrados -->
<?= acio_list(categoria: 3, filtros: false) ?>  <!-- una categoría -->
```

Los filtros usan parámetros con el prefijo `a_`, así que no chocan con los de tu CMS.

## Cambiar el aspecto

- **Plantilla**, en el panel: el HTML de cada ficha, con marcadores como `{tema}`, `{imagen}` o `{fechas}`.
- Los colores son las variables `--a-…` del principio de `assets/acio.css`, cada una con su versión de día y de noche.

## Copia de seguridad

La base de datos (tablas `acio_…`), `config.php` y la carpeta `uploads/`.

## He olvidado la contraseña del panel

Borra la fila `admin_hash` de la tabla `acio_settings` y vuelve a abrir `install.php` (súbelo otra vez si lo borraste). Las fichas se conservan; solo se vuelven a pedir el título y la contraseña.

## Licencia

[GPL v3](LICENSE). Acio está inspirado en [Enthusiast](https://github.com/angelasabas/enthusiast), de Angela Sabas, pero su código es nuevo.

Las tipografías Pixelify Sans y Figtree se distribuyen con su propia licencia, la SIL Open Font License (en `assets/fonts/`).
