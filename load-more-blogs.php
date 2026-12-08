<?php
/**
 * Next set of blog cards for the "Load More" button  (save as: <website>/load-more-blogs.php)
 * GET: date (publish date of the last card), id (id of the last card)
 */

require_once __DIR__ . '/includes/database-functions.php';
require_once __DIR__ . '/includes/blog-public.php';

header('Content-Type: application/json; charset=utf-8');

$date = is_string($_GET['date'] ?? null) ? $_GET['date'] : '';
$id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) || !preg_match('/^[1-9]\d{0,9}$/D', $id)) {
    http_response_code(400);
    echo json_encode(['success' => false]);
    exit;
}

try {
    $result = getActiveBlogs(6, $date, (int) $id);
    $socialLinks = getSiteSettingsData()['social_links'];

    ob_start();
    foreach ($result['blogs'] as $blog) {
        renderBlogCard($blog, $socialLinks);
    }
    $html = ob_get_clean();

    $last = $result['blogs'] ? $result['blogs'][count($result['blogs']) - 1] : null;

    echo json_encode([
        'success' => true,
        'html' => $html,
        'hasMore' => $result['has_more'],
        'lastDate' => $last['publish_date'] ?? null,
        'lastId' => $last ? (int) $last['id'] : null,
    ]);

} catch (Throwable $e) {
    error_log('load-more-blogs.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false]);
}