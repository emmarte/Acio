<?php
/**
 * Para incluir el listado dentro de otra página:
 *
 *   <?php require_once '/ruta/a/proyectos/embed.php'; ?>
 *   <?= acio_list() ?>                                        todo, con filtros
 *   <?= acio_list(estado: 'current') ?>                       solo los activos
 *   <?= acio_list(categoria: 3, filtros: false) ?>            una categoría, sin filtros
 *
 * Estados: current, upcoming, closed. Los estilos están en assets/acio.css.
 */
declare(strict_types=1);

require_once __DIR__ . '/inc/bootstrap.php';

function acio_list(?string $estado = null, ?int $categoria = null, bool $filtros = true): string
{
    try {
        if ($estado !== null && !in_array(Acio\Status::fromSlug($estado), Acio\Status::visible(), true)) {
            throw new InvalidArgumentException("Estado no válido en acio_list(): $estado");
        }
        $state = Acio\View::state(['estado' => $estado, 'categoria' => $categoria]);
        return '<div class="acio">' . ($filtros ? Acio\View::filters($state) : '')
            . Acio\View::cards($state['listings']) . '</div>';
    } catch (Throwable $error) {
        error_log('acio: ' . $error->getMessage());
        return '<p>El listado no está disponible en este momento.</p>';
    }
}
