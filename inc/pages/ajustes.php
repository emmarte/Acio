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
    $home = input($_POST, 'home_url');
    if ($home !== '' && !is_web_url($home)) {
        flash('La dirección de tu web tiene que empezar por http:// o https://. No se ha guardado nada.', 'error');
    } else {
        $repo->saveSettings([
            'site_title' => input($_POST, 'site_title') ?: 'Proyectos',
            'site_intro' => input($_POST, 'site_intro'),
            'owner_name' => input($_POST, 'owner_name'),
            'home_url' => $home,
        ]);
        flash('Ajustes guardados.');
    }
    redirect('?p=ajustes');
}
page_top('Ajustes', 'ajustes');
?>
<h1>Ajustes</h1>
<form method="post" class="sheet narrow">
  <?= csrf_field() ?>
  <label>Título de la página <input name="site_title" value="<?= e($repo->setting('site_title')) ?>" required></label>
  <label>Presentación <textarea name="site_intro" rows="3"><?= e($repo->setting('site_intro')) ?></textarea></label>
  <label>Tu nombre <small>Sale al pie. Opcional.</small><input name="owner_name" value="<?= e($repo->setting('owner_name')) ?>"></label>
  <label>Tu web <input type="url" name="home_url" placeholder="https://" value="<?= e($repo->setting('home_url')) ?>"></label>
  <p><button>Guardar</button></p>
</form>
<h2>Contraseña del panel</h2>
<form method="post" class="sheet narrow">
  <?= csrf_field() ?>
  <label>Contraseña actual <input type="password" name="password" autocomplete="current-password" required></label>
  <label>Contraseña nueva <small>Mínimo 10 caracteres.</small><input type="password" name="new_password" minlength="10" autocomplete="new-password" required></label>
  <label>Repítela <input type="password" name="new_password2" autocomplete="new-password" required></label>
  <p><button>Cambiar contraseña</button></p>
</form>
<?php
page_bottom();
