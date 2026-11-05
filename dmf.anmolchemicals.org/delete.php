<?php
require_once __DIR__ . '/config.php';
require_admin();
$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = db()->prepare('SELECT stored_name FROM documents WHERE id = ?');
    $stmt->execute([$id]);
    $doc = $stmt->fetch();
    if ($doc) {
        $file = UPLOAD_DIR . $doc['stored_name'];
        if (is_file($file)) unlink($file);
        db()->prepare('DELETE FROM view_logs WHERE document_id = ?')->execute([$id]);
        db()->prepare('DELETE FROM documents WHERE id = ?')->execute([$id]);
        db()->prepare('DELETE FROM dmf_folder_documents WHERE document_id = ?')->execute([$id]);
    }
}
header('Location: dashboard.php?msg=' . urlencode('Document deleted successfully.'));
exit;
