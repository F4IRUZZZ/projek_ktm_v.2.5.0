<?php
class AuthController
{
    public function loginForm(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        if (!empty($_SESSION['admin_id'])) redirect('?r=admin/dashboard');
        view('admin/login');
    }

    public function login(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();

        if (!csrf_verify()) {
            set_flash('error', 'Token CSRF tidak valid.');
            redirect('?r=admin/login');
        }

        $nip      = trim($_POST['nip'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($nip === '' || $password === '') {
            set_flash('error', 'NIP dan password wajib diisi.');
            redirect('?r=admin/login');
        }

        if (!preg_match('/^[0-9]{18}$/', $nip)) {
            set_flash('error', 'NIP harus 18 digit numerik.');
            redirect('?r=admin/login');
        }

        $admin = (new Admin())->verifyLogin($nip, $password);
        if (!$admin) {
            set_flash('error', 'NIP atau password salah.');
            redirect('?r=admin/login');
        }

        // Fix #9: regenerate session ID setelah login berhasil (cegah session fixation)
        session_regenerate_id(true);

        $_SESSION['admin_id']   = (int) $admin['id'];
        $_SESSION['admin_nip']  = $admin['nip'];
        $_SESSION['admin_nama'] = $admin['nama'];
        $_SESSION['admin_role'] = $admin['role'] ?? 'admin';
        redirect('?r=admin/dashboard');
    }

    public function logout(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();

        $_SESSION = [];

        // Fix #5: hapus cookie PHPSESSID di browser
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 3600,
                $p['path'],
                $p['domain'],
                $p['secure'],
                $p['httponly']
            );
        }

        session_destroy();
        redirect('?r=home');
    }
}
