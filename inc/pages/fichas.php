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

page_top('Proyectos', 'fichas');
if (array_sum($counts) === 0): ?>
<div class="split">
<div>
<?php heading('Aún no hay proyectos', 'Cuando añadas el primero aparecerá aquí y en las páginas donde uses los shortcodes.') ?>
<div class="actions"><a class="btn px" href="?p=ficha">Añadir el primero<i></i></a></div>
</div>
<?php plate() ?>
</div>
<?php else: ?>
<div class="cells top stats">
  <div class="cell pad"><h1>Proyectos</h1></div>
  <nav class="counts" aria-label="Filtrar por estado">
    <?php foreach (Status::cases() as $case):
        $on = $case === $status;
        $query = array_filter(['estado' => $on ? '' : $case->slug(), 'q' => $search], fn($v) => $v !== ''); ?>
    <a class="cell count px" href="?<?= e(http_build_query($query)) ?>"<?= $on ? ' aria-current="true"' : '' ?>><span class="mono"><?= $case->plural() ?></span><span class="big" style="font-size:40px"><?= $counts[$case->value] ?></span></a>
    <?php endforeach ?>
  </nav>
</div>
<form class="cells" method="get">
  <?php if ($status !== null): ?><input type="hidden" name="estado" value="<?= $status->slug() ?>"><?php endif ?>
  <div class="search">
    <label class="cell field"><span class="mono">Buscar</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Tema, título, dirección o descripción"></label>
    <button class="tab mono px go">Buscar</button>
  </div>
</form>
<?php if ($listings === []): ?>
<p class="pad">Nada coincide con esa búsqueda. <a href="./">Ver todos</a></p>
<?php endif ?>
<ul class="rows">
<?php foreach ($listings as $listing): ?>
  <li>
    <a class="row px" href="?p=ficha&amp;id=<?= $listing['id'] ?>">
      <span class="thumb"><?php if ($listing['image']): ?><img src="../uploads/<?= e($listing['image']) ?>" alt="" loading="lazy"><?php else: ?><svg viewBox="0 0 112 60" fill="none" stroke="currentColor"><path d="M.5.5h111v59H.5zM.5.5l111 59M111.5.5l-111 59"/></svg><?php endif ?></span>
      <span><strong><?= e($listing['subject']) ?></strong><small><?= e($listing['title']) ?></small></span>
      <small><?= e(implode(', ', array_map(fn($id) => $categories[$id]['path'] ?? '', $listing['categories']))) ?></small>
      <span class="mono"><?= e(View::date($listing['opened'])) ?></span>
      <span class="mono state <?= $listing['status']->slug() ?>"><?= $listing['status']->label() ?></span>
    </a>
    <?php if (is_web_url($listing['url'])): ?><a class="visit px" href="<?= e($listing['url']) ?>" aria-label="Visitar <?= e($listing['subject']) ?>"><i></i></a><?php endif ?>
  </li>
<?php endforeach ?>
</ul>
<?php endif;
page_bottom();
