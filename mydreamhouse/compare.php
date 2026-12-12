<?php
require __DIR__ . '/includes/bootstrap.php';

$rawIds = substr((string)($_GET['ids'] ?? ''), 0, 200);
$requestedIds = array_values(array_unique(array_filter(array_map('intval', explode(',', $rawIds)), static fn($id) => $id > 0)));
$requestedIds = array_slice($requestedIds, 0, 3);
$rows = [];
if ($requestedIds) {
    $marks = implode(',', array_fill(0, count($requestedIds), '?'));
    $found = q("SELECT i.*,p.p_name,p.p_type,p.address,p.p_id,
        (SELECT d.document_id FROM property_documents d JOIN individual_property image_unit ON image_unit.indi_property_id=d.indi_property_id WHERE image_unit.p_id=p.p_id AND d.document_type='Property Image' ORDER BY d.document_id LIMIT 1) AS image_id
        FROM individual_property i JOIN property p ON p.p_id=i.p_id WHERE i.indi_property_id IN ($marks)", $requestedIds)->fetchAll();
    $byId = [];
    foreach ($found as $row) $byId[(int)$row['indi_property_id']] = $row;
    foreach ($requestedIds as $id) if (isset($byId[$id])) $rows[] = $byId[$id];
    $requestedIds = array_map(static fn($row) => (int)$row['indi_property_id'], $rows);
}
$comparisonFields = [
    'Property type' => array_map(static fn($row) => $row['p_type'] ?: '—', $rows),
    'Society' => array_map(static fn($row) => $row['p_name'] ?: '—', $rows),
    'Address' => array_map(static fn($row) => $row['address'] ?: '—', $rows),
    'Price' => array_map(static fn($row) => $row['price'] !== null ? inr($row['price']) : 'Price on request', $rows),
    'Bedrooms' => array_map(static fn($row) => $row['bedroom'] ?? '—', $rows),
    'Hall' => array_map(static fn($row) => $row['hall'] ?? '—', $rows),
    'Bathrooms' => array_map(static fn($row) => $row['bathrooms'] ?? '—', $rows),
    'Kitchens' => array_map(static fn($row) => $row['kitchens'] ?? '—', $rows),
    'Area' => array_map(static fn($row) => $row['area_sqft'] !== null ? number_format((float)$row['area_sqft'], 2) . ' sq ft' : '—', $rows),
    'Furnishing' => array_map(static fn($row) => $row['furnished'] ?: '—', $rows),
    'Status' => array_map(static fn($row) => $row['status'] ?: '—', $rows),
];

page_start('Compare homes');
?>
<div class="page-head row compare-page-head">
  <div><p class="eyebrow">MYDREAMHOUSE · HOME COMPARISON</p><h1>Compare homes</h1><p class="muted">Review the details side by side to help you choose.</p></div>
  <?php if ($rows): ?><button class="btn ghost" type="button" data-compare-clear>Clear comparison</button><?php endif; ?>
</div>
<section class="compare-content" data-compare-page data-compare-ids="<?= e(implode(',', $requestedIds)) ?>">
  <?php if ($rows): ?>
  <?php if (count($rows) < 2): ?><div class="notice compare-tip">Add at least one more home to compare. You can select homes from any property details page.</div><?php endif; ?>
  <div class="compare-table-wrap" role="region" aria-label="Home comparison table" tabindex="0">
    <table class="compare-table">
      <thead><tr><th scope="col">Home details</th>
        <?php foreach ($rows as $row): ?><th scope="col"><div class="compare-home-head">
          <?php if ($row['image_id']): ?><img src="<?= url('property-image.php?id=' . (int)$row['image_id']) ?>" alt="<?= e($row['p_name']) ?>" loading="lazy"><?php else: ?><div class="compare-image-placeholder">No photo</div><?php endif; ?>
          <span class="compare-society"><?= e($row['p_name'] ?: 'Property') ?></span>
          <strong><?= e($row['house_number'] ?: 'Individual home') ?></strong>
          <a class="text-link" href="<?= url('property.php?id=' . (int)$row['p_id']) ?>">View property</a>
          <button class="compare-remove" type="button" data-compare-remove="<?= (int)$row['indi_property_id'] ?>">Remove</button>
        </div></th><?php endforeach; ?>
      </tr></thead>
      <tbody><?php foreach ($comparisonFields as $field => $values): ?><tr><th scope="row"><?= e($field) ?></th><?php foreach ($values as $index => $value): ?><td><?= $field === 'Status' ? status_badge((string)$value) : e($value) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
    </table>
  </div>
  <?php else: ?>
  <div class="empty"><p>Select homes from a property details page to compare their prices, sizes, rooms, furnishing, and status.</p><a class="btn primary" href="<?= url('properties.php') ?>">Browse properties</a></div>
  <?php endif; ?>
</section>
<?php page_end();
