<?php
declare(strict_types=1);

namespace Acio;

require __DIR__ . '/inc/admin.php';
start_session();

$problem = '';
try {
    $repo = repo();
    if ($repo->installed()) {
        redirect('admin/');
    }
} catch (\Throwable $error) {
    error_log('acio: ' . $error->getMessage());
    $problem = $error instanceof \PDOException
        ? 'No se puede entrar en la base de datos. Revisa los datos de config.php; el detalle está en el registro de errores de PHP.'
        : $error->getMessage();
}

$errors = [];
if ($problem === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    // Demuestra que quien instala tiene acceso a config.php.
    if (!hash_equals((string) config()['db']['password'], is_string($_POST['db_password'] ?? null) ? $_POST['db_password'] : '')) {
        usleep(500_000);
        $errors[] = 'La contraseña de la base de datos no coincide con la de config.php.';
    }
    if (mb_strlen($password) < 10) {
        $errors[] = 'La contraseña del panel necesita al menos 10 caracteres.';
    }
    if ($password !== ($_POST['password2'] ?? '')) {
        $errors[] = 'Las dos contraseñas del panel no coinciden.';
    }
    if (!is_writable(UPLOADS)) {
        $errors[] = 'PHP no puede escribir en la carpeta uploads. Dale permisos (755) y vuelve a probar.';
    }
    if ($errors === []) {
        $repo->install();
        $repo->saveSettings([
            'admin_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        session_regenerate_id(true);
        $_SESSION['key'] = session_key($repo->setting('admin_hash'));
        flash('Instalado. Ya puedes borrar install.php y añadir tu primer proyecto.');
        redirect('admin/');
    }
}

page_top('Instalación', css: 'assets/');
if ($problem !== '') {
    notice($problem);
}
foreach ($errors as $message) {
    notice($message);
}
?>
<div class="split">
<div>
<?php heading('Instalación', $problem === '' ? 'Dos contraseñas y listo.' : 'Corrígelo y recarga esta página.') ?>
<?php if ($problem === ''): ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="cells fields">
  <label class="cell field wide"><span class="mono">Contraseña de la base de datos</span><small>La misma que has puesto en config.php.</small><input type="password" name="db_password" autocomplete="off"></label>
  <label class="cell field"><span class="mono">Contraseña nueva para el panel</span><small>Mínimo 10 caracteres.</small><input type="password" name="password" minlength="10" autocomplete="new-password" required></label>
  <label class="cell field"><span class="mono">Repítela</span><small>La del panel.</small><input type="password" name="password2" autocomplete="new-password" required></label>
  </div>
  <div class="actions"><?= button('Instalar') ?></div>
</form>
<?php endif ?>
</div>
<?php plate() ?>
</div>
<?php
page_bottom();
