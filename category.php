
<?php

require_once __DIR__ . '/includes/database-functions.php';

// Get category slug from URL
$slug = trim($_GET['slug'] ?? '');

// Validate slug
if ($slug === '') {
    http_response_code(404);
    exit('Category not found.');
}

// Fetch main category
$category = getActiveCategoryBySlug($slug);

// Only allow main categories (parent_id must be NULL)
if (!$category || $category['parent_id'] !== null) {
    http_response_code(404);
    exit('Category not found.');
}

// Fetch active subcategories
$subcategories = getActiveSubcategories($category['id']);

// Products shown directly in this category
$products = getActiveProductsByCategory($category['id']);
    
// Escape output
$categoryName = htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8');
$categoryDescription = htmlspecialchars(
    $category['description'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);

$metaTitle = $categoryName . ' | Anmol Chemicals Pvt. Ltd.';
$metaDescription = $categoryDescription !== ''
    ? mb_substr(strip_tags($categoryDescription), 0, 160)
    : 'Explore ' . $categoryName . ' products at Anmol Chemicals Pvt. Ltd.';
?>

<!DOCTYPE html>
<html class="no-js" lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title><?= htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="robots" content="index, follow">
    <meta name="description"
          content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="viewport"
          content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="canonical"
          href="https://anmolchemicals.org/category.php?slug=<?= rawurlencode($slug) ?>">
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
    <link rel="stylesheet" type="text/css" href="revolution/rs6.css">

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
                                    <?= $categoryName ?>
                                </h1>
                            </div>
                        </div>

                        <!-- Breadcrumb -->
                        <div class="pbmit-breadcrumb">
                            <div class="pbmit-breadcrumb-inner">
                                <span>
                                    <a title="Home"
                                       href="index.php"
                                       class="home">
                                        <span>HOME</span>
                                    </a>
                                </span>
                                <span class="sep">
                                    <i class="pbmit-base-icon-angle-double-right"></i>
                                </span>
                                <span>
                                    <span class="post-root post post-post current-item">
                                        <?= $categoryName ?>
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
                        <!-- Sidebar -->
                        <div class="col-lg-3">
                            <br><br>
                            <?php include('sidebar.php'); ?>
                        </div>
                        <!-- Subcategory Listing -->
                        <div class="col-lg-9 mt-5">
                            <div class="row">
                                    <?php if (!empty($subcategories)): ?>
                                        <!-- Display Subcategories -->
                                        <?php foreach ($subcategories as $subcategory): ?>
                                            <?php
                                            $subcategoryName = htmlspecialchars(
                                                $subcategory['category_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );
                                            $subcategorySlug = rawurlencode($subcategory['slug']);
                                            $subcategoryImage = trim($subcategory['product_cover_image'] ?? '');                          
                                            $noImage  = 'images/no-image/no-image.webp';
                                            $imageSrc = ($subcategoryImage !== '') ? $subcategoryImage : $noImage;
                                            ?>
                                            <div class="col-lg-4 col-md-6 content">
                                                <article class="pbmit-portfolio-style-1 Chemical">
                                                    <div class="pbminfotech-post-content">
                                                        <div class="pbmit-portfolio-img-wrapper">
                                                            <div class="pbmit-featured-wrapper">
                                                                <?php if ($imageSrc !== ''): ?>
                                                                    <img
                                                                        src="<?= htmlspecialchars($imageSrc, ENT_QUOTES, 'UTF-8') ?>"
                                                                        class="img-fluid"
                                                                        alt="<?= $subcategoryName ?>"
                                                                        loading="lazy"
                                                                    >
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="pbminfotech-icon-box pbminfotech-media-link">
                                                                <a href="subcategory.php?slug=<?= $subcategorySlug ?>&amp;from=<?= rawurlencode($category['slug']) ?>">
                                                                    View More
                                                                </a>
                                                            </div>
                                                        </div>
                                                        <div class="pbminfotech-box-content">
                                                            <div class="pbminfotech-titlebox">
                                                                <h3 class="pbmit-portfolio-title">
                                                                    <a href="subcategory.php?slug=<?= $subcategorySlug ?>&amp;from=<?= rawurlencode($category['slug']) ?>">
                                                                        <?= $subcategoryName ?>
                                                                    </a>
                                                                </h3>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </article>
                                            </div>
                                        <?php endforeach; ?>
                                         <?php endif; ?>
                                     <!-- Display Products Directly Assigned to Main Category -->
                                    <?php if (!empty($products)): ?>
                                        <!-- Display Products Directly -->
                                        <?php foreach ($products as $product): ?>
                                            <?php
                                            $productName = htmlspecialchars(
                                                $product['product_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );               
                                            $productSlug  = rawurlencode($product['slug']);
                                            $productImage = trim($product['image'] ?? '');

                                            $noImage  = 'images/no-image/no-image.webp';
                                            $imageSrc = ($productImage !== '') ? $productImage : $noImage;
                                            ?>
                                            <div class="col-lg-4 col-md-6 content">
                                                <article class="pbmit-portfolio-style-1 Chemical">
                                                    <div class="pbminfotech-post-content">
                                                        <div class="pbmit-portfolio-img-wrapper">
                                                            <div class="pbmit-featured-wrapper">
                                                                <img
                                                                    src="<?= htmlspecialchars($imageSrc, ENT_QUOTES, 'UTF-8') ?>"
                                                                    class="img-fluid"
                                                                    alt="<?= $productName ?>"
                                                                    loading="lazy"
                                                                    onerror="this.onerror=null;this.src='<?= $noImage ?>';"
                                                                >
                                                            </div>
                                                            <div class="pbminfotech-icon-box pbminfotech-media-link">
                                                                <a href="product-detail.php?slug=<?php echo rawurlencode($product['slug']); ?>&category=<?php echo rawurlencode($category['slug']); ?>">
                                                                    View More
                                                                </a>
                                                            </div>
                                                        </div>
                                                        <div class="pbminfotech-box-content">
                                                            <div class="pbminfotech-titlebox">
                                                                <h3 class="pbmit-portfolio-title">
                                                                    <a href="product-detail.php?slug=<?php echo rawurlencode($product['slug']); ?>&category=<?php echo rawurlencode($category['slug']); ?>">
                                                                        <?= $productName ?>
                                                                    </a>
                                                                </h3>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </article>
                                            </div>
                                        <?php endforeach; ?>
                                      <?php endif; ?>    

                                    <?php if (empty($subcategories) && empty($products)): ?>
                                        <div class="col-12">
                                            <div class="alert alert-info">
                                                No subcategories or products are currently available in this category.
                                            </div>
                                        </div>
                                    <?php endif; ?>
                            </div>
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
    <!-- Search Box End -->

    <!-- JavaScript -->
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
    <script>
        // Get the current page URL
        var currentPageURL = window.location.href;
        var links = document.querySelectorAll('.boxy-shadow ul li a');
        // Loop through all the links and check if the href matches the current page URL
        for (var i = 0; i < links.length; i++) {
        if (links[i].href === currentPageURL) {
        // Add the 'active' class to the link element
        links[i].classList.add('bghilight');
        break;
        }
        }
	</script>

</body>
</html>
