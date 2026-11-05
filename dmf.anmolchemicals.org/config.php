<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'anmolchemicals_anmol');
define('DB_USER', 'anmolchemicals_anmol_dmf');
define('DB_PASS', 'Anmoldmf@123');

define('BASE_URL', 'http://dmf.anmolchemicals.org');
define('UPLOAD_DIR', __DIR__ . '/uploads/');

function db() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
    }
    return $pdo;
}

function h($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function require_admin() {
    if (empty($_SESSION['admin_id'])) {
        header('Location: index.php');
        exit;
    }
}

function clean_filename($name) {
    $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
    return trim($name, '_');
}

function get_client_ip() {
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}
