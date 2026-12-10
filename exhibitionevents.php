<?php
require_once __DIR__ . '/includes/database-functions.php';

if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
}

/* ------------------------------------------------------------------
   EVENT DATA
   ?slug=xxx  -> that event, otherwise the first active event
------------------------------------------------------------------- */
$events    = getActiveEvents();
$eventSlug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

$eventSeo       = getPageSEO('events');  

$event = $eventSlug !== '' ? getActiveEventBySlug($eventSlug) : [];
if (empty($event)) {
    $event = $events[0] ?? [];
}

$eventId       = (int) ($event['id'] ?? 0);
$bannerImages  = $eventId ? getEventImages($eventId, 'banner')  : [];   // Current Exhibitions carousel
$galleryImages = $eventId ? getEventImages($eventId, 'gallery') : [];   // Events & Exhibitions gallery

$pageTitle   = $event['breadcrumb_title'] ?? 'Events Gallery';
$metaDesc    = trim(strip_tags($eventSeo ['meta_description'] ?? ''));
$metaDesc    = $metaDesc !== '' ? mb_substr($metaDesc, 0, 160) : 'Bulk Drugs / API, Excipients Manufacturers Companies Mumbai - Careers.';

    $headerStyle = !empty($event['header_image'])
    ? ' style="background-image: url(\'' . e($event['header_image']) . '\') !important;"'
    : '';
?>
<!doctype html>
<html class="no-js" lang="en">
   <head>
      <meta charset="utf-8">
      <meta http-equiv="x-ua-compatible" content="ie=edge">
      <title><?= e($eventSeo ['meta_title'] ?? '') ?></title>
      <meta name="description" content="<?= e($metaDesc) ?>">
      <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
      <meta name="keywords"
         content="<?= e($eventSeo ['meta_keywords'] ?? '') ?>">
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
      <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
      <style>
         .pbmit-slider-area {
         display: none;
         }
         #wrapper {
         width: 300px;
         margin: 50px auto;
         }
         a.slide {
         width: 125px;
         height: 125px;
         }
         .bx-wrapper .bx-prev {
         left: calc(50% - 16px) !important;
         top: -2em !important;
         -webkit-transform: rotate(90deg);
         transform: rotate(90deg);
         }
         .bx-wrapper .bx-next {
         right: calc(50% - 16px) !important;
         top: calc(100% + 2em) !important;
         -webkit-transform: rotate(90deg);
         transform: rotate(90deg);
         }
         .col-md-4 img {
         width: 100%;
         height: 250px;
         }
         img.img-fluid.rounded.aos-init.aos-animate {
         padding: 10px;
         border-radius: 27px;
         border-radius: 27px !important;
         }
         .header-style-1 .pbmit-social-links {
         display: none;
         }
         @media(max-width: 768px){
         .col-md-4 img {
         width: 100%;
         height: 150px !important;
         }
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
         <div class="pbmit-title-bar-wrapper pbmit-title-bar-wrapper-career"<?= $headerStyle ?>>
            <div class="container">
               <div class="pbmit-title-bar-content">
                  <div class="pbmit-title-bar-content-inner">
                     <div class="pbmit-tbar">
                        <div class="pbmit-tbar-inner container">
                           <h1 class="pbmit-tbar-title"> <?= e(mb_strtoupper($pageTitle, 'UTF-8')) ?></h1>
                        </div>
                     </div>
                     <div class="pbmit-breadcrumb">
                        <div class="pbmit-breadcrumb-inner">
                           <span><a title="" href="index.php" class="home"><span>Home</span></a></span>
                           <span class="sep"><i class="pbmit-base-icon-angle-double-right"></i></span>
                           <span><span class="post-root post post-post current-item"><?= e($pageTitle) ?></span></span>
                        </div>
                     </div>
                  </div>
               </div>
            </div>
         </div>
         <!-- Title Bar End-->
         <!-- Page Content -->
         <div class="page-content container">

            <?php if (!empty($bannerImages)) { ?>
            <h4 Class="text-center m-5"><?= e($event['banner_title'] ?? '') ?></h4>
            <hr>
            <div id="carouselExampleIndicators" class="carousel slide" data-bs-ride="carousel">
               <?php if (count($bannerImages) > 1) { ?>
               <div class="carousel-indicators">
                  <?php foreach ($bannerImages as $i => $banner) { ?>
                  <button type="button" data-bs-target="#carouselExampleIndicators" data-bs-slide-to="<?= $i ?>"<?= $i === 0 ? ' class="active"' : '' ?>></button>
                  <?php } ?>
               </div>
               <?php } ?>
               <div class="carousel-inner">
                  <?php foreach ($bannerImages as $i => $banner) { ?>
                  <div class="carousel-item<?= $i === 0 ? ' active' : '' ?>">
                     <a href="<?= e($banner['image_path']) ?>"
                        title="<?= e($banner['image_title']) ?>"
                        class="col-md-4 event-banner-link">
                        <img src="<?= e($banner['image_path']) ?>" class="img-fluid rounded" alt="<?= e(!empty($banner['image_alt']) ? $banner['image_alt'] : $banner['image_title']) ?>" data-aos="zoom-in">
                     </a>
                  </div>
                  <?php } ?>
               </div>
               <?php if (count($bannerImages) > 1) { ?>
               <button class="carousel-control-prev" type="button" data-bs-target="#carouselExampleIndicators"
                  data-bs-slide="prev">
               <span class="carousel-control-prev-icon" aria-hidden="true"></span>
               <span class="visually-hidden">Previous</span>
               </button>
               <button class="carousel-control-next" type="button" data-bs-target="#carouselExampleIndicators"
                  data-bs-slide="next">
               <span class="carousel-control-next-icon" aria-hidden="true"></span>
               <span class="visually-hidden">Next</span>
               </button>
               <?php } ?>
            </div>
            <?php } ?>

            <!-- Contact Start -->
            <?php if (!empty($galleryImages)) { ?>
            <div class="container">
               <h4 Class="text-center m-5"><?= e($event['gallery_title'] ?? '') ?></h4>
               <hr>
               <div class="container">
               </div>
              <div class="row event-gallery">
                  <?php foreach ($galleryImages as $img) { ?>
                  <a href="<?= e($img['image_path']) ?>"
                     title="<?= e($img['image_title']) ?>"
                     class="col-md-4 event-gallery-link">
                     <img src="<?= e($img['image_path']) ?>"
                       alt="<?= e(!empty($img['image_alt']) ? $img['image_alt'] : $img['image_title']) ?>"
                        class="img-fluid rounded" data-aos="zoom-in">
                  </a>
                  <?php } ?>
               </div>
            </div>
            <?php } ?>
            <!-- Contact End -->
         </div>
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
      <script>
         jQuery(function ($) {

            // Escape the title before showing it as the caption
            function caption(item) {
               return $('<div>').text(item.el.attr('title') || '').html();
            }

            // Events & Exhibitions gallery
            $('.event-gallery').magnificPopup({
               delegate: 'a.event-gallery-link',
               type: 'image',
               closeOnContentClick: false,
               closeBtnInside: true,
               gallery: {
                  enabled: true,
                  navigateByImgClick: true,
                  preload: [0, 1]
               },
               image: { titleSrc: caption }
            });

            // Current Exhibitions carousel
            $('#carouselExampleIndicators').magnificPopup({
               delegate: 'a.event-banner-link',
               type: 'image',
               gallery: { enabled: true },
               image: { titleSrc: caption }
            });

         });
      </script>
      <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
      <script>
         AOS.init();
      </script>
      <script defer src="https://static.cloudflareinsights.com/beacon.min.js/v8b253dfea2ab4077af8c6f58422dfbfd1689876627854"
         integrity="sha512-bjgnUKX4azu3dLTVtie9u6TKqgx29RBwfj3QXYt5EKfWM/9hPSAI/4qcV5NACjwAo8UtTeWefx6Zq5PHcMm7Tg=="
         data-cf-beacon='{"rayId":"802d85c2d9390c4a","version":"2023.8.0","r":1,"token":"125856bf84ab44059737e93b01aa0fef","si":100}'
         crossorigin="anonymous"></script>
   </body>
</html>