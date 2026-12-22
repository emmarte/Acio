<?php
declare(strict_types=1);

namespace Acio;

require_once __DIR__ . '/../Qr.php';

$codes = [];
if ($post) {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $limited = $repo->failedLogins('settings') >= 8;
    if ($limited || !password_verify($password, $repo->setting('admin_hash'))) {
        if (!$limited) {
            $repo->logFailedLogin('settings');
        }
        flash($limited ? 'Too many attempts. Wait fifteen minutes.' : 'That is not the current password.', 'error');
        redirect('?p=two-factor');
    }
    if ($twoFactor->enabled()) {
        $twoFactor->disable();
        flash('Two-factor authentication is off.');
    } else {
        $secret = $_SESSION['totp_setup'] ?? '';
        $step = $secret === '' ? null : TwoFactor::match($secret, input($_POST, 'code'));
        if ($step === null) {
            flash('That code is not right. Check that the clock on your phone is set automatically and try the next one.', 'error');
            redirect('?p=two-factor');
        }
        $codes = $twoFactor->enable($secret, $step);
        unset($_SESSION['totp_setup']);
    }
    log_in();
    if ($codes === []) {
        redirect('?p=settings');
    }
}

page_top('Two-factor authentication', 'settings');
if ($codes !== []): ?>
<?php heading('Save your recovery codes', 'Two-factor authentication is on. If you lose your phone, each of these codes lets you in once. They will not be shown again.') ?>
<ul class="codes"><?php foreach ($codes as $code): ?><li><code><?= $code ?></code></li><?php endforeach ?></ul>
<div class="actions"><a class="btn" href="?p=settings">I have saved them</a></div>
<?php elseif ($twoFactor->enabled()): ?>
<?php heading('Turn off two-factor authentication', 'The panel will go back to asking only for the password.') ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="cells"><label class="cell field"><span class="mono">Current password</span><input type="password" name="password" autocomplete="current-password" required></label></div>
  <div class="actions"><?= button('Turn it off') ?><a class="link" href="?p=settings">Cancel</a></div>
</form>
<?php else:
    $secret = $_SESSION['totp_setup'] ??= TwoFactor::newSecret(); ?>
<?php heading('Two-factor authentication', 'Scan the code with an authenticator app, such as 1Password, Bitwarden, Aegis or Google Authenticator, and type the 6 digits it shows.') ?>
<div class="split setup">
<div class="pad"><?= Qr::svg(TwoFactor::uri($secret)) ?></div>
<div>
<form method="post">
  <?= csrf_field() ?>
  <div class="cells">
  <div class="cell field"><span class="mono">If you cannot scan it, type this key</span><code class="key"><?= implode(' ', str_split($secret, 4)) ?></code></div>
  <label class="cell field"><span class="mono">6-digit code</span><input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required></label>
  <label class="cell field"><span class="mono">Current password</span><input type="password" name="password" autocomplete="current-password" required></label>
  </div>
  <div class="actions"><?= button('Turn it on') ?><a class="link" href="?p=settings">Cancel</a></div>
</form>
</div>
</div>
<?php endif;
page_bottom();
