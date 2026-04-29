<?php
// ============================================================
// FILE    : public/api/vehicles.php
// PURPOSE : AJAX endpoint CRUD kendaraan (admin only)
//           POST action=store   → tambah kendaraan
//           POST action=update  → edit kendaraan
//           POST action=destroy → hapus kendaraan
// ============================================================

require_once dirname(dirname(__DIR__)) . '/config/config.php';
require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/BaseController.php';
require_once APP_PATH  . '/models/VehicleModel.php';
require_once APP_PATH  . '/controllers/VehicleController.php';

header('Content-Type: application/json');
Auth::requireRole('admin');

$db   = Database::getInstance();
$ctrl = new VehicleController(new VehicleModel($db));

$action = $_POST['action'] ?? '';

match ($action) {
    'store'   => $ctrl->store(),
    'update'  => $ctrl->update(),
    'destroy' => $ctrl->destroy(),
    default   => (function() {
        http_response_code(400);
        echo json_encode(['error' => 'Aksi tidak dikenal']);
    })(),
};