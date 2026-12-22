<?php
declare(strict_types=1);

namespace Acio;

if ($post && isset($_POST['new_password'])) {
    $new = is_string($_POST['new_password']) ? $_POST['new_password'] : '';
    $old = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!password_verify($old, $repo->setting('admin_hash'))) {
        flash('La contraseña actual no es esa.', 'error');
    } elseif (mb_strlen($new) < 10) {
        flash('La contraseña nueva necesita al menos 10 caracteres.', 'error');
    } elseif ($new !== ($_POST['new_password2'] ?? '')) {
        flash('Las dos contraseñas nuevas no coinciden.', 'error');
    } else {
        $repo->saveSettings(['admin_hash' => password_hash($new, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['key'] = session_key($repo->setting('admin_hash'));
        flash('Contraseña cambiada. Las demás sesiones se han cerrado.');
    }
    redirect('?p=ajustes');
}
if ($post) {
    $url = input($_POST, 'public_url');
    if ($url !== '' && !is_web_url($url)) {
        flash('La dirección tiene que empezar por http:// o https://. No se ha guardado nada.', 'error');
    } else {
        $repo->saveSettings(['public_url' => $url]);
        flash('Ajustes guardados.');
    }
    redirect('?p=ajustes');
}
page_top('Ajustes', 'ajustes');
heading('Ajustes');
?>
<form method="post">
  <?= csrf_field() ?>
  <div class="cells">
  <label class="cell field"><span class="mono">Página donde muestras los proyectos, opcional</span><small>Para el enlace «Ver la web» del panel.</small><input type="url" name="public_url" placeholder="https://" value="<?= e($repo->setting('public_url')) ?>"></label>
  </div>
  <div class="cells"><div class="cell actions"><?= button('Guardar') ?></div></div>
</form>
<div class="cells"><div class="cell pad"><h2>Contraseña del panel</h2></div></div>
<form method="post">
  <?= csrf_field() ?>
  <div class="cells fields three">
  <label class="cell field"><span class="mono">Contraseña actual</span><input type="password" name="password" autocomplete="current-password" required></label>
  <label class="cell field"><span class="mono">Nueva, mínimo 10 caracteres</span><input type="password" name="new_password" minlength="10" autocomplete="new-password" required></label>
  <label class="cell field"><span class="mono">Repite la nueva</span><input type="password" name="new_password2" autocomplete="new-password" required></label>
  </div>
  <div class="actions"><?= button('Cambiar contraseña') ?></div>
</form>
<?php
page_bottom();
