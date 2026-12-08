<?php
/**
 * Product search for the header search box.  Save as: <website>/search-products.php
 * GET q = the text typed. Replies with JSON: [{ name, grade, url }, ...]
 */

require_once __DIR__ . '/includes/database-functions.php';

header('Content-Type: application/json; charset=utf-8');

const SEARCH_LIMIT = 20;
const PRODUCT_PAGE = 'product-detail.php';   // CHANGE to your product detail page (it must accept ?slug=)

$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$q = preg_replace('/\s+/u', ' ', $q);

if (mb_strlen($q) < 2) {
    echo '[]';
    exit;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(500);   // change $pdo above if database-functions.php names its connection differently
    echo '[]';
    exit;
}

$q = mb_substr($q, 0, 60);
$words = array_slice(explode(' ', $q), 0, 5);

// every word must match the name, the synonyms or the CAS number
$where = [];
$params = [];
foreach ($words as $word) {
    $like = '%' . addcslashes($word, '%_\\') . '%';
    $where[] = '(p.product_name LIKE ? OR p.synonyms LIKE ? OR p.cas_number LIKE ?)';
    array_push($params, $like, $like, $like);
}

// names that start with the typed text come first, then names that contain it
$full = addcslashes($q, '%_\\');
$params[] = $full . '%';
$params[] = '%' . $full . '%';

try {
    $stmt = $pdo->prepare("
        SELECT p.product_name, p.slug, p.grade,
               COALESCE(
                   (SELECT c.slug
                    FROM product_categories pc
                    JOIN categories c ON c.id = pc.category_id
                    WHERE pc.product_id = p.id AND c.is_deleted = 0 AND c.status = 'active'
                    ORDER BY (c.parent_id IS NULL
                              AND NOT EXISTS (SELECT 1 FROM category_parents cp WHERE cp.category_id = c.id)) DESC,
                             c.sort_order ASC, c.id ASC
                    LIMIT 1),
                   (SELECT c2.slug FROM categories c2 WHERE c2.id = p.category_id)
               ) AS category_slug
        FROM products p
        WHERE p.is_deleted = 0 AND p.status = 'active'
          AND " . implode(' AND ', $where) . "
        ORDER BY CASE WHEN p.product_name LIKE ? THEN 0 WHEN p.product_name LIKE ? THEN 1 ELSE 2 END,
                 p.product_name ASC, p.grade ASC
        LIMIT " . SEARCH_LIMIT);
    $stmt->execute($params);

    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $url = PRODUCT_PAGE . '?slug=' . rawurlencode($row['slug']);

        if (!empty($row['category_slug'])) {
            $url .= '&category=' . rawurlencode($row['category_slug']);
        }

        $items[] = [
            'name'  => $row['product_name'],
            'grade' => (string) ($row['grade'] ?? ''),
            'url'   => $url,
        ];
    }

    echo json_encode($items, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    error_log('search-products.php: ' . $e->getMessage());
    http_response_code(500);
    echo '[]';
}