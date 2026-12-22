<?php
declare(strict_types=1);

namespace Acio;

if ($post) {
    $id = ctype_digit(input($_POST, 'id')) ? (int) input($_POST, 'id') : null;
    $categories = $repo->categories();
    if ($id !== null && !isset($categories[$id])) {
        flash('That category no longer exists.', 'error');
    } elseif (input($_POST, 'action') === 'delete' && $id !== null) {
        $repo->deleteCategory($id);
        flash("Category “{$categories[$id]['name']}” deleted. Its projects are still there.");
    } else {
        $name = mb_substr(input($_POST, 'name'), 0, 255);
        $parent = ctype_digit(input($_POST, 'parent')) ? (int) input($_POST, 'parent') : null;
        try {
            if ($name === '') {
                throw new \DomainException('The category needs a name.');
            }
            $repo->saveCategory($id, $name, isset($categories[$parent]) ? $parent : null);
            flash("Category “{$name}” saved.");
        } catch (\DomainException $error) {
            flash($error->getMessage(), 'error');
        }
    }
    redirect('?p=categories');
}

$categories = $repo->categories();
$counts = $repo->categoryCounts(Status::cases());
$options = function (?int $selected, array $exclude = []) use ($categories): string {
    $html = '<option value="">None (top level)</option>';
    foreach ($categories as $category) {
        if (!in_array($category['id'], $exclude, true)) {
            $html .= '<option value="' . $category['id'] . '"' . ($category['id'] === $selected ? ' selected' : '') . '>' . e($category['path']) . '</option>';
        }
    }
    return $html;
};
page_top('Categories', 'categories');
heading('Categories', $categories === [] ? '' : 'Deleting one moves its subcategories up a level and keeps the projects.');
?>
<form method="post">
  <?= csrf_field() ?>
  <div class="cells fields">
    <label class="cell field"><span class="mono">New category</span><input name="name" maxlength="255" placeholder="Name" required></label>
    <label class="cell field"><span class="mono">Inside</span><select name="parent"><?= $options(null) ?></select></label>
  </div>
  <div class="cells"><div class="cell actions"><?= button('Add') ?></div></div>
</form>
<div class="tree">
<?php foreach ($categories as $category): ?>
<details style="--depth:<?= $category['depth'] ?>">
  <summary class="px"><?= e($category['name']) ?> <small class="mono"><?= $counts[$category['id']] === 1 ? '1 project' : $counts[$category['id']] . ' projects' ?></small></summary>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $category['id'] ?>">
    <div class="cells fields">
      <label class="cell field"><span class="mono">Name</span><input name="name" maxlength="255" value="<?= e($category['name']) ?>" required></label>
      <label class="cell field"><span class="mono">Inside</span><select name="parent"><?= $options($category['parent_id'], $repo->subtree($category['id'])) ?></select></label>
    </div>
    <div class="actions"><?= button('Save') ?><button class="link red" name="action" value="delete" formnovalidate>Delete</button></div>
  </form>
</details>
<?php endforeach ?>
</div>
<?php
page_bottom();
