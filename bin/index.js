/* =====================================================================
   bin/index.js - Waptrix JavaScript (all pages)
   All data comes from apis/services-api.php (fetch API).

   1. Helpers (api, esc, money, gig cards ...)
   2. index.php           (data-page="home")  - gigs, search results, categories, pagination
   3. gig.php             (data-page="gig")   - image slider, 5 packages, Order Now button
   4. order-confirm.php   (data-page="order") - order summary, WhatsApp message and link
   5. Navbar account menu + Sign out (every page, when signed in)
   6. account/sign-in.php (data-page="account") - sign in with email + one time code
   8. my-gigs.php         (data-page="mygigs")  - your gigs; the Delete buttons work through the pop up dialogs above
   7. create.php          (data-page="create")  - create a gig: images (cropped 16:9, < 1 MB), 5 packages, publish
   ===================================================================== */
(function () {
  'use strict';

  var cfg = window.WAPTRIX || { base: '/', siteName: 'Waptrix' };
  var base = cfg.base || '/';
  var API = base + 'apis/services-api.php';

  /* ===================================================================
     1. HELPERS
     =================================================================== */
  function $(id) { return document.getElementById(id); }

  function esc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function money(n) {
    var x = Number(n);
    if (!isFinite(x)) return '';
    return 'Rs. ' + x.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function assetUrl(p) {
    if (!p) return '';
    if (/^(https?:)?\/\//i.test(p) || /^data:/i.test(p)) return p;
    return base + String(p).replace(/^\/+/, '');   // base = site folder, e.g. /Waptrix/ (set by header.php)
  }

  // clean URLs (no .php, set up in .htaccess): /gig/k7m2x9qp4a  and  /order/k7m2x9qp4a/premier  (the id is the gig's public id)
  function gigUrl(id) { return base + 'gig/' + encodeURIComponent(id); }
  function orderUrl(id, pkg) { return base + 'order/' + encodeURIComponent(id) + '/' + encodeURIComponent(pkg); }

  function pageData(name) {
    var el = document.querySelector('[data-page]');
    return el ? (el.getAttribute('data-' + name) || '') : '';
  }

  function api(action, params) {
    var url = API + '?action=' + encodeURIComponent(action);
    Object.keys(params || {}).forEach(function (k) {
      var v = params[k];
      if (v !== undefined && v !== null && v !== '') {
        url += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(v);
      }
    });
    return fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (res) {
        return res.text().then(function (text) {
          var body = null;
          try { body = JSON.parse(text); } catch (e) { /* not JSON */ }
          if (!body) {
            return { ok: false, status: res.status, data: null, message: 'Unexpected response from the server. Please try again.' };
          }
          return { ok: res.ok && body.status === 'success', status: res.status, data: body.data || null, message: body.message || '' };
        });
      })
      .catch(function () {
        return { ok: false, status: 0, data: null, message: 'Network error. Check your connection and try again.' };
      });
  }

  function stateHtml(title, text) {
    return '<div class="state" role="status">' +
      (title ? '<h2>' + esc(title) + '</h2>' : '') +
      (text ? '<p>' + esc(text) + '</p>' : '') + '</div>';
  }

  /* A gig picture is shown only when it has loaded completely (bin/gigs.css fades it in); a half loaded picture is never visible. */
  document.addEventListener('load', function (e) {
    if (e.target && e.target.tagName === 'IMG') e.target.classList.add('is-loaded');
  }, true);
  document.addEventListener('DOMContentLoaded', function () {                 // pictures that finished loading before this script ran
    Array.prototype.forEach.call(document.querySelectorAll('img'), function (i) {
      if (i.complete && i.naturalWidth > 0) i.classList.add('is-loaded');
    });
  });

  function imgTag(path, alt, eager) {
    return '<img src="' + esc(assetUrl(path)) + '" data-path="' + esc(path) + '" alt="' + esc(alt || '') + '"' +
      (eager ? '' : ' loading="lazy"') + ' decoding="async">';
  }

  function cardHtml(s, i) {
    var img = s.thumb ? imgTag(s.thumb, s.title, i < 8) : '';
    return '<a class="card" href="' + esc(gigUrl(s.id)) + '">' +
      '<div class="th' + (s.thumb ? '' : ' is-empty') + '" data-label="No image">' + img + '</div>' +
      '<div class="cb"><div class="sl">' + esc(s.seller_name) + '</div>' +
      '<div class="ct">' + esc(s.title) + '</div>' +
      '<div class="pr">' + (s.from_price !== null ? 'From ' + esc(money(s.from_price)) : 'Contact seller') + '</div></div>' +
      '</a>';
  }

  /* If an image cannot be opened, try other addresses before giving up:
       1) the normal address        (site folder + upload/services/xxx.jpg)
       2) from the website root     (/upload/services/xxx.jpg)
       3) apis/image.php?f=xxx.jpg  (PHP sends the file)
     When all fail the box shows a neutral "No image" placeholder instead of an empty gap. */
  function recoverImage(img) {
    var box = img.closest ? img.closest('.th,.big,.slide,.mg-card__img') : null;
    var path = img.getAttribute('data-path');
    if (!box || !path || /^(https?:)?\/\//i.test(path)) { if (box) box.classList.add('is-empty'); return; }
    var step = parseInt(img.getAttribute('data-try') || '0', 10) + 1;
    var clean = String(path).replace(/^\/+/, '');
    var next = '';
    if (step === 1) next = '/' + clean;
    else if (step === 2) next = base + 'apis/image.php?f=' + encodeURIComponent(clean.split('/').pop());
    img.setAttribute('data-try', String(step));
    if (next && next !== img.getAttribute('src')) { img.src = next; return; }
    if (!box.getAttribute('data-label')) box.setAttribute('data-label', 'Image not available');
    box.classList.add('is-empty');
  }
  document.addEventListener('error', function (e) {
    if (e.target && e.target.tagName === 'IMG') recoverImage(e.target);
  }, true);
  // images that already failed before this script started (server rendered pages)
  document.addEventListener('DOMContentLoaded', function () {
    var list = document.querySelectorAll('.th img, .big img, .slide img, .mg-card__img img');
    for (var i = 0; i < list.length; i++) {
      if (list[i].complete && list[i].naturalWidth === 0) recoverImage(list[i]);
    }
  });

  function loaderHtml() {
    return '<div class="loader" role="status" aria-live="polite"><span class="spinner" aria-hidden="true"></span><b>Please wait\u2026</b><span>Loading gigs for you</span></div>';
  }

  /* ===================================================================
     POP UP DIALOGS (used on every page)
       showAlert(message, afterFn, { kind: 'error' | 'success', title })   - one OK button
       showConfirm(message, { title, okText, danger }, onOk)              - Cancel + OK buttons
     The dialog is built the first time it is needed.
     =================================================================== */
  var ui = { el: null, open: false, onOk: null, after: null, onCancel: null, back: null };

  function uiBuild() {
    if (ui.el) return ui.el;
    var el = document.createElement('div');
    el.className = 'modal modal--alert';
    el.hidden = true;
    el.innerHTML =
      '<div class="modal__box modal__box--sm" role="alertdialog" aria-modal="true" aria-labelledby="uiTitle" aria-describedby="uiMsg">' +
      '<div class="alert-icon" id="uiIcon" aria-hidden="true">!</div>' +
      '<h2 id="uiTitle"></h2><p id="uiMsg"></p>' +
      '<div class="modal__actions"><button type="button" class="btn btn--ghost" id="uiCancel">Cancel</button>' +
      '<button type="button" class="btn" id="uiOk">OK</button></div></div>';
    document.body.appendChild(el);
    ui.el = el;
    el.addEventListener('click', function (e) { if (e.target === el) uiClose(false); });
    el.querySelector('#uiOk').addEventListener('click', function () { uiClose(true); });
    el.querySelector('#uiCancel').addEventListener('click', function () { uiClose(false); });
    document.addEventListener('keydown', function (e) {
      if (!ui.open) return;
      if (e.key === 'Escape') { e.preventDefault(); e.stopImmediatePropagation(); uiClose(false); }
      else if (e.key === 'Tab') {                                     // keep the focus on the buttons of the dialog
        e.preventDefault(); e.stopImmediatePropagation();
        var b = Array.prototype.filter.call(el.querySelectorAll('button'), function (x) { return !x.hidden; });
        var i = b.indexOf(document.activeElement);
        b[(i + (e.shiftKey ? -1 : 1) + b.length) % b.length].focus();
      }
    }, true);
    return el;
  }

  function uiOpen(o) {
    var el = uiBuild();
    ui.back = document.activeElement;
    ui.onOk = o.onOk || null;
    ui.after = o.after || null;
    ui.onCancel = o.onCancel || null;
    var kind = o.kind || 'error';
    var icon = el.querySelector('#uiIcon');
    icon.className = 'alert-icon' + (kind === 'success' ? ' alert-icon--ok' : kind === 'danger' ? ' alert-icon--danger' : '');
    icon.textContent = kind === 'success' ? '\u2713' : o.confirm ? '?' : '!';
    el.querySelector('#uiTitle').textContent = o.title || (kind === 'success' ? 'Done' : 'Please check this');
    el.querySelector('#uiMsg').textContent = o.message;
    el.querySelector('#uiMsg').style.whiteSpace = 'pre-line';
    var ok = el.querySelector('#uiOk'), cancel = el.querySelector('#uiCancel');
    ok.textContent = o.okText || 'OK';
    ok.className = 'btn' + (kind === 'danger' ? ' btn--danger' : '');
    cancel.hidden = !o.confirm;
    el.hidden = false;
    ui.open = true;
    document.body.style.overflow = 'hidden';
    (o.confirm ? cancel : ok).focus();
  }

  function uiClose(ok) {
    if (!ui.open) return;
    ui.el.hidden = true;
    ui.open = false;
    document.body.style.overflow = document.querySelector('.modal:not([hidden])') ? 'hidden' : '';
    var fn = ok ? (ui.onOk || ui.after) : (ui.onCancel || (ui.onOk ? null : ui.after));
    var back = ui.back;
    ui.onOk = ui.after = ui.onCancel = null;
    if (fn) fn(); else if (back && back.focus) back.focus();
  }

  function showAlert(message, after, opts) {
    opts = opts || {};
    uiOpen({ message: message, after: after, kind: opts.kind || 'error', title: opts.title });
  }

  function showConfirm(message, opts, onOk) {
    opts = opts || {};
    uiOpen({ message: message, confirm: true, onOk: onOk, kind: opts.danger ? 'danger' : 'error', title: opts.title || 'Are you sure?', okText: opts.okText || 'OK' });
  }

  /* POST to apis/posts-api.php (FormData) and read the JSON answer */
  function postApi(action, fields) {
    var fd = new FormData();
    Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
    return fetch(base + 'apis/posts-api.php?action=' + action, {
      method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body: fd
    }).then(function (res) {
      return res.text().then(function (text) {
        var d = null;
        try { d = JSON.parse(text); } catch (err) { /* not JSON */ }
        if (!d) return { ok: false, status: res.status, message: 'Unexpected response from the server (' + res.status + '). Please try again.' };
        return { ok: res.ok && d.status === 'success', status: res.status, message: d.message || '', data: d.data || null };
      });
    });
  }

  /* Delete one of your own gigs (the "Delete" buttons of My gigs, the gig page and the edit page) */
  function deleteGig(pid, title, done) {
    showConfirm('Delete the gig \u201C' + title + '\u201D?\n\nThis cannot be undone. Its images are deleted too.',
      { title: 'Delete this gig?', okText: 'Delete', danger: true }, function () {
        postApi('delete_post', { id: pid }).then(function (r) {
          if (r.status === 401) { window.location.href = base + 'sign-in'; return; }
          if (!r.ok) { showAlert(r.message || 'Could not delete the gig.'); return; }
          showAlert('Your gig was deleted.', done, { kind: 'success', title: 'Gig deleted' });
        }).catch(function () { showAlert('Network error. Check your connection and try again.'); });
      });
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-delete-gig]') : null;
    if (!b) return;
    e.preventDefault();
    deleteGig(b.getAttribute('data-delete-gig'), b.getAttribute('data-title') || 'this gig', function () {
      var card = b.closest('[data-gig-card]');
      if (card) {                                                     // My gigs page: remove the card
        card.parentNode.removeChild(card);
        if (!document.querySelector('[data-gig-card]')) window.location.reload();
      } else {
        window.location.href = base + (b.getAttribute('data-after') || 'my-gigs');
      }
    });
  });

  /* Category icons (outline icons, 24x24). The icon is chosen from the category name. */
  var CAT_ICONS = {
    logo:    '<path d="M12 19l7-7 3 3-7 7-3-3z"/><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/><path d="M2 2l7.586 7.586"/><circle cx="11" cy="11" r="2"/>',
    social:  '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>',
    translate: '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
    ui:      '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>',
    video:   '<rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="7" y1="2" x2="7" y2="22"/><line x1="17" y1="2" x2="17" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/><line x1="2" y1="7" x2="7" y2="7"/><line x1="2" y1="17" x2="7" y2="17"/><line x1="17" y1="17" x2="22" y2="17"/><line x1="17" y1="7" x2="22" y2="7"/>',
    web:     '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>',
    writing: '<path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
    other:   '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>'
  };

  function catIcon(name) {
    var n = String(name || '').toLowerCase();
    var key = /logo/.test(n) ? 'logo' : /ui|ux/.test(n) ? 'ui' : /social/.test(n) ? 'social' : /translat|language/.test(n) ? 'translate' :
              /video|film|youtube/.test(n) ? 'video' : /web|code|program|develop/.test(n) ? 'web' : /writ|blog|content|copy/.test(n) ? 'writing' : 'other';
    return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + CAT_ICONS[key] + '</svg>';
  }

  function catCardHtml(c) {
    return '<button type="button" class="cat" data-id="' + c.id + '" aria-pressed="false">' +
      '<span class="cat__ic">' + catIcon(c.name) + '</span><span class="cat__t">' + esc(c.name) + '</span></button>';
  }

  function skeletonCards(n) {
    var out = '';
    for (var i = 0; i < n; i++) {
      out += '<div class="card sk" aria-hidden="true"><div class="th"></div><div class="cb"><div></div><div></div><div></div></div></div>';
    }
    return out;
  }

  function textHtml(s) { return esc(s).replace(/\r?\n/g, '<br>'); }

  /* ===================================================================
     2. INDEX.PHP - HOME PAGE AND SEARCH RESULTS
        The search text comes from the page (data-q). The search form
        itself is a normal form that opens /search?q=...
     =================================================================== */
  function initHome() {
    var feed = $('feed'), pager = $('pager'), chipsEl = $('chips');
    var mq = window.matchMedia('(max-width: 767px)');
    var state = { page: 1, per: mq.matches ? 4 : 8, category: '', q: pageData('q') };
    var token = 0;

    function pagerHtml(page, pages) {
      var html = '<button type="button" class="pg" data-page="' + (page - 1) + '" aria-label="Previous page"' +
        (page <= 1 ? ' disabled' : '') + '>&lsaquo;</button>';
      var last = 0;
      for (var p = 1; p <= pages; p++) {
        if (p === 1 || p === pages || Math.abs(p - page) <= 1) {
          if (p - last > 1) html += '<span class="pg pg--gap" aria-hidden="true">&hellip;</span>';
          html += '<button type="button" class="pg' + (p === page ? ' on' : '') + '" data-page="' + p + '"' +
            (p === page ? ' aria-current="page"' : '') + '>' + p + '</button>';
          last = p;
        }
      }
      html += '<button type="button" class="pg" data-page="' + (page + 1) + '" aria-label="Next page"' +
        (page >= pages ? ' disabled' : '') + '>&rsaquo;</button>';
      return html;
    }

    function emptyHtml() {
      if (state.q) {
        return stateHtml('No results for \u201C' + state.q + '\u201D', 'Try a different word or remove the category filter.');
      }
      return stateHtml('No gigs found', 'No gigs in this category yet.');
    }

    function load() {
      var mine = ++token;
      feed.innerHTML = loaderHtml();
      api('get_services', {
        limit: state.per,
        offset: (state.page - 1) * state.per,
        category_id: state.category,
        q: state.q
      }).then(function (r) {
        if (mine !== token) return;
        if (!r.ok) {
          feed.innerHTML = stateHtml('Something went wrong', r.message);
          pager.innerHTML = '';
          return;
        }
        var list = r.data.services;
        if (!list.length) {
          feed.innerHTML = emptyHtml();
          pager.innerHTML = '';
          return;
        }
        feed.innerHTML = list.map(cardHtml).join('');
        pager.innerHTML = pagerHtml(state.page, Math.max(1, Math.ceil(r.data.total / state.per)));
      });
    }

    pager.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-page]');
      if (!b || b.disabled) return;
      state.page = parseInt(b.getAttribute('data-page'), 10) || 1;
      load();
      var top = feed.getBoundingClientRect().top + window.pageYOffset - 80;
      window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
    });

    chipsEl.addEventListener('click', function (e) {
      var b = e.target.closest('.cat');
      if (!b) return;
      var id = b.getAttribute('data-id');
      state.category = state.category === id ? '' : id; // click again to clear
      chipsEl.querySelectorAll('.cat').forEach(function (c) {
        var on = c.getAttribute('data-id') === state.category;
        c.classList.toggle('is-active', on);
        c.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      state.page = 1;
      load();
    });

    // 4 gigs per page on phones, 8 on bigger screens
    function onResize() {
      var per = mq.matches ? 4 : 8;
      if (per === state.per) return;
      var firstIndex = (state.page - 1) * state.per;
      state.per = per;
      state.page = Math.floor(firstIndex / per) + 1;
      load();
    }
    if (mq.addEventListener) mq.addEventListener('change', onResize);
    else if (mq.addListener) mq.addListener(onResize);

    api('get_categories').then(function (r) {
      if (!r.ok) return;
      chipsEl.innerHTML = r.data.categories.map(catCardHtml).join('');   // the original categories only, one row
    });

    load();
  }

  /* ===================================================================
     3. GIG.PHP - GIG PAGE
     =================================================================== */
  function sliderHtml(images) {
    if (!images.length) {
      return '<div class="slider"><div class="slides"><div class="slide">[GIG IMAGE]</div></div></div>';
    }
    var many = images.length > 1;
    return '<div class="slider"><div class="slides" tabindex="0">' +
      images.map(function (src, i) {
        return '<div class="slide" data-label="Image not available">' +
          imgTag(src, 'Gig image ' + (i + 1) + ' of ' + images.length, i < 2) + '</div>';
      }).join('') + '</div>' +
      (many ? '<button type="button" class="sl-btn sl-prev" aria-label="Previous image">&lsaquo;</button>' +
        '<button type="button" class="sl-btn sl-next" aria-label="Next image">&rsaquo;</button>' +
        '<div class="dots">' + images.map(function (src, i) {
          return '<button type="button" class="dot' + (i === 0 ? ' on' : '') + '" aria-label="Image ' + (i + 1) + '"></button>';
        }).join('') + '</div>' : '') + '</div>';
  }

  function packagesHtml(packages) {
    if (!packages.length) return stateHtml('No packages yet', 'The seller has not added packages for this gig.');
    return '<div class="pkgs">' + packages.map(function (p) {
      return '<label class="p"><span class="ph"><span class="pn">' +
        '<input type="radio" name="package" value="' + esc(p.key) + '"><b>' + esc(p.name) + '</b></span>' +
        '<span class="n">' + esc(money(p.price)) + '</span></span>' +
        (p.delivery ? '<span class="dl">' + esc(p.delivery) + ' delivery</span>' : '') +
        '<span class="f">' + p.features.map(function (f) { return '<span>&#10003; ' + esc(f) + '</span>'; }).join('') + '</span>' +
        '</label>';
    }).join('') + '</div>' +
      '<p class="hint" id="pkgHint">Select a package to place your order.</p>' +
      '<button type="submit" class="btn cta" id="orderBtn" disabled>Order Now</button>';
  }

  function gigHtml(s) {
    return '<div class="detail"><div class="main">' +
      '<h1>' + esc(s.title) + '</h1>' +
      '<div class="meta">' + esc(s.seller_name) + ' &middot; Top rated seller</div>' +
      sliderHtml(s.images) +
      '<h2>About this gig</h2><p class="about">' + textHtml(s.description) + '</p></div>' +
      '<form class="side" id="orderForm" method="get" action="' + esc(base + 'order') + '">' +
      '<input type="hidden" name="id" value="' + esc(s.id) + '">' +
      '<h2>Choose your package</h2>' + packagesHtml(s.packages) + '</form></div>';
  }

  // Image slider: on the last image the next button goes back to the first one
  // (and the previous button on the first image goes to the last one).
  function setupSlider() {
    var slides = document.querySelector('.slides');
    if (!slides) return;
    var dots = document.querySelectorAll('.dot');
    var prev = document.querySelector('.sl-prev');
    var next = document.querySelector('.sl-next');
    var total = slides.children.length;

    function current() { return Math.round(slides.scrollLeft / slides.clientWidth); }
    function goTo(i) { slides.scrollTo({ left: i * slides.clientWidth, behavior: 'smooth' }); }
    function goNext() { var c = current(); goTo(c >= total - 1 ? 0 : c + 1); }
    function goPrev() { var c = current(); goTo(c <= 0 ? total - 1 : c - 1); }

    if (prev) prev.addEventListener('click', goPrev);
    if (next) next.addEventListener('click', goNext);
    dots.forEach(function (d, i) { d.addEventListener('click', function () { goTo(i); }); });
    slides.addEventListener('scroll', function () {
      var c = current();
      dots.forEach(function (d, i) { d.classList.toggle('on', i === c); });
    }, { passive: true });
    slides.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { e.preventDefault(); goNext(); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); goPrev(); }
    });
  }

  // Order Now button: shown but disabled until a package is selected
  function setupPackages() {
    var form = $('orderForm');
    var radios = document.querySelectorAll('input[name="package"]');
    var orderBtn = $('orderBtn');
    var hint = $('pkgHint');
    if (!form || !radios.length || !orderBtn) return;

    function chosen() { return document.querySelector('input[name="package"]:checked'); }
    function sync() {
      var c = chosen();
      orderBtn.disabled = !c;          // enabled only after a package is selected
      if (hint) hint.hidden = !!c;
    }
    radios.forEach(function (r) { r.addEventListener('change', sync); });
    window.addEventListener('pageshow', sync); // browser Back button
    form.addEventListener('submit', function (e) {
      var c = chosen();
      e.preventDefault();
      if (c) window.location.href = orderUrl(form.elements.id.value, c.value); // clean URL
    });
    sync();
  }

  function loadRelated(id, gridId, wrapId) {
    api('get_related', { id: id, limit: 4 }).then(function (r) {
      if (!r.ok || !r.data.services.length) return;
      $(gridId).innerHTML = r.data.services.map(cardHtml).join('');
      $(wrapId).hidden = false;
    });
  }

  function initGig() {
    var root = $('gigRoot');
    var id = pageData('id');
    if (!/^[a-z0-9]{10}$/.test(id)) {   // public id of the gig
      root.innerHTML = stateHtml('Gig not found', 'This gig may have been removed or the link is wrong.');
      return;
    }
    api('get_service', { id: id }).then(function (r) {
      if (!r.ok) {
        root.innerHTML = stateHtml(r.status === 404 ? 'Gig not found' : 'Something went wrong', r.message);
        return;
      }
      var s = r.data.service;
      root.innerHTML = gigHtml(s);
      setupSlider();
      setupPackages();
      loadRelated(s.id, 'related', 'relatedWrap');
    });
  }

  /* ===================================================================
     4. ORDER-CONFIRM.PHP - ORDER CONFIRM PAGE
     =================================================================== */
  function initOrder() {
    var boxes = $('orderBoxes'), waBtn = $('waBtn'), img = $('orderImg');
    var id = pageData('id');
    function fail(title, text) {
      boxes.className = '';
      boxes.innerHTML = stateHtml(title, text);
    }
    if (!/^[a-z0-9]{10}$/.test(id)) {   // public id of the gig
      fail('Order not found', 'Please choose a gig and a package first.');
      return;
    }
    api('get_order', { id: id, package: pageData('package') }).then(function (r) {
      if (!r.ok) {
        fail(r.status === 404 ? 'Order not found' : 'Could not prepare your order', r.message);
        return;
      }
      var o = r.data.order;
      if (o.service.image) {
        img.setAttribute('data-label', 'Image not available');
        img.innerHTML = imgTag(o.service.image, o.service.title, true);
      }
      boxes.innerHTML =
        '<div class="box"><div class="lbl">ORDER SUMMARY</div>' +
        '<b>' + esc(o.service.title) + '</b><br>' +
        'Package: ' + esc(o.package.name) + '<br>' +
        (o.package.delivery ? 'Delivery: ' + esc(o.package.delivery) + '<br>' : '') +
        '<b>Total: ' + esc(money(o.package.price)) + '</b></div>' +
        '<div class="msg"><div class="lbl">MESSAGE TO SELLER ON WHATSAPP</div>' + textHtml(o.message) + '</div>';
      waBtn.href = o.wa_link;
      waBtn.hidden = false;
      loadRelated(o.service.id, 'moreGigs', 'moreWrap');
    });
  }

  /* ===================================================================
     5. NAVBAR ACCOUNT MENU + SIGN OUT
     =================================================================== */
  function postJson(action, body) {
    return fetch(base + 'apis/account-api.php?action=' + encodeURIComponent(action), {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(body || {})
    }).then(function (res) {
      return res.text().then(function (text) {
        var d = null;
        try { d = JSON.parse(text); } catch (e) { /* not JSON */ }
        if (!d) return { ok: false, status: res.status, message: 'Unexpected response from the server. Please try again.', data: null };
        return { ok: res.ok && d.status === 'success', status: res.status, message: d.message || '', data: d.data || null };
      });
    }).catch(function () {
      return { ok: false, status: 0, message: 'Network error. Check your connection and try again.', data: null };
    });
  }

  function initNavMenu() {
    var btn = $('acctBtn'), menu = $('acctMenu'), out = $('logoutBtn');
    if (!btn || !menu) return;
    function set(open) {
      menu.hidden = !open;
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    btn.addEventListener('click', function (e) { e.stopPropagation(); set(menu.hidden); });
    document.addEventListener('click', function (e) {
      if (!menu.hidden && !e.target.closest('.acct')) set(false);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !menu.hidden) { set(false); btn.focus(); }
    });
    out.addEventListener('click', function () {
      out.disabled = true;
      out.textContent = 'Signing out\u2026';
      postJson('logout').then(function () { window.location.reload(); });
    });
  }

  /* ===================================================================
     6. ACCOUNT/SIGN-IN.PHP - SIGN IN WITH EMAIL + ONE TIME CODE
     =================================================================== */
  function initAccount() {
    var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    var redirect = pageData('redirect') || base;
    var minutes = parseInt(pageData('minutes'), 10) || 10;
    var emailForm = $('emailForm'), otpForm = $('otpForm'), lead = $('authLead'), statusEl = $('authStatus');
    var emailInput = $('emailInput'), otpInput = $('otpInput');
    var sendBtn = $('sendBtn'), verifyBtn = $('verifyBtn'), resendBtn = $('resendBtn'), changeBtn = $('changeBtn');
    var email = '', timer = null, verifying = false;

    function status(text, kind) {
      statusEl.className = 'a-status' + (kind ? ' is-' + kind : '');
      statusEl.textContent = text || '';
    }
    function setBusy(btn, on, label) {
      if (on) { btn.dataset.label = btn.textContent; btn.textContent = label; }
      else if (btn.dataset.label) btn.textContent = btn.dataset.label;
      btn.disabled = on;
    }
    function cooldown(seconds) {
      clearInterval(timer);
      var left = seconds;
      resendBtn.disabled = true;
      (function tick() {
        if (left > 0) { resendBtn.textContent = 'Resend code in ' + left + 's'; left--; }
        else { clearInterval(timer); resendBtn.disabled = false; resendBtn.textContent = 'Resend code'; }
      })();
      timer = setInterval(function () {
        if (left > 0) { resendBtn.textContent = 'Resend code in ' + left + 's'; left--; }
        else { clearInterval(timer); resendBtn.disabled = false; resendBtn.textContent = 'Resend code'; }
      }, 1000);
    }
    function showOtp() {
      emailForm.hidden = true;
      otpForm.hidden = false;
      lead.textContent = 'Enter the code we sent to ' + email + '. It expires in ' + minutes + ' minutes.';
      otpInput.value = '';
      otpInput.focus();
    }
    function requestCode(fromResend) {
      var btn = fromResend ? resendBtn : sendBtn;
      setBusy(btn, true, 'Sending\u2026');
      status('', '');
      return postJson('request_otp', { email: email }).then(function (r) {
        if (fromResend) { btn.disabled = false; btn.textContent = 'Resend code'; } else setBusy(btn, false);
        if (r.ok) {
          showOtp();
          status('We sent a code to ' + email + '. Check your inbox (and spam).', 'info');
          cooldown((r.data && r.data.cooldown) || 60);
        } else {
          status(r.message || 'Could not send the code.', 'err');
          if (r.status === 429 && r.data === null) { /* message already explains the wait */ }
        }
        return r;
      });
    }

    emailForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var v = emailInput.value.trim().toLowerCase();
      emailInput.removeAttribute('aria-invalid');
      if (!EMAIL_RE.test(v)) {
        emailInput.setAttribute('aria-invalid', 'true');
        status('Please enter a valid email address.', 'err');
        emailInput.focus();
        return;
      }
      email = v;
      requestCode(false);
    });

    function verify() {
      if (verifying) return;
      var code = otpInput.value.replace(/\D+/g, '');
      otpInput.removeAttribute('aria-invalid');
      if (code.length !== 6) {
        otpInput.setAttribute('aria-invalid', 'true');
        status('Please enter the 6 digit code.', 'err');
        otpInput.focus();
        return;
      }
      verifying = true;
      setBusy(verifyBtn, true, 'Signing in\u2026');
      status('', '');
      postJson('verify_otp', { email: email, code: code }).then(function (r) {
        verifying = false;
        if (r.ok) {
          status(r.message || 'Signed in.', 'ok');
          window.location.href = redirect;
          return;
        }
        setBusy(verifyBtn, false);
        otpInput.setAttribute('aria-invalid', 'true');
        status(r.message || 'Could not sign in.', 'err');
        otpInput.select();
      });
    }
    otpForm.addEventListener('submit', function (e) { e.preventDefault(); verify(); });
    otpInput.addEventListener('input', function () {
      otpInput.value = otpInput.value.replace(/\D+/g, '').slice(0, 6);
      if (otpInput.value.length === 6) verify();   // sign in as soon as the 6th digit is typed
    });
    resendBtn.addEventListener('click', function () { requestCode(true); });
    changeBtn.addEventListener('click', function () {
      clearInterval(timer);
      otpForm.hidden = true;
      emailForm.hidden = false;
      lead.textContent = 'Enter your email and we will send you a 6 digit code to sign in. No password needed.';
      status('', '');
      emailInput.focus();
    });
    emailInput.focus();
  }

  /* ===================================================================
     7. CREATE.PHP - CREATE A GIG
        - images are cropped to 16:9, scaled to max 1280px wide and
          compressed in the browser until each one is smaller than 1 MB
        - everything is sent to apis/posts-api.php as multipart/form-data
          (image[] = the files, packages = JSON text with the 5 packages)
          The server saves the files in upload/services and stores the
          list of paths as a JSON array in services.images
     =================================================================== */
  function initCreate() {
    var form = $('gigForm');
    if (!form) return;
    var MAX_IMAGES = parseInt(pageData('max-images'), 10) || 10;
    // Images are uploaded exactly as they are (original quality - nothing is resized, cropped or compressed).
    var MAX_IMAGE_MB = parseFloat(form.getAttribute('data-max-image-mb')) || 10;   // what this server accepts (set in components/gig-form.php)
    var MAX_IMAGE_BYTES = MAX_IMAGE_MB * 1024 * 1024;
    var uploadBox = $('uploadBox'), fileInput = $('fileInput'), thumbs = $('thumbs');
    var statusEl = $('formStatus'), publishBtn = $('publishBtn');
    var images = [];                                // [{ id, file, url, name, staged }]  (staged = answer of upload_image)
    var seq = 0, busy = 0, publishing = false;
    var isEdit = pageData('mode') === 'edit', editId = pageData('gig-id');      // edit.php: change one of your own gigs
    if (isEdit) {                                                              // images that are already saved: { existing, path, url }
      try {
        JSON.parse(pageData('images') || '[]').forEach(function (p) { images.push({ id: ++seq, existing: true, path: p, url: assetUrl(p) }); });
      } catch (err) { /* no images */ }
    }

    /* status line under the form; every error goes to the pop up alert (showAlert) instead */
    function status(text, kind) {
      if (kind === 'err' && text) {
        statusEl.className = 'a-status';
        statusEl.textContent = '';
        showAlert(text);
        return;
      }
      statusEl.className = 'a-status' + (kind ? ' is-' + kind : '');
      statusEl.textContent = text || '';
    }

    function renderThumbs() {
      thumbs.innerHTML = images.map(function (im, i) {
        return '<div class="thumb-item" data-id="' + im.id + '">' +
          '<div class="thumb"><img src="' + esc(im.url) + '" alt="Image ' + (i + 1) + '"></div>' +
          '<div class="thumb-bar">' + (i === 0 ? '<span class="thumb__cover">Cover</span>' : '<span class="thumb__no">Image ' + (i + 1) + '</span>') +
          '<button type="button" class="thumb__x" data-remove="' + im.id + '" aria-label="Remove image ' + (i + 1) + '">Remove</button></div>' +
          '</div>';
      }).join('');
      uploadBox.classList.toggle('is-full', images.length >= MAX_IMAGES);
    }

    // The chosen files are only checked here (type and size). They are uploaded when you press Publish / Save changes.
    function addFiles(list) {
      var files = Array.prototype.slice.call(list || []);
      if (!files.length) return;
      var room = MAX_IMAGES - images.length;
      if (room <= 0) { status('You can add at most ' + MAX_IMAGES + ' images.', 'err'); return; }
      var skipped = files.length > room;
      files = files.slice(0, room);
      var bad = 0, big = 0;
      files.forEach(function (file) {
        if (!/^image\/(jpeg|png|gif|webp)$/i.test(file.type)) { bad++; return; }
        if (file.size > MAX_IMAGE_BYTES) { big++; return; }
        images.push({ id: ++seq, file: file, url: URL.createObjectURL(file), name: file.name });
      });
      renderThumbs();
      var msg = [];
      if (bad) msg.push(bad + ' file(s) were not valid images (use JPG, PNG, WEBP or GIF).');
      if (big) msg.push(big + ' image(s) are bigger than ' + MAX_IMAGE_MB + ' MB, which is the most this server accepts for one image.');
      if (skipped) msg.push('Only ' + MAX_IMAGES + ' images are allowed.');
      status(msg.join(' '), msg.length ? 'err' : '');
    }

    // Uploads ONE image to apis/posts-api.php?action=upload_image (original file, with a progress percentage)
    function uploadImage(file, onProgress) {
      return new Promise(function (resolve) {
        var fd = new FormData();
        fd.append('file', file, file.name);
        var xhr = new XMLHttpRequest();
        xhr.open('POST', base + 'apis/posts-api.php?action=upload_image');
        xhr.withCredentials = true;
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.upload.onprogress = function (e) { if (e.lengthComputable && onProgress) onProgress(Math.round(e.loaded / e.total * 100)); };
        xhr.onload = function () {
          var d = null;
          try { d = JSON.parse(xhr.responseText); } catch (err) { /* not JSON */ }
          if (!d) return resolve({ ok: false, status: xhr.status, message: 'Unexpected response from the server (' + xhr.status + '). The image may be bigger than the server allows.' });
          resolve({ ok: xhr.status >= 200 && xhr.status < 300 && d.status === 'success', status: xhr.status, message: d.message || '', data: d.data || null });
        };
        xhr.onerror = function () { resolve({ ok: false, status: 0, message: 'Network error. Check your connection and try again.' }); };
        xhr.send(fd);
      });
    }

    // Uploads every new image one after the other. An image that is already uploaded (staged) is not sent again when you retry.
    function uploadPending() {
      var list = images.filter(function (im) { return !im.existing && !im.staged; });
      var n = 0, total = list.length;
      return list.reduce(function (chain, im) {
        return chain.then(function () {
          n++;
          var label = 'Uploading image ' + n + ' of ' + total;
          status(label + '\u2026', 'info');
          return uploadImage(im.file, function (pc) { status(label + ' (' + pc + '%)\u2026', 'info'); }).then(function (r) {
            if (!r.ok) { var err = new Error(r.message || 'Could not upload the image.'); err.wx = true; err.status = r.status; throw err; }
            im.staged = { p: r.data.path, t: r.data.token };
          });
        });
      }, Promise.resolve());
    }

    uploadBox.addEventListener('click', function () { fileInput.click(); });
    uploadBox.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fileInput.click(); }
    });
    ['dragenter', 'dragover'].forEach(function (ev) {
      uploadBox.addEventListener(ev, function (e) { e.preventDefault(); uploadBox.classList.add('is-drag'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
      uploadBox.addEventListener(ev, function (e) { e.preventDefault(); uploadBox.classList.remove('is-drag'); });
    });
    uploadBox.addEventListener('drop', function (e) { addFiles(e.dataTransfer && e.dataTransfer.files); });
    fileInput.addEventListener('change', function () { addFiles(fileInput.files); fileInput.value = ''; });
    thumbs.addEventListener('click', function (e) {
      var b = e.target.closest('[data-remove]');
      if (!b) return;
      var id = parseInt(b.getAttribute('data-remove'), 10);
      images = images.filter(function (im) {
        if (im.id === id) URL.revokeObjectURL(im.url);
        return im.id !== id;
      });
      renderThumbs();
    });

    if (isEdit) renderThumbs();

    /* ---- "+" button: add / delete your own categories (pop up) ---- */
    var catSelect = $('gigCategory'), catModal = $('catModal'), catName = $('catName');
    var catStatus = $('catStatus'), catList = $('catList'), addCatBtn = $('addCatBtn'), catAddBtn = $('catAddBtn');
    var lastFocus = null;

    function catMsg(text, kind) {
      catStatus.className = 'a-status' + (kind ? ' is-' + kind : '');
      catStatus.textContent = text || '';
    }

    function ownOptions() {
      return Array.prototype.filter.call(catSelect.options, function (o) { return o.getAttribute('data-own') === '1'; });
    }

    function renderCatList() {
      var own = ownOptions();
      catList.innerHTML = own.length ? own.map(function (o) {
        return '<li class="cat-item"><span>' + esc(o.textContent) + '</span>' +
          '<button type="button" class="cat-del" data-del="' + esc(o.value) + '" aria-label="Delete category ' + esc(o.textContent) + '">Delete</button></li>';
      }).join('') : '<li class="cat-empty">You have not added any categories yet.</li>';
    }

    function findOption(id) {
      for (var i = 0; i < catSelect.options.length; i++) {
        if (catSelect.options[i].value === String(id)) return catSelect.options[i];
      }
      return null;
    }

    function addOption(id, name, own) {
      var opt = findOption(id);
      if (opt) return opt;
      opt = document.createElement('option');
      opt.value = String(id);
      opt.textContent = name;
      if (own) opt.setAttribute('data-own', '1');
      var placed = false;
      for (var i = 1; i < catSelect.options.length; i++) {          // keep the list in A-Z order
        if (catSelect.options[i].textContent.localeCompare(name, undefined, { sensitivity: 'base' }) > 0) {
          catSelect.insertBefore(opt, catSelect.options[i]); placed = true; break;
        }
      }
      if (!placed) catSelect.appendChild(opt);
      return opt;
    }

    function openCatModal() {
      lastFocus = document.activeElement;
      renderCatList();
      catMsg('');
      catName.value = '';
      catModal.hidden = false;
      document.body.style.overflow = 'hidden';
      catName.focus();
    }

    function closeCatModal() {
      catModal.hidden = true;
      document.body.style.overflow = '';
      if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    function goSignIn() {
      window.location.href = base + 'sign-in?redirect=' + encodeURIComponent(base + 'create');
    }

    function submitCategory() {
      var name = catName.value.replace(/\s+/g, ' ').trim();
      if (name.length < 2) {
        showAlert('Please type a category name (at least 2 letters).', function () { catName.focus(); });
        return;
      }
      catAddBtn.disabled = true;
      catMsg('Adding\u2026', 'info');
      postApi('add_category', { name: name }).then(function (r) {
        catAddBtn.disabled = false;
        catMsg('');
        if (r.status === 401) { goSignIn(); return; }
        if (!r.ok) { showAlert(r.message || 'Could not add the category.', function () { catName.focus(); }); return; }
        addOption(r.data.id, r.data.name, r.data.own);
        catSelect.value = String(r.data.id);                          // choose it for this gig
        catSelect.removeAttribute('aria-invalid');
        closeCatModal();
        showAlert(r.data.existing
          ? '\u201C' + r.data.name + '\u201D is already in the list. It is selected for this gig.'
          : 'Category \u201C' + r.data.name + '\u201D was added and selected.',
          null, { kind: 'success', title: r.data.existing ? 'Already in the list' : 'Category added' });
      }).catch(function () {
        catAddBtn.disabled = false;
        catMsg('');
        showAlert('Network error. Please try again.');
      });
    }

    function deleteCategory(id) {
      var opt = findOption(id);
      if (!opt) return;
      var label = opt.textContent;
      showConfirm('Delete the category \u201C' + label + '\u201D?\n\nGigs you already published in it will be moved to \u201COther\u201D.',
        { title: 'Delete category?', okText: 'Delete', danger: true }, function () {
          postApi('delete_category', { id: id }).then(function (r) {
            if (r.status === 401) { goSignIn(); return; }
            if (!r.ok) { showAlert(r.message || 'Could not delete the category.'); return; }
            var wasSelected = catSelect.value === String(id);
            if (opt.parentNode) opt.parentNode.removeChild(opt);
            if (r.data && r.data.moved && r.data.other) addOption(r.data.other.id, r.data.other.name, false);
            if (wasSelected) catSelect.value = '';
            renderCatList();
            showAlert('Category \u201C' + label + '\u201D was deleted.', null, { kind: 'success', title: 'Category deleted' });
          }).catch(function () { showAlert('Network error. Please try again.'); });
        });
    }

    addCatBtn.addEventListener('click', openCatModal);
    catAddBtn.addEventListener('click', submitCategory);
    catName.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); submitCategory(); }
    });
    catList.addEventListener('click', function (e) {
      var b = e.target.closest('[data-del]');
      if (b) deleteCategory(b.getAttribute('data-del'));
    });
    catModal.addEventListener('click', function (e) {
      if (e.target === catModal || e.target.closest('[data-close-cat]')) closeCatModal();
    });
    document.addEventListener('keydown', function (e) {
      if (catModal.hidden) return;
      if (e.key === 'Escape') { closeCatModal(); return; }
      if (e.key === 'Tab') {                                          // keep the keyboard focus inside the pop up
        var f = catModal.querySelectorAll('button:not([disabled]), input');
        if (!f.length) return;
        var first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });

    function fieldValue(id) { return $(id).value.trim(); }

    // Sri Lankan mobile numbers only: +94 77 123 4567, 94771234567, 0094771234567, 077 123 4567 (070 - 078)
    function lkMobile(raw) {
      var m = /^(?:\+94|0094|94|0)(7[0-8]\d{7})$/.exec(String(raw || '').replace(/[\s\-().]+/g, ''));
      return m ? '94' + m[1] : '';
    }

    function collectPackages() {
      var out = [];
      var cards = form.querySelectorAll('.pk-card');
      for (var i = 0; i < cards.length; i++) {
        var c = cards[i];
        out.push({
          price: c.querySelector('[name^="price"]').value,
          days: c.querySelector('[name^="days"]').value,
          features: c.querySelector('[name^="features"]').value.split(/\r?\n/).map(function (x) { return x.trim(); }).filter(Boolean)
        });
      }
      return out;
    }

    function validate() {
      var bad = null;
      function need(el, msg) { if (!bad) { bad = { el: el, msg: msg }; } }
      form.querySelectorAll('[aria-invalid]').forEach(function (el) { el.removeAttribute('aria-invalid'); });
      var name = fieldValue('sellerName');
      if (name.length < 2) need($('sellerName'), 'Please enter your name.');
      if (!fieldValue('sellerMobile')) need($('sellerMobile'), 'Please enter your mobile number.');
      else if (!lkMobile(fieldValue('sellerMobile'))) need($('sellerMobile'), 'Invalid mobile number. Use a Sri Lankan mobile number that starts with +94 or 07 (070 to 078), for example +94 77 123 4567 or 077 123 4567.');
      if (!fieldValue('gigTitle')) need($('gigTitle'), 'Please enter a title.');
      if (!$('gigCategory').value) need($('gigCategory'), 'Please select a category.');
      if (!fieldValue('gigDescription')) need($('gigDescription'), 'Please write something in the description.');
      if (!images.length) need(uploadBox, 'Please add at least one image.');
      form.querySelectorAll('.pk-card').forEach(function (c) {
        var label = c.querySelector('h3').textContent;
        var price = c.querySelector('[name^="price"]'), days = c.querySelector('[name^="days"]'), feat = c.querySelector('[name^="features"]');
        if (!(parseFloat(price.value) > 0)) need(price, 'Please enter a price for the ' + label + ' package.');
        var d = parseInt(days.value, 10);
        if (!(d >= 1 && d <= 90)) need(days, 'Please enter delivery days (1 to 90) for the ' + label + ' package.');
        if (!feat.value.trim()) need(feat, 'Please add at least one feature to the ' + label + ' package.');
      });
      if (bad) {
        if (bad.el !== uploadBox) bad.el.setAttribute('aria-invalid', 'true');
        // pop up alert; when it is closed the page scrolls to the field that needs attention
        showAlert(bad.msg, function () {
          bad.el.scrollIntoView({ behavior: 'smooth', block: 'center' });
          if (bad.el.focus) bad.el.focus({ preventScroll: true });
        });
        return false;
      }
      return true;
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (publishing) return;
      if (!validate()) return;
      publishing = true;
      publishBtn.disabled = true;
      publishBtn.textContent = isEdit ? 'Saving\u2026' : 'Publishing\u2026';

      function done(msg, httpStatus) {
        publishing = false;
        publishBtn.disabled = false;
        publishBtn.textContent = isEdit ? 'Save changes' : 'Publish';
        if (httpStatus === 401) {
          window.location.href = base + 'sign-in?redirect=' + encodeURIComponent(window.location.pathname);
          return;
        }
        status(msg, 'err');
      }

      // 1) upload the new images one by one (original quality)  2) save the gig with the list of images
      uploadPending().then(function () {
        status(isEdit ? 'Saving your changes\u2026' : 'Publishing your gig\u2026', 'info');
        var fd = new FormData();
        fd.append('name', fieldValue('sellerName'));
        fd.append('mobile', fieldValue('sellerMobile'));
        fd.append('title', fieldValue('gigTitle'));
        fd.append('category_id', $('gigCategory').value);
        fd.append('description', $('gigDescription').value);
        fd.append('packages', JSON.stringify(collectPackages()));
        if (isEdit) {
          fd.append('id', editId);
          // image_order: an old image as its path, a new image as the answer of upload_image - in the order shown on the form
          fd.append('image_order', JSON.stringify(images.map(function (im) { return im.existing ? im.path : im.staged; })));
        } else {
          fd.append('images', JSON.stringify(images.map(function (im) { return im.staged; })));
        }
        return fetch(base + 'apis/posts-api.php?action=' + (isEdit ? 'update_post' : 'create_post'), {
          method: 'POST',
          credentials: 'same-origin',
          headers: { Accept: 'application/json' },
          body: fd
        }).then(function (res) {
          return res.text().then(function (text) {
            var d = null;
            try { d = JSON.parse(text); } catch (err) { /* not JSON */ }
            if (!d) return { ok: false, status: res.status, message: 'Unexpected response from the server (' + res.status + '). Please try again.' };
            return { ok: res.ok && d.status === 'success', status: res.status, message: d.message || '', data: d.data || null };
          });
        });
      }).then(function (r) {
        if (r.ok && isEdit) {
          showAlert('Your gig was updated.', function () { window.location.href = gigUrl(r.data.id); }, { kind: 'success', title: 'Changes saved' });
          return;
        }
        if (r.ok) {
          status('Your gig is published. Opening it\u2026', 'ok');
          window.location.href = gigUrl(r.data.id);
          return;
        }
        done(r.message || 'Could not publish your gig.', r.status);
      }).catch(function (err) {
        if (err && err.wx) done(err.message, err.status);
        else done('Network error. Check your connection and try again.');
      });
    });
  }

  /* ===================================================================
     START
     =================================================================== */
  var pageEl = document.querySelector('[data-page]');
  var page = pageEl ? pageEl.getAttribute('data-page') : '';
  if (page === 'home') initHome();
  else if (page === 'gig') initGig();
  else if (page === 'order') initOrder();
  else if (page === 'account') initAccount();
  else if (page === 'create') initCreate();
  initNavMenu();
})();