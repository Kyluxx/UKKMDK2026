<?php
// ============================================================
// FILE    : app/models/ParkingModel.php
// PURPOSE : Semua query tabel transaksi parkir
// ============================================================
class ParkingModel
{
    public function __construct(private PDO $db) {}

    // ══════════════════════════════════════════
    //  WRITE
    // ══════════════════════════════════════════

    // ============================
    // FUNCTION : insertCheckin
    // PURPOSE  : Simpan transaksi check-in baru
    // INPUT    : $cardId (string), $jenis (string)
    // OUTPUT   : int - ID transaksi baru
    // ============================
    public function insertCheckin(string $cardId, string $jenis = 'motor'): int
    {
        $s = $this->db->prepare(
            "INSERT INTO transaksi (card_id, jenis, checkin_time, status)
             VALUES (:c, :j, NOW(), 'IN')"
        );
        $s->execute([':c' => $cardId, ':j' => $jenis]);
        return (int) $this->db->lastInsertId();
    }

    // ============================
    // FUNCTION : updateCheckout
    // PURPOSE  : Isi data checkout, durasi, fee saat exit
    // INPUT    : $id (int), $duration (int menit), $fee (int rupiah)
    // OUTPUT   : bool
    // ============================
    public function updateCheckout(int $id, int $duration, int $fee): bool
    {
        $s = $this->db->prepare(
            "UPDATE transaksi
             SET status='OUT', checkout_time=NOW(), duration=:d, fee=:f
             WHERE id=:id AND status='IN'"
        );
        $s->execute([':d' => $duration, ':f' => $fee, ':id' => $id]);
        return $s->rowCount() > 0;
    }

    // ============================
    // FUNCTION : approveTransaction
    // PURPOSE  : Tandai selesai (DONE) setelah petugas buka gate
    // INPUT    : $id (int), $approvedBy (int) - user id petugas
    // OUTPUT   : bool
    // ============================
    public function approveTransaction(int $id, int $approvedBy): bool
    {
        $s = $this->db->prepare(
            "UPDATE transaksi SET status='DONE', approved_by=:ab
             WHERE id=:id AND status='OUT'"
        );
        $s->execute([':ab' => $approvedBy, ':id' => $id]);
        return $s->rowCount() > 0;
    }

    // ══════════════════════════════════════════
    //  READ
    // ══════════════════════════════════════════

    // ============================
    // FUNCTION : isCardParked
    // PURPOSE  : Cek apakah kartu sedang aktif parkir (IN)
    // INPUT    : $cardId (string)
    // OUTPUT   : bool
    // ============================
    public function isCardParked(string $cardId): bool
    {
        $s = $this->db->prepare(
            "SELECT id FROM transaksi WHERE card_id=:c AND status='IN' LIMIT 1"
        );
        $s->execute([':c' => $cardId]);
        return (bool) $s->fetch();
    }

    // ============================
    // FUNCTION : countParkedByJenis
    // PURPOSE  : Hitung kendaraan yg sedang parkir per jenis
    //            untuk validasi kapasitas sebelum check-in
    // INPUT    : $jenis (string)
    // OUTPUT   : int
    // ============================
    public function countParkedByJenis(string $jenis): int
    {
        $s = $this->db->prepare(
            "SELECT COUNT(*) FROM transaksi WHERE jenis=:j AND status='IN'"
        );
        $s->execute([':j' => $jenis]);
        return (int) $s->fetchColumn();
    }

    // ============================
    // FUNCTION : getActiveTransaction
    // PURPOSE  : Ambil transaksi aktif (IN) milik sebuah kartu
    // INPUT    : $cardId (string)
    // OUTPUT   : array|false
    // ============================
    public function getActiveTransaction(string $cardId): array|false
    {
        // UNIX_TIMESTAMP() selalu UTC-based → tidak terpengaruh timezone MySQL/PHP
        $s = $this->db->prepare(
            "SELECT *,
                    FLOOR((UNIX_TIMESTAMP() - UNIX_TIMESTAMP(checkin_time)) / 60) AS duration_live
             FROM transaksi
             WHERE card_id=:c AND status='IN'
             ORDER BY checkin_time DESC LIMIT 1"
        );
        $s->execute([':c' => $cardId]);
        return $s->fetch();
    }

    // ============================
    // FUNCTION : isCardOut
    // PURPOSE  : Cek apakah kartu sedang menunggu pembayaran (OUT)
    //            Dipakai untuk tolak scan exit ganda
    // INPUT    : $cardId (string)
    // OUTPUT   : bool
    // ============================
    public function isCardOut(string $cardId): bool
    {
        $s = $this->db->prepare(
            "SELECT id FROM transaksi WHERE card_id=:c AND status='OUT' LIMIT 1"
        );
        $s->execute([':c' => $cardId]);
        return (bool) $s->fetch();
    }

    // ============================
    // FUNCTION : getById
    // PURPOSE  : Ambil satu transaksi berdasarkan ID
    // INPUT    : $id (int)
    // OUTPUT   : array|false
    // ============================
    public function getById(int $id): array|false
    {
        $s = $this->db->prepare("SELECT * FROM transaksi WHERE id=:id LIMIT 1");
        $s->execute([':id' => $id]);
        return $s->fetch();
    }

    // ============================
    // FUNCTION : getParked
    // PURPOSE  : Ambil semua kendaraan sedang parkir (IN)
    // INPUT    : $limit (int)
    // OUTPUT   : array
    // ============================
    public function getParked(int $limit = 50): array
    {
        $s = $this->db->prepare(
            "SELECT t.*,
                    k.pemilik,
                    FLOOR((UNIX_TIMESTAMP() - UNIX_TIMESTAMP(t.checkin_time)) / 60) AS duration_live
             FROM transaksi t
             LEFT JOIN kendaraan k ON k.card_id = t.card_id
             WHERE t.status='IN'
             ORDER BY t.checkin_time DESC LIMIT :lim"
        );
        $s->bindValue(':lim', $limit, PDO::PARAM_INT);
        $s->execute();
        return $s->fetchAll();
    }

    // ============================
    // FUNCTION : getCheckout
    // PURPOSE  : Ambil kendaraan menunggu pembayaran (OUT)
    // INPUT    : $limit (int)
    // OUTPUT   : array
    // ============================
    public function getCheckout(int $limit = 50): array
    {
        $s = $this->db->prepare(
            "SELECT t.*, k.pemilik
             FROM transaksi t
             LEFT JOIN kendaraan k ON k.card_id = t.card_id
             WHERE t.status='OUT'
             ORDER BY t.checkout_time DESC LIMIT :lim"
        );
        $s->bindValue(':lim', $limit, PDO::PARAM_INT);
        $s->execute();
        return $s->fetchAll();
    }

    // ============================
    // FUNCTION : getHistory
    // PURPOSE  : Ambil riwayat transaksi selesai (DONE)
    // INPUT    : $limit (int)
    // OUTPUT   : array
    // ============================
    public function getHistory(int $limit = 100): array
    {
        $s = $this->db->prepare(
            "SELECT t.*, k.pemilik, u.nama AS approved_nama
             FROM transaksi t
             LEFT JOIN kendaraan k ON k.card_id = t.card_id
             LEFT JOIN users u ON u.id = t.approved_by
             WHERE t.status='DONE'
             ORDER BY t.checkout_time DESC LIMIT :lim"
        );
        $s->bindValue(':lim', $limit, PDO::PARAM_INT);
        $s->execute();
        return $s->fetchAll();
    }

    // ============================
    // FUNCTION : getStats
    // PURPOSE  : Statistik ringkasan untuk card dashboard
    // OUTPUT   : array [in, out, done_today, revenue_today]
    // ============================
    public function getStats(): array
    {
        $s = $this->db->query(
            "SELECT
               SUM(status='IN')                                        AS total_in,
               SUM(status='OUT')                                       AS total_out,
               SUM(status='DONE' AND DATE(checkout_time)=CURDATE())    AS done_today,
               COALESCE(SUM(CASE WHEN status='DONE'
                 AND DATE(checkout_time)=CURDATE() THEN fee END), 0)   AS revenue_today
             FROM transaksi"
        );
        $row = $s->fetch();
        return [
            'in'           => (int)   ($row['total_in']    ?? 0),
            'out'          => (int)   ($row['total_out']   ?? 0),
            'done_today'   => (int)   ($row['done_today']  ?? 0),
            'revenue_today'=> (int)   ($row['revenue_today'] ?? 0),
        ];
    }

    // ══════════════════════════════════════════
    //  HELPER
    // ══════════════════════════════════════════

    // ============================
    // FUNCTION : calculateFee
    // PURPOSE  : Hitung biaya dari durasi yang sudah dihitung server-side (SQL).
    //            Menerima $durationMinutes langsung dari TIMESTAMPDIFF agar
    //            tidak bergantung pada timezone PHP vs MySQL.
    // INPUT    : $durationMinutes (int)    - durasi dari TIMESTAMPDIFF(MINUTE,...)
    //            $tarifPerJam     (int)    - harga per jam sesuai jenis
    // OUTPUT   : array ['duration' => menit, 'fee' => rupiah]
    // ============================
    public function calculateFee(int $durationMinutes, int $tarifPerJam): array
    {
        $menit    = max(0, $durationMinutes);   // clamp, tidak boleh negatif
        $jamBulat = max(1, (int) ceil($menit / 60));
        $fee      = $jamBulat * $tarifPerJam;

        return ['duration' => $menit, 'fee' => $fee];
    }
}