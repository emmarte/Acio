<?php
declare(strict_types=1);

namespace Acio;

require __DIR__ . '/inc/bootstrap.php';

try {
    $repo = repo();
    if (!$repo->installed()) {
        header('Location: install.php');
        exit;
    }
    if (isset($_GET['azar'])) {
        $sites = array_filter($repo->listings([Status::Current]), fn(array $l) => is_web_url($l['url']));
        header('Cache-Control: no-store');
        header('Location: ' . ($sites === [] ? 'index.php' : $sites[array_rand($sites)]['url']));
        exit;
    }
    $state = View::state();
    $stats = View::stats();
} catch (\Throwable $error) {
    error_log('acio: ' . $error->getMessage());
    http_response_code(503);
    exit('El listado no está disponible en este momento.');
}
$title = $repo->setting('site_title', 'Proyectos');
$intro = $repo->setting('site_intro');
$owner = $repo->setting('owner_name');
$home = $repo->setting('home_url');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<?php if ($intro !== ''): ?><meta name="description" content="<?= e(mb_substr(strip_tags($intro), 0, 160)) ?>"><?php endif ?>
<link rel="stylesheet" href="assets/acio.css?v=<?= VERSION ?>">
</head>
<body class="acio acio-page">
<header class="acio-hero">
  <div class="acio-hero-text">
    <h1><a href="index.php"><?= e($title) ?></a></h1>
    <?php if ($intro !== ''): ?><p><?= nl2br(e($intro), false) ?></p><?php endif ?>
    <dl>
      <div><dt><?= $stats['current'] === 1 ? 'activo' : 'activos' ?></dt><dd><?= $stats['current'] ?></dd></div>
      <?php if ($stats['upcoming']): ?><div><dt><?= $stats['upcoming'] === 1 ? 'próximo' : 'próximos' ?></dt><dd><?= $stats['upcoming'] ?></dd></div><?php endif ?>
      <?php if ($stats['closed']): ?><div><dt><?= $stats['closed'] === 1 ? 'cerrado' : 'cerrados' ?></dt><dd><?= $stats['closed'] ?></dd></div><?php endif ?>
    </dl>
    <?php if ($stats['newest']): ?>
    <p class="acio-hero-links">El más nuevo: <strong><?= e($stats['newest']['subject']) ?></strong> · <a href="?azar">Visitar uno al azar</a></p>
    <?php endif ?>
  </div>
  <nav class="acio-wall" aria-label="Índice"><?= View::wall($state['listings']) ?></nav>
</header>
<main>
<?= View::filters($state) ?>
<?= View::cards($state['listings']) ?>
</main>
<footer class="acio-footer">
  <p><?php if ($owner !== ''): ?><?= $home !== '' ? '<a href="' . e($home) . '">' . e($owner) . '</a>' : e($owner) ?> · <?php endif ?>Hecho con <a href="https://github.com/emmarte/acio">Acio</a></p>
</footer>
</body>
</html>
