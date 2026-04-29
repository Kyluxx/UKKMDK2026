<?php
// ============================================================
// FILE    : public/api/tarif.php
// PURPOSE : AJAX endpoint update tarif & kapasitas (admin only)
//           POST action=update_tarif     → update harga per jam
//           POST action=update_kapasitas → update max slot
// ============================================================

require_once dirname(dirname(__DIR__)) . '/config/config.php';
require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/BaseController.php';
require_once APP_PATH  . '/models/TarifModel.php';
require_once APP_PATH  . '/controllers/TarifController.php';

header('Content-Type: application/json');
Auth::requireRole('admin');

$db   = Database::getInstance();
$ctrl = new TarifController(new TarifModel($db));

$action = $_POST['action'] ?? '';

match ($action) {
    'update_tarif'     => $ctrl->updateTarif(),
    'update_kapasitas' => $ctrl->updateKapasitas(),
    default            => (function() {
        http_response_code(400);
        echo json_encode(['error' => 'Aksi tidak dikenal']);
    })(),
};