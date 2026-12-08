<?php
/**
 * reCAPTCHA v2 keys for the website.
 *
 * 1) The keys saved in the admin (Security > reCAPTCHA) are used when BOTH are saved and the
 *    secret can be decrypted (needs config/recaptcha-key.php, the same file as in the admin).
 * 2) Otherwise the temporary keys below are used.
 *    When the admin keys work, DELETE the two values below.
 *
 * RECAPTCHA_SITE_KEY   is public (printed in the page).
 * RECAPTCHA_SECRET_KEY is private (used only on the server).
 */

// ---- temporary fallback (remove after the migration) ----
const RC_FALLBACK_SITE_KEY   = '6LfrsTYuAAAAALlgsw4izhPLD9Gpf9ypPKfR-Qj7';
const RC_FALLBACK_SECRET_KEY = '6LfrsTYuAAAAAEyGnkPnnNNMASi6zBe3IIIPKzek';
// ---------------------------------------------------------

if (!function_exists('rc_load_keys')) {
    // Returns [site key, secret key]; ['', ''] if the admin keys cannot be used.
    function rc_load_keys(): array
    {
        global $pdo;

        try {
            require_once __DIR__ . '/recaptcha-crypto.php';

            if (!isset($pdo) || !($pdo instanceof PDO)) {
                require_once __DIR__ . '/db-connect.php';
            }

            $key = rc_key(false);

            if ($key === null || !($pdo instanceof PDO)) {
                return ['', ''];
            }

            $row = $pdo->query("SELECT site_key, secret_key_encrypted FROM recaptcha_settings WHERE id = 1 LIMIT 1")
                ->fetch(PDO::FETCH_ASSOC);

            if (!$row || trim((string) $row['site_key']) === '' || trim((string) $row['secret_key_encrypted']) === '') {
                return ['', ''];
            }

            $secret = rc_decrypt((string) $row['secret_key_encrypted'], $key);

            return ($secret !== null && $secret !== '') ? [trim($row['site_key']), $secret] : ['', ''];

        } catch (Throwable $e) {
            error_log('reCAPTCHA settings could not be loaded: ' . $e->getMessage());
            return ['', ''];
        }
    }
}

[$rcSite, $rcSecret] = rc_load_keys();

if ($rcSite === '' || $rcSecret === '') {
    $rcSite   = RC_FALLBACK_SITE_KEY;
    $rcSecret = RC_FALLBACK_SECRET_KEY;
}

if (!defined('RECAPTCHA_SITE_KEY')) {
    define('RECAPTCHA_SITE_KEY', $rcSite);
}
if (!defined('RECAPTCHA_SECRET_KEY')) {
    define('RECAPTCHA_SECRET_KEY', $rcSecret);
}

unset($rcSite, $rcSecret);