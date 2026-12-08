<?php
/**
 * Career application handler  (save as: <website>/career-apply.php)
 *
 * POST only, answers JSON: { success, message, errors: { field: message } }
 * Checks in order: method / post size -> honeypot -> reCAPTCHA -> IP limit -> fields
 * -> job exists and is active -> duplicate (same email + same job, 30 days) -> resume
 * -> save file -> INSERT -> email HR (a failed email is only logged).
 */

ob_start();                       // anything printed by mistake must never break the JSON
ini_set('display_errors', '0');   // errors go to the log, not to the visitor

// Shows the real error text in the JSON answer. Set to false on the live server.
const CAREER_DEBUG = true;

const CAREER_MESSAGE_MAX        = 2000;
const CAREER_MAX_PER_IP_PER_HOUR = 15;
const CAREER_DUPLICATE_DAYS     = 30;

require_once __DIR__ . '/includes/database-functions.php';   // loads config/db-connect.php ($pdo)
require_once __DIR__ . '/config/resume.php';
require_once __DIR__ . '/config/recaptcha.php';
if (is_file(__DIR__ . '/config/mail.php')) {
    require_once __DIR__ . '/config/mail.php';
}

/* ---------------------------------------------------------------------
 * Helpers
 * ------------------------------------------------------------------- */

function careerRespond(int $status, bool $success, string $message, array $errors = []): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');

    echo json_encode(
        ['success' => $success, 'message' => $message, 'errors' => (object) $errors],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

function careerEsc($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Removes control characters. Single line: also collapses spaces. Multiline: keeps new lines.
function careerClean(string $value, bool $multiline = false): string
{
    $pattern = $multiline ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u';
    $clean = preg_replace($pattern, '', $value);

    if ($clean === null) {          // invalid UTF-8
        return '';
    }

    if ($multiline) {
        $clean = str_replace(["\r\n", "\r"], "\n", $clean);
    } else {
        $clean = preg_replace('/\s+/u', ' ', $clean) ?? '';
    }

    return trim($clean);
}

function careerIniBytes(string $value): int
{
    $value = trim($value);
    if ($value === '') {
        return 0;
    }

    $number = (int) $value;

    switch (strtolower(substr($value, -1))) {
        case 'g':
            $number *= 1024;
        case 'm':
            $number *= 1024;
        case 'k':
            $number *= 1024;
    }

    return $number;
}

// Asks Google if the checkbox token is real. Any problem = false (fail closed).
function careerVerifyRecaptcha(string $token, ?string $ip): bool
{
    $secret = defined('RECAPTCHA_SECRET_KEY') ? (string) RECAPTCHA_SECRET_KEY : '';

    if ($secret === '') {
        error_log('Career apply: RECAPTCHA_SECRET_KEY is empty in config/recaptcha.php');
        return false;
    }

    if ($token === '' || strlen($token) > 4096) {
        return false;
    }

    $fields = ['secret' => $secret, 'response' => $token];
    if ($ip !== null) {
        $fields['remoteip'] = $ip;
    }
    $post = http_build_query($fields);
    $url  = 'https://www.google.com/recaptcha/api/siteverify';
    $raw  = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $post,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $raw = curl_exec($ch);
        if ($raw === false) {
            error_log('Career apply: reCAPTCHA request failed: ' . curl_error($ch));
        }
        curl_close($ch);
    } else {
        $context = stream_context_create(['http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $post,
            'timeout' => 10,
        ]]);
        $raw = @file_get_contents($url, false, $context);
        if ($raw === false) {
            error_log('Career apply: reCAPTCHA request failed (file_get_contents).');
        }
    }

    if (!is_string($raw)) {
        return false;
    }

    $data = json_decode($raw, true);

    return is_array($data) && ($data['success'] ?? false) === true;
}

// Checks the uploaded resume. Returns ['error' => string|null, 'ext' => string, 'display' => string]
function careerCheckResume($file): array
{
    $result = ['error' => null, 'ext' => '', 'display' => ''];
    $maxMb  = max(1, (int) round(RESUME_MAX_SIZE / 1048576));

    if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
        $result['error'] = 'Please upload your resume.';
        return $result;
    }

    $code = (int) $file['error'];

    if ($code === UPLOAD_ERR_NO_FILE) {
        $result['error'] = 'Please upload your resume.';
        return $result;
    }
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        $result['error'] = "The resume is too large. Maximum size is {$maxMb} MB.";
        return $result;
    }
    if ($code !== UPLOAD_ERR_OK) {
        $result['error'] = 'The resume could not be uploaded. Please try again.';
        return $result;
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        $result['error'] = 'The resume could not be uploaded. Please try again.';
        return $result;
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0) {
        $result['error'] = 'The resume file is empty.';
        return $result;
    }
    if ($size > RESUME_MAX_SIZE) {
        $result['error'] = "The resume is too large. Maximum size is {$maxMb} MB.";
        return $result;
    }

    $original = (string) ($file['name'] ?? '');
    $ext      = strtolower(pathinfo($original, PATHINFO_EXTENSION));

    if (!isset(RESUME_TYPES[$ext])) {
        $result['error'] = 'Only PDF, DOC or DOCX files are accepted.';
        return $result;
    }

    // The first bytes must really belong to the claimed type
    $head = (string) @file_get_contents($tmp, false, null, 0, 1024);
    $typeError = 'The file is not a valid ' . strtoupper($ext) . ' document.';

    if ($ext === 'pdf') {
        $magicOk = strpos($head, '%PDF-') !== false;
    } elseif ($ext === 'doc') {
        $magicOk = strncmp($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1", 8) === 0;
    } else {   // docx is a zip that contains word/document.xml
        $magicOk = strncmp($head, "PK\x03\x04", 4) === 0;

        if ($magicOk && class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            $magicOk = $zip->open($tmp) === true && $zip->locateName('word/document.xml') !== false;
            if ($magicOk) {
                $zip->close();
            }
        }
    }

    if (!$magicOk) {
        $result['error'] = $typeError;
        return $result;
    }

    // Detected MIME type: finfo is not exact for Office files, so several values are accepted
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = $finfo ? strtolower((string) finfo_file($finfo, $tmp)) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowedMime = [
            'pdf'  => ['application/pdf', 'application/x-pdf'],
            'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/x-ole-storage',
                       'application/cdfv2', 'application/cdfv2-unknown', 'application/cdfv2-corrupt',
                       'application/octet-stream'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                       'application/vnd.ms-word.document.12', 'application/zip',
                       'application/x-zip-compressed', 'application/octet-stream'],
        ];

        if ($mime !== '' && !in_array($mime, $allowedMime[$ext], true)) {
            $result['error'] = $typeError;
            return $result;
        }
    }

    // Original file name for the admin list: no folders, no control characters, max 255
    $base = preg_replace('~^.*[\\\\/]~u', '', $original) ?? '';
    $base = careerClean(pathinfo($base, PATHINFO_FILENAME));
    $base = mb_substr($base, 0, 190);
    if ($base === '') {
        $base = 'resume';
    }

    $result['ext']     = $ext;
    $result['display'] = $base . '.' . $ext;

    return $result;
}

// Emails the application to HR with the resume attached. Returns false on any problem (it is only logged).
function careerNotifyHr(array $app, string $hrEmail, string $filePath): bool
{
    try {
        $autoload = __DIR__ . '/PHPMailer/PHPMailerAutoload.php';

        if (!is_file($autoload)) {
            error_log('Career apply: PHPMailer/PHPMailerAutoload.php not found.');
            return false;
        }
        require_once $autoload;

        if (!class_exists('PHPMailer')) {
            error_log('Career apply: PHPMailer class not found.');
            return false;
        }

        $mail = new PHPMailer();
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->Port       = (int) MAIL_PORT;
        $mail->SMTPSecure = MAIL_SECURE;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_PASS;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 15;
        $mail->SMTPDebug  = 0;

        if (defined('MAIL_ALLOW_SELF_SIGNED') && MAIL_ALLOW_SELF_SIGNED) {
            $mail->SMTPOptions = ['ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ]];
        }

        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($hrEmail);
        $mail->addReplyTo($app['email'], $app['name']);   // HR can answer the applicant directly
        $mail->addAttachment($filePath, $app['resume_name']);

        $mail->Subject = careerClean('Job Application: ' . $app['position'] . ' - ' . $app['name']);
        $mail->isHTML(true);

        $rows = [
            'Position' => careerEsc($app['position']),
            'Name'     => careerEsc($app['name']),
            'Email'    => careerEsc($app['email']),
            'Phone'    => careerEsc($app['phone']),
            'Resume'   => careerEsc($app['resume_name']),
            'Received' => careerEsc(date('d-m-Y H:i')),
        ];

        $html = '<h3>New job application</h3><table cellpadding="6" cellspacing="0" border="0">';
        foreach ($rows as $label => $value) {
            $html .= '<tr><td><b>' . $label . ':</b></td><td>' . $value . '</td></tr>';
        }
        $html .= '</table><p><b>Message:</b><br>' . nl2br(careerEsc($app['message'])) . '</p>';

        $mail->Body    = $html;
        $mail->AltBody = "New job application\nPosition: {$app['position']}\nName: {$app['name']}\n"
            . "Email: {$app['email']}\nPhone: {$app['phone']}\n\nMessage:\n{$app['message']}";

        if (!$mail->send()) {
            error_log('Career apply: email to HR failed: ' . $mail->ErrorInfo);
            return false;
        }

               error_log('Career apply: email to HR sent successfully to ' . $hrEmail);
        return true;
    } catch (Throwable $e) {
        error_log('Career apply: email to HR failed: ' . $e->getMessage());
        return false;
    }
}

/* ---------------------------------------------------------------------
 * 1. Method and post size
 * ------------------------------------------------------------------- */

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    careerRespond(405, false, 'Invalid request.');
}

// When the file is bigger than post_max_size, PHP empties $_POST and $_FILES
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $maxMb = max(1, (int) round(RESUME_MAX_SIZE / 1048576));
    careerRespond(413, false, "The upload is too large. Please attach a resume of up to {$maxMb} MB.");
}

$successMessage = 'Thank you! Your application has been submitted successfully.';
$ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: null;

/* ---------------------------------------------------------------------
 * 2. Honeypot: a bot filled the hidden field. Pretend it worked, save nothing.
 * ------------------------------------------------------------------- */

if (isset($_POST['hp_7k2q']) && trim((string) $_POST['hp_7k2q']) !== '') {
    careerRespond(200, true, $successMessage);
}

/* ---------------------------------------------------------------------
 * 3. reCAPTCHA
 * ------------------------------------------------------------------- */

$captchaToken = isset($_POST['g-recaptcha-response']) && is_string($_POST['g-recaptcha-response'])
    ? trim($_POST['g-recaptcha-response']) : '';

if ($captchaToken === '') {
    careerRespond(422, false, 'Please tick "I\'m not a robot".', ['captcha' => 'Please tick "I\'m not a robot".']);
}

if (!careerVerifyRecaptcha($captchaToken, $ip)) {
    careerRespond(422, false, 'reCAPTCHA verification failed. Please try again.', ['captcha' => 'reCAPTCHA verification failed. Please try again.']);
}

try {

    /* -----------------------------------------------------------------
     * 4. Too many applications from one IP
     * --------------------------------------------------------------- */

    if ($ip !== null) {
        $limitStmt = $pdo->prepare("
            SELECT COUNT(*) FROM career_applications
            WHERE ip_address = :ip AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)");
        $limitStmt->execute([':ip' => $ip]);

        if ((int) $limitStmt->fetchColumn() >= CAREER_MAX_PER_IP_PER_HOUR) {
            careerRespond(429, false, 'Too many applications from your connection. Please try again later.');
        }
    }

    /* -----------------------------------------------------------------
     * 5. Fields
     * --------------------------------------------------------------- */

    $post = function (string $key): string {
        return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
    };

    $name    = careerClean($post('name'));
    $email   = careerClean($post('email'));
    $phone   = careerClean($post('phone'));
    $message = careerClean($post('message'), true);
    $jobRaw  = trim($post('job_id'));

    $errors = [];

    if ($name === '') {
        $errors['name'] = 'Your name is required.';
    } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
        $errors['name'] = 'Name must be 2 to 150 characters.';
    }

    if ($email === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    $phoneDigits = preg_replace('/\D/', '', $phone) ?? '';
    if ($phone === '') {
        $errors['phone'] = 'Your phone number is required.';
    } elseif (!preg_match('/^[0-9+\-().\s]{7,30}$/', $phone) || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
        $errors['phone'] = 'Please enter a valid phone number (7 to 15 digits).';
    }

    if ($message === '') {
        $errors['message'] = 'Please write a short message.';
    } elseif (mb_strlen($message) > CAREER_MESSAGE_MAX) {
        $errors['message'] = 'Message must be ' . CAREER_MESSAGE_MAX . ' characters or less.';
    }

    /* -----------------------------------------------------------------
     * 6. Job exists and is active
     * --------------------------------------------------------------- */

    $job = [];

    if ($jobRaw === '' || !ctype_digit($jobRaw)) {
        $errors['job_id'] = 'Please select the position you are applying for.';
    } else {
        $job = getActiveCareerJobById((int) $jobRaw);
        if (empty($job)) {
            $errors['job_id'] = 'This position is no longer open. Please choose another one.';
        }
    }

    /* -----------------------------------------------------------------
     * 7. Duplicate: same email + same job within 30 days (deleted ones do not count)
     * --------------------------------------------------------------- */

    if (!empty($job) && !isset($errors['email'])) {
        $dupStmt = $pdo->prepare("
            SELECT COUNT(*) FROM career_applications
            WHERE job_id = :job_id AND email = :email AND is_deleted = 0
            AND created_at >= DATE_SUB(NOW(), INTERVAL " . (int) CAREER_DUPLICATE_DAYS . " DAY)");
        $dupStmt->execute([':job_id' => (int) $job['id'], ':email' => $email]);

        if ((int) $dupStmt->fetchColumn() > 0) {
            $errors['job_id'] = 'You have already applied for this position.';
        }
    }

    /* -----------------------------------------------------------------
     * 8. Resume
     * --------------------------------------------------------------- */

    $resume = careerCheckResume($_FILES['resume'] ?? null);
    if ($resume['error'] !== null) {
        $errors['resume'] = $resume['error'];
    }

    if (!empty($errors)) {
        careerRespond(422, false, 'Please correct the highlighted fields.', $errors);
    }

    /* -----------------------------------------------------------------
     * 9. Save the file (random name, outside the web root)
     * --------------------------------------------------------------- */

    if (!ensureResumeDir()) {
        error_log('Career apply: cannot create the resume folder ' . RESUME_DIR);
        careerRespond(500, false, 'We could not save your application right now. Please try again later.');
    }

    $storedName = bin2hex(random_bytes(16)) . '.' . $resume['ext'];
    $storedPath = resumeFilePath($storedName);

    if ($storedPath === null || !move_uploaded_file($_FILES['resume']['tmp_name'], $storedPath)) {
        error_log('Career apply: cannot move the resume to ' . RESUME_DIR);
        careerRespond(500, false, 'We could not save your application right now. Please try again later.');
    }

    /* -----------------------------------------------------------------
     * 10. Save the application
     * --------------------------------------------------------------- */

    try {
        $insert = $pdo->prepare("
            INSERT INTO career_applications
                (job_id, position_title, name, email, phone, message,
                 resume_path, resume_original_name, application_status, ip_address)
            VALUES
                (:job_id, :position, :name, :email, :phone, :message,
                 :resume_path, :resume_name, 'new', :ip)");

        $insert->execute([
            ':job_id'      => (int) $job['id'],
            ':position'    => $job['job_title'],
            ':name'        => $name,
            ':email'       => $email,
            ':phone'       => $phone,
            ':message'     => $message,
            ':resume_path' => $storedName,
            ':resume_name' => $resume['display'],
            ':ip'          => $ip,
        ]);
    } catch (Throwable $e) {
        @unlink($storedPath);   // no application row: do not keep the file
        throw $e;
    }

    /* -----------------------------------------------------------------
     * 11. Email HR (the application is already saved: a failure is only logged)
     * --------------------------------------------------------------- */

    $hrEmail = '';
    $careerRow = getCareerPageContent();
    $candidate = trim((string) ($careerRow['email'] ?? ''));

    if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
        $hrEmail = $candidate;
    } elseif (defined('MAIL_HR_FALLBACK') && filter_var(MAIL_HR_FALLBACK, FILTER_VALIDATE_EMAIL)) {
        $hrEmail = MAIL_HR_FALLBACK;
    }

    if ($hrEmail === '' || !defined('MAIL_HOST')) {
        error_log('Career apply: no HR email or no config/mail.php, the email was not sent.');
    } else {
        careerNotifyHr([
            'position'    => $job['job_title'],
            'name'        => $name,
            'email'       => $email,
            'phone'       => $phone,
            'message'     => $message,
            'resume_name' => $resume['display'],
        ], $hrEmail, $storedPath);
    }

    careerRespond(200, true, $successMessage);

} catch (Throwable $e) {
    error_log('Career apply failed: ' . $e->getMessage());
    careerRespond(
        500,
        false,
        'We could not save your application right now. Please try again later.'
        . (CAREER_DEBUG ? ' [' . $e->getMessage() . ']' : '')
    );
}