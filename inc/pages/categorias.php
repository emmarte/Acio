<?php
declare(strict_types=1);

namespace Acio;

if ($post) {
    $id = ctype_digit(input($_POST, 'id')) ? (int) input($_POST, 'id') : null;
    $categories = $repo->categories();
    if ($id !== null && !isset($categories[$id])) {
        flash('Esa categoría ya no existe.', 'error');
    } elseif (input($_POST, 'accion') === 'borrar' && $id !== null) {
        $repo->deleteCategory($id);
        flash("Categoría «{$categories[$id]['name']}» borrada. Sus proyectos siguen ahí.");
    } else {
        $name = mb_substr(input($_POST, 'name'), 0, 255);
        $parent = ctype_digit(input($_POST, 'parent')) ? (int) input($_POST, 'parent') : null;
        try {
            if ($name === '') {
                throw new \DomainException('La categoría necesita un nombre.');
            }
            $repo->saveCategory($id, $name, isset($categories[$parent]) ? $parent : null);
            flash("Categoría «{$name}» guardada.");
        } catch (\DomainException $error) {
            flash($error->getMessage(), 'error');
        }
    }
    redirect('?p=categorias');
}

$categories = $repo->categories();
$counts = $repo->categoryCounts(Status::cases());
$options = function (?int $selected, array $exclude = []) use ($categories): string {
    $html = '<option value="">Ninguna (en la raíz)</option>';
    foreach ($categories as $category) {
        if (!in_array($category['id'], $exclude, true)) {
            $html .= '<option value="' . $category['id'] . '"' . ($category['id'] === $selected ? ' selected' : '') . '>' . e($category['path']) . '</option>';
        }
    }
    return $html;
};
page_top('Categorías', 'categorias');
heading('Categorías', $categories === [] ? '' : 'Al borrar una, sus subcategorías suben un nivel y los proyectos se conservan.');
?>
<form method="post">
  <?= csrf_field() ?>
  <div class="cells fields">
    <label class="cell field"><span class="mono">Categoría nueva</span><input name="name" maxlength="255" placeholder="Nombre" required></label>
    <label class="cell field"><span class="mono">Dentro de</span><select name="parent"><?= $options(null) ?></select></label>
  </div>
  <div class="cells"><div class="cell actions"><?= button('Añadir') ?></div></div>
</form>
<div class="tree">
<?php foreach ($categories as $category): ?>
<details style="--depth:<?= $category['depth'] ?>">
  <summary class="px"><?= e($category['name']) ?> <small class="mono"><?= $counts[$category['id']] === 1 ? '1 proyecto' : $counts[$category['id']] . ' proyectos' ?></small></summary>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $category['id'] ?>">
    <div class="cells fields">
      <label class="cell field"><span class="mono">Nombre</span><input name="name" maxlength="255" value="<?= e($category['name']) ?>" required></label>
      <label class="cell field"><span class="mono">Dentro de</span><select name="parent"><?= $options($category['parent_id'], $repo->subtree($category['id'])) ?></select></label>
    </div>
    <div class="actions"><?= button('Guardar') ?><button class="link red" name="accion" value="borrar" formnovalidate>Borrar</button></div>
  </form>
</details>
<?php endforeach ?>
</div>
<?php
page_bottom();
