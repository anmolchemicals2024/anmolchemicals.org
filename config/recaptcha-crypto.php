<?php
/**
 * Encrypts / decrypts the reCAPTCHA secret key (libsodium).
 * The key lives in config/recaptcha-key.php, NEVER in the database.
 * Keep that file out of git and out of backups that are shared together with the database.
 */

function rc_crypto_available(): bool
{
    return function_exists('sodium_crypto_secretbox') && function_exists('random_bytes');
}

// Returns the 32-byte key, or null if the key file is missing / damaged.
// $create = true: the admin may create the key file the first time.
function rc_key(bool $create = false): ?string
{
    if (!rc_crypto_available()) {
        return null;
    }

    $file = __DIR__ . '/recaptcha-key.php';

    if (is_file($file)) {
        $stored = include $file;
        $raw = is_string($stored) ? base64_decode($stored, true) : false;

        return ($raw !== false && strlen($raw) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES) ? $raw : null;
    }

    if (!$create) {
        return null;
    }

    $raw = random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    $php = "<?php\nreturn '" . base64_encode($raw) . "';\n";

    if (@file_put_contents($file, $php, LOCK_EX) === false) {
        return null;
    }
    @chmod($file, 0600);

    return $raw;
}

function rc_encrypt(string $plain, string $key): string
{
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, $key));
}

function rc_decrypt(string $stored, string $key): ?string
{
    $raw = base64_decode($stored, true);

    if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        return null;
    }

    $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, $key);

    return $plain === false ? null : $plain;
}