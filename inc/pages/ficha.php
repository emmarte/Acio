<?php
declare(strict_types=1);

namespace Acio;

$id = ctype_digit(input($_GET, 'id')) ? (int) input($_GET, 'id') : null;
$saved = $id === null ? null : $repo->listing($id);
if ($id !== null && $saved === null) {
    flash('Esa ficha ya no existe.', 'error');
    redirect('./');
}
$listing = $saved ?? [
    'subject' => '', 'title' => '', 'type' => 'web', 'url' => '', 'description' => '',
    'image' => null, 'image_width' => null, 'image_height' => null,
    'status' => Status::Current, 'opened' => null, 'closed' => null, 'categories' => [],
];
$errors = [];

if ($post) {
    foreach (['subject' => 255, 'title' => 255, 'type' => 100, 'url' => 500, 'description' => 20000] as $field => $max) {
        $listing[$field] = input($_POST, $field);
        if (mb_strlen($listing[$field]) > $max) {
            $errors[] = "Hay un campo que pasa de $max caracteres.";
        }
    }
    $listing['status'] = Status::fromSlug(input($_POST, 'status')) ?? Status::Pending;
    $listing['categories'] = array_map(intval(...), array_filter((array) ($_POST['categories'] ?? []), is_string(...)));
    foreach (['opened', 'closed'] as $field) {
        $date = input($_POST, $field);
        $valid = preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $date, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
        $listing[$field] = $valid ? $date : null;
        if ($date !== '' && !$valid) {
            $errors[] = "La fecha «{$date}» no es válida.";
        }
    }
    if ($listing['subject'] === '') {
        $errors[] = 'Falta el tema.';
    }
    if ($listing['url'] !== '' && !is_web_url($listing['url'])) {
        $errors[] = 'La dirección tiene que empezar por http:// o https://.';
    }
    if ($listing['opened'] !== null && $listing['closed'] !== null && $listing['closed'] < $listing['opened']) {
        $errors[] = 'La fecha de cierre es anterior a la de apertura.';
    }

    $new = null;
    $upload = $_FILES['image'] ?? null;
    if ($errors === [] && is_array($upload) && is_int($upload['error']) && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            if ($upload['error'] !== UPLOAD_ERR_OK) {
                throw new \DomainException('La imagen no ha llegado entera; puede que supere el límite del servidor.');
            }
            $new = Images::store($upload['tmp_name'], true);
            $listing = [...$listing, ...$new];
        } catch (\DomainException $error) {
            $errors[] = $error->getMessage();
        }
    } elseif (isset($_POST['remove_image'])) {
        $listing = [...$listing, 'image' => null, 'image_width' => null, 'image_height' => null];
    }

    if ($errors === []) {
        try {
            $repo->saveListing($id, [...$listing, 'status' => $listing['status']->value], $listing['categories']);
        } catch (\Throwable $error) {
            Images::delete($new['image'] ?? null);
            throw $error;
        }
        if ($saved !== null && $saved['image'] !== $listing['image']) {
            Images::delete($saved['image']);
        }
        flash("«{$listing['subject']}» se ha guardado.");
        redirect('./');
    }
}

$types = $repo->query('SELECT DISTINCT type FROM {listings} WHERE type <> ? ORDER BY type', [''])->fetchAll(\PDO::FETCH_COLUMN);
page_top($id === null ? 'Añadir ficha' : $saved['subject'], 'fichas');
?>
<h1><?= $id === null ? 'Añadir ficha' : e($saved['subject']) ?></h1>
<?php foreach (array_unique($errors) as $message): ?><p class="notice error" role="alert"><?= e($message) ?></p><?php endforeach ?>
<form method="post" enctype="multipart/form-data" class="sheet">
  <?= csrf_field() ?>
  <div class="cols">
    <label>Tema <small>De qué trata: lo que se lee en grande.</small><input name="subject" maxlength="255" value="<?= e($listing['subject']) ?>" required></label>
    <label>Título del sitio <small>Opcional.</small><input name="title" maxlength="255" value="<?= e($listing['title']) ?>"></label>
    <label>Tipo <small>Web, archivo, herramienta, blog…</small><input name="type" maxlength="100" list="types" value="<?= e($listing['type']) ?>"></label>
    <label>Estado <small>Los pendientes no salen en la web.</small><select name="status">
      <?php foreach (Status::cases() as $case): ?><option value="<?= $case->slug() ?>"<?= $case === $listing['status'] ? ' selected' : '' ?>><?= $case->label() ?></option><?php endforeach ?>
    </select></label>
    <label class="wide">Dirección <small>Déjala en blanco si el sitio ya no existe.</small><input name="url" type="url" maxlength="500" placeholder="https://" value="<?= e($listing['url']) ?>"></label>
    <label>Fecha de apertura <input type="date" name="opened" value="<?= e($listing['opened']) ?>"></label>
    <label>Fecha de cierre <input type="date" name="closed" value="<?= e($listing['closed']) ?>"></label>
    <label class="wide">Descripción <small>Texto normal o HTML.</small><textarea name="description" rows="5"><?= e($listing['description']) ?></textarea></label>
  </div>
  <datalist id="types"><?php foreach ($types as $type): ?><option value="<?= e($type) ?>"><?php endforeach ?></datalist>
  <fieldset><legend>Categorías</legend>
    <?php if ($repo->categories() === []): ?><p>Aún no hay. Créalas en <a href="?p=categorias">Categorías</a>.</p><?php endif ?>
    <div class="checks">
    <?php foreach ($repo->categories() as $category): ?>
      <label style="--depth:<?= $category['depth'] ?>"><input type="checkbox" name="categories[]" value="<?= $category['id'] ?>"<?= in_array($category['id'], $listing['categories'], true) ? ' checked' : '' ?>> <?= e($category['name']) ?></label>
    <?php endforeach ?>
    </div>
  </fieldset>
  <fieldset><legend>Imagen</legend>
    <?php if ($saved !== null && $saved['image']): ?>
    <p><img class="current" src="../uploads/<?= e($saved['image']) ?>" alt="Imagen actual"></p>
    <p><label class="inline"><input type="checkbox" name="remove_image" value="1"> Quitar la imagen actual</label></p>
    <?php endif ?>
    <label>Subir una imagen <small>GIF, PNG, JPG, WebP o AVIF, hasta 4 MB. Sin imagen se dibuja un botón con el tema.</small>
      <input type="file" name="image" accept="image/gif,image/png,image/jpeg,image/webp,image/avif"></label>
  </fieldset>
  <p><button>Guardar</button> <a href="./">Cancelar</a></p>
</form>
<?php if ($id !== null): ?>
<details class="danger"><summary>Borrar esta ficha</summary>
  <form method="post" action="./"><?= csrf_field() ?><input type="hidden" name="accion" value="borrar"><input type="hidden" name="id" value="<?= $id ?>">
    <p>Se borran la ficha y su imagen, y no se puede deshacer.</p><button class="red">Borrar «<?= e($saved['subject']) ?>»</button></form>
</details>
<?php endif;
page_bottom();
