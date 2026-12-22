<?php
/**
 * Acio shortcodes. Include this file in any PHP page:
 *
 *   <?php require_once '/path/to/acio/acio.php'; ?>
 *   <?= acio_list() ?>
 *
 * They return unstyled HTML (or data, for acio_data). They never print anything
 * themselves and, if something fails, they log it and return an empty value.
 *
 * Common options:
 *   status      'active', 'upcoming' or 'closed'. All three when omitted.
 *   category    category id; includes its subcategories.
 *   order       'manual', 'name', 'newest' or 'oldest'. The one chosen in the admin panel when omitted.
 *   limit       maximum number of projects.
 *   template    HTML for each project, instead of the template in the admin panel.
 */
declare(strict_types=1);

require_once __DIR__ . '/inc/bootstrap.php';

/** The list. With filterable: true it follows the filters printed by acio_filters(). */
function acio_list(?string $status = null, ?int $category = null, ?string $order = null, ?int $limit = null, ?string $template = null, bool $filterable = true): string
{
    return Acio\guard(fn() => Acio\View::items(Acio\View::select($status, $category, $order, $limit, $filterable), $template), '');
}

/** All the filters together: statuses, categories and search. If the list has its own order, give the same here. */
function acio_filters(?string $status = null, ?int $category = null, ?string $order = null): string
{
    return ($status === null ? acio_statuses($category) : '') . acio_categories($status, $category) . acio_search($order);
}

/** Links to filter by status. */
function acio_statuses(?int $category = null): string
{
    return Acio\guard(fn() => Acio\View::statusNav($category), '');
}

/** Links to filter by category; choosing one shows its subcategories. */
function acio_categories(?string $status = null, ?int $category = null): string
{
    return Acio\guard(fn() => Acio\View::categoryNav($status, $category), '');
}

/** Search form with an order selector; order is the one selected until the visitor picks another. */
function acio_search(?string $order = null): string
{
    return Acio\guard(fn() => Acio\View::searchForm($order), '');
}

/** A single project, by id. */
function acio_project(int $id, ?string $template = null): string
{
    return Acio\guard(fn() => Acio\View::items(Acio\View::one($id), $template, wrap: false), '');
}

/** The most recently opened active projects. */
function acio_newest(int $limit = 1, ?string $template = null): string
{
    return acio_list('active', order: 'newest', limit: $limit, template: $template, filterable: false);
}

/** One or more random projects. */
function acio_random(int $limit = 1, ?string $status = 'active', ?string $template = null): string
{
    return Acio\guard(function () use ($limit, $status, $template) {
        $listings = Acio\View::select($status, filterable: false);
        shuffle($listings);
        return Acio\View::items(array_slice($listings, 0, max(0, $limit)), $template);
    }, '');
}

/** How many projects there are. */
function acio_count(?string $status = null, ?int $category = null): int
{
    return Acio\guard(fn() => count(Acio\View::select($status, $category, filterable: false)), 0);
}

/**
 * The projects as an array, to build the HTML yourself. Text is not escaped, so
 * pass it through htmlspecialchars(). 'description' is HTML, ready to print.
 */
function acio_data(?string $status = null, ?int $category = null, ?string $order = null, ?int $limit = null, bool $filterable = false): array
{
    return Acio\guard(fn() => array_map(Acio\View::data(...), Acio\View::select($status, $category, $order, $limit, $filterable)), []);
}

/** Changes the language of the shortcodes that follow, for multilingual sites. */
function acio_language(string $language): void
{
    Acio\guard(fn() => Acio\language($language), null);
}
