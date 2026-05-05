<?php
// ============================================================
//  config.php — Blood Donation Management System
//  Place this file in: C:\xampp\htdocs\bdms\config.php
// ============================================================

// ── Database Settings ────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'blood_management');
define('DB_USER',    'root');
define('DB_PASS',    '');          // XAMPP default has no password
define('DB_CHARSET', 'utf8mb4');

// ── Start session safely ─────────────────────────────────────
function start_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}
start_session(); // auto-start on every page that includes config.php

// ── Database connection (PDO singleton) ──────────────────────
function pdo() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;color:red;padding:20px;">
                <h2>Database Connection Failed</h2>
                <p>' . $e->getMessage() . '</p>
                <p>Make sure MySQL is running in XAMPP and the <b>blood_management</b> database is imported.</p>
            </div>');
        }
    }
    return $pdo;
}

// ── CSRF helpers ─────────────────────────────────────────────
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function csrf_verify() {
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        die('Security check failed. Please go back and try again.');
    }
}

// ── XSS helper ───────────────────────────────────────────────
function h($s) {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
