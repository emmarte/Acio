<?php
declare(strict_types=1);

namespace Acio;

$error = '';
if ($post && isset($_POST['password'])) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $hash = $repo->setting('admin_hash');
    if ($repo->failedLogins($ip) >= 8) {
        http_response_code(429);
        $error = 'Demasiados intentos. Espera un cuarto de hora.';
    } elseif (is_string($_POST['password']) && password_verify($_POST['password'], $hash)) {
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $repo->saveSettings(['admin_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT)]);
        }
        session_regenerate_id(true);
        $_SESSION['key'] = session_key($repo->setting('admin_hash'));
        redirect('./');
    } else {
        $repo->logFailedLogin($ip);
        $error = 'Esa contraseña no es.';
    }
}
page_top('Entrar');
if ($error !== '') {
    notice($error);
}
?>
<div class="split">
<div>
<?php heading('Panel') ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="cells">
  <label class="cell field"><span class="mono">Contraseña</span><input type="password" name="password" autocomplete="current-password" required autofocus></label>
  </div>
  <div class="actions"><?= button('Entrar') ?></div>
</form>
</div>
<?php plate() ?>
</div>
<?php
page_bottom();
