<?php
ob_start();
ini_set('display_errors', '0');
require_once __DIR__ . '/includes/database-functions.php';

if (is_file(__DIR__ . '/config/recaptcha.php')) {
    require_once __DIR__ . '/config/recaptcha.php';
}

if (is_file(__DIR__ . '/config/mail.php')) {
    require_once __DIR__ . '/config/mail.php';
}

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function peJson(bool $ok, string $message, array $extra = [], int $status = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();   // remove any stray output before the JSON
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['success' => $ok, 'message' => $message], $extra));
    exit;
}

function peClean($value, int $max): string
{
    if (!is_string($value)) {
        return '';
    }
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? '';
    return mb_substr(trim($value), 0, $max);
}

// A value that goes into an email header must never contain a line break.
function peHeaderSafe(string $value): string
{
    return trim(preg_replace('/[\r\n]+/', ' ', $value) ?? '');
}

function peVerifyCaptcha(string $token): bool
{
    if ($token === '' || !defined('RECAPTCHA_SECRET_KEY') || trim((string) RECAPTCHA_SECRET_KEY) === '') {
        return false;
    }

    $post = http_build_query([
        'secret'   => RECAPTCHA_SECRET_KEY,
        'response' => $token,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
    ]);

    $raw = false;
    if (function_exists('curl_init')) {
        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $post,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
    } else {
        $raw = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, stream_context_create([
            'http' => ['method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $post, 'timeout' => 8],
        ]));
    }

    $data = is_string($raw) ? json_decode($raw, true) : null;
    return is_array($data) && !empty($data['success']);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    peJson(false, 'Invalid request.', [], 405);
}

// Honeypot: a bot filled the hidden field. Pretend it worked.
if (trim((string) ($_POST['hp_k7m2'] ?? '')) !== '') {
    peJson(true, 'Thank you. Your enquiry has been sent.');
}

$name    = peClean($_POST['name'] ?? '', 150);
$email   = peClean($_POST['email'] ?? '', 150);
$phone   = peClean($_POST['phone'] ?? '', 30);
$company = peClean($_POST['company_name'] ?? '', 255);
$message = peClean($_POST['message'] ?? '', 2000);
$rawProd = is_string($_POST['product_id'] ?? null) ? trim($_POST['product_id']) : '';

$errors = [];

if ($name === '' || mb_strlen($name) < 2) {
    $errors['name'] = 'Please enter your name.';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}
$digits = preg_replace('/\D/', '', $phone) ?? '';
if ($phone === '' || !preg_match('/^[0-9+\-().\s]{7,30}$/', $phone) || strlen($digits) < 7 || strlen($digits) > 15) {
    $errors['phone'] = 'Please enter a valid phone number (7 to 15 digits).';
}
if ($company === '') {
    $errors['company_name'] = 'Company name is required.';
}

$product = [];
if (!ctype_digit($rawProd) || $rawProd === '0') {
    $errors['product_id'] = 'Please select a product.';
} else {
    $product = getActiveProductForEnquiry((int) $rawProd);
    if (!$product) {
        $errors['product_id'] = 'This product is no longer available. Please choose another.';
    }
}

if ($errors) {
    peJson(false, 'Please correct the highlighted fields.', ['errors' => $errors], 422);
}

if (!peVerifyCaptcha(is_string($_POST['g-recaptcha-response'] ?? null) ? $_POST['g-recaptcha-response'] : '')) {
    peJson(false, 'Please confirm that you are not a robot.', ['errors' => ['captcha' => 'The security check failed. Please tick the box again.']], 422);
}

$ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
$agent = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

$productName = trim($product['product_name'] . (trim((string) $product['grade']) !== '' ? ' ' . $product['grade'] : ''));

try {
    // At most 5 enquiries per IP per hour
    if ($ip !== '') {
        $limit = $pdo->prepare("SELECT COUNT(*) FROM product_enquiries WHERE ip_address = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
        $limit->execute([$ip]);
        if ((int) $limit->fetchColumn() >= 15) {
            peJson(false, 'You have sent several enquiries recently. Please try again later.', [], 429);
        }
    }

    $pdo->prepare("
        INSERT INTO product_enquiries
            (product_id, product_name, name, email, phone, company_name, message, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ")->execute([
        (int) $product['id'], $productName, $name, $email, $phone, $company,
        $message !== '' ? $message : null, $ip !== '' ? $ip : null, $agent !== '' ? $agent : null,
    ]);
    $enquiryId = (int) $pdo->lastInsertId();

} catch (Throwable $e) {
    error_log('Product enquiry save failed: ' . $e->getMessage());
    peJson(false, 'Your enquiry could not be saved. Please try again later.', [], 500);
}

// ---------- email (the enquiry is already saved, so a mail problem never loses it) ----------
try {
    $recipients = getProductEnquiryRecipients();
    $autoload = __DIR__ . '/PHPMailer/PHPMailerAutoload.php';

    if (!$recipients) {
        error_log('Product enquiry #' . $enquiryId . ': no recipient address found.');
    } elseif (!defined('MAIL_HOST') || !is_file($autoload)) {
        error_log('Product enquiry #' . $enquiryId . ': config/mail.php or PHPMailer is missing.');
    } else {
        require_once $autoload;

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
        $mail->addReplyTo($email, peHeaderSafe($name));

        $mail->Subject = peHeaderSafe('New product enquiry: ' . $productName);
        $mail->Body    = "A new product enquiry was received.\n\n"
            . "Product: $productName\n"
            . "Name: $name\n"
            . "Email: $email\n"
            . "Phone: $phone\n"
            . "Company: $company\n\n"
            . "Message:\n" . ($message !== '' ? $message : '-') . "\n\n"
            . "Enquiry ID: $enquiryId\n";

        if ($mail->send()) {
            $pdo->prepare("UPDATE product_enquiries SET email_sent = 1 WHERE id = ?")->execute([$enquiryId]);
        } else {
            error_log('Product enquiry #' . $enquiryId . ' email failed: ' . $mail->ErrorInfo);
        }
    }
} catch (Throwable $e) {
    error_log('Product enquiry #' . $enquiryId . ' email error: ' . $e->getMessage());
}