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
        flash("Categoría «{$categories[$id]['name']}» borrada. Sus fichas siguen ahí.");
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
?>
<h1>Categorías</h1>
<form method="post" class="sheet row">
  <?= csrf_field() ?>
  <label>Nombre <input name="name" maxlength="255" required></label>
  <label>Dentro de <select name="parent"><?= $options(null) ?></select></label>
  <button>Añadir</button>
</form>
<div class="tree">
<?php foreach ($categories as $category): $formId = 'c' . $category['id']; ?>
<details style="--depth:<?= $category['depth'] ?>">
  <summary><?= e($category['name']) ?> <small><?= $counts[$category['id']] === 1 ? '1 ficha' : $counts[$category['id']] . ' fichas' ?></small></summary>
  <form method="post" class="row" id="<?= $formId ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $category['id'] ?>">
    <label>Nombre <input name="name" maxlength="255" value="<?= e($category['name']) ?>" required></label>
    <label>Dentro de <select name="parent"><?= $options($category['parent_id'], $repo->subtree($category['id'])) ?></select></label>
    <button>Guardar</button>
    <button class="red" name="accion" value="borrar" formnovalidate>Borrar</button>
  </form>
</details>
<?php endforeach ?>
</div>
<?php if ($categories !== []): ?><p><small>Al borrar una categoría, sus subcategorías suben un nivel y las fichas se conservan.</small></p><?php endif;
page_bottom();
