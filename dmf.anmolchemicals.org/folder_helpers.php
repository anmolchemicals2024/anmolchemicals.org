<?php
require_once __DIR__ . '/config.php';

function folder_csrf_token() {
    if (empty($_SESSION['folder_csrf'])) $_SESSION['folder_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['folder_csrf'];
}

function folder_require_post() {
    require_admin();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405); header('Allow: POST'); exit('POST required.');
    }
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(folder_csrf_token(), $_POST['csrf'])) {
        http_response_code(403); exit('Your session has changed. Reload the page and try again.');
    }
}

function folder_find($id) {
    $stmt = db()->prepare('SELECT * FROM dmf_folders WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function folder_access_error($folder) {
    if (!$folder) return 'Invalid folder link.';
    if ((int)$folder['is_active'] !== 1) return 'This folder link is inactive.';
    if (time() >= strtotime($folder['expires_at'])) return 'This folder link has expired.';
    return '';
}

// Both the viewer and PDF endpoint use this check. A document token cannot
// bypass its parent folder's expiry or inactive status.
function dmf_document_access($token) {
    $stmt = db()->prepare('SELECT * FROM documents WHERE token = ? LIMIT 1');
    $stmt->execute([$token]);
    $doc = $stmt->fetch();
    $folder = false;
    $error = '';
    if (!$doc) $error = 'Invalid document link.';
    else {
        $stmt = db()->prepare('SELECT f.* FROM dmf_folder_documents fd LEFT JOIN dmf_folders f ON f.id = fd.folder_id WHERE fd.document_id = ? LIMIT 1');
        $stmt->execute([$doc['id']]);
        $folder = $stmt->fetch();
        if ($folder !== false) $error = folder_access_error(!empty($folder['id']) ? $folder : false);
        if (!$error && (int)$doc['is_active'] !== 1) $error = 'This document link is inactive.';
        if (!$error && time() >= strtotime($doc['expires_at'])) $error = 'This document link has expired.';
    }
    $expires = $doc ? strtotime($doc['expires_at']) : 0;
    if ($folder && !empty($folder['id'])) $expires = min($expires, strtotime($folder['expires_at']));
    return [$doc, $folder, $error, $expires];
}

function dmf_no_cache() {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
}

function folder_redirect($id, $message, $error = false) {
    header('Location: ' . ($id ? 'folder_admin.php?id=' . (int)$id . '&' : 'folders.php?') . ($error ? 'error=' : 'msg=') . urlencode($message));
    exit;
}
