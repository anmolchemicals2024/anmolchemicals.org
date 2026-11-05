<?php
require_once __DIR__ . '/config.php';
require_admin();
$id = (int)($_GET['id'] ?? 0);
$status = (int)($_GET['status'] ?? 0);
$status = $status ? 1 : 0;
if ($id > 0) {
    $stmt = db()->prepare('UPDATE documents SET is_active = ? WHERE id = ?');
    $stmt->execute([$status, $id]);
}
header('Location: dashboard.php?msg=' . urlencode('Status updated successfully.'));
exit;
