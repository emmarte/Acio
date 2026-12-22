<?php
declare(strict_types=1);

namespace Acio;

/** Runs a shortcode without ever breaking the page that includes it. */
function guard(callable $work, mixed $fallback): mixed
{
    try {
        return $work();
    } catch (\Throwable $error) {
        error_log('acio: ' . $error->getMessage());
        return $fallback;
    }
}

/** Turns projects into unstyled HTML. Used by the shortcodes in acio.php. */
final class View
{
    public const string DEFAULT_HEADER = '<ul class="acio-list">';
    public const string DEFAULT_FOOTER = '</ul>';
    public const string DEFAULT_TEMPLATE = <<<'HTML'
        <li class="acio-project acio-{class}">
          {image}
          <h3>{link}</h3>
          {?subtitle}<p>{subtitle}</p>{/subtitle}
          {?description}<div>{description}</div>{/description}
          <p>{status}{?dates} · {dates}{/dates}</p>
          {?categories}<p>{categories}</p>{/categories}
        </li>
        HTML;

    public const array TAGS = [
        '{id}' => 'Project id',
        '{name}' => 'Name',
        '{subtitle}' => 'Subtitle',
        '{type}' => 'Type of site',
        '{url}' => 'Full web address, for links',
        '{address}' => 'Web address without https:// or www, for reading',
        '{link}' => 'Name linked to the address, or just the name if there is none',
        '{description}' => 'Description',
        '{image}' => 'Full <img> tag, or nothing if there is no image',
        '{image-path}' => 'Just the path of the image',
        '{width}' => 'Image width',
        '{height}' => 'Image height',
        '{categories}' => 'Categories with their full path',
        '{status}' => 'Status, as text in the language of the site',
        '{class}' => 'active, upcoming or closed, to use as a CSS class',
        '{opened}' => 'Opening date',
        '{closed}' => 'Closing date',
        '{dates}' => 'Opening and closing dates as a phrase',
    ];

    public const array ORDERS = ['manual', 'name', 'newest', 'oldest'];

    /** The order chosen in the admin panel. */
    public static function defaultOrder(): string
    {
        $order = repo()->setting('order', 'name');
        return in_array($order, self::ORDERS, true) ? $order : 'name';
    }

    public static function date(?string $date): string
    {
        if ($date === null) {
            return '';
        }
        [$year, $month, $day] = array_map(intval(...), explode('-', $date));
        return "$day " . language()['months'][$month - 1] . " $year";
    }

    // -------------------------------------------------------------- Selection

    public static function select(?string $status = null, ?int $category = null, ?string $order = null, ?int $limit = null, bool $filterable = true): array
    {
        $order ??= self::defaultOrder();
        if (!in_array($order, self::ORDERS, true)) {
            throw new \InvalidArgumentException("Unknown order: $order");
        }
        $filters = ['status' => self::fixedStatus($status), 'category' => $category, 'search' => ''];
        if ($filterable) {
            $filters = self::filters($status, $category);
            $chosen = input($_GET, 'a_order');
            $order = in_array($chosen, self::ORDERS, true) ? $chosen : $order;
        }
        $statuses = $filters['status'] === null ? Status::visible() : [$filters['status']];
        $listings = repo()->listings($statuses, $filters['category'], $filters['search'], $order);
        return $limit === null ? $listings : array_slice($listings, 0, max(0, $limit));
    }

    /** One project, if it exists and is not pending. */
    public static function one(int $id): array
    {
        $listing = repo()->listing($id);
        return $listing !== null && in_array($listing['status'], Status::visible(), true) ? [$listing] : [];
    }

    private static function fixedStatus(?string $slug): ?Status
    {
        if ($slug === null) {
            return null;
        }
        $status = Status::fromSlug($slug);
        if (!in_array($status, Status::visible(), true)) {
            throw new \InvalidArgumentException("Unknown status: $slug");
        }
        return $status;
    }

    /** Filters from the URL, within the status and category set in the shortcode. */
    private static function filters(?string $status, ?int $category): array
    {
        $chosen = self::fixedStatus($status) ?? Status::fromSlug(input($_GET, 'a_status'));
        $id = ctype_digit(input($_GET, 'a_cat')) ? (int) input($_GET, 'a_cat') : null;
        $allowed = $category === null ? array_keys(repo()->categories()) : repo()->subtree($category);
        return [
            'status' => in_array($chosen, Status::visible(), true) ? $chosen : null,
            'category' => in_array($id, $allowed, true) ? $id : $category,
            'search' => mb_substr(input($_GET, 'a_q'), 0, 100),
        ];
    }

    // -------------------------------------------------------------- Projects

    /** Project data, ready to use outside Acio. */
    public static function data(array $listing): array
    {
        $categories = repo()->categories();
        $paths = array_filter(array_map(fn(int $id) => $categories[$id]['path'] ?? '', $listing['categories']));
        sort($paths);
        // The description can have HTML; in plain text, line breaks are kept.
        $description = $listing['description'];
        if ($description === strip_tags($description)) {
            $description = nl2br(e(html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8')), false);
        }
        return [
            'id' => $listing['id'],
            'name' => $listing['subject'],
            'subtitle' => $listing['title'],
            'type' => $listing['type'],
            'url' => is_web_url($listing['url']) ? $listing['url'] : '',
            'address' => is_web_url($listing['url']) ? short_address($listing['url']) : '',
            'description' => $description,
            'image' => $listing['image'] ? uploads_url() . '/' . $listing['image'] : '',
            'width' => $listing['image_width'],
            'height' => $listing['image_height'],
            'categories' => $paths,
            'status' => $listing['status']->slug(),
            'opened' => $listing['opened'],
            'closed' => $listing['closed'],
        ];
    }

    /** @param array[] $listings */
    public static function items(array $listings, ?string $template = null, bool $wrap = true): string
    {
        if ($listings === []) {
            return $wrap ? '<p class="acio-empty">' . e(language()['empty']) . '</p>' : '';
        }
        $repo = repo();
        $html = implode("\n", array_map(
            fn(array $listing) => self::item($listing, $template ?? $repo->setting('template', self::DEFAULT_TEMPLATE)),
            $listings,
        ));
        // A template written in the shortcode brings its own wrapper.
        return $wrap && $template === null
            ? $repo->setting('template_header', self::DEFAULT_HEADER) . "\n$html\n" . $repo->setting('template_footer', self::DEFAULT_FOOTER)
            : $html;
    }

    private static function item(array $listing, string $template): string
    {
        $data = self::data($listing);
        $opened = self::date($data['opened']);
        $closed = self::date($data['closed']);
        $tags = [
            '{id}' => (string) $data['id'],
            '{name}' => e($data['name']),
            '{subtitle}' => e($data['subtitle']),
            '{address}' => e($data['address']),
            // Names these two had before 2.5.
            '{subject}' => e($data['name']),
            '{title}' => e($data['subtitle']),
            '{type}' => e($data['type']),
            '{url}' => e($data['url']),
            '{link}' => $data['url'] !== '' ? '<a href="' . e($data['url']) . '">' . e($data['name']) . '</a>' : e($data['name']),
            '{description}' => $data['description'],
            '{image}' => $data['image'] !== ''
                ? '<img src="' . e($data['image']) . '" width="' . e($data['width']) . '" height="' . e($data['height']) . '" loading="lazy" alt="">'
                : '',
            '{image-path}' => e($data['image']),
            '{width}' => e($data['width']),
            '{height}' => e($data['height']),
            '{categories}' => e(implode(', ', $data['categories'])),
            '{status}' => e(language()['status'][$data['status']]),
            '{class}' => $data['status'],
            '{opened}' => $opened,
            '{closed}' => $closed,
            '{dates}' => match (true) {
                $opened !== '' && $closed !== '' => "$opened – $closed",
                $opened !== '' => sprintf(language()[$listing['status'] === Status::Upcoming ? 'opens' : 'since'], $opened),
                $closed !== '' => sprintf(language()['until'], $closed),
                default => '',
            },
        ];
        // {?url}…{/url} only stays if the tag has content.
        $resolve = function (string $html) use (&$resolve, $tags): string {
            return preg_replace_callback(
                '/\{\?([a-z-]+)\}(.*?)\{\/\1\}/s',
                fn(array $m) => ($tags['{' . $m[1] . '}'] ?? '') !== '' ? $resolve($m[2]) : '',
                $html,
            );
        };
        return strtr($resolve($template), $tags); // strtr never rescans what it has replaced
    }

    // ---------------------------------------------------------------- Filters

    public static function statusNav(?int $category): string
    {
        $current = self::filters(null, $category)['status'];
        $html = self::option(language()['all_statuses'], ['a_status' => null], $current === null);
        foreach (Status::visible() as $status) {
            $total = count(repo()->listings([$status], $category));
            if ($total > 0) {
                $html .= self::option(language()['statuses'][$status->slug()], ['a_status' => $status->slug()], $current === $status, $total);
            }
        }
        return self::nav('acio-statuses', language()['status_label'], $html);
    }

    public static function categoryNav(?string $fixedStatus, ?int $base): string
    {
        $filters = self::filters($fixedStatus, $base);
        $categories = repo()->categories();
        $counts = repo()->categoryCounts($filters['status'] === null ? Status::visible() : [$filters['status']]);

        // One list per level: the root and then the children of each chosen category.
        $trail = [];
        for ($id = $filters['category']; $id !== null && $id !== $base; $id = $categories[$id]['parent_id'] ?? null) {
            array_unshift($trail, $id);
        }
        $html = '';
        $parent = $base;
        foreach ([...$trail, null] as $selected) {
            $children = array_filter($categories, fn(array $c) => $c['parent_id'] === $parent && $counts[$c['id']] > 0);
            if ($children === []) {
                break;
            }
            $root = $parent === $base;
            $options = self::option($root ? language()['all_categories'] : sprintf(language()['all_in'], $categories[$parent]['name']), ['a_cat' => $root ? null : (string) $parent], $selected === null);
            foreach ($children as $child) {
                $options .= self::option($child['name'], ['a_cat' => (string) $child['id']], $selected === $child['id'], $counts[$child['id']]);
            }
            $html .= self::nav('acio-categories', $root ? language()['category_label'] : sprintf(language()['inside'], $categories[$parent]['name']), $options);
            $parent = $selected;
        }
        return $html;
    }

    public static function searchForm(?string $order = null): string
    {
        $text = language();
        $order ??= self::defaultOrder();
        // The order set by hand is only offered on lists that start with it.
        $orders = $order === 'manual' ? $text['orders'] : array_diff_key($text['orders'], ['manual' => '']);
        $chosen = input($_GET, 'a_order');
        $order = in_array($chosen, self::ORDERS, true) ? $chosen : $order;
        $html = '<form class="acio-search" method="get" role="search">';
        foreach (self::strings($_GET) as $name => $value) {
            if (!in_array($name, ['a_q', 'a_order'], true)) {
                $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
            }
        }
        $html .= '<input type="search" name="a_q" value="' . e(input($_GET, 'a_q')) . '" placeholder="' . e($text['search']) . '" aria-label="' . e($text['search']) . '">'
            . '<select name="a_order" aria-label="' . e($text['order']) . '">';
        foreach ($orders as $value => $label) {
            $html .= '<option value="' . $value . '"' . ($value === $order ? ' selected' : '') . '>' . e($label) . '</option>';
        }
        return $html . '</select><button>' . e($text['search']) . '</button></form>';
    }

    private static function nav(string $class, string $label, string $options): string
    {
        return '<nav class="' . $class . '" aria-label="' . e($label) . '"><ul>' . $options . '</ul></nav>';
    }

    /** Link to this same page that changes one filter and keeps the other parameters. */
    private static function option(string $label, array $changes, bool $active, ?int $count = null): string
    {
        $query = array_filter([...self::strings($_GET), ...$changes], fn($value) => $value !== null && $value !== '');
        return '<li><a href="?' . e(http_build_query($query)) . '"' . ($active ? ' aria-current="true"' : '') . '>' . e($label)
            . ($count === null ? '' : " <small>$count</small>") . '</a></li>';
    }

    private static function strings(array $source): array
    {
        return array_filter($source, is_string(...));
    }
}
