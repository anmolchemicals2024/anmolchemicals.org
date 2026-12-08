<?php
/**
 * Contact Us page  (save as: <website>/contact-us.php)
 *
 * Data comes from the admin:
 *   contact_page (title, header image, subtitle, sub description, dropdown options),
 *   seo_metadata (page_slug = 'contact-us'),
 *   site_settings + site_contact_items (location, phones and emails in the contact block).
 *
 * The form is sent by JavaScript to contact-submit.php (saves the enquiry and emails the
 * notification addresses). The theme script scripts.js only handles a form with the id
 * "contact-form", so this form uses another id and is not touched by it.
 */

require_once __DIR__ . '/includes/database-functions.php';

if (is_file(__DIR__ . '/config/recaptcha.php')) {
  require_once __DIR__ . '/config/recaptcha.php';
}
$recaptchaSiteKey = defined('RECAPTCHA_SITE_KEY') ? trim((string) RECAPTCHA_SITE_KEY) : '';

$h = function ($value) {
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$contactData = getContactPageData();
$contact = $contactData['content'];
$types = $contactData['types'];
$seo = $contactData['seo'];
$contactSite = $contactData['site'];

// ---------- page text (the old static text is the fallback) ----------
$mainTitle = trim($contact['main_title'] ?? '') ?: 'Contact Us';
$subtitle = trim($contact['subtitle'] ?? '') ?: 'You can connect with us when need help!';
$subDescription = trim($contact['sub_description'] ?? '');   // cleaned when saved in the admin
if ($subDescription === '') {
  $subDescription = 'We are available to assist you whenever you require support. Please feel free to reach out to us for any assistance you may need.';
}

// ---------- header image (safe path characters only) ----------
// Without an uploaded image the theme CSS (.pbmit-title-bar-wrapper-contact) shows images/contact-bg.jpg.
$headerImage = trim($contact['header_image'] ?? '');
if ($headerImage !== '' && (!preg_match('~^[A-Za-z0-9_./-]+$~', $headerImage) || strpos($headerImage, '..') !== false)) {
  $headerImage = '';
}
$fallbackHeader = 'images/contact-bg.jpg';

// !important is needed because the theme CSS rule also uses !important
$headerStyle = $headerImage !== ''
  ? ' style="background-image: url(\'' . $h($headerImage) . '\'), url(\'' . $fallbackHeader . '\') !important;"'
  : '';

// ---------- contact block (from site settings) ----------
$siteSettingsRow = $contactSite['settings'] ?? [];
$locationText = trim($siteSettingsRow['header_location_value'] ?? '');

$phoneLines = [];
foreach (($contactSite['hotlines'] ?? []) as $hotline) {
  $hotlineValue = trim($hotline['value'] ?? '');
  if ($hotlineValue !== '') {
    $phoneLines[] = $hotlineValue;
  }
}

$emails = [];
foreach (($contactSite['emails'] ?? []) as $emailRow) {
  $emailValue = trim($emailRow['value'] ?? '');
  if ($emailValue !== '') {
    $emails[] = $emailValue;
  }
}

// ---------- SEO ----------
$metaTitle = trim($seo['meta_title'] ?? '') ?: 'Contact Us – Anmol Chemicals for chemical related queries.';
$metaDescription = trim($seo['meta_description'] ?? '') ?: 'Contact to Anmol Chemicals for Exporter, Supplier and Manufacturers in India, Mumbai. Call Us or Fill out the Form to Reach Us.';
$metaKeywords = trim($seo['meta_keywords'] ?? '') ?: 'Contact us, Call us at Anmol Chemicals, Email contact at Anmol Chemicals India.';
$canonicalUrl = trim($seo['canonical_url'] ?? '');
$ogTitle = trim($seo['og_title'] ?? '');
$ogDescription = trim($seo['og_description'] ?? '');
$schemaJson = trim($seo['schema'] ?? '');

$robots = '';
if (!empty($seo)) {
  $robots = ((int) ($seo['robots_index'] ?? 1) === 1 ? 'index' : 'noindex') . ', ' .
    ((int) ($seo['robots_follow'] ?? 1) === 1 ? 'follow' : 'nofollow');
}

// og:image: the admin value, else the header image. A relative path becomes a full URL.
$ogImage = trim($seo['og_image'] ?? '');
if ($ogImage === '') {
  $ogImage = $headerImage;
}
if ($ogImage !== '' && !preg_match('~^https?://~i', $ogImage)) {
  $requestHost = $_SERVER['HTTP_HOST'] ?? '';
  if (preg_match('~^[A-Za-z0-9.-]+(:\d+)?$~', $requestHost)) {
    $requestScheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    $ogImage = $requestScheme . '://' . $requestHost . $basePath . '/' . ltrim($ogImage, '/');
  } else {
    $ogImage = '';
  }
}
?>
<!doctype html>
<html class="no-js" lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="x-ua-compatible" content="ie=edge">
  <title><?= $h($metaTitle) ?></title>
  <meta name="description" content="<?= $h($metaDescription) ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="keywords" content="<?= $h($metaKeywords) ?>">
  <?php if ($canonicalUrl !== ''): ?>
    <link rel="canonical" href="<?= $h($canonicalUrl) ?>">
  <?php endif; ?>
  <?php if ($robots !== ''): ?>
    <meta name="robots" content="<?= $h($robots) ?>">
  <?php endif; ?>
  <?php if ($ogTitle !== ''): ?>
    <meta property="og:title" content="<?= $h($ogTitle) ?>">
  <?php endif; ?>
  <?php if ($ogDescription !== ''): ?>
    <meta property="og:description" content="<?= $h($ogDescription) ?>">
  <?php endif; ?>
  <?php if ($ogImage !== ''): ?>
    <meta property="og:image" content="<?= $h($ogImage) ?>">
  <?php endif; ?>
  <?php if ($schemaJson !== '' && ($decodedSchema = json_decode($schemaJson, true)) !== null): ?>
    <script
      type="application/ld+json"><?= json_encode($decodedSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
  <?php endif; ?>

  <!-- Favicon -->
  <link rel="shortcut icon" type="image/x-icon" href="images/favicon.png">

  <!-- CSS ============================================ -->
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/font-awesome.css">
  <link rel="stylesheet" href="css/flaticon.css">
  <link rel="stylesheet" href="css/pbminfotech-base-icons.css">
  <link rel="stylesheet" href="css/swiper.min.css">
  <link rel="stylesheet" href="css/magnific-popup.css">
  <link rel="stylesheet" href="css/shortcode.css">
  <link rel="stylesheet" href="css/base.css">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/responsive.css">

  <style>
    .pbmit-slider-area {
      display: none;
    }

    .header-style-1 .pbmit-social-links {
      display: none;
    }

    /* enquiry form */
    .contact-enquiry-form .field-error {
      color: #dc3545;
      font-size: 13px;
      margin-top: 4px;
    }

    .contact-enquiry-form .field-error:empty {
      display: none;
    }

    .contact-enquiry-form .is-invalid {
      border-color: #dc3545;
    }

    .contact-enquiry-form .alert {
      margin-top: 15px;
    }

    .contact-enquiry-form .contact-hp {
      position: absolute;
      left: -9999px;
      width: 1px;
      height: 1px;
      overflow: hidden;
    }

    .pbmit-heading-subheading {
      margin-bottom: 20px !important;
    }
  </style>
</head>

<body>

  <!-- Page Wrapper -->
  <div class="page-wrapper">

    <!-- Header Main Area -->
    <?php include('common/header.php') ?>
    <!-- Header Main Area End Here -->

    <!-- Title Bar -->
    <div class="pbmit-title-bar-wrapper pbmit-title-bar-wrapper-contact" <?= $headerStyle ?>>
      <div class="container">
        <div class="pbmit-title-bar-content">
          <div class="pbmit-title-bar-content-inner">
            <div class="pbmit-tbar">
              <div class="pbmit-tbar-inner container">
                <h1 class="pbmit-tbar-title"><?= $h($mainTitle) ?></h1>
              </div>
            </div>
            <div class="pbmit-breadcrumb">
              <div class="pbmit-breadcrumb-inner">
                <span><a title="" href="index.php" class="home"><span>Home</span></a></span>
                <span class="sep"><i class="pbmit-base-icon-angle-double-right"></i></span>
                <span><span class="post-root post post-post current-item"><?= $h($mainTitle) ?></span></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <!-- Title Bar End-->

    <!-- Page Content -->
    <div class="page-content">

      <!-- Contact Start -->
      <section class="section-xt">

        <div class="container">
          <div class="row g-0">
            <div class="col-md-5">
              <div class="pbmit-heading-subheading">
                <h2 class="pbmit-title"><?= $h($subtitle) ?></h2>
              </div>
            </div>
            <div class="col-md-7">
              <div class="contact-heading-desc">
                <?= nl2br($subDescription) ?>
              </div>
            </div>
          </div>
        </div>

        <div class="contact-form">
          <div class="container g-0">
            <div class="row g-0 align-items-center">

              <!-- Contact details (shared site settings) -->
              <div class="col-md-5">
                <div class="contact-ihbox">

                  <?php if ($locationText !== ''): ?>
                    <div class="pbmit-ihbox pbmit-ihbox-style-9">
                      <div class="pbmit-ihbox-box d-flex align-items-center">
                        <div class="pbmit-ihbox-icon">
                          <div class="pbmit-ihbox-icon-wrapper">
                            <i class="pbmit-industrey-icon pbmit-industrey-icon-location"></i>
                          </div>
                        </div>
                        <div class="pbmit-ihbox-contents">
                          <h2 class="pbmit-element-title"> Our Location</h2>
                          <div class="pbmit-heading-desc"><?= nl2br($h($locationText)) ?></div>
                        </div>
                      </div>
                    </div>
                  <?php endif; ?>

                  <?php if (!empty($phoneLines)): ?>
                    <div class="pbmit-ihbox pbmit-ihbox-style-9">
                      <div class="pbmit-ihbox-box d-flex align-items-center">
                        <div class="pbmit-ihbox-icon">
                          <div class="pbmit-ihbox-icon-wrapper">
                            <i class="pbmit-industrey-icon pbmit-industrey-icon-telephone"></i>
                          </div>
                        </div>
                        <div class="pbmit-ihbox-contents">
                          <h2 class="pbmit-element-title"> PHONE NUMBER</h2>
                          <div class="pbmit-heading-desc">
                            <?php foreach ($phoneLines as $phoneLine): ?>
                              <a href="tel:<?= $h(preg_replace('/[^0-9+]/', '', $phoneLine)) ?>"
                                style="color:#fff"><?= $h($phoneLine) ?></a><br>
                            <?php endforeach; ?>
                          </div>
                        </div>
                      </div>
                    </div>
                  <?php endif; ?>

                  <?php if (!empty($emails)): ?>
                    <div class="pbmit-ihbox pbmit-ihbox-style-9">
                      <div class="pbmit-ihbox-box d-flex align-items-center">
                        <div class="pbmit-ihbox-icon">
                          <div class="pbmit-ihbox-icon-wrapper">
                            <i class="pbmit-industrey-icon pbmit-industrey-icon-email"></i>
                          </div>
                        </div>
                        <div class="pbmit-ihbox-contents">
                          <h2 class="pbmit-element-title"> EMAIL ADDRESS </h2>
                          <div class="pbmit-heading-desc">
                            <?php foreach ($emails as $emailLine): ?>
                              <a href="mailto:<?= $h($emailLine) ?>" style="color:#fff"><?= $h($emailLine) ?></a><br>
                            <?php endforeach; ?>
                          </div>
                        </div>
                      </div>
                    </div>
                  <?php endif; ?>

                </div>
              </div>

              <!-- Enquiry form -->
              <div class="col-md-7">
                <form class="contact-form-single form-style-2 contact-enquiry-form" method="post"
                  id="contact-enquiry-form" action="contact-submit.php" novalidate>
                  <div class="row">

                    <div class="col-sm-6">
                      <input type="text" name="name" id="contact_name" class="form-control" placeholder="Your name"
                        aria-label="Your name" maxlength="150" autocomplete="name" required>
                      <div class="field-error" data-error-for="name"></div>
                    </div>

                    <div class="col-sm-6">
                      <input type="email" name="email" id="contact_email" class="form-control"
                        placeholder="Email address" aria-label="Email address" maxlength="150" autocomplete="email"
                        required>
                      <div class="field-error" data-error-for="email"></div>
                    </div>

                    <div class="col-sm-6">
                      <input type="tel" name="phone" id="contact_phone" class="form-control" placeholder="Your Number"
                        aria-label="Your Number" maxlength="30" autocomplete="tel" required>
                      <div class="field-error" data-error-for="phone"></div>
                    </div>

                    <div class="col-sm-6">
                      <input type="text" name="company_name" id="contact_company" class="form-control"
                        placeholder="Company Name" aria-label="Company Name" maxlength="255"
                        autocomplete="organization" required>
                      <div class="field-error" data-error-for="company_name"></div>
                    </div>

                    <?php if (!empty($types)): ?>
                      <div class="col-md-12">
                        <select name="enquiry_type" id="contact_type" class="form-select"
                          aria-label="Enquiry type">
                          <option value="" selected>Select Industry Services</option>
                          <?php foreach ($types as $type): ?>
                            <option value="<?= $h($type) ?>"><?= $h($type) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <div class="field-error" data-error-for="enquiry_type"></div>
                      </div>
                    <?php endif; ?>

                    <div class="col-md-12">
                      <textarea name="message" id="contact_message" cols="40" rows="5" class="form-control"
                        placeholder="Write Your Requirement" aria-label="Write Your Requirement"
                        maxlength="2000"></textarea>
                      <div class="field-error" data-error-for="message"></div>
                    </div>

                    <!-- Honeypot: real visitors never see or fill this field -->
                    <div class="contact-hp" aria-hidden="true">
                      <label for="contact_hp_c3x9">Leave this field empty</label>
                      <input type="text" name="hp_c3x9" id="contact_hp_c3x9" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="col-sm-12">
                      <?php if ($recaptchaSiteKey !== ''): ?>
                        <div class="g-recaptcha" id="contact-recaptcha" data-sitekey="<?= $h($recaptchaSiteKey) ?>">
                        </div>
                      <?php else: ?>
                        <p class="field-error">The security check is not set up yet. Please try again later.</p>
                      <?php endif; ?>
                      <div class="field-error" data-error-for="captcha"></div>
                    </div>

                    <div class="col-md-6 col-lg-6">
                      <button type="submit" class="pbmit-btn pbmit-btn-shape-round w-100">
                        <i class="form-btn-loader fa fa-circle-o-notch fa-spin fa-fw margin-bottom d-none"></i>
                        <span>Send Message</span>
                      </button>
                    </div>

                    <div class="col-md-12 col-lg-12 message-status" id="contact-form-message" aria-live="polite">
                    </div>
                  </div>
                </form>
              </div>

            </div>
          </div>
        </div>

      </section>
      <!-- Contact End -->

    </div>
    <!-- Page Content End -->

    <!-- footer -->
    <?php include('common/footer.php') ?>
    <!-- footer End -->

  </div>
  <!-- Page Wrapper End -->

  <!-- JS ============================================ -->
  <script src="js/jquery.min.js"></script>
  <script src="js/popper.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <script src="js/jquery.waypoints.min.js"></script>
  <script src="js/jquery.appear.js"></script>
  <script src="js/numinate.min.js"></script>
  <script src="js/swiper.min.js"></script>
  <script src="js/jquery.magnific-popup.min.js"></script>
  <script src="js/circle-progress.js"></script>
  <!-- Keep this: scripts.js calls .validate() and stops at that line without the plugin -->
  <script src="js/jquery-validate/jquery.validate.min.js"></script>
  <script src="js/scripts.js"></script>

  <?php if ($recaptchaSiteKey !== ''): ?>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
  <?php endif; ?>

  <script>
    (function () {
      var form = document.getElementById('contact-enquiry-form');
      if (!form) { return; }

      var button = form.querySelector('button[type="submit"]');
      var label = button.querySelector('span');
      var loader = button.querySelector('.form-btn-loader');
      var box = document.getElementById('contact-form-message');
      var idleText = label.textContent;
      var sending = false;
      var hideTimer = null;

      // a captcha token works only once, so the widget is reset after every try
      function resetCaptcha() {
        if (window.grecaptcha && typeof window.grecaptcha.reset === 'function') {
          try { window.grecaptcha.reset(); } catch (e) { }
        }
      }

      function clearField(name) {
        var holder = form.querySelector('[data-error-for="' + name + '"]');
        if (holder) { holder.textContent = ''; }
        var field = form.elements[name];
        if (field && field.classList) { field.classList.remove('is-invalid'); }
      }

      function clearAll() {
        form.querySelectorAll('[data-error-for]').forEach(function (holder) { holder.textContent = ''; });
        form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
        clearTimeout(hideTimer);
        box.textContent = '';
      }

      function showMessage(kind, text) {
        clearTimeout(hideTimer);
        box.textContent = '';

        var alertBox = document.createElement('div');
        alertBox.className = 'alert alert-' + kind;
        alertBox.setAttribute('role', 'alert');
        alertBox.textContent = text;
        box.appendChild(alertBox);

        // the thank-you message fades out after 5 seconds; errors stay until the next try
        if (kind === 'success') {
          hideTimer = setTimeout(function () {
            alertBox.style.transition = 'opacity 0.5s ease';
            alertBox.style.opacity = '0';
            setTimeout(function () {
              if (alertBox.parentNode === box) { box.removeChild(alertBox); }
            }, 500);
          }, 5000);
        }
      }

      function showErrors(errors) {
        var first = null;

        Object.keys(errors).forEach(function (name) {
          var holder = form.querySelector('[data-error-for="' + name + '"]');
          if (holder) { holder.textContent = errors[name]; }

          var field = form.elements[name];
          if (field && field.classList) { field.classList.add('is-invalid'); }

          if (!first) { first = field || holder; }
        });

        if (first) {
          first.scrollIntoView({ behavior: 'smooth', block: 'center' });
          if (typeof first.focus === 'function') { first.focus({ preventScroll: true }); }
        }
      }

      function setBusy(state) {
        sending = state;
        button.disabled = state;
        loader.classList.toggle('d-none', !state);
        label.textContent = state ? 'SENDING...' : idleText;
      }

      // Quick checks in the browser. The server checks everything again.
      function validate() {
        var errors = {};
        var value = function (name) { return form.elements[name] ? (form.elements[name].value || '').trim() : ''; };

        var name = value('name');
        if (name === '') { errors.name = 'Your name is required.'; }
        else if (name.length < 2 || name.length > 150) { errors.name = 'Name must be 2 to 150 characters.'; }

        var email = value('email');
        if (email === '') { errors.email = 'Email address is required.'; }
        else if (email.length > 150 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { errors.email = 'Please enter a valid email address.'; }

        var phone = value('phone');
        var digits = phone.replace(/\D/g, '');
        if (phone === '') { errors.phone = 'Your phone number is required.'; }
        else if (!/^[0-9+\-().\s]{7,30}$/.test(phone) || digits.length < 7 || digits.length > 15) {
          errors.phone = 'Please enter a valid phone number (7 to 15 digits).';
        }

        var company = value('company_name');
        if (company === '') { errors.company_name = 'Company name is required.'; }
        else if (company.length > 255) { errors.company_name = 'Company name must be 255 characters or less.'; }

        if (value('message').length > 2000) { errors.message = 'Message must be 2000 characters or less.'; }

        if (document.getElementById('contact-recaptcha') && window.grecaptcha
          && typeof window.grecaptcha.getResponse === 'function' && window.grecaptcha.getResponse() === '') {
          errors.captcha = 'Please tick "I\'m not a robot".';
        }

        return errors;
      }

      form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (sending) { return; }      // a double click is ignored

        clearAll();

        // browser-side mistakes do not use up the captcha token
        var errors = validate();
        if (Object.keys(errors).length > 0) {
          showErrors(errors);
          return;
        }

        setBusy(true);

        fetch(form.getAttribute('action'), {
          method: 'POST',
          body: new FormData(form),
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json' }
        })
          .then(function (response) {
            // error codes such as 422 also carry JSON, so the text is read first
            return response.text().then(function (text) {
              try { return JSON.parse(text); } catch (e) { return null; }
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
              resetCaptcha();
              showMessage('success', data.message);
              box.scrollIntoView({ behavior: 'smooth', block: 'center' });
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
          .then(function () {
            setBusy(false);
          });
      });

      // an error disappears as soon as the visitor edits that field
      function onEdit(event) {
        if (event.target && event.target.name) { clearField(event.target.name); }
      }
      form.addEventListener('input', onEdit);
      form.addEventListener('change', onEdit);
    })();
  </script>

</body>

</html>