<?php
/**
 * Resume storage settings  (save as: <website>/config/resume.php, next to config/db.php)
 *
 * ONE place that says where the uploaded resumes are kept. It is used by:
 *   - the website apply form   (saves the resume)
 *   - the admin download page  (sends the resume to a logged-in admin)
 *
 * Resumes contain personal data, so the folder must be OUTSIDE the public web root.
 * The database stores only the random file name, never the full path.
 *
 * This file only defines settings and small helpers: it prints nothing and
 * does not connect to the database or start a session.
 */

// Disk folder of the resumes. It must NOT be inside htdocs / public_html.
if (!defined('RESUME_DIR')) {
    define('RESUME_DIR', 'C:/xampp/private/resumes');   // local XAMPP (outside htdocs)
    // define('RESUME_DIR', '/home/youruser/private/resumes');   // live: a folder ABOVE public_html
}

// Largest resume the form accepts (5 MB, same limit as the images)
if (!defined('RESUME_MAX_SIZE')) {
    define('RESUME_MAX_SIZE', 5 * 1024 * 1024);
}

// Allowed resume types: file extension => content type sent on download
if (!defined('RESUME_TYPES')) {
    define('RESUME_TYPES', [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ]);
}

/**
 * Full disk path of a stored resume, or null when the name is not a file name
 * this system created (32 random hex characters + .pdf / .doc / .docx).
 * This stops any "../" or odd name from reaching other folders.
 */
function resumeFilePath(?string $fileName): ?string
{
    $fileName = trim((string) $fileName);

    if (!preg_match('~^[a-f0-9]{32}\.(pdf|doc|docx)$~', $fileName)) {
        return null;
    }

    return rtrim(RESUME_DIR, '/\\') . '/' . $fileName;
}

/**
 * Makes sure the resume folder exists. Returns true when it is ready to use.
 */
function ensureResumeDir(): bool
{
    if (is_dir(RESUME_DIR)) {
        return true;
    }

    return mkdir(RESUME_DIR, 0755, true) || is_dir(RESUME_DIR);
}