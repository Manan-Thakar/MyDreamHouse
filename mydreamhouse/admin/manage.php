<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role(['admin']);
$entities = require __DIR__ . '/../includes/entities.php';
$key = $_GET['e'] ?? 'customers';
if (!isset($entities[$key])) $key = 'customers';
$E = $entities[$key];
$self = 'admin/manage.php?e=' . $key;
$showForm = false; $formId = 0; $formVals = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        try { q("DELETE FROM `{$E['table']}` WHERE `{$E['pk']}` = ?", [$id]); flash('success', 'Record deleted.'); }
        catch (PDOException $ex) { flash('error', 'This record is still referenced by a documented relationship.'); }
        redirect($self);
    }
    if ($action === 'save') {
        $errors = []; $isNew = !$id;
        $data = collect_fields($E['fields'], $isNew, $errors);
        $emailColumn = ROLES[$E['role']]['email'];
        $emailValue = trim((string)($data[$emailColumn] ?? ''));
        if ($emailValue !== '' && email_in_use($emailValue, $E['role'], $id ?: null)) {
            $errors[] = 'That email is already assigned to another role.';
        }
        if (!$errors) {
            try { save_row($E['table'], $E['pk'], $data, $id ?: null); flash('success', $isNew ? 'Record added.' : 'Changes saved.'); redirect($self); }
            catch (PDOException $ex) { $errors[] = $ex->getCode() === '23000' ? 'That email or contact number is already in use.' : 'Could not save the record.'; }
        }
        foreach ($errors as $er) flash('error', $er);
        $showForm = true; $formId = $id; $formVals = $_POST;
    }
}
if (!$showForm && (isset($_GET['new']) || isset($_GET['edit']))) {
    $showForm = true;
    if (isset($_GET['edit'])) {
        $formId = (int)$_GET['edit'];
        $formVals = q("SELECT * FROM `{$E['table']}` WHERE `{$E['pk']}` = ?", [$formId])->fetch() ?: [];
        if (!$formVals) { $showForm = false; $formId = 0; }
    }
}

$qs = trim($_GET['q'] ?? '');
$sql = "SELECT * FROM `{$E['table']}`"; $params = [];
if ($qs !== '') {
    $likes = [];
    foreach ($E['search'] as $n => $column) { $placeholder = ':q' . $n; $likes[] = "`$column` LIKE $placeholder"; $params[$placeholder] = "%$qs%"; }
    $sql .= ' WHERE ' . implode(' OR ', $likes);
}
$rows = $showForm ? [] : q($sql . " ORDER BY `{$E['pk']}` DESC", $params)->fetchAll();

page_start($E['title'], true);
?>
<div class="page-head row">
  <h1><?= e($E['title']) ?></h1>
  <?php if (!$showForm): ?><a class="btn primary" href="<?= url($self . '&new=1') ?>">Add new</a><?php endif; ?>
</div>

<?php if ($showForm): ?>
  <form method="post" class="card form-grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $formId ?>">
    <?php render_fields($E['fields'], $formVals, !$formId); ?>
    <div class="full actions-row"><button class="btn primary" type="submit"><?= $formId ? 'Save changes' : 'Add record' ?></button><a class="btn ghost" href="<?= url($self) ?>">Cancel</a></div>
  </form>
<?php else: ?>
  <form class="filters" method="get"><input type="hidden" name="e" value="<?= e($key) ?>">
    <input type="text" name="q" value="<?= e($qs) ?>" placeholder="Search <?= e(strtolower($E['title'])) ?>">
    <button class="btn primary" type="submit">Search</button><a class="btn ghost" href="<?= url($self) ?>">Clear</a>
  </form>
  <?php if ($rows): ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><?php foreach ($E['list'] as $label): ?><th><?= e($label) ?></th><?php endforeach; ?><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <?php foreach ($E['list'] as $col => $_): ?><td><?= e($r[$col] ?? '—') ?></td><?php endforeach; ?>
        <td class="actions"><a class="btn sm ghost" href="<?= url($self . '&edit=' . (int)$r[$E['pk']]) ?>">Edit</a><?= delete_form((int)$r[$E['pk']]) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?><div class="empty"><p>No records found.</p></div><?php endif; ?>
<?php endif;
page_end(true);
