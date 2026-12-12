
<?php

require_once __DIR__ . '/includes/database-functions.php';

function formatChemicalFormula($formula)
{
    $safe = htmlspecialchars($formula, ENT_QUOTES, 'UTF-8');
    // Subscript any digits that follow a letter or a closing bracket
    return preg_replace('/(?<=[A-Za-z\)\]])(\d+)/', '<sub>$1</sub>', $safe);
}

// Get product slug
$slug = trim($_GET['slug'] ?? '');

if ($slug === '') {
    http_response_code(404);
    require __DIR__ . '/404.php'; 
    exit;
}

// Fetch active product
$productSlug = trim($_GET['slug'] ?? '');
$categorySlug = trim($_GET['category'] ?? '');
$product = getActiveProductBySlug($productSlug, $categorySlug);
$certificates = getOtherPagesCertificates();

if (!$product) {
    http_response_code(404);
    require __DIR__ . '/404.php'; 
    exit;
}

// Fetch assigned category
$stmt = $pdo->prepare("
    SELECT
        id,
        parent_id,
        category_name,
        slug
    FROM categories
    WHERE id = :category_id
    AND status = 'active'
    AND is_deleted = 0
    LIMIT 1
");

$stmt->execute([
    ':category_id' => $product['category_id']
]);

$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    http_response_code(404);
    require __DIR__ . '/404.php'; 
    exit;
}

// Which parent of the product's category did the visitor come through? (?from=parent-slug)
$fromSlug          = trim($_GET['from'] ?? '');
$preferredParentId = null;

if ($fromSlug !== '') {
    $fromCategory = getActiveCategoryBySlug($fromSlug);
    if ($fromCategory) {
        $preferredParentId = (int) $fromCategory['id'];
    }
}

// Full chain: main -> ... -> product's own category (last).
// Follows the visitor's parent, or the first parent if none/invalid.
$categoryTrail   = getCategoryTrail($category, $preferredParentId);
$breadcrumbChain = array_merge($categoryTrail, [$category]);

// Back button goes to the product's own category page, keeping the same path
if (empty($categoryTrail)) {
    $backUrl = 'category/' . rawurlencode($category['slug']);
} else {
    $backUrl = 'subcategory/' . rawurlencode($category['slug'])
             . '?from=' . rawurlencode($categoryTrail[count($categoryTrail) - 1]['slug']);
}

$productSeo = getProductPageSEO($product['id']);
$productAttributes = getProductAttributes($product['id']);

// Prepare display values
$productName = htmlspecialchars(
    $product['product_name'],
    ENT_QUOTES,
    'UTF-8'
);

$categoryName = htmlspecialchars(
    $category['category_name'],
    ENT_QUOTES,
    'UTF-8'
);

$productImage = trim($product['image'] ?? '');
 $noImage  = 'images/no-image/no-image.webp';
    $imageSrc = ($productImage !== '') ? $productImage : $noImage;

$productTitle = $product['product_name'];

if (!empty($product['grade'])) {
    $productTitle .=' ' . $product['grade'];
}

$productTitle = htmlspecialchars(
    $productTitle,
    ENT_QUOTES,
    'UTF-8'
);

// Basic SEO metadata (centralized SEO will be integrated later)
$metaTitle = !empty($productSeo['meta_title'])
    ? $productSeo['meta_title']
    : $product['product_name'] . ' | Anmol Chemicals Pvt. Ltd.';

$descriptionText = $productSeo['meta_description'] ?? '';

$metaDescription = $descriptionText
    ? mb_substr(strip_tags($descriptionText), 0, 160)
    : 'Explore ' . $product['product_name'] . ' from Anmol Chemicals Pvt. Ltd.';

$metaDescription = htmlspecialchars(
    $metaDescription,
    ENT_QUOTES,
    'UTF-8'
);
?>

<!doctype html>
<html class="no-js" lang="en">

<head>
    <base href="<?= htmlspecialchars(BASE_URL) ?>">

    <meta name="robots" content="<?php echo ($productSeo['robots_index'] ?? 1) ? 'index' : 'noindex';?>, <?php echo ($productSeo['robots_follow'] ?? 1) ? 'follow' : 'nofollow';?>" />
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">

    <title><?= htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <meta name="keywords" content="<?= htmlspecialchars($productSeo['meta_keywords'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <meta name="description" content="<?= $metaDescription ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta property="og:title" content="<?= htmlspecialchars(($productSeo['og_title'] ?? '') ?: $metaTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars(($productSeo['og_description'] ?? '') ?: $metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image" content="<?= htmlspecialchars(($productSeo['og_image'] ?? '') ?: $imageSrc, ENT_QUOTES, 'UTF-8') ?>">

    <?php $schema = $productSeo['schema'] ?? '';?>
    <?php if (!empty($schema) && json_decode($schema) !== null): ?>
    <script type="application/ld+json"> <?= $schema ?> </script>
    <?php endif; ?>
    <?php
    $canonical = !empty($productSeo['canonical_url'])
        ? $productSeo['canonical_url']
                : BASE_URL . 'product/' . rawurlencode($productSlug) . '?category=' . rawurlencode($categorySlug);
    ?>
    <link rel="canonical" href="<?= htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8') ?>">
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
         <?php $activeMenu = 'products'; ?>
        <?php include('common/header.php'); ?>


        <!-- Title Bar -->

        <div class="pbmit-title-bar-wrapper">

            <div class="container">

                <div class="pbmit-title-bar-content">

                    <div class="pbmit-title-bar-content-inner">

                        <div class="pbmit-tbar">

                            <div class="pbmit-tbar-inner container">

                                <h1 class="pbmit-tbar-title">
                                    <?= $productName ?>
                                </h1>

                            </div>

                        </div>

                        <!-- Breadcrumb -->

                        <div class="pbmit-breadcrumb">

                           <div class="pbmit-breadcrumb-inner">
                                <span>
                                    <a href="index.php" class="home"><span>Home</span></a>
                                </span>

                                <?php foreach ($breadcrumbChain as $crumbIndex => $crumb): ?>
                                    <?php
                                    if ($crumbIndex === 0) {
                                        // First item is always the main category
                                        $crumbUrl = 'category/' . rawurlencode($crumb['slug']);
                                    } else {
                                        // Subcategory link remembers the parent before it
                                        $crumbUrl = 'subcategory/' . rawurlencode($crumb['slug'])
                                                  . '?from=' . rawurlencode($breadcrumbChain[$crumbIndex - 1]['slug']);
                                    }
                                    ?>
                                    <span class="sep">
                                        <i class="pbmit-base-icon-angle-double-right"></i>
                                    </span>
                                    <span>
                                        <a href="<?= $crumbUrl ?>">
                                            <?= htmlspecialchars($crumb['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </span>
                                <?php endforeach; ?>

                                <span class="sep">
                                    <i class="pbmit-base-icon-angle-double-right"></i>
                                </span>
                                <span>
                                    <span class="post-root post post-post current-item">
                                        <?= $productName ?>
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

            <!-- Product Details -->

            <section class="prodct-dec-wrapper">

                <div class="container">

                    <div class="row">

                        <!-- Product Image -->

                        <div class="col-lg-6">

                            <div class="prod-desc">                       
                                    <img
                                        src="<?= htmlspecialchars($imageSrc, ENT_QUOTES, 'UTF-8') ?>"
                                        class="img-fluid img-thumbnail mx-auto"
                                        alt="<?= $productName ?>"
                                    >                               
                            </div>

                        </div>


                        <!-- Product Information -->
                         <?php
                            $hasDetails = !empty($product['synonyms'])
                                || !empty($product['cas_number'])
                                || !empty($product['einecs_number'])
                                || !empty($product['molecular_weight'])
                                || !empty($product['chemical_formula'])
                                || !empty($productAttributes);
                            ?>

                        <div class="col-lg-6">

                            <div class="product-right">

                                <div class="protitl">

                                    <h4><?= $productTitle ?></h4>

                                    <hr>

                                </div>


                                <div class="pro-right-box">
                                    <?php if ($hasDetails): ?>

                                    <?php if (!empty($product['synonyms'])): ?>

                                        <span>
                                            <strong>Synonyms:&nbsp;</strong>
                                            <?= htmlspecialchars($product['synonyms'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <br>

                                    <?php endif; ?>


                                    <?php if (!empty($product['cas_number'])): ?>

                                        <span>
                                            <strong>CAS Number:&nbsp;</strong>
                                            <?= htmlspecialchars($product['cas_number'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <br>

                                    <?php endif; ?>


                                    <?php if (!empty($product['einecs_number'])): ?>

                                        <span>
                                            <strong>EINECS Number:&nbsp;</strong>
                                            <?= htmlspecialchars($product['einecs_number'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <br>

                                    <?php endif; ?>


                                    <?php if (!empty($product['molecular_weight'])): ?>

                                        <span>
                                            <strong>Molecular Weight:&nbsp;</strong>
                                            <?= htmlspecialchars((string)$product['molecular_weight'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <br>

                                    <?php endif; ?>


                                   <?php if (!empty($product['chemical_formula'])): ?>
                                        <span>
                                            <strong>Chemical Formula:&nbsp;</strong>
                                            <?= formatChemicalFormula($product['chemical_formula']) ?>
                                        </span>
                                        <br>
                                    <?php endif; ?>

                                    <?php foreach ($productAttributes as $attribute): ?>
                                        <span>
                                            <strong><?= htmlspecialchars($attribute['label'], ENT_QUOTES, 'UTF-8') ?>:&nbsp;</strong>
                                            <?= nl2br(htmlspecialchars($attribute['value'], ENT_QUOTES, 'UTF-8')) ?>
                                        </span>
                                        <br>
                                    <?php endforeach; ?>
                                    
                                    <?php else: ?>
                                        <span>No details available.</span>
                                    <?php endif; ?>

                                </div>


                                <!-- Enquiry Button -->

                               <a href="contact-us.php#contact-form"
                                class="pro-en-enq-btn js-product-enquiry"
                                data-product-id="<?= (int) $product['id'] ?>">
                                    <input type="button" value="Enquire Now">
                                </a>


                                <!-- Back Button -->

                                <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>">

                                    <input type="button"
                                           class="pro-en-bk-btn"
                                           value="Back">

                                </a>

                            </div>

                        </div>

                    </div>

                    <?php if (!empty($product['description'])): ?>

                        <div class="row mt-4">

                            <div class="col-12">

                                <div class="pro-right-box">

                                    <?= nl2br(htmlspecialchars(
                                        $product['description'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    )) ?>

                                </div>

                            </div>

                        </div>

                    <?php endif; ?>

                </div>

            </section>

            <!-- Certification Logos -->

            <section>

                <div class="container">

                    <div class="pro-right-box-cert">

                            <div class="row">
                                <?php foreach ($certificates as $cert ) : ?>
                                <div class="col-lg-3 col-sm-6">
                                    <img src="<?= htmlspecialchars($cert['certificate_image']) ?>" class="img-fluid-cert" alt="<?= htmlspecialchars(!empty($cert['certificate_image_alt']) ? $cert['certificate_image_alt'] : $cert['certificate_name']) ?>">
                                </div>
                               <?php endforeach; ?>
                            </div>

                        </div>

                    <br>
                    <br>

                </div>

            </section>

        </div>

        <!-- Page Content End -->


        <!-- Footer -->
        <?php include('common/footer.php'); ?>


    </div>

    <!-- Page Wrapper End -->

<?php $enquiryProductId = (int) $product['id']; include('common/product-enquiry-modal.php'); ?>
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
