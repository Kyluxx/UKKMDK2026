<?php
// ============================================================
// FILE    : app/controllers/DashboardController.php
// PURPOSE : Tampilan utama dashboard dengan statistik
// ============================================================
class DashboardController extends BaseController
{
    public function __construct(
        private ParkingModel $parkingModel,
        private TarifModel   $tarifModel
    ) {}

    // ============================
    // FUNCTION : index
    // PURPOSE  : Render dashboard utama
    // FLOW     : 1. Ambil stats dari model
    //            2. Ambil 5 transaksi terbaru
    //            3. Ambil kapasitas & isi saat ini
    //            4. Kirim ke view
    // INPUT    : -
    // OUTPUT   : void
    // ============================
    public function index(): void
    {
        Auth::check();

        $stats      = $this->parkingModel->getStats();
        $recent     = $this->parkingModel->getHistory(5);
        $kapasitas  = $this->tarifModel->getKapasitasAll();

        // Hitung isi saat ini per jenis
        $isiMotor = $this->parkingModel->countParkedByJenis('motor');
        $isiMobil = $this->parkingModel->countParkedByJenis('mobil');

        $this->render('dashboard/index', [
            'stats'    => $stats,
            'recent'   => $recent,
            'kapasitas'=> $kapasitas,
            'isiMotor' => $isiMotor,
            'isiMobil' => $isiMobil,
            'pageTitle'=> 'Dashboard',
        ]);
    }
}