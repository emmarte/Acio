<?php
declare(strict_types=1);

namespace Acio;

$id = ctype_digit(input($_GET, 'id')) ? (int) input($_GET, 'id') : null;
$saved = $id === null ? null : $repo->listing($id);
if ($id !== null && $saved === null) {
    flash('That project no longer exists.', 'error');
    redirect('./');
}
$listing = $saved ?? [
    'subject' => '', 'title' => '', 'type' => 'website', 'url' => '', 'description' => '',
    'image' => null, 'image_width' => null, 'image_height' => null,
    'status' => Status::Current, 'opened' => null, 'closed' => null, 'categories' => [],
];
$errors = [];

if ($post) {
    foreach (['subject' => 255, 'title' => 255, 'type' => 100, 'url' => 500, 'description' => 20000] as $field => $max) {
        $listing[$field] = input($_POST, $field);
        if (mb_strlen($listing[$field]) > $max) {
            $errors[] = "One of the fields is longer than $max characters.";
        }
    }
    $listing['status'] = Status::fromSlug(input($_POST, 'status')) ?? Status::Pending;
    $listing['categories'] = array_map(intval(...), array_filter((array) ($_POST['categories'] ?? []), is_string(...)));
    foreach (['opened', 'closed'] as $field) {
        $date = input($_POST, $field);
        $valid = preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $date, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
        $listing[$field] = $valid ? $date : null;
        if ($date !== '' && !$valid) {
            $errors[] = "“{$date}” is not a valid date.";
        }
    }
    if ($listing['subject'] === '') {
        $errors[] = 'The subject is missing.';
    }
    if ($listing['url'] !== '' && !is_web_url($listing['url'])) {
        $errors[] = 'The address has to start with http:// or https://.';
    }
    if ($listing['opened'] !== null && $listing['closed'] !== null && $listing['closed'] < $listing['opened']) {
        $errors[] = 'The closing date is before the opening date.';
    }

    $new = null;
    $upload = $_FILES['image'] ?? null;
    if ($errors === [] && is_array($upload) && is_int($upload['error']) && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            if ($upload['error'] !== UPLOAD_ERR_OK) {
                throw new \DomainException('The image did not arrive complete; it may be over the server limit.');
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
        flash("“{$listing['subject']}” has been saved.");
        redirect('./');
    }
}

$types = $repo->query('SELECT DISTINCT type FROM {listings} WHERE type <> ? ORDER BY type', [''])->fetchAll(\PDO::FETCH_COLUMN);
page_top($id === null ? 'Add project' : $saved['subject'], $id === null ? 'project' : 'projects');
foreach (array_unique($errors) as $message) {
    notice($message);
}
heading($id === null ? 'Add project' : $saved['subject']);
?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="cells fields">
    <label class="cell field"><span class="mono">Subject</span><input name="subject" maxlength="255" value="<?= e($listing['subject']) ?>" required></label>
    <label class="cell field"><span class="mono">Site title, optional</span><input name="title" maxlength="255" value="<?= e($listing['title']) ?>"></label>
    <label class="cell field"><span class="mono">Type</span><input name="type" maxlength="100" list="types" placeholder="Website, archive, tool, blog…" value="<?= e($listing['type']) ?>"></label>
    <label class="cell field"><span class="mono">Status</span><select name="status">
      <?php foreach (Status::cases() as $case): ?><option value="<?= $case->slug() ?>"<?= $case === $listing['status'] ? ' selected' : '' ?>><?= $case->label() ?><?= $case === Status::Pending ? ' (not shown on the site)' : '' ?></option><?php endforeach ?>
    </select></label>
    <label class="cell field wide"><span class="mono">Address, blank if it is gone</span><input name="url" type="url" maxlength="500" placeholder="https://" value="<?= e($listing['url']) ?>"></label>
    <label class="cell field"><span class="mono">Opening date</span><input type="date" name="opened" value="<?= e($listing['opened']) ?>"></label>
    <label class="cell field"><span class="mono">Closing date</span><input type="date" name="closed" value="<?= e($listing['closed']) ?>"></label>
    <label class="cell field wide"><span class="mono">Description, plain text or HTML</span><textarea name="description" rows="5"><?= e($listing['description']) ?></textarea></label>
    <fieldset class="cell group">
      <legend class="mono">Categories</legend>
      <?php if ($repo->categories() === []): ?><p class="checks">None yet. Create them in <a href="?p=categories">Categories</a>.</p><?php endif ?>
      <div class="checks">
      <?php foreach ($repo->categories() as $category): ?>
        <label class="check" style="--depth:<?= $category['depth'] ?>"><input type="checkbox" name="categories[]" value="<?= $category['id'] ?>"<?= in_array($category['id'], $listing['categories'], true) ? ' checked' : '' ?>> <?= e($category['name']) ?></label>
      <?php endforeach ?>
      </div>
    </fieldset>
    <div class="cell">
      <?php if ($saved !== null && $saved['image']): ?>
      <div class="group"><span class="mono">Current image</span>
        <img class="current" src="<?= e(uploads_url() . '/' . $saved['image']) ?>" alt="Current image">
        <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove it</label>
      </div>
      <?php endif ?>
      <label class="field"><span class="mono">Upload an image</span><small>GIF, PNG, JPG, WebP or AVIF, up to 4 MB.</small><input type="file" name="image" accept="image/gif,image/png,image/jpeg,image/webp,image/avif"></label>
    </div>
  </div>
  <datalist id="types"><?php foreach ($types as $type): ?><option value="<?= e($type) ?>"><?php endforeach ?></datalist>
  <div class="actions"><?= button('Save') ?><a class="link" href="./">Cancel</a></div>
</form>
<?php if ($id !== null): ?>
<details class="danger"><summary class="mono">Delete this project</summary>
  <form method="post" action="./"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $id ?>">
    <p>This deletes the project and its image, and cannot be undone.</p><button class="link red">Delete “<?= e($saved['subject']) ?>”</button></form>
</details>
<?php endif;
page_bottom();
