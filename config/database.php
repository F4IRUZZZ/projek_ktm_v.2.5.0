<?php
/**
 * Database connection (PDO + MySQL)
 * Kredensial dibaca dari config/.env (Fix #2: tidak ada hardcoded credentials).
 * Gunakan .env.example sebagai template, copy ke .env dan isi nilainya.
 */

class Database
{
    private static ?PDO   $instance = null;
    private static ?array $env      = null;

    private static function env(): array
    {
        if (self::$env === null) {
            $file = __DIR__ . '/.env';
            if (!file_exists($file)) {
                // Fix #3: jangan expose detail ke browser
                error_log('[KTM] File .env tidak ditemukan di ' . $file);
                http_response_code(500);
                exit('Konfigurasi server tidak lengkap. Hubungi administrator.');
            }
            self::$env = parse_ini_file($file);
        }
        return self::$env;
    }

    public static function connect(): PDO
    {
        if (self::$instance === null) {
            $env = self::env();

            $dsn = 'mysql:host=' . ($env['DB_HOST'] ?? 'localhost')
                 . ';dbname='   . ($env['DB_NAME'] ?? '')
                 . ';charset=utf8mb4';

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO(
                    $dsn,
                    $env['DB_USER'] ?? 'root',
                    $env['DB_PASS'] ?? '',
                    $options
                );
            } catch (PDOException $e) {
                // Fix #3: log ke server, tampilkan pesan generik ke user
                error_log('[KTM DB Error] ' . $e->getMessage());
                http_response_code(500);
                exit('Layanan sedang tidak tersedia. Silakan coba beberapa saat lagi.');
            }
        }
        return self::$instance;
    }
}
