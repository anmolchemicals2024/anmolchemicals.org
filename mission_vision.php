<?php
// Use the same include line as your other dynamic pages (change the path if needed)
require_once __DIR__ . '/includes/database-functions.php';

$visionData = getOurVisionPageData();

$content = $visionData['content'] ?? [];
$items   = $visionData['items'] ?? [];
$seo     = $visionData['seo'] ?: [];

// Folder in front of the saved image path, e.g. '' or 'admin/'
$imageBase = '';

// Escape plain text
$h = function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$mainTitle   = !empty($content['main_title']) ? $content['main_title'] : 'Mission & Vision';
$visionTitle = $content['vision_title'] ?? '';
$description = $content['description'] ?? '';
$headerImage = $content['header_image'] ?? '';

// SEO (the old static text is used when a field is empty)
$metaTitle = !empty($seo['meta_title'])
    ? $seo['meta_title']
    : 'Anmol Chemicals – Vision / Values';

$metaDescription = !empty($seo['meta_description'])
    ? $seo['meta_description']
    : 'Anmol Chemicals Pvt. Ltd. Bulk Drugs / API, Excipients companies – Vision / Values';

$metaKeywords = !empty($seo['meta_keywords'])
    ? $seo['meta_keywords']
    : 'API, Excipients, companies in india, Pharmaceuticals chemicals manufacturers, Nutraceuticals supplements,minerals,speciality chemicals companies in mumbai, industrial chemicals suppliers, industrial chemical manufacturers, mumbai, india';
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

  <!-- Favicon -->
  <link rel="shortcut icon" type="image/x-icon" href="images/favicon.png">

  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <!-- Fontawesome -->
  <link rel="stylesheet" href="css/font-awesome.css">
  <!-- Flaticon -->
  <link rel="stylesheet" href="css/flaticon.css">
  <!-- Base Icons -->
  <link rel="stylesheet" href="css/pbminfotech-base-icons.css">
  <!-- Swiper -->
  <link rel="stylesheet" href="css/swiper.min.css">
  <!-- Magnific -->
  <link rel="stylesheet" href="css/magnific-popup.css">
  <!-- Shortcode CSS -->
  <link rel="stylesheet" href="css/shortcode.css">
  <!-- Base CSS -->
  <link rel="stylesheet" href="css/base.css">
  <!-- Style CSS -->
  <link rel="stylesheet" href="css/style.css">
  <!-- Responsive CSS -->
  <link rel="stylesheet" href="css/responsive.css">
  <style>
    .pbmit-slider-area {
      display: none;
    }

    .header-style-1 .pbmit-social-links {
      display: none;
    }
  </style>
</head>

<body>

  <!-- Page Wrapper -->
  <div class="page-wrapper">

    <!-- Header Main Area -->
    <?php include ('common/header.php')?>
    <!-- Header Main Area End Here -->

    <!-- Title Bar -->
    <div class="pbmit-title-bar-wrapper  pbmit-title-bar-wrapper-vision "<?php if (!empty($headerImage)): ?>
      style="background-image: url('<?= $h($imageBase . $headerImage) ?>') !important;"<?php endif; ?>>
      <div class="container">
        <div class="pbmit-title-bar-content">
          <div class="pbmit-title-bar-content-inner">
            <div class="pbmit-tbar">
              <div class="pbmit-tbar-inner container">
                <h1 class="pbmit-tbar-title"> <?= $h($mainTitle) ?></h1>
              </div>
            </div>
            <div class="pbmit-breadcrumb">
              <div class="pbmit-breadcrumb-inner">
                <span><a title="" href="index.php" class="home"><span>Home</span></a></span>
                <span class="sep"><i class="pbmit-base-icon-angle-double-right"></i></span>
                <span><span class="post-root post post post-current-item current-item"><?= $h($mainTitle) ?></span></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <!-- Title Bar End-->

    <!-- Page Content -->
    <br><br>
    <div class="page-content">

      <?php if ($visionTitle !== '' || $description !== ''): ?>
      <!-- Contact Start -->
      <div class="container">
        <div data-vc-full-width="true" data-vc-full-width-init="true"
          class="vc_row wpb_row vc_row-fluid vc_custom_1571834167433" style="position: relative;   width: 100%; ">
          <div class="wpb_column vc_column_container vc_col-sm-12">
            <div class="vc_column-inner">
              <div class="wpb_wrapper">

                <?php if ($visionTitle !== ''): ?>
                <h3 style="color: #671616;text-align: left;font-family:Open Sans;font-weight:700;font-style:normal;"
                  class="vc_custom_heading"><?= $h($visionTitle) ?></h3>
                <?php endif; ?>

                <?php if ($description !== ''): ?>
                <div class="wpb_text_column wpb_content_element ">
                  <div class="wpb_wrapper">
                    <p><?= formatVisionText($description) ?></p>
                  </div>
                </div>
                <?php endif; ?>

              </div>
            </div>
          </div>
        </div>
      </div>
      <!-- Contact End -->
      <?php endif; ?>

    </div>

    <?php foreach ($items as $i => $item): ?>
      <?php
      // 1st, 3rd, 5th: text left, icon right. 2nd, 4th, 6th: icon left, text right.
      $iconLeft = ($i % 2 === 1);
      $boxClass = $iconLeft ? 'mission-box2' : 'mission-box';
      ?>
      <div class="<?= $boxClass ?>">
        <div class="container">
          <div class="row">

            <?php if ($iconLeft): ?>
            <div class="col-lg-3">
              <div class="icon-righ">
                <?php if (!empty($item['icon_path'])): ?>
                  <img src="<?= $h($imageBase . $item['icon_path']) ?>" alt="<?= $h($item['label']) ?>">
                <?php endif; ?>
              </div>
            </div>
            <?php endif; ?>

            <div class="col-lg-9">
              <h4><?= $h($item['label']) ?></h4>
              <p><?= formatVisionText($item['value']) ?></p>
            </div>

            <?php if (!$iconLeft): ?>
            <div class="col-lg-3">
              <div class="icon-righ">
                <?php if (!empty($item['icon_path'])): ?>
                  <img src="<?= $h($imageBase . $item['icon_path']) ?>" alt="<?= $h($item['label']) ?>">
                <?php endif; ?>
              </div>
            </div>
            <?php endif; ?>

          </div>
        </div>
      </div>
    <?php endforeach; ?>
    <!-- Page Content End -->

    <!-- footer -->
    <?php include ('common/footer.php')?>
    <!-- footer End -->

  </div>
  <!-- Page Wrapper End -->

  <!-- Search Box Start Here -->

  <!-- Search Box End Here -->

  <!-- JS
         ============================================ -->
  <!-- jQuery JS -->
  <script data-cfasync="false" src="/cdn-cgi/scripts/5c5dd728/cloudflare-static/email-decode.min.js"></script>
  <script src="js/jquery.min.js"></script>
  <!-- Popper JS -->
  <script src="js/popper.min.js"></script>
  <!-- Bootstrap JS -->
  <script src="js/bootstrap.min.js"></script>
  <!-- jquery Waypoints JS -->
  <script src="js/jquery.waypoints.min.js"></script>
  <!-- jquery Appear JS -->
  <script src="js/jquery.appear.js"></script>
  <!-- Numinate JS -->
  <script src="js/numinate.min.js"></script>
  <!-- Swiper JS -->
  <script src="js/swiper.min.js"></script>
  <!-- Magnific JS -->
  <script src="js/jquery.magnific-popup.min.js"></script>
  <!-- Circle Progress JS -->
  <script src="js/circle-progress.js"></script>
  <!-- Form Validator -->
  <script src="js/jquery-validate/jquery.validate.min.js"></script>
  <!-- Scripts JS -->
  <script src="js/scripts.js"></script>

  <script defer src="https://static.cloudflareinsights.com/beacon.min.js/v8b253dfea2ab4077af8c6f58422dfbfd1689876627854"
    integrity="sha512-bjgnUKX4azu3dLTVtie9u6TKqgx29RBwfj3QXYt5EKfWM/9hPSAI/4qcV5NACjwAo8UtTeWefx6Zq5PHcMm7Tg=="
    data-cf-beacon='{"rayId":"802d85c2d9390c4a","version":"2023.8.0","r":1,"token":"125856bf84ab44059737e93b01aa0fef","si":100}'
    crossorigin="anonymous"></script>
</body>

</html>