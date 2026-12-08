<?php
/**
 * Career page  (save as: <website>/career.php)
 *
 * Data comes from the admin:
 *   career_page, career_jobs + career_job_fields, seo_metadata (page_slug = 'career'),
 *   site_settings + site_contact_items (location and phone in the contact block).
 *
 * STEP 2 state: the form markup is final, but the reCAPTCHA widget and the submit script
 * are added in step 4 (see the two "STEP 4" comments). Do not submit the form yet.
 */

require_once __DIR__ . '/includes/database-functions.php';

if (is_file(__DIR__ . '/config/resume.php')) {
  require_once __DIR__ . '/config/resume.php';
}

if (is_file(__DIR__ . '/config/recaptcha.php')) {
  require_once __DIR__ . '/config/recaptcha.php';
}
$recaptchaSiteKey = defined('RECAPTCHA_SITE_KEY') ? trim((string) RECAPTCHA_SITE_KEY) : '';

$h = function ($value) {
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$careerData = getCareerPageData();
$career = $careerData['content'];
$jobs = $careerData['jobs'];
$seo = $careerData['seo'];
$careerSite = $careerData['site'];

$hasJobs = !empty($jobs);

// ---------- page text (the old static text is the fallback) ----------
$mainTitle = trim($career['main_title'] ?? '') ?: 'Career';
$overviewLabel = trim($career['overview_label'] ?? '') ?: 'We are looking for talents like you.';
$careerTitle = trim($career['career_title'] ?? '') ?: 'Come work with us';
$overviewText = trim($career['overview_description'] ?? '');   // cleaned when saved in the admin
$hrEmail = filter_var(trim($career['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: '';

// ---------- header image (safe path characters only) ----------
$headerImage = trim($career['header_image'] ?? '');
if ($headerImage !== '' && (!preg_match('~^[A-Za-z0-9_./-]+$~', $headerImage) || strpos($headerImage, '..') !== false)) {
  $headerImage = '';
}
$fallbackHeader = 'images/carrer-bg.jpg';

// !important is needed because the theme CSS rule also uses !important
$headerStyle = $headerImage !== ''
  ? ' style="background-image: url(\'' . $h($headerImage) . '\'), url(\'' . $fallbackHeader . '\') !important;"'
  : '';

// ---------- contact block (from site settings) ----------
$siteSettingsRow = $careerSite['settings'] ?? [];
$locationText = trim($siteSettingsRow['header_location_value'] ?? '');

$phoneLines = [];
foreach (($careerSite['hotlines'] ?? []) as $hotline) {
  $hotlineValue = trim($hotline['value'] ?? '');
  if ($hotlineValue !== '') {
    $phoneLines[] = $hotlineValue;
  }
}

$emails = [];
foreach (($careerSite['emails'] ?? []) as $email) {
  $emailValue = trim($email['value'] ?? '');
  if ($emailValue !== '') {
    $emails[] = $emailValue;
  }
}


// ---------- resume limit shown in the form ----------
$resumeMaxBytes = defined('RESUME_MAX_SIZE') ? (int) RESUME_MAX_SIZE : 5 * 1024 * 1024;
$resumeMaxMb = max(1, (int) round($resumeMaxBytes / 1048576));

// ---------- SEO ----------
$metaTitle = trim($seo['meta_title'] ?? '') ?: 'Career Opportunity in Anmol Chemicals – Find jobs.';
$metaDescription = trim($seo['meta_description'] ?? '') ?: 'Anmol Chemical – Find Career Opportunity in Leading Chemical Manufacturer in India, Find job openings in Anmol Chemicals India.';
$metaKeywords = trim($seo['meta_keywords'] ?? '') ?: 'Career in Chemical Industry, Manufacturing, Exporter, Supplier in India.';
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
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

  <style>
    .pbmit-slider-area {
      display: none;
    }

    .header-style-1 .pbmit-social-links {
      display: none;
    }

    /* heading above the form: the sticky header must not cover it after a jump */
    .career-apply-heading {
      margin-bottom: 30px;
      scroll-margin-top: 110px;
    }

    /* application form */
    .career-form .field-error {
      color: #dc3545;
      font-size: 13px;
      margin-top: 4px;
    }

    .career-form .field-error:empty {
      display: none;
    }

    .career-form .form-hint {
      font-size: 13px;
      margin-top: 4px;
    }

    .career-form .career-hp {
      position: absolute;
      left: -9999px;
      width: 1px;
      height: 1px;
      overflow: hidden;
    }

    /* full job description popup (the theme resets list styles and heading sizes) */
    .job-description {
      text-align: left;
    }

    #jobModal .job-description h2 { font-size: 2.2rem; line-height: 1.2; margin: 1rem 0 .75rem; }
    #jobModal .job-description h3 { font-size: 1.9rem; line-height: 1.2; margin: 1.5rem 0 .75rem; }
    #jobModal .job-description h4 { font-size: 1.6rem; line-height: 1.25; margin: 1.25rem 0 .6rem; }
    #jobModal .job-description h5 { font-size: 1.35rem; line-height: 1.25; margin: 1rem 0 .5rem; }
    #jobModal .job-description h6 { font-size: 1.15rem; line-height: 1.3; margin: 1rem 0 .5rem; }

    .job-description p {
      margin-bottom: .75rem;
    }

    .job-description ul {
      list-style: disc;
      padding-left: 1.5rem;
      margin-bottom: 1rem;
    }

    .job-description ol {
      list-style: decimal;
      padding-left: 1.5rem;
      margin-bottom: 1rem;
    }

    .job-description li {
      margin-bottom: .35rem;
    }

    .career-form .is-invalid {
      border-color: #dc3545;
    }

    .career-form .alert {
      margin-top: 15px;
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
    <div class="pbmit-title-bar-wrapper pbmit-title-bar-wrapper-career" <?= $headerStyle ?>>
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
      <section class="section-xt">

        <!-- Overview -->
        <div class="container">
          <div class="row g-0">
            <div class="col-md-5">
              <div class="pbmit-heading-subheading">
                <h2 class="pbmit-title"><?= $h($overviewLabel) ?></h2>
              </div>
            </div>
            <div class="col-md-7">
              <div class="contact-heading-desc">
                <?php if ($overviewText !== ''): ?>
                  <?= nl2br($overviewText) ?><br>
                <?php endif; ?>
                <?php if ($hrEmail !== ''): ?>
                  <strong><span class="mb-3" style="text-decoration: underline;">Send your resume on
                      <a href="mailto:<?= $h($hrEmail) ?>" id="carrer"><?= $h($hrEmail) ?></a></span></strong>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Job cards -->
        <section class="career_main_section">
          <div class="container">
            <div class="career_page_main_section">
              <span><?= $h($careerTitle) ?></span>
            </div>

            <div class="row">
              <?php if (!$hasJobs): ?>
                <div class="col-12">
                  <p>There are no open positions at the moment.</p>
                </div>
              <?php endif; ?>

              <?php foreach ($jobs as $job): ?>
                <?php
                $jobId = (int) $job['id'];
                $hasDescription = trim(strip_tags((string) $job['full_description'])) !== '';
                ?>
                <div class="col-lg-6 col-md-6 col-sm-12">
                  <div class="career_card" data-aos="flip-left">
                    <h2><?= $h($job['job_title']) ?></h2>

                    <?php if (!empty($job['fields'])): ?>
                      <ul class="career-list">
                        <?php foreach ($job['fields'] as $field): ?>
                          <li>● <?= $h($field['label']) ?>: <?= $h($field['value']) ?></li>
                        <?php endforeach; ?>
                      </ul>
                    <?php endif; ?>
                    <div class="career-actions">
                      <a class="apply_btn" href="#apply-form" data-apply-job="<?= $jobId ?>">Apply Now</a>
                      <?php if ($hasDescription): ?>
                        <a class="apply_btn" href="#jobModal" role="button" data-bs-toggle="modal"
                          data-bs-target="#jobModal" data-job-id="<?= $jobId ?>"
                          data-job-title="<?= $h($job['job_title']) ?>">View Full Job Description</a>
                      <?php endif; ?>
                    </div>

                    <?php if ($hasDescription): ?>
                      <!-- cleaned HTML saved by the admin: printed as it is, not shown on the page -->
                      <template id="job-desc-<?= $jobId ?>"><?= $job['full_description'] ?></template>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </section>

        <?php if ($hasJobs): ?>
          <div class="container">
            <div class="career-apply-heading" id="apply-form">
            </div>
          </div>
        <?php endif; ?>

        <!-- Contact block + application form -->
        <div class="contact-form">
          <div class="container g-0">
            <div class="row g-0 align-items-center">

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
                            <?php foreach ($phoneLines as $n => $phone): ?>    <?= $n > 0 ? '<br>' : '' ?><a
                                href="tel:<?= $h(preg_replace('/[^0-9+]/', '', $phone)) ?>"
                                style="color:#fff"><?= $h($phone) ?></a><?php endforeach; ?></div>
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
                          <h2 class="pbmit-element-title">EMAIL ADDRESS</h2>

                          <div class="pbmit-heading-desc">
                            <?php foreach ($emails as $email): ?>
                              <a href="mailto:<?= $h($email) ?>" style="color:#fff">
                                <?= $h($email) ?>
                              </a><br>
                            <?php endforeach; ?>
                          </div>
                        </div>
                      </div>
                    </div>
                  <?php endif; ?>

                </div>
              </div>

              <div class="col-md-7">
                <?php if (!$hasJobs): ?>
                  <div class="contact-heading-desc p-4">
                    <p class="mb-0">
                      We have no open positions right now.
                      <?php if ($hrEmail !== ''): ?>
                        You are welcome to send your resume to <a href="mailto:<?= $h($hrEmail) ?>"><?= $h($hrEmail) ?></a>.
                      <?php endif; ?>
                    </p>
                  </div>
                <?php else: ?>
                  <form class="contact-form-single form-style-2 career-form" method="post" id="career-apply-form"
                    action="career-apply.php" enctype="multipart/form-data" novalidate
                    data-max-bytes="<?= $resumeMaxBytes ?>">
                    <div class="row">

                      <div class="col-sm-6">
                        <input type="text" name="name" id="career_name" class="form-control" placeholder="Your name"
                          aria-label="Your name" maxlength="150" autocomplete="name" required>
                        <div class="field-error" data-error-for="name"></div>
                      </div>

                      <div class="col-sm-6">
                        <input type="email" name="email" id="career_email" class="form-control"
                          placeholder="Email address" aria-label="Email address" maxlength="150" autocomplete="email"
                          required>
                        <div class="field-error" data-error-for="email"></div>
                      </div>

                      <div class="col-sm-6">
                        <input type="tel" name="phone" id="career_phone" class="form-control" placeholder="Your Number"
                          aria-label="Your Number" maxlength="30" autocomplete="tel" required>
                        <div class="field-error" data-error-for="phone"></div>
                      </div>

                      <div class="col-sm-6">
                        <select name="job_id" id="career_position" class="form-select" aria-label="Position applying for"
                          required>
                          <option value="" selected disabled>Position Applying For</option>
                          <?php foreach ($jobs as $job): ?>
                            <option value="<?= (int) $job['id'] ?>"><?= $h($job['job_title']) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <div class="field-error" data-error-for="job_id"></div>
                      </div>

                      <div class="col-md-12">
                        <textarea name="message" id="career_message" cols="40" rows="5" class="form-control"
                          placeholder="Message" aria-label="Message" maxlength="2000" required></textarea>
                        <div class="field-error" data-error-for="message"></div>
                      </div>

                      <div class="col-sm-12">
                        <label for="career_resume">Upload your resume (PDF or document):</label>
                         <span class="text-danger">*</span> 
                        <input type="file" name="resume" id="career_resume" class="form-control" accept=".pdf,.doc,.docx"
                          required>
                        <div class="form-hint">PDF, DOC or DOCX, up to <?= $resumeMaxMb ?> MB.</div>
                        <div class="field-error" data-error-for="resume"></div>
                      </div>

                      <!-- Honeypot: real visitors never see or fill this field -->
                      <div class="career-hp" aria-hidden="true">
                        <label for="career_hp_7k2q">Leave this field empty</label>
                        <input type="text" name="hp_7k2q" id="career_hp_7k2q" tabindex="-1" autocomplete="off">
                      </div>

                      <div class="col-sm-12">
                        <?php if ($recaptchaSiteKey !== ''): ?>
                          <div class="g-recaptcha" id="career-recaptcha" data-sitekey="<?= $h($recaptchaSiteKey) ?>"></div>
                        <?php else: ?>
                          <p class="field-error">The security check is not set up yet. Please try again later.</p>
                        <?php endif; ?>
                        <div class="field-error" data-error-for="captcha"></div>
                      </div>

                      <div class="col-md-6 col-lg-6">
                        <button type="submit" class="pbmit-btn pbmit-btn-shape-round w-100">
                          <i class="form-btn-loader fa fa-circle-o-notch fa-spin fa-fw margin-bottom d-none"></i>
                          <span>SEND MESSAGE</span>
                        </button>
                      </div>

                      <div class="col-md-12 col-lg-12 message-status" id="career-form-message" aria-live="polite"></div>
                    </div>
                  </form>
                <?php endif; ?>
              </div>

            </div>
          </div>
        </div>

      </section>
    </div>
    <!-- Page Content End -->

    <!-- footer -->
    <?php include('common/footer.php') ?>
    <!-- footer End -->

  </div>
  <!-- Page Wrapper End -->

  <!-- One shared popup for every job description -->
  <div class="modal fade" id="jobModal" tabindex="-1" aria-labelledby="jobModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title fs-5" id="jobModalTitle"></h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="job-description" id="jobModalBody"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button type="button" class="btn btn-primary" id="jobModalApply" data-bs-dismiss="modal">Apply for this
            position</button>
        </div>
      </div>
    </div>
  </div>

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
  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

  <script>
    (function () {
      if (window.AOS) { AOS.init(); }

      var select = document.getElementById('career_position');
      var target = document.getElementById('apply-form');
      var modalEl = document.getElementById('jobModal');
      var pendingJob = null;

      // pick the job in the form and scroll to the heading above it
      function goToApply(jobId) {
        if (select && jobId) {
          select.value = String(jobId);
          select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (target) {
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }

      // "Apply Now" on a job card
      document.addEventListener('click', function (event) {
        var link = event.target.closest('[data-apply-job]');
        if (!link) return;
        event.preventDefault();
        goToApply(link.getAttribute('data-apply-job'));
      });

      if (!modalEl) return;

      var modalTitle = document.getElementById('jobModalTitle');
      var modalBody = document.getElementById('jobModalBody');
      var applyButton = document.getElementById('jobModalApply');

      // fill the popup from the hidden <template> of the clicked job
      modalEl.addEventListener('show.bs.modal', function (event) {
        var trigger = event.relatedTarget;
        if (!trigger) return;

        var id = trigger.getAttribute('data-job-id');
        var template = document.getElementById('job-desc-' + id);

        modalTitle.textContent = trigger.getAttribute('data-job-title') || '';
        modalBody.innerHTML = template ? template.innerHTML : '';
        applyButton.setAttribute('data-job-id', id);
      });

      // "Apply for this position": the popup closes first, then the page scrolls
      applyButton.addEventListener('click', function () {
        pendingJob = applyButton.getAttribute('data-job-id');
      });

      modalEl.addEventListener('hidden.bs.modal', function () {
        modalBody.innerHTML = '';
        if (pendingJob) {
          var id = pendingJob;
          pendingJob = null;
          goToApply(id);
        }
      });
    })();
  </script>

  <?php if ($recaptchaSiteKey !== ''): ?>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
  <?php endif; ?>

  <script>
    (function () {
      var form = document.getElementById('career-apply-form');
      if (!form) { return; }

      var button = form.querySelector('button[type="submit"]');
      var label = button.querySelector('span');
      var loader = button.querySelector('.form-btn-loader');
      var box = document.getElementById('career-form-message');
      var maxBytes = parseInt(form.getAttribute('data-max-bytes'), 10) || 5242880;
      var maxMb = Math.max(1, Math.round(maxBytes / 1048576));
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
        var value = function (name) { return (form.elements[name].value || '').trim(); };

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

        if (value('job_id') === '') { errors.job_id = 'Please select the position you are applying for.'; }

        var message = value('message');
        if (message === '') { errors.message = 'Please write a short message.'; }
        else if (message.length > 2000) { errors.message = 'Message must be 2000 characters or less.'; }

        var file = form.elements['resume'].files[0];
        if (!file) { errors.resume = 'Please upload your resume.'; }
        else if (!/\.(pdf|doc|docx)$/i.test(file.name)) { errors.resume = 'Only PDF, DOC or DOCX files are accepted.'; }
        else if (file.size <= 0) { errors.resume = 'The resume file is empty.'; }
        else if (file.size > maxBytes) { errors.resume = 'The resume is too large. Maximum size is ' + maxMb + ' MB.'; }

        if (document.getElementById('career-recaptcha') && window.grecaptcha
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
            showMessage('danger', data.message || 'Your application could not be submitted.');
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