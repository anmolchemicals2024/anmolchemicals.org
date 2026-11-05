(function () {
  'use strict';
  const form = document.getElementById('folder-upload-form');
  if (!form) return;
  const input = document.getElementById('folder-pdfs');
  const selected = document.getElementById('selected-files');
  const status = document.getElementById('upload-status');
  const progress = document.getElementById('upload-progress');
  const submit = document.getElementById('upload-submit');
  const cancel = document.getElementById('upload-cancel');
  const maxBytes = Number(form.dataset.maxBytes);
  const usedBytes = Number(form.dataset.usedBytes);
  const csrf = form.elements.namedItem('csrf').value;
  const folderId = form.elements.namedItem('folder_id').value;
  let queue = null, index = 0, completedBytes = 0, current = null;
  let running = false, cancelled = false;
  const mb = bytes => (bytes / 1048576).toFixed(2) + ' MB';
  const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
  function requestId() {
    const bytes = new Uint8Array(16);
    window.crypto.getRandomValues(bytes);
    return Array.from(bytes, b => b.toString(16).padStart(2, '0')).join('');
  }
  input.addEventListener('change', function () {
    const files = Array.from(input.files);
    const total = files.reduce((sum, file) => sum + file.size, 0);
    selected.textContent = files.length + ' PDF(s) selected - ' + mb(total);
    status.textContent = total + usedBytes > maxBytes ? 'These files exceed the folder\'s remaining space (' + mb(Math.max(0, maxBytes - usedBytes)) + '). Select fewer files.' : '';
  });
  async function send(fields, blob) {
    for (let attempt = 0; attempt < 3; attempt++) {
      const data = new FormData();
      data.append('csrf', csrf);
      for (const [key, value] of Object.entries(fields)) data.append(key, String(value));
      if (blob) data.append('chunk', blob, 'part.bin');
      const controller = new AbortController();
      const timeout = setTimeout(() => controller.abort(), 120000);
      try {
        const response = await fetch(form.action, {method: 'POST', body: data, credentials: 'same-origin', signal: controller.signal});
        let result;
        try { result = await response.json(); }
        catch (_) { throw new Error('The server did not return a valid upload response. Retry or reload this folder.'); }
        if (!response.ok || !result.ok) {
          const error = new Error(result.message || 'Upload failed.');
          error.permanent = response.status < 500;
          throw error;
        }
        return result;
      } catch (error) {
        if (error.permanent || attempt === 2 || cancelled) throw error;
        await wait(800 * (attempt + 1));
      } finally { clearTimeout(timeout); }
    }
  }
  function showProgress(file) {
    const total = queue.reduce((sum, item) => sum + item.size, 0);
    const sent = completedBytes + (current ? current.offset : 0);
    progress.value = total ? Math.min(100, sent / total * 100) : 0;
    status.textContent = 'Uploading PDF ' + (index + 1) + ' of ' + queue.length + ': ' + file.name + ' - ' + mb(sent) + ' / ' + mb(total) + '. Keep this page open.';
  }
  function reload(message) {
    running = false;
    const url = new URL(window.location.href);
    url.searchParams.delete('error'); url.searchParams.set('msg', message);
    window.location.assign(url.href);
  }
  async function stopUpload() {
    if (current && current.id) {
      try { await send({action: 'abort', upload_id: current.id}); } catch (_) { /* Stale parts expire automatically. */ }
    }
    reload('Upload cancelled. ' + index + ' completed PDF(s) remain saved.');
  }
  cancel.addEventListener('click', function () {
    cancelled = true; cancel.disabled = true;
    status.textContent = 'Cancelling after the current upload part...';
    if (!running) stopUpload();
  });
  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    if (running) return;
    if (!queue) {
      queue = Array.from(input.files);
      const total = queue.reduce((sum, file) => sum + file.size, 0);
      if (!queue.length || queue.some(file => !/\.pdf$/i.test(file.name) || file.size <= 0)) {
        status.textContent = 'Select one or more non-empty PDF files.'; queue = null; return;
      }
      if (total + usedBytes > maxBytes) {
        status.textContent = 'The folder can hold 1 GB total. Remaining space: ' + mb(Math.max(0, maxBytes - usedBytes)) + '.'; queue = null; return;
      }
    }
    cancelled = false; running = true;
    input.disabled = true; submit.disabled = true; cancel.hidden = false; cancel.disabled = false; progress.hidden = false;
    try {
      while (index < queue.length) {
        if (cancelled) break;
        const file = queue[index];
        if (!current) current = {requestId: requestId(), id: null, offset: 0, chunkBytes: 0};
        if (!current.id) {
          const started = await send({action: 'init', folder_id: folderId, name: file.name, size: file.size, request_id: current.requestId});
          current.id = started.upload_id; current.offset = started.offset; current.chunkBytes = started.chunk_bytes;
        }
        while (current.offset < file.size && !cancelled) {
          showProgress(file);
          const end = Math.min(current.offset + current.chunkBytes, file.size);
          const result = await send({action: 'chunk', upload_id: current.id, offset: current.offset}, file.slice(current.offset, end));
          if (result.offset !== end) throw new Error('Unexpected upload position. Cancel and choose the PDF again.');
          current.offset = result.offset;
          showProgress(file);
        }
        if (cancelled) break;
        status.textContent = 'Saving PDF ' + (index + 1) + ' of ' + queue.length + ': ' + file.name;
        await send({action: 'finish', upload_id: current.id});
        completedBytes += file.size; index++; current = null;
      }
      if (cancelled) { await stopUpload(); return; }
      progress.value = 100;
      reload(queue.length + ' PDF(s) uploaded successfully. Use the folder link to share them.');
    } catch (error) {
      if (cancelled) { await stopUpload(); return; }
      status.textContent = index + ' PDF(s) saved. ' + error.message + ' Retry Upload continues the current file; Cancel keeps completed PDFs.';
      submit.textContent = 'Retry Upload'; submit.disabled = false;
    } finally { running = false; }
  });
  window.addEventListener('beforeunload', function (event) {
    if (running) { event.preventDefault(); event.returnValue = ''; }
  });
}());
