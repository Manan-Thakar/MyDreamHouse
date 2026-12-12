<?php
require __DIR__ . '/includes/bootstrap.php';
require_role(['customer','builder','agency']);
$entities = require __DIR__ . '/includes/entities.php';
$R = ROLES[role()];
$E = $entities[$R['entity']];
$uid = user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $errors = [];
    $data = collect_fields($E['fields'], false, $errors);
    $emailValue = trim((string)($data[$R['email']] ?? ''));
    if ($emailValue !== '' && email_in_use($emailValue, role(), (int)$uid)) $errors[] = 'That email is already assigned to another role.';
    if ($R['pass'] && !empty($_POST[$R['pass']]) && ($_POST['password2'] ?? '') !== $_POST[$R['pass']]) $errors[] = 'The two passwords do not match.';
    if (!$errors) {
        try {
            save_row($E['table'], $E['pk'], $data, $uid);
            $_SESSION['user']['name'] = $data[$R['name']] ?? user()['name'];
            flash('success', 'Profile updated.');
            redirect('profile.php');
        } catch (PDOException $ex) {
            $errors[] = $ex->getCode() === '23000' ? 'That email or contact number is already used by another account.' : 'Could not save your changes.';
        }
    }
    foreach ($errors as $er) flash('error', $er);
}
$row = q("SELECT * FROM `{$E['table']}` WHERE `{$E['pk']}` = ?", [$uid])->fetch();
page_start('My profile', true);
?>
<div class="page-head"><h1>My profile</h1><p class="muted">Update your details. Leave the password blank to keep it.</p></div>
<form method="post" class="card form-grid">
  <?= csrf_field() ?>
  <?php render_fields($E['fields'], $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $row, false); ?>
  <?php if ($R['pass']): ?><div class="field"><label for="password2">Confirm new password</label><input id="password2" type="password" name="password2"></div><?php endif; ?>
  <div class="full"><button class="btn primary" type="submit">Save changes</button></div>
</form>
<?php page_end(true);
