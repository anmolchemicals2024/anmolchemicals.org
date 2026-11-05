<?php
require_once __DIR__ . '/folder_helpers.php';
dmf_no_cache();
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
$stmt = db()->prepare('SELECT * FROM dmf_folders WHERE token = ? LIMIT 1');
$stmt->execute([$token]); $folder = $stmt->fetch();
$error = folder_access_error($folder); $docs = [];
if (!$error) {
    $stmt = db()->prepare('SELECT d.* FROM documents d INNER JOIN dmf_folder_documents fd ON fd.document_id = d.id WHERE fd.folder_id = ? ORDER BY d.id ASC');
    $stmt->execute([$folder['id']]); $docs = $stmt->fetchAll();
} else { http_response_code(403); }
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Secure DMF Folder</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="secure-body no-select">
<header class="viewer-header"><div><b>Anmol Chemicals DMF Access Portal</b><br><span>Authorized access to Drug Master File documentation.</span></div><div id="countdown" class="countdown" role="timer"></div></header>
<?php if ($error): ?><div class="secure-message"><?php echo h($error); ?></div>
<?php else: ?>
<main class="container main" id="folder-content"><div class="card folder-customer">
  <h2><?php echo h($folder['name']); ?></h2><p>Select a PDF to open it in the secure viewer.</p>
  <ul class="folder-pdf-list">
  <?php foreach ($docs as $doc): $available = (int)$doc['is_active'] === 1 && time() < strtotime($doc['expires_at']); ?>
    <li><span><?php echo h($doc['original_name']); ?></span>
    <?php if ($available): ?><a class="btn" href="view.php?token=<?php echo h(urlencode($doc['token'])); ?>">Open PDF</a>
    <?php else: ?><span class="badge danger"><?php echo (int)$doc['is_active'] !== 1 ? 'Inactive' : 'Expired'; ?></span><?php endif; ?></li>
  <?php endforeach; ?>
  </ul>
  <?php if (!$docs): ?><p>No PDFs are available in this folder yet.</p><?php endif; ?>
</div></main>
<script>
const expiresAt = <?php echo (int)strtotime($folder['expires_at']) * 1000; ?>;
const clockOffset = <?php echo (int)round(microtime(true) * 1000); ?> - Date.now();
function folderCountdown() {
  const remaining = expiresAt - (Date.now() + clockOffset);
  if (remaining <= 0) {
    document.body.innerHTML = '<div class="secure-message">This folder link has expired.</div>';
    clearInterval(folderTimer); return;
  }
  document.getElementById('countdown').textContent = 'Time Left: ' + Math.floor(remaining / 3600000) + 'h ' + Math.floor(remaining % 3600000 / 60000) + 'm ' + Math.floor(remaining % 60000 / 1000) + 's';
}
const folderTimer = setInterval(folderCountdown, 1000); folderCountdown();
</script>
<?php endif; ?>
<script src="assets/secure.js"></script></body></html>
