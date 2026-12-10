<?php
/**
 * Shared output for the public blog pages.  Save as: includes/blog-public.php
 * Used by blog-home.php, load-more-blogs.php and blog-view-page.php
 */

if (!function_exists('blogH')) {
    function blogH($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// Full URL for a path relative to the website folder (needed by canonical and og tags).
// Define SITE_URL (for example https://anmolchemicals.org) to fix the address on the live site.
function blogAbsoluteUrl($path)
{
    $path = trim((string) $path);

    if ($path === '' || preg_match('~^https?://~i', $path)) {
        return $path;
    }

    if (defined('SITE_URL') && SITE_URL !== '') {
        $base = rtrim(SITE_URL, '/');
    } else {
        $host = $_SERVER['HTTP_HOST'] ?? '';

        if (!preg_match('~^[A-Za-z0-9.-]+(:\d+)?$~', $host)) {
            return '';
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        $base = $scheme . '://' . $host . $folder;
    }

    // encode spaces in file names
    return $base . '/' . str_replace(' ', '%20', ltrim($path, '/'));
}

// Header image style (safe path characters only). !important: the theme rule uses it too.
function blogHeaderStyle($image)
{
    $image = trim((string) $image);

    if ($image === '' || !preg_match('~^[A-Za-z0-9_./-]+$~', $image) || strpos($image, '..') !== false) {
        return '';
    }

    return ' style="background-image: url(\'' . blogH($image) . '\') !important;"';
}

// SEO values from seo_metadata. $defaults fills the fields the admin left empty.
function renderBlogSeo(array $seo, array $defaults)
{
    $pick = function (...$values) {
        foreach ($values as $value) {
            if (trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }
        return '';
    };

    $title = $pick($seo['meta_title'] ?? '', $defaults['title'] ?? '');
    $description = $pick($seo['meta_description'] ?? '', $defaults['description'] ?? '');
    $keywords = $pick($seo['meta_keywords'] ?? '');
    $canonical = $pick($seo['canonical_url'] ?? '', blogAbsoluteUrl($defaults['url'] ?? ''));
    $ogTitle = $pick($seo['og_title'] ?? '', $title);
    $ogDescription = $pick($seo['og_description'] ?? '', $description);
    $ogImage = blogAbsoluteUrl($pick($seo['og_image'] ?? '', $defaults['image'] ?? ''));
    $ogType = $defaults['type'] ?? 'website';
    $card = $pick($seo['twitter_card'] ?? '', 'summary_large_image');

    $robots = ((int) ($seo['robots_index'] ?? 1) === 1 ? 'index' : 'noindex') . ', ' .
        ((int) ($seo['robots_follow'] ?? 1) === 1 ? 'follow' : 'nofollow');
    ?>
    <title><?= blogH($title) ?></title>
    <meta name="description" content="<?= blogH($description) ?>">
    <?php if ($keywords !== ''): ?>
    <meta name="keywords" content="<?= blogH($keywords) ?>">
    <?php endif; ?>
    <meta name="robots" content="<?= blogH($robots) ?>">
    <?php if ($canonical !== ''): ?>
    <link rel="canonical" href="<?= blogH($canonical) ?>">
    <meta property="og:url" content="<?= blogH($canonical) ?>">
    <?php endif; ?>
    <meta property="og:site_name" content="Anmol Chemicals Private Limited">
    <meta property="og:type" content="<?= blogH($ogType) ?>">
    <meta property="og:title" content="<?= blogH($ogTitle) ?>">
    <meta property="og:description" content="<?= blogH($ogDescription) ?>">
    <?php if ($ogImage !== ''): ?>
    <meta property="og:image" content="<?= blogH($ogImage) ?>">
    <meta name="twitter:image" content="<?= blogH($ogImage) ?>">
    <?php endif; ?>
    <meta name="twitter:card" content="<?= blogH($card) ?>">
    <meta name="twitter:site" content="@anmolchemical">
    <meta name="twitter:title" content="<?= blogH($ogTitle) ?>">
    <meta name="twitter:description" content="<?= blogH($ogDescription) ?>">
    <?php
    $schema = trim((string) ($seo['schema'] ?? ''));

    if ($schema !== '' && ($decoded = json_decode($schema)) !== null) {
        echo '<script type="application/ld+json">'
            . json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
            . "</script>\n";
    }
}

// Company social links from the site settings module
function renderBlogSocialLinks(array $links)
{
    ?>
    <div class="social-media blog-social">
        <?php foreach ($links as $link): ?>
            <?php if (!preg_match('~^https?://~i', trim((string) $link['url']))) { continue; } ?>
            <a href="<?= blogH(trim($link['url'])) ?>" target="_blank" rel="noopener noreferrer"
                aria-label="<?= blogH($link['label']) ?>">
                <span><i class="<?= blogH($link['icon']) ?>" aria-hidden="true"></i></span>
            </a>
        <?php endforeach; ?>
    </div>
    <?php
}

// One card. The social links are outside the card link (a link cannot contain another link).
function renderBlogCard(array $blog, array $socialLinks)
{
    $url = 'blog-view-page.php?slug=' . rawurlencode($blog['slug']);
    ?>
    <div class="col-md-4">
        <div class="blog-card">
            <a class="blog-card-link" href="<?= blogH($url) ?>" title="click to view in detail">
                <img src="<?= blogH($blog['main_image']) ?>" class="blog-card-image"
                    alt="<?= blogH($blog['image_alt'] ?: $blog['title']) ?>" loading="lazy">
                <h2><?= blogH($blog['short_description']) ?></h2>
                <p class="post-info">Posted by <?= blogH($blog['author_name'] ?: 'admin') ?> on
                    <?= blogH($blog['publish_date']) ?></p>
            </a>
            <?php renderBlogSocialLinks($socialLinks); ?>
        </div>
    </div>
    <?php
}

// Certificates marked "show on other pages" in the admin
function renderBlogCertificates(array $certificates)
{
    if (empty($certificates)) {
        return;
    }
    ?>
    <section>
        <div class="container">
            <div class="pro-right-box-cert">
                <div class="container">
                    <div class="row">
                        <?php foreach ($certificates as $certificate): ?>
                            <div class="col-lg-3 col-sm-6">
                                <img src="<?= blogH($certificate['certificate_image']) ?>" class="img-fluid-cert"
                                    alt="<?= blogH($certificate['certificate_image_alt'] ?: $certificate['certificate_name']) ?>" loading="lazy">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <br><br>
        </div>
    </section>
    <?php
}