<?php
require __DIR__ . '/includes/bootstrap.php';
$propertyId = (int)($_GET['id'] ?? 0);
$property = $propertyId > 0 ? q('SELECT * FROM property WHERE p_id=?', [$propertyId])->fetch() : false;
if (!$property) { http_response_code(404); page_start('Property not found'); ?><div class="empty"><h1>Property not found</h1><a class="btn primary" href="<?= url('properties.php') ?>">Browse properties</a></div><?php page_end(); exit; }

$units = q('SELECT * FROM individual_property WHERE p_id=? ORDER BY indi_property_id', [$propertyId])->fetchAll();
$photos = q("SELECT d.document_id,d.document_name FROM property_documents d JOIN individual_property i ON i.indi_property_id=d.indi_property_id WHERE i.p_id=? AND d.document_type='Property Image' ORDER BY d.document_id LIMIT 30", [$propertyId])->fetchAll();
$brochure=q("SELECT d.document_id,d.document_name,d.description FROM property_documents d JOIN individual_property i ON i.indi_property_id=d.indi_property_id WHERE i.p_id=? AND d.document_type='Project Brochure' ORDER BY d.document_id DESC LIMIT 1",[$propertyId])->fetch();
$videoId = youtube_video_id($property['p_video_url'] ?? null);
$builders = q('SELECT b.b_id,b.b_name,b.b_description,b.b_email,b.b_address,b.b_contactno FROM builder b JOIN constructs c ON c.b_id=b.b_id WHERE c.p_id=? ORDER BY b.b_name,b.b_id', [$propertyId])->fetchAll();
$agencies = q('SELECT a.ag_id,a.ag_name,a.ag_contact_no FROM agency a JOIN deals_with d ON d.ag_id=a.ag_id WHERE d.p_id=? ORDER BY a.ag_name', [$propertyId])->fetchAll();
$prices = array_values(array_filter(array_map(static fn($unit) => $unit['price'] === null ? null : (float)$unit['price'], $units), static fn($price) => $price !== null));
$priceRange = $prices ? (min($prices) === max($prices) ? inr(min($prices)) : inr(min($prices)) . ' – ' . inr(max($prices))) : 'Price on request';
$availableUnits = array_values(array_filter($units, static fn($unit) => strcasecmp((string)($unit['status'] ?? ''), 'Available') === 0));
$availableAreas = array_values(array_filter(array_map(static fn($unit) => $unit['area_sqft'] === null ? null : (float)$unit['area_sqft'], $availableUnits), static fn($area) => $area !== null));
$availableArea = $availableAreas ? (min($availableAreas) === max($availableAreas) ? number_format(min($availableAreas), 0) : number_format(min($availableAreas), 0) . '–' . number_format(max($availableAreas), 0)) . ' sq ft' : 'Not specified';
$bedroomConfigs = array_values(array_unique(array_filter(array_map(static fn($unit) => trim((string)($unit['bedroom'] ?? '')), $units))));
$configuration = $bedroomConfigs ? implode(', ', array_map(static fn($bedrooms) => $bedrooms . ' bedroom', $bedroomConfigs)) : ($property['p_type'] ?: 'Property');
$next = 'inquiries.php?new=1&p_id=' . $propertyId;
page_start((string)($property['p_name'] ?: 'Property details'), false, 'property-page');
?>
<section class="property-overview" id="overview" aria-label="Property overview">
  <header class="property-frame-head">
    <div class="property-title-block">
      <a class="back-link" href="<?= url('properties.php') ?>">← All properties</a>
      <h1><?= e($property['p_name'] ?: 'Property') ?></h1>
      <div class="property-meta-line">
        <span><?= e($property['address'] ?: 'Address not provided') ?></span>
        <span class="property-meta-separator" aria-hidden="true">·</span>
        <span>By <?= e(implode(', ', array_filter(array_column($builders, 'b_name'))) ?: 'Builder not specified') ?></span>
      </div>
    </div>
    <div class="property-action-area">
      <div class="property-detail-actions">
        <button class="property-action-btn" type="button" data-share-property aria-label="Share this property" title="Share this property">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><path d="m8.7 10.6 6.6-4.2M8.7 13.4l6.6 4.2"></path></svg><span class="sr-only">Share</span>
        </button>
        <button class="property-action-btn favourite-btn" type="button" data-favourite-property data-property-id="<?= (int)$property['p_id'] ?>" aria-label="Add to favourites" aria-pressed="false" title="Add to favourites">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 8.8c0 5.1-8.8 10.2-8.8 10.2S3.2 13.9 3.2 8.8A4.8 4.8 0 0 1 12 6.1a4.8 4.8 0 0 1 8.8 2.7Z"></path></svg><span class="sr-only" data-favourite-label>Add to favourites</span>
        </button>
      </div>
      <span class="property-action-feedback" data-property-action-feedback role="status" aria-live="polite"></span>
    </div>
  </header>
  <div class="property-gallery-column">
    <?php if ($photos || $videoId): ?>
    <div class="gallery-shell" data-gallery-shell>
      <div class="gallery-controls"><span class="muted small"><?= count($photos) ?> photos<?= $videoId ? ' · video' : '' ?></span><?php if ($photos): ?><button class="gallery-view-all" type="button" data-gallery-open>View all photos</button><?php endif; ?></div>
      <section class="gallery" data-gallery-track aria-label="Property photos and video"><div class="gallery-page property-gallery-mosaic">
        <?php if ($videoId): ?><a class="gallery-video-card" href="https://www.youtube.com/watch?v=<?= e($videoId) ?>" target="_blank" rel="noopener noreferrer" data-gallery-video data-video-src="https://www.youtube-nocookie.com/embed/<?= e($videoId) ?>" aria-label="Play the property video"><img src="https://img.youtube.com/vi/<?= e($videoId) ?>/hqdefault.jpg" alt="<?= e($property['p_name']) ?> video thumbnail"><span class="gallery-video-play" aria-hidden="true">▶</span><span class="gallery-video-label">PROPERTY VIDEO</span></a><?php endif; ?>
        <?php foreach ($photos as $photoIndex=>$photo): ?><a class="gallery-image<?= ($photoIndex + ($videoId ? 1 : 0))>3?' gallery-extra':'' ?>" href="<?= url('property-image.php?id='.(int)$photo['document_id']) ?>" data-gallery-photo data-gallery-index="<?= (int)$photoIndex ?>"><img src="<?= url('property-image.php?id='.(int)$photo['document_id']) ?>" alt="<?= e($photo['document_name']?:$property['p_name']) ?>" loading="<?= $photoIndex<3?'eager':'lazy' ?>"></a><?php endforeach; ?>
      </div></section>
    </div>
    <?php else: ?><div class="gallery-empty property-gallery-empty">Property photos and video have not been uploaded yet.</div><?php endif; ?>
  </div>

  <aside class="property-summary">
    <div class="section-heading"><div><p class="eyebrow">PROPERTY INFORMATION</p><h2>Property overview</h2></div><span class="property-id">#<?= (int)$property['p_id'] ?></span></div>
    <dl class="summary-facts">
      <div><dt>Configuration</dt><dd><?= e($configuration) ?></dd></div>
      <div><dt>Property type</dt><dd><?= e($property['p_type'] ?: '—') ?></dd></div>
      <div><dt>Available area</dt><dd><?= e($availableArea) ?></dd></div>
      <div><dt>Available homes</dt><dd><?= count($availableUnits) ?></dd></div>
      <div><dt>Price range</dt><dd><?= e($priceRange) ?></dd></div>
    </dl>
    <div class="summary-associations">
      <div><h3>Builders</h3><p><?= e(implode(', ', array_filter(array_column($builders, 'b_name'))) ?: 'Not specified') ?></p></div>
    </div>
    <div class="property-contact">
      <p class="eyebrow">CONTACT</p><h2>Contact for details</h2>
      <?php if ($agencies): foreach ($agencies as $agency): ?>
        <div class="agency-contact-card"><div><strong><?= e($agency['ag_name']) ?></strong><small><?= $agency['ag_contact_no'] ? e($agency['ag_contact_no']) : 'Phone number not added yet' ?></small></div>
          <?php if ($agency['ag_contact_no']): $tel = preg_replace('/[^0-9+]/', '', (string)$agency['ag_contact_no']); ?><a class="btn primary block" href="tel:<?= e($tel) ?>" aria-label="Contact <?= e($agency['ag_name']) ?>">Contact us</a><?php else: ?><span class="btn ghost block is-disabled" aria-disabled="true">Contact us</span><?php endif; ?>
        </div>
      <?php endforeach; else: ?><p class="muted">No agency is linked to this property yet.</p><?php endif; ?>
    </div>
    <div class="summary-enquiry">
    <p class="eyebrow">INTERESTED IN THIS PROPERTY?</p>
    <h2>Property enquiry</h2>
    <?php if (role() === 'customer'): ?>
      <a class="btn primary block" href="<?= url($next) ?>">Send Enquiry</a>
    <?php elseif (!user()): ?>
      <p class="muted">Sign in or register as a Customer to enquire.</p>
      <a class="btn primary block" href="<?= url('login.php?next=' . rawurlencode($next)) ?>">Send Enquiry</a>
    <?php else: ?>
      <p class="muted">Only Customer accounts can send property enquiries.</p>
    <?php endif; ?>
    </div>
  </aside>
</section>

<?php if($brochure): ?><section class="project-brochure" id="brochure" data-brochure-viewer><div class="brochure-heading"><p class="eyebrow">PROJECT BROCHURE</p><h2><?= e(implode(', ',array_filter(array_column($builders,'b_name'))) ?: $brochure['document_name']) ?></h2><?php if($brochure['description']): ?><p><?= e($brochure['description']) ?></p><?php endif; ?></div><div class="brochure-carousel" data-brochure-carousel data-pdf-url="<?= e(url('brochure.php?id='.(int)$brochure['document_id'].'&mode=view')) ?>"><button class="gallery-arrow" type="button" data-brochure-prev aria-label="Previous brochure pages">←</button><div class="brochure-viewport" data-brochure-viewport><div class="brochure-track" data-brochure-track><div class="brochure-loading">Loading brochure preview…</div></div></div><button class="gallery-arrow" type="button" data-brochure-next aria-label="Next brochure pages">→</button></div><div class="brochure-actions"><button class="btn ghost" type="button" data-brochure-toggle aria-pressed="false" hidden>Pause preview</button><a class="btn ghost" href="<?= e(url('brochure.php?id='.(int)$brochure['document_id'].'&mode=view')) ?>" target="_blank" rel="noopener">View Brochure</a><a class="btn primary" href="<?= e(url('brochure.php?id='.(int)$brochure['document_id'])) ?>">Download Brochure</a></div></section><?php endif; ?>

<?php if ($photos): ?><dialog class="photo-viewer" data-photo-viewer aria-label="Property photo viewer">
  <div class="photo-viewer-panel">
    <div class="photo-viewer-toolbar"><span data-photo-viewer-caption aria-live="polite"></span><button class="photo-viewer-close" type="button" data-photo-viewer-close aria-label="Close photo viewer">×</button></div>
    <?php if ($photos): ?><button class="photo-viewer-arrow photo-viewer-prev" type="button" data-photo-viewer-prev aria-label="Previous photo">←</button><figure class="photo-viewer-figure" data-photo-viewer-figure><img data-photo-viewer-image src="" alt=""></figure><button class="photo-viewer-arrow photo-viewer-next" type="button" data-photo-viewer-next aria-label="Next photo">→</button><nav class="photo-viewer-thumbnails" data-photo-viewer-thumbnails aria-label="Choose a property photo"></nav><?php endif; ?>
  </div>
</dialog><?php endif; ?>
<?php if ($videoId): ?><dialog class="property-video-dialog" data-property-video-modal aria-label="Property video player">
  <div class="property-video-panel">
    <button class="property-video-close" type="button" data-video-close aria-label="Close video player">×</button>
    <div class="property-video-player"><iframe data-property-video-frame title="<?= e($property['p_name']) ?> property video" allow="autoplay; encrypted-media; picture-in-picture; fullscreen; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>
    <p class="property-video-fallback">If the video does not load, <a data-video-fallback-link href="https://www.youtube.com/watch?v=<?= e($videoId) ?>" target="_blank" rel="noopener noreferrer">open it on YouTube</a>.</p>
  </div>
</dialog><?php endif; ?>

<section class="detail-section units-section" id="individual-properties">
  <div class="section-heading"><div><p class="eyebrow">INDIVIDUAL PROPERTIES</p><h2>Homes in this society</h2><p class="muted">Compare the available details for each home.</p></div><span class="count-pill"><?= count($units) ?> listed</span></div>
  <?php if ($units): ?>
  <div class="unit-grid">
    <?php foreach ($units as $unit): ?><article class="unit-card">
      <div class="unit-card-head"><div><span class="unit-id">HOME #<?= (int)$unit['indi_property_id'] ?></span><h3><?= e($unit['house_number'] ?: 'Individual property') ?></h3></div><?= status_badge($unit['status']) ?></div>
      <p class="unit-price"><?= $unit['price'] !== null ? inr($unit['price']) : 'Price on request' ?></p>
      <dl class="unit-facts">
        <div><dt>Bedrooms</dt><dd><?= e($unit['bedroom'] ?? '—') ?></dd></div><div><dt>Hall</dt><dd><?= e($unit['hall'] ?? '—') ?></dd></div>
        <div><dt>Bathrooms</dt><dd><?= e($unit['bathrooms'] ?? '—') ?></dd></div><div><dt>Kitchens</dt><dd><?= e($unit['kitchens'] ?? '—') ?></dd></div>
        <div><dt>Area</dt><dd><?= $unit['area_sqft'] !== null ? e(number_format((float)$unit['area_sqft'], 2)) . ' sq ft' : '—' ?></dd></div><div><dt>Furnishing</dt><dd><?= e($unit['furnished'] ?: '—') ?></dd></div>
      </dl>
      <div class="unit-compare-action"><button class="btn sm ghost" type="button" data-compare-toggle data-compare-id="<?= (int)$unit['indi_property_id'] ?>" aria-pressed="false">Add to compare</button><span class="compare-feedback" data-compare-feedback aria-live="polite"></span></div>
    </article><?php endforeach; ?>
  </div>
  <?php else: ?><div class="empty"><p>Individual properties have not been added yet.</p></div><?php endif; ?>
</section>

<section class="detail-section builder-section" id="about-builder" aria-labelledby="about-builder-title">
  <div class="section-heading">
    <div><p class="eyebrow">BUILDER INFORMATION</p><h2 id="about-builder-title">About the Builder</h2><p class="muted">Builder details for this property.</p></div>
    <span class="count-pill"><?= count($builders) ?> <?= count($builders) === 1 ? 'builder' : 'builders' ?></span>
  </div>
  <?php if ($builders): ?>
    <div class="builder-grid">
      <?php foreach ($builders as $builder):
        $builderPhone = preg_replace('/[^0-9+]/', '', (string)($builder['b_contactno'] ?? ''));
        $builderEmail = filter_var((string)($builder['b_email'] ?? ''), FILTER_VALIDATE_EMAIL) ? (string)$builder['b_email'] : '';
      ?>
        <article class="builder-card">
          <div class="builder-card-heading"><div><p class="eyebrow">PROPERTY BUILDER</p><h3><?= e(trim((string)($builder['b_name'] ?? '')) ?: 'Name not provided') ?></h3></div></div>
          <p class="builder-description"><?= e(trim((string)($builder['b_description'] ?? '')) ?: 'Description not provided.') ?></p>
          <dl class="builder-contact-details">
            <div><dt>Contact number</dt><dd><?= $builderPhone !== '' ? e($builder['b_contactno']) : 'Not provided' ?></dd></div>
            <div><dt>Email address</dt><dd><?= $builderEmail !== '' ? e($builderEmail) : 'Not provided' ?></dd></div>
            <div class="builder-address"><dt>Office address</dt><dd><?= e(trim((string)($builder['b_address'] ?? '')) ?: 'Not provided') ?></dd></div>
          </dl>
          <div class="builder-actions">
            <?php if ($builderPhone !== ''): ?><a class="btn primary" href="tel:<?= e($builderPhone) ?>">Call Builder</a><?php endif; ?>
            <?php if ($builderEmail !== ''): ?><a class="btn ghost" href="mailto:<?= e($builderEmail) ?>">Email Builder</a><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty"><p>No builder is linked to this property yet.</p></div>
  <?php endif; ?>
</section>
<?php page_end();
