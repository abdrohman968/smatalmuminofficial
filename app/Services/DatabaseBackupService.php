<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use App\Core\HttpException;

/**
 * Dump database ke berkas .sql dan rotasi backup lama.
 *
 * Dipakai oleh endpoint admin (stream ke php://output) dan perintah CLI
 * `php bin/console backup`. Format identik dengan implementasi sebelumnya.
 */
final class DatabaseBackupService
{
    public function __construct(private PDO $db) {}

    public function dumpToFile(string $path): void
    {
        $handle = @fopen($path, 'wb');
        if ($handle === false) {
            throw new HttpException(500, 'Berkas backup tidak dapat dibuat.');
        }

        $this->db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $tables = $this->db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        fwrite($handle, "-- Cadangan database " . $this->dbName() . "\n");
        fwrite($handle, '-- ' . date('Y-m-d H:i') . " Asia/Jakarta\n\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS = 0;\n\n");

        foreach ($tables as $table) {
            $table = (string)$table;
            $create = $this->db->query('SHOW CREATE TABLE `' . str_replace('`', '``', $table) . '`')->fetch(PDO::FETCH_ASSOC);
            $createSql = $create['Create Table'] ?? $create['Create View'] ?? null;
            if (!is_string($createSql)) {
                continue;
            }

            fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
            fwrite($handle, $createSql . ";\n\n");

            $stmt = $this->db->query('SELECT * FROM `' . str_replace('`', '``', $table) . '`');
            $batch = [];
            $batchSize = 200;
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $values = [];
                foreach ($row as $value) {
                    if ($value === null) {
                        $values[] = 'NULL';
                    } else {
                        $values[] = "'" . str_replace(
                            ['\\', "'", "\n", "\r", "\x00", "\x1a"],
                            ['\\\\', "\\'", '\\n', '\\r', '\\0', '\\Z'],
                            (string)$value
                        ) . "'";
                    }
                }
                $batch[] = '(' . implode(',', $values) . ')';
                if (count($batch) >= $batchSize) {
                    fwrite($handle, "INSERT INTO `{$table}` VALUES " . implode(',', $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch !== []) {
                fwrite($handle, "INSERT INTO `{$table}` VALUES " . implode(',', $batch) . ";\n");
            }
            fwrite($handle, "\n");
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($handle);
    }

    /**
     * Hapus backup lama, simpan `$keep` terakhir (berdasarkan nama file).
     *
     * @return int Jumlah berkas yang dihapus.
     */
    public function prune(string $dir, int $keep): int
    {
        $keep = max(1, $keep);
        $files = glob($dir . '/backup-*.sql') ?: [];
        if (count($files) <= $keep) {
            return 0;
        }

        sort($files); // nama mengandung timestamp → urut kronologis
        $toDelete = array_slice($files, 0, count($files) - $keep);
        $deleted = 0;
        foreach ($toDelete as $file) {
            if (@unlink($file)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    private function dbName(): string
    {
        try {
            $name = $this->db->query('SELECT DATABASE()')->fetchColumn();
            return is_string($name) && $name !== '' ? $name : 'smatalmuminofficial';
        } catch (\Throwable $e) {
            return 'smatalmuminofficial';
        }
    }
}
