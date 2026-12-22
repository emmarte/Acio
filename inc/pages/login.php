<?php
declare(strict_types=1);

namespace Acio;

// After the right password there are five minutes to type the second factor.
$pending = $twoFactor->enabled()
    && hash_equals(session_key(), $_SESSION['pending'] ?? '')
    && ($_SESSION['pending_until'] ?? 0) > time();
$error = '';
$ip = $_SERVER['REMOTE_ADDR'] ?? '';

if ($post && $pending && isset($_POST['code'])) {
    // Counted for everyone together: whoever gets here already knows the password.
    if ($repo->failedLogins('code') >= 8) {
        http_response_code(429);
        $error = 'Too many attempts. Wait fifteen minutes.';
    } elseif ($twoFactor->verify(input($_POST, 'code'))) {
        log_in();
        redirect('./');
    } else {
        $repo->logFailedLogin('code');
        $error = 'That code is not right, or it has already been used.';
    }
} elseif ($post && isset($_POST['password'])) {
    $hash = $repo->setting('admin_hash');
    if ($repo->failedLogins($ip) >= 8) {
        http_response_code(429);
        $error = 'Too many attempts. Wait fifteen minutes.';
    } elseif (is_string($_POST['password']) && password_verify($_POST['password'], $hash)) {
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $repo->saveSettings(['admin_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT)]);
        }
        if ($twoFactor->enabled()) {
            session_regenerate_id(true);
            $_SESSION['pending'] = session_key();
            $_SESSION['pending_until'] = time() + 300;
        } else {
            log_in();
        }
        redirect('./');
    } else {
        $repo->logFailedLogin($ip);
        $error = 'That is not the password.';
    }
}
page_top('Log in');
if ($error !== '') {
    notice($error);
}
?>
<div class="solo">
<?php $pending ? heading('One more step', 'Type the code from your authenticator app, or one of your recovery codes.') : heading('Log in') ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="cells">
  <?php if ($pending): ?>
  <label class="cell field"><span class="mono">Code</span><input name="code" autocomplete="one-time-code" autocapitalize="off" spellcheck="false" maxlength="20" required autofocus></label>
  <?php else: ?>
  <label class="cell field"><span class="mono">Password</span><input type="password" name="password" autocomplete="current-password" required autofocus></label>
  <?php endif ?>
  </div>
  <div class="actions"><?= button($pending ? 'Continue' : 'Log in') ?></div>
</form>
</div>
<?php
page_bottom();
