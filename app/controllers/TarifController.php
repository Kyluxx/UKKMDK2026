<?php
// ============================================================
// FILE    : app/controllers/TarifController.php
// PURPOSE : CRUD tarif parkir dan kapasitas (admin only)
// ============================================================
class TarifController extends BaseController
{
    public function __construct(private TarifModel $model) {}

    // ============================
    // FUNCTION : index
    // PURPOSE  : Tampilkan halaman manajemen tarif & kapasitas
    // INPUT    : -
    // OUTPUT   : void
    // ============================
    public function index(): void
    {
        Auth::requireRole('admin');
        $this->render('tarif/index', [
            'tarif'     => $this->model->getAll(),
            'kapasitas' => $this->model->getKapasitasAll(),
            'pageTitle' => 'Tarif & Kapasitas',
        ]);
    }

    // ============================
    // FUNCTION : updateTarif
    // PURPOSE  : Perbarui harga tarif per jenis kendaraan
    // INPUT    : POST [jenis, harga_per_jam]
    // OUTPUT   : JSON {success, message}
    // ============================
    public function updateTarif(): void
    {
        Auth::requireRole('admin');

        $jenis = $_POST['jenis']        ?? '';
        $harga = (int) ($_POST['harga'] ?? 0);

        if (!in_array($jenis, ['motor', 'mobil']) || $harga <= 0) {
            $this->json(['success' => false, 'message' => 'Input tidak valid.'], 422);
        }

        $ok = $this->model->update($jenis, $harga);
        $this->json([
            'success' => $ok,
            'message' => $ok ? "Tarif $jenis diperbarui: Rp " . number_format($harga, 0, ',', '.') . '/jam'
                             : 'Gagal update tarif.',
        ]);
    }

    // ============================
    // FUNCTION : updateKapasitas
    // PURPOSE  : Perbarui kapasitas maksimum per jenis kendaraan
    // INPUT    : POST [jenis, max_kapasitas]
    // OUTPUT   : JSON {success, message}
    // ============================
    public function updateKapasitas(): void
    {
        Auth::requireRole('admin');

        $jenis = $_POST['jenis'] ?? '';
        $max   = (int) ($_POST['max'] ?? 0);

        if (!in_array($jenis, ['motor', 'mobil']) || $max <= 0) {
            $this->json(['success' => false, 'message' => 'Input tidak valid.'], 422);
        }

        $ok = $this->model->updateKapasitas($jenis, $max);
        $this->json([
            'success' => $ok,
            'message' => $ok ? "Kapasitas $jenis diperbarui: $max slot" : 'Gagal update.',
        ]);
    }
}