# Acio

A small catalogue for your own projects: categories and subcategories, statuses, search, an editable template and a simple admin panel. It shows up on any website through PHP shortcodes, with whatever design you like. PHP and MariaDB, no dependencies and no build step.

*Acio* is Galician for "bunch of grapes": many pieces hanging from the same place.

## Requirements

- PHP 8.4 or later with `pdo_mysql` and `mbstring`. It will not run on earlier versions.
- MariaDB 10.6 or later, or MySQL 8 or later.
- Apache or LiteSpeed with `.htaccess` support. On nginx, block `/inc/` and PHP execution in `/uploads/` yourself.

## Installation

1. Create a database and a user. An existing database works too, since the tables are prefixed.
2. Copy `config.sample.php` to `config.php` and fill in your details.
3. Upload the folder under any name you like, for example `/acio`.
4. Open `/acio/` and choose the admin password. That is also the address of the admin panel from then on.

## Moving the admin panel

The admin panel opens at Acio's own folder, whatever you call it. To have it somewhere else:

1. Create a folder anywhere on your site with an `index.php` that points to Acio's `inc/panel.php`:

   ```php
   <?php require __DIR__ . '/../acio/inc/panel.php';
   ```

2. Set `'admin_here' => false` in `config.php`, so that Acio's folder answers with a 404.

Acio itself must stay in a folder your web server can reach, because the styles are served from there.

## Two-factor authentication

Turn it on in **Settings**. After the password, the admin panel will ask for a 6-digit code from any authenticator app. The QR code is drawn on your own server, and you get eight recovery codes that work once each.

If you lose both your phone and the codes, delete the `totp_secret` row from the `acio_settings` table.

For single sign-on, put a service such as Cloudflare Access in front of the admin panel.

## Hiding Acio's folder

Images are the only thing on your public pages that points to Acio's folder. To keep its name out of them, create a folder somewhere else and set both options in `config.php`:

| Option | Meaning | Example |
| --- | --- | --- |
| `uploads_path` | Folder on the server | `__DIR__ . '/../images'` |
| `uploads_url` | Web address of that same folder | `'/images'` |

If you already have images, move them there too. On nginx, block PHP execution in that folder as well.

## Showing projects on your site

Acio has no public page of its own: it provides the data and your site provides the design. The shortcodes are PHP functions that return clean HTML, with no styles or JavaScript.

```php
<?php require_once '/full/path/to/acio/acio.php'; ?>

<?= acio_filters() ?>
<?= acio_list() ?>
```

| Shortcode | Returns |
| --- | --- |
| `acio_list()` | The project list, using the template from the admin panel |
| `acio_filters()` | Status links, category links and search form together |
| `acio_statuses()`, `acio_categories()`, `acio_search()` | Each of those filters on its own |
| `acio_project(7)` | A single project, by id |
| `acio_newest(3)` | The three most recently opened active projects |
| `acio_random()` | A random active project |
| `acio_count('active')` | A number |
| `acio_data()` | An array, to build the HTML yourself |
| `acio_language('es')` | Nothing: it changes the language of the shortcodes that follow |

They can be narrowed down and combined:

```php
<?= acio_list(status: 'closed', order: 'newest') ?>
<?= acio_list(category: 3, limit: 5, filterable: false) ?>
<?= acio_newest(3, template: '<p>{link}, {dates}</p>') ?>
```

| Option | Meaning |
| --- | --- |
| `status` | `active`, `upcoming` or `closed`. Pending projects are never shown |
| `category` | Category id, subcategories included |
| `order` | `manual`, `name`, `newest` or `oldest`. When omitted, the one chosen in the admin panel. If you set it on a list, give `acio_filters()` or `acio_search()` the same one, so their selector matches |
| `limit` | Maximum number of projects |
| `template` | HTML for each project, instead of the template from the admin panel |
| `filterable` | With `false`, the list ignores the filters on the page |

Not every shortcode takes every option; `acio.php` has the full signatures.

Filters travel in the URL with an `a_` prefix, so they do not clash with your CMS parameters. In Textpattern, for example:

```html
<txp:php>require_once '/full/path/to/acio/acio.php'; echo acio_list();</txp:php>
```

The `example/` folder has a complete page built only with shortcodes. Copy it, change it or delete it.

## Template

**Template**, in the admin panel, is where you edit the HTML for each project. These are the tags you can use:

| Tag | Content |
| --- | --- |
| `{id}` | Project id |
| `{name}` | Name |
| `{subtitle}` | Subtitle |
| `{type}` | Type of site |
| `{url}` | Full web address, for links |
| `{address}` | Web address without `https://` or `www`, for reading |
| `{link}` | Name linked to the address, or just the name if there is none |
| `{description}` | Description |
| `{image}` | Full `<img>` tag, or nothing if there is no image |
| `{image-path}` | Just the path of the image |
| `{width}`, `{height}` | Image size |
| `{categories}` | Categories with their full path |
| `{status}` | Status, as text in the language of the site |
| `{class}` | `active`, `upcoming` or `closed`, to use as a CSS class |
| `{opened}`, `{closed}` | Opening and closing dates |
| `{dates}` | Both dates as a phrase |

Anything inside `{?url}…{/url}` is only printed when that tag has content. It works with any tag.

## Order

**Projects → Order**, in the admin panel, decides the order of the lists: by name, newest first, oldest first or by hand, moving each project up or down. It applies to every shortcode that does not set its own `order`. Projects without an opening date go last when sorting by date, and new projects go last when sorting by hand.

## Statuses

| Status | Meaning |
| --- | --- |
| Pending | A draft: only visible in the admin panel |
| Upcoming | Announced, but not open yet |
| Active | Open |
| Closed | Finished or offline, kept for the record |

## Languages

The admin panel is in English. The text printed by the shortcodes can be in English, Spanish or Galician: set `language` in `config.php` to `en`, `es` or `gl`. On multilingual sites, call `acio_language('gl')` before the shortcodes. To add a language, copy one of the files in `inc/lang/`.

## Backups

Keep the database (the `acio_…` tables), `config.php` and the images folder (`uploads/`, unless you changed it).

## Forgotten admin password

Delete the `admin_hash` row from the `acio_settings` table and open the admin panel. Your projects are kept; you will only be asked for a new password.

## License

[GPL v3](LICENSE). Acio is inspired by [Enthusiast](https://github.com/angelasabas/enthusiast), by Angela Sabas, but its code is new.

The fonts used by the admin panel (Inter Tight and Geist Mono) and by the example (Pixelify Sans and Figtree) are distributed under their own license, the SIL Open Font License, included next to the font files.
