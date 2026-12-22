<?php
/**
 * Shortcodes de Acio. Inclúyelo en cualquier página PHP:
 *
 *   <?php require_once '/ruta/a/acio/acio.php'; ?>
 *   <?= acio_lista() ?>
 *
 * Devuelven HTML sin estilos (o datos, en acio_datos). No imprimen nada por su
 * cuenta y, si algo falla, lo apuntan en el registro de errores y devuelven vacío.
 *
 * Opciones comunes:
 *   estado     'activo', 'proximo' o 'cerrado'. Sin indicar, los tres.
 *   categoria  id de la categoría; incluye sus subcategorías.
 *   orden      'nombre', 'recientes' o 'antiguos'.
 *   limite     número máximo de proyectos.
 *   plantilla  HTML de cada proyecto, en lugar de la plantilla del panel.
 */
declare(strict_types=1);

require_once __DIR__ . '/inc/bootstrap.php';

/** El listado. Con filtrable: true obedece a los filtros de acio_filtros(). */
function acio_lista(?string $estado = null, ?int $categoria = null, string $orden = 'nombre', ?int $limite = null, ?string $plantilla = null, bool $filtrable = true): string
{
    return Acio\guard(fn() => Acio\View::items(Acio\View::select($estado, $categoria, $orden, $limite, $filtrable), $plantilla), '');
}

/** Todos los filtros juntos: estados, categorías y buscador. */
function acio_filtros(?string $estado = null, ?int $categoria = null): string
{
    return ($estado === null ? acio_estados($categoria) : '') . acio_categorias($estado, $categoria) . acio_buscador();
}

/** Enlaces para filtrar por estado. */
function acio_estados(?int $categoria = null): string
{
    return Acio\guard(fn() => Acio\View::statusNav($categoria), '');
}

/** Enlaces para filtrar por categoría; al entrar en una aparecen sus subcategorías. */
function acio_categorias(?string $estado = null, ?int $categoria = null): string
{
    return Acio\guard(fn() => Acio\View::categoryNav($estado, $categoria), '');
}

/** Buscador con selector de orden. */
function acio_buscador(): string
{
    return Acio\guard(fn() => Acio\View::searchForm(), '');
}

/** Un proyecto concreto, por su número. */
function acio_proyecto(int $id, ?string $plantilla = null): string
{
    return Acio\guard(fn() => Acio\View::items(Acio\View::one($id), $plantilla, wrap: false), '');
}

/** Los últimos proyectos abiertos. */
function acio_nuevos(int $limite = 1, ?string $plantilla = null): string
{
    return acio_lista('activo', orden: 'recientes', limite: $limite, plantilla: $plantilla, filtrable: false);
}

/** Uno o varios proyectos al azar. */
function acio_azar(int $limite = 1, ?string $estado = 'activo', ?string $plantilla = null): string
{
    return Acio\guard(function () use ($limite, $estado, $plantilla) {
        $listings = Acio\View::select($estado, filterable: false);
        shuffle($listings);
        return Acio\View::items(array_slice($listings, 0, max(0, $limite)), $plantilla);
    }, '');
}

/** Cuántos proyectos hay. */
function acio_total(?string $estado = null, ?int $categoria = null): int
{
    return Acio\guard(fn() => count(Acio\View::select($estado, $categoria, filterable: false)), 0);
}

/**
 * Los proyectos como array, para montar el HTML a mano. Textos sin escapar:
 * pásalos por htmlspecialchars(). 'descripcion' ya es HTML listo para imprimir.
 */
function acio_datos(?string $estado = null, ?int $categoria = null, string $orden = 'nombre', ?int $limite = null, bool $filtrable = false): array
{
    return Acio\guard(fn() => array_map(Acio\View::data(...), Acio\View::select($estado, $categoria, $orden, $limite, $filtrable)), []);
}
