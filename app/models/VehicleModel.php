<?php
// ============================================================
// FILE    : app/models/VehicleModel.php
// PURPOSE : Query database tabel kendaraan
// ============================================================
class VehicleModel
{
    public function __construct(private PDO $db) {}

    // ============================
    // FUNCTION : getAll
    // PURPOSE  : Ambil semua kendaraan terdaftar
    // INPUT    : -
    // OUTPUT   : array
    // ============================
    public function getAll(): array
    {
        return $this->db->query(
            "SELECT * FROM kendaraan ORDER BY created_at DESC"
        )->fetchAll();
    }

    // ============================
    // FUNCTION : findByCardId
    // PURPOSE  : Cari kendaraan berdasarkan card_id RFID
    // INPUT    : $cardId (string)
    // OUTPUT   : array|false
    // ============================
    public function findByCardId(string $cardId): array|false
    {
        $s = $this->db->prepare(
            "SELECT * FROM kendaraan WHERE card_id = :c LIMIT 1"
        );
        $s->execute([':c' => $cardId]);
        return $s->fetch();
    }

    // ============================
    // FUNCTION : isRegistered
    // PURPOSE  : Cek apakah card_id terdaftar
    // INPUT    : $cardId (string)
    // OUTPUT   : bool
    // ============================
    public function isRegistered(string $cardId): bool
    {
        return (bool) $this->findByCardId($cardId);
    }

    // ============================
    // FUNCTION : create
    // PURPOSE  : Tambah kendaraan baru
    // INPUT    : $data (array) - [card_id, jenis, pemilik]
    // OUTPUT   : bool
    // ============================
    public function create(array $data): bool
    {
        $s = $this->db->prepare(
            "INSERT INTO kendaraan (card_id, jenis, pemilik) VALUES (:c, :j, :p)"
        );
        return $s->execute([
            ':c' => strtoupper(trim($data['card_id'])),
            ':j' => $data['jenis'],
            ':p' => $data['pemilik'],
        ]);
    }

    // ============================
    // FUNCTION : update
    // PURPOSE  : Update data kendaraan
    // INPUT    : $id (int), $data (array)
    // OUTPUT   : bool
    // ============================
    public function update(int $id, array $data): bool
    {
        $s = $this->db->prepare(
            "UPDATE kendaraan SET card_id=:c, jenis=:j, pemilik=:p WHERE id=:id"
        );
        return $s->execute([
            ':c'  => strtoupper(trim($data['card_id'])),
            ':j'  => $data['jenis'],
            ':p'  => $data['pemilik'],
            ':id' => $id,
        ]);
    }

    // ============================
    // FUNCTION : delete
    // PURPOSE  : Hapus kendaraan dari daftar
    // INPUT    : $id (int)
    // OUTPUT   : bool
    // ============================
    public function delete(int $id): bool
    {
        $s = $this->db->prepare("DELETE FROM kendaraan WHERE id = :id");
        return $s->execute([':id' => $id]);
    }
}