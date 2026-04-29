<?php
// ============================================================
// FILE    : app/controllers/AuthController.php
// PURPOSE : Handle login, logout, dan tampilan halaman auth
// ============================================================
class AuthController extends BaseController
{
    public function __construct(private UserModel $userModel) {}

    // ============================
    // FUNCTION : showLogin
    // PURPOSE  : Tampilkan halaman login
    //            Jika sudah login, redirect ke dashboard
    // INPUT    : -
    // OUTPUT   : void
    // ============================
    public function showLogin(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->redirect(BASE_URL . '/index.php?p=dashboard');
        }
        $error = $_SESSION['login_error'] ?? null;
        unset($_SESSION['login_error']);
        $this->render('auth/login', ['error' => $error], 'auth');
    }

    // ============================
    // FUNCTION : login
    // PURPOSE  : Proses form login POST
    // FLOW     : 1. Validasi input
    //            2. Cari user di DB
    //            3. Verifikasi password
    //            4. Set session → redirect dashboard
    // INPUT    : POST [username, password]
    // OUTPUT   : void (redirect)
    // ============================
    public function login(): void
    {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password']       ?? '';

        if (!$username || !$password) {
            $_SESSION['login_error'] = 'Username dan password wajib diisi.';
            $this->redirect(BASE_URL . '/index.php?p=login');
        }

        $user = $this->userModel->findByUsername($username);

        if (!$user || !$this->userModel->verifyPassword($password, $user['password'])) {
            $_SESSION['login_error'] = 'Username atau password salah.';
            $this->redirect(BASE_URL . '/index.php?p=login');
        }

        Auth::login($user);
        $this->redirect(BASE_URL . '/index.php?p=dashboard');
    }

    // ============================
    // FUNCTION : logout
    // PURPOSE  : Hapus session dan redirect ke login
    // INPUT    : -
    // OUTPUT   : void
    // ============================
    public function logout(): void
    {
        Auth::logout();
    }
}