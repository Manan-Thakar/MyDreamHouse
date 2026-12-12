<?php
require __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'customer', 'agency']);
$role = role();
$uid = (int)user()['id'];
$pdo = db();

function inquiry_visible(int $id, string $role, int $uid): bool {
    if ($role === 'admin') return (bool)q('SELECT 1 FROM inquiry WHERE i_id = ?', [$id])->fetchColumn();
    if ($role === 'customer') return (bool)q('SELECT 1 FROM inquiry WHERE i_id = ? AND c_id = ?', [$id, $uid])->fetchColumn();
    return (bool)q('SELECT 1 FROM inquiries_about ia JOIN deals_with dw ON dw.p_id = ia.p_id WHERE ia.i_id = ? AND dw.ag_id = ? LIMIT 1', [$id, $uid])->fetchColumn();
}

function inquiry_property_options(string $role, int $uid): array {
    if ($role === 'agency') {
        $rows = q('SELECT p.p_id, p.p_name FROM property p JOIN deals_with d ON d.p_id=p.p_id WHERE d.ag_id=? ORDER BY p.p_name', [$uid])->fetchAll();
    } else {
        $rows = q('SELECT p_id, p_name FROM property ORDER BY p_name')->fetchAll();
    }
    $out = [];
    foreach ($rows as $r) $out[(int)$r['p_id']] = $r['p_name'];
    return $out;
}

$properties = inquiry_property_options($role, $uid);
$customers = $role === 'customer' ? [] : q('SELECT c_id, c_name, c_email FROM customer ORDER BY c_name')->fetchAll();
$editing = false; $editId = 0; $values = []; $selectedProperties = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $hasVisible = $id > 0 && inquiry_visible($id, $role, $uid);
    if ($action === 'delete') {
        if (in_array($role, ['admin','customer','agency'], true) && $hasVisible) {
            $pdo->beginTransaction();
            try {
                $pdo->prepare('DELETE FROM inquiries_about WHERE i_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM inquiry WHERE i_id = ?')->execute([$id]);
                $pdo->commit(); flash('success', 'Inquiry deleted.');
            } catch (Throwable $e) { $pdo->rollBack(); flash('error', 'The inquiry could not be deleted.'); }
        } else flash('error', 'You cannot delete that inquiry.');
        redirect('inquiries.php');
    }
    if ($action === 'save') {
        if ($id && !$hasVisible) { flash('error', 'You cannot change that inquiry.'); redirect('inquiries.php'); }
        if ($role === 'customer') $customerId = $uid;
        elseif ($role === 'agency' && $id) $customerId = (int)q('SELECT c_id FROM inquiry WHERE i_id=?',[$id])->fetchColumn();
        else $customerId = (int)($_POST['c_id'] ?? 0);
        $chosen = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['p_ids'] ?? [])))));
        $errors = [];
        if ($role !== 'customer' && !q('SELECT 1 FROM customer WHERE c_id = ?', [$customerId])->fetchColumn()) $errors[] = 'Choose a valid customer.';
        if (!$chosen) $errors[] = 'Select at least one property.';
        foreach ($chosen as $pid) if (!isset($properties[$pid])) $errors[] = 'Choose only properties available to your role.';
        $status = $role === 'customer' ? 'Pending' : (string)($_POST['i_status'] ?? 'Pending');
        $wasUpdate = $id > 0;
        if (!in_array($status, INQUIRY_STATUS, true)) $errors[] = 'Choose a documented inquiry status.';
        $date = $role === 'admin' ? (string)($_POST['i_date'] ?? date('Y-m-d')) : date('Y-m-d');
        $dateObj = DateTime::createFromFormat('Y-m-d', $date);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $date) $errors[] = 'Enter a valid inquiry date.';

        if (!$errors) {
            $pdo->beginTransaction();
            try {
                if (!$id) {
                    q('INSERT INTO inquiry (i_status, i_date, c_id) VALUES (?, ?, ?)', [$status, $date, $customerId]);
                    $id = (int)$pdo->lastInsertId();
                    foreach ($chosen as $pid) q('INSERT INTO inquiries_about (i_id, p_id) VALUES (?, ?)', [$id, $pid]);
                } else {
                    if ($role === 'admin') {
                        q('UPDATE inquiry SET i_status=?, i_date=?, c_id=? WHERE i_id=?', [$status, $date, $customerId, $id]);
                        q('DELETE FROM inquiries_about WHERE i_id=?', [$id]);
                    } elseif ($role === 'agency') {
                        q('UPDATE inquiry SET i_status=? WHERE i_id=?', [$status, $id]);
                        $ownedIds = array_keys($properties);
                        if ($ownedIds) {
                            $marks = implode(',', array_fill(0, count($ownedIds), '?'));
                            q("DELETE FROM inquiries_about WHERE i_id=? AND p_id IN ($marks)", array_merge([$id], $ownedIds));
                        }
                    } else {
                        // Customers can maintain the property links on their own inquiries.
                        q('DELETE FROM inquiries_about WHERE i_id=?', [$id]);
                    }
                    foreach ($chosen as $pid) q('INSERT INTO inquiries_about (i_id, p_id) VALUES (?, ?)', [$id, $pid]);
                }
                $pdo->commit();
                flash('success', $role === 'customer' && !$wasUpdate ? 'Your inquiry has been sent successfully.' : ($wasUpdate ? 'Inquiry updated.' : 'Inquiry saved.'));
                redirect('inquiries.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = 'The inquiry could not be saved. Check its linked customer and properties.';
            }
        }
        foreach ($errors as $error) flash('error', $error);
        $editing = true; $editId = (int)($_POST['id'] ?? 0);
        $values = $_POST; $selectedProperties = $chosen;
    }
}

if (!$editing && (isset($_GET['new']) || isset($_GET['edit']))) {
    $editing = true; $editId = (int)($_GET['edit'] ?? 0);
    if ($editId) {
        if (!inquiry_visible($editId, $role, $uid)) { http_response_code(403); exit('You do not have access to this inquiry.'); }
        $values = q('SELECT * FROM inquiry WHERE i_id=?', [$editId])->fetch() ?: [];
        if ($role === 'agency') {
            $selectedProperties = q('SELECT p_id FROM inquiries_about WHERE i_id=? AND p_id IN (SELECT p_id FROM deals_with WHERE ag_id=?)', [$editId, $uid])->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $selectedProperties = q('SELECT p_id FROM inquiries_about WHERE i_id=?', [$editId])->fetchAll(PDO::FETCH_COLUMN);
        }
    } else {
        $values = ['i_date' => date('Y-m-d'), 'i_status' => 'Pending'];
        if ($role === 'customer') $values['c_id'] = $uid;
        $requestedProperty = (int)($_GET['p_id'] ?? 0);
        if ($role === 'customer' && isset($properties[$requestedProperty])) $selectedProperties = [$requestedProperty];
    }
}

if ($editing) {
    $customerOptions = [];
    foreach ($customers as $c) $customerOptions[$c['c_id']] = $c['c_name'] . ' · ' . $c['c_email'];
    $fields = [];
    if ($role === 'admin' || ($role === 'agency' && !$editId)) $fields['c_id'] = ['label' => 'Customer', 'type' => 'select', 'required' => true, 'options' => $customerOptions];
    if ($role === 'admin') $fields['i_date'] = ['label' => 'Inquiry date', 'type' => 'date', 'required' => true];
    if ($role !== 'customer') $fields['i_status'] = ['label' => 'Status', 'type' => 'select', 'required' => true, 'options' => INQUIRY_STATUS];
}

$leadSearch = $role === 'agency' ? trim((string)($_GET['q'] ?? '')) : '';
$sql = 'SELECT i.i_id,i.i_date,i.i_status,i.c_id,c.c_name,c.c_email,c.c_contact_no';
$sql .= $role === 'agency'
    ? ', GROUP_CONCAT(DISTINCT CASE WHEN scope.ag_id IS NOT NULL THEN p.p_name END ORDER BY p.p_name SEPARATOR ", ") properties'
    : ', GROUP_CONCAT(DISTINCT p.p_name ORDER BY p.p_name SEPARATOR ", ") properties';
$sql .= ' FROM inquiry i JOIN customer c ON c.c_id=i.c_id LEFT JOIN inquiries_about ia ON ia.i_id=i.i_id LEFT JOIN property p ON p.p_id=ia.p_id';
$where=[]; $params=[];
if ($role === 'agency') { $sql .= ' LEFT JOIN deals_with scope ON scope.p_id=ia.p_id AND scope.ag_id=?'; $params[]=$uid; }
if ($role === 'customer') { $where[]='i.c_id=?'; $params[]=$uid; }
if ($role === 'agency') { $where[]='EXISTS (SELECT 1 FROM inquiries_about ax JOIN deals_with dx ON dx.p_id=ax.p_id WHERE ax.i_id=i.i_id AND dx.ag_id=?)'; $params[]=$uid; }
if ($role === 'agency' && $leadSearch !== '') {
    $where[]='(c.c_name LIKE ? OR c.c_contact_no LIKE ? OR EXISTS (SELECT 1 FROM inquiries_about search_ia JOIN property search_p ON search_p.p_id=search_ia.p_id WHERE search_ia.i_id=i.i_id AND search_p.p_name LIKE ?))';
    $term='%'.$leadSearch.'%'; array_push($params,$term,$term,$term);
}
$rows = q($sql . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' GROUP BY i.i_id,i.i_date,i.i_status,i.c_id,c.c_name,c.c_email,c.c_contact_no ORDER BY i.i_id DESC', $params)->fetchAll();

page_start('Inquiries', true);
?>
<div class="page-head row"><div><p class="eyebrow"><?= e(ROLES[$role]['label']) ?> process</p><h1><?= $role === 'customer' ? 'My inquiries' : 'Inquiry details' ?></h1></div>
<?php if (!$editing): ?><a class="btn primary" href="<?= url('inquiries.php?new=1') ?>">Create inquiry</a><?php endif; ?></div>
<?php if ($role === 'agency' && !$editing): ?><form class="filters agency-lead-search" method="get"><label class="sr-only" for="lead-search">Search customers or properties</label><input id="lead-search" type="search" name="q" value="<?= e($leadSearch) ?>" placeholder="Search inquiry customers or properties"><button class="btn primary" type="submit">Search</button><?php if ($leadSearch !== ''): ?><a class="btn ghost" href="<?= url('inquiries.php') ?>">Clear</a><?php endif; ?></form><p class="muted small">This list includes customers who sent inquiries about properties linked to your agency.</p><?php endif; ?>
<?php if ($editing): ?>
<form method="post" class="card form-grid">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $editId ?>">
  <?php if ($role === 'agency' && $editId): $lead = q('SELECT c_name,c_contact_no FROM customer WHERE c_id=?',[(int)$values['c_id']])->fetch(); ?><div class="field full"><label>Customer</label><span><?= e($lead['c_name'] ?? '') ?> · <?= e($lead['c_contact_no'] ?? 'No phone number provided') ?><?php if (!empty($lead['c_contact_no'])): $customerTel=preg_replace('/[^0-9+]/','',(string)$lead['c_contact_no']); ?> · <a href="tel:<?= e($customerTel) ?>">Call customer</a><?php endif; ?></span></div><?php endif; ?>
  <?php render_fields($fields, $values, !$editId); ?>
  <?php if ($role === 'customer' && $editId === 0 && count($selectedProperties) === 1): $chosenPropertyId=(int)$selectedProperties[0]; ?><input type="hidden" name="p_ids[]" value="<?= $chosenPropertyId ?>"><div class="field full"><label>Property enquiry</label><strong><?= e($properties[$chosenPropertyId] ?? 'Selected property') ?></strong><small class="muted">Your inquiry will be sent to the agency or agencies linked to this property.</small></div><?php else: ?><div class="field full"><label for="p_ids">Properties</label><select id="p_ids" name="p_ids[]" multiple required size="<?= max(3, min(8, count($properties))) ?>">
    <?php foreach ($properties as $pid => $pname): ?><option value="<?= (int)$pid ?>" <?= in_array((int)$pid, array_map('intval', $selectedProperties), true) ? 'selected' : '' ?>>#<?= (int)$pid ?> · <?= e($pname) ?></option><?php endforeach; ?>
  </select><small class="muted">Select one or more properties for this inquiry.</small></div><?php endif; ?>
  <div class="full actions-row"><button class="btn primary" type="submit">Save inquiry</button><a class="btn ghost" href="<?= url('inquiries.php') ?>">Cancel</a></div>
</form>
<?php elseif ($rows): ?>
<div class="table-wrap"><table class="table"><thead><tr><th>ID</th><th>Date</th><?php if ($role !== 'customer'): ?><th>Customer</th><?php endif; ?><?php if ($role === 'agency'): ?><th>Contact</th><?php endif; ?><th>Properties</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= (int)$r['i_id'] ?></td><td><?= e($r['i_date']) ?></td><?php if ($role !== 'customer'): ?><td><?= e($r['c_name']) ?><?php if ($role === 'agency'): ?><div class="inquiry-customer-email"><?= $r['c_email'] ? e($r['c_email']) : 'Email not provided' ?></div><?php endif; ?></td><?php endif; ?><?php if ($role === 'agency'): ?><td><div class="inquiry-contact-actions"><?php if (!empty($r['c_contact_no'])): $customerTel=preg_replace('/[^0-9+]/','',(string)$r['c_contact_no']); $phoneDigits=preg_replace('/\D+/', '', (string)$r['c_contact_no']); $whatsappPhone=''; if (strlen($phoneDigits) === 10) $whatsappPhone='91'.$phoneDigits; elseif (strlen($phoneDigits) >= 11 && strlen($phoneDigits) <= 15 && !str_starts_with($phoneDigits, '0')) $whatsappPhone=$phoneDigits; ?><span class="inquiry-phone"><?= e($r['c_contact_no']) ?></span><a class="btn sm ghost" href="tel:<?= e($customerTel) ?>">Call</a><?php if ($whatsappPhone !== ''): ?><a class="btn sm ghost" href="https://wa.me/<?= e($whatsappPhone) ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a><?php endif; ?><?php else: ?><span>Phone not provided</span><?php endif; ?><?php if (!empty($r['c_email'])): ?><a class="btn sm ghost" href="mailto:<?= e($r['c_email']) ?>">Email</a><?php endif; ?></div></td><?php endif; ?><td><?= e($r['properties'] ?: '—') ?></td><td><?= status_badge($r['i_status']) ?></td><td class="actions"><a class="btn sm ghost" href="<?= url('inquiries.php?edit=' . (int)$r['i_id']) ?>">View / Edit</a><?= delete_form((int)$r['i_id'], 'Delete this inquiry?') ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php else: ?><div class="empty"><p>No inquiries are recorded.</p><?php if ($role !== 'agency'): ?><a class="btn primary" href="<?= url('inquiries.php?new=1') ?>">Create inquiry</a><?php endif; ?></div><?php endif; ?>
<?php page_end(true);
