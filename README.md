# Acio

A small catalogue for your own projects: categories and subcategories, statuses, search, an editable template and a simple admin panel. It shows up on any website through PHP shortcodes, with whatever design you like. PHP and MariaDB, no dependencies and no build step.

*Acio* is Galician for "bunch of grapes": many pieces hanging from the same place.

The admin panel, the shortcode names and the text they output are in Spanish.

## Requirements

- PHP 8.4 or later with `pdo_mysql` and `mbstring`. It will not run on earlier versions.
- MariaDB 10.6 or later, or MySQL 8 or later.
- Apache or LiteSpeed with `.htaccess` support. On nginx, block `/inc/` and PHP execution in `/uploads/` yourself.

## Installation

1. Create a database and a user. An existing database works too, since the tables are prefixed.
2. Copy `config.sample.php` to `config.php` and fill in your details.
3. Upload the folder under any name you like, for example `/acio`.
4. Open `/acio/install.php`, choose the admin password and, once it finishes, delete `install.php`.

The admin panel lives at `/acio/admin/`.

## Showing projects on your site

Acio has no public page of its own: it provides the data and your site provides the design. The shortcodes are PHP functions that return clean HTML, with no styles or JavaScript.

```php
<?php require_once '/full/path/to/acio/acio.php'; ?>

<?= acio_filtros() ?>
<?= acio_lista() ?>
```

| Shortcode | Returns |
| --- | --- |
| `acio_lista()` | The project list, using the template from the admin panel |
| `acio_filtros()` | Status links, category links and search form together |
| `acio_estados()`, `acio_categorias()`, `acio_buscador()` | Each of those filters on its own |
| `acio_proyecto(7)` | A single project, by id |
| `acio_nuevos(3)` | The three most recently opened active projects |
| `acio_azar()` | A random active project |
| `acio_total('activo')` | A number |
| `acio_datos()` | An array, to build the HTML yourself |

They can be narrowed down and combined:

```php
<?= acio_lista(estado: 'cerrado', orden: 'recientes') ?>
<?= acio_lista(categoria: 3, limite: 5, filtrable: false) ?>
<?= acio_nuevos(3, plantilla: '<p>{enlace}, {fechas}</p>') ?>
```

| Option | Meaning |
| --- | --- |
| `estado` | Status: `activo` (active), `proximo` (upcoming) or `cerrado` (closed). Pending projects are never shown |
| `categoria` | Category id, subcategories included |
| `orden` | Order: `nombre` (name), `recientes` (newest) or `antiguos` (oldest) |
| `limite` | Maximum number of projects |
| `plantilla` | HTML for each project, instead of the template from the admin panel |
| `filtrable` | With `false`, the list ignores the filters on the page |

Not every shortcode takes every option; `acio.php` has the full signatures.

Filters travel in the URL with an `a_` prefix, so they do not clash with your CMS parameters. In Textpattern, for example:

```html
<txp:php>require_once '/full/path/to/acio/acio.php'; echo acio_lista();</txp:php>
```

The `ejemplo/` folder has a complete page built only with shortcodes. Copy it, change it or delete it.

## Template

**Plantilla**, in the admin panel, is where you edit the HTML for each project, using tags such as `{tema}` (subject), `{imagen}` (image) or `{fechas}` (dates). The full list is on that page. Anything inside `{?url}…{/url}` is only printed when that tag has content.

## Backups

Keep the database (the `acio_…` tables), `config.php` and the `uploads/` folder.

## Forgotten admin password

Delete the `admin_hash` row from the `acio_settings` table and open `install.php` again (upload it again if you deleted it). Your projects are kept; you will only be asked for a new password.

## License

[GPL v3](LICENSE). Acio is inspired by [Enthusiast](https://github.com/angelasabas/enthusiast), by Angela Sabas, but its code is new.

The fonts used by the admin panel (Inter Tight and Geist Mono) and by the example (Pixelify Sans and Figtree) are distributed under their own license, the SIL Open Font License, included next to the font files.
