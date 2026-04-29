<?php
// ============================================================
// FILE    : public/api/parking.php
// PURPOSE : AJAX endpoint — data realtime + approve gate
//           GET  ?action=data    → JSON semua data parkir
//           POST action=approve  → buka gerbang exit
// ============================================================

require_once dirname(dirname(__DIR__)) . '/config/config.php';
require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/BaseController.php';
require_once CORE_PATH . '/MQTT.php';
require_once BASE_PATH . '/vendor/phpMQTT.php';
require_once APP_PATH  . '/models/ParkingModel.php';
require_once APP_PATH  . '/models/VehicleModel.php';
require_once APP_PATH  . '/models/TarifModel.php';
require_once APP_PATH  . '/controllers/ParkingController.php';

header('Content-Type: application/json');
Auth::check();

$db           = Database::getInstance();
$parkingModel = new ParkingModel($db);
$vehicleModel = new VehicleModel($db);
$tarifModel   = new TarifModel($db);
$ctrl         = new ParkingController($parkingModel, $vehicleModel, $tarifModel);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

match ($action) {
    'data'    => $ctrl->getData(),
    'approve' => $ctrl->approveGate(),
    default   => (function() {
        http_response_code(400);
        echo json_encode(['error' => 'Aksi tidak dikenal']);
    })(),
};