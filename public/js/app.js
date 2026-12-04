/* FILE: /public/js/app.js */
/* GlowLab — vanilla JavaScript, no external libraries.
   Hamburger menu, live search, AJAX cart / wishlist, quantity steppers,
   shade swatches, discount code, checkout payment toggle, delete confirms.
   Every lookup is null-guarded so missing markup never throws. */
(function () {
  'use strict';

  /* ---------- helpers ---------- */
  function $(selector, context) {
    return (context || document).querySelector(selector);
  }
  function $all(selector, context) {
    return Array.prototype.slice.call((context || document).querySelectorAll(selector));
  }
  function baseUrl() {
    var meta = document.querySelector('meta[name="base-url"]');
    if (meta && meta.getAttribute('content')) {
      var b = meta.getAttribute('content');
      return b.charAt(b.length - 1) === '/' ? b : b + '/';
    }
    return '';
  }
  function glUrl(path) {
    var b = baseUrl();
    return b ? b + path : path;
  }
  function csrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.getAttribute('content')) {
      return meta.getAttribute('content');
    }
    var input = document.querySelector('input[name="_csrf"]');
    return input ? input.value : '';
  }
  function postJson(url, data) {
    var body = new FormData();
    Object.keys(data || {}).forEach(function (key) {
      body.append(key, data[key]);
    });
    body.append('_csrf', csrfToken());
    return fetch(url, {
      method: 'POST',
      body: body,
      headers: { 'X-CSRF-Token': csrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin'
    }).then(function (res) {
      return res.text().then(function (text) {
        try { return JSON.parse(text); } catch (e) { return { success: false, message: 'Unexpected server response.' }; }
      });
    });
  }
  function setCartCount(count) {
    $all('.cart-count, #cart-count').forEach(function (el) {
      el.textContent = count;
      el.style.display = count > 0 ? '' : 'none';
    });
  }
  function showToast(message, isError) {
    var toast = document.createElement('div');
    toast.className = 'alert ' + (isError ? 'alert-error' : 'alert-success') + ' js-toast';
    toast.setAttribute('role', 'status');
    toast.textContent = message;
    toast.style.cssText = 'position:fixed;left:50%;bottom:20px;transform:translateX(-50%);z-index:400;max-width:90vw;box-shadow:0 8px 30px rgba(43,43,43,.2);';
    document.body.appendChild(toast);
    window.setTimeout(function () {
      if (toast.parentNode) { toast.parentNode.removeChild(toast); }
    }, 3500);
  }

  /* ---------- hamburger menu ---------- */
  var navToggle = document.getElementById('nav-toggle') || document.getElementById('hamburger');
  var mainNav = document.getElementById('main-nav');
  if (navToggle && mainNav) {
    navToggle.addEventListener('click', function (e) {
      e.preventDefault();
      var open = mainNav.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      navToggle.classList.toggle('open', open);
    });
    $all('a', mainNav).forEach(function (link) {
      link.addEventListener('click', function () {
        if (window.innerWidth < 768) {
          mainNav.classList.remove('open');
          navToggle.setAttribute('aria-expanded', 'false');
          navToggle.classList.remove('open');
        }
      });
    });
    document.addEventListener('click', function (e) {
      if (mainNav.classList.contains('open') && !mainNav.contains(e.target) && e.target !== navToggle && !navToggle.contains(e.target)) {
        mainNav.classList.remove('open');
        navToggle.setAttribute('aria-expanded', 'false');
        navToggle.classList.remove('open');
      }
    });
  }

  /* ---------- live search suggestions (debounced) ---------- */
  var searchInput = document.getElementById('live-search') || document.querySelector('.header-search input[type="search"], .header-search input[name="q"]');
  var searchBox = searchInput ? searchInput.closest('.header-search') : null;
  var suggestions = searchBox ? searchBox.querySelector('.search-suggestions') : null;
  if (searchInput && suggestions) {
    var searchTimer = null;
    var searchController = null;
    searchInput.addEventListener('input', function () {
      var q = searchInput.value.trim();
      window.clearTimeout(searchTimer);
      if (searchController) { searchController.abort(); }
      if (q.length < 2) {
        suggestions.classList.remove('open');
        suggestions.innerHTML = '';
        return;
      }
      searchTimer = window.setTimeout(function () {
        searchController = new AbortController();
        fetch(glUrl('api/search?q=' + encodeURIComponent(q)), {
          signal: searchController.signal,
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          credentials: 'same-origin'
        })
          .then(function (res) { return res.json(); })
          .then(function (data) {
            var items = (data && (data.results || data.products || data)) || [];
            if (!Array.isArray(items) || items.length === 0) {
              suggestions.innerHTML = '<div class="sugg-empty">No products found for &ldquo;' + q.replace(/</g, '&lt;') + '&rdquo;.</div>';
            } else {
              suggestions.innerHTML = items.slice(0, 6).map(function (item) {
                var img = item.image_url || item.image || '';
                var price = item.price_formatted || item.price || '';
                var name = String(item.name || '').replace(/</g, '&lt;');
                return '<a href="' + glUrl('product?id=' + encodeURIComponent(item.id)) + '">' +
                  (img ? '<img src="' + img.replace(/"/g, '') + '" alt="">' : '') +
                  '<span>' + name + '</span>' +
                  '<span class="sugg-price">' + price + '</span></a>';
              }).join('');
            }
            suggestions.classList.add('open');
          })
          .catch(function (err) {
            if (err && err.name === 'AbortError') { return; }
            suggestions.classList.remove('open');
          });
      }, 300);
    });
    document.addEventListener('click', function (e) {
      if (searchBox && !searchBox.contains(e.target)) {
        suggestions.classList.remove('open');
      }
    });
    searchInput.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { suggestions.classList.remove('open'); }
    });
  }

  /* ---------- AJAX add to cart ---------- */
  $all('form.js-add-cart, form.js-add-to-cart-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
      var originalText = submitBtn ? submitBtn.textContent : '';
      if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Adding...'; }
      var data = new FormData(form);
      fetch(form.getAttribute('action') || glUrl('cart/add'), {
        method: 'POST',
        body: data,
        headers: { 'X-CSRF-Token': csrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
      })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (json && json.success) {
            if (typeof json.cart_count !== 'undefined') { setCartCount(json.cart_count); }
            showToast(json.message || 'Added to cart.');
          } else {
            showToast((json && json.message) || 'Could not add to cart.', true);
          }
        })
        .catch(function () { showToast('Could not add to cart. Please try again.', true); })
        .finally(function () {
          if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = originalText; }
        });
    });
  });
  // Plain buttons that add to cart without a form (data-product-id).
  $all('[data-add-to-cart]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var productId = btn.getAttribute('data-product-id');
      var variantId = btn.getAttribute('data-variant-id') || '';
      var qtyInput = document.getElementById('qty-input');
      var qty = qtyInput ? qtyInput.value : '1';
      btn.disabled = true;
      postJson(btn.getAttribute('data-url') || glUrl('cart/add'), {
        product_id: productId, variant_id: variantId, quantity: qty
      })
        .then(function (json) {
          if (json && json.success) {
            if (typeof json.cart_count !== 'undefined') { setCartCount(json.cart_count); }
            showToast(json.message || 'Added to cart.');
          } else {
            showToast((json && json.message) || 'Could not add to cart.', true);
          }
        })
        .catch(function () { showToast('Could not add to cart. Please try again.', true); })
        .finally(function () { btn.disabled = false; });
    });
  });

  /* ---------- cart quantity update / remove (AJAX) ---------- */
  $all('form.js-cart-update').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var data = new FormData(form);
      fetch(form.getAttribute('action') || glUrl('cart/update'), {
        method: 'POST',
        body: data,
        headers: { 'X-CSRF-Token': csrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
      })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (json && json.success) {
            if (typeof json.cart_count !== 'undefined') { setCartCount(json.cart_count); }
            window.location.reload();
          } else {
            showToast((json && json.message) || 'Could not update the cart.', true);
          }
        })
        .catch(function () { showToast('Could not update the cart. Please try again.', true); });
    });
  });
  $all('form.js-cart-remove, button.js-cart-remove').forEach(function (el) {
    var handler = function (e) {
      e.preventDefault();
      var form = el.tagName === 'FORM' ? el : el.closest('form');
      if (!form) { return; }
      var data = new FormData(form);
      fetch(form.getAttribute('action') || glUrl('cart/remove'), {
        method: 'POST',
        body: data,
        headers: { 'X-CSRF-Token': csrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
      })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (json && json.success) {
            if (typeof json.cart_count !== 'undefined') { setCartCount(json.cart_count); }
            var row = form.closest('tr, .cart-item');
            if (row && row.parentNode) { row.parentNode.removeChild(row); }
            window.location.reload();
          } else {
            showToast((json && json.message) || 'Could not remove the item.', true);
          }
        })
        .catch(function () { showToast('Could not remove the item. Please try again.', true); });
    };
    if (el.tagName === 'FORM') { el.addEventListener('submit', handler); }
    else { el.addEventListener('click', handler); }
  });

  /* ---------- wishlist toggle (AJAX) ---------- */
  $all('.wishlist-btn, [data-wishlist-toggle], .js-wishlist-toggle').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      var productId = btn.getAttribute('data-product-id');
      if (!productId) { return; }
      postJson(btn.getAttribute('data-url') || glUrl('wishlist/toggle'), { product_id: productId })
        .then(function (json) {
          if (json && json.success) {
            var added = !!json.added;
            btn.classList.toggle('active', added);
            btn.setAttribute('aria-pressed', added ? 'true' : 'false');
            btn.textContent = added ? '♥' : '♡';
            showToast(json.message || (added ? 'Saved to your wishlist.' : 'Removed from your wishlist.'));
            if (btn.classList.contains('wishlist-page-remove') && !added) {
              var card = btn.closest('.product-card, tr, .wishlist-item');
              if (card && card.parentNode) { card.parentNode.removeChild(card); }
            }
          } else if (json && json.login_required) {
            window.location.href = glUrl('login');
          } else {
            showToast((json && json.message) || 'Could not update the wishlist.', true);
          }
        })
        .catch(function () { showToast('Could not update the wishlist. Please try again.', true); });
    });
  });

  /* ---------- quantity steppers ---------- */
  $all('.qty-stepper').forEach(function (stepper) {
    var input = stepper.querySelector('input[type="number"], input.qty-input');
    if (!input) { return; }
    var min = parseInt(input.getAttribute('min') || '1', 10);
    var max = parseInt(input.getAttribute('max') || '99', 10);
    $all('button', stepper).forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        var current = parseInt(input.value, 10);
        if (isNaN(current)) { current = min; }
        var action = btn.getAttribute('data-action') || btn.textContent.trim();
        if (action === 'inc' || action === '+') {
          current = Math.min(max, current + 1);
        } else if (action === 'dec' || action === '−' || action === '-') {
          current = Math.max(min, current - 1);
        }
        input.value = current;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        // Auto-submit cart quantity forms when the stepper lives in one.
        var cartForm = stepper.closest('form.js-cart-update');
        if (cartForm) {
          cartForm.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        }
      });
    });
  });

  /* ---------- shade swatches ---------- */
  var swatches = $all('.swatch');
  if (swatches.length > 0) {
    var variantInput = document.getElementById('variant-id') || document.querySelector('input[name="variant_id"]');
    var shadeName = document.getElementById('selected-shade-name');
    var priceEl = document.getElementById('product-price');
    swatches.forEach(function (swatch) {
      swatch.addEventListener('click', function () {
        swatches.forEach(function (s) { s.classList.remove('selected'); s.setAttribute('aria-pressed', 'false'); });
        swatch.classList.add('selected');
        swatch.setAttribute('aria-pressed', 'true');
        if (variantInput) { variantInput.value = swatch.getAttribute('data-variant-id') || ''; }
        if (shadeName) { shadeName.textContent = swatch.getAttribute('data-variant-name') || swatch.getAttribute('title') || ''; }
        var price = swatch.getAttribute('data-price');
        if (price && priceEl) { priceEl.textContent = price; }
        var stockNote = document.getElementById('variant-stock-note');
        var stock = swatch.getAttribute('data-stock');
        if (stockNote && stock !== null) {
          stockNote.textContent = parseInt(stock, 10) > 0 ? stock + ' in stock' : 'Out of stock for this shade';
        }
      });
    });
    // Pre-select the first swatch (or the one marked selected) on load.
    var preselected = document.querySelector('.swatch.selected') || swatches[0];
    if (preselected && !document.querySelector('.swatch.selected')) {
      preselected.click();
    } else if (preselected && variantInput && !variantInput.value) {
      variantInput.value = preselected.getAttribute('data-variant-id') || '';
    }
  }

  /* ---------- discount code (AJAX, falls back to a reload) ---------- */
  var discountForm = document.getElementById('discount-form');
  if (discountForm) {
    discountForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var codeInput = discountForm.querySelector('input[name="code"]');
      var code = codeInput ? codeInput.value.trim() : '';
      if (!code) { showToast('Please enter a discount code.', true); return; }
      var applyBtn = discountForm.querySelector('button[type="submit"]');
      if (applyBtn) { applyBtn.disabled = true; }
      fetch(discountForm.getAttribute('action') || glUrl('cart'), {
        method: 'POST',
        body: new FormData(discountForm),
        headers: { 'X-CSRF-Token': csrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
      })
        .then(function (res) { return res.text(); })
        .then(function () { window.location.reload(); })
        .catch(function () { window.location.reload(); });
    });
  }

  /* ---------- checkout payment method toggle ---------- */
  var codRadio = document.getElementById('payment-cod');
  var cardRadio = document.getElementById('payment-card');
  var cardFields = document.getElementById('card-fields');
  var codFields = document.getElementById('cod-fields');
  function syncPaymentFields() {
    var useCard = cardRadio && cardRadio.checked;
    if (cardFields) { cardFields.style.display = useCard ? '' : 'none'; }
    if (codFields) { codFields.style.display = useCard ? 'none' : ''; }
    if (cardFields) {
      $all('input, select', cardFields).forEach(function (field) {
        field.required = !!useCard;
        field.disabled = !useCard;
      });
    }
  }
  if (codRadio) { codRadio.addEventListener('change', syncPaymentFields); }
  if (cardRadio) { cardRadio.addEventListener('change', syncPaymentFields); }
  if (cardRadio || codRadio) { syncPaymentFields(); }

  /* ---------- delete confirmations ---------- */
  $all('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var message = form.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(message)) { e.preventDefault(); }
    });
  });
  $all('[data-confirm-link]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      var message = link.getAttribute('data-confirm-link') || 'Are you sure?';
      if (!window.confirm(message)) { e.preventDefault(); }
    });
  });

  /* ---------- admin chart: hover tooltip (title attr is the fallback) ---------- */
  $all('.chart-bar-wrap').forEach(function (bar) {
    bar.addEventListener('mouseenter', function () {
      bar.style.cursor = 'default';
    });
  });

  /* ---------- flash messages auto-dismiss ---------- */
  $all('.alert').forEach(function (alertBox) {
    if (alertBox.classList.contains('js-toast')) { return; }
    window.setTimeout(function () {
      if (alertBox.parentNode && alertBox.classList.contains('alert-success')) {
        alertBox.style.transition = 'opacity .5s ease';
        alertBox.style.opacity = '0';
        window.setTimeout(function () {
          if (alertBox.parentNode) { alertBox.parentNode.removeChild(alertBox); }
        }, 500);
      }
    }, 6000);
  });

  /* ---------- modal helpers (used by any [data-modal-open] trigger) ---------- */
  $all('[data-modal-open]').forEach(function (trigger) {
    trigger.addEventListener('click', function (e) {
      e.preventDefault();
      var modal = document.getElementById(trigger.getAttribute('data-modal-open'));
      if (modal) { modal.classList.add('open'); }
    });
  });
  $all('.modal').forEach(function (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target === modal) { modal.classList.remove('open'); }
    });
    $all('.modal-close', modal).forEach(function (btn) {
      btn.addEventListener('click', function () { modal.classList.remove('open'); });
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      $all('.modal.open').forEach(function (m) { m.classList.remove('open'); });
    }
  });
})();
