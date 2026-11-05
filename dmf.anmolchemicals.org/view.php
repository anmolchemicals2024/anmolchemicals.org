<?php
require_once __DIR__ . '/folder_helpers.php';
dmf_no_cache();
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
[$doc, $folder, $error, $expires] = dmf_document_access($token);
if (!$error) {
    db()->prepare('INSERT INTO view_logs (document_id, token, ip_address, user_agent, viewed_at) VALUES (?, ?, ?, ?, ?)')
       ->execute([$doc['id'], $token, get_client_ip(), $_SERVER['HTTP_USER_AGENT'] ?? '', date('Y-m-d H:i:s')]);
} else { http_response_code(403); }
?><!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Secure DMF View</title><link rel="stylesheet" href="assets/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script></head>
<body class="secure-body no-select">
<header class="viewer-header"><div><b>Anmol Chemicals DMF Access Portal</b><br><span>Authorized access to Drug Master File documentation.</span>
<?php if (!$error && $folder): ?><br><a class="viewer-back" href="folder.php?token=<?php echo h(urlencode($folder['token'])); ?>">&larr; Back to <?php echo h($folder['name']); ?></a><?php endif; ?>
</div><div id="countdown" class="countdown" role="timer"></div></header>
<?php if ($error): ?><div class="secure-message"><?php echo h($error); ?></div>
<?php else: ?>
<div id="pdfViewer" class="pdf-viewer"></div>
<script>
const PDF_URL = <?php echo json_encode('serve_pdf.php?token=' . urlencode($token), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const EXPIRES_AT = <?php echo (int)$expires * 1000; ?>;
const SERVER_OFFSET = <?php echo (int)round(microtime(true) * 1000); ?> - Date.now();
let expired = false, loadingTask = null;
function updateCountdown() {
  const diff = EXPIRES_AT - (Date.now() + SERVER_OFFSET);
  if (diff <= 0) {
    if (!expired) {
      expired = true;
      if (loadingTask) loadingTask.destroy();
      document.body.innerHTML = '<div class="secure-message">This document link has expired.</div>';
      clearInterval(timer);
    }
    return;
  }
  document.getElementById('countdown').textContent = 'Time Left: ' + Math.floor(diff / 3600000) + 'h ' + Math.floor(diff % 3600000 / 60000) + 'm ' + Math.floor(diff % 60000 / 1000) + 's';
}
const timer = setInterval(updateCountdown, 1000); updateCountdown();
if (!expired) {
  try {
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    loadingTask = pdfjsLib.getDocument({url: PDF_URL, disableAutoFetch:true, disableStream:false});
    loadingTask.promise.then(async function(pdf) {
      const viewer = document.getElementById('pdfViewer');
      for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
        if (expired) return;
        const page = await pdf.getPage(pageNum);
        if (expired) return;
        const viewport = page.getViewport({scale: 1.35});
        const canvas = document.createElement('canvas'); canvas.className = 'pdf-page';
        canvas.height = viewport.height; canvas.width = viewport.width;
        viewer.appendChild(canvas);
        await page.render({canvasContext:canvas.getContext('2d'), viewport:viewport}).promise;
      }
    }).catch(showPdfError);
  } catch (e) { showPdfError(); }
}
function showPdfError() {
  const viewer = document.getElementById('pdfViewer');
  if (!expired && viewer) viewer.innerHTML = '<div class="secure-message">Unable to load PDF. Please try again.</div>';
}
</script>
<?php endif; ?>
<script src="assets/secure.js"></script></body></html>
