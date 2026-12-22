<?php
declare(strict_types=1);

namespace Acio;

$fields = [
    'template_header' => ['Before the list', View::DEFAULT_HEADER, 2],
    'template' => ['Each project', View::DEFAULT_TEMPLATE, 12],
    'template_footer' => ['After the list', View::DEFAULT_FOOTER, 2],
];
if ($post) {
    $reset = input($_POST, 'action') === 'reset';
    $values = [];
    foreach ($fields as $name => [, $default]) {
        $values[$name] = $reset ? $default : input($_POST, $name);
    }
    $repo->saveSettings($values);
    flash($reset ? 'Original template restored.' : 'Template saved.');
    redirect('?p=template');
}
page_top('Template', 'template');
heading('Template', 'The HTML returned by <code>acio_list()</code>. Your site provides the styles.');
?>
<div class="split">
<form method="post">
  <?= csrf_field() ?>
  <div class="cells">
  <?php foreach ($fields as $name => [$label, $default, $rows]): ?>
  <label class="cell field"><span class="mono"><?= $label ?></span><textarea class="code" name="<?= $name ?>" rows="<?= $rows ?>" spellcheck="false"><?= e($repo->setting($name, $default)) ?></textarea></label>
  <?php endforeach ?>
  </div>
  <div class="actions"><?= button('Save') ?><button class="link" name="action" value="reset">Restore the original template</button></div>
</form>
<section class="tags pad">
  <h2>Tags</h2>
  <dl><?php foreach (View::TAGS as $tag => $meaning): ?><div><dt><code><?= $tag ?></code></dt><dd><?= e($meaning) ?></dd></div><?php endforeach ?>
  <div><dt><code>{?url}…{/url}</code></dt><dd>The part inside is only printed when there is content. Works with any tag</dd></div></dl>
</section>
</div>
<?php
page_bottom();
