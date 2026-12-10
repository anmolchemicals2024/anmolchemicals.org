<?php
// Path to the file that contains getAboutPageData(), getPageSEO() etc. (adjust to your project)
require_once __DIR__ . '/includes/database-functions.php';

$h = function ($value) {
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$data = getAboutPageData();
$about = $data['content'];
$infoItems = $data['info_items'];
$seo = $data['seo'];

// Vision data (cards + main title). The vision header banner is not used on this page.
$visionData = getOurVisionPageData();
$visionContent = $visionData['content'] ?? [];
$visionItems = $visionData['items'] ?? [];
$visionTitle = trim($visionContent['main_title'] ?? '') ?: 'Our Vision & Values';
$imageBase = '';   // same as the old vision page, e.g. '' or 'admin/'

// Values from the database (the old static text is kept as the fallback)
$mainTitle = trim($about['main_title'] ?? '') ?: 'ABOUT US';
$companyName = trim($about['about_company_name'] ?? '') ?: 'ANMOL CHEMICALS PRIVATE LIMITED';
$link = trim($about['about_link_url'] ?? '');
$headerImage = trim($about['header_image'] ?? '');
$aboutImage = trim($about['about_image'] ?? '') ?: 'images/about-us2.jpg';
$aboutImageAlt = trim($about['about_image_alt'] ?? '') ?: $mainTitle;


// SEO
$metaTitle = trim($seo['meta_title'] ?? '') ?: 'Anmol Chemicals - EXCIPIENTS PAR EXCELLENCE. ';
$metaDescription = trim($seo['meta_description'] ?? '') ?: ' Anmol chemicals - Manufacturers of pharmaceuticals,nutritional supplements,minerals,speciality chemicals etc.';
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

$defaultHeader = 'images/about-bg.jpg';

$headerStyle = $headerImage !== ''
  ? 'style="background-image:url(\'' . $h($headerImage) . '\'), url(\'' . $h($defaultHeader) . '\');"'
  : '';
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
  <?php else: ?>
    <!-- Fallback: paste your existing long keywords meta tag here (used only when no keywords are saved in the admin) -->
    <meta name="keywords"
      content="Anmol Chemicals Pvt. Ltd IP, BP, USP, NF, Ph. Eur, JP, FCC Food Grade Chemicals Pharmaceutical Excipients Manufacturers">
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
  <!-- CSS
         ============================================ -->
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

    /* ---------- Vision cards (icon overlapping the card edge) ---------- */
    .vision-section {
      padding-top: 20px;
      padding-bottom: 20px;
    }

    .vision-main-title {
      text-align: center;
      font-size: 51px;
      line-height: 51px;
      color: black;
      margin-bottom: 30px;
    }

    .vision-row {
      --bs-gutter-y: 70px;
    }

    .vision-card {
      position: relative;
      height: 100%;
      padding: 65px 30px 35px;
      text-align: center;
      background: #fff;
      border-bottom: 4px solid #279eff;
      border-radius: 0 0 50px 0;
      box-shadow: 0 4px 16px 0 rgba(0, 0, 0, 0.06);
    }

    .vision-card-icon {
      position: absolute;
      top: -50px;
      left: 50%;
      margin-left: -50px;
      width: 100px;
      height: 100px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #fff;
      border: 3px solid #279eff;
      border-radius: 50%;
    }

    .vision-card-icon img {
      width: 55px;
      height: 55px;
      object-fit: contain;
    }

    .vision-card h4 {
      font-size: 32px;
      line-height: 34px;
      margin-bottom: 12px;
    }

    .vision-card p {
      margin: 0;
      font-size: 16px;
      line-height: 1.8;
    }

    @media (max-width: 767px) {
      .vision-main-title {
        font-size: 38px;
        line-height: 40px;
        margin-bottom: 55px;
      }
    }
    /* alternate colors: 1st blue, 2nd gray, 3rd blue ... */
    .vision-card.vision-blue {
      background: #279eff;
      border-bottom-color: #fff;
    }

    .vision-card.vision-blue h4,
    .vision-card.vision-blue p {
      color: #fff;
    }

    .vision-card.vision-gray {
      background: #e9e9e9;
    }

    .vision-card.vision-gray h4 {
      color: #111010;
    }

    .vision-card.vision-gray p {
      color: #666;
    }
    /* vision slider */
.vision-swiper {
  padding: 60px 10px 50px;   /* top space so the overlapping icon is not clipped */
}
.vision-swiper .swiper-slide {
  height: auto;
}
.vision-swiper .vision-card {
  height: 100%;
}
.vision-pagination.swiper-pagination {
  position: static;
  margin-top: 30px;
  text-align: center;
}
  </style>
</head>

<body>
  <!-- page wrapper -->
  <div class="page-wrapper">
    <!-- Header Main Area -->
    <?php include('common/header.php') ?>
    <!-- Header Main Area End Here -->
    <!-- Title Bar -->
    <div class="pbmit-title-bar-wrapper pbmit-title-bar-wrapper-about" <?= $headerStyle ?>>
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
      <!-- About Us Start -->
      <section class="section-md-about-us">
        <div class="container">
          <div class="row">
            <div class="col-xl-6 col-md-12">
              <div class="about-us-img-one abut-us-inner">
                <img src="<?= $h($aboutImage) ?>" class="img-fluid w-100" alt="<?= $h($aboutImageAlt) ?>">
                <div class="button-wrapper">
                  <a href="<?= $h($link) ?>" class="button-link" target="_blank">
                    <span class="button-content-wrapper">
                      <span class="button-icon">
                        <i aria-hidden="true" class="fa fa-youtube-play"></i>
                      </span>

                    </span>
                  </a>
                </div>
              </div>
            </div>
            <div class="col-xl-6 col-md-12">
              <div class="pbmit-element-miconheading-style-13 ">
                <div class="pbmit-heading-subheading">
                  <!-- <h4 class="pbmit-subtitle">ABOUT OUR INDUSTRY</h4> -->
                  <h2 class="pbmit-title">WELCOME TO <br>
                    <span style="
                        color: #279eff;
                        font-size: 51px;
                    "><?= $h($companyName) ?></span>
                  </h2>
                </div>
                <!-- <p></p> -->
                <div class="row">
                  <?php foreach ($infoItems as $item): ?>
                    <article class="pbmit-miconheading-style-13 col-md-12">
                      <div class="pbmit-ihbox pbmit-ihbox-style-13">
                        <div class="pbmit-ihbox-box d-flex align-items-start">
                          <div class="pbmit-ihbox-icon">
                            <div class="pbmit-ihbox-icon-wrapper">
                              <?php if (!empty($item['icon'])): ?>
                                <img src="<?= $h($item['icon']) ?>" alt="<?= $h($item['icon_alt']) ?>" width="64" height="64">
                              <?php else: ?>
                                <i class="pbmit-industrey-icon pbmit-industrey-icon-professional"></i>
                              <?php endif; ?>
                            </div>
                          </div>
                          <div class="pbmit-ihbox-contents">
                            <h2 class="pbmit-element-title"><?= $h($item['label']) ?></h2>
                            <div class="pbmit-heading-desc"><?= nl2br($h($item['value'])) ?></div>
                          </div>
                        </div>
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
      <!-- About Us End -->
      <!-- Vision Start -->
      <?php if (!empty($visionItems)): ?>
        <section class="vision-section" id="vision">
          <div class="container">
              <h2 class=" vision-main-title"><?= $h($visionTitle) ?></h2>
            <div class="swiper vision-swiper">
            <div class="swiper-wrapper">
              <?php foreach ($visionItems as $i => $item): ?>
                <div class="swiper-slide">
                  <div class="vision-card <?= $i % 2 === 0 ? 'vision-blue' : 'vision-gray' ?>">
                    <?php if (!empty($item['icon_path'])): ?>
                      <div class="vision-card-icon">
                        <img src="<?= $h($imageBase . $item['icon_path']) ?>" alt="<?= $h($item['icon_alt']) ?>">
                      </div>
                    <?php endif; ?>
                    <h4><?= $h($item['label']) ?></h4>
                    <p><?= formatVisionText($item['value']) ?></p>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="swiper-pagination vision-pagination"></div>
          </div>
          </div>
        </section>
      <?php endif; ?>
      <!-- Vision End -->
      <!-- Counter Start -->

      <!-- Counter End -->
      <!-- Team Start -->

      <!-- Team End -->
      <!-- testimonial Start -->

      <!-- testimonial End -->
    </div>
    <!-- Page Content End -->
    <!-- footer -->

    <?php include('common/footer.php') ?>
    <!-- Search Box End Here -->
    <!-- JS
         ============================================ -->
    <!-- jQuery JS -->
    <script data-cfasync="false" src="../cdn-cgi/scripts/5c5dd728/cloudflare-static/email-decode.min.js"></script>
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
    <!-- Scripts JS -->
    <script src="js/scripts.js"></script>
    <script>
      new Swiper('.vision-swiper', {
        slidesPerView: 1,
        spaceBetween: 30,
        autoplay: { delay: 4000, disableOnInteraction: false },
        pagination: { el: '.vision-pagination', clickable: true },
        breakpoints: {
          768: { slidesPerView: 2 },
          992: { slidesPerView: 3 }
        }
      });
  
      (function () {
        var js =
          "window['__CF$cv$params']={r:'802db127fff1313d',t:'MTY5NDA3NjQ5OS4zODgwMDA='};_cpo=document.createElement('script');_cpo.nonce='',_cpo.src='../cdn-cgi/challenge-platform/scripts/jsd/main.js',document.getElementsByTagName('head')[0].appendChild(_cpo);";
        var _0xh = document.createElement('iframe');
        _0xh.height = 1;
        _0xh.width = 1;
        _0xh.style.position = 'absolute';
        _0xh.style.top = 0;
        _0xh.style.left = 0;
        _0xh.style.border = 'none';
        _0xh.style.visibility = 'hidden';
        document.body.appendChild(_0xh);

        function handler() {
          var _0xi = _0xh.contentDocument || _0xh.contentWindow.document;
          if (_0xi) {
            var _0xj = _0xi.createElement('script');
            _0xj.innerHTML = js;
            _0xi.getElementsByTagName('head')[0].appendChild(_0xj);
          }
        }
        if (document.readyState !== 'loading') {
          handler();
        } else if (window.addEventListener) {
          document.addEventListener('DOMContentLoaded', handler);
        } else {
          var prev = document.onreadystatechange || function () { };
          document.onreadystatechange = function (e) {
            prev(e);
            if (document.readyState !== 'loading') {
              document.onreadystatechange = prev;
              handler();
            }
          };
        }
      })();
    </script>
    <script defer src="../beacon.min.js"
      data-cf-beacon='{"rayId":"802db127fff1313d","version":"2023.8.0","r":1,"b":1,"token":"125856bf84ab44059737e93b01aa0fef","si":100}'>
      </script>
</body>

</html>