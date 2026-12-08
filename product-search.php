<?php
require_once __DIR__ . '/includes/database-functions.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    echo json_encode(['items' => []]);
    exit;
}

// at most 60 searches per minute per visitor
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$now = time();
$hits = array_filter($_SESSION['pe_search_hits'] ?? [], function ($t) use ($now) {
    return $t > $now - 60;
});
if (count($hits) >= 60) {
    session_write_close();
    http_response_code(429);
    echo json_encode(['items' => []]);
    exit;
}
$hits[] = $now;
$_SESSION['pe_search_hits'] = array_values($hits);
session_write_close();   // do not hold the session while the query runs

$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$q = preg_replace('/[\x00-\x1F\x7F]/', '', $q) ?? '';
$q = mb_substr($q, 0, 60);

if (mb_strlen($q) < 2) {
    echo json_encode(['items' => []]);
    exit;
}

try {
    $items = [];

    foreach (searchEnquiryProducts($q, 15) as $p) {
        $grade = trim((string) $p['grade']);
        $items[] = [
            'id'    => (int) $p['id'],
            'label' => trim($p['product_name'] . ($grade !== '' ? ' ' . $grade : '')),
        ];
    }

    echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    error_log('Product search failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['items' => []]);
}