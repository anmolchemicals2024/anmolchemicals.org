<?php
require_once __DIR__ . '/config.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: dashboard.php'); exit; }
$id = (int)($_POST['id'] ?? 0);
$hours = (int)($_POST['hours'] ?? 0);
$is_active = !empty($_POST['is_active']) ? 1 : 0;
if ($id <= 0 || $hours < 1) die('Invalid request.');
$expires = date('Y-m-d H:i:s', time() + ($hours * 3600));
$stmt = db()->prepare('UPDATE documents SET expiry_hours = ?, expires_at = ?, is_active = ? WHERE id = ?');
$stmt->execute([$hours, $expires, $is_active, $id]);
header('Location: dashboard.php?msg=' . urlencode('Document updated successfully.'));
exit;
