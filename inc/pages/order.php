<?php
declare(strict_types=1);

namespace Acio;

$orders = ['manual' => 'By hand', 'name' => 'By name', 'newest' => 'Newest first', 'oldest' => 'Oldest first'];
$order = View::defaultOrder();
$listings = $repo->listings(Status::cases(), order: $order);
$ids = array_column($listings, 'id');

if ($post && isset($_POST['move'])) {
    $id = (int) input($_POST, 'id');
    $from = array_search($id, $ids, true);
    $to = $from === false ? -1 : $from + (input($_POST, 'move') === 'up' ? -1 : 1);
    if ($order === 'manual' && isset($ids[$to])) {
        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
        $repo->saveSettings(['manual_order' => implode(',', $ids)]);
    }
    redirect("?p=order#o$id");
}
if ($post) {
    $chosen = input($_POST, 'order');
    if (isset($orders[$chosen])) {
        // The first time, the order by hand starts from the one in use.
        $first = $chosen === 'manual' && $repo->setting('manual_order') === '';
        $repo->saveSettings(['order' => $chosen, ...($first ? ['manual_order' => implode(',', $ids)] : [])]);
        flash('Order saved.');
    }
    redirect('?p=order');
}

page_top('Order', 'projects');
heading('Order', 'It applies to every list on your site, unless the shortcode sets its own.');
?>
<form method="post">
  <?= csrf_field() ?>
  <div class="cells search">
    <label class="cell field"><span class="mono">Show the projects</span><select name="order">
      <?php foreach ($orders as $value => $label): ?>
      <option value="<?= $value ?>"<?= $value === $order ? ' selected' : '' ?>><?= $label ?></option>
      <?php endforeach ?>
    </select></label>
    <button class="tab mono go">Save</button>
  </div>
</form>
<ol class="rows places">
<?php foreach ($listings as $i => $listing): ?>
  <li id="o<?= $listing['id'] ?>">
    <div class="row">
      <span class="mono"><?= $i + 1 ?></span>
      <strong><?= e($listing['subject']) ?></strong>
      <span class="mono"><?= e(short_date($listing['opened'])) ?: 'No date' ?></span>
      <span class="mono state <?= $listing['status']->slug() ?>"><?= $listing['status']->label() ?></span>
    </div>
    <?php if ($order === 'manual'): ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $listing['id'] ?>">
      <button class="visit up" name="move" value="up" aria-label="Move <?= e($listing['subject']) ?> up"<?= $i === 0 ? ' disabled' : '' ?>><i></i></button>
      <button class="visit down" name="move" value="down" aria-label="Move <?= e($listing['subject']) ?> down"<?= $i === count($listings) - 1 ? ' disabled' : '' ?>><i></i></button>
    </form>
    <?php endif ?>
  </li>
<?php endforeach ?>
</ol>
<?php
page_bottom();
