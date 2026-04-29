<?php
// ============================================================
// FILE    : core/Auth.php
// PURPOSE : Manajemen session login dan middleware role
// ============================================================
class Auth
{
    // ============================
    // FUNCTION : login
    // PURPOSE  : Simpan data user ke session setelah login berhasil
    // INPUT    : $user (array) - baris dari tabel users
    // OUTPUT   : void
    // ============================
    public static function login(array $user): void
    {
        $_SESSION['user'] = [
            'id'       => $user['id'],
            'username' => $user['username'],
            'nama'     => $user['nama'],
            'role'     => $user['role'],
        ];
    }

    // ============================
    // FUNCTION : logout
    // PURPOSE  : Hapus session dan redirect ke login
    // INPUT    : -
    // OUTPUT   : void (redirect)
    // ============================
    public static function logout(): void
    {
        session_unset();
        session_destroy();
        header('Location: ' . BASE_URL . '/index.php?p=login');
        exit;
    }

    // ============================
    // FUNCTION : check
    // PURPOSE  : Pastikan user sudah login, redirect ke login jika belum
    // INPUT    : -
    // OUTPUT   : void (redirect jika belum login)
    // ============================
    public static function check(): void
    {
        if (empty($_SESSION['user'])) {
            header('Location: ' . BASE_URL . '/index.php?p=login');
            exit;
        }
    }

    // ============================
    // FUNCTION : requireRole
    // PURPOSE  : Pastikan user punya role yang diizinkan
    // INPUT    : $roles (string|array) - role yang diizinkan
    // OUTPUT   : void (redirect ke dashboard jika tidak berhak)
    // ============================
    public static function requireRole(string|array $roles): void
    {
        self::check();
        $allowed = (array) $roles;
        if (!in_array(self::role(), $allowed, true)) {
            header('Location: ' . BASE_URL . '/index.php?p=dashboard');
            exit;
        }
    }

    // ============================
    // FUNCTION : user
    // PURPOSE  : Kembalikan data user session saat ini
    // INPUT    : $key (string|null) - key spesifik atau null = semua
    // OUTPUT   : mixed
    // ============================
    public static function user(?string $key = null): mixed
    {
        $user = $_SESSION['user'] ?? null;
        if ($key === null) return $user;
        return $user[$key] ?? null;
    }

    // ============================
    // FUNCTION : role
    // PURPOSE  : Shortcut ambil role user saat ini
    // OUTPUT   : string ('admin'|'petugas'|'')
    // ============================
    public static function role(): string
    {
        return self::user('role') ?? '';
    }

    // ============================
    // FUNCTION : isAdmin
    // PURPOSE  : Cek apakah user adalah admin
    // OUTPUT   : bool
    // ============================
    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    // ============================
    // FUNCTION : id
    // PURPOSE  : Shortcut ambil ID user saat ini
    // OUTPUT   : int|null
    // ============================
    public static function id(): ?int
    {
        return self::user('id') ? (int) self::user('id') : null;
    }
}