<?php
declare(strict_types=1);

namespace Acio;

if ($post && input($_POST, 'action') === 'delete') {
    $listing = $repo->listing((int) input($_POST, 'id'));
    if ($listing !== null) {
        $repo->deleteListing($listing['id']);
        Images::delete($listing['image']);
        flash("“{$listing['subject']}” has been deleted.");
    }
    redirect('./');
}

$status = Status::fromSlug(input($_GET, 'status'));
$search = input($_GET, 'q');
$listings = $repo->listings($status === null ? Status::cases() : [$status], search: $search, order: 'newest');
$counts = $repo->statusCounts();
$categories = $repo->categories();

page_top('Projects', 'projects');
if (array_sum($counts) === 0): ?>
<div class="split">
<div>
<?php heading('No projects yet', 'Once you add the first one it will show up here and on the pages where you use the shortcodes.') ?>
<div class="actions"><a class="btn px" href="?p=project">Add the first one<i></i></a></div>
</div>
<?php plate() ?>
</div>
<?php else: ?>
<div class="cells top stats">
  <div class="cell pad"><h1>Projects</h1></div>
  <nav class="counts" aria-label="Filter by status">
    <?php foreach (Status::cases() as $case):
        $on = $case === $status;
        $query = array_filter(['status' => $on ? '' : $case->slug(), 'q' => $search], fn($v) => $v !== ''); ?>
    <a class="cell count px" href="?<?= e(http_build_query($query)) ?>"<?= $on ? ' aria-current="true"' : '' ?>><span class="mono"><?= $case->label() ?></span><span class="big" style="font-size:40px"><?= $counts[$case->value] ?></span></a>
    <?php endforeach ?>
  </nav>
</div>
<form class="cells" method="get">
  <?php if ($status !== null): ?><input type="hidden" name="status" value="<?= $status->slug() ?>"><?php endif ?>
  <div class="search">
    <label class="cell field"><span class="mono">Search</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Subject, title, address or description"></label>
    <button class="tab mono px go">Search</button>
  </div>
</form>
<?php if ($listings === []): ?>
<p class="pad">Nothing matches that search. <a href="./">Show all</a></p>
<?php endif ?>
<ul class="rows">
<?php foreach ($listings as $listing): ?>
  <li>
    <a class="row px" href="?p=project&amp;id=<?= $listing['id'] ?>">
      <span class="thumb"><?php if ($listing['image']): ?><img src="<?= e(uploads_url() . '/' . $listing['image']) ?>" alt="" loading="lazy"><?php else: ?><svg viewBox="0 0 112 60" fill="none" stroke="currentColor"><path d="M.5.5h111v59H.5zM.5.5l111 59M111.5.5l-111 59"/></svg><?php endif ?></span>
      <span><strong><?= e($listing['subject']) ?></strong><small><?= e($listing['title']) ?></small></span>
      <small><?= e(implode(', ', array_map(fn($id) => $categories[$id]['path'] ?? '', $listing['categories']))) ?></small>
      <span class="mono"><?= e(short_date($listing['opened'])) ?></span>
      <span class="mono state <?= $listing['status']->slug() ?>"><?= $listing['status']->label() ?></span>
    </a>
    <?php if (is_web_url($listing['url'])): ?><a class="visit px" href="<?= e($listing['url']) ?>" aria-label="Visit <?= e($listing['subject']) ?>"><i></i></a><?php endif ?>
  </li>
<?php endforeach ?>
</ul>
<?php endif;
page_bottom();
