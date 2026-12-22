<?php
// Página de ejemplo hecha solo con los shortcodes. Cópiala, cámbiala o bórrala.
require_once __DIR__ . '/../acio.php';

$h = fn(string $text): string => htmlspecialchars($text, ENT_QUOTES);

// El botón de píxel sale solo si el proyecto no tiene imagen: por eso este
// listado se monta con acio_datos() en vez de con una plantilla.
$boton = fn(array $p): string => '<span class="acio-button acio-c' . $p['id'] % 5 . '"><span>' . $h($p['tema']) . '</span></span>';
$proyectos = acio_datos(filtrable: true);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mis proyectos</title>
<link rel="stylesheet" href="estilo.css">
</head>
<body class="acio">
<header class="acio-hero">
  <div>
    <h1>Mis proyectos</h1>
    <dl>
      <div><dt>activos</dt><dd><?= acio_total('activo') ?></dd></div>
      <div><dt>próximos</dt><dd><?= acio_total('proximo') ?></dd></div>
      <div><dt>cerrados</dt><dd><?= acio_total('cerrado') ?></dd></div>
    </dl>
    <p>El más nuevo: <?= acio_nuevos(plantilla: '<strong>{enlace}</strong>') ?><br>
    Uno al azar: <?= acio_azar(plantilla: '<strong>{enlace}</strong>') ?></p>
  </div>
  <div class="acio-wall">
    <?php foreach (array_slice($proyectos, 0, 24) as $p): ?><a href="#p<?= $p['id'] ?>"><?= $boton($p) ?></a><?php endforeach ?>
  </div>
</header>
<main>
  <div class="filtros"><?= acio_filtros() ?></div>
  <?php if ($proyectos === []): ?><p class="acio-vacio">No hay proyectos que mostrar.</p><?php endif ?>
  <div class="acio-grid">
  <?php foreach ($proyectos as $p): ?>
    <article class="acio-card" id="p<?= $p['id'] ?>">
      <div class="acio-pic"><?php if ($p['imagen'] !== ''): ?><img src="<?= $h($p['imagen']) ?>" alt=""><?php else: ?><?= $boton($p) ?><?php endif ?></div>
      <div class="acio-body"><?= acio_proyecto($p['id'], '<h3>{enlace}</h3>
        <p class="acio-meta">{tipo}{?titulo} · {titulo}{/titulo}</p>
        {?descripcion}<div class="acio-desc">{descripcion}</div>{/descripcion}
        <p class="acio-foot"><span class="acio-badge acio-{clase}">{estado}</span> {fechas}</p>
        {?categorias}<p class="acio-cats">{categorias}</p>{/categorias}') ?></div>
    </article>
  <?php endforeach ?>
  </div>
</main>
</body>
</html>
