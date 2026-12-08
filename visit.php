<?php
/**
 * Counts one visit.  Save as: <website>/visit.php
 * Called by a small script in footer.php (POST, same website only). Replies with an empty 204.
 */

require_once __DIR__ . '/includes/database-functions.php';
require_once __DIR__ . '/includes/visitor-counter.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// Only requests coming from this website (stops other sites from inflating the number)
$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');

if ($origin !== '') {
    $originHost = (string) parse_url($origin, PHP_URL_HOST);
    $thisHost = (string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));

    if (strcasecmp($originHost, $thisHost) !== 0) {
        http_response_code(403);
        exit;
    }
}

// $pdo comes from database-functions.php (change the name here if yours is different)
$pdo = $GLOBALS['pdo'] ?? null;

if ($pdo instanceof PDO) {
    try {
        visitorRecord($pdo);
    } catch (Throwable $e) {
        error_log('visit.php: ' . $e->getMessage());
    }
}

http_response_code(204);