<?php
// ============================================================
// FILE    : core/Database.php
// PURPOSE : PDO Singleton — satu koneksi dipakai seluruh app
// ============================================================
class Database
{
    private static ?PDO $instance = null;

    // ============================
    // FUNCTION : getInstance
    // PURPOSE  : Kembalikan PDO singleton, buat jika belum ada
    // INPUT    : -
    // OUTPUT   : PDO
    // ============================
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::$instance = self::make();
        }
        return self::$instance;
    }

    private static function make(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        try {
            return new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            $msg = 'DB Error: ' . $e->getMessage();
            if (php_sapi_name() === 'cli') { echo $msg . PHP_EOL; exit(1); }
            http_response_code(500);
            die(json_encode(['error' => $msg]));
        }
    }

    private function __construct() {}
    private function __clone()     {}
}