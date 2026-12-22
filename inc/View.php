<?php
declare(strict_types=1);

namespace Acio;

/** Pinta el listado público: filtros, plantilla de ficha y estadísticas. */
final class View
{
    public const string DEFAULT_HEADER = '<div class="acio-grid">';
    public const string DEFAULT_FOOTER = '</div>';
    public const string DEFAULT_TEMPLATE = <<<'HTML'
        <article class="acio-card" id="acio-{id}">
          {imagen}
          <div class="acio-body">
            <h3>{enlace}</h3>
            <p class="acio-meta">{datos}</p>
            <div class="acio-desc">{descripcion}</div>
            <p class="acio-foot">{etiqueta} {fechas}</p>
            <p class="acio-cats">{categorias}</p>
          </div>
        </article>
        HTML;

    /** Marcadores de la plantilla. */
    public const array TAGS = [
        '{id}' => 'Número de la ficha',
        '{tema}' => 'Tema',
        '{titulo}' => 'Título del sitio',
        '{url}' => 'Dirección web',
        '{descripcion}' => 'Descripción',
        '{ruta-imagen}' => 'Ruta de la imagen',
        '{ancho}' => 'Ancho de la imagen',
        '{alto}' => 'Alto de la imagen',
        '{categorias}' => 'Categorías con su ruta',
        '{tipo}' => 'Tipo de sitio',
        '{apertura}' => 'Fecha de apertura',
        '{cierre}' => 'Fecha de cierre',
        '{estado}' => 'Estado en texto',
        '{imagen}' => 'Imagen enlazada, o un botón con el tema si no hay imagen',
        '{enlace}' => 'Tema enlazado, o sin enlace si no hay dirección',
        '{datos}' => 'Título y tipo en una línea',
        '{fechas}' => 'Apertura y cierre en una frase',
        '{etiqueta}' => 'Etiqueta de estado',
    ];

    private const array MONTHS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    private const array ORDER_LABELS = ['nombre' => 'Por nombre', 'recientes' => 'Los más nuevos', 'antiguas' => 'Los más antiguos'];

    public static function date(?string $date): string
    {
        if ($date === null) {
            return '';
        }
        [$year, $month, $day] = array_map(intval(...), explode('-', $date));
        return "$day " . self::MONTHS[$month - 1] . " $year";
    }

    public static function button(array $listing): string
    {
        return '<span class="acio-button acio-c' . $listing['id'] % 5 . '"><span>' . e($listing['subject']) . '</span></span>';
    }

    public static function card(array $listing, string $template): string
    {
        $categories = repo()->categories();
        $paths = array_map(fn(int $id) => $categories[$id]['path'] ?? '', $listing['categories']);
        sort($paths);
        $paths = implode(', ', array_filter($paths));

        $url = is_web_url($listing['url']) ? $listing['url'] : '';
        $image = $listing['image'] ? base_url() . '/uploads/' . $listing['image'] : '';
        $picture = $image !== ''
            ? '<img src="' . e($image) . '" width="' . e($listing['image_width']) . '" height="' . e($listing['image_height']) . '" loading="lazy" alt="">'
            : self::button($listing);
        $picture = $url !== ''
            ? '<a class="acio-pic" href="' . e($url) . '" tabindex="-1" aria-hidden="true">' . $picture . '</a>'
            : '<div class="acio-pic" aria-hidden="true">' . $picture . '</div>';

        $meta = array_filter([$listing['title'], $listing['type']]);
        $opened = self::date($listing['opened']);
        $closed = self::date($listing['closed']);
        $dates = match (true) {
            $opened !== '' && $closed !== '' => "$opened – $closed",
            $opened !== '' => ($listing['status'] === Status::Upcoming ? 'Abre el ' : 'Desde el ') . $opened,
            $closed !== '' => "Hasta el $closed",
            default => '',
        };
        // La descripción admite HTML; si es texto plano se respetan los saltos.
        $description = $listing['description'];
        if ($description === strip_tags($description)) {
            $description = nl2br(e(html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8')), false);
        }

        // strtr prueba antes los marcadores largos y no vuelve a mirar lo ya sustituido.
        return strtr($template, [
            '{id}' => (string) $listing['id'],
            '{tema}' => e($listing['subject']),
            '{titulo}' => e($listing['title']),
            '{url}' => e($url),
            '{descripcion}' => $description,
            '{ruta-imagen}' => e($image),
            '{ancho}' => e($listing['image_width']),
            '{alto}' => e($listing['image_height']),
            '{categorias}' => e($paths),
            '{tipo}' => e($listing['type']),
            '{apertura}' => e($opened),
            '{cierre}' => e($closed),
            '{estado}' => e($listing['status']->label()),
            '{imagen}' => $picture,
            '{enlace}' => $url !== '' ? '<a href="' . e($url) . '">' . e($listing['subject']) . '</a>' : e($listing['subject']),
            '{datos}' => e(implode(' · ', $meta)),
            '{fechas}' => e($dates),
            '{etiqueta}' => '<span class="acio-badge acio-' . $listing['status']->slug() . '">' . e($listing['status']->label()) . '</span>',
        ]);
    }

    /** @param array[] $listings */
    public static function cards(array $listings): string
    {
        if ($listings === []) {
            return '<p class="acio-empty">No hay nada que mostrar con estos filtros.</p>';
        }
        $repo = repo();
        $template = $repo->setting('template', self::DEFAULT_TEMPLATE);
        return $repo->setting('template_header', self::DEFAULT_HEADER)
            . implode("\n", array_map(fn(array $listing) => self::card($listing, $template), $listings))
            . $repo->setting('template_footer', self::DEFAULT_FOOTER);
    }

    /** Enlace a esta misma página cambiando algunos parámetros y respetando el resto. */
    private static function link(array $changes): string
    {
        $query = array_filter([...self::strings($_GET), ...$changes], fn($value) => $value !== null && $value !== '');
        return '?' . http_build_query($query);
    }

    private static function strings(array $source): array
    {
        return array_filter($source, is_string(...));
    }

    /**
     * Lee los filtros de la dirección y devuelve lo que hay que pintar.
     * Opciones: 'estado' (slug fijo) y 'categoria' (id fijo).
     */
    public static function state(array $options = []): array
    {
        $repo = repo();
        $fixedStatus = Status::fromSlug((string) ($options['estado'] ?? ''));
        $status = $fixedStatus ?? Status::fromSlug(input($_GET, 'a_estado'));
        if (!in_array($status, Status::visible(), true)) {
            $status = null;
        }
        $base = isset($options['categoria']) ? (int) $options['categoria'] : null;
        $category = ctype_digit(input($_GET, 'a_cat')) ? (int) input($_GET, 'a_cat') : null;
        $allowed = $base === null ? array_keys($repo->categories()) : $repo->subtree($base);
        if (!in_array($category, $allowed, true)) {
            $category = $base;
        }
        $order = input($_GET, 'a_orden', 'nombre');
        $order = isset(self::ORDER_LABELS[$order]) ? $order : 'nombre';
        $search = mb_substr(input($_GET, 'a_q'), 0, 100);
        $statuses = $status === null ? Status::visible() : [$status];
        return [
            'statuses' => $statuses,
            'status' => $status,
            'fixed_status' => $fixedStatus !== null,
            'category' => $category,
            'base' => $base,
            'order' => $order,
            'search' => $search,
            'listings' => $repo->listings($statuses, $category, $search, $order),
        ];
    }

    public static function filters(array $state): string
    {
        $repo = repo();
        $categories = $repo->categories();
        $counts = $repo->categoryCounts($state['statuses']);
        $html = '<div class="acio-filters">';

        if (!$state['fixed_status']) {
            $html .= '<nav class="acio-chips" aria-label="Estado">' . self::chip('Todos', ['a_estado' => null], $state['status'] === null);
            $totals = $repo->statusCounts();
            foreach (Status::visible() as $status) {
                if ($totals[$status->value] > 0) {
                    $html .= self::chip($status->plural(), ['a_estado' => $status->slug()], $state['status'] === $status, $state['base'] === null ? $totals[$status->value] : null);
                }
            }
            $html .= '</nav>';
        }

        // Una fila por nivel: la raíz y, según se entra, las hijas de cada categoría elegida.
        $trail = [];
        for ($id = $state['category']; $id !== null && $id !== $state['base']; $id = $categories[$id]['parent_id'] ?? null) {
            array_unshift($trail, $id);
        }
        $parent = $state['base'];
        foreach ([...$trail, null] as $selected) {
            $children = array_filter($categories, fn(array $c) => $c['parent_id'] === $parent && $counts[$c['id']] > 0);
            if ($children === []) {
                break;
            }
            $label = $parent === $state['base'] ? 'Todas las categorías' : 'Todo en ' . $categories[$parent]['name'];
            $html .= '<nav class="acio-chips" aria-label="Categorías">'
                . self::chip($label, ['a_cat' => $parent === $state['base'] ? null : (string) $parent], $selected === null);
            foreach ($children as $child) {
                $html .= self::chip($child['name'], ['a_cat' => (string) $child['id']], $selected === $child['id'], $counts[$child['id']]);
            }
            $html .= '</nav>';
            $parent = $selected;
        }

        $html .= '<form class="acio-search" method="get" role="search">';
        foreach (self::strings($_GET) as $name => $value) {
            if (!in_array($name, ['a_q', 'a_orden'], true)) {
                $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
            }
        }
        $html .= '<input type="search" name="a_q" value="' . e($state['search']) . '" placeholder="Buscar" aria-label="Buscar">'
            . '<select name="a_orden" aria-label="Orden">';
        foreach (self::ORDER_LABELS as $value => $label) {
            $html .= '<option value="' . $value . '"' . ($value === $state['order'] ? ' selected' : '') . '>' . $label . '</option>';
        }
        return $html . '</select><button>Buscar</button></form></div>';
    }

    private static function chip(string $label, array $changes, bool $active, ?int $count = null): string
    {
        return '<a href="' . e(self::link($changes)) . '"' . ($active ? ' aria-current="true"' : '') . '>' . e($label)
            . ($count === null ? '' : " <small>$count</small>") . '</a>';
    }

    /** Pared de botones de la cabecera, que sirve de índice. */
    public static function wall(array $listings): string
    {
        $html = '';
        foreach (array_slice($listings, 0, 24) as $listing) {
            $html .= '<a href="#acio-' . $listing['id'] . '">' . self::button($listing) . '</a>';
        }
        return $html;
    }

    public static function stats(): array
    {
        $counts = repo()->statusCounts();
        $newest = repo()->listings([Status::Current], order: 'recientes')[0] ?? null;
        return [
            'current' => $counts[Status::Current->value],
            'upcoming' => $counts[Status::Upcoming->value],
            'closed' => $counts[Status::Closed->value],
            'newest' => $newest,
        ];
    }
}
