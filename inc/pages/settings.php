<?php
declare(strict_types=1);

namespace Acio;

if ($post && isset($_POST['new_password'])) {
    $new = is_string($_POST['new_password']) ? $_POST['new_password'] : '';
    $old = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!password_verify($old, $repo->setting('admin_hash'))) {
        flash('That is not the current password.', 'error');
    } elseif (mb_strlen($new) < 10) {
        flash('The new password needs at least 10 characters.', 'error');
    } elseif ($new !== ($_POST['new_password2'] ?? '')) {
        flash('The two new passwords do not match.', 'error');
    } else {
        $repo->saveSettings(['admin_hash' => password_hash($new, PASSWORD_DEFAULT)]);
        log_in();
        flash('Password changed. Any other sessions have been closed.');
    }
    redirect('?p=settings');
}
if ($post) {
    $url = input($_POST, 'public_url');
    if ($url !== '' && !is_web_url($url)) {
        flash('The address has to start with http:// or https://. Nothing was saved.', 'error');
    } else {
        $repo->saveSettings(['public_url' => $url]);
        flash('Settings saved.');
    }
    redirect('?p=settings');
}
page_top('Settings', 'settings');
heading('Settings');
?>
<form method="post">
  <?= csrf_field() ?>
  <div class="cells">
  <label class="cell field"><span class="mono">Page where you show the projects, optional</span><small>For the “View site” link in this panel.</small><input type="url" name="public_url" placeholder="https://" value="<?= e($repo->setting('public_url')) ?>"></label>
  </div>
  <div class="cells"><div class="cell actions"><?= button('Save') ?></div></div>
</form>
<div class="cells"><div class="cell pad"><h2>Two-factor authentication</h2>
<?php if ($twoFactor->enabled()): $left = count($twoFactor->recoveryCodes()); ?>
<p>It is on: the panel asks for a code from your authenticator app after the password. You have <?= $left ?> unused recovery <?= $left === 1 ? 'code' : 'codes' ?>.</p>
<a class="link" href="?p=two-factor">Turn it off</a>
<?php else: ?>
<p>It is off. Turn it on so that knowing the password is not enough to get in.</p>
<a class="btn" href="?p=two-factor">Set it up</a>
<?php endif ?>
</div></div>
<div class="cells"><div class="cell pad"><h2>Admin password</h2></div></div>
<form method="post">
  <?= csrf_field() ?>
  <div class="cells fields three">
  <label class="cell field"><span class="mono">Current password</span><input type="password" name="password" autocomplete="current-password" required></label>
  <label class="cell field"><span class="mono">New one, at least 10 characters</span><input type="password" name="new_password" minlength="10" autocomplete="new-password" required></label>
  <label class="cell field"><span class="mono">Repeat the new one</span><input type="password" name="new_password2" autocomplete="new-password" required></label>
  </div>
  <div class="actions"><?= button('Change password') ?></div>
</form>
<?php
page_bottom();
