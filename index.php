<?php
/**
 * Front Controller (Router sederhana)
 * Semua request masuk via file ini.
 */

declare(strict_types=1);

// Fix #4: session hardening sebelum session_start()
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

// Autoloader sederhana untuk models, controllers, dan middleware
spl_autoload_register(function (string $class): void {
    foreach (['models', 'controllers', 'middleware'] as $dir) {
        $file = __DIR__ . "/app/$dir/$class.php";
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Routing berbasis parameter ?r=...
$route = $_GET['r'] ?? 'home';

try {
    switch ($route) {
        // Public
        case 'home':
            (new HomeController())->index();
            break;

        case 'lapor':
            (new LaporanController())->form();
            break;

        case 'lapor/submit':
            (new LaporanController())->submit();
            break;

        case 'cek-status':
            (new LaporanController())->cekStatus();
            break;

        case 'ktm-sementara':
            (new LaporanController())->ktmSementara();
            break;

        // Admin
        case 'admin/login':
            (new AuthController())->loginForm();
            break;

        case 'admin/login/submit':
            (new AuthController())->login();
            break;

        case 'admin/logout':
            (new AuthController())->logout();
            break;

        case 'admin/dashboard':
            (new AdminController())->dashboard();
            break;

        case 'admin/detail':
            (new AdminController())->detail();
            break;

        case 'admin/rekap':
            (new AdminController())->rekap();
            break;

        case 'admin/export-csv':
            (new AdminController())->exportCsv();
            break;

        case 'admin/export-xlsx':
            (new AdminController())->exportXlsx();
            break;

        case 'admin/ktm-template':
            (new AdminController())->ktmTemplate();
            break;

        case 'admin/ktm-template/save':
            (new AdminController())->ktmTemplateSave();
            break;

        case 'admin/update':
            (new AdminController())->updateStatus();
            break;

        // Super Admin — Kelola Akun (Langkah 3b)
        case 'admin/kelola-akun':
            (new SuperAdminController())->index();
            break;

        case 'admin/kelola-akun/tambah':
            (new SuperAdminController())->tambah();
            break;

        case 'admin/kelola-akun/tambah/simpan':
            (new SuperAdminController())->tambahSimpan();
            break;

        case 'admin/kelola-akun/edit':
            (new SuperAdminController())->edit();
            break;

        case 'admin/kelola-akun/edit/simpan':
            (new SuperAdminController())->editSimpan();
            break;

        case 'admin/kelola-akun/reset-password':
            (new SuperAdminController())->resetPassword();
            break;

        case 'admin/kelola-akun/reset-password/simpan':
            (new SuperAdminController())->resetPasswordSimpan();
            break;

        case 'admin/kelola-akun/toggle-aktif':
            (new SuperAdminController())->toggleAktif();
            break;

        case 'admin/kelola-akun/hapus':
            (new SuperAdminController())->hapus();
            break;

        default:
            http_response_code(404);
            view('errors/404');
    }
} catch (Throwable $e) {
    // Fix #9: jangan tampilkan detail error ke user — log ke file server
    http_response_code(500);
    error_log('[KTM Error] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    echo '<h1>500 — Terjadi Kesalahan</h1><p>Silakan coba beberapa saat lagi atau hubungi administrator.</p>';
}
