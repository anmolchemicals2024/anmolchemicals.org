<?php
require_once __DIR__ . '/includes/database-functions.php';

$h = function ($value) {
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$data = getDmfPageData();
$sections = $data['sections'];
$seo = $data['seo'];

$mainTitle = 'Drug Master File';
$defaultHeader = 'images/about-bg.jpg';

// SEO (fallbacks are used until a "dmf" page row is saved in the admin SEO)
$metaTitle = trim($seo['meta_title'] ?? '') ?: 'Drug Master File (DMF) - Anmol Chemicals';
$metaDescription = trim($seo['meta_description'] ?? '') ?: 'Drug Master File (DMF), CEP and regulatory information of Anmol Chemicals.';
$metaKeywords = trim($seo['meta_keywords'] ?? '');
$canonicalUrl = trim($seo['canonical_url'] ?? '') ?: '#';
$ogTitle = trim($seo['og_title'] ?? '');
$ogDescription = trim($seo['og_description'] ?? '');
$ogImage = trim($seo['og_image'] ?? '');
$schemaJson = trim($seo['schema'] ?? '');

$robots = '';
if (!empty($seo)) {
  $robots = ((int) ($seo['robots_index'] ?? 1) === 1 ? 'index' : 'noindex') . ', ' .
    ((int) ($seo['robots_follow'] ?? 1) === 1 ? 'follow' : 'nofollow');
}
?>
<!doctype html>
<html class="no-js" lang="en">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
  <meta http-equiv="x-ua-compatible" content="ie=edge">
  <title><?= $h($metaTitle) ?></title>
  <link rel="canonical" href="<?= $h($canonicalUrl) ?>" />
  <meta name="description" content="<?= $h($metaDescription) ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <?php if ($metaKeywords !== ''): ?>
    <meta name="keywords" content="<?= $h($metaKeywords) ?>">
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

  <link rel="shortcut icon" type="image/x-icon" href="images/favicon.png">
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

    /* ---------- DMF tables ---------- */
    .dmf-section-wrap {
      padding-top: 60px;
      padding-bottom: 80px;
    }

    .dmf-block {
      margin-bottom: 60px;
      scroll-margin-top: 120px;
    }

    .dmf-block:last-child {
      margin-bottom: 0;
    }

    .dmf-title {
      text-align: center;
      margin-bottom: 30px;
    }

    .dmf-title h2 {
      display: inline-block;
      position: relative;
      margin: 0;
      padding-bottom: 12px;
      font-size: 40px;
      line-height: 44px;
      color: #279eff;
    }

    .dmf-title h2::after {
      content: "";
      position: absolute;
      left: 50%;
      bottom: 0;
      width: 70%;
      height: 5px;
      margin-left: -35%;
      border-radius: 3px;
      background: #279eff;
    }

    .dmf-desc {
      max-width: 900px;
      margin: 0 auto 25px;
      text-align: center;
      font-size: 16px;
      line-height: 1.8;
      color: #666;
    }

    .dmf-table-scroll {
      width: 100%;
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }

    .dmf-table {
      width: 100%;
      min-width: 560px;
      border-collapse: collapse;
      background: #fff;
      border: 2px solid #111;
    }

    .dmf-table th,
    .dmf-table td {
      padding: 14px 18px;
      border: 1px solid #111;
      font-size: 17px;
      line-height: 1.5;
      color: #111;
      text-align: left;
      vertical-align: top;
      overflow-wrap: anywhere;
    }

    .dmf-table thead th {
      background: #f1f1f1;
      font-weight: 700;
    }

    .dmf-table tbody tr:hover td {
      background: #eaf5ff;
    }

    .dmf-empty {
      padding: 60px 0;
      text-align: center;
      font-size: 18px;
      color: #666;
    }

    @media (max-width: 767px) {
      .dmf-section-wrap {
        padding-top: 40px;
        padding-bottom: 50px;
      }

      .dmf-title h2 {
        font-size: 30px;
        line-height: 34px;
      }

      .dmf-table th,
      .dmf-table td {
        padding: 10px 12px;
        font-size: 15px;
      }
    }
  </style>
</head>

<body>
  <div class="page-wrapper">
    <!-- Header Main Area -->
    <?php include('common/header.php') ?>
    <!-- Header Main Area End Here -->

    <!-- Title Bar -->
    <div class="pbmit-title-bar-wrapper pbmit-title-bar-wrapper-about">
      <div class="container">
        <div class="pbmit-title-bar-content ">
          <div class="pbmit-title-bar-content-inner">
            <div class="pbmit-tbar">
              <div class="pbmit-tbar-inner container">
                <h1 class="pbmit-tbar-title"><?= $h($mainTitle) ?></h1>
              </div>
            </div>
            <div class="pbmit-breadcrumb">
              <div class="pbmit-breadcrumb-inner">
                <span><a title="" href="../index.php" class="home"><span>HOME</span></a></span>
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
      <section class="dmf-section-wrap">
        <div class="container">

          <?php if (empty($sections)): ?>
            <div class="dmf-empty">Drug Master File information will be available soon.</div>
          <?php else: ?>

            <?php foreach ($sections as $section): ?>
              <div class="dmf-block" id="<?= $h($section['slug']) ?>">
                <div class="dmf-title">
                  <h2><?= $h($section['title']) ?></h2>
                </div>

                <?php if ($section['description'] !== ''): ?>
                  <p class="dmf-desc"><?= nl2br($h($section['description'])) ?></p>
                <?php endif; ?>

                <div class="dmf-table-scroll">
                  <table class="dmf-table">
                    <thead>
                      <tr>
                        <?php foreach ($section['headings'] as $heading): ?>
                          <th scope="col"><?= $h($heading) ?></th>
                        <?php endforeach; ?>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($section['rows'] as $cells): ?>
                        <tr>
                          <?php foreach ($cells as $cell): ?>
                            <td><?= nl2br($h($cell)) ?></td>
                          <?php endforeach; ?>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            <?php endforeach; ?>

          <?php endif; ?>

        </div>
      </section>
    </div>
    <!-- Page Content End -->

    <!-- footer -->
    <?php include('common/footer.php') ?>

    <script src="js/jquery.min.js"></script>
    <script src="js/popper.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.waypoints.min.js"></script>
    <script src="js/jquery.appear.js"></script>
    <script src="js/numinate.min.js"></script>
    <script src="js/swiper.min.js"></script>
    <script src="js/jquery.magnific-popup.min.js"></script>
    <script src="js/circle-progress.js"></script>
    <script src="js/scripts.js"></script>
</body>

</html>