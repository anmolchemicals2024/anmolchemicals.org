<?php
require_once __DIR__ . '/includes/database-functions.php';

$categories = getActiveMainCategories();
$pageSeo = getPageSEO('products');
?>

<!DOCTYPE html>
<html class="no-js" lang="en">

<head>
  <base href="<?= htmlspecialchars(BASE_URL) ?>">
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
  <meta http-equiv="x-ua-compatible" content="ie=edge" />
  <title> <?php echo htmlspecialchars($pageSeo['meta_title']); ?> </title>

    <link rel="canonical" href= "<?php echo htmlspecialchars($pageSeo['canonical_url']); ?>" />
    <meta name="keywords" content= "<?php echo htmlspecialchars($pageSeo['meta_keywords']); ?>" />
  <meta name="robots" content="<?php echo ($pageSeo['robots_index'] ?? 1) ? 'index' : 'noindex';?>, <?php echo ($pageSeo['robots_follow'] ?? 1) ? 'follow' : 'nofollow';?>" />
  <meta name="description" content="" />
    <meta name="description" content="<?php echo htmlspecialchars($pageSeo['meta_description']); ?>" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <!-- Favicon -->
  <link rel="shortcut icon" type="image/x-icon" href="images/favicon.png" />
  <!-- CSS
         ============================================ -->
  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="css/bootstrap.min.css" />
  <!-- Fontawesome -->
  <link rel="stylesheet" href="css/font-awesome.css" />
  <!-- Flaticon -->
  <link rel="stylesheet" href="css/flaticon.css" />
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
  <link rel="stylesheet" type="text/css" href="revolution/rs6.css" />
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
  <!-- page wrapper -->
  <div class="page-wrapper">
    <!-- Header Main Area -->
    <?php include ('common/header.php')?>
    <!-- Header Main Area End Here -->

    <!-- Header Main Area End Here -->

    <!-- Title Bar -->
    <div class="pbmit-title-bar-wrapper">
      <div class="container">
        <div class="pbmit-title-bar-content">
          <div class="pbmit-title-bar-content-inner">
            <div class="pbmit-tbar">
              <div class="pbmit-tbar-inner container">
                <h1 class="pbmit-tbar-title">OUR PRODUCTS</h1>
              </div>
            </div>
            <div class="pbmit-breadcrumb">
              <div class="pbmit-breadcrumb-inner">
                <span><a title="" href="index.php" class="home"><span>HOME</span></a></span>
                <span class="sep"><i class="pbmit-base-icon-angle-double-right"></i></span>
                <span><span class="post-root post post-post current-item">OUR PRODUCTS</span></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <!-- Title Bar End-->

    <!-- Page Content -->
    <div class="page-content">

      <!-- Research Style 1 -->
      <section class="portfolio-style-1" id="categories-section">
        <div class="container">
               <div class="row">
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $category):  ?>
                      
                        <div class="col-md-3">
                            <article class="pbmit-portfolio-style-1">
                                <div class="pbminfotech-post-content">
                                    <a href="<?= BASE_URL ?>category/<?= rawurlencode($category['slug']) ?>" rel="tag">
                                    <div class="pbmit-portfolio-img-wrapper">
                                      <?php
                                          $noImage = 'images/no-image/no-image.webp';
                                          $imageSrc = !empty($category['image']) ? $category['image'] : $noImage;
                                          ?>
                                        <div class="pbmit-featured-wrapper">
                                              <img
                                                  src="<?= htmlspecialchars($imageSrc) ?>"
                                                  class="img-fluid"
                                                  alt="<?= htmlspecialchars($category['category_name']) ?>"
                                              >
                                          </div>

                                       <!-- <div class="pbminfotech-icon-box pbminfotech-media-link">
                                            <a
                                                class="pbmit-lightbox"
                                                title="<?= htmlspecialchars($category['category_name']) ?>"
                                                href="<?= htmlspecialchars($imageSrc) ?>"
                                            >
                                                <i class="pbmit-base-icon-plus"></i>
                                            </a>
                                        </div> -->
                                    </div>
                                    </a>

                                    <div class="pbminfotech-box-content">
                                      <div class="pbminfotech-titlebox">
                                        <h6 class="pbmit-port-cat">
                                              <a href="<?= BASE_URL ?>category/<?= urlencode($category['slug']) ?>" rel="tag">
                                                  <?= htmlspecialchars($category['category_name']) ?>
                                              </a>
                                          </h6>
                                         </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-md-12">
                        <p class="text-center">No category available at the moment.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
  </div>
  <!-- Page Content End -->

  <!-- footer -->
  <?php include ('common/footer.php')?>
  <!-- footer End -->

  </div>
  <!-- Page Wrapper End -->

  <!-- Search Box Start Here -->
  <div class="pbmit-search-overlay">
    <div class="pbmit-icon-close"></div>
    <div class="pbmit-search-outer">
      <form class="pbmit-site-searchform">
        <input type="search" class="form-control field searchform-s" name="s" placeholder="Search …">
        <button type="submit"><i class="pbmit-base-icon-search-1"></i></button>
      </form>
    </div>
  </div>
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
  <!-- Scripts JS -->
  <script src="js/scripts.js"></script>

  <script>
window.addEventListener('load', function () {
    var target = document.getElementById('categories-section');
    if (!target) return;

    var header = document.querySelector('.pbmit-header-sticky, .header-style-1');
    var offset = header ? header.offsetHeight : 0;

    var extra = 120;   // increase to scroll further down, decrease to scroll less

    var top = target.getBoundingClientRect().top + window.pageYOffset - offset + extra;
    window.scrollTo({ top: top, behavior: 'smooth' });
});
</script>

  <script>
  (function() {
    var js =
      "window['__CF$cv$params']={r:'8034c4735c070d9a',t:'MTY5NDE1MDY5MC4yMjgwMDA='};_cpo=document.createElement('script');_cpo.nonce='',_cpo.src='/cdn-cgi/challenge-platform/scripts/jsd/main.js',document.getElementsByTagName('head')[0].appendChild(_cpo);";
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
      var prev = document.onreadystatechange || function() {};
      document.onreadystatechange = function(e) {
        prev(e);
        if (document.readyState !== 'loading') {
          document.onreadystatechange = prev;
          handler();
        }
      };
    }
  })();
  </script>
  <script defer src="https://static.cloudflareinsights.com/beacon.min.js/v8b253dfea2ab4077af8c6f58422dfbfd1689876627854"
    integrity="sha512-bjgnUKX4azu3dLTVtie9u6TKqgx29RBwfj3QXYt5EKfWM/9hPSAI/4qcV5NACjwAo8UtTeWefx6Zq5PHcMm7Tg=="
    data-cf-beacon='{"rayId":"8034c4735c070d9a","version":"2023.8.0","r":1,"token":"125856bf84ab44059737e93b01aa0fef","si":100}'
    crossorigin="anonymous"></script>
</body>

</html>