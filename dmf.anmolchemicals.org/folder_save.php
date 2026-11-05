<?php
require_once __DIR__ . '/folder_helpers.php';
folder_require_post();
$id = (int)($_POST['id'] ?? 0);
$name = trim((string)($_POST['name'] ?? ''));
$hours = filter_var($_POST['hours'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 87600]]);
if ($name === '' || mb_strlen($name) > 200 || !$hours) folder_redirect($id, 'Enter a folder name (up to 200 characters) and valid hours (1 to 87600).', true);
$pdo = db();
try {
    $pdo->beginTransaction();
    if ($id) {
        $stmt = $pdo->prepare('SELECT * FROM dmf_folders WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $folder = $stmt->fetch();
        if (!$folder) throw new RuntimeException('Folder not found.');
        // Saving a name/status alone must never silently restart the expiry.
        $reset = isset($_POST['reset_expiry']);
        $expires = $reset ? date('Y-m-d H:i:s', time() + $hours * 3600) : $folder['expires_at'];
        $hours = $reset ? $hours : (int)$folder['expiry_hours'];
        $pdo->prepare('UPDATE dmf_folders SET name = ?, expiry_hours = ?, expires_at = ?, is_active = ? WHERE id = ?')
            ->execute([$name, $hours, $expires, !empty($_POST['is_active']) ? 1 : 0, $id]);
        if ($reset) {
            $pdo->prepare('UPDATE documents SET expiry_hours = ?, expires_at = ? WHERE id IN (SELECT document_id FROM dmf_folder_documents WHERE folder_id = ?)')->execute([$hours, $expires, $id]);
        }
        $message = 'Folder updated.' . ($reset ? ' View time has been reset from now for all PDFs in this folder.' : ' The expiry time is unchanged.');
    } else {
        $pdo->prepare('INSERT INTO dmf_folders (name, token, expiry_hours, created_at, expires_at, is_active, created_by) VALUES (?, ?, ?, ?, ?, 1, ?)')
            ->execute([$name, bin2hex(random_bytes(24)), $hours, date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() + $hours * 3600), $_SESSION['admin_id']]);
        $id = (int)$pdo->lastInsertId();
        $message = 'Folder created. Select multiple PDFs to upload below.';
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('DMF folder save: ' . $e->getMessage());
    folder_redirect($id, 'Unable to save the folder. Please try again.', true);
}
folder_redirect($id, $message);
