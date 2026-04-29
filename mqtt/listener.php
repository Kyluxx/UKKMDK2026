#!/usr/bin/env php
<?php
// ============================================================
// FILE    : mqtt/listener.php
// PURPOSE : Daemon CLI — subscribe RFID topic, proses event
//           lewat ParkingController (tidak ada SQL langsung).
//
// JALANKAN : php mqtt/listener.php
// ============================================================

error_reporting(E_ERROR | E_WARNING | E_PARSE);

// ── Bootstrap ────────────────────────────────────────────────
$base = dirname(__DIR__);
require_once $base . '/config/config.php';
require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/BaseController.php';
require_once CORE_PATH . '/MQTT.php';
require_once BASE_PATH . '/vendor/phpMQTT.php';
require_once APP_PATH  . '/models/UserModel.php';
require_once APP_PATH  . '/models/VehicleModel.php';
require_once APP_PATH  . '/models/TarifModel.php';
require_once APP_PATH  . '/models/ParkingModel.php';
require_once APP_PATH  . '/controllers/ParkingController.php';

// ── Instansiasi MVC ──────────────────────────────────────────
$db           = Database::getInstance();
$parkingModel = new ParkingModel($db);
$vehicleModel = new VehicleModel($db);
$tarifModel   = new TarifModel($db);
$ctrl         = new ParkingController($parkingModel, $vehicleModel, $tarifModel);

// ── Log helper ────────────────────────────────────────────────
function sysLogs(string $msg, string $lvl = 'SYS'): void {
    echo '[' . date('H:i:s') . "] [$lvl] $msg" . PHP_EOL;
}

// ── Connect + Subscribe ───────────────────────────────────────
function mqttConnect(): ?phpMQTT {
    $clientId = 'SmartParking_Listener_' . rand(1000, 9999);
    $mqtt     = MQTT::createSubscriber($clientId);
    if (!$mqtt) return null;
    $mqtt->subscribe([TOPIC_ENTRY_RFID => 0, TOPIC_EXIT_RFID => 0]);
    sysLogs('Subscribe: ' . TOPIC_ENTRY_RFID . ' | ' . TOPIC_EXIT_RFID);
    return $mqtt;
}

// ── Debounce map: cegah proses duplikat dalam 2 detik ────────
// key = "topic:cardId", value = unix timestamp terakhir diproses
$debounce = [];
$DEBOUNCE_SEC = 2;

// ── Message callback ──────────────────────────────────────────
$onMessage = function (string $topic, string $message) use ($ctrl, &$debounce, $DEBOUNCE_SEC): void {
    $cardId = strtoupper(trim($message));
    if (empty($cardId)) { sysLogs('Pesan kosong, skip.', 'WARN'); return; }

    // Debounce: abaikan jika topic+card sama dalam 2 detik terakhir
    $key = $topic . ':' . $cardId;
    $now = microtime(true);
    if (isset($debounce[$key]) && ($now - $debounce[$key]) < $DEBOUNCE_SEC) {
        sysLogs("DEBOUNCE [$topic] $cardId — abaikan duplikat dalam {$DEBOUNCE_SEC}s", 'WARN');
        return;
    }
    $debounce[$key] = $now;

    // Bersihkan entry lama (>10 detik) agar tidak memory leak
    foreach ($debounce as $k => $t) {
        if ($now - $t > 10) unset($debounce[$k]);
    }

    sysLogs("RECV [$topic] => $cardId");

    if ($topic === TOPIC_ENTRY_RFID) {
        $ctrl->handleCheckin($cardId);
    } elseif ($topic === TOPIC_EXIT_RFID) {
        $ctrl->handleCheckout($cardId);
    }
};

// ══════════════════════════════════════════
//  MAIN LOOP + AUTO RECONNECT
// ══════════════════════════════════════════
sysLogs('=== Smart Parking Pro — MQTT Listener ===');
sysLogs('Broker  : ' . MQTT_HOST . ':' . MQTT_PORT);
sysLogs('Name    : ' . PARKING_NAME);
sysLogs('Tekan Ctrl+C untuk berhenti.');
echo str_repeat('─', 55) . PHP_EOL;

$mqtt = null;
$wait = 5;

while (true) {
    if ($mqtt === null || !$mqtt->isAlive()) {
        if ($mqtt !== null) {
            sysLogs("Koneksi putus. Reconnect dalam {$wait}s...", 'WARN');
            sleep($wait);
        }
        $mqtt = mqttConnect();
        if (!$mqtt) { sysLogs("Gagal konek, retry {$wait}s...", 'WARN'); sleep($wait); continue; }
    }

    if (!$mqtt->proc($onMessage)) {
        sysLogs('proc() gagal, koneksi terputus.', 'WARN');
        $mqtt = null;
        continue;
    }

    usleep(50_000); // 50ms yield
}