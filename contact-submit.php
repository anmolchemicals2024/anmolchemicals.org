<?php
/**
 * Contact enquiry handler  (save as: <website>/contact-submit.php)
 *
 * POST only, answers JSON: { success, message, errors: { field: message } }
 * Checks in order: method / post size -> honeypot -> reCAPTCHA -> IP limit -> fields
 * -> dropdown option is one of the current options -> repeat of the same enquiry
 * -> save -> email the notification addresses (a failed email is only logged).
 */

ob_start();                       // anything printed by mistake must never break the JSON
ini_set('display_errors', '0');   // errors go to the log, not to the visitor

// Shows the email status in the thank-you message. Set to false on the live server.
const CONTACT_DEBUG = true;

const CONTACT_MESSAGE_MAX         = 2000;
const CONTACT_MAX_PER_IP_PER_HOUR = 10;
const CONTACT_REPEAT_MINUTES      = 10;   // the same enquiry sent again within this time is not saved twice

require_once __DIR__ . '/includes/database-functions.php';   // loads config/db-connect.php ($pdo)
require_once __DIR__ . '/config/recaptcha.php';
if (is_file(__DIR__ . '/config/mail.php')) {
    require_once __DIR__ . '/config/mail.php';
}

/* ---------------------------------------------------------------------
 * Helpers
 * ------------------------------------------------------------------- */

function contactRespond(int $status, bool $success, string $message, array $errors = []): void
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

function contactEsc($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Removes control characters. Single line: also collapses spaces. Multiline: keeps new lines.
function contactClean(string $value, bool $multiline = false): string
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

// Asks Google if the checkbox token is real. Any problem = false (fail closed).
function contactVerifyRecaptcha(string $token, ?string $ip): bool
{
    $secret = defined('RECAPTCHA_SECRET_KEY') ? (string) RECAPTCHA_SECRET_KEY : '';

    if ($secret === '') {
        error_log('Contact enquiry: RECAPTCHA_SECRET_KEY is empty in config/recaptcha.php');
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
            error_log('Contact enquiry: reCAPTCHA request failed: ' . curl_error($ch));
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
            error_log('Contact enquiry: reCAPTCHA request failed (file_get_contents).');
        }
    }

    if (!is_string($raw)) {
        return false;
    }

    $data = json_decode($raw, true);

    return is_array($data) && ($data['success'] ?? false) === true;
}

// Emails the enquiry to the notification addresses. Returns false on any problem (it is only logged).
function contactNotify(array $enquiry, array $recipients): bool
{
    try {
        $autoload = __DIR__ . '/PHPMailer/PHPMailerAutoload.php';

        if (!is_file($autoload)) {
            error_log('Contact enquiry: PHPMailer/PHPMailerAutoload.php not found.');
            return false;
        }
        require_once $autoload;

        if (!class_exists('PHPMailer')) {
            error_log('Contact enquiry: PHPMailer class not found.');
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
       $mail->SMTPAuth   = true;
        $mail->SMTPSecure = MAIL_SECURE;   // 'ssl' for 465, 'tls' for 587
        $mail->SMTPDebug  = 0;            

        if (defined('MAIL_ALLOW_SELF_SIGNED') && MAIL_ALLOW_SELF_SIGNED) {
            $mail->SMTPOptions = ['ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ]];
        }

        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        foreach ($recipients as $address) {
            $mail->addAddress($address);
        }
        $mail->addReplyTo($enquiry['email'], $enquiry['name']);   // the team can answer the visitor directly

        $mail->Subject = contactClean('New Enquiry: ' . $enquiry['company_name'] . ' - ' . $enquiry['name']);
        $mail->isHTML(true);

        $type = $enquiry['enquiry_type'] !== '' ? $enquiry['enquiry_type'] : '-';
        $text = $enquiry['message'] !== '' ? $enquiry['message'] : '-';

        $rows = [
            'Name'          => contactEsc($enquiry['name']),
            'Email'         => contactEsc($enquiry['email']),
            'Phone'         => contactEsc($enquiry['phone']),
            'Company'       => contactEsc($enquiry['company_name']),
            'Enquiry type'  => contactEsc($type),
            'Received'      => contactEsc(date('d-m-Y H:i')),
        ];

        $html = '<h3>New enquiry from the website</h3><table cellpadding="6" cellspacing="0" border="0">';
        foreach ($rows as $label => $value) {
            $html .= '<tr><td><b>' . $label . ':</b></td><td>' . $value . '</td></tr>';
        }
        $html .= '</table><p><b>Requirement:</b><br>' . nl2br(contactEsc($text)) . '</p>';

        $mail->Body    = $html;
        $mail->AltBody = "New enquiry from the website\nName: {$enquiry['name']}\nEmail: {$enquiry['email']}\n"
            . "Phone: {$enquiry['phone']}\nCompany: {$enquiry['company_name']}\nEnquiry type: {$type}\n\nRequirement:\n{$text}";

        if (!$mail->send()) {
            error_log('Contact enquiry: email failed: ' . $mail->ErrorInfo);
            return false;
        }

        error_log('Contact enquiry: email sent successfully to ' . implode(', ', $recipients));
        return true;
    } catch (Throwable $e) {
        error_log('Contact enquiry: email failed: ' . $e->getMessage());
        return false;
    }
}

/* ---------------------------------------------------------------------
 * 1. Method and post size
 * ------------------------------------------------------------------- */

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    contactRespond(405, false, 'Invalid request.');
}

if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    contactRespond(413, false, 'The message is too large. Please shorten it and try again.');
}

$successMessage = 'Thank you! Your enquiry has been sent. We will get back to you soon.';
$ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: null;

/* ---------------------------------------------------------------------
 * 2. Honeypot: a bot filled the hidden field. Pretend it worked, save nothing.
 * ------------------------------------------------------------------- */

if (isset($_POST['hp_c3x9']) && trim((string) $_POST['hp_c3x9']) !== '') {
    contactRespond(200, true, $successMessage);
}

/* ---------------------------------------------------------------------
 * 3. reCAPTCHA
 * ------------------------------------------------------------------- */

$captchaToken = isset($_POST['g-recaptcha-response']) && is_string($_POST['g-recaptcha-response'])
    ? trim($_POST['g-recaptcha-response']) : '';

if ($captchaToken === '') {
    contactRespond(422, false, 'Please tick "I\'m not a robot".', ['captcha' => 'Please tick "I\'m not a robot".']);
}

if (!contactVerifyRecaptcha($captchaToken, $ip)) {
    contactRespond(422, false, 'reCAPTCHA verification failed. Please try again.', ['captcha' => 'reCAPTCHA verification failed. Please try again.']);
}

try {

    /* -----------------------------------------------------------------
     * 4. Too many enquiries from one IP (deleted ones still count)
     * --------------------------------------------------------------- */

    if ($ip !== null) {
        $limitStmt = $pdo->prepare("
            SELECT COUNT(*) FROM contact_enquiries
            WHERE ip_address = :ip AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)");
        $limitStmt->execute([':ip' => $ip]);

        if ((int) $limitStmt->fetchColumn() >= CONTACT_MAX_PER_IP_PER_HOUR) {
            contactRespond(429, false, 'Too many enquiries from your connection. Please try again later.');
        }
    }

    /* -----------------------------------------------------------------
     * 5. Fields
     * --------------------------------------------------------------- */

    $post = function (string $key): string {
        return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
    };

    $name        = contactClean($post('name'));
    $email       = contactClean($post('email'));
    $phone       = contactClean($post('phone'));
    $companyName = contactClean($post('company_name'));
    $enquiryType = contactClean($post('enquiry_type'));
    $message     = contactClean($post('message'), true);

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

    if ($companyName === '') {
        $errors['company_name'] = 'Company name is required.';
    } elseif (mb_strlen($companyName) > 255) {
        $errors['company_name'] = 'Company name must be 255 characters or less.';
    }

    if (mb_strlen($message) > CONTACT_MESSAGE_MAX) {
        $errors['message'] = 'Message must be ' . CONTACT_MESSAGE_MAX . ' characters or less.';
    }

    /* -----------------------------------------------------------------
     * 6. The dropdown option must be one of the current options
     * --------------------------------------------------------------- */

    $contentRow = getContactPageContent();
    $types      = getContactEnquiryTypes($contentRow);

    if (empty($types)) {
        $enquiryType = '';   // no dropdown on the page: nothing to save
    } elseif ($enquiryType !== '' && !in_array($enquiryType, $types, true)) {
        $errors['enquiry_type'] = 'Please choose one of the listed options.';
    }

    if (!empty($errors)) {
        contactRespond(422, false, 'Please correct the highlighted fields.', $errors);
    }

    /* -----------------------------------------------------------------
     * 7. The same enquiry sent again (double click, refresh): do not save or email it twice
     * --------------------------------------------------------------- */

    $repeatStmt = $pdo->prepare("
        SELECT COUNT(*) FROM contact_enquiries
        WHERE email = :email
        AND company_name = :company_name
        AND IFNULL(message, '') = :message
        AND created_at >= DATE_SUB(NOW(), INTERVAL " . (int) CONTACT_REPEAT_MINUTES . " MINUTE)");
    $repeatStmt->execute([
        ':email'        => $email,
        ':company_name' => $companyName,
        ':message'      => $message,
    ]);

    if ((int) $repeatStmt->fetchColumn() > 0) {
        contactRespond(200, true, $successMessage);
    }

    /* -----------------------------------------------------------------
     * 8. Save the enquiry
     * --------------------------------------------------------------- */

    $insert = $pdo->prepare("
        INSERT INTO contact_enquiries
            (name, email, phone, company_name, enquiry_type, message, enquiry_status, ip_address)
        VALUES
            (:name, :email, :phone, :company_name, :enquiry_type, :message, 'new', :ip)");

    $insert->execute([
        ':name'         => $name,
        ':email'        => $email,
        ':phone'        => $phone,
        ':company_name' => $companyName,
        ':enquiry_type' => $enquiryType !== '' ? $enquiryType : null,
        ':message'      => $message !== '' ? $message : null,
        ':ip'           => $ip,
    ]);

    /* -----------------------------------------------------------------
     * 9. Email the notification addresses (the enquiry is already saved: a failure is only logged)
     * --------------------------------------------------------------- */

    $mailSent   = false;
    $recipients = getContactNotificationEmails($contentRow);

    if (empty($recipients) || !defined('MAIL_HOST')) {
        error_log('Contact enquiry: no notification address or no config/mail.php, the email was not sent.');
    } else {
        $mailSent = contactNotify([
            'name'         => $name,
            'email'        => $email,
            'phone'        => $phone,
            'company_name' => $companyName,
            'enquiry_type' => $enquiryType,
            'message'      => $message,
        ], $recipients);
    }

    contactRespond(
    200,
    true,
    $successMessage
);

    // contactRespond(
    //     200,
    //     true,
    //     $successMessage . (CONTACT_DEBUG
    //         ? ($mailSent
    //             ? ' [DEBUG: email sent to ' . implode(', ', $recipients) . ']'
    //             : ' [DEBUG: email NOT sent' . (!empty($recipients) ? ' to ' . implode(', ', $recipients) : ', no notification address') . ', see error.log]')
    //         : '')
    // );

} catch (Throwable $e) {
    error_log('Contact enquiry failed: ' . $e->getMessage());
    contactRespond(
        500,
        false,
        'We could not send your enquiry right now. Please try again later.'
        . (CONTACT_DEBUG ? ' [' . $e->getMessage() . ']' : '')
    );
}