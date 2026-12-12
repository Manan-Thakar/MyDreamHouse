<?php
require __DIR__ . '/includes/bootstrap.php';

$search = trim((string)($_GET['q'] ?? ''));

function property_listing_rows(string $search): array {
    $sql = "SELECT p.*,
        (SELECT MIN(i.price) FROM individual_property i WHERE i.p_id=p.p_id) AS min_price,
        (SELECT COUNT(*) FROM individual_property i WHERE i.p_id=p.p_id) AS home_count,
        (SELECT d.document_id FROM property_documents d JOIN individual_property i ON i.indi_property_id=d.indi_property_id WHERE i.p_id=p.p_id AND d.document_type='Property Image' ORDER BY d.document_id LIMIT 1) AS image_id
        FROM property p";
    $where = []; $params = [];
    if ($search !== '') {
        $where[] = '(p.p_name LIKE ? OR p.address LIKE ? OR p.p_type LIKE ?)';
        $term = '%' . $search . '%';
        array_push($params, $term, $term, $term);
    }
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    return q($sql . ' ORDER BY p.p_id DESC', $params)->fetchAll();
}

$rows = property_listing_rows($search);

if (($_GET['ajax'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['properties' => $rows], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

page_start('Properties', false, 'listings-page');
?>
<section class="public-intro cinematic-hero">
  <a class="listing-brand" href="<?= url('index.php') ?>"><img src="<?= asset('images/mydreamhouse-mark.svg') ?>" alt=""><span>MYDREAMHOUSE</span></a>
  <p class="eyebrow">PROPERTY LISTINGS</p>
  <h1>Find a place that feels like home.</h1>
  <p class="muted">Explore societies and the individual homes available in each one.</p>
  <form class="property-discovery" method="get" action="<?= url('properties.php') ?>" data-property-browser>
    <div class="property-search">
      <label class="sr-only" for="property-search">Search properties</label>
      <input id="property-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Search by property name, address, or type" data-filter-search>
      <button class="btn primary" type="submit">Search</button>
    </div>
  </form>
</section>

<div class="listing-summary" aria-live="polite"><span><strong data-results-count><?= count($rows) ?></strong> <span data-results-label><?= count($rows) === 1 ? 'property found' : 'properties found' ?></span></span><span data-results-context><?= $search !== '' ? 'Matching your search' : 'Updated from MyDreamHouse listings' ?></span></div>
<section class="property-grid<?= count($rows) === 1 ? ' property-grid-single' : '' ?>" data-property-grid aria-label="Properties">
  <?php foreach ($rows as $property): ?>
    <?php $typeStyle = match (strtolower(trim((string)$property['p_type']))) {
      'apartment' => 'type-apartment', 'duplex' => 'type-duplex', 'villa' => 'type-villa',
      'bungalow' => 'type-bungalow', 'row house' => 'type-row-house', 'penthouse' => 'type-penthouse',
      'plot' => 'type-plot', 'commercial' => 'type-commercial', default => 'type-default'
    }; ?>
    <article class="property-card">
      <a class="property-card-image" href="<?= url('property.php?id=' . (int)$property['p_id']) ?>" aria-label="View <?= e($property['p_name'] ?: 'property') ?> details">
        <?php if ($property['image_id']): ?><img src="<?= url('property-image.php?id=' . (int)$property['image_id']) ?>" alt="<?= e($property['p_name']) ?>" loading="lazy">
        <?php else: ?><span class="image-placeholder">Property photo not available</span><?php endif; ?>
      </a>
      <div class="property-card-content">
        <div class="property-card-heading"><div><p class="eyebrow property-type-tag <?= e($typeStyle) ?>"><?= e($property['p_type'] ?: 'Property') ?></p><h2><?= e($property['p_name'] ?: 'Property') ?></h2></div><span class="property-id">#<?= (int)$property['p_id'] ?></span></div>
        <p class="property-address"><?= e($property['address'] ?: 'Address not provided') ?></p>
        <div class="property-card-meta"><span><?= e($property['area_sqft'] ?: '—') ?> sq ft</span><span><?= (int)$property['home_count'] ?> matching home<?= (int)$property['home_count'] === 1 ? '' : 's' ?></span></div>
        <div class="property-card-bottom"><strong><?= $property['min_price'] !== null ? 'From ' . inr($property['min_price']) : 'Price on request' ?></strong><a class="text-link" href="<?= url('property.php?id=' . (int)$property['p_id']) ?>">View details <span aria-hidden="true">→</span></a></div>
      </div>
    </article>
  <?php endforeach; ?>
</section>
<div class="empty" data-property-empty <?= $rows ? 'hidden' : '' ?>><p><?= $search !== '' ? 'No properties match your search. Try another name, address, or property type.' : 'No properties are listed yet.' ?></p><a class="btn ghost" href="<?= url('properties.php') ?>" data-empty-clear <?= $search !== '' ? '' : 'hidden' ?>>Clear search</a></div>
<p class="filter-feedback" data-filter-feedback role="status" hidden>Could not refresh listings. Please try again.</p>
<?php page_end();
