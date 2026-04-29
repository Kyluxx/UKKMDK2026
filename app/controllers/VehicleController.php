<?php
// ============================================================
// FILE    : app/controllers/VehicleController.php
// PURPOSE : CRUD kendaraan terdaftar (admin only)
// ============================================================
class VehicleController extends BaseController
{
    public function __construct(private VehicleModel $model) {}

    // ============================
    // FUNCTION : index
    // PURPOSE  : Tampilkan halaman CRUD kendaraan
    // INPUT    : -
    // OUTPUT   : void
    // ============================
    public function index(): void
    {
        Auth::requireRole('admin');
        $this->render('vehicles/index', [
            'vehicles'  => $this->model->getAll(),
            'pageTitle' => 'Manajemen Kendaraan',
        ]);
    }

    // ============================
    // FUNCTION : store
    // PURPOSE  : Tambah kendaraan baru
    // INPUT    : POST [card_id, jenis, pemilik]
    // OUTPUT   : JSON {success, message}
    // ============================
    public function store(): void
    {
        Auth::requireRole('admin');

        $data = [
            'card_id' => trim($_POST['card_id'] ?? ''),
            'jenis'   => $_POST['jenis']   ?? 'motor',
            'pemilik' => trim($_POST['pemilik'] ?? ''),
        ];

        if (!$data['card_id'] || !$data['pemilik']) {
            $this->json(['success' => false, 'message' => 'Card ID dan pemilik wajib diisi.'], 422);
        }

        try {
            $ok = $this->model->create($data);
            $this->json([
                'success' => $ok,
                'message' => $ok ? 'Kendaraan berhasil ditambahkan.' : 'Gagal menyimpan.',
            ]);
        } catch (PDOException $e) {
            $this->json(['success' => false, 'message' => 'Card ID sudah terdaftar.'], 409);
        }
    }

    // ============================
    // FUNCTION : update
    // PURPOSE  : Update data kendaraan
    // INPUT    : POST [id, card_id, jenis, pemilik]
    // OUTPUT   : JSON {success, message}
    // ============================
    public function update(): void
    {
        Auth::requireRole('admin');

        $id   = (int) ($_POST['id'] ?? 0);
        $data = [
            'card_id' => trim($_POST['card_id'] ?? ''),
            'jenis'   => $_POST['jenis']   ?? 'motor',
            'pemilik' => trim($_POST['pemilik'] ?? ''),
        ];

        try {
            $ok = $this->model->update($id, $data);
            $this->json([
                'success' => $ok,
                'message' => $ok ? 'Kendaraan berhasil diperbarui.' : 'Gagal update.',
            ]);
        } catch (PDOException $e) {
            $this->json(['success' => false, 'message' => 'Card ID sudah terdaftar.'], 409);
        }
    }

    // ============================
    // FUNCTION : destroy
    // PURPOSE  : Hapus kendaraan
    // INPUT    : POST [id]
    // OUTPUT   : JSON {success, message}
    // ============================
    public function destroy(): void
    {
        Auth::requireRole('admin');

        $id = (int) ($_POST['id'] ?? 0);
        $ok = $this->model->delete($id);
        $this->json([
            'success' => $ok,
            'message' => $ok ? 'Kendaraan dihapus.' : 'Gagal menghapus.',
        ]);
    }
}