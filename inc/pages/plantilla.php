<?php
declare(strict_types=1);

namespace Acio;

$fields = [
    'template_header' => ['Antes del listado', View::DEFAULT_HEADER, 2],
    'template' => ['Cada proyecto', View::DEFAULT_TEMPLATE, 11],
    'template_footer' => ['Después del listado', View::DEFAULT_FOOTER, 2],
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
heading('Plantilla', 'El HTML que devuelve <code>acio_lista()</code>. Los estilos los pone tu web.');
?>
<div class="split">
<form method="post">
  <?= csrf_field() ?>
  <div class="cells">
  <?php foreach ($fields as $name => [$label, $default, $rows]): ?>
  <label class="cell field"><span class="mono"><?= $label ?></span><textarea class="code" name="<?= $name ?>" rows="<?= $rows ?>" spellcheck="false"><?= e($repo->setting($name, $default)) ?></textarea></label>
  <?php endforeach ?>
  </div>
  <div class="actions"><?= button('Guardar') ?><button class="link" name="accion" value="original">Volver a la plantilla original</button></div>
</form>
<section class="tags pad">
  <h2>Marcadores</h2>
  <dl><?php foreach (View::TAGS as $tag => $meaning): ?><div><dt><code><?= $tag ?></code></dt><dd><?= e($meaning) ?></dd></div><?php endforeach ?>
  <div><dt><code>{?url}…{/url}</code></dt><dd>El trozo de dentro solo sale si hay contenido. Vale con cualquier marcador</dd></div></dl>
</section>
</div>
<?php
page_bottom();
