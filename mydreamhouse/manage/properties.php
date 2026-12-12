<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role(['admin', 'builder']);
$role = role(); $uid = (int)user()['id']; $allowed = allowed_properties();
$baseFields = [
    'p_name' => ['label' => 'Property name', 'max' => 100],
    'p_type' => ['label' => 'Type', 'max' => 50],
    'address' => ['label' => 'Address', 'max' => 255, 'full' => true],
    'area_sqft' => ['label' => 'Area (sq ft)', 'type' => 'number'],
];
$builders = $role === 'admin' ? q('SELECT b_id,b_name FROM builder ORDER BY b_name')->fetchAll() : [];
$agencies = q('SELECT ag_id,ag_name FROM agency ORDER BY ag_name')->fetchAll();
$editId = 0; $editing = false; $values = []; $builderSelection=[]; $agencySelection=[];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $action=(string)($_POST['action'] ?? ''); $id=(int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        if (!isset($allowed[$id])) { flash('error','You cannot delete that property.'); redirect('manage/properties.php'); }
        $pdo=db(); $pdo->beginTransaction();
        try {
            $files=q('SELECT d.file_path FROM property_documents d JOIN individual_property i ON i.indi_property_id=d.indi_property_id WHERE i.p_id=?',[$id])->fetchAll();
            q('DELETE FROM property_documents WHERE indi_property_id IN (SELECT indi_property_id FROM individual_property WHERE p_id=?)',[$id]);
            q('DELETE FROM individual_property WHERE p_id=?',[$id]);
            q('DELETE FROM inquiries_about WHERE p_id=?',[$id]);
            q('DELETE FROM deals_with WHERE p_id=?',[$id]);
            q('DELETE FROM constructs WHERE p_id=?',[$id]);
            q('DELETE FROM property WHERE p_id=?',[$id]);
            $pdo->commit();
            foreach($files as $file) remove_upload_path($file['file_path']);
            flash('success','Property and its linked individual properties and documents were deleted.');
        } catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); flash('error','The property could not be deleted.'); }
        redirect('manage/properties.php');
    }
    if ($action === 'save') {
        if ($id && !isset($allowed[$id])) { http_response_code(403); exit('You do not have access to this property.'); }
        $errors=[]; $data=collect_fields($baseFields, !$id, $errors);
        $bids=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['builder_ids'] ?? [])))));
        $aids=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['agency_ids'] ?? [])))));
        if ($role === 'admin' || $role === 'builder') {
            $knownA=array_map('intval',array_column($agencies,'ag_id'));
            if (array_diff($aids,$knownA)) $errors[]='Choose only existing agencies.';
            if ($role === 'admin') {
                $knownB=array_map('intval',array_column($builders,'b_id'));
                if (array_diff($bids,$knownB)) $errors[]='Choose only existing builders.';
            }
        }
        if (!$errors) {
            $pdo=db(); $pdo->beginTransaction();
            try {
                $pid=save_row('property','p_id',$data,$id ?: null);
                if ($role === 'admin') {
                    q('DELETE FROM constructs WHERE p_id=?',[$pid]); q('DELETE FROM deals_with WHERE p_id=?',[$pid]);
                    foreach($bids as $bid) q('INSERT INTO constructs (b_id,p_id) VALUES (?,?)',[$bid,$pid]);
                    foreach($aids as $aid) q('INSERT INTO deals_with (ag_id,p_id) VALUES (?,?)',[$aid,$pid]);
                } else {
                    if (!$id) q('INSERT INTO constructs (b_id,p_id) VALUES (?,?)',[$uid,$pid]);
                    q('DELETE FROM deals_with WHERE p_id=?',[$pid]);
                    foreach($aids as $aid) q('INSERT INTO deals_with (ag_id,p_id) VALUES (?,?)',[$aid,$pid]);
                }
                $pdo->commit(); flash('success',$id ? 'Property updated.' : 'Property created.'); redirect('manage/properties.php');
            } catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); $errors[]='Could not save the property and its relationship records.'; }
        }
        foreach($errors as $error) flash('error',$error);
        $editing=true; $editId=$id; $values=$_POST; $builderSelection=$bids; $agencySelection=$aids;
    }
}
if (!$editing && (isset($_GET['new']) || isset($_GET['edit']))) {
    $editing=true; $editId=(int)($_GET['edit'] ?? 0);
    if ($editId) {
        if (!isset($allowed[$editId])) { http_response_code(403); exit('You do not have access to this property.'); }
        $values=q('SELECT * FROM property WHERE p_id=?',[$editId])->fetch() ?: [];
        $builderSelection=array_map('intval',q('SELECT b_id FROM constructs WHERE p_id=?',[$editId])->fetchAll(PDO::FETCH_COLUMN));
        $agencySelection=array_map('intval',q('SELECT ag_id FROM deals_with WHERE p_id=?',[$editId])->fetchAll(PDO::FETCH_COLUMN));
    }
}
$rows=[];
if (!$editing) {
    if ($role==='admin') $rows=q('SELECT p.*, (SELECT GROUP_CONCAT(b.b_name SEPARATOR ", ") FROM constructs c JOIN builder b ON b.b_id=c.b_id WHERE c.p_id=p.p_id) builder_names, (SELECT GROUP_CONCAT(a.ag_name SEPARATOR ", ") FROM deals_with d JOIN agency a ON a.ag_id=d.ag_id WHERE d.p_id=p.p_id) agency_names FROM property p ORDER BY p.p_id DESC')->fetchAll();
    elseif ($allowed) { $marks=implode(',',array_fill(0,count($allowed),'?')); $rows=q("SELECT p.* FROM property p WHERE p.p_id IN ($marks) ORDER BY p.p_id DESC",array_keys($allowed))->fetchAll(); }
}
page_start('Properties',true);
?>
<div class="page-head row"><div><p class="eyebrow"><?= e(ROLES[$role]['label']) ?> process</p><h1>Property details</h1></div><?php if(!$editing): ?><a class="btn primary" href="<?= url('manage/properties.php?new=1') ?>">Create property</a><?php endif; ?></div>
<?php if($editing): ?>
<form method="post" class="card form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $editId ?>">
<?php render_fields($baseFields,$values,!$editId); ?>
<?php if($role==='admin'): ?>
<div class="field"><label for="builder_ids">Builders</label><select id="builder_ids" name="builder_ids[]" multiple size="<?= max(3,min(7,count($builders))) ?>"><?php foreach($builders as $b): ?><option value="<?= (int)$b['b_id'] ?>" <?= in_array((int)$b['b_id'],$builderSelection,true)?'selected':'' ?>><?= e($b['b_name']) ?></option><?php endforeach; ?></select></div>
<?php endif; ?>
<div class="field full"><span class="field-label">Agencies linked to this property</span>
  <?php if ($agencies): ?><div class="agency-choice-list"><?php foreach($agencies as $a): ?><label class="agency-choice"><input type="checkbox" name="agency_ids[]" value="<?= (int)$a['ag_id'] ?>" <?= in_array((int)$a['ag_id'],$agencySelection,true)?'checked':'' ?>><span><?= e($a['ag_name']) ?></span></label><?php endforeach; ?></div><small class="muted">Choose every agency customers may contact about this property.</small>
  <?php else: ?><p class="notice agency-choice-empty">No agency accounts are registered yet. Register an Agency account, then return here to link it to this property.</p><?php endif; ?>
</div>
<div class="full actions-row"><button class="btn primary">Save property</button><a class="btn ghost" href="<?= url('manage/properties.php') ?>">Cancel</a></div></form>
<?php elseif($rows): ?>
<div class="table-wrap"><table class="table"><thead><tr><th>ID</th><th>Name</th><th>Type</th><th>Address</th><th>Area</th><?php if($role==='admin'): ?><th>Builders</th><th>Agencies</th><?php endif; ?><th></th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><?= (int)$r['p_id'] ?></td><td><?= e($r['p_name']) ?></td><td><?= e($r['p_type']) ?></td><td><?= e($r['address']) ?></td><td><?= e($r['area_sqft']) ?></td><?php if($role==='admin'): ?><td><?= e($r['builder_names'] ?: '—') ?></td><td><?= e($r['agency_names'] ?: '—') ?></td><?php endif; ?><td class="actions"><a class="btn sm ghost" href="<?= url('manage/units.php?p_id='.(int)$r['p_id']) ?>">Individual properties</a><a class="btn sm ghost" href="<?= url('manage/photos.php?p_id='.(int)$r['p_id']) ?>">Photos</a><a class="btn sm ghost" href="<?= url('manage/properties.php?edit='.(int)$r['p_id']) ?>">Edit</a><?= delete_form((int)$r['p_id'],'Delete this property and dependent records?') ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php else: ?><div class="empty"><p>No properties are recorded.</p></div><?php endif; ?>
<?php page_end(true);
