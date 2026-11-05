<?php
require_once __DIR__ . '/config.php';
require_admin();
$stmt = db()->query('SELECT d.*, f.id AS folder_id, f.name AS folder_name, f.expires_at AS folder_expires_at, f.is_active AS folder_is_active FROM documents d LEFT JOIN dmf_folder_documents fd ON fd.document_id = d.id LEFT JOIN dmf_folders f ON f.id = fd.folder_id ORDER BY d.id DESC');
$docs = $stmt->fetchAll();
$page_title='Admin Dashboard'; include 'header.php';
?>
<div class="card title-row"><div><h2>DMF Folders</h2><p>Create a folder, upload multiple PDFs and share one customer link.</p></div><a class="btn" href="folders.php">Create / Manage Folders</a></div>
<div class="card">
  <div class="title-row"><h2>Upload DMF PDF</h2><span>Logged in: <?php echo h($_SESSION['admin_username']); ?></span></div>
  <?php if (!empty($_GET['msg'])): ?><div class="alert alert-success"><?php echo h($_GET['msg']); ?></div><?php endif; ?>
  <form action="upload.php" method="post" enctype="multipart/form-data" class="grid-form">
    <div class="form-group"><label>Select PDF File</label><input type="file" name="pdf" accept="application/pdf" required></div>
    <div class="form-group"><label>View Time in Hours</label><input type="number" name="hours" min="1" value="24" required></div>
    <div class="form-group align-end"><button type="submit" class="btn">Upload & Generate Link</button></div>
  </form>
</div>
<div class="card">
  <h2>Uploaded Documents</h2>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>#</th><th>PDF Name</th><th>Created</th><th>Expiry</th><th>Status</th><th>View Link</th><th>Action</th></tr></thead>
    <tbody>
    <?php if ($docs): foreach ($docs as $i=>$doc):
      $view_link = BASE_URL . '/view.php?token=' . $doc['token'];
      $effective_expiry = $doc['folder_id'] ? min(strtotime($doc['expires_at']), strtotime($doc['folder_expires_at'])) : strtotime($doc['expires_at']);
      $expired = time() >= $effective_expiry;
    ?>
      <tr>
        <td><?php echo $i+1; ?></td>
        <td><?php echo h($doc['original_name']); ?><?php if ($doc['folder_id']): ?><br><a href="folder_admin.php?id=<?php echo (int)$doc['folder_id']; ?>">Folder: <?php echo h($doc['folder_name']); ?></a><?php endif; ?></td>
        <td><?php echo date('d-m-Y h:i A', strtotime($doc['created_at'])); ?></td>
        <td><?php echo date('d-m-Y h:i A', $effective_expiry); ?><?php if($expired): ?><br><span class="badge danger">Expired</span><?php endif; ?></td>
        <td><?php echo $doc['is_active'] && (!$doc['folder_id'] || $doc['folder_is_active']) ? '<span class="badge success">Active</span>' : '<span class="badge danger">Inactive</span>'; ?></td>
        <td><input class="link-input" id="link<?php echo (int)$doc['id']; ?>" value="<?php echo h($view_link); ?>" readonly><button type="button" class="btn small" onclick="copyFromInput('link<?php echo (int)$doc['id']; ?>')">Copy</button></td>
        <td class="actions">
          <a class="btn small <?php echo $doc['is_active'] ? 'warning' : 'success'; ?>" href="toggle.php?id=<?php echo (int)$doc['id']; ?>&status=<?php echo $doc['is_active'] ? 0 : 1; ?>"><?php echo $doc['is_active'] ? 'Deactivate' : 'Activate'; ?></a>
          <a class="btn small" href="edit.php?id=<?php echo (int)$doc['id']; ?>">Edit</a>
          <a class="btn small danger" href="delete.php?id=<?php echo (int)$doc['id']; ?>" onclick="return confirm('Are you sure you want to delete this PDF and link?');">Delete</a>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="7" class="center">No documents uploaded yet.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php include 'footer.php'; ?>
