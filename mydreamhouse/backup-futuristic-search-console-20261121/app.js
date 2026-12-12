// Mobile nav toggle
(function () {
  var progressBar = document.querySelector('[data-scroll-progress] span');
  if (progressBar && document.body.matches('.listings-page,.property-page')) {
    var progressQueued = false;
    function updateScrollProgress() {
      var available = document.documentElement.scrollHeight - window.innerHeight;
      progressBar.style.transform = 'scaleX(' + (available > 0 ? Math.min(1, Math.max(0, window.scrollY / available)) : 0) + ')';
      progressQueued = false;
    }
    function queueScrollProgress() { if (!progressQueued) { progressQueued = true; window.requestAnimationFrame(updateScrollProgress); } }
    window.addEventListener('scroll', queueScrollProgress, { passive: true });
    window.addEventListener('resize', queueScrollProgress);
    updateScrollProgress();
  }

  // Render actual brochure pages in a clipped viewport; move only the inner track.
  document.querySelectorAll('[data-brochure-carousel]').forEach(function (carousel) {
    var viewport = carousel.querySelector('[data-brochure-viewport]');
    var track = carousel.querySelector('[data-brochure-track]');
    var previous = carousel.querySelector('[data-brochure-prev]');
    var next = carousel.querySelector('[data-brochure-next]');
    var toggle = carousel.parentElement.querySelector('[data-brochure-toggle]');
    var pdfUrl = carousel.getAttribute('data-pdf-url');
    if (!viewport || !track || !pdfUrl) return;

    var pdfDoc = null, totalPages = 0, firstVisible = 0, visibleCount = 3, originalCards = [], pendingWrap = 0;
    var timer = null, interactionTimer = null, measuredWidth = 0;
    var pauses = Object.create(null);
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var renderTasks = new WeakMap();

    function pause(reason) {
      pauses[reason] = true;
      window.clearInterval(timer);
      timer = null;
    }
    function resume(reason) {
      delete pauses[reason];
      schedule();
    }
    function isPaused() { return Object.keys(pauses).length > 0; }
    function maxStart() { return Math.max(0, totalPages - 1); }
    function clonePage(card) {
      var clone = card.cloneNode(true), canvas = clone.querySelector('canvas');
      clone.dataset.rendered = 'false';
      clone.dataset.renderVersion = '0';
      if (canvas) { canvas.width = 0; canvas.height = 0; canvas.removeAttribute('style'); }
      return clone;
    }
    function setPosition(animate) {
      var firstCard = track.children[0];
      if (!firstCard) return;
      var gap = parseFloat(getComputedStyle(track).gap) || 0;
      track.style.transitionDuration = animate && !reduceMotion ? '.48s' : '0s';
      track.style.transform = 'translate3d(-' + ((visibleCount + firstVisible) * (firstCard.getBoundingClientRect().width + gap)) + 'px,0,0)';
    }
    function renderPage(card) {
      var pageNumber = Number(card.getAttribute('data-page'));
      var canvas = card.querySelector('canvas');
      if (!canvas || !pdfDoc) return Promise.resolve();
      var renderVersion = Number(card.dataset.renderVersion || 0) + 1;
      card.dataset.renderVersion = String(renderVersion);
      var existingTask = renderTasks.get(canvas);
      if (existingTask && existingTask.cancel) existingTask.cancel();
      var cssWidth = parseFloat(card.style.flexBasis) || card.clientWidth;
      if (!cssWidth) return Promise.resolve();
      card.dataset.rendered = 'true';
      return pdfDoc.getPage(pageNumber).then(function (page) {
        if (card.dataset.renderVersion !== String(renderVersion)) return;
        var natural = page.getViewport({ scale: 1 });
        var maxHeight = Math.max(280, viewport.clientHeight - 34);
        var scale = Math.min(cssWidth / natural.width, maxHeight / natural.height);
        var pageViewport = page.getViewport({ scale: scale });
        var outputScale = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.ceil(pageViewport.width * outputScale);
        canvas.height = Math.ceil(pageViewport.height * outputScale);
        canvas.style.width = Math.round(pageViewport.width) + 'px';
        canvas.style.height = Math.round(pageViewport.height) + 'px';
        var context = canvas.getContext('2d', { alpha: false });
        var task = page.render({ canvasContext: context, viewport: pageViewport, transform: outputScale === 1 ? null : [outputScale, 0, 0, outputScale, 0, 0] });
        renderTasks.set(canvas, task);
        return task.promise;
      }).catch(function (error) {
        if (error && error.name === 'RenderingCancelledException') return;
        card.dataset.rendered = 'false';
        var label = card.querySelector('small');
        if (label) label.textContent = 'Page preview unavailable';
      });
    }
    function renderVisible(force) {
      if (!pdfDoc) return;
      var firstIndex = visibleCount + firstVisible;
      Array.prototype.forEach.call(track.children, function (card, index) {
        if (index < firstIndex || index >= firstIndex + visibleCount) return;
        if (force) card.dataset.rendered = 'false';
        if (card.dataset.rendered !== 'true') renderPage(card);
      });
    }
    function layout(forceRender) {
      if (!pdfDoc) return;
      var width = viewport.clientWidth;
      if (!width || Math.abs(width - measuredWidth) < 2 && !forceRender) return;
      var dimensionsChanged = Math.abs(width - measuredWidth) >= 2;
      measuredWidth = width;
      visibleCount = width < 560 ? 1 : (width < 850 ? 2 : 3);
      visibleCount = Math.min(visibleCount, totalPages);
      firstVisible = Math.min(firstVisible, maxStart());
      if (dimensionsChanged || forceRender) {
        var cards = [];
        for (var lead = Math.max(0, totalPages-visibleCount); lead < totalPages; lead += 1) cards.push(clonePage(originalCards[lead]));
        originalCards.forEach(function (card) { cards.push(card); });
        for (var tail = 0; tail < Math.min(visibleCount, totalPages); tail += 1) cards.push(clonePage(originalCards[tail]));
        cards.forEach(function (card, index) { if (index < visibleCount || index >= visibleCount + totalPages) card.setAttribute('aria-hidden','true'); });
        track.replaceChildren.apply(track, cards);
      }
      var gap = parseFloat(getComputedStyle(track).gap) || 0;
      var pageWidth = Math.max(120, (width - gap * (visibleCount - 1)) / visibleCount);
      Array.prototype.forEach.call(track.querySelectorAll('.brochure-page'), function (card) {
        card.style.flexBasis = pageWidth + 'px';
        card.style.width = pageWidth + 'px';
        if (dimensionsChanged && !forceRender) card.dataset.rendered = 'false';
      });
      setPosition(false);
      if (previous) previous.disabled = totalPages < 2;
      if (next) next.disabled = totalPages < 2;
      renderVisible(Boolean(forceRender));
      schedule();
    }
    function move(direction) {
      if (totalPages < 2 || pendingWrap) return;
      pendingWrap = 0;
      if (direction > 0 && firstVisible === maxStart()) { firstVisible = totalPages; pendingWrap = 1; }
      else if (direction < 0 && firstVisible === 0) { firstVisible = -1; pendingWrap = -1; }
      else firstVisible += direction;
      setPosition(true);
      renderVisible(false);
      if (reduceMotion && pendingWrap) normalizeLoop();
    }
    function normalizeLoop() {
      if (!pendingWrap) return;
      firstVisible = pendingWrap > 0 ? 0 : maxStart();
      pendingWrap = 0;
      setPosition(false);
      renderVisible(false);
    }
    function schedule() {
      window.clearInterval(timer);
      timer = null;
      if (!pdfDoc || reduceMotion || isPaused() || totalPages < 2) return;
      timer = window.setInterval(function () { move(1); }, 900);
    }
    function showFallback(message) {
      var link = document.createElement('a');
      link.className = 'brochure-loading';
      link.href = pdfUrl;
      link.target = '_blank';
      link.rel = 'noopener';
      link.textContent = message;
      track.replaceChildren(link);
    }
    function start() {
      if (!window.pdfjsLib) { showFallback('PDF preview unavailable. Open the brochure.'); return; }
      window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
      window.pdfjsLib.getDocument({ url: pdfUrl }).promise.then(function (doc) {
        pdfDoc = doc;
        totalPages = doc.numPages;
        track.replaceChildren(); originalCards = [];
        for (var number = 1; number <= totalPages; number += 1) {
          var card = document.createElement('article');
          card.className = 'brochure-page';
          card.setAttribute('data-page', String(number));
          card.dataset.rendered = 'false';
          var canvas = document.createElement('canvas');
          canvas.setAttribute('aria-label', 'Brochure page ' + number);
          var label = document.createElement('small');
          label.textContent = 'Page ' + number;
          card.append(canvas, label);
          originalCards.push(card);
        }
        if (toggle) toggle.hidden = totalPages < 2 || reduceMotion;
        layout(true);
      }).catch(function () { showFallback('Preview could not load. Open the brochure.'); });
    }

    if (previous) previous.addEventListener('click', function () { move(-1); schedule(); });
    if (next) next.addEventListener('click', function () { move(1); schedule(); });
    if (toggle) toggle.addEventListener('click', function () {
      if (pauses.manual) { resume('manual'); toggle.textContent = 'Pause preview'; toggle.setAttribute('aria-pressed','false'); }
      else { pause('manual'); toggle.textContent = 'Play preview'; toggle.setAttribute('aria-pressed','true'); }
    });
    track.addEventListener('transitionend', function (event) { if (event.propertyName === 'transform') normalizeLoop(); });
    carousel.addEventListener('mouseenter', function () { pause('hover'); });
    carousel.addEventListener('mouseleave', function () { resume('hover'); });
    carousel.addEventListener('focusin', function () { pause('focus'); });
    carousel.addEventListener('focusout', function (event) { if (!carousel.contains(event.relatedTarget)) resume('focus'); });
    carousel.addEventListener('pointerdown', function () { pause('pointer'); });
    window.addEventListener('pointerup', function () {
      window.clearTimeout(interactionTimer);
      interactionTimer = window.setTimeout(function () { resume('pointer'); }, 650);
    });
    carousel.addEventListener('touchstart', function (event) { pause('touch'); carousel.dataset.touchX = String(event.touches[0].clientX); }, { passive: true });
    carousel.addEventListener('touchend', function (event) {
      var startX = Number(carousel.dataset.touchX || 0), delta = event.changedTouches[0].clientX - startX;
      if (Math.abs(delta) > 45) move(delta < 0 ? 1 : -1);
      window.clearTimeout(interactionTimer);
      interactionTimer = window.setTimeout(function () { resume('touch'); }, 650);
    }, { passive: true });
    carousel.addEventListener('touchcancel', function () { resume('touch'); }, { passive: true });
    window.addEventListener('resize', function () { layout(false); });
    if ('ResizeObserver' in window) {
      new ResizeObserver(function () { layout(false); }).observe(viewport);
    }
    if (window.pdfjsLib) start();
    else {
      var script = document.createElement('script');
      script.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
      script.onload = start;
      script.onerror = function () { showFallback('PDF preview unavailable. Open the brochure.'); };
      document.head.appendChild(script);
    }
  });
  // Gentle content reveals; respects reduced-motion settings and never blocks scrolling.
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll('[data-brochure-form]').forEach(function (form) {
    var fileInput = form.querySelector('[data-brochure-file]');
    var feedback = form.querySelector('[data-brochure-error]');
    if (!fileInput || !feedback) return;
    function validateBrochure() {
      feedback.hidden = true;
      feedback.textContent = '';
      var file = fileInput.files && fileInput.files[0];
      if (!file) return true;
      var maxBytes = Number(fileInput.getAttribute('data-max-bytes')) || 52428800;
      var isPdfName = /\.pdf$/i.test(file.name);
      var isPdfType = !file.type || file.type === 'application/pdf';
      if (file.size > maxBytes) feedback.textContent = 'The project brochure must be 50 MB or smaller.';
      else if (!isPdfName || !isPdfType) feedback.textContent = 'Choose a PDF file for the project brochure.';
      if (feedback.textContent) { feedback.hidden = false; return false; }
      return true;
    }
    fileInput.addEventListener('change', validateBrochure);
    form.addEventListener('submit', function (event) { if (!validateBrochure()) { event.preventDefault(); fileInput.focus(); } });
  });
  var publicMotionPage = document.body.matches('.listings-page,.property-page,.auth-page');
  var revealObserver = null;
  if (publicMotionPage && !reduceMotion && 'IntersectionObserver' in window) {
    var revealTargets = document.querySelectorAll('.public-intro,.property-card,.detail-section,.compare-content,.auth-card,.property-page .project-brochure');
    var cardRevealIndex = 0;
    revealTargets.forEach(function (item) {
      item.setAttribute('data-reveal', '');
      if (item.matches('.property-card')) item.style.setProperty('--reveal-delay', Math.min(cardRevealIndex++ * 55, 330) + 'ms');
    });
    revealObserver = new IntersectionObserver(function (entries, observer) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) { entry.target.classList.add('is-visible'); observer.unobserve(entry.target); }
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });
    revealTargets.forEach(function (item) { revealObserver.observe(item); });
  }

  function enhancePropertyCard(card) {
    if (!card || card.dataset.tiltReady === 'true') return;
    card.dataset.tiltReady = 'true';
    var pointerTilt = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    if (!pointerTilt || reduceMotion) return;
    var pendingFrame = 0;
    card.addEventListener('pointermove', function (event) {
      if (pendingFrame) return;
      pendingFrame = window.requestAnimationFrame(function () {
        pendingFrame = 0;
        var bounds = card.getBoundingClientRect();
        var x = (event.clientX - bounds.left) / bounds.width;
        var y = (event.clientY - bounds.top) / bounds.height;
        var rotateY = (x - .5) * 3.2;
        var rotateX = (.5 - y) * 2.8;
        card.style.transform = 'perspective(1100px) translateY(-2px) rotateX(' + rotateX.toFixed(2) + 'deg) rotateY(' + rotateY.toFixed(2) + 'deg)';
      });
    });
    card.addEventListener('pointerleave', function () {
      if (pendingFrame) { window.cancelAnimationFrame(pendingFrame); pendingFrame = 0; }
      card.style.transform = '';
    });
  }

  document.querySelectorAll('.property-card,[data-tilt-card]').forEach(enhancePropertyCard);

  var countTargets = document.querySelectorAll('[data-count-up]');
  if (countTargets.length && !reduceMotion && 'IntersectionObserver' in window) {
    var countObserver = new IntersectionObserver(function (entries, observer) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        observer.unobserve(entry.target);
        var target = Number(entry.target.getAttribute('data-count-up')) || 0;
        var startedAt = 0;
        function countFrame(now) {
          if (!startedAt) startedAt = now;
          var progress = Math.min(1, (now - startedAt) / 650);
          entry.target.textContent = String(Math.round(target * (1 - Math.pow(1 - progress, 3))));
          if (progress < 1) window.requestAnimationFrame(countFrame);
        }
        window.requestAnimationFrame(countFrame);
      });
    }, { threshold: .35 });
    countTargets.forEach(function (item) { countObserver.observe(item); });
  }
  var t = document.querySelector('.nav-toggle'), n = document.querySelector('.nav');
  if (t && n) {
    function closeNav(returnFocus) {
      n.classList.remove('open');
      t.setAttribute('aria-expanded', 'false');
      if (returnFocus) t.focus();
    }
    t.addEventListener('click', function () {
      var open = n.classList.toggle('open');
      t.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    n.querySelectorAll('a').forEach(function (link) { link.addEventListener('click', function () { closeNav(false); }); });
    n.querySelectorAll('form').forEach(function (form) { form.addEventListener('submit', function () { closeNav(false); }); });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && n.classList.contains('open')) closeNav(true); });
    document.addEventListener('click', function (event) { if (n.classList.contains('open') && !event.target.closest('.topbar')) closeNav(false); });
    window.addEventListener('resize', function () { if (window.innerWidth > 800) closeNav(false); });
  }
  document.querySelectorAll('.side-toggle').forEach(function (button) {
    var menu = document.getElementById(button.getAttribute('aria-controls'));
    if (!menu) return;
    function closeSideMenu(returnFocus) {
      menu.classList.remove('open');
      button.setAttribute('aria-expanded', 'false');
      if (returnFocus) button.focus();
    }
    button.addEventListener('click', function () {
      var open = menu.classList.toggle('open');
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    menu.querySelectorAll('a').forEach(function (link) { link.addEventListener('click', function () { closeSideMenu(false); }); });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && menu.classList.contains('open')) closeSideMenu(true); });
    document.addEventListener('click', function (event) { if (menu.classList.contains('open') && !event.target.closest('.side')) closeSideMenu(false); });
    window.addEventListener('resize', function () { if (window.innerWidth > 900) closeSideMenu(false); });
  });
  // Property photo gallery: smooth, snap-aligned scrolling with accessible controls.
  document.querySelectorAll('[data-gallery-shell]').forEach(function (shell) {
    var track = shell.querySelector('[data-gallery-track]');
    var previous = shell.querySelector('[data-gallery-prev]');
    var next = shell.querySelector('[data-gallery-next]');
    if (!track || !previous || !next) return;
    function update() {
      var max = track.scrollWidth - track.clientWidth;
      previous.disabled = track.scrollLeft <= 2;
      next.disabled = track.scrollLeft >= max - 2;
      var overflow = max > 2;
      previous.hidden = next.hidden = !overflow;
    }
    function move(direction) {
      var page = track.querySelector('.gallery-page');
      var gap = parseFloat(getComputedStyle(track).columnGap) || 0;
      var amount = page ? page.getBoundingClientRect().width + gap : track.clientWidth;
      var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      track.scrollBy({ left: direction * amount, behavior: reducedMotion ? 'auto' : 'smooth' });
    }
    previous.addEventListener('click', function () { move(-1); });
    next.addEventListener('click', function () { move(1); });
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
  });
  document.querySelectorAll('[data-gallery-open]').forEach(function(button){button.addEventListener('click',function(){var first=document.querySelector('[data-gallery-photo]');if(first)first.click();});});
  (function () {
    var contact = document.querySelector('.property-contact');
    var enquiry = document.querySelector('.summary-enquiry .btn');
    var mobileQuery = window.matchMedia('(max-width: 700px)');
    if (!contact || !enquiry) return;
    function syncMobileEnquiry() {
      var existing = contact.querySelector('[data-mobile-enquiry]');
      if (mobileQuery.matches && !existing) {
        var mobileEnquiry = enquiry.cloneNode(true);
        mobileEnquiry.classList.add('mobile-enquiry-action');
        mobileEnquiry.setAttribute('data-mobile-enquiry', '');
        contact.appendChild(mobileEnquiry);
      } else if (!mobileQuery.matches && existing) existing.remove();
    }
    syncMobileEnquiry();
    if (mobileQuery.addEventListener) mobileQuery.addEventListener('change', syncMobileEnquiry);
    else if (mobileQuery.addListener) mobileQuery.addListener(syncMobileEnquiry);
  }());
  // Shared scroll locking for the independent photo and video dialogs.
  var dialogScrollY = 0;
  var savedBodyStyles = null;
  function lockPageScroll() {
    if (savedBodyStyles) return;
    dialogScrollY = window.scrollY;
    savedBodyStyles = { position: document.body.style.position, top: document.body.style.top, width: document.body.style.width, overflow: document.body.style.overflow };
    document.body.style.position = 'fixed';
    document.body.style.top = '-' + dialogScrollY + 'px';
    document.body.style.width = '100%';
    document.body.style.overflow = 'hidden';
  }
  function restorePageScroll() {
    if (!savedBodyStyles) return;
    document.body.style.position = savedBodyStyles.position;
    document.body.style.top = savedBodyStyles.top;
    document.body.style.width = savedBodyStyles.width;
    document.body.style.overflow = savedBodyStyles.overflow;
    savedBodyStyles = null;
    window.scrollTo(0, dialogScrollY);
  }
  function showDialog(dialog) {
    lockPageScroll();
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else dialog.setAttribute('open', '');
  }
  function closeDialogAnimated(dialog) {
    if (!dialog || dialog.dataset.closing === 'true') return;
    dialog.dataset.closing = 'true';
    dialog.classList.add('is-closing');
    window.setTimeout(function () {
      dialog.dataset.closing = 'false';
      dialog.classList.remove('is-closing');
      if (typeof dialog.close === 'function' && dialog.open) dialog.close();
      else dialog.removeAttribute('open');
    }, reduceMotion ? 0 : 180);
  }

  // Open a single, uncropped property image and keep gallery controls synchronized.
  (function () {
    var viewer = document.querySelector('[data-photo-viewer]');
    if (!viewer) return;
    var photos = Array.prototype.slice.call(document.querySelectorAll('[data-gallery-photo]'));
    var image = viewer.querySelector('[data-photo-viewer-image]');
    var caption = viewer.querySelector('[data-photo-viewer-caption]');
    var thumbnailList = viewer.querySelector('[data-photo-viewer-thumbnails]');
    var previous = viewer.querySelector('[data-photo-viewer-prev]');
    var next = viewer.querySelector('[data-photo-viewer-next]');
    var currentIndex = 0;
    var touchStartX = 0;
    var returnFocus = null;
    var thumbnails = [];

    function showPhoto(index) {
      if (!photos.length) return;
      currentIndex = (index + photos.length) % photos.length;
      var source = photos[currentIndex].querySelector('img');
      image.classList.remove('is-visible');
      image.src = photos[currentIndex].href;
      image.alt = source ? source.alt : 'Property photo';
      window.requestAnimationFrame(function () { image.classList.add('is-visible'); });
      caption.textContent = (currentIndex + 1) + ' of ' + photos.length;
      thumbnails.forEach(function (thumbnail, thumbnailIndex) {
        if (thumbnailIndex === currentIndex) thumbnail.setAttribute('aria-current', 'true');
        else thumbnail.removeAttribute('aria-current');
      });
      if (thumbnails[currentIndex]) thumbnails[currentIndex].scrollIntoView({ block: 'nearest', inline: 'nearest' });
      if (previous) previous.disabled = photos.length < 2;
      if (next) next.disabled = photos.length < 2;
    }

    photos.forEach(function (photo, index) {
      var source = photo.querySelector('img');
      var thumbnail = document.createElement('button');
      var thumbnailImage = document.createElement('img');
      thumbnail.type = 'button';
      thumbnail.className = 'photo-viewer-thumbnail';
      thumbnail.setAttribute('aria-label', 'Show photo ' + (index + 1) + ' of ' + photos.length);
      thumbnailImage.src = source ? source.src : photo.href;
      thumbnailImage.alt = '';
      thumbnail.appendChild(thumbnailImage);
      thumbnail.addEventListener('click', function () { showPhoto(index); });
      thumbnailList.appendChild(thumbnail);
      thumbnails.push(thumbnail);
      photo.addEventListener('click', function (event) {
        event.preventDefault();
        returnFocus = photo;
        showPhoto(index);
        showDialog(viewer);
      });
    });

    var closeButton = viewer.querySelector('[data-photo-viewer-close]');
    if (closeButton) closeButton.addEventListener('click', function () { closeDialogAnimated(viewer); });
    if (previous) previous.addEventListener('click', function () { showPhoto(currentIndex - 1); });
    if (next) next.addEventListener('click', function () { showPhoto(currentIndex + 1); });
    viewer.addEventListener('click', function (event) { if (event.target === viewer) closeDialogAnimated(viewer); });
    viewer.addEventListener('cancel', function (event) { event.preventDefault(); closeDialogAnimated(viewer); });
    viewer.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowLeft') { event.preventDefault(); showPhoto(currentIndex - 1); }
      if (event.key === 'ArrowRight') { event.preventDefault(); showPhoto(currentIndex + 1); }
    });
    viewer.addEventListener('touchstart', function (event) { touchStartX = event.changedTouches[0].clientX; }, { passive: true });
    viewer.addEventListener('touchend', function (event) {
      var delta = event.changedTouches[0].clientX - touchStartX;
      if (Math.abs(delta) > 45) showPhoto(currentIndex + (delta < 0 ? 1 : -1));
    }, { passive: true });
    viewer.addEventListener('close', function () {
      image.removeAttribute('src');
      restorePageScroll();
      if (returnFocus && document.contains(returnFocus)) returnFocus.focus();
      returnFocus = null;
    });
  })();

  // YouTube uses its native controls inside a dedicated responsive modal.
  (function () {
    var dialog = document.querySelector('[data-property-video-modal]');
    if (!dialog) return;
    var frame = dialog.querySelector('[data-property-video-frame]');
    var fallbackLink = dialog.querySelector('[data-video-fallback-link]');
    var returnFocus = null;

    function openSelectedVideo(event) {
      var target = event.target;
      var thumbnail = target && target.closest ? target.closest('[data-gallery-video]') : null;
      if (!thumbnail || !dialog || !frame || typeof dialog.showModal !== 'function') return;
      var embedUrl = thumbnail.getAttribute('data-video-src');
      if (!embedUrl) return;

      event.preventDefault();
      event.stopPropagation();
      returnFocus = thumbnail;
      if (fallbackLink) fallbackLink.href = thumbnail.href;
      frame.src = embedUrl + '?autoplay=1&mute=1&controls=1&rel=0&playsinline=1';
      try {
        showDialog(dialog);
      } catch (error) {
        frame.removeAttribute('src');
        restorePageScroll();
        window.open(thumbnail.href, '_blank', 'noopener,noreferrer');
      }
    }

    // Delegation also covers thumbnails inserted after this script initializes.
    if (document.documentElement.getAttribute('data-mydreamhouse-video-handler') !== 'ready') {
      document.addEventListener('click', openSelectedVideo, true);
      document.documentElement.setAttribute('data-mydreamhouse-video-handler', 'ready');
    }

    var closeButton = dialog.querySelector('[data-video-close]');
    if (closeButton) closeButton.addEventListener('click', function () { closeDialogAnimated(dialog); });
    dialog.addEventListener('click', function (event) { if (event.target === dialog) closeDialogAnimated(dialog); });
    dialog.addEventListener('cancel', function (event) { event.preventDefault(); closeDialogAnimated(dialog); });
    dialog.addEventListener('close', function () {
      frame.removeAttribute('src');
      restorePageScroll();
      if (returnFocus && document.contains(returnFocus)) returnFocus.focus();
      returnFocus = null;
    });
  })();
  // Property search refreshes real listings without a full page reload.
  document.querySelectorAll('[data-property-browser]').forEach(function (form) {
    var grid = document.querySelector('[data-property-grid]');
    var empty = document.querySelector('[data-property-empty]');
    var count = document.querySelector('[data-results-count]');
    var label = document.querySelector('[data-results-label]');
    var context = document.querySelector('[data-results-context]');
    var feedback = document.querySelector('[data-filter-feedback]');
    if (!grid || !empty || !count || !label) return;

    var requestNumber = 0, timer;
    var typeClasses = {
      apartment: 'type-apartment', duplex: 'type-duplex', villa: 'type-villa',
      bungalow: 'type-bungalow', 'row house': 'type-row-house', penthouse: 'type-penthouse',
      plot: 'type-plot', commercial: 'type-commercial'
    };
    function textNode(tag, className, value) {
      var node = document.createElement(tag);
      if (className) node.className = className;
      node.textContent = value == null ? '' : String(value);
      return node;
    }
    function formatPrice(value) {
      var amount = Number(value);
      if (!Number.isFinite(amount)) return 'Price on request';
      function short(value, suffix) { return (value / suffix).toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1'); }
      if (amount >= 10000000) return 'From ₹' + short(amount, 10000000) + ' Cr';
      if (amount >= 100000) return 'From ₹' + short(amount, 100000) + ' L';
      return 'From ₹' + new Intl.NumberFormat('en-IN', { maximumFractionDigits: 0 }).format(amount);
    }
    function formatArea(value) {
      var amount = Number(value);
      return value == null || value === '' || !Number.isFinite(amount) ? '—' : new Intl.NumberFormat('en-IN', { maximumFractionDigits: 2 }).format(amount);
    }
    var entranceIndex = 0;
    function createCard(item) {
      var id = Number(item.p_id) || 0;
      var propertyName = item.p_name || 'Property';
      var detailUrl = 'property.php?id=' + encodeURIComponent(id);
      var article = document.createElement('article');
      article.className = 'property-card';
      if (revealObserver && publicMotionPage && !reduceMotion) {
        article.setAttribute('data-reveal', '');
        article.style.setProperty('--reveal-delay', Math.min(entranceIndex * 55, 330) + 'ms');
        revealObserver.observe(article);
      }
      entranceIndex += 1;
      var imageLink = document.createElement('a');
      imageLink.className = 'property-card-image';
      imageLink.href = detailUrl;
      imageLink.setAttribute('aria-label', 'View ' + propertyName + ' details');
      if (item.image_id) {
        var image = document.createElement('img');
        image.src = 'property-image.php?id=' + encodeURIComponent(item.image_id);
        image.alt = propertyName;
        image.loading = 'lazy';
        imageLink.appendChild(image);
      } else imageLink.appendChild(textNode('span', 'image-placeholder', 'Property photo not available'));

      var content = textNode('div', 'property-card-content', '');
      var heading = textNode('div', 'property-card-heading', '');
      var headingText = document.createElement('div');
      var rawType = String(item.p_type || 'Property');
      var tag = textNode('p', 'eyebrow property-type-tag ' + (typeClasses[rawType.trim().toLowerCase()] || 'type-default'), rawType);
      var title = textNode('h2', '', propertyName);
      headingText.append(tag, title);
      heading.append(headingText, textNode('span', 'property-id', '#' + id));

      var address = textNode('p', 'property-address', item.address || 'Address not provided');
      var meta = textNode('div', 'property-card-meta', '');
      var area = item.area_sqft == null || item.area_sqft === '' ? '—' : formatArea(item.area_sqft);
      meta.append(textNode('span', '', area + ' sq ft'));
      var homeCount = Number(item.home_count) || 0;
      meta.append(textNode('span', '', homeCount + ' matching home' + (homeCount === 1 ? '' : 's')));

      var bottom = textNode('div', 'property-card-bottom', '');
      bottom.append(textNode('strong', '', item.min_price == null ? 'Price on request' : formatPrice(item.min_price)));
      var details = document.createElement('a');
      details.className = 'text-link';
      details.href = detailUrl;
      details.append(document.createTextNode('View details '), textNode('span', '', '→'));
      details.lastChild.setAttribute('aria-hidden', 'true');
      bottom.appendChild(details);
      content.append(heading, address, meta, bottom);
      article.append(imageLink, content);
      enhancePropertyCard(article);
      return article;
    }
    function refreshResults() {
      form.elements.namedItem('q').value = form.elements.namedItem('q').value.trim();
      var params = new URLSearchParams();
      if (form.elements.namedItem('q').value) params.set('q', form.elements.namedItem('q').value);
      var requestParams = new URLSearchParams(params);
      requestParams.set('ajax', '1');
      var thisRequest = ++requestNumber;
      grid.setAttribute('aria-busy', 'true');
      if (feedback) feedback.hidden = true;

      fetch(form.action + '?' + requestParams.toString(), { headers: { 'Accept': 'application/json' } })
        .then(function (response) { if (!response.ok) throw new Error('Request failed'); return response.json(); })
        .then(function (data) {
          if (thisRequest !== requestNumber || !Array.isArray(data.properties)) return;
          entranceIndex = 0;
          if (revealObserver) grid.querySelectorAll('[data-reveal]').forEach(function (oldCard) { revealObserver.unobserve(oldCard); });
          grid.replaceChildren();
          data.properties.forEach(function (item) { grid.appendChild(createCard(item)); });
          grid.classList.toggle('property-grid-single', data.properties.length === 1);
          empty.hidden = data.properties.length !== 0;
          var searchValue = (form.elements.namedItem('q').value || '').trim();
          count.textContent = String(data.properties.length);
          label.textContent = data.properties.length === 1 ? 'property found' : 'properties found';
          if (context) context.textContent = searchValue ? 'Matching your search' : 'Updated from MyDreamHouse listings';
          var emptyText = empty.querySelector('p');
          if (emptyText) emptyText.textContent = searchValue ? 'No properties match your search. Try another name, address, or property type.' : 'No properties are listed yet.';
          var emptyClear = empty.querySelector('[data-empty-clear]');
          if (emptyClear) emptyClear.hidden = !searchValue;
          var query = params.toString();
          window.history.replaceState({}, '', form.action + (query ? '?' + query : ''));
        })
        .catch(function () { if (thisRequest === requestNumber && feedback) feedback.hidden = false; })
        .finally(function () { if (thisRequest === requestNumber) grid.removeAttribute('aria-busy'); });
    }
    form.addEventListener('submit', function (event) { event.preventDefault(); refreshResults(); });
    var search = form.querySelector('[data-filter-search]');
    if (search) search.addEventListener('input', function () {
      window.clearTimeout(timer);
      timer = window.setTimeout(refreshResults, 250);
    });
  });

  // Lightweight pointer parallax for the listings-only architectural background.
  (function () {
    var page = document.body;
    if (!page.matches('.listings-page') || reduceMotion || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
    var frame = 0;
    page.addEventListener('pointermove', function (event) {
      if (frame) return;
      frame = window.requestAnimationFrame(function () {
        frame = 0;
        var x = (event.clientX / Math.max(1, window.innerWidth) - 0.5) * 12;
        var y = (event.clientY / Math.max(1, window.innerHeight) - 0.5) * 8;
        page.style.setProperty('--architecture-x', x.toFixed(1) + 'px');
        page.style.setProperty('--architecture-y', y.toFixed(1) + 'px');
      });
    }, { passive: true });
  })();

  // Browser-only favourites and native share/copy-link actions for property details.
  (function () {
    var favouriteKey = 'mydreamhouse.favoriteProperties';
    var favouriteButton = document.querySelector('[data-favourite-property]');
    var shareButton = document.querySelector('[data-share-property]');
    var feedback = document.querySelector('[data-property-action-feedback]');
    if (!favouriteButton && !shareButton) return;
    var feedbackTimer;
    function showFeedback(message) {
      if (!feedback) return;
      feedback.textContent = message;
      feedback.classList.add('is-visible');
      window.clearTimeout(feedbackTimer);
      feedbackTimer = window.setTimeout(function () {
        feedback.textContent = '';
        feedback.classList.remove('is-visible');
      }, 2600);
    }
    function readFavourites() {
      try {
        var value = JSON.parse(window.localStorage.getItem(favouriteKey) || '[]');
        return Array.isArray(value) ? value.map(String).filter(function (id, index, ids) { return /^\d+$/.test(id) && ids.indexOf(id) === index; }) : [];
      } catch (_) { return []; }
    }
    function renderFavourite() {
      if (!favouriteButton) return;
      var isSaved = readFavourites().indexOf(favouriteButton.getAttribute('data-property-id')) !== -1;
      var label = isSaved ? 'Remove from favourites' : 'Add to favourites';
      favouriteButton.setAttribute('aria-pressed', isSaved ? 'true' : 'false');
      favouriteButton.setAttribute('aria-label', label);
      favouriteButton.setAttribute('title', label);
      favouriteButton.classList.toggle('is-favourite', isSaved);
      var text = favouriteButton.querySelector('[data-favourite-label]');
      if (text) text.textContent = label;
    }
    function copyLink() {
      var url = window.location.href;
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(function () { showFeedback('Property link copied.'); }).catch(fallbackCopy);
      } else fallbackCopy();
      function fallbackCopy() {
        var field = document.createElement('textarea');
        field.value = url;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        field.select();
        var copied = false;
        try { copied = document.execCommand('copy'); } catch (_) {}
        field.remove();
        showFeedback(copied ? 'Property link copied.' : 'Copy this page link from your browser address bar.');
      }
    }
    if (favouriteButton) {
      renderFavourite();
      favouriteButton.addEventListener('click', function () {
        var id = favouriteButton.getAttribute('data-property-id');
        var ids = readFavourites();
        var index = ids.indexOf(id);
        if (index >= 0) { ids.splice(index, 1); showFeedback('Removed from favourites.'); }
        else { ids.push(id); showFeedback('Added to favourites on this browser.'); }
        try { window.localStorage.setItem(favouriteKey, JSON.stringify(ids)); } catch (_) { showFeedback('Favourites could not be saved in this browser.'); }
        renderFavourite();
      });
      window.addEventListener('storage', function (event) { if (event.key === favouriteKey) renderFavourite(); });
    }
    if (shareButton) shareButton.addEventListener('click', function () {
      var title = document.querySelector('.property-frame-head h1');
      var address = document.querySelector('.property-meta-line > span:first-child');
      if (navigator.share) {
        navigator.share({ title: title ? title.textContent.trim() : document.title, text: address ? address.textContent.trim() : '', url: window.location.href })
          .then(function () { showFeedback('Property shared.'); })
          .catch(function (error) { if (!error || error.name !== 'AbortError') copyLink(); });
      } else copyLink();
    });
  })();
  // Compare up to three individual homes using this browser only (no database changes).
  (function () {
    var storageKey = 'mydreamhouse.compareHomes';
    function readIds() {
      try {
        var value = JSON.parse(window.localStorage.getItem(storageKey) || '[]');
        if (!Array.isArray(value)) return [];
        return value.map(Number).filter(function (id, index, ids) { return Number.isInteger(id) && id > 0 && ids.indexOf(id) === index; }).slice(0, 3);
      } catch (_) { return []; }
    }
    function saveIds(ids) {
      try { window.localStorage.setItem(storageKey, JSON.stringify(ids.slice(0, 3))); } catch (_) {}
    }
    function syncCompare() {
      var ids = readIds();
      var nav = document.querySelector('[data-compare-nav]');
      if (nav) {
        nav.hidden = ids.length === 0;
        nav.href = nav.href.split('?')[0] + '?ids=' + ids.join(',');
        var count = nav.querySelector('[data-compare-count]');
        if (count) count.textContent = String(ids.length);
      }
      document.querySelectorAll('[data-compare-toggle]').forEach(function (button) {
        var id = Number(button.getAttribute('data-compare-id'));
        var selected = ids.indexOf(id) !== -1;
        button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        button.textContent = selected ? 'Remove from compare' : 'Add to compare';
      });
      var page = document.querySelector('[data-compare-page]');
      if (page) {
        var current = (page.getAttribute('data-compare-ids') || '').split(',').filter(Boolean).map(Number);
        if (current.join(',') !== ids.join(',')) window.location.replace(page.dataset.compareUrl || (window.location.pathname + '?ids=' + ids.join(',')));
      }
    }
    var comparePage = document.querySelector('[data-compare-page]');
    if (comparePage) {
      var pageIds = (comparePage.getAttribute('data-compare-ids') || '').split(',').filter(Boolean).map(Number);
      if (pageIds.length && readIds().length === 0) saveIds(pageIds);
    }
    document.addEventListener('click', function (event) {
      var toggle = event.target.closest('[data-compare-toggle]');
      if (toggle) {
        var id = Number(toggle.getAttribute('data-compare-id'));
        var ids = readIds();
        var index = ids.indexOf(id);
        var feedback = toggle.parentElement.querySelector('[data-compare-feedback]');
        if (index >= 0) { ids.splice(index, 1); if (feedback) feedback.textContent = 'Removed from comparison.'; }
        else if (ids.length >= 3) { if (feedback) feedback.textContent = 'Compare up to three homes at a time. Remove one to add another.'; return; }
        else { ids.push(id); if (feedback) feedback.textContent = 'Added to comparison.'; }
        saveIds(ids); syncCompare(); return;
      }
      var remove = event.target.closest('[data-compare-remove]');
      var clear = event.target.closest('[data-compare-clear]');
      if (remove || clear) {
        var nextIds = clear ? [] : readIds().filter(function (id) { return id !== Number(remove.getAttribute('data-compare-remove')); });
        saveIds(nextIds);
        window.location.href = window.location.pathname + (nextIds.length ? '?ids=' + nextIds.join(',') : '');
      }
    });
    syncCompare();
  })();
  // Confirm before destructive actions
  document.addEventListener('submit', function (ev) {
    var msg = ev.target.getAttribute && ev.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) ev.preventDefault();
  });
})();
