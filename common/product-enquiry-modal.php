<?php
/**
 * Product enquiry popup. Include it once, near the end of a page, before the scripts:
 *   <?php $enquiryProductId = (int) $product['id']; include('common/product-enquiry-modal.php'); ?>
 * Any link or button with the class "js-product-enquiry" opens it.
 * Optional on that element: data-product-id and data-product-name preselect a product.
 * The product list is NOT loaded with the page: the visitor searches (product-search.php).
 */

if (is_file(__DIR__ . '/../config/recaptcha.php')) {
  require_once __DIR__ . '/../config/recaptcha.php';
}
$peSiteKey = defined('RECAPTCHA_SITE_KEY') ? trim((string) RECAPTCHA_SITE_KEY) : '';
$peDefaultId = isset($enquiryProductId) ? (int) $enquiryProductId : 0;
$peDefaultLabel = '';

if ($peDefaultId > 0) {
  $peDefault = getActiveProductForEnquiry($peDefaultId);
  if ($peDefault) {
    $peDefaultLabel = trim($peDefault['product_name'] . (trim((string) $peDefault['grade']) !== '' ? ' ' . $peDefault['grade'] : ''));
  } else {
    $peDefaultId = 0;
  }
}

$peH = function ($value) {
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<style>
  .pe-overlay {
    position: fixed;
    inset: 0;
    z-index: 99999;
    display: none;
    align-items: flex-start;
    justify-content: center;
    padding: 30px 15px;
    overflow-y: auto;
    background: rgba(0, 0, 0, .65);
  }

  .pe-overlay.pe-open {
    display: flex;
  }

  .pe-dialog {
    position: relative;
    width: 100%;
    max-width: 720px;
    margin: auto;
    padding: 35px 30px 30px;
    background: #fff;
    border-bottom: 4px solid #279eff;
    border-radius: 0 0 40px 0;
    box-shadow: 0 10px 40px rgba(0, 0, 0, .3);
  }

  .pe-close {
    position: absolute;
    top: 10px;
    right: 14px;
    width: 38px;
    height: 38px;
    border: 0;
    background: transparent;
    font-size: 30px;
    line-height: 1;
    color: #333;
    cursor: pointer;
  }

  .pe-close:hover {
    color: #279eff;
  }

  .pe-title {
    margin: 0 0 6px;
    font-size: 30px;
    line-height: 34px;
    color: #111;
  }

  .pe-sub {
    margin: 0 0 20px;
    color: #666;
  }

  .pe-form .form-control {
    margin-bottom: 4px;
  }

  .pe-form .row>div {
    margin-bottom: 14px;
  }

  .pe-form .field-error {
    color: #dc3545;
    font-size: 13px;
    margin-top: 2px;
  }

  .pe-form .field-error:empty {
    display: none;
  }

  .pe-form .is-invalid {
    border-color: #dc3545;
  }

  .pe-form .alert {
    margin: 10px 0 0;
  }

  .pe-hp {
    position: absolute;
    left: -9999px;
    width: 1px;
    height: 1px;
    overflow: hidden;
  }

  body.pe-lock {
    overflow: hidden;
  }

  /* product search */
  .pe-search {
    position: relative;
  }

  .pe-search .form-control {
    padding-right: 38px;
  }

  .pe-clear {
    position: absolute;
    top: 6px;
    right: 8px;
    width: 30px;
    height: 30px;
    border: 0;
    background: transparent;
    font-size: 22px;
    line-height: 1;
    color: #888;
    cursor: pointer;
  }

  .pe-clear:hover {
    color: #dc3545;
  }

  .pe-list {
    position: absolute;
    left: 0;
    right: 0;
    top: 100%;
    z-index: 5;
    display: none;
    margin: 0;
    padding: 4px 0;
    list-style: none;
    max-height: 260px;
    overflow-y: auto;
    background: #fff;
    border: 1px solid #279eff;
    border-radius: 0 0 6px 6px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, .15);
  }

  .pe-list.pe-show {
    display: block;
  }

  .pe-list li {
    padding: 9px 14px;
    font-size: 15px;
    line-height: 1.4;
    color: #111;
    cursor: pointer;
  }

  .pe-list li.pe-active,
  .pe-list li:hover {
    background: #eaf5ff;
  }

  .pe-list li.pe-note {
    color: #777;
    cursor: default;
    background: #fff;
  }

  .pe-hint {
    margin-top: 3px;
    font-size: 12px;
    color: #777;
  }

  @media (max-width: 575px) {
    .pe-dialog {
      padding: 30px 18px 22px;
    }

    .pe-title {
      font-size: 24px;
      line-height: 28px;
    }
  }
</style>

<div class="pe-overlay" id="pe-overlay" aria-hidden="true">
  <div class="pe-dialog" role="dialog" aria-modal="true" aria-labelledby="pe-title">
    <button type="button" class="pe-close" id="pe-close" aria-label="Close">&times;</button>
    <h3 class="pe-title" id="pe-title">Product Enquiry</h3>
    <p class="pe-sub">Tell us what you need and our team will get back to you.</p>

    <form class="pe-form" id="pe-form" method="post" action="product-enquiry-submit.php" novalidate>
      <div class="row">
        <div class="col-sm-6">
          <input type="text" name="name" class="form-control" placeholder="Your name" aria-label="Your name"
            maxlength="150" autocomplete="name">
          <div class="field-error" data-error-for="name"></div>
        </div>
        <div class="col-sm-6">
          <input type="email" name="email" class="form-control" placeholder="Email address"
            aria-label="Email address" maxlength="150" autocomplete="email">
          <div class="field-error" data-error-for="email"></div>
        </div>
        <div class="col-sm-6">
          <input type="tel" name="phone" class="form-control" placeholder="Your Number" aria-label="Your Number"
            maxlength="30" autocomplete="tel">
          <div class="field-error" data-error-for="phone"></div>
        </div>
        <div class="col-sm-6">
          <input type="text" name="company_name" class="form-control" placeholder="Company Name"
            aria-label="Company Name" maxlength="255" autocomplete="organization">
          <div class="field-error" data-error-for="company_name"></div>
        </div>

        <!-- Product search: the visible box is NOT submitted, only the hidden product_id is -->
        <div class="col-12">
          <div class="pe-search">
            <input type="text" id="pe-product-input" class="form-control" placeholder="Search and select a product"
              aria-label="Select Product" maxlength="60" autocomplete="off" role="combobox" aria-expanded="false"
              aria-controls="pe-list" aria-autocomplete="list" value="<?= $peH($peDefaultLabel) ?>">
            <button type="button" class="pe-clear" id="pe-clear" aria-label="Clear product"
              <?= $peDefaultLabel === '' ? 'hidden' : '' ?>>&times;</button>
            <input type="hidden" name="product_id" id="pe-product-id" value="<?= $peDefaultId ?: '' ?>">
            <ul class="pe-list" id="pe-list" role="listbox"></ul>
          </div>
          <div class="pe-hint">Type at least 2 letters of the product name or CAS number.</div>
          <div class="field-error" data-error-for="product_id"></div>
        </div>

        <div class="col-12">
          <textarea name="message" rows="4" class="form-control" placeholder="Write Your Requirement"
            aria-label="Write Your Requirement" maxlength="2000"></textarea>
          <div class="field-error" data-error-for="message"></div>
        </div>

        <div class="pe-hp" aria-hidden="true">
          <label for="pe_hp_k7m2">Leave this field empty</label>
          <input type="text" name="hp_k7m2" id="pe_hp_k7m2" tabindex="-1" autocomplete="off">
        </div>

        <div class="col-12">
          <?php if ($peSiteKey !== ''): ?>
            <div id="pe-recaptcha"></div>
          <?php else: ?>
            <p class="field-error">The security check is not set up yet. Please try again later.</p>
          <?php endif; ?>
          <div class="field-error" data-error-for="captcha"></div>
        </div>

        <div class="col-md-6">
          <button type="submit" class="pbmit-btn pbmit-btn-shape-round w-100">
            <i class="form-btn-loader fa fa-circle-o-notch fa-spin fa-fw margin-bottom d-none"></i>
            <span>Send Enquiry</span>
          </button>
        </div>
        <div class="col-12" id="pe-message" aria-live="polite"></div>
      </div>
    </form>
  </div>
</div>

<?php if ($peSiteKey !== ''): ?>
  <script>
    var peCaptchaIsReady = false;
    function peCaptchaReady() { peCaptchaIsReady = true; if (window.peRenderCaptcha) { window.peRenderCaptcha(); } }
  </script>
  <script src="https://www.google.com/recaptcha/api.js?onload=peCaptchaReady&render=explicit" async defer></script>
<?php endif; ?>

<script>
  (function () {
    var overlay = document.getElementById('pe-overlay');
    var form = document.getElementById('pe-form');
    if (!overlay || !form) { return; }

    var closeBtn = document.getElementById('pe-close');
    var input = document.getElementById('pe-product-input');
    var idField = document.getElementById('pe-product-id');
    var clearBtn = document.getElementById('pe-clear');
    var list = document.getElementById('pe-list');
    var button = form.querySelector('button[type="submit"]');
    var label = button.querySelector('span');
    var loader = button.querySelector('.form-btn-loader');
    var box = document.getElementById('pe-message');
    var captchaEl = document.getElementById('pe-recaptcha');
    var siteKey = <?= json_encode($peSiteKey) ?>;
    var defaultId = <?= (int) $peDefaultId ?>;
    var defaultLabel = <?= json_encode($peDefaultLabel, JSON_UNESCAPED_UNICODE) ?>;
    var idleText = label.textContent;
    var widgetId = null;
    var sending = false;
    var closeTimer = null;
    var searchTimer = null;
    var controller = null;
    var cache = {};
    var items = [];
    var activeIdx = -1;
    var lastFocus = null;

    /* ---------- captcha ---------- */
    function renderCaptcha() {
      if (captchaEl && widgetId === null && window.grecaptcha && typeof window.grecaptcha.render === 'function') {
        try { widgetId = window.grecaptcha.render(captchaEl, { sitekey: siteKey }); } catch (e) { }
      }
    }
    window.peRenderCaptcha = renderCaptcha;

    function resetCaptcha() {
      if (widgetId !== null && window.grecaptcha) { try { window.grecaptcha.reset(widgetId); } catch (e) { } }
    }

    /* ---------- product search ---------- */
    function hideList() {
      list.classList.remove('pe-show');
      list.textContent = '';
      input.setAttribute('aria-expanded', 'false');
      items = [];
      activeIdx = -1;
    }

    function setActive(i) {
      var nodes = list.querySelectorAll('li[data-index]');
      nodes.forEach(function (n) { n.classList.remove('pe-active'); });
      activeIdx = i;
      if (i >= 0 && nodes[i]) {
        nodes[i].classList.add('pe-active');
        nodes[i].scrollIntoView({ block: 'nearest' });
      }
    }

    function choose(item) {
      idField.value = String(item.id);
      input.value = item.label;
      clearBtn.hidden = false;
      clearFieldError('product_id');
      hideList();
    }

    function clearSelection(focus) {
      idField.value = '';
      input.value = '';
      clearBtn.hidden = true;
      hideList();
      if (focus) { input.focus(); }
    }

    function showList(results, note) {
      list.textContent = '';
      items = results;
      activeIdx = -1;

      if (note) {
        var n = document.createElement('li');
        n.className = 'pe-note';
        n.textContent = note;
        list.appendChild(n);
      }
      results.forEach(function (item, i) {
        var li = document.createElement('li');
        li.setAttribute('role', 'option');
        li.setAttribute('data-index', String(i));
        li.textContent = item.label;      // textContent: no HTML injection
        list.appendChild(li);
      });
      list.classList.add('pe-show');
      input.setAttribute('aria-expanded', 'true');
    }

    function search(q) {
      if (cache[q]) { showList(cache[q], cache[q].length ? '' : 'No product found'); return; }

      if (controller) { controller.abort(); }
      controller = (typeof AbortController !== 'undefined') ? new AbortController() : null;

      showList([], 'Searching...');

      fetch('product-search.php?q=' + encodeURIComponent(q), {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' },
        signal: controller ? controller.signal : undefined
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          var results = (data && Array.isArray(data.items)) ? data.items : [];
          cache[q] = results;
          if (input.value.trim() === q) {   // ignore an answer for old text
            showList(results, results.length ? '' : 'No product found');
          }
        })
        .catch(function (e) {
          if (e && e.name === 'AbortError') { return; }
          showList([], 'Search is not available. Please try again.');
        });
    }

    input.addEventListener('input', function () {
      idField.value = '';                 // typing again means the old choice is gone
      clearBtn.hidden = input.value === '';
      clearFieldError('product_id');
      clearTimeout(searchTimer);

      var q = input.value.trim();
      if (q.length < 2) { hideList(); return; }
      searchTimer = setTimeout(function () { search(q); }, 250);
    });

    input.addEventListener('keydown', function (e) {
      var open = list.classList.contains('pe-show');

      if (e.key === 'ArrowDown' && items.length) {
        e.preventDefault();
        setActive(activeIdx + 1 >= items.length ? 0 : activeIdx + 1);
      } else if (e.key === 'ArrowUp' && items.length) {
        e.preventDefault();
        setActive(activeIdx <= 0 ? items.length - 1 : activeIdx - 1);
      } else if (e.key === 'Enter' && open) {
        e.preventDefault();                // Enter picks a suggestion, it does not send the form
        if (items[activeIdx]) { choose(items[activeIdx]); }
        else if (items.length === 1) { choose(items[0]); }
      } else if (e.key === 'Escape' && open) {
        e.stopPropagation();               // close only the list, not the popup
        hideList();
      }
    });

    // mousedown (not click) so the choice is made before the box loses focus
    list.addEventListener('mousedown', function (e) {
      var li = e.target.closest ? e.target.closest('li[data-index]') : null;
      if (li) {
        e.preventDefault();
        choose(items[parseInt(li.getAttribute('data-index'), 10)]);
      }
    });

    input.addEventListener('blur', function () { setTimeout(hideList, 150); });
    clearBtn.addEventListener('click', function () { clearSelection(true); });

    /* ---------- popup ---------- */
    function clearFieldError(name) {
      var holder = form.querySelector('[data-error-for="' + name + '"]');
      if (holder) { holder.textContent = ''; }
      var field = (name === 'product_id') ? input : form.elements[name];
      if (field && field.classList) { field.classList.remove('is-invalid'); }
    }

    function clearAll() {
      form.querySelectorAll('[data-error-for]').forEach(function (h) { h.textContent = ''; });
      form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
      box.textContent = '';
    }

    function openModal(productId, productName) {
      clearTimeout(closeTimer);
      clearAll();
      hideList();

      var id = parseInt(productId, 10) || 0;

      if (id && productName) {
        idField.value = String(id);
        input.value = productName;
      } else if (id && id === defaultId) {
        idField.value = String(id);
        input.value = defaultLabel;
      } else if (!idField.value) {
        input.value = '';                  // keep a choice the visitor already made
      }
      clearBtn.hidden = input.value === '';

      lastFocus = document.activeElement;
      overlay.classList.add('pe-open');
      overlay.setAttribute('aria-hidden', 'false');
      document.body.classList.add('pe-lock');
      if (typeof peCaptchaIsReady !== 'undefined' && peCaptchaIsReady) { renderCaptcha(); }

      var focusTarget = form.querySelector('input[name="name"]');
      if (focusTarget) { setTimeout(function () { focusTarget.focus(); }, 50); }
    }

    function closeModal() {
      clearTimeout(closeTimer);
      hideList();
      overlay.classList.remove('pe-open');
      overlay.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('pe-lock');
      if (lastFocus && typeof lastFocus.focus === 'function') { lastFocus.focus(); }
    }

    document.addEventListener('click', function (e) {
      var trigger = e.target.closest ? e.target.closest('.js-product-enquiry') : null;
      if (trigger) {
        e.preventDefault();
        openModal(trigger.getAttribute('data-product-id'), trigger.getAttribute('data-product-name'));
      }
    });

    closeBtn.addEventListener('click', closeModal);
    overlay.addEventListener('mousedown', function (e) { if (e.target === overlay) { closeModal(); } });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && overlay.classList.contains('pe-open')) { closeModal(); }
    });

    /* ---------- form ---------- */
    function showMessage(kind, text) {
      box.textContent = '';
      var a = document.createElement('div');
      a.className = 'alert alert-' + kind;
      a.setAttribute('role', 'alert');
      a.textContent = text;
      box.appendChild(a);
    }

    function showErrors(errors) {
      var first = null;
      Object.keys(errors).forEach(function (name) {
        var holder = form.querySelector('[data-error-for="' + name + '"]');
        if (holder) { holder.textContent = errors[name]; }
        var field = (name === 'product_id') ? input : form.elements[name];
        if (field && field.classList) { field.classList.add('is-invalid'); }
        if (!first) { first = field || holder; }
      });
      if (first && typeof first.focus === 'function') { first.focus(); }
    }

    function setBusy(state) {
      sending = state;
      button.disabled = state;
      loader.classList.toggle('d-none', !state);
      label.textContent = state ? 'SENDING...' : idleText;
    }

    function validate() {
      var errors = {};
      var v = function (n) { return form.elements[n] ? (form.elements[n].value || '').trim() : ''; };

      var name = v('name');
      if (name === '') { errors.name = 'Your name is required.'; }
      else if (name.length < 2 || name.length > 150) { errors.name = 'Name must be 2 to 150 characters.'; }

      var email = v('email');
      if (email === '') { errors.email = 'Email address is required.'; }
      else if (email.length > 150 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { errors.email = 'Please enter a valid email address.'; }

      var phone = v('phone');
      var digits = phone.replace(/\D/g, '');
      if (phone === '') { errors.phone = 'Your phone number is required.'; }
      else if (!/^[0-9+\-().\s]{7,30}$/.test(phone) || digits.length < 7 || digits.length > 15) {
        errors.phone = 'Please enter a valid phone number (7 to 15 digits).';
      }

      var company = v('company_name');
      if (company === '') { errors.company_name = 'Company name is required.'; }
      else if (company.length > 255) { errors.company_name = 'Company name must be 255 characters or less.'; }

      if (idField.value === '') { errors.product_id = 'Please search and select a product from the list.'; }
      if (v('message').length > 2000) { errors.message = 'Message must be 2000 characters or less.'; }

      if (widgetId !== null && window.grecaptcha && window.grecaptcha.getResponse(widgetId) === '') {
        errors.captcha = 'Please tick "I\'m not a robot".';
      }
      return errors;
    }

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      if (sending) { return; }
      clearAll();

      var errors = validate();
      if (Object.keys(errors).length > 0) { showErrors(errors); return; }

      setBusy(true);

      fetch(form.getAttribute('action'), {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
      })
       .then(function (r) {
  return r.text().then(function (t) {
    try { return JSON.parse(t); }
    catch (e) {
      console.log('STATUS:', r.status);
      console.log('RESPONSE:', t);
      return null;
    }
  });
})
        .then(function (data) {
          if (!data || typeof data.success !== 'boolean') {
            showMessage('danger', 'Something went wrong. Please try again in a moment.');
            resetCaptcha();
            return;
          }
          if (data.success) {
            form.reset();
            clearSelection(false);
            resetCaptcha();
            showMessage('success', data.message);
            closeTimer = setTimeout(closeModal, 4000);
            return;
          }
          showErrors(data.errors || {});
          showMessage('danger', data.message || 'Your enquiry could not be sent.');
          resetCaptcha();
        })
        .catch(function () {
          showMessage('danger', 'Could not reach the server. Please check your connection and try again.');
          resetCaptcha();
        })
        .then(function () { setBusy(false); });
    });

    form.addEventListener('input', function (e) {
      if (e.target && e.target.name) { clearFieldError(e.target.name); }
    });
  })();
</script>