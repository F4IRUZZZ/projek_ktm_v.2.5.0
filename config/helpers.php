<?php
/**
 * Helper functions global
 */

// Base URL app
function base_url(string $path = ''): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base   = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    return $scheme . '://' . $host . $base . '/' . ltrim($path, '/');
}

// URL helper (pindah dari header.php agar tersedia global)
function url(string $r): string {
    return base_url('?r=' . $r);
}

// Redirect
function redirect(string $path): void {
    header('Location: ' . base_url($path));
    exit;
}

// Render view dengan data
function view(string $viewPath, array $data = []): void {
    extract($data);
    require __DIR__ . '/../app/views/' . $viewPath . '.php';
}

// Escape output (XSS protection)
function e(?string $str): string {
    return htmlspecialchars((string) $str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// CSRF token
function csrf_token(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify(): bool {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $token = $_POST['csrf_token'] ?? '';
    $ok    = !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    // Fix #8: regenerate token setelah verifikasi agar tidak bisa di-replay
    if ($ok) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $ok;
}

// Flash message (pesan sekali tampil)
function set_flash(string $type, string $message): void {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// Konstanta timeout sesi (30 menit)
define('SESSION_TIMEOUT', 30 * 60);

// Auth admin guard (hanya cek login, tanpa cek role)
function require_admin(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (empty($_SESSION['admin_id'])) {
        set_flash('error', 'Silakan login sebagai admin terlebih dahulu.');
        redirect('?r=admin/login');
    }
    // Session timeout: 30 menit tidak aktif
    if (!empty($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        set_flash('error', 'Sesi Anda telah berakhir. Silakan login kembali.');
        redirect('?r=admin/login');
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Middleware role-based access control.
 *
 * require_role('admin')       → boleh diakses oleh admin DAN super_admin
 * require_role('super_admin') → hanya boleh diakses oleh super_admin
 */
function require_role(string $role): void {
    require_admin(); // pastikan sudah login + session timeout

    $currentRole = $_SESSION['admin_role'] ?? '';

    $allowed = match($role) {
        'admin'       => ['admin', 'super_admin'],
        'super_admin' => ['super_admin'],
        default       => [],
    };

    if (!in_array($currentRole, $allowed, true)) {
        set_flash('error', 'Anda tidak memiliki akses ke halaman ini.');
        redirect('?r=admin/dashboard');
    }
}

// Format tanggal Indonesia
function format_tanggal(?string $datetime): string {
    if (!$datetime) return '-';
    $bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];
    $ts = strtotime($datetime);
    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y, H:i', $ts);
}

// Label status KTM
function label_status_ktm(string $s): string {
    return match($s) {
        'hilang'             => '🔍 Hilang',
        'rusak'              => '🔧 Rusak',
        'belum_tercetak'     => '📦 Belum Tercetak',
        'belum_tercetak' => '📦 Belum Tercetak',
        default              => ucfirst($s),
    };
}
