<?php
// ============================================================
// FILE    : app/models/TarifModel.php
// PURPOSE : Query tabel tarif dan kapasitas parkir
// ============================================================
class TarifModel
{
    public function __construct(private PDO $db) {}

    // ─────────────────────────────────────────────────────────
    //  TARIF
    // ─────────────────────────────────────────────────────────

    // ============================
    // FUNCTION : getAll
    // PURPOSE  : Ambil semua baris tarif (motor & mobil)
    // OUTPUT   : array
    // ============================
    public function getAll(): array
    {
        return $this->db->query("SELECT * FROM tarif ORDER BY jenis")->fetchAll();
    }

    // ============================
    // FUNCTION : getByJenis
    // PURPOSE  : Ambil tarif berdasarkan jenis kendaraan
    // INPUT    : $jenis (string) - 'motor' | 'mobil'
    // OUTPUT   : array|false
    // ============================
    public function getByJenis(string $jenis): array|false
    {
        $s = $this->db->prepare("SELECT * FROM tarif WHERE jenis = :j LIMIT 1");
        $s->execute([':j' => $jenis]);
        return $s->fetch();
    }

    // ============================
    // FUNCTION : getHarga
    // PURPOSE  : Ambil nilai harga_per_jam untuk jenis tertentu
    // INPUT    : $jenis (string)
    // OUTPUT   : int - harga per jam (default 2000 jika tidak ditemukan)
    // ============================
    public function getHarga(string $jenis): int
    {
        $row = $this->getByJenis($jenis);
        return $row ? (int) $row['harga_per_jam'] : 2000;
    }

    // ============================
    // FUNCTION : update
    // PURPOSE  : Perbarui harga tarif per jenis
    // INPUT    : $jenis (string), $harga (int)
    // OUTPUT   : bool
    // ============================
    public function update(string $jenis, int $harga): bool
    {
        $s = $this->db->prepare(
            "UPDATE tarif SET harga_per_jam = :h WHERE jenis = :j"
        );
        return $s->execute([':h' => $harga, ':j' => $jenis]);
    }

    // ─────────────────────────────────────────────────────────
    //  KAPASITAS
    // ─────────────────────────────────────────────────────────

    // ============================
    // FUNCTION : getKapasitasAll
    // PURPOSE  : Ambil semua baris kapasitas
    // OUTPUT   : array
    // ============================
    public function getKapasitasAll(): array
    {
        return $this->db->query("SELECT * FROM kapasitas ORDER BY jenis")->fetchAll();
    }

    // ============================
    // FUNCTION : getMaxKapasitas
    // PURPOSE  : Ambil batas max kapasitas untuk satu jenis
    // INPUT    : $jenis (string)
    // OUTPUT   : int
    // ============================
    public function getMaxKapasitas(string $jenis): int
    {
        $s = $this->db->prepare("SELECT max_kapasitas FROM kapasitas WHERE jenis = :j LIMIT 1");
        $s->execute([':j' => $jenis]);
        $row = $s->fetch();
        return $row ? (int) $row['max_kapasitas'] : 999;
    }

    // ============================
    // FUNCTION : updateKapasitas
    // PURPOSE  : Perbarui max kapasitas per jenis
    // INPUT    : $jenis (string), $max (int)
    // OUTPUT   : bool
    // ============================
    public function updateKapasitas(string $jenis, int $max): bool
    {
        $s = $this->db->prepare(
            "UPDATE kapasitas SET max_kapasitas = :m WHERE jenis = :j"
        );
        return $s->execute([':m' => $max, ':j' => $jenis]);
    }
}