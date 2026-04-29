<?php
// ============================================================
// FILE    : app/controllers/ParkingController.php
// PURPOSE : Logic bisnis parkir: tampilan, approve, MQTT handler
// ============================================================
class ParkingController extends BaseController
{
    public function __construct(
        private ParkingModel $parkingModel,
        private VehicleModel $vehicleModel,
        private TarifModel   $tarifModel
    ) {}

    // ============================
    // FUNCTION : index
    // PURPOSE  : Render halaman data parkir (tab IN/OUT/DONE)
    // INPUT    : -
    // OUTPUT   : void
    // ============================
    public function index(): void
    {
        Auth::check();
        $this->render('parking/index', [
            'parkedList'   => $this->parkingModel->getParked(),
            'checkoutList' => $this->parkingModel->getCheckout(),
            'historyList'  => $this->parkingModel->getHistory(),
            'pageTitle'    => 'Data Parkir',
        ]);
    }

    // ============================
    // FUNCTION : getData
    // PURPOSE  : Kembalikan semua data parkir sebagai JSON
    //            Dipakai oleh JS auto-refresh setiap 3 detik
    // INPUT    : -
    // OUTPUT   : JSON {success, data: {parked, checkout, history, stats}}
    // ============================
    public function getData(): void
    {
        Auth::check();
        $this->json([
            'success' => true,
            'data'    => [
                'parked'   => $this->parkingModel->getParked(),
                'checkout' => $this->parkingModel->getCheckout(),
                'history'  => $this->parkingModel->getHistory(50),
                'stats'    => $this->parkingModel->getStats(),
            ],
        ]);
    }

    // ============================
    // FUNCTION : approveGate
    // PURPOSE  : Buka gerbang exit setelah pembayaran
    // FLOW     : 1. Validasi transaksi (harus status OUT)
    //            2. Update DB → DONE
    //            3. Publish MQTT servo OPEN + LCD goodbye
    //            4. Return JSON
    // INPUT    : POST [id]
    // OUTPUT   : JSON {success, message}
    // ============================
    public function approveGate(): void
    {
        Auth::check();

        $id          = (int) ($_POST['id'] ?? 0);
        $transaction = $this->parkingModel->getById($id);

        if (!$transaction) {
            $this->json(['success' => false, 'message' => 'Transaksi tidak ditemukan.'], 404);
        }

        if ($transaction['status'] !== 'OUT') {
            $this->json(['success' => false, 'message' => "Status bukan OUT ({$transaction['status']})."], 422);
        }

        // Update DB
        $ok = $this->parkingModel->approveTransaction($id, Auth::id());
        if (!$ok) {
            $this->json(['success' => false, 'message' => 'Gagal update database.'], 500);
        }

        // Publish MQTT
        MQTT::publish(TOPIC_EXIT_SERVO, 'OPEN');
        MQTT::publish(TOPIC_LCD, "Terima Kasih\nSelamat Jalan");

        $this->json([
            'success' => true,
            'message' => "Gate dibuka — kartu {$transaction['card_id']}",
        ]);
    }

    // ============================
    // FUNCTION : printStruk
    // PURPOSE  : Render halaman cetak struk parkir
    // INPUT    : GET [id]
    // OUTPUT   : HTML print-ready
    // ============================
    public function printStruk(): void
    {
        Auth::check();

        $id          = (int) ($_GET['id'] ?? 0);
        $transaction = $this->parkingModel->getById($id);

        if (!$transaction) {
            die('<p>Transaksi tidak ditemukan.</p>');
        }

        $vehicle = $this->vehicleModel->findByCardId($transaction['card_id']);
        $this->render('parking/struk', [
            'trx'     => $transaction,
            'vehicle' => $vehicle,
        ], 'print');
    }

    // ══════════════════════════════════════════
    //  MQTT HANDLERS — dipanggil dari listener.php
    // ══════════════════════════════════════════

    // ============================
    // FUNCTION : handleCheckin
    // PURPOSE  : Proses event Check-In dari MQTT listener
    // FLOW     : 1. Cek kendaraan terdaftar
    //            2. Cek kapasitas
    //            3. Cek duplikat (sudah parkir)
    //            4. Insert transaksi
    //            5. Publish servo + LCD
    // INPUT    : $cardId (string)
    // OUTPUT   : void
    // ============================
    public function handleCheckin(string $cardId): void
    {
        // 1. Cek registrasi
        $vehicle = $this->vehicleModel->findByCardId($cardId);
        if (!$vehicle) {
            $this->cliLog("TOLAK [$cardId]: Kendaraan tidak terdaftar.");
            MQTT::publish(TOPIC_LCD, "Kartu Tidak\nTerdaftar!");
            return;
        }

        $jenis = $vehicle['jenis'];

        // 2. Cek kapasitas
        $maxKap  = $this->tarifModel->getMaxKapasitas($jenis);
        $isiKap  = $this->parkingModel->countParkedByJenis($jenis);
        if ($isiKap >= $maxKap) {
            $this->cliLog("TOLAK [$cardId]: Kapasitas $jenis penuh ($isiKap/$maxKap).");
            MQTT::publish(TOPIC_LCD, "Parkir Penuh!\n$jenis tidak bisa masuk");
            return;
        }

        // 3. Cek duplikat
        if ($this->parkingModel->isCardParked($cardId)) {
            $this->cliLog("TOLAK [$cardId]: Sudah parkir.");
            MQTT::publish(TOPIC_LCD, "Kendaraan\nSudah Parkir!");
            return;
        }

        // 4. Insert
        $id = $this->parkingModel->insertCheckin($cardId, $jenis);
        $this->cliLog("CHECK-IN [$cardId] $jenis — Transaksi #$id");

        // 5. Aksi
        MQTT::publish(TOPIC_ENTRY_SERVO, 'OPEN');
        MQTT::publish(TOPIC_LCD, "Selamat Datang\nSilakan Masuk");
    }

    // ============================
    // FUNCTION : handleCheckout
    // PURPOSE  : Proses event Check-Out dari MQTT listener
    // FLOW     : 1. Cari transaksi aktif
    //            2. Hitung biaya sesuai tarif jenis
    //            3. Update DB → OUT
    //            4. Publish info biaya ke LCD
    // INPUT    : $cardId (string)
    // OUTPUT   : void
    // ============================
    public function handleCheckout(string $cardId): void
    {
        // Guard: tolak jika kartu sudah berstatus OUT (scan ganda / race condition)
        if ($this->parkingModel->isCardOut($cardId)) {
            $this->cliLog("TOLAK [$cardId]: Sudah menunggu pembayaran (OUT), scan diabaikan.");
            MQTT::publish(TOPIC_LCD, "Menunggu\nPembayaran");
            return;
        }

        // 1. Cari transaksi aktif (IN)
        $trx = $this->parkingModel->getActiveTransaction($cardId);
        if (!$trx) {
            $this->cliLog("TOLAK [$cardId]: Tidak sedang parkir.");
            MQTT::publish(TOPIC_LCD, "Kartu Tidak\nDitemukan!");
            return;
        }

        // 2. Hitung fee — duration_live dari UNIX_TIMESTAMP (timezone-proof)
        $tarifPerJam = $this->tarifModel->getHarga($trx['jenis']);
        $feeData     = $this->parkingModel->calculateFee((int) $trx['duration_live'], $tarifPerJam);
        $duration    = $feeData['duration'];   // sudah max(0,...) di model
        $fee         = $feeData['fee'];
        $jam         = intdiv($duration, 60);
        $menit       = $duration % 60;

        // 3. Update DB dengan WHERE status='IN' — atomic, cegah race condition
        $ok = $this->parkingModel->updateCheckout($trx['id'], $duration, $fee);
        if (!$ok) {
            // rowCount=0 → record sudah di-update proses lain (double-scan race)
            $this->cliLog("SKIP [$cardId]: Update 0 rows — kemungkinan race condition.");
            return;
        }

        $this->cliLog("CHECK-OUT [$cardId] {$trx['jenis']} — {$jam}j {$menit}m — Rp$fee");

        // 4. Tampilkan info biaya di LCD
        $lcd = "Durasi: {$jam}j {$menit}m\nBayar: Rp" . number_format($fee, 0, ',', '.');
        MQTT::publish(TOPIC_LCD, $lcd);
    }

    // ─────────────────────────────────────────
    private function cliLog(string $msg, string $level = 'INFO'): void
    {
        if (php_sapi_name() === 'cli') {
            echo '[' . date('H:i:s') . "] [CTRL/$level] $msg" . PHP_EOL;
        }
    }
}