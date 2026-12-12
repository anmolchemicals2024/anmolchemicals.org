<?php
require_once __DIR__ . '/../includes/database-functions.php';
$categories = getActiveMainCategories();
$pageSeo = getPageSEO('products');

if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
}

if (!isset($home)) {
    $home = getHomeContent();
}
if (!isset($heroImages)) {
    $heroImages = !empty($home['id']) ? getHomeHeroImages((int) $home['id']) : [];
}

// Site settings (header values). Cached per request, so footer.php can reuse it without extra queries.
$siteData     = getSiteSettingsData();
$siteSettings = $siteData['settings'];
$siteEmails   = $siteData['emails'];
$siteHotlines = $siteData['hotlines'];
$siteSocial   = $siteData['social_links'];

// Labels fall back to the original text, icons fall back to the original template icons
$locLabel  = trim($siteSettings['header_location_label'] ?? '') ?: 'Our Location';
$mailLabel = trim($siteSettings['header_email_label'] ?? '') ?: 'E-mail Address';
$hotLabel  = trim($siteSettings['header_hotline_label'] ?? '') ?: 'Hot Line';

$locValue  = trim($siteSettings['header_location_value'] ?? '');

$locIcon   = ($siteSettings['header_location_icon'] ?? '') ?: 'pbmit-industrey-icon pbmit-industrey-icon-world';
$mailIcon  = ($siteSettings['header_email_icon'] ?? '') ?: 'pbmit-industrey-icon pbmit-industrey-icon-send';
$hotIcon   = ($siteSettings['header_hotline_icon'] ?? '') ?: 'pbmit-industrey-icon pbmit-industrey-icon-telephone';

// ---------- active menu ----------
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$currentSlug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';

// pass every file that belongs to that menu item
$navActive = function (string ...$pages) use ($currentPage): string {
    return in_array($currentPage, $pages, true) ? 'active' : '';
};
?>

<header class="site-header header-style-1">
  <div class="pbmit-header-overlay">
    <div class="pre-header">
      <div class="container">
        <div class="d-flex align-items-center">
          <div class="site-branding pbmit-logo-area">
            <div class="wrap">
              <h1 class="site-title">
                <a href="index.php" rel="home">
                  <span class="site-title-text">Anmol Chemicals Private Limited</span>
                  <img class="pbmit-main-logo" src="images/anmol.webp" width="260" height="60" alt="anmol-logo" title=" Demo1" />
                </a>
              </h1>
            </div>
          </div>

         <div class="pbmit-header-info ml-auto">
          <div class="pbmit-header-info-inner">

            <div class="pbmit-header-box pbmit-header-box-1">
              <span class="pbmit-header-box-icon"><i class="<?= e($locIcon) ?>"></i></span>
              <span class="hdr-text">
                <span class="pbmit-header-box-title"><?= e($locLabel) ?></span>
                <span class="pbmit-header-box-content">
                  <a class="header-cont hdr-address" target="_blank" rel="noopener" title="<?= e($locValue) ?>"
                    href="https://www.google.com/maps/dir/21.624427,73.0242817/Times+Tower,+Kamala+Mills+Compound,+Lower+Parel+West,+Lower+Parel,+Mumbai,+Maharashtra+400013/@19.0045318,72.8167178,13.78z/data=!3m1!5s0x3be7ce3b3bbc1d49:0x5dce1d91a9d0c43!4m9!4m8!1m1!4e1!1m5!1m1!1s0x3be7ceeccc5c93c1:0xbd439303418ea9d8!2m2!1d72.8279243!2d19.0039492?entry=ttu&g_ep=EgoyMDI2MDYwMy4xIKXMDSoASAFQAw%3D%3D"><?= nl2br(e($locValue)) ?></a>
                </span>
              </span>
            </div>

            <div class="pbmit-header-box pbmit-header-box-2">
              <span class="pbmit-header-box-icon"><i class="<?= e($mailIcon) ?>"></i></span>
              <span class="hdr-text">
                <span class="pbmit-header-box-title"><?= e($mailLabel) ?></span>
                <span class="pbmit-header-box-content">
                  <?php foreach ($siteEmails as $i => $mail): ?>
                    <?= $i > 0 ? '<br>' : '' ?><a class="header-cont" href="mailto:<?= e($mail['value']) ?>"><?= e($mail['value']) ?></a>
                  <?php endforeach; ?>
                </span>
              </span>
            </div>

            <div class="pbmit-header-box pbmit-header-box-3">
              <span class="pbmit-header-box-icon"><i class="<?= e($hotIcon) ?>"></i></span>
              <span class="hdr-text">
                <span class="pbmit-header-box-title"><?= e($hotLabel) ?></span>
                <span class="pbmit-header-box-content">
                  <?php foreach ($siteHotlines as $i => $line): ?>
                    <?= $i > 0 ? '<br>' : '' ?><a class="header-cont" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $line['value'])) ?>"><?= e($line['value']) ?></a>
                  <?php endforeach; ?>
                </span>
              </span>
            </div>

          </div>
        </div>
        </div>
      </div>

    </div>

    <div class="site-header-menu">
      <div class="container">
        <div class="row">
          <div class="col-md-12">
            <div class="d-flex align-items-center justify-content-between header-menu-area">
              <div class="site-branding">
                <span class="site-title">
                  <a href="index.php">
                    <img class="pbmit-sticky-logo" src="images/anmol-logo-1.png" alt=" Demo1" title="">
                  </a>
                </span>
              </div>

              <div class="site-navigations">
                <nav class="main-menu navbar-expand-xl navbar-light">
                  <div class="navbar-header">
                    <!-- Toggle Button -->
                    <button class="navbar-toggler" type="button">
                      <i class="pbmit-base-icon-menu-1"></i>
                    </button>

                  </div>
                  <div class="pbmit-mobile-menu-bg"></div>
                  <div class="collapse navbar-collapse clearfix show" id="pbmit-menu">
                    <div class="pbmit-menu-wrap">
                      <span class="closepanel">
                        <i class="pbmit-base-icon-cancel"></i>
                      </span>

                     <ul class="navigation clearfix">
                        <li class="<?= $navActive('index.php') ?>"><a href="index.php">Home</a></li>

                        <li class="<?= $navActive('about-us.php') ?>"><a href="about-us.php">About</a></li>

                        <li class="dropdown <?= $navActive('all-products.php', 'category.php', 'subcategory.php' , 'product-detail.php') ?>">
                          <a href="all-products.php">Products</a>
                          <ul>
                            <?php if (!empty($categories)): ?>
                              <?php foreach ($categories as $headcategory): ?>
                                <li class="<?= $currentPage === 'category.php' && $currentSlug === $headcategory['slug'] ? 'active' : '' ?>">
                                  <a href="<?= BASE_URL ?>category/<?= rawurlencode($headcategory['slug']) ?>"><?= e($headcategory['category_name']) ?></a>
                                </li>
                              <?php endforeach; ?>
                            <?php else: ?>
                              <li><a href="all-products.php">No category available</a></li>
                            <?php endif; ?>
                          </ul>
                        </li>

                        <li class="<?= $navActive('dmf.php') ?>"><a href="dmf.php">DMF</a></li>
                        <li class="<?= $navActive('career.php') ?>"><a href="career.php">Career</a></li>
                        <li class="<?= $navActive('contact-us.php') ?>"><a href="contact-us.php">Contact Us</a></li>
                        <li class="<?= $navActive('exhibitionevents.php') ?>"><a href="exhibitionevents.php">Events</a></li>
                        <li class="<?= $navActive('blog-home.php', 'blog-view-page.php') ?>"><a href="blog-home.php">Blog</a></li>
                      </ul>

                    </div>

                  </div>

                </nav>

              </div>

              <div class="pbmit-right-side">

                <!-- <div class="pbmit-header-search-btn ">

                  <a href="#">

                    <i class="pbmit-base-icon-search-1 " style="color:#fff;"></i>

                  </a>

                </div> -->

                

                <div class="round-btn pbmit-right-side" id="show-search-box">

  <i class="fa fa-search flip-icon" onclick="openSearch()"></i>

</div>



 <!-- <form id="hidden-search-box" class="navbar-form hidden-search-box" role="search">

    <div class="traingle"></div>

    <div class="input-group add-on">

      <input class="form-control addon-text-box" placeholder="Search for dog lover gifts" name="s"  type="text">

      <button type="submit" class="input-group-btn addon-btn">

        <i class="fa fa-search flip-icon"></i>

      </button>

    </div>

  </form> -->

  

  <div id="myOverlay" class="overlay">

  <span class="closebtn" onclick="closeSearch()" title="Close Overlay">×</span>

  <div class="overlay-content">

    <!-- <form action="/action_page.php">

      <input type="text" placeholder="Search.." name="search">

      <button type="submit"><i class="fa fa-search"></i></button>

    </form> -->
    
     <input type="text" id="searchInput" placeholder="Enter a product name">
  <button onclick="searchWebsite()">Search</button>
  <div id="searchResults"></div>

  </div>

</div>

                <div class="pbmit-header-button">

                  <a href="contact-us.php" class="pbmit-btn">

                    <span>Get a quote</span>

                  </a>

                </div>

              </div>

            </div>

          </div>

        </div>

      </div>

    </div>

    <ul class="pbmit-social-links">

      <?php foreach ($siteSocial as $social): ?>
      <?php $socialKey = explode('-', substr($social['icon'], 6))[0]; // fa fa-facebook-square => facebook ?>
      <li class="pbmit-social-li pbmit-social-<?= e($socialKey) ?>">

        <a href="<?= e($social['url']) ?>" target="_blank" rel="noopener"<?= trim((string) $social['label']) !== '' ? ' title="' . e($social['label']) . '"' : '' ?>>

          <span><i class="<?= e($social['icon']) ?>" aria-hidden="true"></i></span>

        </a>

      </li>
      <?php endforeach; ?>

    </ul>

  </div>

 <div class="pbmit-slider-area">

    <!-- START HERO SLIDER -->
    <div id="carouselExampleCaptions" class="carousel slide">

        <?php if (count($heroImages) > 1) { ?>
            <div class="carousel-indicators">
                <?php foreach ($heroImages as $i => $img) { ?>
                    <button type="button" data-bs-target="#carouselExampleCaptions"
                        data-bs-slide-to="<?= $i ?>"
                        <?= $i === 0 ? 'class="active" aria-current="true"' : '' ?>
                        aria-label="Slide <?= $i + 1 ?>"></button>
                <?php } ?>
            </div>
        <?php } ?>

        <div class="carousel-inner">

            <?php foreach ($heroImages as $i => $img) { ?>
                <div class="carousel-item<?= $i === 0 ? ' active' : '' ?>">

                    <img src="<?= e($img['image_path']) ?>" 
                        class="d-block w-100<?= $i === 0 ? '' : ' img-fluid' ?>"
                        alt="<?= e($img['alt_text'] ?: ($home['hero_tagline'] ?? '')) ?>">

                    <?php if ($i === 0) { ?>
                        <div class="carousel-caption d-flex flex-column h-100 align-items-center justify-content-center">
                            <h2 class="bg-opacity-50 py-2 px-4  slider-text"><?= e($home['hero_tagline'] ?? '') ?></h2>
                            <p class="bg-opacity-50 py-2 px-4 hero-p"><?= e($home['hero_subtagline'] ?? '') ?></p>
                            <a href="contact-us.php#contact-form" class="btn btn-outline-light px-4 py-2 rounded-0 slider-btn">Contact Us</a>
                        </div>
                    <?php } ?>

                </div>
            <?php } ?>

        </div>

        <?php if (count($heroImages) > 1) { ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#carouselExampleCaptions"
                data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>

            <button class="carousel-control-next" type="button" data-bs-target="#carouselExampleCaptions"
                data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        <?php } ?>

    </div>
    <!-- END HERO SLIDER -->

</div>

</header>