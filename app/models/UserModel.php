<?php
// ============================================================
// FILE    : app/models/UserModel.php
// PURPOSE : Query database tabel users
// ============================================================
class UserModel
{
    public function __construct(private PDO $db) {}

    // ============================
    // FUNCTION : findByUsername
    // PURPOSE  : Cari user berdasarkan username untuk proses login
    // INPUT    : $username (string)
    // OUTPUT   : array|false - baris user atau false jika tidak ada
    // ============================
    public function findByUsername(string $username): array|false
    {
        $s = $this->db->prepare("SELECT * FROM users WHERE username = :u LIMIT 1");
        $s->execute([':u' => $username]);
        return $s->fetch();
    }

    // ============================
    // FUNCTION : getAll
    // PURPOSE  : Ambil semua user untuk halaman manajemen user (admin)
    // INPUT    : -
    // OUTPUT   : array
    // ============================
    public function getAll(): array
    {
        return $this->db->query("SELECT id, username, role, nama, created_at FROM users ORDER BY id")->fetchAll();
    }

    // ============================
    // FUNCTION : create
    // PURPOSE  : Tambah user baru
    // INPUT    : $data (array) - [username, password plain, role, nama]
    // OUTPUT   : bool
    // ============================
    public function create(array $data): bool
    {
        $s = $this->db->prepare(
            "INSERT INTO users (username, password, role, nama) VALUES (:u, :p, :r, :n)"
        );
        return $s->execute([
            ':u' => $data['username'],
            ':p' => password_hash($data['password'], PASSWORD_BCRYPT),
            ':r' => $data['role'],
            ':n' => $data['nama'],
        ]);
    }

    // ============================
    // FUNCTION : update
    // PURPOSE  : Update data user (password opsional)
    // INPUT    : $id (int), $data (array)
    // OUTPUT   : bool
    // ============================
    public function update(int $id, array $data): bool
    {
        if (!empty($data['password'])) {
            $s = $this->db->prepare(
                "UPDATE users SET username=:u, password=:p, role=:r, nama=:n WHERE id=:id"
            );
            return $s->execute([
                ':u'  => $data['username'],
                ':p'  => password_hash($data['password'], PASSWORD_BCRYPT),
                ':r'  => $data['role'],
                ':n'  => $data['nama'],
                ':id' => $id,
            ]);
        }
        $s = $this->db->prepare(
            "UPDATE users SET username=:u, role=:r, nama=:n WHERE id=:id"
        );
        return $s->execute([
            ':u'  => $data['username'],
            ':r'  => $data['role'],
            ':n'  => $data['nama'],
            ':id' => $id,
        ]);
    }

    // ============================
    // FUNCTION : delete
    // PURPOSE  : Hapus user (tidak bisa hapus diri sendiri)
    // INPUT    : $id (int)
    // OUTPUT   : bool
    // ============================
    public function delete(int $id): bool
    {
        $s = $this->db->prepare("DELETE FROM users WHERE id = :id");
        return $s->execute([':id' => $id]);
    }

    // ============================
    // FUNCTION : verifyPassword
    // PURPOSE  : Verifikasi password plain vs hash di database
    // INPUT    : $plain (string), $hash (string)
    // OUTPUT   : bool
    // ============================
    public function verifyPassword(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }
}