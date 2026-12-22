<?php
// Example page built only with the shortcodes. Copy it, change it or delete it.
require_once __DIR__ . '/../acio.php';

$h = fn(string $text): string => htmlspecialchars($text, ENT_QUOTES);

// The pixel button only appears when a project has no image, which is why this
// list is built with acio_data() instead of a template.
$button = fn(array $p): string => '<span class="acio-button acio-c' . $p['id'] % 5 . '"><span>' . $h($p['name']) . '</span></span>';
$projects = acio_data(filterable: true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My projects</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="acio">
<header class="acio-hero">
  <div>
    <h1>My projects</h1>
    <dl>
      <div><dt>active</dt><dd><?= acio_count('active') ?></dd></div>
      <div><dt>upcoming</dt><dd><?= acio_count('upcoming') ?></dd></div>
      <div><dt>closed</dt><dd><?= acio_count('closed') ?></dd></div>
    </dl>
    <p>The newest: <?= acio_newest(template: '<strong>{link}</strong>') ?><br>
    A random one: <?= acio_random(template: '<strong>{link}</strong>') ?></p>
  </div>
  <div class="acio-wall">
    <?php foreach (array_slice($projects, 0, 24) as $p): ?><a href="#p<?= $p['id'] ?>"><?= $button($p) ?></a><?php endforeach ?>
  </div>
</header>
<main>
  <div class="filters"><?= acio_filters() ?></div>
  <?php if ($projects === []): ?><p class="acio-empty">No projects to show.</p><?php endif ?>
  <div class="acio-grid">
  <?php foreach ($projects as $p): ?>
    <article class="acio-card" id="p<?= $p['id'] ?>">
      <div class="acio-pic"><?php if ($p['image'] !== ''): ?><img src="<?= $h($p['image']) ?>" alt=""><?php else: ?><?= $button($p) ?><?php endif ?></div>
      <div class="acio-body"><?= acio_project($p['id'], '<h3>{link}</h3>
        <p class="acio-meta">{type}{?subtitle} · {subtitle}{/subtitle}</p>
        {?description}<div class="acio-desc">{description}</div>{/description}
        <p class="acio-foot"><span class="acio-badge acio-{class}">{status}</span> {dates}</p>
        {?categories}<p class="acio-cats">{categories}</p>{/categories}') ?></div>
    </article>
  <?php endforeach ?>
  </div>
</main>
</body>
</html>
