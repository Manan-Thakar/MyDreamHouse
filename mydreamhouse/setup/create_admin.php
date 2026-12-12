<?php
// Run ONCE in your browser to create the first admin, then DELETE this file (or the whole /setup folder).
require __DIR__ . '/../includes/bootstrap.php';
$exists = (int)q('SELECT COUNT(*) FROM admin')->fetchColumn() > 0;
$msg = '';
if (!$exists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $pw = (string)($_POST['password'] ?? '');
    if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($pw) >= 6 && !email_in_use($email)) {
        q('INSERT INTO admin (ad_name, ad_email, ad_password) VALUES (?, ?, ?)', [$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
        $exists = true; $msg = 'Admin created. Delete the /setup folder now, then log in.';
    } else $msg = 'Enter a name, a unique valid email and a password of at least 6 characters.';
}
page_start('Create first admin');
?>
<div class="auth"><div class="auth-card">
  <h1>Create the first admin</h1>
  <?php if ($msg): ?><div class="flash <?= $exists ? 'success' : 'error' ?>"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($exists): ?>
    <p class="muted">An admin account exists, so this page is locked.</p><a class="btn primary" href="<?= url('login.php?role=admin') ?>">Go to log in</a>
  <?php else: ?>
    <form method="post" class="form-stack"><?= csrf_field() ?>
      <div class="field"><label>Name</label><input name="name" required></div>
      <div class="field"><label>Email</label><input type="email" name="email" required></div>
      <div class="field"><label>Password</label><input type="password" name="password" required minlength="6"></div>
      <button class="btn primary block">Create admin</button>
    </form>
  <?php endif; ?>
</div></div>
<?php page_end();
