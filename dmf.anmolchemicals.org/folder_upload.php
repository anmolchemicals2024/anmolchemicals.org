<?php

require_once __DIR__ . '/folder_storage.php';

/*
 |--------------------------------------------------------------------------
 | FILE MOVE HELPERS
 |--------------------------------------------------------------------------
 |
 | Some hosting environments keep PHP's system temp directory (/tmp) on a
 | different filesystem/mount from UPLOAD_DIR. In that case rename() fails
 | with EXDEV even though both paths are writable. We first try rename(),
 | then fall back to copy() + unlink(), and verify the copied file size.
 |--------------------------------------------------------------------------
 */

function dmf_last_php_error_message()
{
    $last = error_get_last();

    if (is_array($last) && !empty($last['message'])) {
        return (string)$last['message'];
    }

    return 'unknown PHP file operation error';
}

function dmf_move_file($source, $destination)
{
    clearstatcache(true, $source);
    clearstatcache(true, $destination);

    if (!is_file($source)) {
        throw new RuntimeException(
            'Temporary upload file does not exist: ' . $source
        );
    }

    $sourceSize = filesize($source);

    if ($sourceSize === false) {
        throw new RuntimeException(
            'Cannot read temporary upload file size: ' . $source
        );
    }

    if (@rename($source, $destination)) {
        clearstatcache(true, $destination);

        if (!is_file($destination)) {
            throw new RuntimeException(
                'rename() reported success but destination file was not found: ' . $destination
            );
        }

        return 'rename';
    }

    $renameError = dmf_last_php_error_message();

    // Cross-filesystem fallback: copy the completed PDF, verify it, then
    // remove the temporary source. copy() works across filesystem mounts.
    if (!@copy($source, $destination)) {
        $copyError = dmf_last_php_error_message();

        throw new RuntimeException(
            'Cannot move temporary PDF to final upload directory. '
            . 'rename() failed: ' . $renameError
            . ' | copy() failed: ' . $copyError
            . ' | Source: ' . $source
            . ' | Destination: ' . $destination
        );
    }

    clearstatcache(true, $destination);
    $destinationSize = filesize($destination);

    if ($destinationSize === false || (int)$destinationSize !== (int)$sourceSize) {
        @unlink($destination);

        throw new RuntimeException(
            'PDF copy completed with an unexpected file size. '
            . 'Source: ' . $sourceSize . ' bytes; '
            . 'Destination: ' . ($destinationSize === false ? 'unreadable' : $destinationSize . ' bytes')
            . ' | Source path: ' . $source
            . ' | Destination path: ' . $destination
        );
    }

    if (!@unlink($source)) {
        // The final copy is valid, so do not delete it just because the temp
        // cleanup failed. The stale-upload cleanup will remove the leftover.
        error_log(
            'DMF PDF upload WARNING: final copy succeeded but temporary file cleanup failed'
            . ' | Source: ' . $source
            . ' | Destination: ' . $destination
            . ' | Error: ' . dmf_last_php_error_message()
        );
    }

    return 'copy';
}

function dmf_restore_file($source, $destination)
{
    if (!is_file($source)) {
        return true;
    }

    if (@rename($source, $destination)) {
        return true;
    }

    $renameError = dmf_last_php_error_message();

    if (!@copy($source, $destination)) {
        error_log(
            'DMF PDF upload RESTORE ERROR: unable to restore final PDF to temp storage'
            . ' | Source: ' . $source
            . ' | Destination: ' . $destination
            . ' | rename(): ' . $renameError
            . ' | copy(): ' . dmf_last_php_error_message()
        );
        return false;
    }

    clearstatcache(true, $source);
    clearstatcache(true, $destination);

    $sourceSize = filesize($source);
    $destinationSize = filesize($destination);

    if ($sourceSize === false || $destinationSize === false || (int)$sourceSize !== (int)$destinationSize) {
        @unlink($destination);

        error_log(
            'DMF PDF upload RESTORE ERROR: restored file size mismatch'
            . ' | Source: ' . $source
            . ' | Destination: ' . $destination
        );
        return false;
    }

    if (!@unlink($source)) {
        error_log(
            'DMF PDF upload RESTORE WARNING: restored temp file but could not remove final file'
            . ' | Source: ' . $source
            . ' | Destination: ' . $destination
            . ' | Error: ' . dmf_last_php_error_message()
        );
    }

    return true;
}

dmf_no_cache();

header('Content-Type: application/json; charset=UTF-8');


/*
|--------------------------------------------------------------------------
| JSON RESPONSE HELPERS
|--------------------------------------------------------------------------
*/

function upload_reply($status, $data)
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}


function upload_fail($status, $message)
{
    upload_reply($status, [
        'ok' => false,
        'message' => $message
    ]);
}


/*
|--------------------------------------------------------------------------
| LOGIN / REQUEST CHECK
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['admin_id'])) {

    upload_fail(
        401,
        'Your login has expired. Log in again, then reload this folder.'
    );
}


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Allow: POST');

    upload_fail(
        405,
        'POST required.'
    );
}


/*
|--------------------------------------------------------------------------
| CSRF
|--------------------------------------------------------------------------
*/

if (
    !is_string($_POST['csrf'] ?? null) ||
    !hash_equals(folder_csrf_token(), $_POST['csrf'])
) {

    upload_fail(
        403,
        'Your session has changed. Reload this folder.'
    );
}


/*
|--------------------------------------------------------------------------
| ACTION
|--------------------------------------------------------------------------
*/

$action = $_POST['action'] ?? '';

if (
    !in_array(
        $action,
        ['init', 'chunk', 'finish', 'abort'],
        true
    )
) {

    upload_fail(
        400,
        'Reload the folder page to use the updated uploader.'
    );
}


$pdo = db();

$moved = null;
$documentId = null;


/*
|--------------------------------------------------------------------------
| UPLOAD PROCESS
|--------------------------------------------------------------------------
*/

try {

    /*
    |--------------------------------------------------------------------------
    | SESSION UPLOAD STATES
    |--------------------------------------------------------------------------
    */

    if (!isset($_SESSION['dmf_chunk_uploads']) ||
        !is_array($_SESSION['dmf_chunk_uploads'])) {

        $_SESSION['dmf_chunk_uploads'] = [];
    }

    $states = &$_SESSION['dmf_chunk_uploads'];


    /*
    |--------------------------------------------------------------------------
    | CLEAN OLD / ABANDONED UPLOADS
    |
    | Previously these were kept for 24 hours.
    | Now abandoned uploads older than 30 minutes are removed.
    |--------------------------------------------------------------------------
    */

    $staleTime = time() - (30 * 60);

    foreach ($states as $key => $old) {

        $touched = (int)($old['touched'] ?? 0);

        if ($touched < $staleTime) {

            if (
                isset($old['path']) &&
                is_string($old['path']) &&
                is_file($old['path'])
            ) {

                @unlink($old['path']);
            }

            unset($states[$key]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | INIT
    |--------------------------------------------------------------------------
    */

    if ($action === 'init') {

        $id = (int)($_POST['folder_id'] ?? 0);

        $size = filter_var(
            $_POST['size'] ?? null,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => DMF_FOLDER_MAX_BYTES
                ]
            ]
        );

        $name = is_string($_POST['name'] ?? null)
            ? trim($_POST['name'])
            : '';

        $requestId = is_string($_POST['request_id'] ?? null)
            ? $_POST['request_id']
            : '';


        /*
        |--------------------------------------------------------------------------
        | VALIDATE FILE
        |--------------------------------------------------------------------------
        */

        if (
            !$size ||
            strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'pdf' ||
            !preg_match('/^[a-f0-9]{32}$/D', $requestId)
        ) {

            upload_fail(
                422,
                'Choose a PDF larger than 0 bytes and no larger than 1 GB.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | FOLDER CHECK
        |--------------------------------------------------------------------------
        */

        $folder = folder_find($id);

        if ($error = folder_access_error($folder)) {

            upload_fail(
                403,
                $error
            );
        }


        /*
        |--------------------------------------------------------------------------
        | RESUME EXISTING REQUEST
        |--------------------------------------------------------------------------
        */

        foreach ($states as $key => $existing) {

            if (
                ($existing['request_id'] ?? '') === $requestId &&
                (int)($existing['owner'] ?? 0) ===
                (int)$_SESSION['admin_id']
            ) {

                if (
                    (int)$existing['folder_id'] !== $id ||
                    (int)$existing['size'] !== (int)$size ||
                    $existing['name'] !== $name
                ) {

                    upload_fail(
                        409,
                        'Upload details changed. Choose the files again.'
                    );
                }


                $states[$key]['touched'] = time();


                upload_reply(
                    200,
                    [
                        'ok' => true,
                        'upload_id' => $key,
                        'offset' => (int)$existing['offset'],
                        'chunk_bytes' => dmf_chunk_bytes()
                    ]
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | FOLDER STORAGE LIMIT
        |--------------------------------------------------------------------------
        */

        $usedBytes = dmf_folder_used_bytes($id);

        if (
            $usedBytes + $size >
            DMF_FOLDER_MAX_BYTES
        ) {

            upload_fail(
                413,
                'This folder can contain at most 1 GB total. Choose smaller files or remove an existing PDF.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | ACTIVE UPLOAD LIMIT
        |
        | OLD:
        |   3
        |
        | NEW:
        |   10
        |
        | Abandoned uploads older than 30 minutes were already removed.
        |--------------------------------------------------------------------------
        */

        $active = 0;

        foreach ($states as $existing) {

            if (
                empty($existing['done']) &&
                isset($existing['path']) &&
                is_file($existing['path'])
            ) {

                $active++;
            }
        }


        if ($active >= 10) {

            upload_fail(
                409,
                'Too many uploads are currently open. Please finish or cancel an existing upload and try again.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | CHUNK SIZE
        |--------------------------------------------------------------------------
        */

        $chunkBytes = dmf_chunk_bytes();

        if ($chunkBytes < 1024) {

            upload_fail(
                503,
                'The hosting upload limit is too small. Contact the hosting administrator.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | TEMP DIRECTORY
        |--------------------------------------------------------------------------
        */

        $dir = dmf_upload_temp_dir();


        if (!is_dir($dir)) {

            if (!@mkdir($dir, 0755, true)) {

                throw new RuntimeException(
                    'Cannot create temporary upload directory: ' . $dir
                );
            }
        }


        if (!is_writable($dir)) {

            throw new RuntimeException(
                'Temporary upload directory is not writable: ' . $dir
            );
        }


        /*
        |--------------------------------------------------------------------------
        | CLEAN OLD .PART FILES
        |--------------------------------------------------------------------------
        */

        foreach (glob($dir . '/*.part') ?: [] as $oldPart) {

            if (
                is_file($oldPart) &&
                @filemtime($oldPart) < $staleTime
            ) {

                @unlink($oldPart);
            }
        }


        /*
        |--------------------------------------------------------------------------
        | CREATE UPLOAD ID
        |--------------------------------------------------------------------------
        */

        $uploadId = bin2hex(
            random_bytes(24)
        );

        $path = $dir . '/' . $uploadId . '.part';


        /*
        |--------------------------------------------------------------------------
        | CREATE TEMP FILE
        |--------------------------------------------------------------------------
        */

        $handle = @fopen(
            $path,
            'x+b'
        );

        if (!$handle) {

            throw new RuntimeException(
                'Unable to create temporary PDF file. Check folder permissions and disk space.'
            );
        }

        fclose($handle);

        @chmod($path, 0600);


        /*
        |--------------------------------------------------------------------------
        | SAVE SESSION STATE
        |--------------------------------------------------------------------------
        */

        $states[$uploadId] = [
            'owner' => (int)$_SESSION['admin_id'],
            'request_id' => $requestId,
            'folder_id' => $id,
            'name' => $name,
            'size' => (int)$size,
            'offset' => 0,
            'path' => $path,
            'touched' => time(),
            'done' => false
        ];


        upload_reply(
            200,
            [
                'ok' => true,
                'upload_id' => $uploadId,
                'offset' => 0,
                'chunk_bytes' => $chunkBytes
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | UPLOAD ID
    |--------------------------------------------------------------------------
    */

    $uploadId = is_string($_POST['upload_id'] ?? null)
        ? $_POST['upload_id']
        : '';


    if (
        !$uploadId ||
        !isset($states[$uploadId]) ||
        (int)$states[$uploadId]['owner'] !==
        (int)$_SESSION['admin_id']
    ) {

        upload_fail(
            404,
            'Upload session not found. Choose this PDF again.'
        );
    }


    $state = &$states[$uploadId];

    $state['touched'] = time();


    /*
    |--------------------------------------------------------------------------
    | ABORT
    |--------------------------------------------------------------------------
    */

    if ($action === 'abort') {

        if (
            empty($state['done']) &&
            isset($state['path']) &&
            is_file($state['path'])
        ) {

            @unlink($state['path']);
        }

        unset($states[$uploadId]);

        upload_reply(
            200,
            [
                'ok' => true
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | COMPLETED UPLOAD
    |--------------------------------------------------------------------------
    */

    if (!empty($state['done'])) {

        upload_reply(
            200,
            [
                'ok' => true,
                'offset' => $state['size'],
                'complete' => true
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | FOLDER CHECK
    |--------------------------------------------------------------------------
    */

    $folder = folder_find(
        $state['folder_id']
    );

    if ($error = folder_access_error($folder)) {

        upload_fail(
            403,
            $error
        );
    }


    /*
    |--------------------------------------------------------------------------
    | TEMP FILE CHECK
    |--------------------------------------------------------------------------
    */

    if (
        !isset($state['path']) ||
        !is_file($state['path'])
    ) {

        upload_fail(
            410,
            'Temporary upload expired. Cancel and choose this PDF again.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CHUNK
    |--------------------------------------------------------------------------
    */

    if ($action === 'chunk') {

        $offset = filter_var(
            $_POST['offset'] ?? null,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 0
                ]
            ]
        );


        $file = $_FILES['chunk'] ?? null;


        if (
            $offset === false ||
            !$file ||
            is_array($file['error']) ||
            $file['error'] !== UPLOAD_ERR_OK ||
            !is_uploaded_file($file['tmp_name'])
        ) {

            upload_fail(
                422,
                'This upload part was not received. Please retry.'
            );
        }


        $length = filesize(
            $file['tmp_name']
        );


        $chunkBytes = dmf_chunk_bytes();


        if (
            !$length ||
            $length > $chunkBytes ||
            $offset + $length > $state['size']
        ) {

            upload_fail(
                413,
                'Invalid upload part size.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | HASH
        |--------------------------------------------------------------------------
        */

        $hash = hash_file(
            'sha256',
            $file['tmp_name']
        );


        /*
        |--------------------------------------------------------------------------
        | OFFSET CHECK
        |--------------------------------------------------------------------------
        */

        if ($offset !== $state['offset']) {

            if (
                $offset === ($state['last_offset'] ?? -1) &&
                $hash === ($state['last_hash'] ?? '') &&
                $offset + $length === $state['offset']
            ) {

                upload_reply(
                    200,
                    [
                        'ok' => true,
                        'offset' => $state['offset']
                    ]
                );
            }


            upload_fail(
                409,
                'Upload parts arrived out of order. Retry or choose the PDF again.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | OPEN FILES
        |--------------------------------------------------------------------------
        */

        $in = @fopen(
            $file['tmp_name'],
            'rb'
        );

        $out = @fopen(
            $state['path'],
            'c+b'
        );


        if (!$in || !$out) {

            if ($in) {
                fclose($in);
            }

            if ($out) {
                fclose($out);
            }

            throw new RuntimeException(
                'Cannot open temporary upload storage. Check hosting permissions and disk space.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | WRITE CHUNK
        |--------------------------------------------------------------------------
        */

        if (
            !ftruncate(
                $out,
                $offset
            )
        ) {

            fclose($in);
            fclose($out);

            throw new RuntimeException(
                'Cannot prepare temporary upload file for writing.'
            );
        }


        if (
            fseek(
                $out,
                $offset
            ) !== 0
        ) {

            fclose($in);
            fclose($out);

            throw new RuntimeException(
                'Cannot seek in temporary upload file.'
            );
        }


        $written = stream_copy_to_stream(
            $in,
            $out,
            $length
        );


        fflush($out);

        fclose($in);
        fclose($out);


        if ($written !== $length) {

            throw new RuntimeException(
                'Insufficient temporary disk space while writing upload part.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | UPDATE OFFSET
        |--------------------------------------------------------------------------
        */

        $state['last_offset'] = $offset;
        $state['last_hash'] = $hash;

        $state['offset'] += $length;

        $state['touched'] = time();


        upload_reply(
            200,
            [
                'ok' => true,
                'offset' => $state['offset']
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | FINISH
    |--------------------------------------------------------------------------
    */

    clearstatcache(
        true,
        $state['path']
    );


    if (
        $state['offset'] !== $state['size'] ||
        filesize($state['path']) !== $state['size']
    ) {

        upload_fail(
            409,
            'The PDF upload is incomplete.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | PDF VALIDATION
    |--------------------------------------------------------------------------
    */

    $header = file_get_contents(
        $state['path'],
        false,
        null,
        0,
        8192
    );


    if ($header === false) {

        throw new RuntimeException(
            'Unable to read uploaded PDF.'
        );
    }


    /*
|--------------------------------------------------------------------------
| PDF VALIDATION
|--------------------------------------------------------------------------
*/

$header = file_get_contents(
    $state['path'],
    false,
    null,
    0,
    8192
);

if ($header === false) {
    throw new RuntimeException(
        'Unable to read uploaded PDF.'
    );
}

/*
 * Primary PDF validation:
 * A valid PDF file starts with %PDF-
 */
$isPdfHeader = strpos(
    substr($header, 0, 1024),
    '%PDF-'
) !== false;

/*
 * Fileinfo is optional.
 * Some hosting servers do not have the PHP Fileinfo extension enabled.
 */
$mimeValid = true;

if (class_exists('finfo')) {
    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($header);

    $mimeValid = in_array(
        $mime,
        [
            'application/pdf',
            'application/x-pdf'
        ],
        true
    );
}

if (!$isPdfHeader || !$mimeValid) {

    @unlink($state['path']);
    unset($states[$uploadId]);

    upload_fail(
        422,
        'This file is not a valid PDF. It was not saved.'
    );
}

    /*
    |--------------------------------------------------------------------------
    | DATABASE TRANSACTION
    |--------------------------------------------------------------------------
    */

    $pdo->beginTransaction();


    $stmt = $pdo->prepare(
        'SELECT *
         FROM dmf_folders
         WHERE id = ?
         FOR UPDATE'
    );


    $stmt->execute([
        $state['folder_id']
    ]);


    $folder = $stmt->fetch();


    if (!$folder) {

        $pdo->rollBack();

        upload_fail(
            404,
            'Folder not found.'
        );
    }


    if ($error = folder_access_error($folder)) {

        $pdo->rollBack();

        upload_fail(
            403,
            $error
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CHECK 1 GB LIMIT AGAIN
    |--------------------------------------------------------------------------
    */

    if (
        dmf_folder_used_bytes($folder['id']) +
        $state['size'] >
        DMF_FOLDER_MAX_BYTES
    ) {

        $pdo->rollBack();

        upload_fail(
            413,
            'The folder has reached its 1 GB limit. This PDF was not saved.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | UPLOAD DIRECTORY
    |--------------------------------------------------------------------------
    */

    if (!is_dir(UPLOAD_DIR)) {

        if (!@mkdir(
            UPLOAD_DIR,
            0755,
            true
        )) {

            throw new RuntimeException(
                'Cannot create uploads directory: ' . UPLOAD_DIR
            );
        }
    }


    if (!is_writable(UPLOAD_DIR)) {

        throw new RuntimeException(
            'Uploads directory is not writable: ' . UPLOAD_DIR
        );
    }


    /*
    |--------------------------------------------------------------------------
    | FINAL FILE NAME
    |--------------------------------------------------------------------------
    */

    $original = substr(
        clean_filename(
            basename($state['name'])
        ),
        0,
        180
    );


    $token = bin2hex(
        random_bytes(24)
    );


    $stored = $token . '.pdf';

    $target = UPLOAD_DIR . $stored;


    /*
    |--------------------------------------------------------------------------
    | MOVE TEMP PDF TO FINAL LOCATION
    |--------------------------------------------------------------------------
    */

    try {

        $moveMethod = dmf_move_file(
            $state['path'],
            $target
        );

    } catch (Throwable $moveError) {

        error_log(
            'DMF PDF upload MOVE ERROR: '
            . $moveError->getMessage()
            . ' | Move source: ' . ($state['path'] ?? 'unknown')
            . ' | Move target: ' . $target
            . ' | UPLOAD_DIR: ' . UPLOAD_DIR
            . ' | Disk free: ' . (function_exists('disk_free_space') && @disk_free_space(UPLOAD_DIR) !== false
                ? @disk_free_space(UPLOAD_DIR) . ' bytes'
                : 'unknown')
        );

        throw $moveError;
    }


    $moved = $target;


    error_log(
        'DMF PDF upload MOVE OK: '
        . $moveMethod
        . ' | File: ' . ($state['name'] ?? 'unknown')
        . ' | Folder: ' . ($state['folder_id'] ?? 'unknown')
        . ' | Source: ' . ($state['path'] ?? 'unknown')
        . ' | Target: ' . $target
    );


    /*
    |--------------------------------------------------------------------------
    | INSERT DOCUMENT
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        'INSERT INTO documents
        (
            original_name,
            stored_name,
            token,
            expiry_hours,
            created_at,
            expires_at,
            is_active,
            created_by
        )
        VALUES (?, ?, ?, ?, ?, ?, 1, ?)'
    );


    $stmt->execute([
        $original,
        $stored,
        $token,
        $folder['expiry_hours'],
        date('Y-m-d H:i:s'),
        $folder['expires_at'],
        $_SESSION['admin_id']
    ]);


    $documentId = (int)$pdo->lastInsertId();


    /*
    |--------------------------------------------------------------------------
    | LINK DOCUMENT TO FOLDER
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        'INSERT INTO dmf_folder_documents
        (document_id, folder_id)
        VALUES (?, ?)'
    );


    $stmt->execute([
        $documentId,
        $folder['id']
    ]);


    /*
    |--------------------------------------------------------------------------
    | EXPIRY CHECK
    |--------------------------------------------------------------------------
    */

    if (
        time() >=
        strtotime($folder['expires_at'])
    ) {

        throw new RuntimeException(
            'Folder expired while saving.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | COMMIT
    |--------------------------------------------------------------------------
    */

    $pdo->commit();


    $moved = null;

    $state['done'] = true;

    $state['touched'] = time();


    upload_reply(
        200,
        [
            'ok' => true,
            'complete' => true,
            'offset' => $state['size']
        ]
    );


/*
|--------------------------------------------------------------------------
| ERROR HANDLING
|--------------------------------------------------------------------------
*/

} catch (Throwable $e) {

    if (
        isset($pdo) &&
        $pdo->inTransaction()
    ) {

        $pdo->rollBack();
    }


    /*
    |--------------------------------------------------------------------------
    | DATABASE CLEANUP
    |--------------------------------------------------------------------------
    */

    if ($documentId) {

        try {

            $pdo->prepare(
                'DELETE FROM dmf_folder_documents
                 WHERE document_id = ?'
            )->execute([
                $documentId
            ]);


            $pdo->prepare(
                'DELETE FROM documents
                 WHERE id = ?'
            )->execute([
                $documentId
            ]);

        } catch (Throwable $cleanupError) {

            error_log(
                'DMF upload cleanup: ' .
                $cleanupError->getMessage()
            );
        }
    }


    /*
    |--------------------------------------------------------------------------
    | MOVE FILE BACK TO TEMP IF NECESSARY
    |--------------------------------------------------------------------------
    */

    if (
        $moved &&
        is_file($moved) &&
        isset($state['path'])
    ) {

        dmf_restore_file(
            $moved,
            $state['path']
        );
    }


    /*
    |--------------------------------------------------------------------------
    | LOG ACTUAL ERROR
    |--------------------------------------------------------------------------
    */

    $logParts = [
        'DMF PDF upload ERROR: ' . $e->getMessage(),
        'Action: ' . ($action ?? 'unknown'),
        'HTTP method: ' . ($_SERVER['REQUEST_METHOD'] ?? 'unknown'),
        'File: ' . ($state['name'] ?? 'unknown'),
        'Folder: ' . ($state['folder_id'] ?? 'unknown'),
        'Upload ID: ' . ($uploadId ?? 'unknown'),
        'Admin ID: ' . ($_SESSION['admin_id'] ?? 'unknown'),
        'PHP file: ' . $e->getFile(),
        'PHP line: ' . $e->getLine(),
        'Temp path: ' . ($state['path'] ?? 'unknown'),
        'Final path: ' . ($target ?? ($moved ?? 'unknown')),
        'UPLOAD_DIR: ' . UPLOAD_DIR,
        'Temp dir: ' . (function_exists('sys_get_temp_dir') ? sys_get_temp_dir() : 'unknown')
    ];

    $freeSpace = function_exists('disk_free_space') ? @disk_free_space(UPLOAD_DIR) : false;
    $totalSpace = function_exists('disk_total_space') ? @disk_total_space(UPLOAD_DIR) : false;

    $logParts[] = 'Upload disk free: ' . ($freeSpace === false ? 'unknown' : $freeSpace . ' bytes');
    $logParts[] = 'Upload disk total: ' . ($totalSpace === false ? 'unknown' : $totalSpace . ' bytes');
    $logParts[] = 'upload_max_filesize: ' . ini_get('upload_max_filesize');
    $logParts[] = 'post_max_size: ' . ini_get('post_max_size');
    $logParts[] = 'memory_limit: ' . ini_get('memory_limit');
    $logParts[] = 'chunk_bytes: ' . dmf_chunk_bytes();

    error_log(implode(' | ', $logParts));


    /*
    |--------------------------------------------------------------------------
    | USER RESPONSE
    |--------------------------------------------------------------------------
    */

$debugMessage = $e->getMessage();

upload_fail(
    500,
    'DMF DEBUG ERROR: ' . $debugMessage
);
}