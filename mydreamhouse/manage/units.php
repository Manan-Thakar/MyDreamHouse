<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role(['admin', 'builder']);
$allowed = allowed_properties();

$fields = [
    'p_id'         => ['label' => 'Property', 'type' => 'select', 'required' => true, 'options' => $allowed],
    'house_number' => ['label' => 'Home / flat number', 'required' => true, 'max' => 20],
    'price'        => ['label' => 'Price (₹)', 'type' => 'number', 'required' => true],
    'bedroom'      => ['label' => 'Bedrooms', 'type' => 'number', 'step' => '1'],
    'hall'         => ['label' => 'Halls', 'type' => 'number', 'step' => '1'],
    'bathrooms'    => ['label' => 'Bathrooms', 'type' => 'number', 'step' => '1'],
    'kitchens'     => ['label' => 'Kitchens', 'type' => 'number', 'step' => '1'],
    'area_sqft'    => ['label' => 'Area (sq ft)', 'type' => 'number'],
    'status'       => ['label' => 'Status', 'type' => 'select', 'required' => true, 'options' => UNIT_STATUSES, 'default' => 'Available'],
    'furnished'    => ['label' => 'Furnishing', 'type' => 'select', 'options' => FURNISHING],
];
$showForm = false; $formId = 0; $formVals = [];

function unit_owner_ok(int $unitId, array $allowed): bool {
    $pid = q('SELECT p_id FROM individual_property WHERE indi_property_id = ?', [$unitId])->fetchColumn();
    return $pid !== false && isset($allowed[(int)$pid]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        if (unit_owner_ok($id, $allowed)) {
            $pdo=db(); $pdo->beginTransaction();
            try {
                $files=q('SELECT file_path FROM property_documents WHERE indi_property_id=?',[$id])->fetchAll();
                q('DELETE FROM property_documents WHERE indi_property_id=?',[$id]);
                q('DELETE FROM individual_property WHERE indi_property_id=?',[$id]);
                $pdo->commit();
                foreach($files as $file) remove_upload_path($file['file_path']);
                flash('success','Individual property deleted.');
            } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); flash('error','The individual property could not be deleted.'); }
        } else flash('error', 'You cannot delete that home.');
        redirect('manage/units.php');
    }
    if ($action === 'save') {
        $errors = []; $isNew = !$id;
        if ($id && !unit_owner_ok($id, $allowed)) { flash('error', 'You cannot edit that home.'); redirect('manage/units.php'); }
        $data = collect_fields($fields, $isNew, $errors);
        if (!$errors) {
            save_row('individual_property', 'indi_property_id', $data, $id ?: null);
            flash('success', $isNew ? 'Home added.' : 'Home updated.');
            redirect('manage/units.php' . (!empty($data['p_id']) ? '?p_id=' . (int)$data['p_id'] : ''));
        }
        foreach ($errors as $er) flash('error', $er);
        $showForm = true; $formId = $id; $formVals = $_POST;
    }
}
if (!$showForm && (isset($_GET['new']) || isset($_GET['edit']))) {
    $showForm = true;
    if (isset($_GET['edit'])) {
        $formId = (int)$_GET['edit'];
        if (!unit_owner_ok($formId, $allowed)) { $showForm = false; $formId = 0; }
        else $formVals = q('SELECT * FROM individual_property WHERE indi_property_id = ?', [$formId])->fetch();
    } elseif (isset($_GET['p_id'])) $formVals = ['p_id' => (int)$_GET['p_id']];
}

$filterP = (int)($_GET['p_id'] ?? 0); $qs = trim($_GET['q'] ?? '');
$rows = [];
if (!$showForm && $allowed) {
    $ids = implode(',', array_map('intval', array_keys($allowed)));
    $where = ["i.p_id IN ($ids)"]; $params = [];
    if ($filterP) { $where[] = 'i.p_id = :p'; $params['p'] = $filterP; }
    if ($qs !== '') { $where[] = '(i.house_number LIKE :q OR p.p_name LIKE :q OR i.status LIKE :q)'; $params['q'] = "%$qs%"; }
    $rows = q('SELECT i.*, p.p_name, (SELECT COUNT(*) FROM property_documents d WHERE d.indi_property_id = i.indi_property_id) docs
               FROM individual_property i JOIN property p ON p.p_id = i.p_id WHERE ' . implode(' AND ', $where) . ' ORDER BY i.indi_property_id DESC', $params)->fetchAll();
}
page_start('Individual units', true);
?>
<div class="page-head row"><h1>Individual units</h1>
  <?php if (!$showForm && $allowed): ?><a class="btn primary" href="<?= url('manage/units.php?new=1' . ($filterP ? '&p_id=' . $filterP : '')) ?>">Add home</a><?php endif; ?></div>

<?php if (!$allowed): ?>
  <div class="empty"><p>Add a property first, then you can list its homes here.</p><a class="btn primary" href="<?= url('manage/properties.php?new=1') ?>">Add property</a></div>
<?php elseif ($showForm): ?>
  <form method="post" class="card form-grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $formId ?>">
    <?php render_fields($fields, $formVals, !$formId); ?>
    <div class="full actions-row"><button class="btn primary" type="submit"><?= $formId ? 'Save changes' : 'Add home' ?></button><a class="btn ghost" href="<?= url('manage/units.php') ?>">Cancel</a></div>
  </form>
<?php else: ?>
  <form class="filters" method="get">
    <select name="p_id"><option value="">All properties</option>
      <?php foreach ($allowed as $pid => $pn): ?><option value="<?= $pid ?>" <?= $filterP === $pid ? 'selected' : '' ?>><?= e($pn) ?></option><?php endforeach; ?></select>
    <input type="text" name="q" value="<?= e($qs) ?>" placeholder="Search home number or status">
    <button class="btn primary" type="submit">Search</button><a class="btn ghost" href="<?= url('manage/units.php') ?>">Clear</a>
  </form>
  <?php if ($rows): ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Home</th><th>Property</th><th>Price</th><th>Layout</th><th>Area</th><th>Furnishing</th><th>Status</th><th>Docs</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><strong><?= e($r['house_number']) ?></strong></td><td><?= e($r['p_name']) ?></td><td><?= inr($r['price']) ?></td>
        <td><?= (int)$r['bedroom'] ?>B · <?= (int)$r['bathrooms'] ?>Ba · <?= (int)$r['hall'] ?>H · <?= (int)$r['kitchens'] ?>K</td>
        <td><?= $r['area_sqft'] ? number_format((float)$r['area_sqft']) : '—' ?></td><td><?= e($r['furnished'] ?: '—') ?></td>
        <td><?= status_badge($r['status']) ?></td>
        <td><a href="<?= url('manage/documents.php?unit=' . (int)$r['indi_property_id']) ?>"><?= (int)$r['docs'] ?></a></td>
        <td class="actions"><a class="btn sm ghost" href="<?= url('manage/units.php?edit=' . (int)$r['indi_property_id']) ?>">Edit</a>
          <?= delete_form((int)$r['indi_property_id'], 'Delete this home and its documents?') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?><div class="empty"><p>No homes found.</p></div><?php endif; ?>
<?php endif;
page_end(true);
