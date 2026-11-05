<?php
require_once __DIR__ . '/folder_helpers.php';
dmf_no_cache();
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
[$doc, $folder, $error] = dmf_document_access($token);
if ($error) { http_response_code(403); exit('Access denied or link expired.'); }
$file = UPLOAD_DIR . basename($doc['stored_name']);
if (!is_file($file)) { http_response_code(404); exit('PDF file not found.'); }
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="secure-document.pdf"');
header('Content-Length: ' . filesize($file));
session_write_close();
readfile($file);
exit;
