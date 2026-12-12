<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) redirect('dashboard.php');

$publicRoles = ['customer', 'agency', 'builder'];
$roleKey = (string)($_POST['role'] ?? $_GET['role'] ?? 'customer');
if (!in_array($roleKey, $publicRoles, true)) $roleKey = 'customer';
$next = safe_inquiry_return($_POST['next'] ?? $_GET['next'] ?? null);
$entities = require __DIR__ . '/includes/entities.php';
$entityKey = ROLES[$roleKey]['entity'];
$fields = $entities[$entityKey]['fields'];
$formValues = $_POST;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $errors = [];
    $data = collect_fields($fields, true, $errors);
    $passwordField = ROLES[$roleKey]['pass'];
    if (($formValues['password2'] ?? '') !== ($formValues[$passwordField] ?? '')) $errors[] = 'The passwords do not match.';
    $email = trim((string)($data[ROLES[$roleKey]['email']] ?? ''));
    if ($email !== '' && email_in_use($email)) $errors[] = 'That email is already used by another account. Use a different email address.';

    if (!$errors) {
        try {
            $id = save_row(ROLES[$roleKey]['table'], $entities[$entityKey]['pk'], $data);
            session_regenerate_id(true);
            $_SESSION['user'] = ['role' => $roleKey, 'id' => $id, 'name' => $data[ROLES[$roleKey]['name']] ?: $email];
            flash('success', 'Your account is ready.');
            if ($next && $roleKey === 'customer') redirect($next);
            if ($next && $roleKey !== 'customer') flash('error', 'Only Customer accounts can send property enquiries.');
            redirect('dashboard.php');
        } catch (PDOException $e) {
            $errors[] = $e->getCode() === '23000' ? 'That email is already in use.' : 'Could not create the account. Check the database setup and try again.';
        }
    }
    foreach ($errors as $error) flash('error', $error);
}

page_start('Register', false, 'auth-page register-page');
?>
<section class="auth register-auth"><div class="auth-card register-card">
  <p class="eyebrow">MYDREAMHOUSE · MANAGEMENT SYSTEM</p><h1>Create Account</h1>
  <form method="get" class="field role-select">
    <label for="role">Account type</label>
    <?php if ($next): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
    <select id="role" name="role" onchange="this.form.submit()">
      <?php foreach ($publicRoles as $publicRole): ?><option value="<?= e($publicRole) ?>" <?= $roleKey === $publicRole ? 'selected' : '' ?>><?= e(ROLES[$publicRole]['label']) ?></option><?php endforeach; ?>
    </select>
  </form>
  <form method="post" class="form-grid register-form">
    <?= csrf_field() ?><input type="hidden" name="role" value="<?= e($roleKey) ?>">
    <?php if ($next): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
    <?php render_fields($fields, $formValues, true); ?>
    <div class="field"><label for="password2">Confirm password <span class="req">*</span></label><input id="password2" type="password" name="password2" required autocomplete="new-password"></div>
    <div class="full"><button class="btn primary block" type="submit">Create <?= e(strtolower(ROLES[$roleKey]['label'])) ?> account</button></div>
  </form>
  <p class="center register-prompt">Already have an account? <a href="<?= url('login.php') ?>">Sign In</a></p>
</div></section>
<?php page_end();
