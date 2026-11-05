<?php
require_once __DIR__ . '/folder_helpers.php';
require_admin();
$folders = db()->query('SELECT f.*, (SELECT COUNT(*) FROM dmf_folder_documents fd INNER JOIN documents d ON d.id = fd.document_id WHERE fd.folder_id = f.id) AS pdf_count FROM dmf_folders f ORDER BY f.id DESC')->fetchAll();
$page_title = 'DMF Folders'; include 'header.php';
?>
<div class="card">
  <h2>Create DMF Folder</h2>
  <?php if (!empty($_GET['msg'])): ?><div class="alert alert-success"><?php echo h($_GET['msg']); ?></div><?php endif; ?>
  <?php if (!empty($_GET['error'])): ?><div class="alert alert-error"><?php echo h($_GET['error']); ?></div><?php endif; ?>
  <form action="folder_save.php" method="post" class="grid-form">
    <input type="hidden" name="csrf" value="<?php echo h(folder_csrf_token()); ?>">
    <div class="form-group"><label for="folder-name">Folder Name</label><input id="folder-name" name="name" maxlength="200" required></div>
    <div class="form-group"><label for="folder-hours">View Time in Hours</label><input id="folder-hours" type="number" name="hours" min="1" max="87600" value="24" required></div>
    <div class="form-group"><button class="btn" type="submit">Create Folder</button></div>
  </form>
  <p class="note">Time starts when the folder is created. All PDFs share the folder's expiry; uploading more PDFs does not restart the timer.</p>
</div>
<div class="card">
  <h2>DMF Folders</h2>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Folder</th><th>PDFs</th><th>Expiry</th><th>Status</th><th>Customer Link</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($folders as $folder): ?>
      <tr>
        <td><?php echo h($folder['name']); ?></td><td><?php echo (int)$folder['pdf_count']; ?></td>
        <td><?php echo h(date('d-m-Y h:i A', strtotime($folder['expires_at']))); ?></td>
        <td><?php echo (int)$folder['is_active'] !== 1 ? 'Inactive' : (time() >= strtotime($folder['expires_at']) ? 'Expired' : 'Active'); ?></td>
        <td><input aria-label="Customer link for <?php echo h($folder['name']); ?>" class="link-input" id="folder-link-<?php echo (int)$folder['id']; ?>" value="<?php echo h(rtrim(BASE_URL, '/') . '/folder.php?token=' . $folder['token']); ?>" readonly><button type="button" class="btn small" onclick="copyFromInput('folder-link-<?php echo (int)$folder['id']; ?>')">Copy</button></td>
        <td><a class="btn small" href="folder_admin.php?id=<?php echo (int)$folder['id']; ?>">Manage / Upload PDFs</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$folders): ?><tr><td colspan="6">No folders yet. Create a folder, then upload PDFs.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php include 'footer.php'; ?>
