<?php
// ============================================================
// FILE    : public/index.php
// PURPOSE : Front Controller — titik masuk tunggal semua request.
//           Bootstrap dependency, routing berdasarkan ?p= dan ?a=
// ============================================================

// ── Bootstrap ────────────────────────────────────────────────
require_once dirname(__DIR__) . '/config/config.php';
require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/BaseController.php';
require_once CORE_PATH . '/MQTT.php';
require_once BASE_PATH . '/vendor/phpMQTT.php';

// Models
require_once APP_PATH . '/models/UserModel.php';
require_once APP_PATH . '/models/VehicleModel.php';
require_once APP_PATH . '/models/TarifModel.php';
require_once APP_PATH . '/models/ParkingModel.php';

// Controllers
require_once APP_PATH . '/controllers/AuthController.php';
require_once APP_PATH . '/controllers/DashboardController.php';
require_once APP_PATH . '/controllers/ParkingController.php';
require_once APP_PATH . '/controllers/VehicleController.php';
require_once APP_PATH . '/controllers/TarifController.php';

// ── Shared instances ─────────────────────────────────────────
$db           = Database::getInstance();
$userModel    = new UserModel($db);
$vehicleModel = new VehicleModel($db);
$tarifModel   = new TarifModel($db);
$parkingModel = new ParkingModel($db);

// ── Router ───────────────────────────────────────────────────
$page   = $_GET['p'] ?? 'dashboard';
$action = $_GET['a'] ?? 'index';

switch ($page) {

    // ── AUTH ─────────────────────────────────────────────────
    case 'login':
        $ctrl = new AuthController($userModel);
        if ($action === 'submit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $ctrl->login();
        } else {
            $ctrl->showLogin();
        }
        break;

    case 'logout':
        $ctrl = new AuthController($userModel);
        $ctrl->logout();
        break;

    // ── DASHBOARD ────────────────────────────────────────────
    case 'dashboard':
        $ctrl = new DashboardController($parkingModel, $tarifModel);
        $ctrl->index();
        break;

    // ── PARKING ──────────────────────────────────────────────
    case 'parking':
        $ctrl = new ParkingController($parkingModel, $vehicleModel, $tarifModel);
        if ($action === 'struk') {
            $ctrl->printStruk();
        } else {
            $ctrl->index();
        }
        break;

    // ── VEHICLES (admin only) ────────────────────────────────
    case 'vehicles':
        $ctrl = new VehicleController($vehicleModel);
        $ctrl->index();
        break;

    // ── TARIF (admin only) ───────────────────────────────────
    case 'tarif':
        $ctrl = new TarifController($tarifModel);
        $ctrl->index();
        break;

    // ── DEFAULT → redirect ───────────────────────────────────
    default:
        header('Location: ' . BASE_URL . '/index.php?p=dashboard');
        exit;
}