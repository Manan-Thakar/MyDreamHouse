<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$role = role();
$processes = sidebar_menu($role);
$uid = (int)user()['id'];
$stats = [];
if ($role === 'admin') {
    foreach ([['Customers','customer','blue'],['Builders','builder','cyan'],['Agencies','agency','violet'],['Societies','property','blue'],['Individual homes','individual_property','cyan'],['Inquiries','inquiry','violet']] as [$label,$table,$tone]) {
        $stats[] = ['label'=>$label,'value'=>(int)q("SELECT COUNT(*) FROM `$table`")->fetchColumn(),'tone'=>$tone];
    }
} elseif ($role === 'customer') {
    $stats = [
        ['label'=>'My inquiries','value'=>(int)q('SELECT COUNT(*) FROM inquiry WHERE c_id=?',[$uid])->fetchColumn(),'tone'=>'blue'],
        ['label'=>'Pending','value'=>(int)q("SELECT COUNT(*) FROM inquiry WHERE c_id=? AND i_status='Pending'",[$uid])->fetchColumn(),'tone'=>'cyan'],
        ['label'=>'Resolved','value'=>(int)q("SELECT COUNT(*) FROM inquiry WHERE c_id=? AND i_status='Resolved'",[$uid])->fetchColumn(),'tone'=>'violet'],
    ];
} elseif ($role === 'builder') {
    $stats = [
        ['label'=>'Linked societies','value'=>(int)q('SELECT COUNT(*) FROM constructs WHERE b_id=?',[$uid])->fetchColumn(),'tone'=>'blue'],
        ['label'=>'Individual homes','value'=>(int)q('SELECT COUNT(*) FROM individual_property i JOIN constructs c ON c.p_id=i.p_id WHERE c.b_id=?',[$uid])->fetchColumn(),'tone'=>'cyan'],
        ['label'=>'Available homes','value'=>(int)q("SELECT COUNT(*) FROM individual_property i JOIN constructs c ON c.p_id=i.p_id WHERE c.b_id=? AND i.status='Available'",[$uid])->fetchColumn(),'tone'=>'violet'],
    ];
} elseif ($role === 'agency') {
    $stats = [
        ['label'=>'Linked societies','value'=>(int)q('SELECT COUNT(*) FROM deals_with WHERE ag_id=?',[$uid])->fetchColumn(),'tone'=>'blue'],
        ['label'=>'Relevant inquiries','value'=>(int)q('SELECT COUNT(DISTINCT i.i_id) FROM inquiry i JOIN inquiries_about ia ON ia.i_id=i.i_id JOIN deals_with d ON d.p_id=ia.p_id WHERE d.ag_id=?',[$uid])->fetchColumn(),'tone'=>'cyan'],
        ['label'=>'Pending inquiries','value'=>(int)q("SELECT COUNT(DISTINCT i.i_id) FROM inquiry i JOIN inquiries_about ia ON ia.i_id=i.i_id JOIN deals_with d ON d.p_id=ia.p_id WHERE d.ag_id=? AND i.i_status='Pending'",[$uid])->fetchColumn(),'tone'=>'violet'],
        ['label'=>'Resolved inquiries','value'=>(int)q("SELECT COUNT(DISTINCT i.i_id) FROM inquiry i JOIN inquiries_about ia ON ia.i_id=i.i_id JOIN deals_with d ON d.p_id=ia.p_id WHERE d.ag_id=? AND i.i_status='Resolved'",[$uid])->fetchColumn(),'tone'=>'cyan'],
    ];
}
page_start('Documented processes', true);
?>
<div class="page-head"><p class="eyebrow"><?= e(ROLES[$role]['label']) ?></p><h1><?= e(user()['name']) ?></h1><p class="muted">Choose one of the processes assigned to your role.</p></div>
<?php if ($stats): ?><section class="stats-grid" aria-label="Your dashboard summary">
  <?php foreach ($stats as $stat): ?><article class="stat-card stat-<?= e($stat['tone']) ?>"><span><?= e($stat['label']) ?></span><strong><?= (int)$stat['value'] ?></strong></article><?php endforeach; ?>
</section><?php endif; ?>
<div class="process-grid">
<?php foreach ($processes as $path => [$label, $number]): if ($path === 'dashboard.php') continue; ?>
  <a class="process-card" href="<?= url($path) ?>"><span class="process-number"><?= e($number) ?></span><strong><?= e($label) ?></strong><span class="process-arrow" aria-hidden="true">→</span></a>
<?php endforeach; ?>
</div>
<?php page_end(true);
