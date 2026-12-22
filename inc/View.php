<?php
declare(strict_types=1);

namespace Acio;

/** Ejecuta un shortcode sin tumbar nunca la página que lo incluye. */
function guard(callable $work, mixed $fallback): mixed
{
    try {
        return $work();
    } catch (\Throwable $error) {
        error_log('acio: ' . $error->getMessage());
        return $fallback;
    }
}

/** Convierte proyectos en HTML sin estilos. Lo usan los shortcodes de acio.php. */
final class View
{
    public const string DEFAULT_HEADER = '<ul class="acio-lista">';
    public const string DEFAULT_FOOTER = '</ul>';
    public const string DEFAULT_TEMPLATE = <<<'HTML'
        <li class="acio-proyecto acio-{clase}">
          {imagen}
          <h3>{enlace}</h3>
          {?descripcion}<div>{descripcion}</div>{/descripcion}
          <p>{estado}{?fechas} · {fechas}{/fechas}</p>
          {?categorias}<p>{categorias}</p>{/categorias}
        </li>
        HTML;

    public const array TAGS = [
        '{id}' => 'Número del proyecto',
        '{tema}' => 'Tema',
        '{titulo}' => 'Título del sitio',
        '{tipo}' => 'Tipo de sitio',
        '{url}' => 'Dirección web',
        '{enlace}' => 'Tema enlazado, o sin enlace si no hay dirección',
        '{descripcion}' => 'Descripción',
        '{imagen}' => 'Etiqueta <img> completa, o nada si no hay imagen',
        '{ruta-imagen}' => 'Solo la ruta de la imagen',
        '{ancho}' => 'Ancho de la imagen',
        '{alto}' => 'Alto de la imagen',
        '{categorias}' => 'Categorías con su ruta',
        '{estado}' => 'Activo, Próximo o Cerrado',
        '{clase}' => 'activo, proximo o cerrado, para usar como clase CSS',
        '{apertura}' => 'Fecha de apertura',
        '{cierre}' => 'Fecha de cierre',
        '{fechas}' => 'Apertura y cierre en una frase',
    ];

    private const array MONTHS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    private const array ORDER_LABELS = ['nombre' => 'Por nombre', 'recientes' => 'Los más nuevos', 'antiguos' => 'Los más antiguos'];

    public static function date(?string $date): string
    {
        if ($date === null) {
            return '';
        }
        [$year, $month, $day] = array_map(intval(...), explode('-', $date));
        return "$day " . self::MONTHS[$month - 1] . " $year";
    }

    // -------------------------------------------------------------- Selección

    public static function select(?string $status = null, ?int $category = null, string $order = 'nombre', ?int $limit = null, bool $filterable = true): array
    {
        if (!isset(self::ORDER_LABELS[$order])) {
            throw new \InvalidArgumentException("Orden no válido: $order");
        }
        $filters = ['status' => self::fixedStatus($status), 'category' => $category, 'search' => ''];
        if ($filterable) {
            $filters = self::filters($status, $category);
            $chosen = input($_GET, 'a_orden');
            $order = isset(self::ORDER_LABELS[$chosen]) ? $chosen : $order;
        }
        $statuses = $filters['status'] === null ? Status::visible() : [$filters['status']];
        $listings = repo()->listings($statuses, $filters['category'], $filters['search'], $order);
        return $limit === null ? $listings : array_slice($listings, 0, max(0, $limit));
    }

    /** Un proyecto, si existe y no está pendiente. */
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
            throw new \InvalidArgumentException("Estado no válido: $slug");
        }
        return $status;
    }

    /** Filtros de la dirección, sin salirse del estado y la categoría fijados en el shortcode. */
    private static function filters(?string $status, ?int $category): array
    {
        $chosen = self::fixedStatus($status) ?? Status::fromSlug(input($_GET, 'a_estado'));
        $id = ctype_digit(input($_GET, 'a_cat')) ? (int) input($_GET, 'a_cat') : null;
        $allowed = $category === null ? array_keys(repo()->categories()) : repo()->subtree($category);
        return [
            'status' => in_array($chosen, Status::visible(), true) ? $chosen : null,
            'category' => in_array($id, $allowed, true) ? $id : $category,
            'search' => mb_substr(input($_GET, 'a_q'), 0, 100),
        ];
    }

    // -------------------------------------------------------------- Proyectos

    /** Datos de un proyecto listos para usar fuera de Acio. */
    public static function data(array $listing): array
    {
        $categories = repo()->categories();
        $paths = array_filter(array_map(fn(int $id) => $categories[$id]['path'] ?? '', $listing['categories']));
        sort($paths);
        // La descripción admite HTML; si es texto plano se respetan los saltos de línea.
        $description = $listing['description'];
        if ($description === strip_tags($description)) {
            $description = nl2br(e(html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8')), false);
        }
        return [
            'id' => $listing['id'],
            'tema' => $listing['subject'],
            'titulo' => $listing['title'],
            'tipo' => $listing['type'],
            'url' => is_web_url($listing['url']) ? $listing['url'] : '',
            'descripcion' => $description,
            'imagen' => $listing['image'] ? base_url() . '/uploads/' . $listing['image'] : '',
            'ancho' => $listing['image_width'],
            'alto' => $listing['image_height'],
            'categorias' => $paths,
            'estado' => $listing['status']->slug(),
            'apertura' => $listing['opened'],
            'cierre' => $listing['closed'],
        ];
    }

    /** @param array[] $listings */
    public static function items(array $listings, ?string $template = null, bool $wrap = true): string
    {
        if ($listings === []) {
            return $wrap ? '<p class="acio-vacio">No hay proyectos que mostrar.</p>' : '';
        }
        $repo = repo();
        $html = implode("\n", array_map(
            fn(array $listing) => self::item($listing, $template ?? $repo->setting('template', self::DEFAULT_TEMPLATE)),
            $listings,
        ));
        // Una plantilla escrita en el shortcode trae su propio envoltorio.
        return $wrap && $template === null
            ? $repo->setting('template_header', self::DEFAULT_HEADER) . "\n$html\n" . $repo->setting('template_footer', self::DEFAULT_FOOTER)
            : $html;
    }

    private static function item(array $listing, string $template): string
    {
        $data = self::data($listing);
        $opened = self::date($data['apertura']);
        $closed = self::date($data['cierre']);
        $tags = [
            '{id}' => (string) $data['id'],
            '{tema}' => e($data['tema']),
            '{titulo}' => e($data['titulo']),
            '{tipo}' => e($data['tipo']),
            '{url}' => e($data['url']),
            '{enlace}' => $data['url'] !== '' ? '<a href="' . e($data['url']) . '">' . e($data['tema']) . '</a>' : e($data['tema']),
            '{descripcion}' => $data['descripcion'],
            '{imagen}' => $data['imagen'] !== ''
                ? '<img src="' . e($data['imagen']) . '" width="' . e($data['ancho']) . '" height="' . e($data['alto']) . '" loading="lazy" alt="">'
                : '',
            '{ruta-imagen}' => e($data['imagen']),
            '{ancho}' => e($data['ancho']),
            '{alto}' => e($data['alto']),
            '{categorias}' => e(implode(', ', $data['categorias'])),
            '{estado}' => e($listing['status']->label()),
            '{clase}' => $data['estado'],
            '{apertura}' => $opened,
            '{cierre}' => $closed,
            '{fechas}' => match (true) {
                $opened !== '' && $closed !== '' => "$opened – $closed",
                $opened !== '' => ($listing['status'] === Status::Upcoming ? 'Abre el ' : 'Desde el ') . $opened,
                $closed !== '' => "Hasta el $closed",
                default => '',
            },
        ];
        // {?url}…{/url} solo se queda si el marcador tiene contenido.
        $resolve = function (string $html) use (&$resolve, $tags): string {
            return preg_replace_callback(
                '/\{\?([a-z-]+)\}(.*?)\{\/\1\}/s',
                fn(array $m) => ($tags['{' . $m[1] . '}'] ?? '') !== '' ? $resolve($m[2]) : '',
                $html,
            );
        };
        return strtr($resolve($template), $tags); // strtr no vuelve a mirar lo ya sustituido
    }

    // ---------------------------------------------------------------- Filtros

    public static function statusNav(?int $category): string
    {
        $current = self::filters(null, $category)['status'];
        $html = self::option('Todos', ['a_estado' => null], $current === null);
        foreach (Status::visible() as $status) {
            $total = count(repo()->listings([$status], $category));
            if ($total > 0) {
                $html .= self::option($status->plural(), ['a_estado' => $status->slug()], $current === $status, $total);
            }
        }
        return self::nav('acio-estados', 'Estado', $html);
    }

    public static function categoryNav(?string $fixedStatus, ?int $base): string
    {
        $filters = self::filters($fixedStatus, $base);
        $categories = repo()->categories();
        $counts = repo()->categoryCounts($filters['status'] === null ? Status::visible() : [$filters['status']]);

        // Una lista por nivel: la raíz y, según se entra, las hijas de cada categoría elegida.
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
            $options = self::option($root ? 'Todas' : "Todo en {$categories[$parent]['name']}", ['a_cat' => $root ? null : (string) $parent], $selected === null);
            foreach ($children as $child) {
                $options .= self::option($child['name'], ['a_cat' => (string) $child['id']], $selected === $child['id'], $counts[$child['id']]);
            }
            $html .= self::nav('acio-categorias', $root ? 'Categorías' : "Dentro de {$categories[$parent]['name']}", $options);
            $parent = $selected;
        }
        return $html;
    }

    public static function searchForm(): string
    {
        $html = '<form class="acio-buscador" method="get" role="search">';
        foreach (self::strings($_GET) as $name => $value) {
            if (!in_array($name, ['a_q', 'a_orden'], true)) {
                $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
            }
        }
        $html .= '<input type="search" name="a_q" value="' . e(input($_GET, 'a_q')) . '" placeholder="Buscar" aria-label="Buscar">'
            . '<select name="a_orden" aria-label="Orden">';
        foreach (self::ORDER_LABELS as $value => $label) {
            $html .= '<option value="' . $value . '"' . ($value === input($_GET, 'a_orden') ? ' selected' : '') . '>' . $label . '</option>';
        }
        return $html . '</select><button>Buscar</button></form>';
    }

    private static function nav(string $class, string $label, string $options): string
    {
        return '<nav class="' . $class . '" aria-label="' . e($label) . '"><ul>' . $options . '</ul></nav>';
    }

    /** Enlace a esta misma página que cambia un filtro y respeta los demás parámetros. */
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
