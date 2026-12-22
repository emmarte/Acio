<?php
declare(strict_types=1);

namespace Acio;

$errors = [];
if ($problem === '' && $post) {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    // Proves that whoever is installing can read config.php.
    if (!hash_equals((string) config()['db']['password'], is_string($_POST['db_password'] ?? null) ? $_POST['db_password'] : '')) {
        usleep(500_000);
        $errors[] = 'The database password does not match the one in config.php.';
    }
    if (mb_strlen($password) < 10) {
        $errors[] = 'The admin password needs at least 10 characters.';
    }
    if ($password !== ($_POST['password2'] ?? '')) {
        $errors[] = 'The two admin passwords do not match.';
    }
    if (!is_writable(uploads_path())) {
        $errors[] = 'PHP cannot write to the images folder. Check that it exists and its permissions (755), and try again.';
    }
    if ($errors === []) {
        $repo->install();
        $repo->saveSettings([
            'admin_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        session_regenerate_id(true);
        $_SESSION['key'] = session_key($repo->setting('admin_hash'));
        flash('Installed. You can add your first project now.');
        redirect('./');
    }
}

page_top('Installation');
if ($problem !== '') {
    notice($problem);
}
foreach ($errors as $message) {
    notice($message);
}
?>
<div class="split">
<div>
<?php heading($problem === '' ? 'Installation' : 'Not working yet', $problem === '' ? 'Two passwords and you are done.' : 'Fix it and reload this page.') ?>
<?php if ($problem === ''): ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="cells fields">
  <label class="cell field wide"><span class="mono">Database password</span><small>The same one as in config.php.</small><input type="password" name="db_password" autocomplete="off"></label>
  <label class="cell field"><span class="mono">New admin password</span><small>At least 10 characters.</small><input type="password" name="password" minlength="10" autocomplete="new-password" required></label>
  <label class="cell field"><span class="mono">Repeat it</span><small>The admin one.</small><input type="password" name="password2" autocomplete="new-password" required></label>
  </div>
  <div class="actions"><?= button('Install') ?></div>
</form>
<?php endif ?>
</div>
<?php plate() ?>
</div>
<?php
page_bottom();
