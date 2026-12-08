<?php
/**
 * Visitor counter. 
 *
 * - One visitor is counted once per day (cookie + a scrambled id that changes every day).
 * - The IP address is only used for a moment (country lookup + scrambled id) and is never stored.
 * - Stored: visitor_daily (day x country), visitor_total (one number), visitor_seen (today only).
 *
 * Needs: vendor/ (composer require maxmind-db/reader) and a DB-IP / GeoLite2 country .mmdb file.
 */

// ---------------------------------------------------------------- settings
// Any long random text. Change it once and never share it.
const VISITOR_SECRET = 'KMUFsIDTnFmyG3nMiGM6H9FNFUROf3wh7SmqJp-QV30';

// Country database file. Best kept outside the public folder (then change this path).
const VISITOR_GEO_DB = __DIR__ . '/../geo/dbip-country-lite.mmdb';

// Testing on localhost only: your own IP is 127.0.0.1, so set a real IP here (for example '8.8.8.8').
// Leave it empty on the live server.
const VISITOR_TEST_IP = '';

const VISITOR_TIMEZONE = 'Asia/Kolkata';
const VISITOR_COOKIE = 'vc_day';

// ---------------------------------------------------------------- helpers

function visitorNow(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone(VISITOR_TIMEZONE));
}

function visitorIsBot(string $userAgent): bool
{
    if ($userAgent === '') {
        return true;
    }

    return (bool) preg_match(
        '~bot|crawl|spider|slurp|bing|yandex|baidu|duckduck|facebookexternalhit|facebot|whatsapp|telegram|preview|monitor|uptime|pingdom|lighthouse|gtmetrix|headless|phantom|python|curl|wget|java/|libwww|go-http|okhttp|scrapy|httpclient|axios|node-fetch~i',
        $userAgent
    );
}

/** The visitor IP. Only REMOTE_ADDR is trusted (no proxy headers). */
function visitorClientIp(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    if (VISITOR_TEST_IP !== '' && in_array($ip, ['127.0.0.1', '::1'], true)) {
        $ip = VISITOR_TEST_IP;
    }

    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
}

/** Two-letter country code, or ZZ when it cannot be found. */
function visitorCountry(string $ip): string
{
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return 'ZZ';
    }

    $autoload = __DIR__ . '/../vendor/autoload.php';

    if (!is_file($autoload) || !is_file(VISITOR_GEO_DB)) {
        return 'ZZ';
    }

    try {
        require_once $autoload;

        $reader = new MaxMind\Db\Reader(VISITOR_GEO_DB);
        $record = $reader->get($ip);
        $reader->close();

        $code = strtoupper((string) ($record['country']['iso_code'] ?? ''));

        return preg_match('/^[A-Z]{2}$/', $code) ? $code : 'ZZ';

    } catch (Throwable $e) {
        error_log('visitorCountry: ' . $e->getMessage());
        return 'ZZ';
    }
}

/** The cookie lasts until midnight (Indian time). */
function visitorSetCookie(string $day, DateTimeImmutable $now): void
{
    if (headers_sent()) {
        return;
    }

    setcookie(VISITOR_COOKIE, $day, [
        'expires' => $now->modify('tomorrow')->getTimestamp(),
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** Deletes the scrambled ids of earlier days (runs once a day, by the first new visitor). */
function visitorCleanup(PDO $pdo, string $day): void
{
    $claim = $pdo->prepare("
        UPDATE visitor_total SET last_cleanup = ?
        WHERE id = 1 AND (last_cleanup IS NULL OR last_cleanup < ?)");
    $claim->execute([$day, $day]);

    if ($claim->rowCount() === 1) {
        $pdo->prepare("DELETE FROM visitor_seen WHERE visit_date < ?")->execute([$day]);
    }
}

// ---------------------------------------------------------------- public functions

/**
 * Counts the current visitor once per day. Returns true when a new visitor was counted.
 * Call it only from visit.php (it sets a cookie).
 */
function visitorRecord(PDO $pdo): bool
{
    $userAgent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

    if (visitorIsBot($userAgent)) {
        return false;
    }

    $now = visitorNow();
    $day = $now->format('Y-m-d');

    // already counted today in this browser
    if (($_COOKIE[VISITOR_COOKIE] ?? '') === $day) {
        return false;
    }

    $ip = visitorClientIp();

    if ($ip === '') {
        return false;
    }

    // The key changes every day, so the same person gets a different id tomorrow.
    $hash = substr(hash_hmac('sha256', $ip . '|' . $userAgent, VISITOR_SECRET . '|' . $day), 0, 16);

    $counted = false;

    $pdo->beginTransaction();

    try {
        $seen = $pdo->prepare("INSERT IGNORE INTO visitor_seen (visit_date, visitor_hash) VALUES (?, ?)");
        $seen->execute([$day, $hash]);

        // 1 = first time today, 0 = this id was already counted (cookies off or cleared)
        if ($seen->rowCount() === 1) {
            $country = visitorCountry($ip);

            $pdo->prepare("
                INSERT INTO visitor_daily (visit_date, country_code, visits) VALUES (?, ?, 1)
                ON DUPLICATE KEY UPDATE visits = visits + 1")
                ->execute([$day, $country]);

            $pdo->prepare("UPDATE visitor_total SET total_visits = total_visits + 1 WHERE id = 1")->execute();

            $counted = true;
        }

        $pdo->commit();

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    visitorSetCookie($day, $now);

    if ($counted) {
        visitorCleanup($pdo, $day);
    }

    return $counted;
}

/** The all-time total, or null when the tables are not created yet. */
function visitorTotal(?PDO $pdo): ?int
{
    if (!$pdo) {
        return null;
    }

    try {
        $value = $pdo->query("SELECT total_visits FROM visitor_total WHERE id = 1")->fetchColumn();

        return $value === false ? null : (int) $value;

    } catch (Throwable $e) {
        return null;
    }
}