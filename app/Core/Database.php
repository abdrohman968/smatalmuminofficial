<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class Database
{
    private const LOCAL_DB_OFFSET = '+07:00';

    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $base = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
            $config = require $base . '/config/database.php';
            try {
                self::$connection = new PDO($config['dsn'], $config['username'], $config['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_STRINGIFY_FETCHES => false,
                ]);
                self::applyLocalOffset(self::$connection);
            } catch (PDOException $e) {
                Logger::error('Database connection failed', ['error' => $e->getMessage()]);
                throw new RuntimeException('Koneksi database gagal. Periksa konfigurasi server.');
            }
        }
        return self::$connection;
    }

    public static function setConnection(?PDO $connection): void
    {
        if ($connection !== null) {
            self::applyLocalOffset($connection);
        }
        self::$connection = $connection;
    }

    private static function applyLocalOffset(PDO $db): void
    {
        $db->exec("SET time_zone = '" . self::LOCAL_DB_OFFSET . "'");
    }

    public static function resetConnection(): void
    {
        self::$connection = null;
    }

    /**
     * Jalankan callback dalam transaksi database dengan rollback otomatis jika terjadi kesalahan.
     * Mendukung nested transaction call tanpa memicu PDOException.
     */
    public static function transaction(callable $callback): mixed
    {
        $db = self::connection();
        $isRoot = !$db->inTransaction();

        if ($isRoot) {
            $db->beginTransaction();
        }

        try {
            $result = $callback($db);
            if ($isRoot && $db->inTransaction()) {
                $db->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($isRoot && $db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error('Database transaction rollback', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Memeriksa kesiapan dan koneksi database secara aman tanpa mengekspos konfigurasi.
     */
    public static function check(): bool
    {
        try {
            $stmt = self::connection()->query('SELECT 1');
            return $stmt !== false;
        } catch (Throwable) {
            return false;
        }
    }
}
