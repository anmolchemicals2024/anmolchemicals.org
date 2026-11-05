<?php
require_once __DIR__ . '/config.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: dashboard.php'); exit; }
if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) die('PDF upload failed.');
$hours = (int)($_POST['hours'] ?? 0);
if ($hours < 1) die('Invalid expiry hours.');
$ext = strtolower(pathinfo($_FILES['pdf']['name'], PATHINFO_EXTENSION));
if ($ext !== 'pdf') die('Only PDF file allowed.');
if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
if (!is_writable(UPLOAD_DIR)) die('Uploads folder is not writable.');
$token = bin2hex(random_bytes(24));
$original = clean_filename($_FILES['pdf']['name']);
$stored = $token . '_' . $original;
$target = UPLOAD_DIR . $stored;
if (!move_uploaded_file($_FILES['pdf']['tmp_name'], $target)) die('Unable to save PDF.');
$created = date('Y-m-d H:i:s');
$expires = date('Y-m-d H:i:s', time() + ($hours * 3600));
$stmt = db()->prepare('INSERT INTO documents (original_name, stored_name, token, expiry_hours, created_at, expires_at, is_active, created_by) VALUES (?, ?, ?, ?, ?, ?, 1, ?)');
$stmt->execute([$original, $stored, $token, $hours, $created, $expires, $_SESSION['admin_id'] ?? null]);
header('Location: dashboard.php?msg=' . urlencode('PDF uploaded and link generated successfully.'));
exit;
