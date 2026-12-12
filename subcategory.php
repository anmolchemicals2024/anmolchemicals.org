<?php

require_once __DIR__ . '/includes/database-functions.php';

$slug = trim($_GET['slug'] ?? '');

if ($slug === '') {
    http_response_code(404);
    exit('Subcategory not found.');
}

// Fetch current category
$subcategory = getActiveCategoryBySlug($slug);

// Must exist
if (!$subcategory) {
    http_response_code(404);
    require __DIR__ . '/404.php'; 
    exit;
}

// Which parent did the visitor come from? (?from=parent-slug)
$fromSlug          = trim($_GET['from'] ?? '');
$preferredParentId = null;

if ($fromSlug !== '') {
    $fromCategory = getActiveCategoryBySlug($fromSlug);
    if ($fromCategory) {
        $preferredParentId = (int) $fromCategory['id'];
    }
}

// Breadcrumb trail: main category -> ... (excluding current page).
// Follows the parent the visitor came from, or the first parent if none/invalid.
$trail = getCategoryTrail($subcategory, $preferredParentId);

// A subcategory must have at least one active parent
if (empty($trail)) {
    http_response_code(404);
    exit('Main category not found.');
}

$childSubcategories = getActiveSubcategories($subcategory['id']);

$contextParentId = (int) $trail[count($trail) - 1]['id'];
$products        = getActiveProductsByCategory($subcategory['id'], $contextParentId);

$subcategoryName = htmlspecialchars($subcategory['category_name'], ENT_QUOTES, 'UTF-8');

$metaTitle = $subcategoryName . ' | Anmol Chemicals Pvt. Ltd.';

$metaDescription = !empty($subcategory['description'])
    ? mb_substr(strip_tags($subcategory['description']), 0, 160)
    : 'Explore ' . $subcategoryName . ' products at Anmol Chemicals Pvt. Ltd.';

?>

<!doctype html>
<html class="no-js" lang="en">
<head>
    <base href="<?= htmlspecialchars(BASE_URL) ?>">
    <meta name="robots" content="index, follow">
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title><?= htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description"
          content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="canonical"
                 href="<?= htmlspecialchars(BASE_URL . 'subcategory/' . rawurlencode($slug)) ?>">
    <!-- Favicon -->
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.png">
    <!-- CSS -->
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
    </style>
</head>

<body>
    <!-- Page Wrapper -->
    <div class="page-wrapper">
        <!-- Header -->
        <?php include('common/header.php'); ?>
        <!-- Title Bar -->
        <div class="pbmit-title-bar-wrapper">
            <div class="container">
                <div class="pbmit-title-bar-content">
                    <div class="pbmit-title-bar-content-inner">
                        <div class="pbmit-tbar">
                            <div class="pbmit-tbar-inner container">
                                <h1 class="pbmit-tbar-title">
                                    <?= $subcategoryName ?>
                                </h1>
                            </div>
                        </div>

                        <!-- Breadcrumb -->
                        <div class="pbmit-breadcrumb">
                            <div class="pbmit-breadcrumb-inner">
                            <span>
                                <a href="index.php" class="home"><span>Home</span></a>
                            </span>

                            <?php foreach ($trail as $crumbIndex => $crumb): ?>
                                <span class="sep">
                                    <i class="pbmit-base-icon-angle-double-right"></i>
                                </span>
                                <span>
                                      <?php if ($crumbIndex === 0): ?>
                                        <a href="category/<?= rawurlencode($crumb['slug']) ?>">
                                            <?= htmlspecialchars($crumb['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    <?php else: ?>
                                          <a href="subcategory/<?= rawurlencode($crumb['slug']) ?>?from=<?= rawurlencode($trail[$crumbIndex - 1]['slug']) ?>">
                                            <?= htmlspecialchars($crumb['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    <?php endif; ?>
                                </span>
                            <?php endforeach; ?>

                            <span class="sep">
                                <i class="pbmit-base-icon-angle-double-right"></i>
                            </span>
                            <span>
                                <span class="post-root post post-post current-item">
                                    <?= $subcategoryName ?>
                                </span>
                            </span>
                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Title Bar End -->


        <!-- Page Content -->

        <div class="page-content">

            <section class="ph-wrapper">

                <div class="container">

                    <div class="row">
                        <div class="col-lg-3">
                            <br><br>
                            <?php include('sidebar.php'); ?>
                        </div>

                        <div class="col-lg-9 mt-5 ">

                            <div class="row">

                            <?php foreach ($childSubcategories as $child): ?>
                                <?php
                                $childName  = htmlspecialchars($child['category_name'], ENT_QUOTES, 'UTF-8');
                                $childSlug  = rawurlencode($child['slug']);
                                $noImage    = 'images/no-image/no-image.webp';

                                $childImage = trim($child['product_cover_image'] ?? '');
                                if ($childImage === '') {
                                    $childImage = $noImage;
                                }
                                ?>
                                <div class="col-lg-4 col-md-6 content">
                                    <article class="pbmit-portfolio-style-1 Chemical">
                                        <div class="pbminfotech-post-content">
                                            <div class="pbmit-portfolio-img-wrapper">
                                                <div class="pbmit-featured-wrapper">
                                                    <img src="<?= htmlspecialchars($childImage, ENT_QUOTES, 'UTF-8') ?>"
                                                        class="img-fluid"
                                                        alt="<?= $childName ?>"
                                                        loading="lazy"
                                                        onerror="this.onerror=null;this.src='<?= $noImage ?>';">
                                                </div>
                                                <div class="pbminfotech-icon-box pbminfotech-media-link">
                                                    <a href="subcategory/<?= $childSlug ?>?from=<?= rawurlencode($subcategory['slug']) ?>">View More</a>
                                                </div>
                                            </div>
                                            <div class="pbminfotech-box-content">
                                                <div class="pbminfotech-titlebox">
                                                    <h3 class="pbmit-portfolio-title">
                                                        <a href="subcategory/<?= $childSlug ?>?from=<?= rawurlencode($subcategory['slug']) ?>"><?= $childName ?></a>
                                                    </h3>
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                </div>
                            <?php endforeach; ?>

                            <?php foreach ($products as $product): ?>
                                <?php
                                $productName  = htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8');
                                $productSlug  = rawurlencode($product['slug']);
                                $noImage      = 'images/no-image/no-image.webp';
                                $productImage = trim($product['image'] ?? '');
                                $imageSrc     = $productImage !== '' ? $productImage : $noImage;
                                $productUrl   = 'product/' . $productSlug
                                            . '?category=' . rawurlencode($subcategory['slug'])
                                            . '&amp;from=' . rawurlencode($trail[count($trail) - 1]['slug']);
                                ?>
                                <div class="col-lg-4 col-md-6 content">
                                    <article class="pbmit-portfolio-style-1 Chemical">
                                        <div class="pbminfotech-post-content">
                                            <div class="pbmit-portfolio-img-wrapper">
                                                <div class="pbmit-featured-wrapper">
                                                    <img src="<?= htmlspecialchars($imageSrc, ENT_QUOTES, 'UTF-8') ?>"
                                                        class="img-fluid"
                                                        alt="<?= $productName ?>"
                                                        loading="lazy"
                                                        onerror="this.onerror=null;this.src='<?= $noImage ?>';">
                                                </div>
                                                <div class="pbminfotech-icon-box pbminfotech-media-link">
                                                    <a href="<?= $productUrl ?>">View More</a>
                                                </div>
                                            </div>
                                            <div class="pbminfotech-box-content">
                                                <div class="pbminfotech-titlebox">
                                                    <h3 class="pbmit-portfolio-title">
                                                        <a href="<?= $productUrl ?>"><?= $productName ?></a>
                                                    </h3>
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                </div>
                            <?php endforeach; ?>

                            <?php if (empty($childSubcategories) && empty($products)): ?>
                                <div class="col-12">
                                    <div class="alert alert-info">
                                        No products or subcategories are currently available here.
                                    </div>
                                </div>
                            <?php endif; ?>

                        </div>

                            <br>

                        </div>

                    </div>

                </div>

            </section>

        </div>

        <!-- Page Content End -->


        <!-- Footer -->
        <?php include('common/footer.php'); ?>


    </div>

    <!-- Page Wrapper End -->


    <!-- Search Box -->

    <div class="pbmit-search-overlay">

        <div class="pbmit-icon-close"></div>

        <div class="pbmit-search-outer">

            <form class="pbmit-site-searchform">

                <input
                    type="search"
                    class="form-control field searchform-s"
                    name="s"
                    placeholder="Search …"
                >

                <button type="submit">
                    <i class="pbmit-base-icon-search-1"></i>
                </button>

            </form>

        </div>

    </div>


    <!-- JS -->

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

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

    <script>
        AOS.init();
    </script>

</body>

</html>