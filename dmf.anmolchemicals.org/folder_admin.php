<?php
require_once __DIR__ . '/folder_storage.php';
require_admin();
$folder = folder_find((int)($_GET['id'] ?? 0));
if (!$folder) { http_response_code(404); exit('Folder not found.'); }
$stmt = db()->prepare('SELECT d.* FROM documents d INNER JOIN dmf_folder_documents fd ON fd.document_id = d.id WHERE fd.folder_id = ? ORDER BY d.id DESC');
$stmt->execute([$folder['id']]); $docs = $stmt->fetchAll();
$used_bytes = dmf_folder_used_bytes($folder['id']);
$page_title = 'Manage DMF Folder'; include 'header.php';
?>
<div class="card">
  <div class="title-row"><h2><?php echo h($folder['name']); ?></h2><a href="folders.php" class="btn secondary">All Folders</a></div>
  <?php if (!empty($_GET['msg'])): ?><div class="alert alert-success"><?php echo h($_GET['msg']); ?></div><?php endif; ?>
  <?php if (!empty($_GET['error'])): ?><div class="alert alert-error"><?php echo h($_GET['error']); ?></div><?php endif; ?>
  <p>Status: <strong><?php echo (int)$folder['is_active'] !== 1 ? 'Inactive' : (time() >= strtotime($folder['expires_at']) ? 'Expired' : 'Active'); ?></strong> &middot; Expires: <?php echo h(date('d-m-Y h:i A', strtotime($folder['expires_at']))); ?></p>
  <label for="customer-link">Customer Folder Link</label>
  <input id="customer-link" class="folder-share" value="<?php echo h(rtrim(BASE_URL, '/') . '/folder.php?token=' . $folder['token']); ?>" readonly>
  <button class="btn" type="button" onclick="copyFromInput('customer-link')">Copy Folder Link</button>
</div>
<div class="card">
  <h2>Upload Multiple PDFs</h2>
  <form action="folder_upload.php" method="post" enctype="multipart/form-data" id="folder-upload-form" data-used-bytes="<?php echo (int)$used_bytes; ?>" data-max-bytes="<?php echo DMF_FOLDER_MAX_BYTES; ?>">
    <input type="hidden" name="csrf" value="<?php echo h(folder_csrf_token()); ?>">
    <input type="hidden" name="folder_id" value="<?php echo (int)$folder['id']; ?>">
    <div class="form-group"><label for="folder-pdfs">Select PDF Files</label><input type="file" id="folder-pdfs" name="pdfs[]" accept=".pdf,application/pdf" multiple required></div>
    <p id="selected-files" class="note" aria-live="polite">Choose one or more PDF files.</p>
    <p class="note">Folder storage: <strong><?php echo h(number_format($used_bytes / 1048576, 2)); ?> MB / 1024 MB (1 GB)</strong>. Select multiple PDFs together, including more than 20 files. All PDFs keep the folder's existing expiry.</p>
    <progress id="upload-progress" value="0" max="100" style="width:100%;height:20px" hidden aria-label="PDF upload progress"></progress>
    <p id="upload-status" role="status" aria-live="polite"></p>
    <button class="btn" type="submit" id="upload-submit">Upload PDFs to Folder</button>
    <button class="btn secondary" type="button" id="upload-cancel" hidden>Cancel Upload</button>
    <noscript><p class="alert alert-error">Enable JavaScript to upload PDFs.</p></noscript>
  </form>
  <script src="assets/folder-upload.js?v=2"></script>
</div>
<div class="card">
  <h2>PDFs in This Folder (<?php echo count($docs); ?>)</h2>
  <div class="table-wrap"><table class="table"><thead><tr><th>PDF Name</th><th>Uploaded</th><th>Status</th><th>Action</th></tr></thead><tbody>
  <?php foreach ($docs as $doc): ?>
    <tr><td><?php echo h($doc['original_name']); ?></td><td><?php echo h(date('d-m-Y h:i A', strtotime($doc['created_at']))); ?></td>
    <td><?php echo !(int)$folder['is_active'] || !(int)$doc['is_active'] ? 'Inactive' : (time() >= min(strtotime($doc['expires_at']), strtotime($folder['expires_at'])) ? 'Expired' : 'Active'); ?></td>
    <td><a class="btn small" href="view.php?token=<?php echo h(urlencode($doc['token'])); ?>" target="_blank" rel="noopener">Open PDF</a> <a class="btn small" href="edit.php?id=<?php echo (int)$doc['id']; ?>">Edit PDF</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$docs): ?><tr><td colspan="4">No PDFs uploaded to this folder yet.</td></tr><?php endif; ?>
  </tbody></table></div>
</div>
<div class="card">
  <h2>Folder Settings</h2>
  <form action="folder_save.php" method="post">
    <input type="hidden" name="csrf" value="<?php echo h(folder_csrf_token()); ?>"><input type="hidden" name="id" value="<?php echo (int)$folder['id']; ?>">
    <div class="grid-form">
      <div class="form-group"><label for="edit-folder-name">Folder Name</label><input id="edit-folder-name" name="name" maxlength="200" value="<?php echo h($folder['name']); ?>" required></div>
      <div class="form-group"><label for="folder-status">Status</label><select name="is_active" id="folder-status"><option value="1" <?php echo $folder['is_active'] ? 'selected' : ''; ?>>Active</option><option value="0" <?php echo !$folder['is_active'] ? 'selected' : ''; ?>>Inactive</option></select></div>
      <div class="form-group"><label for="edit-hours">View Time in Hours</label><input id="edit-hours" name="hours" type="number" min="1" max="87600" value="<?php echo (int)$folder['expiry_hours']; ?>" required></div>
    </div>
    <label class="checkbox-label"><input type="checkbox" name="reset_expiry" value="1"> Reset view time from now for the folder and all its PDFs</label>
    <p class="note">Deactivate blocks the folder link and all PDF links in it. Saving without selecting reset keeps the current expiry.</p>
    <button type="submit" class="btn">Save Folder Settings</button>
  </form>
</div>
<?php include 'footer.php'; ?>
