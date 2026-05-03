<?php
/**
 * SuperAdminController — Langkah 3b
 *
 * Manajemen Akun Admin oleh Super Admin.
 * Semua method dilindungi require_role('super_admin').
 *
 * Routes:
 *   ?r=admin/kelola-akun               → index()
 *   ?r=admin/kelola-akun/tambah        → tambah() / tambahSimpan()
 *   ?r=admin/kelola-akun/edit          → edit() / editSimpan()
 *   ?r=admin/kelola-akun/reset-password → resetPassword() / resetPasswordSimpan()
 *   ?r=admin/kelola-akun/toggle-aktif  → toggleAktif()
 *   ?r=admin/kelola-akun/hapus         → hapus()
 */
class SuperAdminController
{
    private Admin $adminModel;

    public function __construct()
    {
        $this->adminModel = new Admin();
    }

    // ─── Daftar Akun ─────────────────────────────────────────────────────────

    public function index(): void
    {
        require_role('super_admin');

        $akuns = $this->adminModel->findAll();

        view('admin/kelola-akun/index', [
            'pageTitle' => 'Kelola Akun Admin',
            'akuns'     => $akuns,
        ]);
    }

    // ─── Tambah Akun ─────────────────────────────────────────────────────────

    public function tambah(): void
    {
        require_role('super_admin');

        view('admin/kelola-akun/tambah', [
            'pageTitle' => 'Tambah Akun Admin',
        ]);
    }

    public function tambahSimpan(): void
    {
        require_role('super_admin');

        if (!csrf_verify()) {
            set_flash('error', 'Token CSRF tidak valid.');
            redirect('?r=admin/kelola-akun/tambah');
        }

        $nip      = trim($_POST['nip'] ?? '');
        $nama     = trim($_POST['nama'] ?? '');
        $role     = trim($_POST['role'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';

        // Validasi
        if (!preg_match('/^[0-9]{18}$/', $nip)) {
            set_flash('error', 'NIP harus tepat 18 digit numerik.');
            redirect('?r=admin/kelola-akun/tambah');
        }
        if ($nama === '' || mb_strlen($nama) > 100) {
            set_flash('error', 'Nama tidak boleh kosong dan maksimal 100 karakter.');
            redirect('?r=admin/kelola-akun/tambah');
        }
        if (!in_array($role, ['admin', 'super_admin'], true)) {
            set_flash('error', 'Role tidak valid.');
            redirect('?r=admin/kelola-akun/tambah');
        }
        if (mb_strlen($password) < 8) {
            set_flash('error', 'Password minimal 8 karakter.');
            redirect('?r=admin/kelola-akun/tambah');
        }
        if ($password !== $confirm) {
            set_flash('error', 'Konfirmasi password tidak cocok.');
            redirect('?r=admin/kelola-akun/tambah');
        }
        if ($this->adminModel->nipExists($nip)) {
            set_flash('error', 'NIP ' . e($nip) . ' sudah terdaftar di sistem.');
            redirect('?r=admin/kelola-akun/tambah');
        }

        $this->adminModel->create([
            'nip'           => $nip,
            'nama'          => $nama,
            'role'          => $role,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT),
        ]);

        set_flash('success', 'Akun ' . e($nama) . ' berhasil ditambahkan.');
        redirect('?r=admin/kelola-akun');
    }

    // ─── Edit Akun ───────────────────────────────────────────────────────────

    public function edit(): void
    {
        require_role('super_admin');

        $id   = (int) ($_GET['id'] ?? 0);
        $akun = $this->adminModel->findById($id);

        if (!$akun) {
            set_flash('error', 'Akun tidak ditemukan.');
            redirect('?r=admin/kelola-akun');
        }

        view('admin/kelola-akun/edit', [
            'pageTitle' => 'Edit Akun Admin',
            'akun'      => $akun,
        ]);
    }

    public function editSimpan(): void
    {
        require_role('super_admin');

        if (!csrf_verify()) {
            set_flash('error', 'Token CSRF tidak valid.');
            redirect('?r=admin/kelola-akun');
        }

        $id        = (int) ($_POST['id'] ?? 0);
        $nama      = trim($_POST['nama'] ?? '');
        $role      = trim($_POST['role'] ?? '');
        $isActive  = isset($_POST['is_active']) ? 1 : 0;
        $selfId    = (int) $_SESSION['admin_id'];

        $akun = $this->adminModel->findById($id);
        if (!$akun) {
            set_flash('error', 'Akun tidak ditemukan.');
            redirect('?r=admin/kelola-akun');
        }

        // Proteksi self-edit (tidak bisa downgrade role atau nonaktifkan diri sendiri)
        if ($id === $selfId) {
            if ($role !== 'super_admin') {
                set_flash('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
                redirect('?r=admin/kelola-akun/edit&id=' . $id);
            }
            if (!$isActive) {
                set_flash('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
                redirect('?r=admin/kelola-akun/edit&id=' . $id);
            }
        }

        if ($nama === '' || mb_strlen($nama) > 100) {
            set_flash('error', 'Nama tidak boleh kosong dan maksimal 100 karakter.');
            redirect('?r=admin/kelola-akun/edit&id=' . $id);
        }
        if (!in_array($role, ['admin', 'super_admin'], true)) {
            set_flash('error', 'Role tidak valid.');
            redirect('?r=admin/kelola-akun/edit&id=' . $id);
        }

        // Proteksi min 1 super_admin aktif
        if ($akun['role'] === 'super_admin' && ($role !== 'super_admin' || !$isActive)) {
            $activeSA = $this->adminModel->countActiveSuperAdmin();
            if ($activeSA <= 1) {
                set_flash('error', 'Harus ada minimal 1 Super Admin aktif. Tambah Super Admin lain terlebih dahulu.');
                redirect('?r=admin/kelola-akun/edit&id=' . $id);
            }
        }

        $this->adminModel->update($id, [
            'nama'      => $nama,
            'role'      => $role,
            'is_active' => $isActive,
        ]);

        set_flash('success', 'Akun ' . e($nama) . ' berhasil diperbarui.');
        redirect('?r=admin/kelola-akun');
    }

    // ─── Reset Password ───────────────────────────────────────────────────────

    public function resetPassword(): void
    {
        require_role('super_admin');

        $id   = (int) ($_GET['id'] ?? 0);
        $akun = $this->adminModel->findById($id);

        if (!$akun) {
            set_flash('error', 'Akun tidak ditemukan.');
            redirect('?r=admin/kelola-akun');
        }

        view('admin/kelola-akun/reset-password', [
            'pageTitle' => 'Reset Password',
            'akun'      => $akun,
        ]);
    }

    public function resetPasswordSimpan(): void
    {
        require_role('super_admin');

        if (!csrf_verify()) {
            set_flash('error', 'Token CSRF tidak valid.');
            redirect('?r=admin/kelola-akun');
        }

        $id      = (int) ($_POST['id'] ?? 0);
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';

        $akun = $this->adminModel->findById($id);
        if (!$akun) {
            set_flash('error', 'Akun tidak ditemukan.');
            redirect('?r=admin/kelola-akun');
        }

        if (mb_strlen($password) < 8) {
            set_flash('error', 'Password minimal 8 karakter.');
            redirect('?r=admin/kelola-akun/reset-password&id=' . $id);
        }
        if ($password !== $confirm) {
            set_flash('error', 'Konfirmasi password tidak cocok.');
            redirect('?r=admin/kelola-akun/reset-password&id=' . $id);
        }

        $this->adminModel->resetPassword($id, password_hash($password, PASSWORD_BCRYPT));

        set_flash('success', 'Password akun ' . e($akun['nama']) . ' berhasil direset.');
        redirect('?r=admin/kelola-akun');
    }

    // ─── Toggle Aktif ─────────────────────────────────────────────────────────

    public function toggleAktif(): void
    {
        require_role('super_admin');

        if (!csrf_verify()) {
            set_flash('error', 'Token CSRF tidak valid.');
            redirect('?r=admin/kelola-akun');
        }

        $id     = (int) ($_POST['id'] ?? 0);
        $selfId = (int) $_SESSION['admin_id'];

        if ($id === $selfId) {
            set_flash('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            redirect('?r=admin/kelola-akun');
        }

        $akun = $this->adminModel->findById($id);
        if (!$akun) {
            set_flash('error', 'Akun tidak ditemukan.');
            redirect('?r=admin/kelola-akun');
        }

        // Proteksi min 1 super_admin aktif
        if ($akun['role'] === 'super_admin' && $akun['is_active']) {
            $activeSA = $this->adminModel->countActiveSuperAdmin();
            if ($activeSA <= 1) {
                set_flash('error', 'Harus ada minimal 1 Super Admin aktif.');
                redirect('?r=admin/kelola-akun');
            }
        }

        $this->adminModel->toggleAktif($id);

        $status = $akun['is_active'] ? 'dinonaktifkan' : 'diaktifkan';
        set_flash('success', 'Akun ' . e($akun['nama']) . ' berhasil ' . $status . '.');
        redirect('?r=admin/kelola-akun');
    }

    // ─── Hapus Akun ───────────────────────────────────────────────────────────

    public function hapus(): void
    {
        require_role('super_admin');

        if (!csrf_verify()) {
            set_flash('error', 'Token CSRF tidak valid.');
            redirect('?r=admin/kelola-akun');
        }

        $id     = (int) ($_POST['id'] ?? 0);
        $selfId = (int) $_SESSION['admin_id'];

        if ($id === $selfId) {
            set_flash('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
            redirect('?r=admin/kelola-akun');
        }

        $akun = $this->adminModel->findById($id);
        if (!$akun) {
            set_flash('error', 'Akun tidak ditemukan.');
            redirect('?r=admin/kelola-akun');
        }

        // Proteksi min 1 super_admin aktif
        if ($akun['role'] === 'super_admin' && $akun['is_active']) {
            $activeSA = $this->adminModel->countActiveSuperAdmin();
            if ($activeSA <= 1) {
                set_flash('error', 'Harus ada minimal 1 Super Admin aktif. Tidak bisa menghapus akun ini.');
                redirect('?r=admin/kelola-akun');
            }
        }

        try {
            $this->adminModel->delete($id);
            set_flash('success', 'Akun ' . e($akun['nama']) . ' berhasil dihapus.');
        } catch (PDOException $e) {
            // FK constraint: akun masih punya batches atau bukti_order
            set_flash('error',
                'Akun ' . e($akun['nama']) . ' tidak bisa dihapus karena masih memiliki data terkait. ' .
                'Gunakan opsi Nonaktifkan sebagai alternatif.'
            );
        }

        redirect('?r=admin/kelola-akun');
    }
}
