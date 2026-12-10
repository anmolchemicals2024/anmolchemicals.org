<?php

require_once __DIR__ . '/../config/db-connect.php';
// FETCH ACTIVE GRADES
function getActiveGrades()
{
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT
            id,
            grade_name,
            slug,
            image,
            description
        FROM grades
        WHERE status = 'active'
        AND is_deleted = 0
        ORDER BY id ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getActiveCategories()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            id,
            category_name,
            slug,
            image,
            description,
            parent_id,
            (
                SELECT GROUP_CONCAT(cp.parent_id)
                FROM category_parents cp
                WHERE cp.category_id = categories.id
            ) AS parent_ids
        FROM categories
        WHERE status = 'active'
        AND is_deleted = 0
        ORDER BY id ASC
    ");

    $stmt->execute();

    return $stmt->fetchAll();
}

// FETCH PAGE SEO
function getPageSEO($pageSlug)
{
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT *
        FROM seo_metadata
        WHERE entity_type = 'page'
        AND page_slug = ?
        LIMIT 1
    ");
    $stmt->execute([$pageSlug]);
    return $stmt->fetch() ?: [];
}

// FETCH PAGE SEO
function getProductPageSEO($productId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT *
        FROM seo_metadata
        WHERE entity_type = 'product'
        AND entity_id = :product_id
        LIMIT 1
    ");

    $stmt->execute([
        ':product_id' => $productId
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// Fetch all active main categories
function getActiveMainCategories()
{
    global $pdo;

       $stmt = $pdo->prepare("
        SELECT
            c.id,
            c.category_name,
            c.slug,
            c.image,
            c.image_alt,
            c.description
        FROM categories c
        WHERE c.status = 'active'
        AND c.is_deleted = 0
        AND NOT EXISTS (
            SELECT 1
            FROM category_parents cp
            JOIN categories p ON p.id = cp.parent_id
            WHERE cp.category_id = c.id
            AND p.is_deleted = 0
        )
        ORDER BY c.sort_order ASC, c.id ASC
    ");

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// Fetch active child categories

function getActiveSubcategories($parentId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT DISTINCT
            c.id,
            cp.parent_id AS parent_id,
            c.category_name,
            c.slug,
            c.image,
            c.description,
            c.sort_order

        FROM category_parents cp
        INNER JOIN categories c ON c.id = cp.category_id

        WHERE cp.parent_id = :parent_id
        AND c.status = 'active'
        AND c.is_deleted = 0

        ORDER BY c.sort_order ASC, c.id ASC
    ");

    $stmt->execute([
        ':parent_id' => $parentId
    ]);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$row) {
        $row['product_cover_image'] = '';

        $listed = getActiveProductsByCategory((int) $row['id'], (int) $parentId);

        foreach ($listed as $product) {
            $image = trim($product['image'] ?? '');

            if ($image !== '') {
                $row['product_cover_image'] = $image;
                break;
            }
        }
    }
    unset($row);

    return $rows;
}


// Fetch active products belonging to a category
function getActiveCategoryProducts($categoryId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            id,
            category_id,
            product_name,
            slug,
            grade,
            image
        FROM products
        WHERE category_id = :category_id
        AND status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute([
        ':category_id' => $categoryId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// Fetch a single active category using its slug
function getActiveCategoryBySlug($slug)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT *
        FROM categories
        WHERE slug = :slug
        AND status = 'active'
        AND is_deleted = 0
        LIMIT 1
    ");

    $stmt->execute([
        ':slug' => $slug
    ]);
   return $stmt->fetch(PDO::FETCH_ASSOC); 
}

function getActiveProductsByCategory($categoryId, $contextParentId = null)
{
    global $pdo;

    $useContext = ($contextParentId !== null && (int) $contextParentId > 0) ? 1 : 0;

    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.category_id,
            p.product_name,
            p.slug,
            p.image
        FROM products p
        WHERE (
                p.category_id = :category_id
                OR EXISTS (
                    SELECT 1
                    FROM product_categories pc
                    WHERE pc.product_id = p.id
                    AND pc.category_id = :pivot_category_id
                )
            )
        AND NOT EXISTS (
            SELECT 1
            FROM product_categories pcc
            JOIN (
                SELECT id AS category_id, parent_id
                FROM categories
                WHERE parent_id IS NOT NULL
                UNION
                SELECT category_id, parent_id
                FROM category_parents
            ) rel ON rel.category_id = pcc.category_id
            JOIN categories child ON child.id = pcc.category_id
            WHERE pcc.product_id = p.id
            AND rel.parent_id = :child_parent_id
            AND child.status = 'active'
            AND child.is_deleted = 0
        )
        AND (
                :use_context = 0
                OR NOT EXISTS (
                    SELECT 1
                    FROM product_categories px
                    WHERE px.product_id = p.id
                )
                OR EXISTS (
                    SELECT 1
                    FROM product_categories pp
                    WHERE pp.product_id = p.id
                    AND pp.category_id = :context_parent_id
                )
            )
        AND p.status = 'active'
        AND p.is_deleted = 0
        ORDER BY p.sort_order ASC, p.id ASC
    ");

    $stmt->execute([
        ':category_id'        => $categoryId,
        ':pivot_category_id'  => $categoryId,
        ':child_parent_id'    => $categoryId,
        ':use_context'        => $useContext,
        ':context_parent_id'  => $useContext ? (int) $contextParentId : 0
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getActiveProductBySlug($slug, $categorySlug)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.category_id,
            p.product_name,
            p.slug,
            p.grade,
            p.description,
            p.synonyms,
            p.cas_number,
            p.einecs_number,
            p.chemical_formula,
            p.molecular_weight,
            p.image
        FROM products p
        INNER JOIN categories c ON c.slug = :category_slug
        WHERE p.slug = :slug
        AND (
                p.category_id = c.id
                OR EXISTS (
                    SELECT 1
                    FROM product_categories pc
                    WHERE pc.product_id = p.id
                    AND pc.category_id = c.id
                )
            )
        AND p.status = 'active'
        AND p.is_deleted = 0
        AND c.status = 'active'
        AND c.is_deleted = 0
        LIMIT 1
    ");

    $stmt->execute([
        ':slug' => $slug,
        ':category_slug' => $categorySlug
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch a single active category by id
function getActiveCategoryById($id)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, category_name, slug, parent_id
        FROM categories
        WHERE id = :id
        AND status = 'active'
        AND is_deleted = 0
        LIMIT 1
    ");

    $stmt->execute([':id' => $id]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch all active parents of a category
function getActiveParentCategories($categoryId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT p.id, p.category_name, p.slug
        FROM category_parents cp
        INNER JOIN categories p ON p.id = cp.parent_id
        WHERE cp.category_id = :id
        AND p.status = 'active'
        AND p.is_deleted = 0
        ORDER BY p.sort_order ASC, p.id ASC
    ");

    $stmt->execute([':id' => $categoryId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Breadcrumb trail (top-most ancestor first).
// With several parents, it follows $preferredParentId if given,
// otherwise the first parent.
function getCategoryTrail($category, $preferredParentId = null)
{
    $trail   = [];
    $current = $category;
    $visited = [(int) $category['id'] => true];
    $guard   = 0;

    while ($current && $guard < 10) {
        $parents = getActiveParentCategories((int) $current['id']);

        if (empty($parents)) {
            break;
        }

        $next = null;

        if ($guard === 0 && $preferredParentId !== null) {
            foreach ($parents as $parent) {
                if ((int) $parent['id'] === (int) $preferredParentId) {
                    $next = $parent;
                    break;
                }
            }
        }

        if ($next === null) {
            $next = $parents[0];
        }

        if (isset($visited[(int) $next['id']])) {
            break;
        }

        $visited[(int) $next['id']] = true;
        array_unshift($trail, $next);
        $current = $next;
        $guard++;
    }

    return $trail;
}

function getProductAttributes($productId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT label, value
        FROM product_attributes
        WHERE product_id = :product_id
        AND TRIM(label) <> ''
        AND TRIM(value) <> ''
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute([
        ':product_id' => $productId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

//  HOME PAGE FUNCTIONS

// Home page main content (single row: hero, about, mission, facility, popup)
function getHomeContent()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT *
        FROM home_content
        WHERE status = 'active'
        AND is_deleted = 0
        ORDER BY id ASC
        LIMIT 1
    ");

    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// 1. HERO – banner images
function getHomeHeroImages($homeContentId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, image_path, alt_text
        FROM home_hero_images
        WHERE home_content_id = :home_content_id
        AND status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute([':home_content_id' => (int) $homeContentId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 2. ABOUT – description paragraphs
function getHomeAboutDescriptions($homeContentId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, description
        FROM home_about_descriptions
        WHERE home_content_id = :home_content_id
        AND status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute([':home_content_id' => (int) $homeContentId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 3. OUR PRODUCTS -> use existing getActiveMainCategories()

// 4. MISSION / VISION / CORE VALUES items
function getHomeMissionItems($homeContentId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, title, description,image_alt, image_path, image_caption
        FROM home_mission_items
        WHERE home_content_id = :home_content_id
        AND status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute([':home_content_id' => (int) $homeContentId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 5. MANUFACTURING FACILITIES – certificates
function getActiveCertificates()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, certificate_name, certificate_image, certificate_image_alt
        FROM certificates
        WHERE status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Certificates that also appear on other pages (optional, for other pages)
function getOtherPagesCertificates()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, certificate_name, certificate_image, certificate_image_alt
        FROM certificates
        WHERE show_on_other_pages = 1
        AND status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 6. EVENTS & EXHIBITIONS (home page) – banner images of events marked show_on_home
function getHomeEventBanners()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            ei.id,
            ei.event_id,
            ei.image_path,
            ei.image_title,
            ei.image_alt,
            e.home_title,
            e.slug AS event_slug
        FROM event_images ei
        INNER JOIN events e ON e.id = ei.event_id
        WHERE ei.image_type = 'banner'
        AND ei.status = 'active'
        AND ei.is_deleted = 0
        AND e.show_on_home = 1
        AND e.status = 'active'
        AND e.is_deleted = 0
        ORDER BY e.sort_order ASC, e.id ASC, ei.sort_order ASC, ei.id ASC
    ");

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// The one banner to show in the event popup:
// the event that has not ended yet and ends soonest. Banners without an end date are ignored.
function getEventPopupBanner()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT ei.id, ei.image_path, ei.image_title, ei.end_date
        FROM event_images ei
        INNER JOIN events e ON e.id = ei.event_id
        WHERE ei.image_type = 'banner'
        AND ei.status = 'active'
        AND ei.is_deleted = 0
        AND ei.end_date IS NOT NULL
        AND ei.end_date >= :today
        AND e.show_on_home = 1
        AND e.status = 'active'
        AND e.is_deleted = 0
        ORDER BY ei.end_date ASC, ei.sort_order ASC, ei.id ASC
        LIMIT 1
    ");
    $stmt->execute([':today' => date('Y-m-d')]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// 7. OUR TRENDING PRODUCTS – all active products with category slug for the link
// Link pattern used elsewhere: category slug + product slug
function getAllActiveProductsWithLinks()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.product_name,
            p.slug,
            COALESCE(
                c.slug,
                (
                    SELECT c2.slug
                    FROM product_categories pc
                    INNER JOIN categories c2 ON c2.id = pc.category_id
                    WHERE pc.product_id = p.id
                    AND c2.status = 'active'
                    AND c2.is_deleted = 0
                    ORDER BY c2.sort_order ASC, c2.id ASC
                    LIMIT 1
                )
            ) AS category_slug
        FROM products p
        LEFT JOIN categories c
            ON c.id = p.category_id
            AND c.status = 'active'
            AND c.is_deleted = 0
        WHERE p.status = 'active'
        AND p.is_deleted = 0
        ORDER BY p.sort_order ASC, p.id ASC
    ");

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
// ONE CALL – everything the home page needs
function getHomePageData()
{
    $content = getHomeContent();
    $id      = (int) ($content['id'] ?? 0);

    return [
        'content'       => $content,
        'hero_images'   => $id ? getHomeHeroImages($id) : [],
        'about_descs'   => $id ? getHomeAboutDescriptions($id) : [],
        'categories'    => getActiveMainCategories(),
        'mission_items' => $id ? getHomeMissionItems($id) : [],
        'certificates'  => getActiveCertificates(),
        'event_banners' => getHomeEventBanners(),
        'products'      => getAllActiveProductsWithLinks(),
    ];
}

// EVENT PAGE FUNCTIONS
// All active events (page titles, header image, description)
function getActiveEvents()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            id,
            breadcrumb_title,
            banner_title,
            gallery_title,
            home_title,
            header_image,
            slug,
            description,
            show_on_home
        FROM events
        WHERE status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Single active event by slug
function getActiveEventBySlug($slug)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT *
        FROM events
        WHERE slug = :slug
        AND status = 'active'
        AND is_deleted = 0
        LIMIT 1
    ");

    $stmt->execute([':slug' => $slug]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// Images of an event. $type = 'banner' (current exhibition/events) or 'gallery' (event gallery)
function getEventImages($eventId, $type = 'gallery')
{
    global $pdo;

    $type = ($type === 'banner') ? 'banner' : 'gallery';

    $stmt = $pdo->prepare("
        SELECT id, image_path, image_title, image_alt
        FROM event_images
        WHERE event_id = :event_id
        AND image_type = :image_type
        AND status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute([
        ':event_id'   => (int) $eventId,
        ':image_type' => $type
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Event page – all data in one call (use when events page shows all events)
function getEventPageData()
{
    $events = getActiveEvents();

    foreach ($events as &$event) {
        $event['banner_images']  = getEventImages($event['id'], 'banner');
        $event['gallery_images'] = getEventImages($event['id'], 'gallery');
    }
    unset($event);

    return $events;
}

// About Us main content (single row) + company name from the home page content
function getAboutUsContent()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.main_title,
            a.header_image,
            a.header_image_alt,
            a.about_image,
            a.about_image_alt,
            h.about_company_name,
            h.about_link_url
        FROM about_us a
        LEFT JOIN (
            SELECT about_company_name,
            about_link_url
            FROM home_content
            WHERE status = 'active'
            AND is_deleted = 0
            ORDER BY id ASC
            LIMIT 1
        ) h ON 1 = 1
        ORDER BY a.id ASC
        LIMIT 1
    ");

    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// About Us info rows (icon, label, value), same order as the admin
function getAboutInfoItems($aboutUsId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, icon, icon_alt, label, value
        FROM about_info
        WHERE about_us_id = :about_us_id
        AND status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute([':about_us_id' => (int) $aboutUsId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ONE CALL: everything the About Us page needs (SEO uses getPageSEO('about-us'))
function getAboutPageData()
{
    $content = getAboutUsContent();
    $id      = (int) ($content['id'] ?? 0);

    return [
        'content'    => $content,
        'info_items' => $id ? getAboutInfoItems($id) : [],
        'seo'        => getPageSEO('about-us'),
    ];
}

// SITE SETTINGS (HEADER + FOOTER) FUNCTIONS

// Header icons / social icons are Font Awesome 4.7 classes, e.g. "fa fa-phone".
// Anything else (for example an old uploaded-image path) is returned as an empty string.
function cleanSiteIcon($icon)
{
    $icon = trim((string) $icon);

    return preg_match('/^fa fa-[a-z0-9]+(-[a-z0-9]+)*$/', $icon) ? $icon : '';
}

// Site settings main row (single row): header labels/icons + footer texts + visitor image
function getSiteSettings()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            id,
            header_location_label,
            header_location_value,
            header_location_icon,
            header_email_label,
            header_email_icon,
            header_hotline_label,
            header_hotline_icon,
            footer_about_label,
            footer_about_value,
            footer_contact_label,
            footer_contact_value,
            footer_visitor_label,
            footer_visitor_image
        FROM site_settings
        ORDER BY id ASC
        LIMIT 1
    ");

    $stmt->execute();

    $settings = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$settings) {
        return [];
    }

    foreach (['header_location_icon', 'header_email_icon', 'header_hotline_icon'] as $field) {
        $settings[$field] = cleanSiteIcon($settings[$field]);
    }

    return $settings;
}

// Active contact values in the admin order. $type = 'email' or 'hotline'
function getSiteContactItems($siteSettingId, $type = 'email')
{
    global $pdo;

    $type = ($type === 'hotline') ? 'hotline' : 'email';

    $stmt = $pdo->prepare("
        SELECT id, value
        FROM site_contact_items
        WHERE site_setting_id = :site_setting_id
        AND contact_type = :contact_type
        AND status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute([
        ':site_setting_id' => (int) $siteSettingId,
        ':contact_type'    => $type
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Active social links in the admin order
function getSiteSocialLinks($siteSettingId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, label, icon, url
        FROM social_links
        WHERE site_setting_id = :site_setting_id
        AND status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute([':site_setting_id' => (int) $siteSettingId]);

    $links = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $link) {
        $link['icon'] = cleanSiteIcon($link['icon']);

        // A link without a valid icon cannot be shown
        if ($link['icon'] !== '') {
            $links[] = $link;
        }
    }
    return $links;
}

// ONE CALL: everything the header and footer need.
// It is cached for the request, so calling it in both header.php and footer.php runs the queries only once.
function getSiteSettingsData()
{
    static $data = null;

    if ($data !== null) {
        return $data;
    }

    $settings = getSiteSettings();
    $id       = (int) ($settings['id'] ?? 0);

    $data = [
        'settings'     => $settings,
        'emails'       => $id ? getSiteContactItems($id, 'email') : [],
        'hotlines'     => $id ? getSiteContactItems($id, 'hotline') : [],
        'social_links' => $id ? getSiteSocialLinks($id) : [],
    ];

    return $data;
}


// OUR VISION PAGE FUNCTIONS

// Safe output for Vision rich text (description, block value).
// Only <strong> is allowed, and line breaks are kept.
function formatVisionText($text)
{
    $safe = htmlspecialchars(trim((string) $text), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8', false);

    $safe = str_replace(
        ['&lt;strong&gt;', '&lt;/strong&gt;'],
        ['<strong>', '</strong>'],
        $safe
    );

    return nl2br($safe);
}

// Our Vision main content (single row, same row the admin edits)
function getOurVisionContent()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, main_title
        FROM our_vision
        WHERE is_deleted = 0
        ORDER BY id ASC
        LIMIT 1
    ");

    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// Active Vision blocks (label, value, icon), same order as the admin
function getOurVisionItems($visionId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, label, `value`, icon_path, icon_alt
        FROM our_vision_items
        WHERE our_vision_id = :our_vision_id
        AND status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute([':our_vision_id' => (int) $visionId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ONE CALL: everything the Our Vision page needs
function getOurVisionPageData()
{
    $content = getOurVisionContent();
    $id      = (int) ($content['id'] ?? 0);

    return [
        'content' => $content,
        'items'   => $id ? getOurVisionItems($id) : [],
        'seo'     => getPageSEO('our-vision'),
    ];
}

// CAREER PAGE FUNCTIONS

// Career page main content (single row, the same row the admin edits).
// overview_description is cleaned when saved in the admin, so the page prints it as it is.
function getCareerPageContent()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, main_title, header_image, header_image_alt, overview_label,
               overview_description, career_title, email
        FROM career_page
        ORDER BY id ASC
        LIMIT 1
    ");

    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// Active jobs in the admin order, each with its label/value rows in $job['fields'].
// Two queries in total (no query per job).
// full_description is cleaned HTML (saved by the admin), so the page prints it as it is.
function getActiveCareerJobs()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, job_title, full_description
        FROM career_jobs
        WHERE status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute();

    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($jobs)) {
        return [];
    }

    $ids   = array_map('intval', array_column($jobs, 'id'));
    $marks = implode(',', array_fill(0, count($ids), '?'));

    $fieldStmt = $pdo->prepare("
        SELECT job_id, label, `value`
        FROM career_job_fields
        WHERE job_id IN ($marks)
        AND TRIM(label) <> ''
        AND TRIM(`value`) <> ''
        ORDER BY sort_order ASC, id ASC
    ");

    $fieldStmt->execute($ids);

    $fieldsByJob = [];

    foreach ($fieldStmt->fetchAll(PDO::FETCH_ASSOC) as $field) {
        $fieldsByJob[(int) $field['job_id']][] = [
            'label' => $field['label'],
            'value' => $field['value'],
        ];
    }

    foreach ($jobs as &$job) {
        $job['fields'] = $fieldsByJob[(int) $job['id']] ?? [];
    }
    unset($job);

    return $jobs;
}

// One active job by id. Used by the apply handler to confirm the job still exists.
function getActiveCareerJobById($jobId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, job_title
        FROM career_jobs
        WHERE id = :id
        AND status = 'active'
        AND is_deleted = 0
        LIMIT 1
    ");

    $stmt->execute([':id' => (int) $jobId]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// ONE CALL: everything the Career page needs (SEO uses getPageSEO('career')).
// 'site' is the cached header/footer data: location from settings, phone from the hotline items.
function getCareerPageData()
{
    return [
        'content' => getCareerPageContent(),
        'jobs'    => getActiveCareerJobs(),
        'seo'     => getPageSEO('career'),
        'site'    => getSiteSettingsData(),
    ];
}

// CONTACT US PAGE FUNCTIONS

// Contact Us main content (single row, the same row the admin edits).
// sub_description is cleaned when saved in the admin, so the page prints it as it is.
function getContactPageContent()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, main_title, header_image, subtitle, sub_description,
               enquiry_types, notification_email
        FROM contact_page
        ORDER BY id ASC
        LIMIT 1
    ");

    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// Dropdown options: the admin saves one option per line.
// Pass the content row you already loaded to avoid a second query.
function getContactEnquiryTypes($content = null)
{
    if ($content === null) {
        $content = getContactPageContent();
    }

    $types = [];

    foreach (preg_split('/\R/u', (string) ($content['enquiry_types'] ?? '')) ?: [] as $line) {
        $line = trim($line);

        if ($line !== '') {
            $types[] = $line;
        }
    }

    return $types;
}

// Addresses that receive the enquiries: several, separated by commas.
// Only valid addresses are returned.
function getContactNotificationEmails($content = null)
{
    if ($content === null) {
        $content = getContactPageContent();
    }

    $emails = [];

    foreach (preg_split('/[\s,;]+/u', (string) ($content['notification_email'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $address) {
        if (filter_var($address, FILTER_VALIDATE_EMAIL)) {
            $emails[] = $address;
        }
    }

    return $emails;
}

// ONE CALL: everything the Contact Us page needs (SEO uses getPageSEO('contact-us')).
// 'site' is the cached header/footer data: location from settings, phone and emails from the contact items.
function getContactPageData()
{
    $content = getContactPageContent();

    return [
        'content' => $content,
        'types'   => getContactEnquiryTypes($content),
        'seo'     => getPageSEO('contact-us'),
        'site'    => getSiteSettingsData(),
    ];
}

// BLOG PAGE FUNCTIONS
// Paste into includes/database-functions.php, above the closing PHP tag at the end of that file.

// "Today" in India time: posts with a later publish date stay hidden
function getBlogToday()
{
    return (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
}

// Blog listing page content (single row, the same row the admin edits)
function getBlogPageContent()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, main_title, header_image, blog_title
        FROM blog_page
        WHERE id = 1
        LIMIT 1
    ");

    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// Visible blogs, newest first. For "Load More", pass the date and id of the last card shown.
// Continuing after the last card (not using OFFSET) avoids repeated cards
// when a new blog is published while the visitor is on the page.
function getActiveBlogs($limit = 6, $lastDate = null, $lastId = null)
{
    global $pdo;

    $limit = max(1, (int) $limit);
    $params = [':today' => getBlogToday()];
    $after = '';

    if ($lastDate !== null && $lastId !== null) {
        $after = "AND (b.publish_date < :last_date
                  OR (b.publish_date = :same_date AND b.id < :last_id))";
        $params[':last_date'] = $lastDate;
        $params[':same_date'] = $lastDate;
        $params[':last_id'] = (int) $lastId;
    }

    // one extra row tells us whether more blogs exist
    $fetch = $limit + 1;

    $stmt = $pdo->prepare("
        SELECT b.id, b.slug, b.title, b.short_description, b.main_image,
               b.image_alt, b.publish_date, a.name AS author_name
        FROM blogs b
        LEFT JOIN admin_users a ON a.id = b.created_by
        WHERE b.status = 'active'
        AND b.is_deleted = 0
        AND b.publish_date <= :today
        $after
        ORDER BY b.publish_date DESC, b.id DESC
        LIMIT $fetch
    ");

    $stmt->execute($params);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return [
        'blogs'    => array_slice($rows, 0, $limit),
        'has_more' => count($rows) > $limit,
    ];
}

// One visible blog by slug
function getActiveBlogBySlug($slug)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT b.id, b.slug, b.title, b.short_description, b.main_image,
               b.image_alt, b.content, b.publish_date, a.name AS author_name
        FROM blogs b
        LEFT JOIN admin_users a ON a.id = b.created_by
        WHERE b.slug = :slug
        AND b.status = 'active'
        AND b.is_deleted = 0
        AND b.publish_date <= :today
        LIMIT 1
    ");

    $stmt->execute([':slug' => $slug, ':today' => getBlogToday()]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// SEO row of one blog
function getBlogSEO($blogId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT *
        FROM seo_metadata
        WHERE entity_type = 'blog'
        AND entity_id = :blog_id
        LIMIT 1
    ");

    $stmt->execute([':blog_id' => (int) $blogId]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// DMF (DRUG MASTER FILE) PAGE FUNCTIONS

// Active DMF sections in the admin order
function getActiveDmfSections()
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, section_title, slug, description
        FROM dmf_sections
        WHERE status = 'active'
        AND is_deleted = 0
        ORDER BY sort_order ASC, id ASC
    ");

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ONE CALL: everything the DMF page needs (SEO uses getPageSEO('dmf')).
// Three queries in total (sections, columns, rows), no query per section.
// Each section: id, title, slug, description, headings[], rows[][] (cells in heading order).
// Sections without columns or without records are left out.
function getDmfPageData()
{
    global $pdo;

    $result = ['sections' => [], 'seo' => getPageSEO('dmf')];

    $sections = getActiveDmfSections();

    if (empty($sections)) {
        return $result;
    }

    $ids   = array_map('intval', array_column($sections, 'id'));
    $marks = implode(',', array_fill(0, count($ids), '?'));

    // Columns
    $colStmt = $pdo->prepare("
        SELECT id, section_id, column_name
        FROM dmf_section_columns
        WHERE section_id IN ($marks)
        ORDER BY section_id ASC, sort_order ASC, id ASC
    ");
    $colStmt->execute($ids);

    $columnsBySection = [];

    foreach ($colStmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
        $columnsBySection[(int) $col['section_id']][] = [
            'id'   => (int) $col['id'],
            'name' => $col['column_name'],
        ];
    }

    // Rows (JSON keys are column ids)
    $rowStmt = $pdo->prepare("
        SELECT section_id, row_data
        FROM dmf_section_rows
        WHERE section_id IN ($marks)
        ORDER BY section_id ASC, sort_order ASC, id ASC
    ");
    $rowStmt->execute($ids);

    $rowsBySection = [];

    foreach ($rowStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $sid  = (int) $row['section_id'];
        $data = json_decode((string) $row['row_data'], true);

        if (!is_array($data) || empty($columnsBySection[$sid])) {
            continue;   // damaged record: never shown on the public site
        }

        $cells = [];

        foreach ($columnsBySection[$sid] as $col) {
            $value   = $data[$col['id']] ?? '';
            $cells[] = is_scalar($value) ? (string) $value : '';
        }

        $rowsBySection[$sid][] = $cells;
    }

    foreach ($sections as $section) {
        $sid = (int) $section['id'];

        if (empty($columnsBySection[$sid]) || empty($rowsBySection[$sid])) {
            continue;
        }

        $result['sections'][] = [
            'id'          => $sid,
            'title'       => $section['section_title'],
            'slug'        => $section['slug'],
            'description' => trim((string) $section['description']),
            'headings'    => array_column($columnsBySection[$sid], 'name'),
            'rows'        => $rowsBySection[$sid],
        ];
    }

    return $result;
}

// PRODUCT ENQUIRY FUNCTIONS

// One active product (the server never trusts a product name sent by the browser)
function getActiveProductForEnquiry($productId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, product_name, grade
        FROM products
        WHERE id = :id
        AND status = 'active'
        AND is_deleted = 0
        LIMIT 1
    ");
    $stmt->execute([':id' => (int) $productId]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// Addresses that receive product enquiries.
// The product-enquiry settings table does not exist yet, so this falls back to the
// Contact Us notification emails. When that table is created, change only the first block.
function getProductEnquiryRecipients()
{
    global $pdo;

    try {
        $stmt = $pdo->query("SELECT notification_email FROM product_enquiry_settings ORDER BY id ASC LIMIT 1");
        $value = $stmt ? (string) $stmt->fetchColumn() : '';
        $emails = [];

        foreach (preg_split('/[\s,;]+/u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $address) {
            if (filter_var($address, FILTER_VALIDATE_EMAIL)) {
                $emails[] = $address;
            }
        }
        if ($emails) {
            return $emails;
        }
    } catch (Throwable $e) {
        // table not created yet: use the fallback below
    }

    return getContactNotificationEmails();
}

// Product search for the enquiry popup: at most $limit active products, names that
// START with the text first. Also matches the CAS number.
function searchEnquiryProducts($term, $limit = 15)
{
    global $pdo;

    $term = trim((string) $term);

    if ($term === '') {
        return [];
    }

    // the characters % _ \ must be searched literally, not as wildcards
    $safe = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);

    $stmt = $pdo->prepare("
        SELECT id, product_name, grade
        FROM products
        WHERE status = 'active'
        AND is_deleted = 0
        AND (product_name LIKE :contains OR cas_number LIKE :cas)
        ORDER BY (product_name LIKE :prefix) DESC, product_name ASC, id ASC
        LIMIT :lim
    ");

    $stmt->bindValue(':contains', '%' . $safe . '%');
    $stmt->bindValue(':cas', $safe . '%');
    $stmt->bindValue(':prefix', $safe . '%');
    $stmt->bindValue(':lim', max(1, (int) $limit), PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if (!defined('BASE_URL')) {
    $scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

    // Project root = parent of /includes, compared against the web server's document root
    $projectRoot = str_replace('\\', '/', dirname(__DIR__));
    $docRoot     = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/');
    $basePath    = rtrim(str_replace($docRoot, '', $projectRoot), '/') . '/';

    define('BASE_URL', $scheme . '://' . $_SERVER['HTTP_HOST'] . $basePath);
}

?>