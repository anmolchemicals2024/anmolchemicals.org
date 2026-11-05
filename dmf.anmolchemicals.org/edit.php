<?php
require_once __DIR__ . '/config.php';
require_admin();
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM documents WHERE id = ?');
$stmt->execute([$id]);
$doc = $stmt->fetch();
if (!$doc) die('Document not found.');
$folder_stmt = db()->prepare('SELECT f.* FROM dmf_folders f INNER JOIN dmf_folder_documents fd ON fd.folder_id = f.id WHERE fd.document_id = ?');
$folder_stmt->execute([$id]); $folder = $folder_stmt->fetch();
$page_title='Edit Document'; include 'header.php';
?>
<div class="card login-card">
  <h2>Edit Document</h2>
  <?php if ($folder): ?><p class="note">This PDF belongs to <a href="folder_admin.php?id=<?php echo (int)$folder['id']; ?>"><?php echo h($folder['name']); ?></a>. Folder expiry and status also apply. To extend all PDFs, use Folder Settings.</p><?php endif; ?>
  <form action="update.php" method="post">
    <input type="hidden" name="id" value="<?php echo (int)$doc['id']; ?>">
    <div class="form-group"><label>PDF Name</label><input type="text" value="<?php echo h($doc['original_name']); ?>" readonly></div>
    <div class="form-group"><label>Extend / Set View Time from Now in Hours</label><input type="number" name="hours" min="1" value="<?php echo (int)$doc['expiry_hours']; ?>" required></div>
    <div class="form-group"><label>Status</label><select name="is_active"><option value="1" <?php echo $doc['is_active']?'selected':''; ?>>Active</option><option value="0" <?php echo !$doc['is_active']?'selected':''; ?>>Inactive</option></select></div>
    <button class="btn" type="submit">Update</button>
    <a href="dashboard.php" class="btn secondary">Back</a>
  </form>
</div>
<?php include 'footer.php'; ?>
