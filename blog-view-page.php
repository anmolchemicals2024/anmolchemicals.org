<?php
/**
 * Single blog page  (save as: <website>/blog-view-page.php?slug=...)
 * Data: blogs, admin_users, blog_page (header), seo_metadata (entity_type = 'blog'),
 *       social_links and certificates.
 */

require_once __DIR__ . '/includes/database-functions.php';
require_once __DIR__ . '/includes/blog-public.php';

$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
$blog = preg_match('/^[a-z0-9-]{1,191}$/D', $slug) ? getActiveBlogBySlug($slug) : [];

if (!$blog) {
    http_response_code(404);
}

$page = getBlogPageContent();
$socialLinks = getSiteSettingsData()['social_links'];
$certificates = getOtherPagesCertificates();
$mainTitle = trim($page['main_title'] ?? '') ?: 'Our Blog';
?>
<!doctype html>
<html class="no-js" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <?php
    if ($blog) {
        renderBlogSeo(getBlogSEO($blog['id']), [
            'title' => $blog['title'],
            'description' => $blog['short_description'],
            'url' => 'blog-view-page.php?slug=' . $blog['slug'],
            'image' => $blog['main_image'],
            'type' => 'article',
        ]);
    } else {
        renderBlogSeo(['robots_index' => 0], ['title' => 'Blog not found']);
    }
    ?>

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
    <!-- Quill styles: alignment, indent and lists look the same as in the editor -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css">
    <style>
        .pbmit-slider-area { display: none; }
        .header-style-1 .pbmit-social-links { display: none; }

        .blog-detailed-wrapper { box-shadow: rgba(99, 99, 99, 0.2) 0 2px 8px 0; padding: 36px; margin-bottom: 40px; }
        .blog-main-image { display: block; max-width: 100%; max-height: 400px; height: auto; margin-bottom: 20px; margin: auto;}
        .blog-view-title { font-size: 23px; border-bottom: 1px solid #e9e5e5; padding-bottom: 10px; }

        .blog-content.ql-snow .ql-editor {
            padding: 0;
            height: auto;
            overflow: visible;
            overflow-wrap: anywhere;
            font-family: inherit;
             white-space: normal;
        }
        .blog-content.ql-snow { font-family: inherit; font-size: inherit; }
        .blog-content .ql-editor h2 { font-size: 22px; line-height: 1.3; margin: 18px 0 10px; }
        .blog-content .ql-editor h3 { font-size: 20px; line-height: 1.3; margin: 16px 0 8px; }
        .blog-content .ql-editor h4 { font-size: 18px; line-height: 1.3; margin: 14px 0 8px; }
        .blog-content .ql-editor h5,
        .blog-content .ql-editor h6 { font-size: 16px; line-height: 1.3; margin: 12px 0 6px; }
        .blog-content .ql-editor img { width: 400px; max-width: 100%; height: auto; aspect-ratio: 400 / 267; object-fit: contain; }
        .blog-content .ql-editor p { margin: 0 0 14px; line-height: 1.8; }
        .blog-content .ql-editor ol,
        .blog-content .ql-editor ul { margin: 0 0 14px; }
        .blog-content .ql-editor li { line-height: 1.8; margin-bottom: 6px; }
        .blog-content .ql-editor > :first-child { margin-top: 0; }
        .blog-content .ql-editor > :last-child { margin-bottom: 0; }
        .blog-content .ql-editor a {
                color: #000;
                text-decoration: none;
            }
            .blog-content .ql-editor a:hover,
            .blog-content .ql-editor a:visited,
            .blog-content .ql-editor a:active {
                color: #0d6efd;
                text-decoration: none;
            }

        .blog-social a { color: #000; margin-right: 10px; }

        @media (max-width: 575px) {
            .blog-detailed-wrapper { padding: 18px; }
        }

        /* image left / right with text beside it */
        .blog-content { display: flow-root; }

        .blog-content .ql-editor img.img-left,
        .blog-content .ql-editor img.img-right { max-width: 45%; clear: both; }
        .blog-content .ql-editor img.img-left { float: left; margin: 0 24px 14px 0; }
        .blog-content .ql-editor img.img-right { float: right; margin: 0 0 14px 24px; }

        .blog-content .ql-editor ol,
        .blog-content .ql-editor ul { display: flow-root; }

        .blog-content .ql-editor ol + p,
        .blog-content .ql-editor ul + p,
        .blog-content .ql-editor h2,
        .blog-content .ql-editor h3,
        .blog-content .ql-editor h4,
        .blog-content .ql-editor h5,
        .blog-content .ql-editor h6 { clear: both; }

        @media (max-width: 767px) {
            .blog-content .ql-editor img.img-left,
            .blog-content .ql-editor img.img-right { float: none; display: block; max-width: 100%; margin: 0 auto 14px; }
        }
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
                                <span><a title="" href="blog-home.php" class="home"><span>Blog Home</span></a></span>
                                <span class="sep"><i class="pbmit-base-icon-angle-double-right"></i></span>
                                <span><span class="post-root post post-post current-item">Blog Description</span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-content">
            <div class="details-container mt-5">
                <div class="container">
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="blog-detailed-wrapper">
                                <?php if (!$blog): ?>
                                    <h2 class="blog-view-title">Blog not found</h2>
                                    <p>This blog is not available.</p>
                                    <p><a href="blog-home.php">Back to all blogs</a></p>
                                <?php else: ?>
                                    <img class="blog-main-image" src="<?= blogH($blog['main_image']) ?>"
                                        alt="<?= blogH($blog['image_alt'] ?: $blog['title']) ?>">

                                    <h2 class="blog-view-title"><?= blogH($blog['short_description']) ?></h2>

                                    <div class="blog-content ql-snow">
                                        <div class="ql-editor">
                                            <?= $blog['content'] /* cleaned by the admin before saving */ ?>
                                        </div>
                                    </div>

                                    <p class="mt-4">Posted by <?= blogH($blog['author_name'] ?: 'admin') ?> |
                                        <?= blogH($blog['publish_date']) ?></p>

                                    <div class="row align-items-center">
                                        <div class="col-6">
                                            <?php renderBlogSocialLinks($socialLinks); ?>
                                        </div>
                                        <div class="col-6">
                                            <div class="back-btn-blog float-end">
                                                <button type="button" id="goBack">Go Back</button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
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
            const button = document.getElementById('goBack');
            if (!button) return;

            // Go back when the visitor came from this website's blog list, else open the list
            button.addEventListener('click', function () {
                const list = new URL('blog-home.php', window.location.href).href;

                if (document.referrer.split(/[?#]/)[0] === list && window.history.length > 1) {
                    window.history.back();
                } else {
                    window.location.href = list;
                }
            });
        })();
    </script>
</body>

</html>