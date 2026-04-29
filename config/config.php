<?php
// ============================================================
// FILE    : config/config.php
// PURPOSE : Konfigurasi global — DB, MQTT, path, session
// ============================================================

// ── Session (aktifkan sebelum apapun) ────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Database ─────────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_NAME',    'multilevel-parking');
define('DB_CHARSET', 'utf8mb4');

// ── MQTT ─────────────────────────────────────────────────────
define('MQTT_HOST', '203.175.11.241');
define('MQTT_PORT', 1883);

// ── Identitas (harus sama dengan NAMA di firmware ESP32) ─────
define('PARKING_NAME', 'rizkyp');

// ── MQTT Topics ───────────────────────────────────────────────
define('TOPIC_ENTRY_RFID',  'parking/' . PARKING_NAME . '/entry/rfid');
define('TOPIC_EXIT_RFID',   'parking/' . PARKING_NAME . '/exit/rfid');
define('TOPIC_ENTRY_SERVO', 'parking/' . PARKING_NAME . '/entry/servo');
define('TOPIC_EXIT_SERVO',  'parking/' . PARKING_NAME . '/exit/servo');
define('TOPIC_LCD',         'parking/' . PARKING_NAME . '/lcd');

// ── Path ─────────────────────────────────────────────────────
define('BASE_PATH',   dirname(__DIR__));
define('APP_PATH',    BASE_PATH . '/app');
define('CORE_PATH',   BASE_PATH . '/core');
define('PUBLIC_PATH', BASE_PATH . '/public');

// ── App URL (sesuaikan dengan lokasi project di htdocs) ───────
define('BASE_URL', '/multilevel-parking/public');

// ── Error reporting (nonaktifkan di production) ───────────────
error_reporting(E_ALL);
ini_set('display_errors', 1);