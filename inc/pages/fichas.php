<?php
declare(strict_types=1);

namespace Acio;

if ($post && input($_POST, 'accion') === 'borrar') {
    $listing = $repo->listing((int) input($_POST, 'id'));
    if ($listing !== null) {
        $repo->deleteListing($listing['id']);
        Images::delete($listing['image']);
        flash("«{$listing['subject']}» se ha borrado.");
    }
    redirect('./');
}

$status = Status::fromSlug(input($_GET, 'estado'));
$search = input($_GET, 'q');
$listings = $repo->listings($status === null ? Status::cases() : [$status], search: $search, order: 'recientes');
$counts = $repo->statusCounts();
$categories = $repo->categories();

page_top('Fichas', 'fichas');
?>
<div class="head"><h1>Fichas</h1><a class="action" href="?p=ficha">Añadir ficha</a></div>
<?php if (array_sum($counts) === 0): ?>
<p class="blank">Todavía no hay ninguna. <a href="?p=ficha">Añade la primera</a>.</p>
<?php else: ?>
<form class="acio-search" method="get">
  <input type="search" name="q" value="<?= e($search) ?>" placeholder="Buscar por tema, título, dirección o descripción" aria-label="Buscar">
  <select name="estado" aria-label="Estado">
    <option value="">Todos los estados (<?= array_sum($counts) ?>)</option>
    <?php foreach (Status::cases() as $case): ?>
    <option value="<?= $case->slug() ?>"<?= $case === $status ? ' selected' : '' ?>><?= $case->plural() ?> (<?= $counts[$case->value] ?>)</option>
    <?php endforeach ?>
  </select>
  <button>Filtrar</button>
</form>
<?php if ($listings === []): ?>
<p class="blank">Nada coincide con esa búsqueda.</p>
<?php else: ?>
<div class="scroll">
<table>
  <thead><tr><th>Imagen</th><th>Tema</th><th>Categorías</th><th>Apertura</th><th>Estado</th><th><span class="hidden">Acciones</span></th></tr></thead>
  <tbody>
  <?php foreach ($listings as $listing): ?>
  <tr>
    <td class="thumb"><?php if ($listing['image']): ?><img src="../uploads/<?= e($listing['image']) ?>" alt="" loading="lazy"><?php else: ?><?= View::button($listing) ?><?php endif ?></td>
    <td><a href="?p=ficha&amp;id=<?= $listing['id'] ?>"><strong><?= e($listing['subject']) ?></strong></a><br><small><?= e($listing['title']) ?></small></td>
    <td><?= e(implode(', ', array_map(fn($id) => $categories[$id]['path'] ?? '', $listing['categories']))) ?></td>
    <td class="nowrap"><?= e(View::date($listing['opened'])) ?></td>
    <td><span class="acio-badge acio-<?= $listing['status']->slug() ?>"><?= $listing['status']->label() ?></span></td>
    <td class="nowrap"><?php if (is_web_url($listing['url'])): ?><a href="<?= e($listing['url']) ?>">Visitar</a><?php endif ?></td>
  </tr>
  <?php endforeach ?>
  </tbody>
</table>
</div>
<?php endif; endif;
page_bottom();
