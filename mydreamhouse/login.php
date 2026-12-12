<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) redirect('dashboard.php');
$next = safe_inquiry_return($_POST['next'] ?? $_GET['next'] ?? null);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $matches = [];
    $builderRowWithoutPassword = false;

    foreach (ROLES as $roleKey => $account) {
        $row = q("SELECT * FROM `{$account['table']}` WHERE `{$account['email']}` = ?", [$email])->fetch();
        if (!$row) continue;
        if ($roleKey === 'builder' && !array_key_exists('b_password', $row)) {
            $builderRowWithoutPassword = true;
            continue;
        }
        if (!empty($row[$account['pass']]) && password_verify($password, (string)$row[$account['pass']])) {
            $matches[] = ['role' => $roleKey, 'account' => $account, 'row' => $row];
        }
    }

    if (count($matches) === 1) {
        $match = $matches[0];
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'role' => $match['role'],
            'id' => (int)$match['row'][$match['account']['id']],
            'name' => $match['row'][$match['account']['name']] ?: $email,
        ];
        flash('success', 'Signed in as ' . $_SESSION['user']['name'] . '.');
        if ($next && $match['role'] === 'customer') redirect($next);
        if ($next && $match['role'] !== 'customer') flash('error', 'Only Customer accounts can send property enquiries.');
        redirect('dashboard.php');
    }
    if (count($matches) > 1) {
        flash('error', 'These credentials match more than one role. Use a unique email address for each account.');
    } elseif ($builderRowWithoutPassword) {
        flash('error', 'Builder login requires the b_password column. Import database/schema.sql for a fresh install.');
    } else {
        flash('error', 'The email or password is incorrect.');
    }
}
page_start('Log in', false, 'auth-page login-page');
?>
<section class="auth login-auth"><div class="auth-card login-card">
  <p class="eyebrow login-eyebrow">MYDREAMHOUSE · MANAGEMENT SYSTEM</p>
  <h1>Welcome Back!</h1>
  <p class="login-subtitle">Sign in to your account to continue.</p>
  <form method="post" class="form-stack login-form">
    <?= csrf_field() ?>
    <?php if ($next): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
    <div class="field login-field">
      <label for="email">Email Address</label>
      <div class="login-input-wrap">
        <svg class="login-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="14" rx="2.5"></rect><path d="m4.5 7 7.5 5.5L19.5 7"></path></svg>
        <input id="email" type="email" name="email" autocomplete="username" placeholder="Enter your email" required autofocus value="<?= e($_POST['email'] ?? '') ?>">
      </div>
    </div>
    <div class="field login-field">
      <label for="password">Password</label>
      <div class="login-input-wrap">
        <svg class="login-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4.5" y="10" width="15" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"></path></svg>
        <input id="password" type="password" name="password" autocomplete="current-password" placeholder="Enter your password" required>
        <button class="login-password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"></path><circle cx="12" cy="12" r="2.7"></circle></svg>
        </button>
      </div>
    </div>
    <div class="login-options">
      <label class="login-remember"><input type="checkbox" checked disabled aria-describedby="login-session-note"> <span>Remember me</span></label>
      <span class="login-session-note" id="login-session-note">30-day sign-in</span>
    </div>
    <button class="btn primary block login-submit" type="submit">Sign In</button>
  </form>
  <p class="center register-prompt login-register">Don't have an account? <a href="<?= url('register.php' . ($next ? '?role=customer&next=' . rawurlencode($next) : '')) ?>">Sign Up</a></p>
</div></section>
<script>
document.querySelectorAll('[data-password-toggle]').forEach(function (toggle) {
  toggle.addEventListener('click', function () {
    var input = document.getElementById('password');
    if (!input) return;
    var visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
    toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
  });
});
</script>
<?php page_end();
