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
<svg class="smart-city-ambience" aria-hidden="true" focusable="false" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice">
  <defs>
    <linearGradient id="city-scan-gradient" x1="0" x2="1" y1="0" y2="0"><stop offset="0" stop-color="#22d3ee" stop-opacity="0"/><stop offset=".48" stop-color="#67e8f9" stop-opacity=".2"/><stop offset=".7" stop-color="#22d3ee" stop-opacity=".46"/><stop offset="1" stop-color="#22d3ee" stop-opacity="0"/></linearGradient>
    <linearGradient id="city-ribbon-gradient" x1="0" x2="1"><stop stop-color="#38bdf8" stop-opacity="0"/><stop offset=".45" stop-color="#22d3ee" stop-opacity=".55"/><stop offset="1" stop-color="#2563eb" stop-opacity="0"/></linearGradient>
    <linearGradient id="city-daylight-gradient" x1="0" x2="1"><stop stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#b9f5ff" stop-opacity=".22"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>
    <linearGradient id="city-grid-gradient" x1="0" x2="0" y1="0" y2="1"><stop stop-color="#38bdf8" stop-opacity="0"/><stop offset="1" stop-color="#38bdf8" stop-opacity=".35"/></linearGradient>
  </defs>
  <g class="city-grid" fill="none" stroke="url(#city-grid-gradient)" stroke-width="1">
    <path d="M0 558H1440M0 620H1440M0 700H1440M0 800H1440M720 550 0 900M720 550 180 900M720 550 360 900M720 550 540 900M720 550 900 900M720 550 1080 900M720 550 1260 900M720 550 1440 900"/>
    <path class="city-grid-wave" d="M0 620H1440" stroke="#22d3ee" stroke-width="3" opacity=".28"/>
  </g>
  <g class="city-outline" fill="none" stroke="#48c8ee" stroke-width="1.3">
    <path d="M104 565V323l84-54 83 54v242M104 367h167M104 414h167M104 461h167M104 508h167M145 320v35m44-35v35m42-35v35m-86 31v35m44-35v35m42-35v35m-86 31v35m44-35v35m42-35v35"/>
    <path d="M1095 560V280l92-62 93 62v280M1095 336h185M1095 392h185M1095 448h185M1141 277v42m46-42v42m47-42v42m-93 32v42m46-42v42m47-42v42m-93 32v42m46-42v42m47-42v42"/>
    <path class="city-mobile-hidden" d="M400 575V390l65-42 67 42v185M400 435h132M400 480h132M400 525h132m-98-133v32m42-32v32m-42 13v32m42-32v32"/>
  </g>
  <g class="city-windows" fill="#70e9ff">
    <rect x="120" y="376" width="10" height="15"/><rect x="150" y="376" width="10" height="15"/><rect x="202" y="376" width="10" height="15"/>
    <rect x="120" y="425" width="10" height="15"/><rect x="178" y="425" width="10" height="15"/><rect x="229" y="425" width="10" height="15"/>
    <rect x="1112" y="348" width="11" height="17"/><rect x="1160" y="348" width="11" height="17"/><rect x="1210" y="348" width="11" height="17"/><rect x="1250" y="348" width="11" height="17"/>
    <rect x="1112" y="405" width="11" height="17"/><rect x="1185" y="405" width="11" height="17"/><rect x="1250" y="405" width="11" height="17"/>
    <rect class="city-mobile-hidden" x="420" y="451" width="9" height="13"/><rect class="city-mobile-hidden" x="464" y="451" width="9" height="13"/>
  </g>
  <g class="city-network" fill="none" stroke="#27c7e8" stroke-width="1.4">
    <path d="m276 345 113-42 125 68m-238 110 124-42 114 42m534-143 107-54 101 63m-212 100 112-55 103 55"/>
    <circle cx="276" cy="345" r="4"/><circle cx="389" cy="303" r="4"/><circle cx="514" cy="371" r="4"/><circle cx="276" cy="481" r="4"/><circle cx="400" cy="439" r="4"/>
    <circle cx="1048" cy="327" r="4"/><circle cx="1155" cy="273" r="4"/><circle cx="1256" cy="336" r="4"/><circle cx="1048" cy="427" r="4"/><circle cx="1160" cy="372" r="4"/>
  </g>
  <g class="city-ribbons" fill="none" stroke="url(#city-ribbon-gradient)" stroke-width="3">
    <path d="M-40 535C220 480 380 575 650 525s460-80 850-6"/><path d="M-30 584c240-50 390 48 650 1s500-72 850-5" stroke-width="1.5" opacity=".75"/>
  </g>
  <g class="city-particles" fill="#5ee7ff"><circle cx="330" cy="251" r="2.4"/><circle cx="690" cy="324" r="1.8"/><circle cx="954" cy="245" r="2.2"/><circle class="city-mobile-hidden" cx="780" cy="442" r="1.8"/></g>
  <g class="city-geometries" fill="none" stroke="#46c8ed" stroke-width="1.2">
    <path d="m730 244 22-12 22 12v26l-22 13-22-13zm0 0 22 13 22-13m-22 13v26"/><path class="city-mobile-hidden" d="m875 382 18-10 18 10v21l-18 11-18-11zm0 0 18 11 18-11m-18 11v21"/>
  </g>
  <g class="city-scan"><rect x="-90" y="0" width="180" height="900" fill="url(#city-scan-gradient)"/></g>
  <rect class="city-daylight" x="-260" y="0" width="300" height="700" fill="url(#city-daylight-gradient)"/>
</svg>
<section class="public-intro cinematic-hero">
  <a class="listing-brand" href="<?= url('index.php') ?>"><img src="<?= asset('images/mydreamhouse-mark.svg') ?>" alt=""><span>MYDREAMHOUSE</span></a>
  <p class="eyebrow">PROPERTY LISTINGS</p>
  <h1>Find a place that feels like home.</h1>
  <p class="muted">Explore societies and the individual homes available in each one.</p>
  <form class="property-discovery" method="get" action="<?= url('properties.php') ?>" data-property-browser>
    <label class="sr-only" for="property-search">Search properties</label>
    <div class="property-search">
      <input id="property-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Search by property name, address, or type" data-filter-search>
      <button class="search-submit" type="submit" aria-label="Search properties" title="Search properties">
        <svg class="search-button-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
        <span class="search-button-spinner" aria-hidden="true"></span>
      </button>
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
