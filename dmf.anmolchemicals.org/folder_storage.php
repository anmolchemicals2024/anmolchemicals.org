<?php
require_once __DIR__ . '/folder_helpers.php';

const DMF_FOLDER_MAX_BYTES = 1073741824; // 1 GB (1024 MB), total per folder.

function dmf_folder_used_bytes($id) {
    $stmt = db()->prepare('SELECT d.stored_name FROM documents d INNER JOIN dmf_folder_documents fd ON fd.document_id = d.id WHERE fd.folder_id = ?');
    $stmt->execute([$id]);
    $total = 0;
    while ($doc = $stmt->fetch()) {
        $path = UPLOAD_DIR . basename($doc['stored_name']);
        clearstatcache(true, $path);
        if (is_file($path)) {
            $size = filesize($path);
            if ($size === false) throw new RuntimeException('Cannot read document size.');
            $total += $size;
        }
    }
    return $total;
}

function dmf_ini_bytes($value) {
    $value = trim((string)$value);
    $number = (float)$value;
    $suffix = strtolower(substr($value, -1));
    if ($suffix === 'g') $number *= 1073741824;
    elseif ($suffix === 'm') $number *= 1048576;
    elseif ($suffix === 'k') $number *= 1024;
    return (int)$number;
}

function dmf_chunk_bytes() {
    $bytes = 1048576;
    foreach (['upload_max_filesize', 'post_max_size'] as $setting) {
        $limit = dmf_ini_bytes(ini_get($setting));
        if ($limit > 0) $bytes = min($bytes, $limit - 16384);
    }
    return max(0, $bytes);
}

function dmf_upload_temp_dir() {
    // Keep incomplete PDFs outside the public uploads folder and web root.
    $path = rtrim(sys_get_temp_dir(), '/\\') . '/dmf-parts-' . substr(hash('sha256', __DIR__), 0, 20);
    if (!is_dir($path) && !@mkdir($path, 0700, true) && !is_dir($path)) throw new RuntimeException('Temporary storage is unavailable.');
    if (!is_writable($path)) throw new RuntimeException('Temporary storage is not writable.');
    return $path;
}
