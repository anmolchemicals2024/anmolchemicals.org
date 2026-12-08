<?php
/**
 * Blog listing page  (save as: <website>/blog-home.php)
 * Data: blog_page, blogs, admin_users, seo_metadata (page_slug = 'blog'),
 *       social_links and certificates.
 */

require_once __DIR__ . '/includes/database-functions.php';
require_once __DIR__ . '/includes/blog-public.php';

$page = getBlogPageContent();
$result = getActiveBlogs(6);
$blogs = $result['blogs'];
$lastBlog = $blogs ? $blogs[count($blogs) - 1] : null;
$socialLinks = getSiteSettingsData()['social_links'];
$certificates = getOtherPagesCertificates();

$mainTitle = trim($page['main_title'] ?? '') ?: 'Our Blog';
$blogTitle = trim($page['blog_title'] ?? '') ?: 'Our Blog';
?>
<!doctype html>
<html class="no-js" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <?php renderBlogSeo(getPageSEO('blog'), [
        'title' => $mainTitle,
        'description' => $blogTitle,
        'url' => 'blog-home.php',
        'image' => $page['header_image'] ?? '',
        'type' => 'website',
    ]); ?>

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
        .pbmit-slider-area { display: none; }
        .header-style-1 .pbmit-social-links { display: none; }

        .blog-title { margin-top: 50px; border-bottom: 1px dotted #ddd; }

        .blog-card {
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin: 20px 0;
            height: calc(100% - 40px);
            display: flex;
            flex-direction: column;
            transition: box-shadow 0.3s ease;
        }
        .blog-card:hover { box-shadow: 0 0 15px rgba(0, 0, 0, 0.2); }
        .blog-card-link { display: block; flex: 1; }
        .blog-card-image { display: block; width: 100%; aspect-ratio: 400 / 267; object-fit: contain; margin-top: 10px; }
        .blog-card h2 {
            font-size: 18px;
            line-height: 23px;
            margin-top: 10px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        .blog-card .post-info { font-size: 14px; color: #999; margin: 10px 0; }
        .blog-social a { color: #000; margin-right: 10px; }

        .load-more-wrap { text-align: center; margin: 10px 0 40px; }
    </style>
</head>

<body>
    <div class="page-wrapper">

        <?php include('common/header.php') ?>

        <div class="pbmit-title-bar-wrapper"<?= blogHeaderStyle($page['header_image'] ?? '') ?>>
            <div class="container">
                <div class="pbmit-title-bar-content">
                    <div class="pbmit-title-bar-content-inner">
                        <div class="pbmit-tbar">
                            <div class="pbmit-tbar-inner container">
                                <h1 class="pbmit-tbar-title"><?= blogH($mainTitle) ?></h1>
                            </div>
                        </div>
                        <div class="pbmit-breadcrumb">
                            <div class="pbmit-breadcrumb-inner">
                                <span><a title="" href="index.php" class="home"><span>Home</span></a></span>
                                <span class="sep"><i class="pbmit-base-icon-angle-double-right"></i></span>
                                <span><span class="post-root post post-post current-item">Blog</span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-content">
            <div class="blog-title text-center">
                <h2><?= blogH($blogTitle) ?></h2>
            </div>

            <div class="container">
                <?php if (!$blogs): ?>
                    <p class="text-center my-5">No blogs have been published yet.</p>
                <?php endif; ?>

                <div class="row g-4" id="blog-card-container">
                    <?php foreach ($blogs as $blog) {
                        renderBlogCard($blog, $socialLinks);
                    } ?>
                </div>

                <?php if ($result['has_more']): ?>
                    <div class="load-more-wrap">
                        <button type="button" class="pbmit-btn pbmit-btn-shape-round" id="loadMoreBlogs"
                            data-last-date="<?= blogH($lastBlog['publish_date']) ?>"
                            data-last-id="<?= (int) $lastBlog['id'] ?>">
                            <span>Load More</span>
                        </button>
                        <p id="loadMoreError" class="text-danger mt-2" role="alert"></p>
                    </div>
                <?php endif; ?>
            </div>

            <?php renderBlogCertificates($certificates); ?>

            <?php include('common/footer.php') ?>
        </div>
    </div>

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
    <script>
        (function () {
            const button = document.getElementById('loadMoreBlogs');
            if (!button) return;

            const container = document.getElementById('blog-card-container');
            const label = button.querySelector('span');
            const errorBox = document.getElementById('loadMoreError');

            button.addEventListener('click', async function () {
                button.disabled = true;
                label.textContent = 'Loading...';
                errorBox.textContent = '';

                try {
                    const query = new URLSearchParams({
                        date: button.dataset.lastDate,
                        id: button.dataset.lastId
                    });
                    const response = await fetch('load-more-blogs.php?' + query, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await response.json();

                    if (!response.ok || !data.success) throw new Error();

                    container.insertAdjacentHTML('beforeend', data.html);

                    if (data.hasMore) {
                        button.dataset.lastDate = data.lastDate;
                        button.dataset.lastId = data.lastId;
                    } else {
                        button.remove();
                    }
                } catch (error) {
                    errorBox.textContent = 'Unable to load more blogs. Please try again.';
                } finally {
                    button.disabled = false;
                    label.textContent = 'Load More';
                }
            });
        })();
    </script>
</body>

</html>