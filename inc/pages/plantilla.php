<?php
declare(strict_types=1);

namespace Acio;

$fields = [
    'template_header' => ['Antes del listado', View::DEFAULT_HEADER, 3],
    'template' => ['Cada ficha', View::DEFAULT_TEMPLATE, 14],
    'template_footer' => ['Después del listado', View::DEFAULT_FOOTER, 3],
];
if ($post) {
    $reset = input($_POST, 'accion') === 'original';
    $values = [];
    foreach ($fields as $name => [, $default]) {
        $values[$name] = $reset ? $default : input($_POST, $name);
    }
    $repo->saveSettings($values);
    flash($reset ? 'Plantilla original recuperada.' : 'Plantilla guardada.');
    redirect('?p=plantilla');
}
page_top('Plantilla', 'plantilla');
?>
<h1>Plantilla</h1>
<div class="split">
<form method="post" class="sheet">
  <?= csrf_field() ?>
  <?php foreach ($fields as $name => [$label, $default, $rows]): ?>
  <label><?= $label ?><textarea class="code" name="<?= $name ?>" rows="<?= $rows ?>" spellcheck="false"><?= e($repo->setting($name, $default)) ?></textarea></label>
  <?php endforeach ?>
  <p><button>Guardar</button> <button class="plain" name="accion" value="original">Volver a la plantilla original</button></p>
</form>
<section class="tags">
  <h2>Marcadores</h2>
  <dl><?php foreach (View::TAGS as $tag => $meaning): ?><dt><code><?= $tag ?></code></dt><dd><?= e($meaning) ?></dd><?php endforeach ?></dl>
</section>
</div>
<?php
page_bottom();
