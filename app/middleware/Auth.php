<?php
/**
 * Middleware Auth — Langkah 3
 *
 * Fungsi require_role() dan require_admin() didefinisikan di config/helpers.php
 * karena sudah di-load global oleh index.php.
 *
 * File ini berfungsi sebagai dokumentasi titik masuk middleware dan
 * dapat di-extend jika proyek berkembang menggunakan class-based middleware.
 *
 * Penggunaan:
 *   require_role('admin')       → Admin + Super Admin
 *   require_role('super_admin') → Super Admin only
 *   require_admin()             → Hanya cek login (backward compat)
 *
 * Fitur:
 *   - Redirect ke login jika belum login
 *   - Session timeout 30 menit (SESSION_TIMEOUT)
 *   - Role check berbasis $_SESSION['admin_role']
 *   - Redirect ke dashboard jika role tidak cukup
 */
