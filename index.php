<?php
/* ------------------------------------------------------------------
   DATA  (adjust the path if your data-function file lives elsewhere)
------------------------------------------------------------------- */
require_once __DIR__ . '/includes/database-functions.php';

if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
}

// URL builders – change the pattern here ONLY if your links differ
function categoryUrl($slug)               {   return BASE_URL . 'category/' . urlencode($slug); }
function productUrl($slug,$categorySlug) { return BASE_URL . 'product/' . rawurlencode($slug) . '?category=' . rawurlencode($categorySlug); }

// Font-Awesome icon for a category card (icons are not stored in DB)
function categoryIcon($slug)
{
    $slug = strtolower($slug);
    if (strpos($slug, 'pharma') !== false)  return 'fa fa-medkit pbmit-industrey-icon';
    if (strpos($slug, 'vitamin') !== false) return 'fa fa-heartbeat pbmit-industrey-icon';
    if (strpos($slug, 'nutra') !== false)   return 'fa fa-pagelines';
    if (strpos($slug, 'mineral') !== false) return 'fa fa-tint';
    return 'fa fa-flask';
}

// Several short lines => render as list (Our History), otherwise paragraph
function isListText($text)
{
    $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text))));
    if (count($lines) < 3) return false;
    foreach ($lines as $l) { if (mb_strlen($l) > 60) return false; }
    return true;
}

$home          = getHomeContent();
$homeId        = (int) ($home['id'] ?? 0);
$heroImages    = $homeId ? getHomeHeroImages($homeId) : [];          // use in header.php / hero slider
$aboutDescs    = $homeId ? getHomeAboutDescriptions($homeId) : [];
$categories    = getActiveMainCategories();
$missionItems  = $homeId ? getHomeMissionItems($homeId) : [];
$certificates  = getActiveCertificates();
$eventBanners  = getHomeEventBanners();
$trending      = getAllActiveProductsWithLinks();
$homeSeo       = getPageSEO('home');  

// One setting (popup_status) controls BOTH popups
$popupsActive = (($home['popup_status'] ?? '') === 'active');
$eventPopup   = $popupsActive ? getEventPopupBanner() : null;

if (is_file(__DIR__ . '/config/recaptcha.php')) {
    require_once __DIR__ . '/config/recaptcha.php';
}
$recaptchaSiteKey = defined('RECAPTCHA_SITE_KEY') ? trim((string) RECAPTCHA_SITE_KEY) : '';
$homeEnquiryTypes = getContactPageData()['types'] ?? [];   // same dropdown options as the Contact page
?>
<!DOCTYPE html>
<html lang="en">


<head>
    <script type="text/javascript">
        (function (c, l, a, r, i, t, y) {
            c[a] = c[a] || function () {
                (c[a].q = c[a].q || []).push(arguments)
            };
            t = l.createElement(r);
            t.async = 1;
            t.src = "https://www.clarity.ms/tag/" + i;
            y = l.getElementsByTagName(r)[0];
            y.parentNode.insertBefore(t, y);
        })(window, document, "clarity", "script", "jewiz1vqm6");
    </script>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-HJQ37QJFBZ"></script>
    <script>
        window.dataLayer = window.dataLayer || [];

        function gtag() {
            dataLayer.push(arguments);
        }
        gtag('js', new Date());
        gtag('config', 'G-HJQ37QJFBZ');
    </script>

    <!-- Google tag (gtag.js) -->

    <script async src="https://www.googletagmanager.com/gtag/js?id=G-ZHB9QTF1KJ"></script>
    <script>
        window.dataLayer = window.dataLayer || [];

        function gtag() {
            dataLayer.push(arguments);
        }
        gtag('js', new Date());
        gtag('config', 'G-ZHB9QTF1KJ');
    </script>

    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta http-equiv="x-ua-compatible" content="ie=edge" />

    <title><?= e($homeSeo['meta_title'] ?? '') ?></title>

    <meta name="keywords"
        content=" <?= e($homeSeo['meta_keywords'] ?? '') ?>">

    <meta name="description"
        content="<?= e($homeSeo['meta_description'] ?? '') ?>">

    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />

    <!-- Favicon -->
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.png" />

    <!-- CSS ============================================ -->
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="css/bootstrap.min.css" />
    <!-- Fontawesome -->
    <link rel="stylesheet" href="css/font-awesome.css" />

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.css"
        integrity="sha512-Woz+DqWYJ51bpVk5Fv0yES/edIMXjj3Ynda+KWTIkGoynAMHrqTcDUQltbipuiaD5ymEo9520lyoVOo9jCQOCA=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Flaticon -->
    <link rel="stylesheet" href="css/flaticon.css" />

    <link rel="stylesheet" href="  https://cdnjs.cloudflare.com/ajax/libs/bxslider/4.2.15/jquery.bxslider.css">

    <!-- Base Icons -->
    <link rel="stylesheet" href="css/pbminfotech-base-icons.css" />
    <!-- Swiper -->
    <link rel="stylesheet" href="css/swiper.min.css" />
    <!-- Magnific -->
    <link rel="stylesheet" href="css/magnific-popup.css" />
    <!-- Shortcode CSS -->
    <link rel="stylesheet" href="css/shortcode.css" />
    <!-- Base CSS -->
    <link rel="stylesheet" href="css/base.css" />
    <!-- Style CSS -->
    <link rel="stylesheet" href="css/style.css" />
    <!-- Responsive CSS -->
    <link rel="stylesheet" href="css/responsive.css" />

    <!-- REVOLUTION STYLE SHEETS -->
    <style>
        #wrapper {
            width: 100%;
            margin: 22px auto;
        }

        .bxslider a {
            cursor: grab;
        }

     a.slide {
    display: block;
    height: auto;
        }

        .bx-wrapper img,
        .bxslider a.slide img {
            width: 100%;
            height: auto;
            object-fit: contain;
            display: block;
            margin: 0;
        }

        /* smaller arrows so they don't cover the banner on mobile */
        @media (max-width: 768px) {
            .bx-wrapper .bx-controls-direction a {
                width: 28px;
                height: 28px;
                margin-top: -14px;
            }
        }
        ul.list {
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            list-style: none;
            padding: 0;
            margin: 0;
        }

        ul.list li {
            width: 25%;
            font-size: 13px;
            position: relative;
            display: none;
            padding: 0px 12px;
            box-sizing: border-box;
        }

            ul.list li:before {
                content: "\f105";
                position: absolute;
                left: 0;
                font-family: 'FontAwesome';
                color: #03a9f4;
                font-weight: bold;
            }

            ul.list li a {
                text-decoration: none;
            }

            button {
                display: block;
                margin: 10px 0;
            }

            .section-title h2,
            .section-title-w h2,
            .section-title-l h2 {
                position: relative;
                color: #03a9f4;
                line-height: 1.2;
                margin-bottom: 1rem !important;
            }

            .keywordlist {
                border: 2px dotted #03a9f4;
                padding: 50px;
            }

            .cert-frame {
                position: relative;
                width: 100%;
                height: 100%;
                aspect-ratio: 4 / 2.5;                       /* match your frame image ratio */
                background: url('images/certi-logo/cert-frame.webp') center / 100% 100% no-repeat;
            }

           .cert-frame img {
                position: absolute;
                inset: 0;                       /* top/right/bottom/left = 0 */
                margin: auto;                   /* centers it both ways */
                height: 65% !important;         /* controls the CERTIFICATE size */
                width: auto !important;
                max-width: 70% !important;
                aspect-ratio: 1 / 1;            /* your 300x300 images */
                object-fit: contain;
                /* transform: none !important;     stops theme hover/zoom from moving it */
            }

            /* Responsive */
            @media (max-width: 768px) {
                ul.list li {
                    width: 50%;
                }
            }

            @media (max-width: 480px) {
                ul.list li {
                    width: 100%;
                }
            }

            .home-enquiry-form .field-error { color: #ff9a9a; font-size: 13px; margin-top: 4px; }
                .home-enquiry-form .field-error:empty { display: none; }
                .home-enquiry-form .is-invalid { border-color: #dc3545; }
                .home-enquiry-form .alert { margin-top: 15px; }
                .home-enquiry-form .contact-hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }

                /* blur + focus effect on the existing slider */
                .bxslider a.slide img {
                filter: blur(3px) brightness(.9);   /* .6 = darker, 1 = normal */
                opacity: 1;
                transform: scale(.94);
                transition: filter .5s ease, transform .5s ease;
                }
                .bxslider a.slide.is-focus img {
                filter: none;
                transform: scale(1);
                }

                /* Event popup: larger on desktop, fits the screen on mobile */
                .event-popup-dialog { max-width: 1100px; width: 95%; }
                #eventModal .modal-content img {
                    width: 100%;
                    max-height: 80vh;
                    object-fit: contain;
                }
                @media(max-width:425px) {
                .page-content { margin: 12px 0px !important; }
                 
                }
    </style>

</head>


<body>

    <!-- page wrapper -->
    <div class="page-wrapper">
        
        <?php include('common/header.php') ?>
        <!-- Header Main Area -->
        <!-- Header Main Area End Here -->
        <!-- Page Content -->
        <div class="page-content" id="page-content">
            <!-- About Us Start -->
            <section class="section-md">
                <div class="container">
                    <div class="row g-0">
                        <div class="col-md-6">
                            <div class="about-single-one">
                                <div class="pbmit-heading-subheading">

                                    <h2 class="pbmit-title"><?= e($home['about_title'] ?? '') ?><br>
                                        <p style="" class="home-abt-ttl"> <?= e($home['about_company_name'] ?? '') ?></p>
                                    </h2>

                                </div>

                                <div class="about-us-single-one">
                                    <ul class="list-group list-group-borderless">
                                        <?php foreach ($aboutDescs as $desc) { ?>
                                            <li class="list-group-item"><?= nl2br(e($desc['description'])) ?></li>
                                        <?php } ?>
                                    </ul>
                                </div>

                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="about-us-img-one">

                               <img
                                        src="<?= e(!empty($home['about_image'])
                                            ? $home['about_image']
                                            : BASE_URL . 'images/about-us2.jpg') ?>"
                                        class="img-fluid"
                                        alt="<?= e($home['about_image_alt'] ?? '') ?>"
                                    />

                                <?php if (!empty($home['about_link_url'])) { ?>
                                    <div class="button-wrapper">
                                        <a href="<?= e($home['about_link_url']) ?>" target="_blank" class="button-link">
                                            <span class="button-content-wrapper">
                                                <span class="button-icon">
                                                    <?php
                                                    $logo = trim($home['about_link_logo'] ?? '');
                                                    if ($logo === '') { ?>
                                                        <i aria-hidden="true" class="fa fa-youtube-play"></i>
                                                    <?php } elseif (strpos($logo, 'fa') === 0) { ?>
                                                        <i aria-hidden="true" class="<?= e($logo) ?>"></i>
                                                    <?php } else { ?>
                                                        <img src="<?= e($logo) ?>" alt="<?= e($home['about_link_logo_alt'] ?? '') ?>">
                                                    <?php } ?>
                                                </span>
                                                <span class="button-text"><?= e($home['about_link_name'] ?? '') ?></span>
                                            </span>
                                        </a>
                                    </div>
                                <?php } ?>

                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- About Us End -->

            <section>
                <div class="container">
                    <div class="pbmit-element-miconheading-style-1">
                        <div class="swiper-slider" data-autoplay="false" data-dots="true" data-arrows="false"
                            data-columns="1" data-margin="30" data-effect="slide">
                            <div class="swiper-wrapper">

                                <div class="swiper-slide">
                                    <!-- Slide1 -->
                                    <article class="pbmit-miconheading-style-1">
                                        <div class="pbmit-ihbox pbmit-ihbox-style-1">
                                            <div class="pbmit-ihbox-box d-flex align-items-center">
                                                <div class="pbmit-ihbox-icon">
                                                    <div class="pbmit-ihbox-icon-wrapper">
                                                        <i class="pbmit-industrey-icon pbmit-industrey-icon-trophy"></i>
                                                    </div>
                                                </div>
                                                <div class="pbmit-ihbox-contents">
                                                    <h2 class="pbmit-element-title">Established in 1976</h2>
                                                </div>
                                                <div class="pbmit-ihbox-overlay">
                                                    <div class="pbmit-ihbox-icon">
                                                        <div class="pbmit-ihbox-icon-wrapper">
                                                            <i class="pbmit-industrey-icon pbmit-industrey-icon-trophy"></i>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                </div>

                                <div class="swiper-slide">
                                    <!-- Slide2 -->
                                    <article class="pbmit-miconheading-style-1">
                                        <div class="pbmit-ihbox pbmit-ihbox-style-1">
                                            <div class="pbmit-ihbox-box d-flex align-items-center">
                                                <div class="pbmit-ihbox-icon">
                                                    <div class="pbmit-ihbox-icon-wrapper">
                                                        <i class="pbmit-industrey-icon pbmit-industrey-icon-medal"></i>
                                                    </div>
                                                </div>
                                                <div class="pbmit-ihbox-contents">
                                                    <h2 class="pbmit-element-title">
                                                        47 years in <br />the industry
                                                    </h2>
                                                </div>
                                                <div class="pbmit-ihbox-overlay">
                                                    <div class="pbmit-ihbox-icon">
                                                        <div class="pbmit-ihbox-icon-wrapper">
                                                            <i class="pbmit-industrey-icon pbmit-industrey-icon-medal"></i>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                </div>

                                <div class="swiper-slide">
                                    <!-- Slide3 -->
                                    <article class="pbmit-miconheading-style-1">
                                        <div class="pbmit-ihbox pbmit-ihbox-style-1">
                                            <div class="pbmit-ihbox-box d-flex align-items-center">
                                                <div class="pbmit-ihbox-icon">
                                                    <div class="pbmit-ihbox-icon-wrapper">
                                                        <i class="pbmit-industrey-icon pbmit-industrey-icon-winner"></i>
                                                    </div>
                                                </div>
                                                <div class="pbmit-ihbox-contents">
                                                    <h2 class="pbmit-element-title">International Awards for Access</h2>
                                                </div>
                                                <div class="pbmit-ihbox-overlay">
                                                    <div class="pbmit-ihbox-icon">
                                                        <div class="pbmit-ihbox-icon-wrapper">
                                                            <i class="pbmit-industrey-icon pbmit-industrey-icon-winner"></i>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Service Start (Our Products) -->
            <section class="service-bg-one">
                <div class="container">
                    <div class="pbmit-heading-subheading text-light text-center">
                        <h2 class="pbmit-title our-products-title">
                            Our Products
                        </h2>
                    </div>

                    <div class="swiper-slider" data-autoplay="true" data-dots="true" data-arrows="false"
                        data-columns="3" data-margin="30" data-effect="slide">

                        <div class="swiper-wrapper">

                            <?php foreach ($categories as $cat) {
                                $catUrl = categoryUrl($cat['slug']); ?>
                                <div class="swiper-slide">
                                    <article class="pbmit-service-style-1">
                                        <div class="pbminfotech-post-item">
                                            <div class="pbmit-service-img-wrapper">
                                                <div class="pbmit-featured-wrapper">
                                                    <img src="<?= e($cat['image']) ?>" class="img-fluid" alt="<?= e(!empty($cat['image_alt']) ? $cat['image_alt'] : $cat['category_name']) ?>" />
                                                </div>
                                            </div>

                                            <div class="pbminfotech-box-content">
                                                <div class="pbminfotech-box-content-inner">

                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <h3 class="pbmit-service-title">
                                                            <a href="<?= e($catUrl) ?>"><?= e($cat['category_name']) ?></a>
                                                        </h3>
                                                        <div class="pbmit-service-icon-wrapper">
                                                            <i class="<?= e(categoryIcon($cat['slug'])) ?>" aria-hidden="true"></i>
                                                        </div>
                                                    </div>

                                                    <div class="pbmit-service-content">
                                                        <p>
                                                            <?= e($cat['description']) ?>
                                                        </p>
                                                    </div>

                                                    <div class="pbmit-service-btn">
                                                        <a class="btn-arrow" href="<?= e($catUrl) ?>">
                                                            <span>View More</span></a>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                </div>
                            <?php } ?>

                        </div>
                    </div>
                </div>

                <div class="text-center">
                    <a href="all-products.php" class="pbmit-btn pbmit-btn-shape-round pbmit-btn-outline">
                        <span>View All Products</span>
                    </a>
                </div>
            </section>
            <!-- Service End -->

            <!-- Tab Start (Mission / Vision / Values) -->
            <section class="tab-bg-one">
                <div class="container">
                    <div class="row">
                        <div class="col-xl-7 col-md-12">
                            <div class="tab-single-one">

                                <div class="pbmit-heading-subheading text-light">
                                    <h2 class="pbmit-title">
                                        <?= e($home['mission_main_title'] ?? '') ?>
                                    </h2>
                                </div>

                                <div class="pbmit-tab-style-1">

                                    <ul class="nav nav-tabs" role="tablist">
                                        <?php foreach ($missionItems as $i => $item) { ?>
                                            <li class="nav-item" role="presentation">
                                                <a class="nav-link<?= $i === 0 ? ' active' : '' ?>" data-bs-toggle="tab"
                                                    href="#tab-2-<?= $i + 1 ?>"
                                                    aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" role="tab"
                                                    <?= $i === 0 ? '' : 'tabindex="-1"' ?>>
                                                    <span><?= e(mb_strtoupper($item['title'], 'UTF-8')) ?></span>
                                                </a>
                                            </li>
                                        <?php } ?>
                                    </ul>

                                    <div class="tab-content">
                                        <?php foreach ($missionItems as $i => $item) { ?>
                                            <div class="tab-pane<?= $i === 0 ? ' show active' : '' ?>" id="tab-2-<?= $i + 1 ?>" role="tabpanel">
                                                <div class="pbmit-column-inner">
                                                    <div class="row g-0 align-items-center">

                                                        <div class="col-md-5">
                                                            <div class="tab-img-wrapper">
                                                                <img src="<?= e($item['image_path']) ?>" class="img-fluid" alt="<?= e($item['image_alt']) ?>" />
                                                            </div>
                                                        </div>

                                                        <div class="col-md-6">
                                                            <div class="pbmit-tab-content-wrapper">
                                                                <?php if (isListText($item['description'])) { ?>
                                                                    <ul class="list-group list-group-borderless">
                                                                        <?php foreach (preg_split('/\R/', trim($item['description'])) as $line) {
                                                                            if (trim($line) === '') continue; ?>
                                                                            <li class="list-group-item">
                                                                                <?= e(trim($line)) ?>
                                                                            </li>
                                                                        <?php } ?>
                                                                    </ul>
                                                                <?php } else { ?>
                                                                    <?= nl2br(e($item['description'])) ?>
                                                                <?php } ?>
                                                            </div>
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>
                                        <?php } ?>
                                    </div>

                                </div>
                            </div>
                        </div>

                        <div class="col-xl-5 col-md-12">
                            <div class="tab-img">

                                <img src="<?= e($home['mission_big_image'] ?? '') ?>" class="img-fluid msn-rit" alt="<?= e($home['mission_big_image_alt'] ?? '') ?>" />

                                <div class="pbmit-ihbox pbmit-ihbox-style-4">
                                    <div class="pbmit-ihbox-box">
                                        <div class="pbmit-ihbox-headingicon d-flex align-items-center">

                                            <div class="pbmit-ihbox-icon">
                                                <div class="pbmit-ihbox-icon-wrapper pbmit-ihbox-icon-type-image">
                                                    <img src="<?= e($home['mission_small_image'] ?? '') ?>" alt="<?= e($home['mission_small_image_alt'] ?? '') ?>" />
                                                </div>
                                            </div>

                                            <div class="pbmit-ihbox-contents">
                                                <h2 class="pbmit-element-title">
                                                    <?= nl2br(e($home['mission_small_image_caption'] ?? '')) ?>
                                                </h2>
                                            </div>

                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>
                </div>
            </section>
            <!-- Tab End -->

            <!-- Portfolio Start (Manufacturing Facilities) -->
            <section class="section-lg">
                <div class="container">
                    <div class="pbmit-heading-subheading text-center">
                        <h2 class="pbmit-title">
                            <?= e($home['facility_title'] ?? '') ?>
                        </h2>

                        <div class="container">
                            <p><?= nl2br(e($home['facility_description'] ?? '')) ?></p>
                        </div>
                    </div>

                    <div class="swiper-slider" data-autoplay="true" data-loop="true" data-dots="false"
                        data-arrows="false" data-columns="4" data-margin="30" data-effect="slide">

                        <div class="swiper-wrapper">

                            <?php foreach ($certificates as $cert) { ?>
                                <div class="swiper-slide">
                                    <article class="pbmit-portfolio-style-1 manufacture">
                                        <div class="pbminfotech-post-content">

                                            <div class="pbmit-portfolio-img-wrapper">
                                                <div class="pbmit-featured-wrapper">
                                                    <div class="cert-frame">
                                                        <img src="<?= e($cert['certificate_image']) ?>" alt="<?= e(!empty($cert['certificate_image_alt']) ? $cert['certificate_image_alt'] : $cert['certificate_name']) ?>" />
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="pbminfotech-box-content">
                                                <div class="pbminfotech-titlebox">
                                                    <h6 class="pbmit-port-cat">
                                                        <a href="#" rel="tag"><?= e($cert['certificate_name']) ?></a>
                                                    </h6>
                                                </div>
                                            </div>

                                        </div>
                                    </article>
                                </div>
                            <?php } ?>

                        </div>
                    </div>
                </div>
            </section>
            <!-- Portfolio End -->

            <!-- Appoinment Start -->
            <section class="appoinment-bg-one">
                <div class="container g-0">
                    <div class="row g-0">
                        <div class="col-md-12 col-lg-6">
                            <div class="appoinment-form">

                                <div class="pbmit-heading-subheading text-white">
                                    <h4 class="pbmit-subtitle">CONATCT US</h4>
                                    <h2 class="pbmit-title req">Request a call back</h2>
                                </div>

                                <div class="pbmit-heading-desc">
                                </div> <br>

                               <form class="form-style-1 home-enquiry-form" method="post" id="home-enquiry-form"
                                    action="contact-submit.php" novalidate>
                                    <div class="row">

                                        <div class="col-sm-6">
                                            <input type="text" name="name" class="form-control" placeholder="Your name"
                                                aria-label="Your name" maxlength="150" autocomplete="name" required>
                                            <div class="field-error" data-error-for="name"></div>
                                        </div>

                                        <div class="col-sm-6">
                                            <input type="email" name="email" class="form-control" placeholder="Email address"
                                                aria-label="Email address" maxlength="150" autocomplete="email" required>
                                            <div class="field-error" data-error-for="email"></div>
                                        </div>

                                        <div class="col-sm-6">
                                            <input type="tel" name="phone" class="form-control" placeholder="Your Number"
                                                aria-label="Your Number" maxlength="30" autocomplete="tel" required>
                                            <div class="field-error" data-error-for="phone"></div>
                                        </div>

                                        <div class="col-sm-6">
                                            <input type="text" name="company_name" class="form-control" placeholder="Company Name"
                                                aria-label="Company Name" maxlength="255" autocomplete="organization" required>
                                            <div class="field-error" data-error-for="company_name"></div>
                                        </div>

                                        <?php if (!empty($homeEnquiryTypes)) { ?>
                                            <div class="col-sm-12">
                                                <select name="enquiry_type" class="form-select" aria-label="Enquiry type">
                                                    <option value="" selected>Select Industry Services</option>
                                                    <?php foreach ($homeEnquiryTypes as $type) { ?>
                                                        <option value="<?= e($type) ?>"><?= e($type) ?></option>
                                                    <?php } ?>
                                                </select>
                                                <div class="field-error" data-error-for="enquiry_type"></div>
                                            </div>
                                        <?php } ?>

                                        <div class="col-sm-12">
                                            <textarea name="message" class="form-control" placeholder="Write here message"
                                                aria-label="Message" maxlength="2000"></textarea>
                                            <div class="field-error" data-error-for="message"></div>
                                        </div>

                                        <!-- Honeypot: real visitors never see or fill this field -->
                                        <div class="contact-hp" aria-hidden="true">
                                            <label for="home_hp_c3x9">Leave this field empty</label>
                                            <input type="text" name="hp_c3x9" id="home_hp_c3x9" tabindex="-1" autocomplete="off">
                                        </div>

                                        <div class="col-sm-12">
                                            <?php if ($recaptchaSiteKey !== '') { ?>
                                                <div class="g-recaptcha" id="home-recaptcha" data-sitekey="<?= e($recaptchaSiteKey) ?>"></div>
                                            <?php } else { ?>
                                                <p class="field-error">The security check is not set up yet. Please try again later.</p>
                                            <?php } ?>
                                            <div class="field-error" data-error-for="captcha"></div>
                                        </div>

                                        <div class="col-sm-12">
                                            <button type="submit" class="pbmit-btn pbmit-btn-shape-round pbmit-btn-blackish">
                                                <i class="form-btn-loader fa fa-circle-o-notch fa-spin fa-fw d-none"></i>
                                                <span>Request an Estimate</span>
                                            </button>
                                        </div>

                                        <div class="col-sm-12" id="home-form-message" aria-live="polite"></div>

                                    </div>
                                </form>

                            </div>
                        </div>

                        <div class="col-md-12 col-lg-6">
                            <div class="appoinment-single">
                                <div class="appoinment-content">
                                    <div class="pbmit-heading-subheading text-light">
                                        <h2 class="pbmit-title"><?= e($eventBanners[0]['home_title']) ?></h2>

                                      <div id="wrapper">
                                                <?php
                                                $sliderBanners = $eventBanners;
                                                while (count($sliderBanners) < 6 && !empty($eventBanners)) {
                                                    $sliderBanners = array_merge($sliderBanners, $eventBanners);
                                                }
                                                ?>
                                                <div class="bxslider">
                                                    <?php foreach ($sliderBanners as $banner) { ?>
                                                    <a href="javascript:void(0);" class="slide">
                                                        <img src="<?= e($banner['image_path']) ?>" class="img-fluid"
                                                            alt="<?= e($banner['image_title'] ?: $banner['home_title']) ?>">
                                                    </a>
                                                    <?php } ?>
                                                </div>
                                                </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </section>
            <!-- Appoinment End -->

        </div>
        <!-- Page Content End -->

    </div>

    <div class="section-title mb-6 pb-1 w-75 text-center mx-auto">
        <h2 class="m-0">Our Trending Products :</h2>
    </div>

    <div class="container">
    <div class="keywordlist">

        <ul class="list">
        
              <?php foreach ($trending as $prod) {
                        if (empty($prod['category_slug'])) { ?>
                            <li><?= e($prod['product_name']) ?></li>
                        <?php } else { ?>
                    <li>
                        <a href="<?= e(productUrl($prod['slug'], $prod['category_slug'])) ?>">
                            <?= e($prod['product_name']) ?>
                        </a>
                    </li>
                        <?php }
                    } ?>
        </ul>

        <button id="showMore">Show More</button>
        <button id="showLess" style="display: none;">Show Less</button>

    </div>
</div>

    <!-- page wrapper End -->

    <!-- Search Box Start Here -->
    <div class="pbmit-search-overlay">
        <div class="pbmit-icon-close"></div>
        <div class="pbmit-search-outer">
            <form class="pbmit-site-searchform">
                <input type="search" class="form-control field searchform-s" name="s" placeholder="Search …" />
                <button type="submit">
                    <i class="pbmit-base-icon-search-1"></i>
                </button>
            </form>
        </div>
    </div>

    <?php include('common/footer.php') ?>
    <!-- Search Box End Here -->

    <!-- JS ============================================ -->
    <script data-cfasync="false" src="cdn-cgi/scripts/5c5dd728/cloudflare-static/email-decode.min.js"></script>
    <script src="js/jquery.min.js"></script>
    <script src="js/popper.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.waypoints.min.js"></script>
    <script src="js/jquery.appear.js"></script>
    <script src="js/numinate.min.js"></script>
    <script src="js/swiper.min.js"></script>
    <script src="js/jquery.magnific-popup.min.js"></script>
    <script src="js/circle-progress.js"></script>
    <script src="js/jquery-validate/jquery.validate.min.js"></script>
    <script src="js/scripts.js"></script>
    <script src="revolution/rslider.js"></script>
    <script src="revolution/rbtools.min.js"></script>
    <script src="revolution/rs6.min.js"></script>

    <?php $showPopup = $popupsActive && !empty($home['popup_title']); ?>

    <?php if ($showPopup) { ?>
        <script type="text/javascript">
            $(window).on('load', function () {
                $('#myModal').modal('show');
            });

            // Add an event listener to the close button
            $('#myModal .close').on('click', function () {
                $('#myModal').modal('hide');
            });

           setTimeout(() => {
                $('#myModal').modal('hide');

                <?php if (!$eventPopup) { ?>
                // Scroll to the "About Us" section (only when no event popup follows)
                $('html, body').animate({
                    scrollTop: $('#page-content').offset().top
                }, 1000);
                <?php } ?>
            }, 10000);
        </script>

        <!-- The Modal -->
        <div class="modal" id="myModal">
            <div class="modal-dialog">
                <div class="modal-content">

                    <!-- Modal Header -->
                    <div class="modal-header">
                        <h5 class="modal-title modl-title"><?= e($home['popup_title']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <!-- Modal body -->
                    <div class="modal-body">
                        <div class="bodytext popup-description">
                            <?= $home['popup_description'] ?>
                        </div>
                    </div>
                    <!-- Modal footer -->
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
                    </div>

                </div>
            </div>
        </div>
    <?php } ?>

            <?php if ($eventPopup) { ?>
            <div class="modal fade" id="eventModal" tabindex="-1" aria-label="Event banner">
                <div class="modal-dialog modal-dialog-centered modal-xl event-popup-dialog">
                    <div class="modal-content border-0 bg-transparent position-relative">
                        <button type="button" class="btn-close position-absolute top-0 end-0 m-2 bg-white p-2"
                            style="z-index:5;" data-bs-dismiss="modal" aria-label="Close"></button>
                        <img src="<?= e($eventPopup['image_path']) ?>" class="img-fluid rounded"
                            alt="<?= e($eventPopup['image_title']) ?>">
                    </div>
                </div>
            </div>
        <?php } ?>

    <?php if ($eventPopup) { ?>
    <script>
        $(window).on('load', function () {
            var $event = $('#eventModal');
            var firstPopup = <?= $showPopup ? 'true' : 'false' ?>;

            if (firstPopup) {
                // open the event popup as soon as the first one closes (button, timer, Esc or outside click)
                $('#myModal').one('hidden.bs.modal', function () {
                    $event.modal('show');
                });
            } else {
                $event.modal('show');
            }

            // after the event popup closes, scroll to the page content
            $event.on('hidden.bs.modal', function () {
                $('html, body').animate({ scrollTop: $('#page-content').offset().top }, 1000);
            });
        });
    </script>
    <?php } ?>

    <script>
        (function () {
            var js =
                "window['__CF$cv$params']={r:'802db11bec932b7d',t:'MTY5NDA3NjQ5Ny40NzkwMDA='};_cpo=document.createElement('script');_cpo.nonce='',_cpo.src='cdn-cgi/challenge-platform/scripts/jsd/main.js',document.getElementsByTagName('head')[0].appendChild(_cpo);";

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

    <script defer src="beacon.min.js"
        data-cf-beacon='{"rayId":"802db11bec932b7d","version":"2023.8.0","r":1,"b":1,"token":"125856bf84ab44059737e93b01aa0fef","si":100}'>
    </script>

    <script>
        $(document).ready(function () {

            const $list = $('.list li');
            const $showMore = $('#showMore');
            const $showLess = $('#showLess');

            const itemsToShow = 20; // Number of items to initially show

               $list.hide();

            // Display initial products
            $list.slice(0, itemsToShow).show();

              // Show More button visibility
            if ($list.length <= itemsToShow) {
                $showMore.hide();
            } else {
                $showMore.show();
            }

               // Show More
            $showMore.on('click', function () {
                const hiddenItems = $list.filter(':hidden');
                hiddenItems.slice(0, itemsToShow).show();
                if ($list.filter(':hidden').length === 0) {
                    $showMore.hide();
                    $showLess.show();
                }
            });

            // Show Less
            $showLess.on('click', function () {
                $list.hide();
                $list.slice(0, itemsToShow).show();
                $showLess.hide();
                $showMore.show();
            });

        });
    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/js/lightbox.min.js"
        integrity="sha512-Ixzuzfxv1EqafeQlTCufWfaC6ful6WFqIz4G+dWvK0beHw0NVJwvCKSgafpy5gwNqKmgUfIBraVwkKI+Cz0SEQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bxslider/4.2.15/jquery.bxslider.js"></script>

   <script>
$(window).on('load', function () {
    var $slider = $('.bxslider');
    var slider;

    function focusCenter() {
        var $view = $slider.closest('.bx-viewport');
        if (!$view.length) return;
        var r = $view[0].getBoundingClientRect();
        var mid = r.top + r.height / 2;
        var best = null, bestDist = Infinity;

        $slider.children('a.slide').each(function () {
            var b = this.getBoundingClientRect();
            var d = Math.abs(b.top + b.height / 2 - mid);
            if (d < bestDist) { bestDist = d; best = this; }
        });

        $slider.children('a.slide').removeClass('is-focus');
        if (best) $(best).addClass('is-focus');
    }

    function getMargin() {
        return window.innerWidth <= 768 ? 10 : 20;
    }

    function initSlider() {
        slider = $slider.bxSlider({
            mode: 'vertical',
            speed: 500,
            slideMargin: getMargin(),
            infiniteLoop: true,
            pager: false,
            controls: true,
            auto: true,
            minSlides: 3,
            maxSlides: 3,
            moveSlides: 1,
            adaptiveHeight: false,
            slideSelector: 'a.slide',
            onSliderLoad: focusCenter,
            onSlideBefore: function ($slide) {
                $slider.children('a.slide').removeClass('is-focus');
                $slide.next('a.slide').addClass('is-focus');
            },
            onSlideAfter: focusCenter
        });
    }

    initSlider();

    // re-measure slides when the screen size or orientation changes
    var resizeTimer;
    $(window).on('resize orientationchange', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            slider.destroySlider();
            initSlider();
        }, 250);
    });
});
</script>
    <?php if ($recaptchaSiteKey !== '') { ?>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php } ?>

<script>
    (function () {
        var form = document.getElementById('home-enquiry-form');
        if (!form) { return; }

        var button = form.querySelector('button[type="submit"]');
        var label = button.querySelector('span');
        var loader = button.querySelector('.form-btn-loader');
        var box = document.getElementById('home-form-message');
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

            if (document.getElementById('home-recaptcha') && window.grecaptcha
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